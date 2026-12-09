@extends('module.core::layouts.app')
@section('title', 'Direct Supplier Bills')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold">Direct Supplier Bills</h1>
    @if(auth()->user()->hasPermissionTo('accounting.finance.post'))
        <a href="{{ route('finance.direct-supplier-bills.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm text-white">New Direct Supplier Bill</a>
    @endif
</div>
@if(session('status'))<p role="status" class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm">{{ session('status') }}</p>@endif
<div class="finance mt-5 overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr>@foreach(['Bill', 'Date', 'Supplier', 'Reference', 'Products', 'Total PKR', 'Status', 'Actions'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($bills as $bill)
            @php($summary = $summaries[$bill->document_id])
            <tr class="align-top">
                <td><a class="text-brand" href="{{ route('finance.show', $bill->document) }}">{{ $bill->document->number }}</a></td>
                <td>{{ $bill->document->document_date->format('d M Y') }}</td>
                <td>{{ $summary['party'] }}</td>
                <td>{{ $bill->reference }}</td>
                <td><x-erp.transaction-lines :lines="$summary['lines']" /></td>
                <td class="tabular-nums">{{ $bill->total_pkr }}</td>
                <td>{{ ucfirst($bill->document->status) }}</td>
                <td>
                    <a class="inline-block whitespace-nowrap rounded-lg border border-line px-2 py-1 text-brand" href="{{ route('finance.document', [$bill->document, 'pdf-view']) }}" target="_blank" rel="noopener">View PDF</a>
                    <a class="ml-2 text-brand" href="{{ route('finance.document', [$bill->document, 'pdf']) }}">Download</a>
                    @if($bill->document->status === 'posted' && auth()->user()->hasPermissionTo('accounting.finance.post') && auth()->user()->hasPermissionTo('accounting.finance.reverse'))
                        <a class="ml-2 text-brand" href="{{ route('finance.direct-supplier-bills.edit', $bill) }}">Edit</a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="p-4 text-slate-500">No direct supplier bills yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bills->links() }}</div>
@endsection
