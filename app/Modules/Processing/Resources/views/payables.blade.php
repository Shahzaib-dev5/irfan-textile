@extends('module.core::layouts.app')
@section('title','Contractor payable sources')
@section('content')
@include('module.processing::nav')
<h2 class="mb-4 mt-8 text-lg font-semibold">Contractor payable source documents</h2><p class="mb-4 text-sm text-slate-500">These are original bill amounts. Use Accounting & finance for payments, allocations and the current outstanding balance.</p>
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50"><tr>@foreach(['Bill','Contractor','Fabric / service','Due on','Original payable PKR'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach</tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($sources as $s)
            @php($bill = $s->journalLine->document)
            <tr class="align-top">
                <td class="p-4"><a class="whitespace-nowrap text-brand" href="{{ route('processing.show',$bill) }}">{{ $bill->number }}</a></td>
                <td class="p-4">{{ $s->journalLine->party->legal_name }}</td>
                <td class="p-4"><x-erp.transaction-lines :lines="$summaries[$bill->id]['lines'] ?? []" /></td>
                <td class="whitespace-nowrap p-4">{{ $s->due_on->format('d M Y') }}</td>
                <td class="p-4">{{ $s->original_amount }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-slate-500">No contractor bills posted.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $sources->links() }}</div>

@if(auth()->user()->hasPermissionTo('accounting.finance.view'))<div class="mt-4 flex flex-wrap gap-3"><a class="rounded-lg border border-line bg-white px-4 py-2 text-sm text-brand" href="{{ route('finance.report',['report'=>'open','control'=>'party_payable']) }}">Current unpaid bills / allocations</a>@if(auth()->user()->hasPermissionTo('accounting.finance.post'))<a class="rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('finance.create',['kind'=>'payment']) }}">Record actual payment</a>@endif</div>@endif
@endsection
