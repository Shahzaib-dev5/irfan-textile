@extends('module.core::layouts.app')
@section('title', $title)
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-semibold">{{ $title }}s</h1>
    @if(auth()->user()->hasPermissionTo('accounting.finance.post'))
        <a class="rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ $kind === 'expense' ? route('finance.expenses.create') : route('finance.create', ['kind' => $kind]) }}">New {{ strtolower($title) }}</a>
    @endif
</div>
@if(session('status'))<p role="status" class="mt-4 rounded-lg border border-line p-3 text-sm">{{ session('status') }}</p>@endif
@error('voucher')<p role="alert" class="mt-4 text-sm text-red-600">{{ $message }}</p>@enderror
<form class="finance mt-4 flex flex-wrap items-end gap-2" method="GET" action="{{ route('finance.vouchers.index', $kind) }}">
    <label>Voucher number<input name="search" value="{{ request('search') }}" maxlength="100"></label>
    <button type="submit">Search</button>
    @if(request('search'))<a class="pb-2 text-sm text-brand" href="{{ route('finance.vouchers.index', $kind) }}">Clear</a>@endif
</form>
<div class="finance mt-4 overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead><tr>
            @foreach(['Voucher', 'Date', $kind === 'expense' ? 'Expense account' : 'Party', 'Cash / bank', 'Description', 'Amount PKR', 'Status', 'Actions'] as $label)
                <th scope="col">{{ $label }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @forelse($documents as $document)
                @php
                    $journal = $document->journal;
                    $partyLine = $journal?->lines->first(fn ($line) => $line->party !== null);
                    $cashLine = $journal?->lines->first(fn ($line) => $line->account->control_type === 'bank_cash');
                    $expenseLine = $journal?->lines->first(fn ($line) => $line->account->account_type === 'expense');
                    $canReverse = $document->status === 'posted' && ! $document->linked_sale && auth()->user()->hasPermissionTo('accounting.finance.reverse');
                @endphp
                <tr class="align-top">
                    <td class="whitespace-nowrap"><a class="text-brand" href="{{ route('finance.show', $document) }}">{{ $document->number }}</a></td>
                    <td class="whitespace-nowrap">{{ $document->document_date->format('d M Y') }}</td>
                    <td>{{ ($kind === 'expense' ? $expenseLine?->account->name : $partyLine?->party->legal_name) ?? '—' }}</td>
                    <td>{{ $cashLine?->account->name ?? '—' }}</td>
                    <td>{{ $journal?->description }}</td>
                    <td class="tabular-nums">{{ $journal?->total_debit }}</td>
                    <td>{{ ucfirst($document->status) }}</td>
                    <td>
                        <div class="flex flex-wrap gap-2">
                            <a class="text-brand" href="{{ route('finance.show', $document) }}">View</a>
                            @if($canReverse && auth()->user()->hasPermissionTo('accounting.finance.post'))
                                <a class="text-brand" href="{{ route('finance.vouchers.edit', [$kind, $document]) }}">Edit</a>
                            @endif
                            @if($canReverse)
                                <a class="text-red-600" href="{{ route('finance.vouchers.delete', [$kind, $document]) }}">Delete</a>
                            @endif
                            @if($document->linked_sale)<span class="text-slate-500">Direct sale receipt</span>@endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">No matching vouchers.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $documents->links() }}</div>
@endsection
