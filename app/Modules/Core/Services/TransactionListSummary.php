<?php

namespace App\Modules\Core\Services;

use App\Models\DirectSupplierBill;
use App\Models\DirectVendorBill;
use App\Models\Document;
use App\Models\GoodsReceipt;
use App\Models\InventoryAdjustment;
use App\Models\InventoryTransfer;
use App\Models\Item;
use App\Models\ManufacturingBatch;
use App\Models\PackingOrder;
use App\Models\ProcessingDispatch;
use App\Models\ProcessingDispatchLine;
use App\Models\ProcessingJob;
use App\Models\ProcessingReceipt;
use App\Models\ProductionReport;
use App\Models\PurchaseCreditNote;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\SalesCreditNote;
use App\Models\SalesDispatch;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesReturn;
use App\Models\SettlementBatch;
use App\Models\StockPosition;
use App\Models\Unit;
use App\Models\User;
use App\Models\VendorService;
use Illuminate\Database\Eloquent\Collection;

/** Read concise summaries from the source lines for the currently displayed page. */
class TransactionListSummary
{
    private const SOURCES = [
        'purchase_order' => [PurchaseOrder::class, ['supplier.party', 'lines.item']],
        'goods_receipt' => [GoodsReceipt::class, ['supplier.party', 'lines.item', 'lines.position.lot']],
        'purchase_return' => [PurchaseReturn::class, ['supplier.party', 'lines.position.lot.item.baseUnit']],
        'purchase_invoice' => [PurchaseInvoice::class, ['supplier.party', 'lines.item.baseUnit']],
        'processing_job' => [ProcessingJob::class, ['lines.vendorService.vendor.role.party', 'lines.inputItem.baseUnit', 'lines.service']],
        'processing_dispatch' => [ProcessingDispatch::class, ['vendor.role.party', 'lines.source.lot.item.baseUnit', 'lines.step.service', 'lines.step.outputItem']],
        'processing_receipt' => [ProcessingReceipt::class, ['vendor.role.party', 'lines.output.lot.item.baseUnit', 'lines.step.service']],
        'processing_bill' => [PurchaseInvoice::class, ['supplier.party', 'lines.processingMatches.receiptLine.output.lot.item', 'lines.processingMatches.receiptLine.step.service']],
        'production_batch' => [ManufacturingBatch::class, ['bom.variant.item.baseUnit', 'lines.item.baseUnit']],
        'production_report' => [ProductionReport::class, ['materials.position.lot.item.baseUnit', 'outputs.position.lot.item.baseUnit']],
        'finished_goods_packing' => [PackingOrder::class, ['materials.position.lot.item.baseUnit', 'outputs.position.lot.item.baseUnit']],
        'inventory_adjustment' => [InventoryAdjustment::class, ['lines.position.lot.item.baseUnit', 'lines.position.location.warehouse']],
        'inventory_transfer' => [InventoryTransfer::class, ['lines.source.lot.item.baseUnit', 'lines.source.location.warehouse', 'lines.destination.location.warehouse']],
        'sales_order' => [SalesOrder::class, ['customer.party', 'lines.item', 'lines.unit']],
        'sales_dispatch' => [SalesDispatch::class, ['customer.party', 'lines.position.lot.item.baseUnit', 'lines.orderLine.item.baseUnit', 'lines.directItem.baseUnit']],
        'sales_invoice' => [SalesInvoice::class, ['customer.party', 'lines.item.baseUnit']],
        'sales_return' => [SalesReturn::class, ['customer.party', 'lines.position.lot.item.baseUnit']],
        'sales_credit_note' => [SalesCreditNote::class, ['invoice.customer.party', 'lines.match.line.item.baseUnit']],
        'finance_direct_vendor_bill' => [DirectVendorBill::class, ['vendor.party', 'lines']],
        'finance_direct_supplier_bill' => [DirectSupplierBill::class, ['supplier.party', 'lines']],
        'finance_supplier_credit' => [PurchaseCreditNote::class, ['invoice.supplier.party', 'lines.invoiceLine.item.baseUnit']],
        'finance_settlement' => [SettlementBatch::class, ['party']],
    ];

    private const SOURCE_PERMISSIONS = [
        'purchasing' => 'purchasing.documents.view',
        'processing' => 'processing.documents.view',
        'production' => 'production.view',
        'finished-goods' => 'finished-goods.view',
        'inventory' => 'inventory.view',
        'sales' => 'sales.documents.view',
    ];

