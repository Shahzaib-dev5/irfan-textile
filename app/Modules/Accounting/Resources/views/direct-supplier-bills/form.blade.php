@extends('module.core::layouts.app')
@section('title', $bill ? 'Edit Direct Supplier Bill' : 'New Direct Supplier Bill')
@section('content')
@php
    $blank = ['product' => '', 'unit_code' => 'm', 'quantity' => '', 'unit_price_pkr' => '', 'discount_pkr' => ''];
    $initialLines = collect((array) old('lines', $bill?->lines->toArray() ?? []))->filter(fn ($line) => is_array($line))
        ->take(100)->map(fn ($line) => array_replace($blank, array_intersect_key($line, $blank)))->values()->all() ?: [$blank];
    $businessDate = App\Modules\Inventory\Services\InventoryGuard::businessDate();
    $originalDate = $bill?->document->document_date->toDateString();
@endphp
<h1 class="text-2xl font-semibold">{{ $bill ? 'Edit Direct Supplier Bill '.$bill->document->number : 'New Direct Supplier Bill' }}</h1>
@if($bill)
    <p class="mt-2 text-sm text-slate-600">Saving reverses the original bill on the correction date and posts a replacement using the bill date below. Any applied payment becomes available to reapply.</p>
@else
    <p class="mt-2 text-sm text-slate-600">Record a previous textile bill in the supplier ledger without receiving stock.</p>
@endif
@if($errors->any())
    <div role="alert" class="mt-4 rounded-lg border border-rose-300 p-3 text-sm text-rose-700">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
<form method="POST" action="{{ $bill ? route('finance.direct-supplier-bills.update', $bill) : route('finance.direct-supplier-bills.store') }}" class="mt-5 space-y-4"
    x-data="{
        lines: @js($initialLines).map((line, i) => ({...line, key: i})),
        blank: @js($blank), nextKey: {{ count($initialLines) }},
        amount(line) {
            const gross = Number(line.quantity || 0) * Number(line.unit_price_pkr || 0)
            return Math.round(gross * 10000) / 10000 - Number(line.discount_pkr || 0)
        },
        money(amount) { return amount.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 4}) },
    }">
    @csrf
    @if($bill) @method('PATCH') @endif
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) Illuminate\Support\Str::uuid()) }}">
    <section class="grid gap-4 rounded-xl border border-line bg-white p-5 md:grid-cols-2">
        <x-erp.party-search label="Search suppliers"><label class="text-sm">Supplier party
            <select required name="supplier_party_role_id" class="mt-1 block w-full rounded-lg border-line">
                <option value="">Choose supplier</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected(old('supplier_party_role_id', $bill?->supplier_party_role_id) == $supplier->id)>{{ $supplier->party->code }} · {{ $supplier->party->legal_name }}</option>
                @endforeach
            </select>
        </label></x-erp.party-search>
        <label class="text-sm">Bill date<input required type="date" name="document_date" max="{{ $businessDate }}" value="{{ old('document_date', $originalDate ?? $businessDate) }}" class="mt-1 block w-full rounded-lg border-line"></label>
        <label class="text-sm">Supplier invoice reference (optional)<input name="reference" maxlength="100" value="{{ old('reference', $bill?->reference) }}" class="mt-1 block w-full rounded-lg border-line"></label>
        @if($bill)
            <label class="text-sm">Correction date<input required type="date" name="correction_date" min="{{ $originalDate }}" max="{{ $businessDate }}" value="{{ old('correction_date', $originalDate) }}" class="mt-1 block w-full rounded-lg border-line"></label>
        @endif
    </section>
    <noscript><p class="text-sm">Enable JavaScript to enter bill lines.</p></noscript>
    <div x-cloak class="space-y-4">
        <template x-for="(line, index) in lines" :key="line.key">
            <section class="rounded-xl border border-line bg-white p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="text-sm">Product<input required maxlength="250" :name="'lines[' + index + '][product]'" x-model="line.product" placeholder="Type product name" class="mt-1 block w-full rounded-lg border-line"></label>
                    <label class="text-sm">Quantity<input required type="number" :min="line.unit_code === 'm' ? '0.000001' : '1'" :step="line.unit_code === 'm' ? '0.000001' : '1'" :name="'lines[' + index + '][quantity]'" x-model="line.quantity" class="mt-1 block w-full rounded-lg border-line"></label>
                    <label class="text-sm">Unit
                        <select :name="'lines[' + index + '][unit_code]'" x-model="line.unit_code" class="mt-1 block w-full rounded-lg border-line">
                            <option value="m">m (meters)</option><option value="pc">pc (pieces)</option><option value="suit">suit</option>
                        </select>
                    </label>
                    <label class="text-sm">Rate per unit (PKR)<input required type="number" min="0.00000001" step="0.00000001" :name="'lines[' + index + '][unit_price_pkr]'" x-model="line.unit_price_pkr" class="mt-1 block w-full rounded-lg border-line"></label>
                    <label class="text-sm">Line discount (PKR, optional)<input type="number" min="0" step="0.0001" :name="'lines[' + index + '][discount_pkr]'" x-model="line.discount_pkr" class="mt-1 block w-full rounded-lg border-line"></label>
                    <div class="flex items-end justify-between gap-2 text-sm">
                        <p>Line net PKR <strong x-text="money(amount(line))"></strong></p>
                        <button type="button" x-show="lines.length > 1" @click="lines.splice(index, 1)" class="text-rose-700">Remove line</button>
                    </div>
                </div>
            </section>
        </template>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" :disabled="lines.length >= 100" @click="lines.push({...blank, key: nextKey++})" class="rounded-lg border border-line px-4 py-2 text-sm">Add product</button>
            <p class="text-sm">Bill total PKR <strong x-text="money(lines.reduce((sum, line) => sum + amount(line), 0))"></strong></p>
        </div>
        <button type="submit" class="rounded-lg bg-brand px-5 py-3 text-sm text-white">{{ $bill ? 'Save corrected bill' : 'Confirm Direct Supplier Bill' }}</button>
        <a class="ml-3 text-sm text-brand" href="{{ $bill ? route('finance.show', $bill->document) : route('finance.direct-supplier-bills.index') }}">Cancel</a>
    </div>
</form>
@endsection
