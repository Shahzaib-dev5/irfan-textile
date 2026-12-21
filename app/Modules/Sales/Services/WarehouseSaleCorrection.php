<?php

namespace App\Modules\Sales\Services;

use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\SalesCreditNote;
use App\Models\SalesDispatch;
use App\Models\SalesInvoice;
use App\Models\SalesReturnLine;
use App\Modules\Accounting\Services\FinanceService;
use App\Modules\Accounting\Services\SourceJournal;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Inventory\Services\BillCostAdjustment;
use App\Modules\Inventory\Services\InventoryGuard as G;
use App\Modules\Inventory\Services\StockLedger;
use App\Modules\Purchasing\Services\PurchaseDocuments;
use App\Modules\Warehouses\Services\WarehouseAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WarehouseSaleCorrection
{
    public function __construct(
        private SalesService $sales,
        private FinanceService $finance,
        private StockLedger $stock,
        private BillCostAdjustment $costs,
        private SourceJournal $journals,
        private PurchaseDocuments $documents,
        private AuditLogger $audit,
    ) {}

    public function dispatch(Document $document): SalesDispatch
    {
        abort_unless($document->type->code === SalesService::TYPES['dispatch'], 404);
        $dispatch = SalesDispatch::with('lines')->findOrFail($document->id);
        abort_unless($dispatch->lines->isNotEmpty() && $dispatch->lines->every(fn ($line) => $line->sales_order_line_id === null), 404);

        return $dispatch;
    }

    public function assertPostedPermission(int $actor): void
    {
        G::actor($actor, 'sales.documents.confirm');
        G::actor($actor, 'accounting.finance.reverse');
    }

    public function replace(int $actor, int $id, int $version, array $input): Document
    {
        return DB::transaction(function () use ($actor, $id, $version, $input) {
            [$original, $dispatch] = $this->lock($actor, $id);
            $confirm = $input['intent'] === 'confirm';
            $input['kind'] = 'dispatch';
            $input['direct_dispatch'] = true;
            $replacement = Document::where('idempotency_key', $input['idempotency_key'])->first();
            if ($replacement) {
                $event = AuditEvent::where('document_id', $replacement->id)->where('action', 'warehouse_sale_replacement')->first();
                if (($event?->after_json['source_id'] ?? null) !== $id || ($event?->after_json['confirmed'] ?? null) !== $confirm) {
                    G::fail('This request key already belongs to a different transaction.');
                }

                return $confirm ? $this->sales->confirm($actor, $input) : $this->sales->save($actor, $input);
            }

            $this->assertVersion($original, $version);
            if ($original->status === 'posted') {
                if (! $confirm) {
                    G::fail('Confirm the replacement to correct this posted sale.');
                }
                $this->reverse($actor, $original, $dispatch, $input['document_date'], 'Replaced warehouse sale '.$original->number);
            }

            $replacement = $confirm ? $this->sales->confirm($actor, $input) : $this->sales->save($actor, $input);
            if ($original->status === 'draft') {
                $this->sales->cancel($actor, $id, $version, 'Replaced by warehouse sale #'.$replacement->id);
            }
            $this->audit->record('documents', $replacement->id, 'warehouse_sale_replacement', null, ['source_id' => $id, 'confirmed' => $confirm], $actor, $replacement->id);
            $this->documents->event($original, 'warehouse_sale_replaced', $actor, $input['idempotency_key'], null, null, 'Replacement dispatch #'.$replacement->id);

            return $replacement;
        }, 3);
    }

    public function remove(int $actor, int $id, int $version): void
    {
        DB::transaction(function () use ($actor, $id, $version) {
            [$original, $dispatch] = $this->lock($actor, $id);
            $this->assertVersion($original, $version);
            if ($original->status === 'draft') {
                $this->sales->cancel($actor, $id, $version, 'Warehouse sale draft deleted.');

                return;
            }

            $this->reverse($actor, $original, $dispatch, G::businessDate(), 'Voided warehouse sale '.$original->number);
        }, 3);
    }

    private function lock(int $actor, int $id): array
    {
        G::company();
        G::actor($actor, 'sales.documents.manage');
        $document = Document::with('type')->lockForUpdate()->findOrFail($id);
        WarehouseAccess::assertDocument($actor, $document);

        return [$document, $this->dispatch($document)];
    }

    private function assertVersion(Document $document, int $version): void
    {
        if (! in_array($document->status, ['draft', 'posted']) || $document->lock_version !== $version) {
            G::fail('This warehouse sale changed. Open the current record and try again.');
        }
    }

    private function reverse(int $actor, Document $original, SalesDispatch $dispatch, string $date, string $reason): void
    {
        $this->assertPostedPermission($actor);
        if ($date < $original->document_date->format('Y-m-d')) {
            G::fail('The correction date cannot predate the dispatch.', 'document_date');
        }
        $lineIds = $dispatch->lines->modelKeys();
        if (SalesReturnLine::whereIn('sales_dispatch_line_id', $lineIds)
            ->whereHas('document', fn ($q) => $q->whereIn('status', ['draft', 'posted']))->exists()) {
            G::fail('Resolve the existing returns before correcting this warehouse sale.');
        }

        $invoices = SalesInvoice::with('document', 'lines.matches')
            ->whereHas('lines.matches', fn ($q) => $q->whereIn('sales_dispatch_line_id', $lineIds))
            ->whereHas('document', fn ($q) => $q->whereIn('status', ['draft', 'posted']))
            ->orderBy('document_id')->get();
        foreach ($invoices as $invoice) {
            WarehouseAccess::assertDocument($actor, $invoice->document);
            if ($invoice->document->status === 'draft'
                || $invoice->lines->flatMap->matches->contains(fn ($match) => ! in_array($match->sales_dispatch_line_id, $lineIds, true))
                || SalesCreditNote::where('sales_invoice_id', $invoice->document_id)
                    ->whereHas('document', fn ($q) => $q->whereIn('status', ['draft', 'posted']))->exists()) {
                G::fail('Resolve draft invoices, combined invoices, or credit notes before correcting this warehouse sale.');
            }
            $this->finance->reverseWarehouseSaleInvoice($actor, $invoice->document, $date, $reason);
        }

        $data = ['kind' => 'reversal', 'document_date' => $date, 'description' => $reason,
            'source_document_id' => $original->id, 'idempotency_key' => (string) Str::uuid()];
        $this->finance->execute($actor, $data, function (Document $reversal) use ($actor, $original, $dispatch, $date, $reason) {
            $reversal->update(['reversal_of_document_id' => $original->id, 'reason' => $reason]);
            $positions = $original->movements()->orderBy('stock_position_id')->pluck('stock_position_id')->unique()->all();
            foreach ($positions as $id) {
                $this->stock->position($id, $date);
            }
            [, $allocations] = $this->stock->reverseMovements($actor, $original, $reversal);

            $amounts = [];
            foreach ($original->journal?->lines ?? [] as $line) {
                $amounts[$line->ledger_account_id] = bcadd($amounts[$line->ledger_account_id] ?? '0', bcsub($line->credit, $line->debit, 4), 4);
            }
            $this->costs->reverseInventoryCosts($original, $reversal, $allocations, $amounts);
            $this->journals->post($reversal, $amounts, 'reversal', $dispatch->customer->party_id, $dispatch->customer_party_role_id, $date);
            $this->stock->validateRolls($positions);
            foreach ($positions as $id) {
                $this->stock->refresh($id);
            }
            $original->update(['status' => 'reversed', 'reason' => $reason, 'reversed_by' => $actor, 'reversed_at' => now(), 'lock_version' => $original->lock_version + 1]);
            $this->documents->event($original, 'warehouse_sale_reversed', $actor, $reversal->idempotency_key, 'posted', 'reversed', $reason);
        }, 'accounting.finance.reverse');
    }
}
