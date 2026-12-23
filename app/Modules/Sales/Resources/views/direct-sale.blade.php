@extends('module.core::layouts.app')
@section('title', $greyFabric ? 'Grey fabric sale invoice' : 'Direct sale')
@section('content')
@php
    $saleTitle = $greyFabric ? 'Grey fabric sale invoice' : 'Direct sale';
@endphp
<div class="flex flex-wrap items-start justify-between gap-4"><div><h1 class="text-3xl font-semibold">{{ isset($correctionDocument) ? 'Edit '.$saleTitle.' '.$correctionDocument->number : $saleTitle }}</h1><p class="mt-2 max-w-3xl text-sm text-slate-500">Create a customer invoice without changing warehouse stock. Receive the full amount, receive part now and keep the balance on credit, or place the full invoice on credit.</p></div><a href="{{ route('sales.index',['kind'=>'invoice']) }}" class="rounded-lg border border-line bg-white px-4 py-2 text-sm">Sales invoices</a></div>
@unless(isset($correctionDocument))
@unless($greyFabric)
<a href="{{ route('sales.create', ['kind' => 'dispatch', 'direct' => 1]) }}" class="mt-3 inline-block text-sm font-medium text-brand">Sell warehouse stock</a>
@endunless
@endunless
@if(!$greyFabric && !$suitUnit)<section class="mt-6 rounded-xl bg-amber-50 p-5 text-sm">The active SUIT unit is required before direct sales can be entered.</section>
@else
@php
$oldLines=old('lines',$defaults['lines'] ?? [['item_id'=>'','quantity'=>1,'unit_price'=>'','discount_type'=>'percent','discount_value'=>'']]);
$config = [
    'lines' => array_values((array) $oldLines),
    'items' => $items->map(fn ($item) => [
        'id' => $item->id, 'label' => $item->sku.' · '.$item->name,
        'unit' => $item->baseUnit->code, 'decimals' => $item->baseUnit->decimal_places,
    ])->values(),
    'payment' => old('payment_mode', $defaults['payment_mode'] ?? 'cash'),
    'paidAmount' => old('paid_amount', $defaults['paid_amount'] ?? ''),
    'overallDiscountType' => old('overall_discount_type', 'percent'),
    'overallDiscountValue' => old('overall_discount_value', ''),
    'greyFabric' => $greyFabric,
    'quickUrl' => route($greyFabric ? 'sales.grey-fabric-sale.items.store' : 'sales.direct-sale.items.store'),
    'greyUnitId' => (string) $greyUnits->first()?->id,
    'greyMeterId' => (string) $greyUnits->firstWhere('code', 'M')?->id,
    'greyCategoryId' => $greyFabric ? (string) $itemCategories->firstWhere('code', 'grey-fabric')?->id : '',
    'csrf' => csrf_token(),
];
@endphp
<form method="post" action="{{ isset($correctionDocument) ? route('sales.direct-sale.update',$correctionDocument) : route($greyFabric ? 'sales.grey-fabric-sale.store' : 'sales.direct-sale.store') }}" class="mt-6 space-y-5" x-data="directSale(@js($config))">@csrf
@if(isset($correctionDocument))
@method('PUT')
<input type="hidden" name="lock_version" value="{{ $correctionDocument->lock_version }}">
@endif
<input type="hidden" name="idempotency_key" value="{{ old('idempotency_key',(string)Illuminate\Support\Str::uuid()) }}">
<section class="rounded-xl border border-line bg-white p-5"><h2 class="font-semibold">Customer and payment</h2><div class="mt-4 grid gap-4 sm:grid-cols-2">
<x-erp.party-search label="Search customers"><label class="text-sm font-semibold">Customer<select required name="customer_party_role_id" class="mt-1 w-full rounded-lg border-line font-normal"><option value="">Select customer</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_party_role_id',$defaults['customer_party_role_id'] ?? null)==$customer->id)>{{ $customer->party->code }} · {{ $customer->party->legal_name }}</option>@endforeach</select></label></x-erp.party-search>
<label class="text-sm font-semibold">{{ isset($correctionDocument) ? 'Correction posting date' : 'Sale date' }}<input required type="date" name="document_date" value="{{ old('document_date',App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}" class="mt-1 w-full rounded-lg border-line font-normal"></label>
<label class="text-sm font-semibold">Payment<select required name="payment_mode" x-model="payment" class="mt-1 w-full rounded-lg border-line font-normal"><option value="cash">Paid cash now</option><option value="partial">Partially paid</option><option value="credit">On credit</option></select></label>
<label x-show="payment!=='credit'" class="text-sm font-semibold">Receive into cash box<select :required="payment!=='credit'" name="bank_account_id" class="mt-1 w-full rounded-lg border-line font-normal"><option value="">Select cash box</option>@foreach($cashAccounts as $account)<option value="{{ $account->id }}" @selected(old('bank_account_id',$defaults['bank_account_id'] ?? null)==$account->id)>{{ $account->code }} · {{ $account->name }}</option>@endforeach</select></label>
<label x-show="payment==='partial'" class="text-sm font-semibold">Amount paid now (PKR)<input :required="payment==='partial'" :disabled="payment!=='partial'" name="paid_amount" x-model="paidAmount" type="number" min="0.0001" :max="Math.max(0,Number(total())-0.0001)" step="0.0001" class="mt-1 w-full rounded-lg border-line font-normal"><span class="mt-1 block text-xs font-normal text-slate-500">Remaining PKR <strong x-text="remaining()"></strong> will stay in the customer ledger.</span></label>
<label class="text-sm font-semibold">Customer reference (optional)<input name="customer_reference" value="{{ old('customer_reference',$defaults['customer_reference'] ?? null) }}" class="mt-1 w-full rounded-lg border-line font-normal"></label>
<label class="text-sm font-semibold sm:col-span-2">Notes (optional)<textarea name="notes" class="mt-1 w-full rounded-lg border-line font-normal">{{ old('notes',$defaults['notes'] ?? null) }}</textarea></label>
</div></section>
<section class="rounded-xl border border-line bg-white p-5"><div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="font-semibold">{{ $greyFabric ? 'Grey fabric items' : 'Finished suits' }}</h2>
@if($greyFabric)
<p class="mt-1 text-xs text-slate-500">Enter quantity and price in the unit set on the Textile Item.</p>
@else
<p class="mt-1 text-xs text-slate-500">These lines are commercial only. They do not issue, reduce, reserve, or create stock.</p>
@endif
</div>
@can('create',App\Models\Item::class)
    @if($greyFabric)
        <button type="button" @click="openQuick()" :disabled="lines.length >= 100 && lines.every(line => line.item_id)"
            class="rounded-lg border border-line px-3 py-2 text-sm">Add grey fabric item</button>
    @else
        <button type="button" @click="quickOpen=true" class="rounded-lg border border-line px-3 py-2 text-sm">Add new finished item</button>
    @endif
