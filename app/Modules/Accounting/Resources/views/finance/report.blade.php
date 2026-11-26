@extends('module.core::layouts.app')
@section('title','Financial reports')
@section('content')
<div class="finance"><h1 class="text-3xl font-semibold">{{ ['trial'=>'Trial balance','profit'=>'Profit and loss','balance'=>'Balance sheet','ledger'=>'General ledger','party'=>'Party statement','open'=>'Unpaid bills','reconciliation'=>'Source reconciliation'][$type] }}</h1><p class="mt-2 text-sm">PKR · {{ $from }} to {{ $to }} · Posted journals including both original and reversal entries.</p>
<form class="panel no-print grid gap-4 md:grid-cols-3"><label>Report<select name="report">@foreach(['trial'=>'Trial balance','profit'=>'Profit and loss','balance'=>'Balance sheet','ledger'=>'General ledger','party'=>'Party statement','open'=>'Unpaid bills','reconciliation'=>'Source reconciliation'] as $k=>$v)<option value="{{ $k }}" @selected($type===$k)>{{ $v }}</option>@endforeach</select></label><label>From<input type="date" name="from" value="{{ $from }}"></label><label>To / as of<input type="date" name="to" value="{{ $to }}"></label><label>Account (ledger / party)<select name="account"><option value="">All accounts</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(request('account')==$a->id)>{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></label><label>Party (statement / open items)<select name="party"><option value="">All parties</option>@foreach($parties as $p)<option value="{{ $p->id }}" @selected(request('party')==$p->id)>{{ $p->legal_name }}</option>@endforeach</select></label><label>Open item account type<select name="control"><option value="">Both</option><option value="party_payable" @selected(request('control')==='party_payable')>Supplier / contractor payables</option><option value="party_receivable" @selected(request('control')==='party_receivable')>Customer receivables</option></select></label><button>View report</button><button type="button" onclick="window.print()">Print visible page / Save PDF</button></form>
<div class="panel scroll">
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
</div></div>
@endsection
