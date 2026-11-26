<?php

namespace App\Modules\Inventory\Services;

use App\Models\Document;
use App\Models\ProcessingReceiptLine;
use App\Models\StockCostLayer;
use App\Modules\Inventory\Support\Decimal as D;
use App\Modules\Purchasing\Services\PurchaseDocuments;
use Illuminate\Support\Facades\DB;

/** Apply the signed difference through physical FIFO lineage inside bill posting. */
class BillCostAdjustment
{
    private const SCALE = 18;

    private array $cache = [];

    private array $active = [];

    public function __construct(private StockLedger $stock, private PurchaseDocuments $documents) {}

    public function receiptLayer(int $movement): int
    {
        return StockCostLayer::where('receipt_stock_movement_id', $movement)->sole()->id;
    }

    public function vendorRoots(ProcessingReceiptLine $source): array
    {
        if (! $source->receipt->usesMixedReturn()) {
            return [$this->receiptLayer($source->output_stock_movement_id) => '1'];
        }

        return $source->receipt->lines()->where('disposition', 'accepted')->orderBy('line_no')->get()
            ->mapWithKeys(fn ($line) => [$this->receiptLayer($line->output_stock_movement_id) => $line->output_source_equivalent_quantity])->all();
    }

    public function costRestoredBySaleReturn(int $allocation, string $before, string $after, string $whole, string $date): string
    {
        $rows = DB::table('inventory_cost_adjustment_lines as a')->join('purchase_invoice_lines as l', 'l.id', '=', 'a.purchase_invoice_line_id')
            ->join('documents as d', 'd.id', '=', 'l.document_id')->where('a.issue_allocation_id', $allocation)
            ->where('d.status', 'posted')->whereNotNull('a.sales_returned_quantity')->get(['a.amount_pkr', 'a.sales_returned_quantity', 'd.document_date']);
        $total = '0';
        foreach ($rows as $row) {
            $this->date($date, $row->document_date);
            $starting = $row->sales_returned_quantity;
            $available = bcsub($whole, $starting, 6);
            if (bccomp($available, '0', 6) <= 0 || bccomp($before, $starting, 6) < 0) {
                InventoryGuard::fail('Returned quantities cannot be reconciled to the posted cost difference.');
            }
            $prior = D::round(bcdiv(bcmul($row->amount_pkr, bcsub($before, $starting, 6), 16), $available, 12));
            $current = D::round(bcdiv(bcmul($row->amount_pkr, bcsub($after, $starting, 6), 16), $available, 12));
            $total = bcadd($total, bcsub($current, $prior, 4), 4);
        }

        return $total;
    }

    public function reverseInventoryCosts(Document $original, Document $reversal, array $inverseAllocations, array &$journal): void
    {
        $date = $reversal->document_date->format('Y-m-d');
        $inventory = $this->documents->account('inventory');
        foreach ($original->movements()->with('allocations')->get() as $movement) {
            foreach ($movement->allocations as $allocation) {
                $layer = StockCostLayer::findOrFail($allocation->stock_cost_layer_id);
                if (bccomp($allocation->quantity_delta, '0', 6) > 0) {
                    $values = DB::table('inventory_value_entries as v')->join('documents as d', 'd.id', '=', 'v.document_id')
                        ->where('v.stock_cost_layer_id', $layer->id)->where('v.value_reason', 'late_cost')->get(['v.amount_pkr', 'd.document_date']);
                    $delta = '0';
                    foreach ($values as $value) {
                        $this->date($date, $value->document_date);
                        $delta = bcadd($delta, $value->amount_pkr, 4);
                    }
                    if (bccomp($delta, '0', 4)) {
                        $link = DB::table('inventory_cost_links as l')->join('inventory_layer_allocations as a', 'a.id', '=', 'l.source_layer_allocation_id')
                            ->where('l.document_id', $original->id)->where('l.destination_stock_cost_layer_id', $layer->id)->sole(['a.id', 'a.stock_cost_layer_id']);
                        $source = StockCostLayer::findOrFail($link->stock_cost_layer_id);
                        $this->stock->value($reversal, $layer, $inverseAllocations[$allocation->id], D::negative($delta, 4), 'late_cost');
                        $this->stock->value($reversal, $source, $inverseAllocations[$link->id], $delta, 'late_cost');
                    }

                    continue;
                }
                $rows = DB::table('inventory_cost_adjustment_lines as a')->join('purchase_invoice_lines as l', 'l.id', '=', 'a.purchase_invoice_line_id')
                    ->join('documents as d', 'd.id', '=', 'l.document_id')->where('a.issue_allocation_id', $allocation->id)
                    ->where('d.status', 'posted')->get(['a.amount_pkr', 'a.expense_account_id', 'd.document_date']);
                foreach ($rows as $row) {
                    $this->date($date, $row->document_date);
                    $this->stock->value($reversal, $layer, $inverseAllocations[$allocation->id], $row->amount_pkr, 'late_cost');
                    $journal[$inventory] = bcadd($journal[$inventory] ?? '0', $row->amount_pkr, 4);
                    $journal[$row->expense_account_id] = bcsub($journal[$row->expense_account_id] ?? '0', $row->amount_pkr, 4);
                }
            }
        }
    }