    /** @param  iterable<Document>  $page */
    public function forDocuments(iterable $page, ?User $financeViewer = null, bool $includeAccountNames = true): array
    {
        $documents = new Collection([...$page]);
        $documents->loadMissing('type');
        $units = [];
        $summaries = [];
        $financialSources = new Collection;

        foreach ($documents->groupBy('type.code') as $code => $group) {
            $permission = $code === 'finance_supplier_credit'
                ? self::SOURCE_PERMISSIONS['purchasing']
                : (self::SOURCE_PERMISSIONS[$group->first()->type->module_code] ?? null);
            if ($financeViewer && $permission && ! $financeViewer->hasPermissionTo($permission)) {
                $financialSources = $financialSources->merge($group);

                continue;
            }
            if ($code === 'fabric_cutting') {
                $group->loadMissing('movements.position.lot.item.baseUnit');
                foreach ($group as $document) {
                    $lines = $document->movements->map(fn ($movement) => $this->stockLine(
                        $movement->position, ltrim($movement->quantity_delta, '-'),
                        str_starts_with($movement->quantity_delta, '-') ? 'Cut' : 'Produced',
                    ));
                    $summaries[$document->id] = $this->summary(null, $lines);
                }

                continue;
            }
            if (! isset(self::SOURCES[$code])) {
                if ($financeViewer) {
                    $financialSources = $financialSources->merge($group);
                }

                continue;
            }
            if (in_array($code, ['purchase_order', 'goods_receipt', 'processing_bill'], true) && $units === []) {
                $units = Unit::pluck('code', 'id')->all();
            }
            [$model, $relations] = self::SOURCES[$code];
            foreach ($model::with($relations)->whereIn('document_id', $group->modelKeys())->get() as $source) {
                $summaries[$source->document_id] = $this->describe($code, $source, $units)
                    + ['reference' => $source->contractor_reference ?? null];
            }
        }

        $financialSources->loadMissing('journal.lines.party');
        if ($includeAccountNames) {
            $financialSources->loadMissing('journal.lines.account');
        }
        foreach ($financialSources as $document) {
            $lines = $document->journal?->lines ?? collect();
            $details = $includeAccountNames
                ? $lines->unique('ledger_account_id')->map(fn ($line) => $this->line(null, fallback: $line->account?->name))
                : collect();
            $description = $document->journal?->description;
            if ($description && ! str_starts_with($description, 'Source document #')) {
                $details->prepend($this->line(null, fallback: $description));
            }
            $summaries[$document->id] = $this->summary(
                $this->names($lines->pluck('party.legal_name')),
                $details,
            );
        }

        return $summaries;
    }

    public function forDirectVendorBills(iterable $bills): array
    {
        $summaries = [];
        foreach ($bills as $bill) {
            $summaries[$bill->document_id] = $this->describe('finance_direct_vendor_bill', $bill, []);
        }

        return $summaries;
    }

    public function forFabricDrafts(Collection $drafts): array
    {
        if ($drafts->isEmpty()) {
            return [];
        }
        $outgoing = $drafts->where('kind', 'out');
        $positions = StockPosition::with('lot.item.baseUnit')->whereKey($outgoing->pluck('details.source_stock_position_id')->filter()->all())->get()->keyBy('id');
        $services = VendorService::with('vendor.role.party', 'processingService')->whereKey($outgoing->pluck('details.vendor_service_id')->filter()->all())->get()->keyBy('id');
        $incoming = $drafts->where('kind', 'in');
        $dispatchIds = $incoming->pluck('details.processing_dispatch_line_id')
            ->merge($incoming->flatMap(fn ($draft) => array_column($draft->details['receipt_lines'] ?? [], 'processing_dispatch_line_id')))
            ->filter()->unique()->values();
        $dispatches = ProcessingDispatchLine::with('dispatch.vendor.role.party', 'step.inputItem.baseUnit', 'step.outputItem.baseUnit', 'step.service')
            ->whereKey($dispatchIds->all())->get()->keyBy('id');

        return $drafts->mapWithKeys(function ($draft) use ($positions, $services, $dispatches) {
            $details = $draft->details;
            if (isset($details['receipt_lines'])) {
                $party = $dispatches->get($details['receipt_lines'][0]['processing_dispatch_line_id'])?->dispatch?->vendor?->role?->party?->legal_name;
                $lines = collect($details['receipt_lines'])->map(function ($fields) use ($dispatches) {
                    $dispatch = $dispatches->get($fields['processing_dispatch_line_id']);
                    $item = ($fields['disposition'] ?? 'accepted') === 'accepted' ? $dispatch?->step?->outputItem : $dispatch?->step?->inputItem;
                    $unit = $fields['return_unit_code'] ?? $item?->baseUnit?->code;

                    return $this->line($item, $fields['output_quantity'], $unit === 'SUIT' ? 'SET' : $unit, 'To receive', $dispatch?->step?->service?->name);
                });

                return [$draft->id => $this->summary($party, $lines)];
            }
            $label = $details['fabric_type'] ?? null;
            if ($draft->kind === 'out') {
                $position = $positions->get($details['source_stock_position_id'] ?? null);
                $service = $services->get($details['vendor_service_id'] ?? null);
                $item = $position?->lot?->item;
                $quantity = $details['quantity'] ?? null;
                $unit = $item?->baseUnit?->code;
                $action = 'To send';
                $party = $service?->vendor?->role?->party?->legal_name;
                $note = implode(' / ', array_filter([
                    $service?->processingService?->name, $label, $details['color'] ?? null,
                    $details['component_type'] ?? null, $details['design_reference'] ?? null,
                ]));
            } else {
                $dispatch = $dispatches->get($details['processing_dispatch_line_id'] ?? null);
                $item = $dispatch?->step?->outputItem;
                $unit = $details['return_unit_code'] ?? $item?->baseUnit?->code;
                $quantity = $details['output_quantity'] ?? null;
                $action = 'To receive';
                $party = $dispatch?->dispatch?->vendor?->role?->party?->legal_name;
                $note = $dispatch?->step?->service?->name;
                if ($unit === 'MIXED') {
                    $unit = 'SET';
                    $quantity = $details['complete_suit_quantity'] ?? null;
                    $note = ($note ? $note.' · ' : '').count($details['incomplete_sets'] ?? []).' incomplete sets';
                }
            }

            return [$draft->id => $this->summary($party, [$this->line($item, $quantity, $unit, $action, $note, $label)])];
        })->all();
    }

