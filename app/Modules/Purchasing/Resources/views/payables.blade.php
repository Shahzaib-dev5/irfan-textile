@extends('module.core::layouts.app')
@section('title','Supplier payable sources')
@section('content')
@include('module.purchasing::nav')
<h1 class="text-2xl font-semibold">Supplier payable sources</h1><p class="mb-6 mt-2 text-sm text-slate-500">Posted matched bills create one payable source each. Payments, allocations and supplier credits are separate future workflows.</p>
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b bg-slate-50"><tr>@foreach(['Supplier','Source document','Fabric / items','Due','Original payable PKR'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($sources as $source)
            @php($bill = $source->journalLine->document)
            <tr class="align-top">
                <td class="p-4">{{ $source->journalLine->party->legal_name }}</td>
                <td class="p-4"><a class="whitespace-nowrap text-brand" href="{{ route('purchasing.bills.show',$bill) }}">{{ $bill->number }}</a></td>
                <td class="p-4"><x-erp.transaction-lines :lines="$summaries[$bill->id]['lines'] ?? []" /></td>
                <td class="whitespace-nowrap p-4">{{ $source->due_on->format('d M Y') }}</td>
                <td class="p-4">{{ $source->original_amount }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-8 text-slate-500">No supplier payable source documents yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $sources->links() }}</div>
@if(auth()->user()->hasPermissionTo('accounting.finance.view'))<div class="mt-4 flex flex-wrap gap-3"><a class="rounded-lg border border-line bg-white px-4 py-2 text-sm text-brand" href="{{ route('finance.report',['report'=>'open','control'=>'party_payable']) }}">Current unpaid bills / allocations</a>@if(auth()->user()->hasPermissionTo('accounting.finance.post'))<a class="rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('finance.create',['kind'=>'payment']) }}">Record actual payment</a>@endif</div>@endif
@endsection