    public function post(Document $bill, int $invoiceLine, string $delta, array $roots, bool $excludeSupplierReturns = false): array
    {
        if (! DB::transactionLevel() || $bill->status !== 'draft') {
            throw new \LogicException('Post invoice cost differences inside the bill transaction.');
        }
        if (bccomp($delta, '0', 4) === 0) {
            return [];
        }
        $this->cache = $this->active = [];
        $date = $bill->document_date->format('Y-m-d');
        $targets = [];
        foreach ($roots as $origin => $weight) {
            foreach ($this->trace($origin, $date) as $target) {
                if ($excludeSupplierReturns && ($target['supplier_return'] ?? false)) {
                    continue;
                }
                $targets[] = $target + ['origin' => $origin, 'basis' => bcmul($weight, $target['weight'], self::SCALE)];
            }
        }
        $basis = array_reduce($targets, fn ($sum, $target) => bcadd($sum, $target['basis'], self::SCALE), '0');
        if (bccomp($basis, '0', self::SCALE) <= 0) {
            InventoryGuard::fail('The invoice difference has no eligible inventory or expense destination.');
        }
        $amounts = [];
        $used = $allocated = '0';
        foreach ($targets as $index => $target) {
            $used = bcadd($used, $target['basis'], self::SCALE);
            $running = $index === array_key_last($targets) ? $delta : D::round(bcdiv(bcmul($delta, $used, 32), $basis, 16));
            $amount = bcsub($running, $allocated, 4);
            $allocated = $running;
            if (bccomp($amount, '0', 4) === 0) {
                continue;
            }
            $entry = null;
            if (isset($target['layer'])) {
                $layer = StockCostLayer::lockForUpdate()->findOrFail($target['layer']);
                $this->stock->requireCurrentCostDate($layer, $date);
                $remaining = (string) $layer->values()->sum('amount_pkr');
                if (bccomp(bcadd($remaining, $amount, 4), '0', 4) < 0) {
                    InventoryGuard::fail('This rate reduction would make an inventory layer value negative.');
                }
                $entry = $this->stock->value($bill, $layer, null, $amount, 'late_cost');
            }
            $account = $target['account'] ?? $this->documents->account('inventory');
            $amounts[$account] = bcadd($amounts[$account] ?? '0', $amount, 4);
            DB::table('inventory_cost_adjustment_lines')->insert([
                'purchase_invoice_line_id' => $invoiceLine,
                'origin_stock_cost_layer_id' => $target['origin'],
                'destination_stock_cost_layer_id' => $target['layer'] ?? null,
                'expense_account_id' => $target['account'] ?? null,
                'issue_allocation_id' => $target['issue'] ?? null,
                'sales_returned_quantity' => $target['sales_returned'] ?? null,
                'inventory_value_entry_id' => $entry?->id,
                'amount_pkr' => $amount,
            ]);
        }

        return $amounts;
    }

