@extends('module.core::layouts.app')
@section('title','Accounting & finance')
@section('content')
<div class="finance"><div class="flex flex-wrap items-center justify-between gap-3"><div><h1 class="text-3xl font-semibold">Accounting & finance</h1><p class="mt-2 text-sm text-slate-500">Purchase bills, contractor bills and sales invoices already create their financial entries. Record money movements with a cash payable or cash receipt voucher.</p></div>@if(auth()->user()->hasPermissionTo('accounting.finance.post'))<a class="action" href="{{ route('finance.supplier-credit') }}">Supplier return credits</a>@endif</div>
<div class="panel">
    <h2 class="font-semibold">All posted financial sources</h2>
    <form class="no-print my-4 flex gap-3"><input name="search" placeholder="Search document number" value="{{ request('search') }}"><button>Search</button></form>
    <div class="scroll">
        <table>
            <thead><tr>@foreach(['Document','Date','Source','Party','Transaction details','Status','Debit PKR','Credit PKR'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($documents as $doc)
                <tr class="align-top">
                    <td><a class="whitespace-nowrap text-brand" href="{{ route('finance.show',$doc) }}">{{ $doc->number ?? '#'.$doc->id }}</a></td>
                    <td class="whitespace-nowrap">{{ $doc->document_date->format('d M Y') }}</td>
                    <td>{{ \App\Modules\Accounting\Support\FinanceVoucherLabel::forCode($doc->type->code,$doc->type->name) }}</td>
                    <td class="min-w-28">{{ $summaries[$doc->id]['party'] ?? '—' }}</td>
                    <td><x-erp.transaction-lines :lines="$summaries[$doc->id]['lines'] ?? []" /></td>
                    <td>{{ $doc->status }}</td>
                    <td>{{ $doc->journal?->total_debit ?? 'Allocation only' }}</td>
                    <td>{{ $doc->journal?->total_credit ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No financial documents yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $documents->links() }}
</div></div>
@endsection
