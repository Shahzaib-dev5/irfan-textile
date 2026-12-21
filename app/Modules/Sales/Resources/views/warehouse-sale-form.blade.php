@extends('module.core::layouts.app')
@section('title', isset($editing) ? 'Edit warehouse sale' : 'Sell warehouse stock')
@section('content')
@php
    $postedEdit = isset($editing) && $editing->status === 'posted';
    $defaults = $defaults ?? [];
    $customer = $customers->firstWhere('id', $customerId);
    $field = 'mt-1 block w-full min-w-0 rounded-lg border border-line bg-white px-3 py-2 text-sm';
@endphp
<div class="mx-auto max-w-6xl space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">{{ isset($editing) ? 'Edit warehouse sale' : 'Sell warehouse stock' }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $postedEdit ? 'Confirm to reverse the original dispatch and invoice and post the replacement.' : 'Choose released stock and confirm to issue an invoice.' }}</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('sales.warehouse-sales.index') }}" class="rounded-lg border border-line bg-white px-3 py-2 font-semibold text-brand">Warehouse sales</a>
            @unless(isset($editing))
                <a href="{{ route('sales.create', ['kind' => 'dispatch', 'customer' => $customerId]) }}" class="rounded-lg border border-line bg-white px-3 py-2">Dispatch from order</a>
            @endunless
        </div>
    </header>

    <section class="rounded-xl border border-line bg-white p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">Customer</h2>
            @if(auth()->user()->hasPermissionTo('sales.customer.manage'))
                <button type="button" id="open-customer-dialog" class="text-sm font-semibold text-brand">+ Add customer</button>
            @endif
        </div>
        <form id="sales-customer-picker" method="get" action="{{ isset($editing) ? route('sales.warehouse-sales.edit', $editing) : route('sales.create') }}" class="mt-3 max-w-2xl">
            @unless(isset($editing))
                <input type="hidden" name="kind" value="dispatch">
                <input type="hidden" name="direct" value="1">
            @endunless
            <x-erp.party-search label="Search customers">
                <select id="customer-select" aria-label="Customer" name="customer" onchange="this.form.requestSubmit()" class="{{ $field }}">
                    <option value="">Choose customer</option>
                    @foreach($customers as $choice)
                        <option value="{{ $choice->id }}" @selected($customerId === $choice->id)>{{ $choice->party->legal_name }} / {{ $choice->party->code }}</option>
                    @endforeach
                </select>
            </x-erp.party-search>
            <noscript><button class="mt-2 rounded-lg border border-line px-3 py-2 text-sm">Continue</button></noscript>
        </form>
        @if($customer)
            <p class="mt-3 text-sm text-slate-500">
                {{ $customer->customerProfile->paymentTerm?->name }}
                @if($customer->party->phone) &middot; {{ $customer->party->phone }} @endif
                @if($customer->customerProfile->credit_hold)
                    <strong class="text-rose-700">&middot; Credit hold</strong>
                @endif
            </p>
        @endif
    </section>
    @include('module.sales::customer-dialog')

    @if($customer)
        <form method="post" action="{{ isset($editing) ? route('sales.warehouse-sales.update', $editing) : route('sales.store') }}"
            x-data="salesForm(@js(old('lines', $defaults['lines'] ?? [])), @js($sources), @js($positions), '', @js(old('warehouse_id', $defaults['warehouse_id'] ?? '')), true)"
            class="grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(16rem,1fr)]">
            @csrf
            @isset($editing)
                @method('PUT')
                <input type="hidden" name="lock_version" value="{{ $editing->lock_version }}">
            @endisset
            <input type="hidden" name="kind" value="dispatch">
            <input type="hidden" name="direct_dispatch" value="1">
            <input type="hidden" name="customer_party_role_id" value="{{ $customerId }}">
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="min-w-0 space-y-5">
                <section class="rounded-xl border border-line bg-white p-4 sm:p-5">
                    <h2 class="font-semibold">Sale details</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <label class="text-sm font-medium">{{ $postedEdit ? 'Correction date' : 'Sale date' }}
                            <input required type="date" name="document_date" value="{{ old('document_date', $defaults['document_date'] ?? \App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}" class="{{ $field }}">
                        </label>
                        <x-erp.main-warehouse-field name="warehouse_id" :warehouse="true" :required="false" model="warehouseId" @change="setWarehouse($event.target.value)" />
                        <label class="text-sm font-medium sm:col-span-2">Delivery address
                            <input required name="ship_to_snapshot" value="{{ old('ship_to_snapshot', $defaults['ship_to_snapshot'] ?? $customer->party->legal_name) }}" class="{{ $field }}">
                        </label>
                    </div>
                    <details class="mt-4 border-t border-line pt-3" @if(old('carrier', $defaults['carrier'] ?? null) || old('tracking_reference', $defaults['tracking_reference'] ?? null) || old('notes', $defaults['notes'] ?? null)) open @endif>
                        <summary class="cursor-pointer text-sm font-medium">Shipping and notes</summary>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <label class="text-sm">Carrier <input name="carrier" maxlength="150" value="{{ old('carrier', $defaults['carrier'] ?? '') }}" class="{{ $field }}"></label>
                            <label class="text-sm">Tracking reference <input name="tracking_reference" maxlength="100" value="{{ old('tracking_reference', $defaults['tracking_reference'] ?? '') }}" class="{{ $field }}"></label>
                            <label class="text-sm sm:col-span-2">Notes <textarea name="notes" rows="2" maxlength="5000" class="{{ $field }}">{{ old('notes', $defaults['notes'] ?? '') }}</textarea></label>
                        </div>
                    </details>
                </section>

                <section class="min-w-0 rounded-xl border border-line bg-white p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-semibold">Stock items</h2>
                        <button type="button" @click="add()" :disabled="lines.length >= 100" class="rounded-lg border border-line px-3 py-2 text-sm font-semibold text-brand disabled:opacity-50">+ Add line</button>
                    </div>
                    <p x-show="visibleSources().length === 0" class="mt-3 text-sm text-slate-500">No released stock is available for the selected warehouse.</p>
                    <div class="mt-3 space-y-3">
                        <template x-for="(line, index) in lines" :key="line.key">
                            <fieldset class="min-w-0 rounded-lg border border-line p-3 sm:p-4">
                                <legend class="px-1 text-sm font-semibold" x-text="'Line ' + (index + 1)"></legend>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <x-erp.party-search label="Search by SKU or item name">
                                        <label class="text-sm font-medium">Finished item
                                            <select required :name="'lines['+index+'][item_id]'" x-model="line.item_id" @change="line.stock_position_id = ''; line.description = ''" class="{{ $field }}">
                                                <option value="">Choose finished item</option>
                                                <template x-for="item in visibleSources()" :key="item.id"><option :value="item.id" x-text="item.label"></option></template>
                                            </select>
                                        </label>
                                    </x-erp.party-search>
                                    <x-erp.party-search label="Search by lot number, SKU or warehouse code">
                                        <label class="text-sm font-medium">Warehouse lot
                                            <select required :name="'lines['+index+'][stock_position_id]'" x-model="line.stock_position_id" :disabled="!line.item_id" class="{{ $field }}">
                                                <option value="">Choose actual stock lot</option>
                                                <template x-for="lot in positionsFor(line)" :key="lot.id"><option :value="lot.id" x-text="lot.sale_label"></option></template>
                                            </select>
                                        </label>
                                    </x-erp.party-search>
                                </div>
                                <input type="hidden" :name="'lines['+index+'][description]'" x-model="line.description">
                                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    <label class="text-sm">Quantity <input required type="number" min="1" step="1" :name="'lines['+index+'][base_quantity]'" x-model="line.base_quantity" class="{{ $field }}"></label>
                                    <label class="text-sm">Unit price (PKR) <input required type="number" min="0" step="0.00000001" :name="'lines['+index+'][unit_price]'" x-model="line.unit_price" class="{{ $field }}"></label>
                                    <label class="text-sm">Discount (PKR) <input type="number" min="0" step="0.0001" :name="'lines['+index+'][discount_amount]'" x-model="line.discount_amount" class="{{ $field }}"></label>
                                </div>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <span class="font-semibold tabular-nums">PKR <span x-text="estimate(line)"></span></span>
                                    <button type="button" x-show="lines.length > 1" @click="remove(line.key)" class="text-rose-700">Remove line</button>
                                </div>
                            </fieldset>
                        </template>
                    </div>
                </section>
            </div>

            <section class="rounded-xl border border-line bg-white p-4 sm:p-5 lg:sticky lg:top-20">
                <h2 class="font-semibold">Invoice summary</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Stock lines</dt><dd x-text="lines.length"></dd></div>
                    <div class="flex justify-between gap-3 border-t border-line pt-3"><dt class="font-semibold">Estimated total</dt><dd class="font-semibold tabular-nums">PKR <span x-text="estimatedTotal()"></span></dd></div>
                </dl>
                <p class="mt-3 text-sm text-slate-500">Record customer payments in Finance.</p>
                <div class="mt-4 flex flex-col gap-2">
                    @if(auth()->user()->hasPermissionTo('sales.documents.confirm'))
                        <button name="intent" value="confirm" :disabled="visibleSources().length === 0" class="rounded-lg bg-brand px-4 py-3 text-sm font-semibold text-white disabled:opacity-50">{{ $postedEdit ? 'Confirm replacement invoice' : 'Confirm dispatch and create invoice' }}</button>
                    @endif
                    @unless($postedEdit)
                        <button name="intent" value="draft" :disabled="visibleSources().length === 0" class="rounded-lg border border-line px-4 py-2 text-sm disabled:opacity-50">{{ isset($editing) ? 'Save draft changes' : 'Save for later' }}</button>
                    @endunless
                </div>
            </section>
        </form>
    @endif
</div>
@endsection