    private function trace(int $id, string $date): array
    {
        if (isset($this->cache[$id])) {
            return $this->cache[$id];
        }
        if (isset($this->active[$id]) || count($this->active) + count($this->cache) >= 5000) {
            InventoryGuard::fail('Inventory cost lineage contains a cycle or exceeds the supported size.');
        }
        $this->active[$id] = true;
        $layer = StockCostLayer::findOrFail($id);
        $initial = (string) $layer->allocations()->where('stock_movement_id', $layer->receipt_stock_movement_id)->sole()->quantity_delta;
        if (bccomp($initial, '0', 6) <= 0) {
            InventoryGuard::fail('Stock cost lineage requires a positive receipt allocation.');
        }
        $left = $initial;
        $targets = [];
        $allocations = DB::table('inventory_layer_allocations as a')
            ->join('stock_movements as m', 'm.id', '=', 'a.stock_movement_id')
            ->join('documents as d', 'd.id', '=', 'm.document_id')
            ->where('a.stock_cost_layer_id', $id)->where('m.id', '<>', $layer->receipt_stock_movement_id)
            ->whereIn('d.status', ['posted', 'reversed'])->orderBy('a.id')
            ->get(['a.id', 'a.quantity_delta', 'm.id as movement', 'm.movement_reason', 'd.id as document_id', 'd.document_date', 'd.status', 'd.reversal_of_document_id']);
        foreach ($allocations as $issue) {
            $this->date($date, $issue->document_date);
            if ($issue->status === 'reversed' || $issue->reversal_of_document_id) {
                continue;
            }
            if (bccomp($issue->quantity_delta, '0', 6) >= 0) {
                InventoryGuard::fail('A stock layer contains an unexpected quantity allocation.');
            }
            $left = bcadd($left, $issue->quantity_delta, 6);
            $fraction = bcdiv(D::negative($issue->quantity_delta), $initial, self::SCALE);
            foreach ($this->issueTargets($issue, $date) as $target) {
                $target['weight'] = bcmul($fraction, $target['weight'], self::SCALE);
                $this->merge($targets, $target);
            }
        }
        if (bccomp($left, $layer->remaining_quantity, 6) || bccomp($left, '0', 6) < 0) {
            InventoryGuard::fail('Stock cost lineage does not reconcile to FIFO quantities.');
        }
        if (bccomp($left, '0', 6) > 0) {
            $this->merge($targets, ['layer' => $id, 'weight' => bcdiv($left, $initial, self::SCALE)]);
        }
        unset($this->active[$id]);

        return $this->cache[$id] = $targets;
    }

