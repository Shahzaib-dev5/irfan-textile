@extends('module.core::layouts.app')
@section('title', 'Warehouse sales')
@section('content')
@php
    $operator = auth()->user();
    $canManage = $operator->hasPermissionTo('sales.documents.manage');
    $canReverse = $canManage && $operator->hasPermissionTo('sales.documents.confirm') && $operator->hasPermissionTo('accounting.finance.reverse');
@endphp
<div class="mx-auto max-w-7xl space-y-5">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Warehouse sales</h1>
        @if($canManage)
            <a href="{{ route('sales.create', ['kind' => 'dispatch', 'direct' => 1]) }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white">New warehouse sale</a>
        @endif
    </header>
    <form method="get" class="flex flex-wrap items-end gap-3 rounded-xl border border-line bg-white p-4">
        <label class="w-full text-sm sm:w-auto">Search
            <input name="q" value="{{ request('q') }}" placeholder="Dispatch number or customer" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 sm:w-64">
        </label>
        <label class="text-sm">Status
            <select name="status" class="mt-1 block rounded-lg border border-line px-3 py-2">
                <option value="">All statuses</option>
                @foreach(['posted' => 'Confirmed', 'draft' => 'Draft', 'cancelled' => 'Cancelled', 'reversed' => 'Reversed'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded-lg border border-line px-4 py-2 text-sm font-semibold">Filter</button>
    </form>
    <div class="overflow-x-auto rounded-xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    @foreach(['Dispatch', 'Customer', 'Stock sold', 'Invoice', 'Status', 'Actions'] as $label)
                        <th scope="col" class="px-4 py-3">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse($records as $record)
                    @php
                        $matched = $record->salesDispatch->lines->flatMap->invoiceMatches
                            ->map(fn ($match) => $invoices->get($match->line->document_id))->filter()->unique('id');
                        $canEdit = $record->status === 'draft' ? $canManage : ($record->status === 'posted' && $canReverse);
                        $prompt = $record->status === 'draft'
                            ? 'Delete this saved draft?'
                            : 'Void this warehouse sale? The stock and financial entries will be reversed.';
                    @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap p-4">
                            <a class="font-semibold text-brand" href="{{ route('sales.show', $record) }}">{{ $record->number ?? 'Draft #'.$record->id }}</a>
                            <p class="mt-1 text-xs text-slate-500">{{ $record->document_date->format('d M Y') }}</p>
                        </td>
                        <td class="min-w-32 p-4">{{ $summaries[$record->id]['party'] ?? '' }}</td>
                        <td class="min-w-40 p-4"><x-erp.transaction-lines :lines="$summaries[$record->id]['lines'] ?? []" /></td>
                        <td class="whitespace-nowrap p-4">
                            @forelse($matched as $invoice)
                                <div class="mb-1 flex items-center gap-2">
                                    <a href="{{ route('sales.show', $invoice) }}" class="font-medium text-brand">{{ $invoice->number }}</a>
                                    <a href="{{ route('sales.document', [$invoice, 'pdf']) }}" class="text-xs text-slate-500" aria-label="Download invoice {{ $invoice->number }}">PDF</a>
                                </div>
                            @empty
                                <span class="text-slate-500">—</span>
                            @endforelse
                        </td>
                        <td class="whitespace-nowrap p-4">{{ \App\Modules\Core\Support\DocumentPresentation::status($record->status) }}</td>
                        <td class="p-4">
                            @if($canEdit)
                                <div class="flex gap-3">
                                    <a href="{{ route('sales.warehouse-sales.edit', $record) }}" class="font-semibold text-brand">Edit</a>
                                    <form method="post" action="{{ route('sales.warehouse-sales.destroy', $record) }}" data-confirm="{{ $prompt }}" onsubmit="return window.confirm(this.dataset.confirm)">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="lock_version" value="{{ $record->lock_version }}">
                                        <button class="font-semibold text-rose-700">{{ $record->status === 'draft' ? 'Delete' : 'Void' }}</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-slate-500">No warehouse sales match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</div>
@endsection