@endcan
</div>
@if($greyFabric)
<p x-show="!items.length" class="mt-3 text-sm text-slate-500">Add an active grey fabric item before confirming this invoice.</p>
@endif
<template x-for="(line,index) in lines" :key="line.key"><div class="mt-4 grid gap-3 rounded-lg border border-line p-4 sm:grid-cols-6">
@if($greyFabric)
<x-erp.party-search class="sm:col-span-2" label="Search grey fabric by SKU or name">
    <label class="text-sm font-semibold">Grey fabric
        <select required :name="`lines[${index}][item_id]`" x-model="line.item_id" @change="line.quantity = ''; line.unit_price = ''" class="mt-1 w-full rounded-lg border-line font-normal">
            <option value="">Select grey fabric item</option>
            <template x-for="item in items" :key="item.id"><option :value="item.id" x-text="item.label"></option></template>
        </select>
    </label>
</x-erp.party-search>
<label class="text-sm font-semibold">
    <span x-text="unit(line) ? 'Quantity (' + unit(line) + ')' : 'Quantity'">Quantity</span>
    <input required type="number" :min="quantityStep(line)" :step="quantityStep(line)" max="999999999" :name="`lines[${index}][quantity]`" x-model="line.quantity" class="mt-1 w-full rounded-lg border-line font-normal">
</label>
<label class="text-sm font-semibold">
    <span x-text="unit(line) ? 'Rate (PKR per ' + unit(line) + ')' : 'Rate (PKR)'">Rate (PKR)</span>
    <input required type="number" min="0" step="0.00000001" :name="`lines[${index}][unit_price]`" x-model="line.unit_price" class="mt-1 w-full rounded-lg border-line font-normal">