    private function describe(string $code, object $source, array $units): array
    {
        return match ($code) {
            'purchase_order' => $this->summary($source->supplier?->party?->legal_name, $source->lines->map(
                fn ($line) => $this->line($line->item, $line->quantity, $units[$line->unit_id] ?? null, 'Ordered'),
            )),
            'goods_receipt' => $this->summary($source->supplier?->party?->legal_name, $source->lines->map(function ($line) use ($units) {
                $unit = $units[$line->unit_id] ?? null;
                $notes = [$line->position?->lot?->lot_number];
                if (bccomp($line->rejected_quantity, '0', 6) > 0) {
                    $notes[] = trim('Rejected '.$this->number($line->rejected_quantity).' '.$unit);
                }

                return $this->line($line->item, $line->accepted_quantity, $unit, 'Accepted', implode(' · ', array_filter($notes)));
            })),
            'purchase_return' => $this->summary($source->supplier?->party?->legal_name, $source->lines->map(
                fn ($line) => $this->stockLine($line->position, $line->base_quantity, 'Returned to supplier'),
            )),
            'purchase_invoice' => $this->summary($source->supplier?->party?->legal_name, $source->lines->map(
                fn ($line) => $this->line($line->item, $line->base_quantity, $line->item?->baseUnit?->code, 'Billed', fallback: $line->description),
            )),
            'processing_job' => $this->summary($this->names($source->lines->pluck('vendorService.vendor.role.party.legal_name')), $source->lines->map(
                fn ($line) => $this->line($line->inputItem, $line->planned_input_quantity, $line->inputItem?->baseUnit?->code, 'Planned', $line->service?->name),
            )),
            'processing_dispatch', 'processing_receipt' => $this->summary($source->vendor?->role?->party?->legal_name, $source->lines->map(
                fn ($line) => $code === 'processing_dispatch'
                    ? $this->stockLine(
                        $line->source, $line->quantity, 'Sent',
                        $line->step?->output_item_id !== $line->source?->lot?->item_id
                            ? ($line->step?->outputItem?->name ?? $line->step?->service?->name)
                            : $line->step?->service?->name,
                    )
                    : $this->stockLine($line->output, $line->output_quantity, $line->disposition === 'rejected' ? 'Rejected return' : 'Received', $line->step?->service?->name),
            )),
            'processing_bill' => $this->summary($source->supplier?->party?->legal_name, $source->lines->map(function ($line) use ($units) {
                $receipt = $line->processingMatches->first()?->receiptLine;

                return $this->line($receipt?->output?->lot?->item, $line->quantity, $units[$line->unit_id] ?? null, 'Billed', $receipt?->step?->service?->name, $line->description);
            })),
            'production_batch' => $this->summary(null, collect([
                $this->line($source->bom?->variant?->item, $source->planned_output_quantity, $source->bom?->variant?->item?->baseUnit?->code, 'Planned output'),
            ])->concat($source->lines->map(fn ($line) => $this->line($line->item, $line->planned_gross_quantity, $line->item?->baseUnit?->code, 'Planned material')))),
            'production_report', 'finished_goods_packing' => $this->summary(null, $source->outputs->map(
                fn ($line) => $this->stockLine($line->position, $line->quantity, 'Produced'),
            )->concat($source->materials->map(fn ($line) => $this->stockLine($line->position, $line->quantity, 'Used')))),
            'inventory_adjustment' => $this->summary(null, $source->lines->map(
                fn ($line) => $this->stockLine($line->position, $line->quantity_delta, 'Adjusted', $line->position?->location?->warehouse?->name),
            )),
            'inventory_transfer' => $this->summary(null, $source->lines->map(
                fn ($line) => $this->stockLine($line->source, $line->quantity, 'Moved', $this->routeLabel($line->source, $line->destination)),
            )),
            'sales_order' => $this->summary($source->customer?->party?->legal_name, $source->lines->map(
                fn ($line) => $this->line($line->item, $line->quantity, $line->unit?->code, 'Ordered'),
            )),
            'sales_dispatch' => $this->summary($source->customer?->party?->legal_name, $source->lines->map(function ($line) {
                $item = $line->position?->lot?->item ?? $line->orderLine?->item ?? $line->directItem;

                return $this->line($item, $line->base_quantity, $item?->baseUnit?->code, 'Dispatched', $line->position?->lot?->lot_number);
            }), $source->lines->contains(fn ($line) => $line->sales_order_line_id === null)),
            'sales_invoice' => $this->summary($source->customer?->party?->legal_name, $source->lines->map(
                fn ($line) => $this->line($line->item, $line->base_quantity, $line->item?->baseUnit?->code, 'Invoiced'),
            )),
            'sales_return' => $this->summary($source->customer?->party?->legal_name, $source->lines->map(
                fn ($line) => $this->stockLine($line->position, $line->base_quantity, 'Returned by customer'),
            )),
            'sales_credit_note' => $this->summary($source->invoice?->customer?->party?->legal_name, $source->lines->map(function ($line) {
                $item = $line->match?->line?->item;
                $quantity = bccomp($line->credited_base_quantity, '0', 6) ? $line->credited_base_quantity : null;

                return $this->line($item, $quantity, $item?->baseUnit?->code, 'Credited', fallback: $line->description);
            })),
            'finance_direct_vendor_bill' => $this->summary($source->vendor?->party?->legal_name, $source->lines->map(
                fn ($line) => $this->line(null, $line->quantity, $line->unit_code, note: $line->service_name, fallback: $line->fabric_component),
            )),
            'finance_direct_supplier_bill' => $this->summary($source->supplier->party->legal_name, $source->lines->map(
                fn ($line) => $this->line(null, $line->quantity, $line->unit_code, fallback: $line->product),
            )),
            'finance_supplier_credit' => $this->summary($source->invoice?->supplier?->party?->legal_name, $source->lines->map(
                fn ($line) => $this->line($line->invoiceLine?->item, $line->credited_quantity, $line->invoiceLine?->item?->baseUnit?->code, 'Credited', fallback: $line->description),
            )),
            'finance_settlement' => $this->summary($source->party?->legal_name, [
                $this->line(null, fallback: $source->description),
            ]),
        };
    }

