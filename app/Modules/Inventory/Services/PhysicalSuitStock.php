<?php

namespace App\Modules\Inventory\Services;

use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\Item;
use App\Models\ManufacturingBatch;
use App\Models\ProductVariant;
use App\Models\StockLot;
use App\Models\StockPosition;
use App\Models\WarehouseLocation;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Production\Services\BomService;
use App\Modules\Production\Services\ProductionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Ramsey\Uuid\Uuid;

class PhysicalSuitStock
{
    public const MAX_LINES = 20;

    public const MAX_MATERIAL_ROWS = 400;

    /** @return list<Document> */
    public function confirmLines(int $actor, array $input): array
    {
        $lines = [];
        foreach ($input['lines'] as $index => $line) {
            $lines[] = $this->forLine($index, fn () => $this->validatedLine([
                'request_key' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'physical-suit-lines:'.$input['request_key'].':'.$index)->toString(),
                'source' => $input['source'],
                'document_date' => $input['document_date'],
            ] + $line));
        }
        if (array_sum(array_map(fn ($line) => count($line['materials'] ?? []), $lines)) > self::MAX_MATERIAL_ROWS) {
            InventoryGuard::fail('Enter at most '.self::MAX_MATERIAL_ROWS.' material rows per submission.', 'lines');
        }
        $groupHash = hash('sha256', json_encode($lines, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $lines, $groupHash) {
            InventoryGuard::company();
            $documents = [];
            foreach ($lines as $index => $line) {
                $documents[] = $this->forLine($index, fn () => $this->postLine($actor, $line, $groupHash));
            }

            return $documents;
        }, 3);
    }

    public function confirm(int $actor, array $input): Document
    {
        return DB::transaction(function () use ($actor, $input) {
            InventoryGuard::company();

            return $this->postLine($actor, $this->validatedLine($input));
        }, 3);
    }

    private function validatedLine(array $input): array
    {
        $line = validator($input, self::rules())->validate();
        foreach (['remarks', 'batch_number', 'reference', 'unit_cost'] as $field) {
            if (blank($line[$field] ?? null)) {
                unset($line[$field]);
            }
        }

        return $line;
    }

    private function forLine(int $index, callable $action): mixed
    {
        try {
            return $action();
        } catch (ValidationException $exception) {
            $errors = [];
            foreach ($exception->errors() as $field => $messages) {
                $errors["lines.$index.$field"] = array_map(
                    fn ($message) => 'Line '.($index + 1).' — '.$message,
                    $messages,
                );
            }

            throw ValidationException::withMessages($errors);
        }
    }

    private function postLine(int $actor, array $d, ?string $groupHash = null): Document
    {
        InventoryGuard::actor($actor, 'inventory.manage');
        $remarks = $d['remarks'] ?? null;
        InventoryGuard::actor($actor, $d['source'] === 'opening' ? 'inventory.post' : 'production.confirm');
        if ($d['source'] === 'made') {
            InventoryGuard::actor($actor, 'production.manage');
        }
        $hash = hash('sha256', json_encode($groupHash === null ? $d : [$d, $groupHash], JSON_THROW_ON_ERROR));
        $key = fn (string $suffix) => Uuid::uuid5(Uuid::NAMESPACE_URL, 'physical-suits:'.$d['request_key'].':'.$suffix)->toString();
        if ($existing = Document::where('idempotency_key', $key('stock'))->first()) {
            $audit = AuditEvent::where('document_id', $existing->id)->where('action', 'physical_suits_confirmed')->first();
            if (($audit?->after_json['input_hash'] ?? null) !== $hash) {
                InventoryGuard::fail('This request was already used for different stock details.');
            }

            return $existing;
        }
        $itemId = $d['item_id'] ?? ProductVariant::whereKey($d['product_variant_id'])->value('item_id');
        $item = Item::readySuit()->find($itemId);
        if (! $item) {
            InventoryGuard::fail('Choose an available finished textile item measured in whole suits.', isset($d['item_id']) ? 'item_id' : 'product_variant_id');
        }
        $batchNumber = $d['batch_number'] ?? 'RS-'.strtoupper($key('lot'));
        if (StockLot::where('lot_number', $batchNumber)->exists()) {
            InventoryGuard::fail('This batch number already exists. Use a new batch or record a count correction.', 'batch_number');
        }
        $location = WarehouseLocation::with('warehouse')->findOrFail($d['warehouse_location_id']);
        if (! $location->is_active || ! $location->warehouse->is_active || ! in_array($location->location_type, ['internal', 'quarantine'], true)) {
            InventoryGuard::fail('Receive ready suits into active company internal or quarantine storage.');
        }
        // Keep the existing production and Wholesale identity without requiring a catalog configuration.
        $variant = $item->variant;
        if (! $variant) {
            $variant = $item->variant()->create(['is_active' => true]);
            app(AuditLogger::class)->record('product_variants', $variant->id, 'created', null, $variant->fresh()->toArray(), $actor);
        }
        if ($d['source'] === 'opening') {
            $inventory = app(InventoryService::class);
            $reference = $d['reference'] ?? null;
            $explanation = $reference === null ? 'Opening count entered through Ready Suit Stock.' : 'Opening schedule reference: '.$reference;
            $doc = $inventory->save($actor, ['kind' => 'adjustment', 'document_date' => $d['document_date'], 'idempotency_key' => $key('stock'), 'adjustment_reason' => 'opening', 'reference' => $reference, 'explanation' => $remarks ?? $explanation, 'lines' => [[
                'item_id' => $item->id, 'warehouse_location_id' => $d['warehouse_location_id'], 'lot_number' => $batchNumber, 'external_lot_reference' => $d['volume_reference'] ?? null, 'quality_status' => $d['quality_status'], 'quantity_delta' => $d['quantity'], 'positive_unit_cost_pkr' => $d['unit_cost'] ?? '0',
            ]]], requireOpeningReference: false);
            $doc = $inventory->post($actor, $doc->id, $key('post'), $doc->lock_version);
        } else {
            InventoryGuard::actor($actor, 'production.manage');
            $lines = [];
            foreach ($d['materials'] as $line) {
                $p = StockPosition::with('lot.item')->findOrFail($line['stock_position_id']);
                $lines[] = ['component_item_id' => $p->lot->item_id, 'component_name' => 'Actual material used', 'net_quantity' => $line['quantity'], 'planned_wastage_fraction' => '0'];
            }
            // A one-off actual recipe uses the complete output as its basis: no rounded per-suit conversion.
            $bom = app(BomService::class)->create($actor, ['product_variant_id' => $variant->id, 'output_quantity' => $d['quantity'], 'lines' => $lines]);
            $production = app(ProductionService::class);
            $batch = $production->confirm($actor, ['kind' => 'batch', 'document_date' => $d['document_date'], 'idempotency_key' => $key('batch'), 'bill_of_material_id' => $bom->id, 'planned_output_quantity' => $d['quantity'], 'instructions' => $remarks]);
            $plans = ManufacturingBatch::findOrFail($batch->id)->lines()->orderBy('line_no')->get();
            $materials = [];
            foreach (array_values($d['materials']) as $i => $line) {
                $materials[] = ['manufacturing_batch_material_id' => $plans[$i]->id, 'stock_position_id' => $line['stock_position_id'], 'quantity' => $line['quantity']];
            }
            $reportNote = $remarks ?? ($d['quality_status'] === 'rejected' ? 'Ready Suit stock entered with rejected quality.' : null);
            $doc = $production->confirm($actor, ['kind' => 'report', 'document_date' => $d['document_date'], 'idempotency_key' => $key('stock'), 'manufacturing_batch_document_id' => $batch->id, 'is_final' => true, 'report_note' => $reportNote, 'materials' => $materials, 'outputs' => [[
                'item_id' => $item->id, 'warehouse_location_id' => $d['warehouse_location_id'], 'lot_number' => $batchNumber, 'quality_status' => $d['quality_status'], 'quantity' => $d['quantity'], 'output_kind' => 'finished', 'cost_allocation_fraction' => '1',
            ]]]);
            StockLot::where('origin_document_id', $doc->id)->update(['external_lot_reference' => $d['volume_reference'] ?? null]);
        }
        app(AuditLogger::class)->record('documents', $doc->id, 'physical_suits_confirmed', null, ['input_hash' => $hash, 'input' => $d], $actor, $doc->id);

        return $doc;
    }

    public static function rules(): array
    {
        return [
            'request_key' => 'required|uuid', 'source' => 'required|in:opening,made', 'document_date' => 'required|date_format:Y-m-d',
            'item_id' => 'required_without:product_variant_id|prohibits:product_variant_id|integer|exists:items,id',
            'product_variant_id' => 'required_without:item_id|integer|exists:product_variants,id',
            'quantity' => 'required|integer|min:1|max:999999999',
            'warehouse_location_id' => 'required|integer|exists:warehouse_locations,id', 'batch_number' => 'nullable|string|max:50',
            'volume_reference' => 'nullable|string|max:100', 'quality_status' => 'required|in:pending,released,held,rejected',
            'remarks' => 'nullable|string|min:5|max:1000', 'reference' => 'nullable|string|max:120',
            'unit_cost' => 'nullable|decimal:0,8|min:0',
            'materials' => 'required_if:source,made|array|max:100', 'materials.*.stock_position_id' => 'required|integer|distinct|exists:stock_positions,id',
            'materials.*.quantity' => 'required|numeric|gt:0',
        ];
    }
}