    private function issueTargets(object $issue, string $date): array
    {
        $links = DB::table('inventory_cost_links as l')->join('documents as d', 'd.id', '=', 'l.document_id')
            ->where('l.source_layer_allocation_id', $issue->id)->where('d.status', 'posted')->orderBy('l.id')
            ->get(['l.destination_stock_cost_layer_id as layer', 'l.expense_account_id as account', 'l.allocation_fraction as fraction', 'l.allocated_cost_pkr', 'd.document_date']);
        // Zero-valued legacy splits recorded a single placeholder link. The posted output fractions supply the allocation basis.
        if (in_array($issue->movement_reason, ['production', 'packing'], true) && $links->isNotEmpty()
            && $links->every(fn ($link) => bccomp($link->allocated_cost_pkr, '0', 4) === 0)) {
            $links = $this->zeroCostLinks($issue);
        }
        $sale = DB::table('sales_dispatch_lines')->where('stock_movement_id', $issue->movement)->first(['id', 'base_quantity']);
        $returned = '0';
        $destinations = [];
        if ($sale) {
            $destinations = DB::table('sales_return_lines as r')->join('documents as d', 'd.id', '=', 'r.document_id')
                ->join('stock_cost_layers as l', 'l.receipt_stock_movement_id', '=', 'r.stock_movement_id')
                ->where('r.sales_dispatch_line_id', $sale->id)->where('d.status', 'posted')->pluck('r.base_quantity', 'l.id')->all();
            $returned = array_reduce($destinations, fn ($sum, $qty) => bcadd($sum, $qty, 6), '0');
        }
        $total = '0';
        $targets = [];
        foreach ($links as $link) {
            $this->date($date, $link->document_date);
            $share = $link->fraction;
            if ($sale) {
                $quantity = $link->layer ? ($destinations[$link->layer] ?? null) : bcsub($sale->base_quantity, $returned, 6);
                if ($quantity === null || bccomp($quantity, '0', 6) < 0) {
                    InventoryGuard::fail('Customer return lineage does not reconcile to the dispatched quantity.');
                }
                $share = bcdiv($quantity, $sale->base_quantity, self::SCALE);
            }
            $total = bcadd($total, $share, self::SCALE);
            if ($link->layer) {
                foreach ($this->trace($link->layer, $date) as $target) {
                    $target['weight'] = bcmul($share, $target['weight'], self::SCALE);
                    $this->merge($targets, $target);
                }
            } else {
                $target = ['account' => $link->account, 'issue' => $issue->id, 'weight' => $share];
                if ($sale) {
                    $target['sales_returned'] = $returned;
                }
                if ($issue->movement_reason === 'purchase_return') {
                    $target['supplier_return'] = true;
                }
                $this->merge($targets, $target);
            }
        }
        if (bccomp($total, '0.999999999999', self::SCALE) < 0 || bccomp($total, '1', self::SCALE) > 0) {
            InventoryGuard::fail('A stock issue is missing complete cost lineage.');
        }

        return $targets;
    }

    private function zeroCostLinks(object $issue): iterable
    {
        $production = $issue->movement_reason === 'production';
        $table = $production ? 'production_output_lines' : 'packing_output_lines';
        $loss = '0';
        $links = collect();
        if ($production) {
            $material = DB::table('production_material_lines')->where('stock_movement_id', $issue->movement)->sole();
            foreach (DB::table('production_wastage_lines')->where('production_material_line_id', $material->id)->where('waste_class', 'abnormal')->get() as $waste) {
                $weight = bcdiv($waste->quantity, $material->quantity, self::SCALE);
                $loss = bcadd($loss, $weight, self::SCALE);
                $links->push((object) ['layer' => null, 'account' => $waste->expense_account_id, 'fraction' => $weight, 'document_date' => $issue->document_date]);
            }
        }
        $good = bcsub('1', $loss, self::SCALE);
        foreach (DB::table($table.' as o')->join('stock_cost_layers as l', 'l.receipt_stock_movement_id', '=', 'o.stock_movement_id')
            ->where('o.document_id', $issue->document_id)->orderBy('o.id')->get(['l.id', 'o.cost_allocation_fraction']) as $target) {
            $links->push((object) ['layer' => $target->id, 'account' => null, 'fraction' => bcmul($good, $target->cost_allocation_fraction, self::SCALE), 'document_date' => $issue->document_date]);
        }

        return $links;
    }

    private function merge(array &$targets, array $target): void
    {
        if (bccomp($target['weight'], '0', self::SCALE) <= 0) {
            return;
        }
        $key = isset($target['layer']) ? 'layer:'.$target['layer'] : 'issue:'.$target['issue'].':'.$target['account'];
        if (isset($targets[$key])) {
            $target['weight'] = bcadd($targets[$key]['weight'], $target['weight'], self::SCALE);
        }
        $targets[$key] = $target;
    }

    private function date(string $bill, string $movement): void
    {
        if ($bill < $movement) {
            InventoryGuard::fail('Use a bill posting date on or after all affected stock movements and returns.');
        }
    }
}