    private function line(?Item $item, mixed $quantity = null, ?string $unit = null, ?string $action = null, ?string $note = null, ?string $fallback = null): array
    {
        return ['label' => $item?->name ?? $fallback, 'quantity' => $quantity === null ? null : trim($this->number((string) $quantity).' '.$unit), 'action' => $action, 'note' => $note];
    }

    private function stockLine(?StockPosition $position, mixed $quantity, string $action, ?string $note = null): array
    {
        $item = $position?->lot?->item;

        return $this->line($item, $quantity, $item?->baseUnit?->code, $action, $note ?? $position?->lot?->lot_number);
    }

    private function routeLabel(?StockPosition $source, ?StockPosition $destination): string
    {
        return implode(' → ', array_filter([$source?->location?->warehouse?->name, $destination?->location?->warehouse?->name]));
    }

    private function summary(?string $party, iterable $lines, bool $direct = false): array
    {
        return ['party' => $party, 'lines' => collect($lines)->filter(fn ($line) => filled($line['label']))->values()->all(), 'direct' => $direct];
    }

    private function names($names): ?string
    {
        $names = $names->filter()->unique()->values();

        return $names->isEmpty() ? null : $names->take(2)->implode(', ').($names->count() > 2 ? ' +'.($names->count() - 2) : '');
    }

    private function number(string $number): string
    {
        return str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;
    }
}
