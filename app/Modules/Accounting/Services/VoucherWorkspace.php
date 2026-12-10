<?php

namespace App\Modules\Accounting\Services;

use App\Models\AuditEvent;
use App\Models\BankAccount;
use App\Models\Document;
use App\Models\Payment;
use App\Models\Receipt;
use App\Modules\Inventory\Services\InventoryGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class VoucherWorkspace
{
    public const TITLES = [
        'payment' => 'Cash payable voucher',
        'receipt' => 'Cash receipt voucher',
        'expense' => 'Company expense voucher',
    ];

    public function __construct(private FinanceService $finance, private CompanyExpense $expenses) {}

    public function vouchers(string $kind): Builder
    {
        $type = $kind === 'expense' ? 'cash_journal' : $kind;
        $query = Document::whereHas('type', fn ($q) => $q->where('code', 'finance_'.$type))
            ->whereIn('status', ['posted', 'reversed']);

        if ($kind === 'expense') {
            // Historical expense vouchers use the same document type as cash/bank journals.
            $query->has('journal.lines', '=', 2)
                ->whereHas('journal.lines', fn ($q) => $q->where('debit', '>', 0)
                    ->whereHas('account', fn ($a) => $a->where('account_type', 'expense')->where('control_type', 'none')))
                ->whereHas('journal.lines', fn ($q) => $q->where('credit', '>', 0)
                    ->whereHas('account', fn ($a) => $a->where('control_type', 'bank_cash')))
                ->whereNotIn('documents.id', DB::table('payroll_run_documents')->select('document_id'));
        }

        return $query;
    }

    public function directSaleReceipts(): QueryBuilder
    {
        return DB::table('sales_invoices')->whereNotNull('direct_receipt_document_id')->select('direct_receipt_document_id');
    }

    public function correctable(string $kind, Document $document): Builder
    {
        $query = $this->vouchers($kind)->whereKey($document->id);

        return $kind === 'receipt' ? $query->whereNotIn('documents.id', $this->directSaleReceipts()) : $query;
    }

    public function fields(string $kind, Document $document): array
    {
        $fields = ['document_date' => max(InventoryGuard::businessDate(), $document->document_date->format('Y-m-d'))];

        if ($kind === 'expense') {
            $lines = $document->journal->lines;
            $expense = $lines->first(fn ($line) => bccomp($line->debit, '0', 4) > 0);
            $cash = $lines->first(fn ($line) => bccomp($line->credit, '0', 4) > 0);
            $evidence = AuditEvent::where('document_id', $document->id)->where('action', 'finance_confirmed')->first()?->after_json ?? [];

            return $fields + [
                'expense_account_id' => $expense->ledger_account_id,
                'bank_account_id' => BankAccount::where('ledger_account_id', $cash->ledger_account_id)->value('id'),
                'amount' => $expense->debit,
                'reference' => $evidence['reference'] ?? null,
                'description' => $evidence['description'] ?? $document->journal->description,
            ];
        }

        $cash = ($kind === 'payment' ? Payment::class : Receipt::class)::findOrFail($document->id);
        $allocations = $this->finance->activeAllocations($document)->limit(2)->get();
        $allocation = $allocations->count() === 1 ? $allocations->first() : null;

        return $fields + $cash->only(['party_role_id', 'bank_account_id', 'settlement_account_id', 'method', 'reference', 'description']) + [
            'amount' => $cash->gross_amount,
            'preserve_allocations' => $allocations->count() > 1,
            'apply_to_open_item_id' => $kind === 'payment' ? $allocation?->credit_open_item_id : $allocation?->debit_open_item_id,
            'apply_amount' => $allocation?->amount,
        ];
    }

    public function correct(int $actor, string $kind, Document $document, array $data, bool $replace): void
    {
        DB::transaction(function () use ($actor, $kind, $document, $data, $replace): void {
            InventoryGuard::company();
            $original = $this->correctable($kind, $document)->lockForUpdate()->firstOrFail();
            $allocations = $replace && $kind !== 'expense' && $original->status === 'posted'
                ? $this->finance->activeAllocations($original)->get()
                : collect();
            $preserve = (bool) ($data['preserve_allocations'] ?? false);
            if ($allocations->count() > 1 && ! $preserve) {
                InventoryGuard::fail('Reload the voucher to review its current allocations before editing.', 'voucher');
            }
            if ($preserve && $allocations->isNotEmpty()) {
                $line = $this->finance->voucherItems($original)->sole()->journalLine;
                if (! empty($data['apply_to_open_item_id']) || (int) ($data['party_role_id'] ?? 0) !== $line->party_role_id
                    || (int) ($data['settlement_account_id'] ?? 0) !== $line->ledger_account_id) {
                    InventoryGuard::fail('Keep the existing party role and control account when carrying over allocations.', 'voucher');
                }
            }

            // Bind the reversal key to this action so a delete retry cannot become an edit.
            $reversalKey = (string) Uuid::uuid5($data['idempotency_key'], $replace ? 'voucher-edit' : 'voucher-delete');
            $this->finance->confirm($actor, [
                'kind' => 'reversal',
                'idempotency_key' => $reversalKey,
                'source_document_id' => $original->id,
                'document_date' => $data['document_date'],
                'description' => $data['correction_reason'],
            ]);

            if ($replace) {
                $data['kind'] = $kind;
                $data['idempotency_key'] = (string) Uuid::uuid5($data['idempotency_key'], 'voucher-replacement-'.$original->id);
                if ($kind === 'expense') {
                    $this->expenses->confirm($actor, $data);
                } else {
                    $replacement = $this->finance->confirm($actor, $data);
                    if ($preserve && $allocations->isNotEmpty()) {
                        $newItem = $this->finance->voucherItems($replacement)->sole()->id;
                        $rows = $allocations->map(fn ($allocation) => [
                            'debit_open_item_id' => $kind === 'payment' ? $newItem : $allocation->debit_open_item_id,
                            'credit_open_item_id' => $kind === 'receipt' ? $newItem : $allocation->credit_open_item_id,
                            'amount' => $allocation->amount,
                        ])->all();
                        foreach (array_chunk($rows, 100) as $index => $chunk) {
                            $this->finance->confirm($actor, [
                                'kind' => 'settlement',
                                'idempotency_key' => (string) Uuid::uuid5($data['idempotency_key'], 'restore-allocations-'.$index),
                                'document_date' => $data['document_date'],
                                'description' => 'Restored allocations for voucher '.$replacement->number,
                                'allocations' => $chunk,
                            ]);
                        }
                    }
                }
            }
        }, 3);
    }
}