</label>
@else
<label class="text-sm font-semibold sm:col-span-2">Finished item<select required :name="`lines[${index}][item_id]`" x-model="line.item_id" class="mt-1 w-full rounded-lg border-line font-normal"><option value="">Select finished item</option><template x-for="item in items" :key="item.id"><option :value="item.id" x-text="item.label"></option></template></select></label>
<label class="text-sm font-semibold">Suit quantity<input required type="number" min="1" step="1" :name="`lines[${index}][quantity]`" x-model="line.quantity" class="mt-1 w-full rounded-lg border-line font-normal"></label>
<label class="text-sm font-semibold">Rate PKR / suit<input required type="number" min="0" step="0.00000001" :name="`lines[${index}][unit_price]`" x-model="line.unit_price" class="mt-1 w-full rounded-lg border-line font-normal"></label>
@endif
<label class="text-sm font-semibold">Item discount<select :name="`lines[${index}][discount_type]`" x-model="line.discount_type" class="mt-1 w-full rounded-lg border-line font-normal"><option value="percent">Percentage %</option><option value="pkr">PKR amount</option></select></label>
<label class="text-sm font-semibold">Discount value<input type="number" min="0" :max="line.discount_type==='percent'?100:null" step="0.0001" :name="`lines[${index}][discount_value]`" x-model="line.discount_value" class="mt-1 w-full rounded-lg border-line font-normal"></label>
<div class="sm:col-span-6 flex flex-wrap items-center justify-between gap-3 text-sm"><span>Gross PKR <strong x-text="gross(line)"></strong> · Discount PKR <strong x-text="lineDiscount(line).toFixed(2)"></strong> · Net PKR <strong x-text="money(line)"></strong></span><button type="button" @click="remove(index)" x-show="lines.length>1" class="text-rose-700">Remove</button></div>
</div></template>
<div class="mt-4 grid items-end gap-3 rounded-lg bg-slate-50 p-4 sm:grid-cols-4"><div><button type="button" @click="add()" class="rounded-lg border border-line px-3 py-2 text-sm">Add another item</button></div><label class="text-sm font-semibold">Overall discount<select name="overall_discount_type" x-model="overallDiscountType" class="mt-1 w-full rounded-lg border-line font-normal"><option value="percent">Percentage %</option><option value="pkr">PKR amount</option></select></label><label class="text-sm font-semibold">Overall discount value<input name="overall_discount_value" x-model="overallDiscountValue" type="number" min="0" :max="overallDiscountType==='percent'?100:null" step="0.0001" class="mt-1 w-full rounded-lg border-line font-normal"></label><div class="text-right"><p class="text-xs text-slate-500">Applied after item discounts</p><p class="text-lg">Net invoice total PKR <strong x-text="total()"></strong></p></div></div></section>
<section class="rounded-xl bg-emerald-50 p-5"><h2 class="font-semibold">Confirm and generate invoice</h2><p class="mt-2 text-sm" x-text="payment==='cash'?'This will post and fully settle the invoice. The invoice will show the total as paid.':payment==='partial'?'This will post the invoice, receive PKR '+paidNow()+' now, and leave PKR '+remaining()+' on customer credit. Both amounts will be printed on the invoice.':'This will post the full invoice to customer credit. Record payment later with Finance → Cash receipt voucher.'"></p><button class="mt-4 rounded-lg bg-brand px-5 py-3 text-sm text-white">{{ isset($correctionDocument) ? 'Save changes' : ($greyFabric ? 'Confirm grey fabric sale' : 'Confirm direct sale') }}</button></section>
@if($greyFabric)
    @can('create', App\Models\Item::class)
        @include('module.sales::grey-fabric-item-dialog')
    @endcan
@else
<div x-show="quickOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"><section class="w-full max-w-xl rounded-xl bg-white p-6" @click.outside="quickOpen=false"><h2 class="text-lg font-semibold">Add finished item</h2><p class="mt-1 text-sm text-slate-500">Creates a reusable SUIT item identity only. It does not create stock.</p><div x-show="quickError" class="mt-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-700" x-text="quickError"></div><div class="mt-4 grid gap-4 sm:grid-cols-2"><label class="text-sm font-semibold">SKU<input x-model="quick.sku" class="mt-1 w-full rounded-lg border-line font-normal"></label><label class="text-sm font-semibold">Name<input x-model="quick.name" class="mt-1 w-full rounded-lg border-line font-normal"></label><label class="text-sm font-semibold sm:col-span-2">Category<select x-model="quick.category_id" class="mt-1 w-full rounded-lg border-line font-normal"><option value="">Select category</option>@foreach($itemCategories as $category)<option value="{{ $category->id }}">{{ $category->code }} · {{ $category->name }}</option>@endforeach</select></label></div><div class="mt-5 flex justify-end gap-3"><button type="button" @click="quickOpen=false" class="rounded-lg border border-line px-4 py-2 text-sm">Cancel</button><button type="button" @click="saveQuick()" :disabled="quickBusy" class="rounded-lg bg-brand px-4 py-2 text-sm text-white" x-text="quickBusy?'Saving…':'Add and select'"></button></div></section></div>
@endif
</form>
@endif
@endsection
