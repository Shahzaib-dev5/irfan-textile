<?php

namespace App\Modules\Accounting\Services;

use App\Models\Document;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\PartyOpenItem;
use App\Models\PartyRole;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class FinanceReports
{
    public function availableItems()
    {
        $applications = DB::table('settlement_allocations as a')->join('documents as d', 'd.id', '=', 'a.document_id')->whereIn('d.status', ['posted', 'reversed'])->selectRaw('a.debit_open_item_id as item_id, CASE WHEN a.reverses_allocation_id IS NULL THEN a.amount ELSE -a.amount END as applied');
        $credits = DB::table('settlement_allocations as a')->join('documents as d', 'd.id', '=', 'a.document_id')->whereIn('d.status', ['posted', 'reversed'])->selectRaw('a.credit_open_item_id as item_id, CASE WHEN a.reverses_allocation_id IS NULL THEN a.amount ELSE -a.amount END as applied');
        $totals = DB::query()->fromSub($applications->unionAll($credits), 'effects')->selectRaw('item_id,SUM(applied) as used')->groupBy('item_id');

        return PartyOpenItem::with('journalLine.document', 'journalLine.party', 'journalLine.account')->leftJoinSub($totals, 'allocated', fn ($join) => $join->on('allocated.item_id', '=', 'party_open_items.id'))->whereHas('journalLine.document', fn ($q) => $q->where('status', 'posted'))->whereRaw('party_open_items.original_amount>COALESCE(allocated.used,0)')->select('party_open_items.*')->selectRaw('party_open_items.original_amount-COALESCE(allocated.used,0) as outstanding')->orderByDesc('party_open_items.id')->get();
    }

    public function lines(string $asOf)
    {
        return DB::table('journal_lines as l')->join('documents as d', 'd.id', '=', 'l.journal_entry_id')->join('ledger_accounts as a', 'a.id', '=', 'l.ledger_account_id')->whereIn('d.status', ['posted', 'reversed'])->whereDate('d.document_date', '<=', $asOf);
    }

    public function customerReceivableBeforeInvoice(PartyRole $customer, Document $invoice): string
    {
        // Journal line IDs follow posting order, even when a saved draft is confirmed later.
        $firstInvoiceLine = JournalLine::where('journal_entry_id', $invoice->id)->min('id');
        $balance = $this->lines($invoice->document_date->toDateString())
            ->where('a.control_type', 'party_receivable')
            ->where('l.party_id', $customer->party_id)
            ->where('l.party_role_id', $customer->id)
            ->when($firstInvoiceLine !== null, fn ($query) => $query->where('l.id', '<', $firstInvoiceLine))
            ->selectRaw('COALESCE(SUM(l.debit - l.credit), 0) AS balance')
            ->value('balance');

        return bcadd((string) $balance, '0', 4);
    }

    public function trial(string $asOf): array
    {
        $sums = $this->lines($asOf)->selectRaw('l.ledger_account_id, SUM(l.debit) as debit, SUM(l.credit) as credit')->groupBy('l.ledger_account_id')->get()->keyBy('ledger_account_id');
        $rows = [];
        $debit = '0';
        $credit = '0';
        $profit = '0';
        $assets = '0';
        $liabilities = '0';
        $equity = '0';
        foreach (LedgerAccount::orderBy('code')->get() as $account) {
            $s = $sums[$account->id] ?? null;
            $net = bcsub($s->debit ?? '0', $s->credit ?? '0', 4);
            $dr = bccomp($net, '0', 4) > 0 ? $net : '0.0000';
            $cr = bccomp($net, '0', 4) < 0 ? bcsub('0', $net, 4) : '0.0000';
            $debit = bcadd($debit, $dr, 4);
            $credit = bcadd($credit, $cr, 4);
            $rows[] = ['account' => $account, 'debit' => $dr, 'credit' => $cr, 'net' => $net];
            switch ($account->account_type) {
                case 'asset':$assets = bcadd($assets, $net, 4);
                    break;
                case 'liability':$liabilities = bcsub($liabilities, $net, 4);
                    break;
                case 'equity':$equity = bcsub($equity, $net, 4);
                    break;
                default:$profit = bcsub($profit, $net, 4);
            }
        }

        return compact('rows', 'debit', 'credit', 'profit', 'assets', 'liabilities', 'equity');
    }

    public function profit(string $from, string $to): array
    {
        $rows = $this->lines($to)->whereDate('d.document_date', '>=', $from)->whereIn('a.account_type', ['income', 'expense'])->selectRaw('a.id,a.code,a.name,a.account_type,SUM(l.debit-l.credit) as net')->groupBy('a.id', 'a.code', 'a.name', 'a.account_type')->orderBy('a.code')->get();
        $profit = '0';
        foreach ($rows as $r) {
            $profit = bcsub($profit, $r->net, 4);
        }

        return compact('rows', 'profit');
    }

    public function ledger(string $from, string $to, ?int $account = null, ?int $party = null, bool $allRows = false): array
    {
        $q = $this->lines($to);
        if ($account) {
            $q->where('l.ledger_account_id', $account);
        }
        if ($party) {
            $q->where('l.party_id', $party)->whereIn('a.control_type', ['party_payable', 'party_receivable']);
        }
        $opening = (string) (clone $q)->whereDate('d.document_date', '<', $from)->selectRaw('COALESCE(SUM(l.debit-l.credit),0) as amount')->value('amount');
        $supplierSummary = $allRows && $party ? $this->supplierSummary(clone $q, $from) : null;
        if ($supplierSummary) {
            $supplierSummary['includesCustomerActivity'] = ! $account && (clone $q)->where('a.control_type', 'party_receivable')->exists();
        }
        $q->whereDate('d.document_date', '>=', $from)->orderBy('d.document_date')->orderBy('d.id')->orderBy('l.line_no');
        $columns = ['l.*', 'd.number', 'd.document_date', 'a.code', 'a.name', 'a.control_type'];
        $rows = $allRows ? $q->get($columns) : (clone $q)->paginate(20, $columns)->withQueryString();
        $running = $opening;
        if (! $allRows && $rows->firstItem() > 1) {
            $running = bcadd($opening, (string) DB::query()->fromSub(
                (clone $q)->select('l.debit', 'l.credit')->limit($rows->firstItem() - 1),
                'preceding_lines',
            )->selectRaw('COALESCE(SUM(debit - credit), 0) AS amount')->value('amount'), 4);
        }
        foreach ($rows as $l) {
            $running = bcadd($running, bcsub($l->debit, $l->credit, 4), 4);
            $l->running = $running;
        }

        return compact('opening', 'rows', 'supplierSummary');
    }

    private function supplierSummary(Builder $lines, string $from): ?array
    {
        $netByType = $lines->where('a.control_type', 'party_payable')
            ->join('document_types as dt', 'dt.id', '=', 'd.document_type_id')
            ->leftJoin('documents as original', 'original.id', '=', 'd.reversal_of_document_id')
            ->leftJoin('document_types as original_type', 'original_type.id', '=', 'original.document_type_id')
            ->selectRaw(
                "CASE WHEN d.document_date < ? THEN 'opening' ELSE COALESCE(original_type.code, dt.code) END AS bucket,
                SUM(l.credit - l.debit) AS net",
                [$from],
            )->groupBy('bucket')->pluck('net', 'bucket');

        if ($netByType->isEmpty()) {
            return null;
        }

        $opening = (string) $netByType->pull('opening', '0');
        $payments = bcsub('0', $netByType->pull('finance_payment', '0'), 4);
        $purchases = '0';
        foreach (['purchase_invoice', 'processing_bill', 'finance_direct_supplier_bill', 'finance_direct_vendor_bill'] as $type) {
            $purchases = bcadd($purchases, $netByType->pull($type, '0'), 4);
        }
        $adjustments = $netByType->reduce(fn (string $total, string $net) => bcadd($total, $net, 4), '0');
        $closing = bcadd(bcsub(bcadd($opening, $purchases, 4), $payments, 4), $adjustments, 4);

        return compact('opening', 'purchases', 'payments', 'adjustments', 'closing');
    }

    public function openItems(string $asOf, ?int $party = null, ?string $control = null)
    {
        $q = PartyOpenItem::with('journalLine.account', 'journalLine.party', 'journalLine.document')->whereHas('journalLine.document', fn ($q) => $q->whereIn('status', ['posted', 'reversed'])->whereDate('document_date', '<=', $asOf));
        if ($party) {
            $q->whereHas('journalLine', fn ($q) => $q->where('party_id', $party));
        }
        if ($control) {
            $q->whereHas('journalLine.account', fn ($q) => $q->where('control_type', $control));
        }
        $items = $q->orderBy('due_on')->orderBy('id')->paginate(10)->withQueryString();
        foreach ($items as $i) {
            $i->outstanding = app(FinanceService::class)->outstanding($i->id, $asOf);
        }

        return $items;
    }

    public function integrity(string $asOf): array
    {
        $trial = $this->trial($asOf);
        $unbalanced = DB::table('journal_entries as e')->join('documents as d', 'd.id', '=', 'e.document_id')->leftJoin('journal_lines as l', 'l.journal_entry_id', '=', 'e.document_id')->whereIn('d.status', ['posted', 'reversed'])->whereDate('d.document_date', '<=', $asOf)->groupBy('e.document_id', 'e.total_debit', 'e.total_credit')->havingRaw('COUNT(l.id)<2 OR SUM(l.debit)<>e.total_debit OR SUM(l.credit)<>e.total_credit')->pluck('e.document_id');
        $controls = $this->lines($asOf)->whereIn('a.control_type', ['party_payable', 'party_receivable'])->leftJoin('party_open_items as o', 'o.journal_line_id', '=', 'l.id')->where(fn ($q) => $q->whereNull('o.id')->orWhereRaw('o.original_amount<>l.debit+l.credit'))->count();

        $inventoryGl = (string) $this->lines($asOf)->where('a.control_type', 'inventory')->selectRaw('COALESCE(SUM(l.debit-l.credit),0) as amount')->value('amount');
        $inventoryValue = (string) DB::table('inventory_value_entries as v')->join('documents as d', 'd.id', '=', 'v.document_id')->whereIn('d.status', ['posted', 'reversed'])->whereDate('d.document_date', '<=', $asOf)->sum('v.amount_pkr');
        $partyDifferences = [];
        $groups = $this->lines($asOf)->whereIn('a.control_type', ['party_payable', 'party_receivable'])->selectRaw('l.party_id,l.ledger_account_id,SUM(l.debit-l.credit) as net')->groupBy('l.party_id', 'l.ledger_account_id')->get();
        foreach ($groups as $group) {
            $open = '0';
            foreach (PartyOpenItem::with('journalLine')->whereHas('journalLine', fn ($q) => $q->where('party_id', $group->party_id)->where('ledger_account_id', $group->ledger_account_id)->whereHas('document', fn ($d) => $d->whereIn('status', ['posted', 'reversed'])->whereDate('document_date', '<=', $asOf)))->get() as $item) {
                $left = app(FinanceService::class)->outstanding($item->id, $asOf);
                $open = bccomp($item->journalLine->debit, '0', 4) > 0 ? bcadd($open, $left, 4) : bcsub($open, $left, 4);
            }
            $difference = bcsub($group->net, $open, 4);
            if (bccomp($difference, '0', 4) !== 0) {
                $partyDifferences[] = ['party' => $group->party_id, 'account' => $group->ledger_account_id, 'difference' => $difference];
            }
        }

        return ['trial_difference' => bcsub($trial['debit'], $trial['credit'], 4), 'unbalanced' => $unbalanced, 'invalid_open_items' => $controls, 'inventory_difference' => bcsub($inventoryGl, $inventoryValue, 4), 'party_differences' => $partyDifferences];
    }
}
