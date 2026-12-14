@extends('module.core::layouts.app')
@section('title','Direct Vendor Bills')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold">Direct Vendor Bills</h1>
    @if(auth()->user()->hasPermissionTo('accounting.finance.post'))
        <a href="{{ route('finance.direct-vendor-bills.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm text-white">New Direct Vendor Bill</a>
    @endif
</div>
@if(session('status'))<p role="status" class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm">{{ session('status') }}</p>@endif
<div class="finance mt-5 overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr>@foreach(['Bill', 'Date', 'Vendor', 'Reference', 'Fabric / service', 'Total PKR', 'Status', 'PDF'] as $label)<th scope="col" class="p-3">{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($bills as $bill)
            <tr class="border-t border-line align-top">
                <td class="p-3"><a class="text-brand" href="{{ route('finance.show', $bill->document) }}">{{ $bill->document->number }}</a></td>
                <td class="p-3">{{ $bill->document->document_date->format('d M Y') }}</td>
                <td class="p-3">{{ $bill->vendor->party->legal_name }}</td>
                <td class="p-3">{{ $bill->reference ?? '—' }}</td>
                <td class="p-3"><x-erp.transaction-lines :lines="$summaries[$bill->document_id]['lines'] ?? []" /></td>
                <td class="p-3 tabular-nums">{{ $bill->total_pkr }}</td>
                <td class="p-3">{{ ucfirst($bill->document->status) }}</td>
                <td class="p-3"><a class="text-brand" href="{{ route('finance.document', [$bill->document, 'pdf']) }}">Download</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="p-4 text-slate-500">No direct vendor bills yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bills->links() }}</div>
@endsection
