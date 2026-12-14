<?php

namespace App\Modules\Accounting\Services;

use App\Models\BankAccount;
use App\Models\Document;
use App\Models\DocumentType;
use App\Modules\Inventory\Services\InventoryGuard;
use Illuminate\Database\Eloquent\Collection;

class MoneyTransfer
{
    public const DOCUMENT_CODE = 'finance_money_transfer';

    public const SETUP_MESSAGE = 'Money Transfer posting is unavailable. Ask an administrator to check the MT voucher type and database migration.';

    public function __construct(private FinanceService $finance, private FinanceReports $reports) {}

    public function isConfigured(): bool
    {
        return DocumentType::where('code', self::DOCUMENT_CODE)
            ->where('module_code', 'accounting')->where('prefix', 'MT')->where('is_active', true)->exists();
    }

    public function accounts(string $today): Collection
    {
        $accounts = BankAccount::with('ledgerAccount')->orderBy('account_kind')->orderBy('name')->get();
        $balances = $this->reports->lines($today)->whereIn('l.ledger_account_id', $accounts->pluck('ledger_account_id'))
            ->selectRaw('l.ledger_account_id, SUM(l.debit - l.credit) AS balance')
            ->groupBy('l.ledger_account_id')->pluck('balance', 'ledger_account_id');

        foreach ($accounts as $account) {
            $account->book_balance = bcadd((string) ($balances[$account->ledger_account_id] ?? '0'), '0', 4);
            $account->transfer_enabled = $this->isEligible($account);
        }

        return $accounts;
    }

    /** @param array<string, mixed> $input Validated MoneyTransferRequest fields. */
    public function confirm(int $actor, array $input): Document
    {
        if (! $this->isConfigured()) {
            InventoryGuard::fail(self::SETUP_MESSAGE, 'money_transfer');
        }

        $data = [
            'kind' => 'money_transfer',
            'idempotency_key' => $input['idempotency_key'],
            'document_date' => $input['document_date'],
            'from_bank_account_id' => (int) $input['from_bank_account_id'],
            'to_bank_account_id' => (int) $input['to_bank_account_id'],
            'amount' => bcadd((string) $input['amount'], '0', 4),
            'reference' => $input['reference'] ?? null,
            'description' => $input['description'] ?? 'Money transfer',
        ];

        return $this->finance->execute($actor, $data, function (Document $document) use ($data): void {
            $accounts = BankAccount::with('ledgerAccount')
                ->whereKey([$data['from_bank_account_id'], $data['to_bank_account_id']])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $from = $accounts->get($data['from_bank_account_id']);
            $to = $accounts->get($data['to_bank_account_id']);
            if (! $from || ! $this->isEligible($from)) {
                InventoryGuard::fail('Choose an active source cashbox or bank account.', 'from_bank_account_id');
            }
            if (! $to || ! $this->isEligible($to) || $from->ledger_account_id === $to->ledger_account_id) {
                InventoryGuard::fail('Choose a different active destination cashbox or bank account.', 'to_bank_account_id');
            }
            $this->checkFunds($from, $data['document_date'], $data['amount']);

            $description = $from->name.' to '.$to->name.' | '.$data['description'];
            if ($data['reference'] !== null) {
                $description = '['.$data['reference'].'] '.$description;
            }
            $this->finance->writeJournal($document, [
                ['ledger_account_id' => $from->ledger_account_id, 'debit' => '0', 'credit' => $data['amount']],
                ['ledger_account_id' => $to->ledger_account_id, 'debit' => $data['amount'], 'credit' => '0'],
            ], 'manual', mb_substr($description, 0, 500));
        });
    }

    private function checkFunds(BankAccount $from, string $date, string $amount): void
    {
        // A backdated transfer must also leave enough money for already posted later movements.
        $movements = $this->reports->lines(InventoryGuard::businessDate())
            ->where('l.ledger_account_id', $from->ledger_account_id)
            ->selectRaw('CASE WHEN d.document_date <= ? THEN ? ELSE d.document_date END AS balance_date, SUM(l.debit - l.credit) AS movement', [$date, $date])
            ->groupBy('balance_date')->orderBy('balance_date')->pluck('movement', 'balance_date');
        if (! $movements->has($date)) {
            InventoryGuard::fail('The source account has no posted funds on the transfer date.', 'amount');
        }

        $balance = '0.0000';
        foreach ($movements as $day => $movement) {
            $balance = bcadd($balance, (string) $movement, 4);
            if (bccomp($balance, $amount, 4) < 0) {
                InventoryGuard::fail("The source account has PKR {$balance} on {$day}. Reduce the transfer or check the source and date.", 'amount');
            }
        }
    }

    private function isEligible(BankAccount $bank): bool
    {
        $account = $bank->ledgerAccount;

        return $bank->is_active && $account?->is_active && $account->is_postable
            && $account->account_type === 'asset' && $account->control_type === 'bank_cash';
    }
}
