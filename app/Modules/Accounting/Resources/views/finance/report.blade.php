@extends('module.core::layouts.app')
@section('title','Financial reports')
@section('content')
@php
$reportTitles=['trial'=>'Trial balance','profit'=>'Profit and loss','balance'=>'Balance sheet','ledger'=>'General ledger','party'=>'Party statement','open'=>'Unpaid bills','reconciliation'=>'Source reconciliation'];
$reportTitle=$reportTitles[$type];
$company=App\Models\Company::find(1);
$selectedAccount=request('account') ? $accounts->firstWhere('id',(int)request('account')) : null;
$selectedParty=request('party') ? $parties->firstWhere('id',(int)request('party')) : null;
@endphp
<style>
.finance-report .report-sheet{border:1px solid #b8ccc4;border-top:5px solid #176b58;border-radius:.25rem;background:#fff;padding:1.25rem}
.finance-report .report-brand{display:flex;align-items:center;justify-content:space-between;gap:1.5rem;padding-bottom:1rem;border-bottom:1px solid #d9e5df}
.finance-report .report-company{font-size:1.15rem;font-weight:700;color:#173f35}.finance-report .report-address{font-size:.8rem;font-weight:700;color:#475569}
.finance-report .report-heading{text-align:right}.finance-report .report-heading h1{font-size:1.55rem;font-weight:700;color:#173f35}.finance-report .report-period{margin-top:.25rem;font-size:.8rem;color:#5f766d}
.finance-report .report-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem;margin:1rem 0}.finance-report .report-meta div{padding:.6rem .75rem;border:1px solid #dce8e3;background:#f4f8f6}.finance-report .report-meta span{display:block;font-size:.65rem;text-transform:uppercase;letter-spacing:.05em;color:#6b7f77}.finance-report .report-meta strong{display:block;margin-top:.15rem;color:#263f37}
.finance-report .report-data{overflow:auto}.finance-report .report-data table{width:100%;border-collapse:collapse}.finance-report .report-data th{padding:.55rem;border:1px solid #d4e2dc;background:#245d4f;color:#fff;font-weight:700}.finance-report .report-data td{padding:.55rem;border:1px solid #cbdad4;vertical-align:top}.finance-report .report-data tr:nth-child(even){background:#f7faf8}
.finance-report .report-footnote{margin-top:1.25rem;padding-top:.5rem;border-top:1px solid #dce6e1;color:#75867f;font-size:.7rem}
.dark-mode .finance-report .report-sheet{background:#172233;color:#e5edf5;border-color:#475569}
.dark-mode .finance-report .report-brand,.dark-mode .finance-report .report-footnote{border-color:#475569}
.dark-mode .finance-report .report-company,.dark-mode .finance-report .report-heading h1,.dark-mode .finance-report .report-meta strong{color:#e5edf5}
.dark-mode .finance-report .report-address,.dark-mode .finance-report .report-period,.dark-mode .finance-report .report-meta span,.dark-mode .finance-report .report-footnote{color:#adbdcf}
.dark-mode .finance-report .report-meta div{background:#111c2b;border-color:#475569}
.dark-mode .finance-report .report-data td{border-color:#475569;color:#e5edf5}
.dark-mode .finance-report .report-data tbody tr:nth-child(odd){background:#172233}
.dark-mode .finance-report .report-data tbody tr:nth-child(even){background:#111c2b}
@media print{@page{size:{{ in_array($type,['ledger','party','open']) ? 'A4 landscape' : 'A4 portrait' }};margin:0}.no-print,.finance-report form.no-print,.finance-report .screen-heading{display:none!important}html,body{margin:0!important;padding:0!important}.finance-report{margin:0!important;padding:0!important}.finance-report .report-sheet{border:0;border-top:5px solid #176b58;border-radius:0;margin:0!important;padding:10mm!important}.finance-report .report-brand{page-break-inside:avoid}.finance-report .report-data{overflow:visible}.finance-report .report-data table{font-size:7.5pt}.finance-report .report-data th,.finance-report .report-data td{padding:4pt}.finance-report .report-meta{grid-template-columns:repeat(4,minmax(0,1fr));page-break-inside:avoid}.finance-report a{color:inherit!important;text-decoration:none!important}.finance-report .panel{margin:0!important}}
</style>
<div class="finance finance-report"><div class="screen-heading"><h1 class="text-3xl font-semibold">{{ $reportTitle }}</h1><p class="mt-2 text-sm">PKR · {{ $from }} to {{ $to }} · Posted journals including both original and reversal entries.</p></div>
<form class="panel no-print grid gap-4 md:grid-cols-3"><label>Report<select name="report">@foreach(['trial'=>'Trial balance','profit'=>'Profit and loss','balance'=>'Balance sheet','ledger'=>'General ledger','party'=>'Party statement','open'=>'Unpaid bills','reconciliation'=>'Source reconciliation'] as $k=>$v)<option value="{{ $k }}" @selected($type===$k)>{{ $v }}</option>@endforeach</select></label><label>From<input type="date" name="from" value="{{ $from }}"></label><label>To / as of<input type="date" name="to" value="{{ $to }}"></label><label>Account (ledger / party)<select name="account"><option value="">All accounts</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(request('account')==$a->id)>{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></label><x-erp.party-search label="Search parties"><label>Party (statement / open items)<select name="party"><option value="">All parties</option>@foreach($parties as $p)<option value="{{ $p->id }}" @selected(request('party')==$p->id)>{{ $p->legal_name }}</option>@endforeach</select></label></x-erp.party-search><label>Open item account type<select name="control"><option value="">Both</option><option value="party_payable" @selected(request('control')==='party_payable')>Supplier / contractor payables</option><option value="party_receivable" @selected(request('control')==='party_receivable')>Customer receivables</option></select></label><button>View report</button>@if(in_array($type, ['ledger', 'party'], true))
    @php($exportFilters = ['report' => $type, 'from' => $from, 'to' => $to, 'account' => $selectedAccount?->id, 'party' => $selectedParty?->id])
    <a class="inline-block rounded-lg border border-line px-4 py-2 text-brand" target="_blank" rel="noopener" href="{{ route('finance.report', $exportFilters + ['format' => 'print']) }}">Print report</a>
    <a class="inline-block rounded-lg border border-line px-4 py-2 text-brand" href="{{ route('finance.report', $exportFilters + ['format' => 'pdf']) }}">Download PDF</a>
@else
    <button type="button" onclick="window.print()">Print visible page / Save PDF</button>
@endif</form>
<div class="panel report-sheet"><div class="report-brand" role="banner"><div class="flex items-center gap-3"><x-erp.brand-mark :size="64" alt="" /><div><p class="report-company">{{ $company?->legal_name ?? 'Company name' }}</p>@if($company?->address_text)<p class="report-address">{{ $company->address_text }}</p>@endif<p class="text-xs text-slate-500">{{ collect([$company?->phone,$company?->email])->filter()->implode(' · ') }}</p></div></div><div class="report-heading"><h1>{{ $reportTitle }}</h1><p class="report-period">Financial report · PKR</p></div></div>
<section class="report-meta"><div><span>From</span><strong>{{ $from }}</strong></div><div><span>To / as of</span><strong>{{ $to }}</strong></div><div><span>Account</span><strong>{{ $selectedAccount ? $selectedAccount->code.' — '.$selectedAccount->name : 'All accounts' }}</strong></div><div><span>Party</span><strong>{{ $selectedParty?->legal_name ?? 'All parties' }}</strong></div></section><div class="report-data">
@if($type==='trial')<table><tr><th>Code</th><th>Account</th><th>Debit</th><th>Credit</th></tr>@foreach($result['rows'] as $row)<tr><td>{{ $row['account']->code }}</td><td>{{ $row['account']->name }}</td><td>{{ $row['debit'] }}</td><td>{{ $row['credit'] }}</td></tr>@endforeach<tr><th colspan="2">Totals</th><th>{{ $result['debit'] }}</th><th>{{ $result['credit'] }}</th></tr></table>
@elseif($type==='balance')<p class="mb-4 text-sm">Includes cumulative unclosed income less expenses within equity. Opening / year-close journals are included once.</p><table><tr><th>Assets</th><td>{{ $result['assets'] }}</td></tr><tr><th>Liabilities</th><td>{{ $result['liabilities'] }}</td></tr><tr><th>Posted equity</th><td>{{ $result['equity'] }}</td></tr><tr><th>Unclosed earnings</th><td>{{ $result['profit'] }}</td></tr><tr><th>Liabilities + equity + earnings</th><td>{{ bcadd(bcadd($result['liabilities'],$result['equity'],4),$result['profit'],4) }}</td></tr></table><table class="mt-4"><tr><th>Account</th><th>Type</th><th>Debit less credit</th></tr>@foreach($result['rows'] as $row)@if(in_array($row['account']->account_type,['asset','liability','equity']))<tr><td>{{ $row['account']->code }} — {{ $row['account']->name }}</td><td>{{ $row['account']->account_type }}</td><td>{{ $row['net'] }}</td></tr>@endif @endforeach</table>
@elseif($type==='profit')<table><tr><th>Account</th><th>Classification</th><th>Income / (expense)</th></tr>@foreach($result['rows'] as $r)<tr><td>{{ $r->code }} — {{ $r->name }}</td><td>{{ $r->account_type }}</td><td>{{ bcsub('0',$r->net,4) }}</td></tr>@endforeach<tr><th colspan="2">Net profit / (loss)</th><th>{{ $result['profit'] }}</th></tr></table>
@elseif(in_array($type,['ledger','party']))
<p class="mb-4">Opening debit less credit: {{ $result['opening'] }}. For a party with supplier and customer roles, filter each control account separately; no automatic offset is posted.</p>
<table>
    <thead><tr>@foreach(['Date','Document','Party','Account','Description','Transaction details','Debit','Credit','Running net'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach($result['rows'] as $r)
        <tr class="align-top">
            <td class="whitespace-nowrap">{{ $r->document_date }}</td>
            <td><a class="whitespace-nowrap text-brand" href="{{ route('finance.show',$r->journal_entry_id) }}">{{ $r->number }}</a></td>
            <td>{{ $summaries[$r->journal_entry_id]['party'] ?? '—' }}</td>
            <td>{{ $r->code }} {{ $r->name }}</td><td>{{ $r->description }}</td>
            <td><x-erp.transaction-lines :lines="$summaries[$r->journal_entry_id]['lines'] ?? []" /></td>
            <td>{{ $r->debit }}</td><td>{{ $r->credit }}</td><td>{{ $r->running }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $result['rows']->links() }}
@elseif($type==='open')
<p class="mb-4 text-sm">Use the open item ID when applying a payment or existing credit. Zero outstanding means settled. Debit and credit balances remain separate until explicitly applied.</p>
<table>
    <thead><tr>@foreach(['Item ID','Party / account','Source','Items / details','Due','Side','Original','Outstanding','Days overdue'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach($result as $i)
        @php($document = $i->journalLine->document)
        <tr class="align-top">
            <td>#{{ $i->id }}</td><td>{{ $i->journalLine->party?->legal_name }} / {{ $i->journalLine->account->name }}</td>
            <td><a class="whitespace-nowrap text-brand" href="{{ route('finance.show',$document) }}">{{ $document->number }}</a></td>
            <td><x-erp.transaction-lines :lines="$summaries[$document->id]['lines'] ?? []" /></td>
            <td>{{ $i->due_on->format('Y-m-d') }}</td><td>{{ bccomp($i->journalLine->debit,'0',4)>0?'Debit':'Credit' }}</td>
            <td>{{ $i->original_amount }}</td><td>{{ $i->outstanding }}</td><td>{{ max(0,(int)$i->due_on->diffInDays(Illuminate\Support\Carbon::parse($to),false)) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $result->links() }}
@else<p>Trial balance difference: {{ $result['trial_difference'] }}</p><p class="mt-3">Journals whose line totals do not match: {{ $result['unbalanced']->implode(', ') ?: 'None' }}</p><p class="mt-3">Missing / invalid party open items: {{ $result['invalid_open_items'] }}</p><p class="mt-3">Inventory GL less valuation ledger: {{ $result['inventory_difference'] }}</p><p class="mt-3">Party control / open item differences: {{ count($result['party_differences']) }}</p>@foreach($result['party_differences'] as $d)<p>Party #{{ $d['party'] }} / account #{{ $d['account'] }}: {{ $d['difference'] }}</p>@endforeach<p class="mt-4 text-sm">This check reads the source ledger without changing balances. Each journal uses the original ERP document ID. Inventory quantity / FIFO reconciliation remains in Inventory.</p>@endif
<p class="report-footnote">Generated from posted journals, including original and reversal entries. Currency: PKR.</p></div></div></div>
@endsection
