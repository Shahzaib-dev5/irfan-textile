@extends('module.core::layouts.app')
@section('title','New Direct Vendor Bill')
@section('content')
@php
    $units = $services->mapWithKeys(fn ($service) => [$service->id => ['code' => $service->billingUnit->code, 'places' => min($service->billingUnit->decimal_places, 6)]]);
    $blank = ['processing_service_id'=>'', 'fabric_component'=>'', 'description'=>'', 'quantity'=>'', 'unit_price_pkr'=>'', 'discount_pkr'=>''];
    $initialLines = collect((array) old('lines'))->filter(fn ($line) => is_array($line))
        ->take(100)->map(fn ($line) => array_replace($blank, array_intersect_key($line, $blank)))->values()->all() ?: [$blank];
@endphp
<h1 class="text-2xl font-semibold">New Direct Vendor Bill</h1>
<p class="mt-2 text-sm text-slate-500">Record a vendor service payable and optionally pay it now.</p>
@if($errors->any())
<div role="alert" class="mt-4 rounded-lg border border-rose-300 p-3 text-sm text-rose-700">
    @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
</div>
@endif
<form method="POST" action="{{ route('finance.direct-vendor-bills.store') }}" class="mt-5 space-y-4"
    x-data="{
        lines: @js($initialLines).map((line, i) => ({...line, key: i})),
        blank: @js($blank), units: @js($units), nextKey: {{ count($initialLines) }},
        amount(line) { return Number((Number(line.quantity || 0) * Number(line.unit_price_pkr || 0)).toFixed(4)) - Number(line.discount_pkr || 0) },
        money(amount) { return amount.toLocaleString('en-PK', {minimumFractionDigits: 2, maximumFractionDigits: 4}) },
    }">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) Illuminate\Support\Str::uuid()) }}">
    <section class="grid gap-4 rounded-xl border border-line bg-white p-5 md:grid-cols-2">
        <x-erp.party-search label="Search vendors"><label class="text-sm">Vendor<select required name="vendor_party_role_id" class="mt-1 block w-full rounded-lg border-line">
            <option value="">Choose vendor</option>
            @foreach($vendors as $vendor)<option value="{{ $vendor->id }}" @selected(old('vendor_party_role_id') == $vendor->id)>{{ $vendor->party->code }} · {{ $vendor->party->legal_name }}</option>@endforeach
        </select></label></x-erp.party-search>
        <label class="text-sm">Bill date<input required type="date" name="document_date" value="{{ old('document_date', App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}" class="mt-1 block w-full rounded-lg border-line"></label>
        <label class="text-sm">Vendor invoice reference (optional)<input name="reference" maxlength="100" value="{{ old('reference') }}" class="mt-1 block w-full rounded-lg border-line"></label>
        <label class="text-sm">Due date (optional)<input type="date" name="due_on" value="{{ old('due_on') }}" class="mt-1 block w-full rounded-lg border-line"></label>
    </section>
    <noscript><p class="text-sm">Enable JavaScript to enter bill lines.</p></noscript>
    <div x-cloak class="space-y-4">
        <template x-for="(line, index) in lines" :key="line.key">
            <section class="rounded-xl border border-line bg-white p-5">
                <div class="mb-4 flex justify-between">
                    <h2 class="font-semibold" x-text="'Line ' + (index + 1)"></h2>
                    <button type="button" x-show="lines.length > 1" @click="lines.splice(index, 1)" class="text-sm text-rose-700">Remove line</button>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="text-sm">Service type<select required :name="'lines[' + index + '][processing_service_id]'" x-model="line.processing_service_id" class="mt-1 block w-full rounded-lg border-line">
                        <option value="">Choose service</option>
                        @foreach($services as $service)<option value="{{ $service->id }}">{{ $service->name }} / {{ $service->billingUnit->code }}</option>@endforeach
                    </select></label>
                    <label class="text-sm">Fabric component<input required maxlength="100" :name="'lines[' + index + '][fabric_component]'" x-model="line.fabric_component" placeholder="e.g. Dupatta" class="mt-1 block w-full rounded-lg border-line"></label>
                    <label class="text-sm">Quantity <span x-text="units[line.processing_service_id]?.code || ''"></span><input required type="number" :min="10 ** -(units[line.processing_service_id]?.places ?? 6)" :step="10 ** -(units[line.processing_service_id]?.places ?? 6)" :name="'lines[' + index + '][quantity]'" x-model="line.quantity" class="mt-1 block w-full rounded-lg border-line"></label>
                    <label class="text-sm">Rate per unit (PKR)<input required type="number" min="0.00000001" step="0.00000001" :name="'lines[' + index + '][unit_price_pkr]'" x-model="line.unit_price_pkr" class="mt-1 block w-full rounded-lg border-line"></label>
                    <label class="text-sm">Discount (PKR, optional)<input type="number" min="0" step="0.0001" :name="'lines[' + index + '][discount_pkr]'" x-model="line.discount_pkr" class="mt-1 block w-full rounded-lg border-line"></label>
                    <p class="self-end text-sm">Line net PKR <strong x-text="money(amount(line))"></strong></p>
                    <label class="text-sm sm:col-span-2 lg:col-span-3">Description (optional)<textarea rows="2" maxlength="500" :name="'lines[' + index + '][description]'" x-model="line.description" class="mt-1 block w-full rounded-lg border-line"></textarea></label>
                </div>
            </section>
        </template>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" :disabled="lines.length >= 100" @click="lines.push({...blank, key: nextKey++})" class="rounded-lg border border-line px-4 py-2 text-sm">Add line</button>
            <p class="text-sm">Bill total PKR <strong x-text="money(lines.reduce((sum, line) => sum + amount(line), 0))"></strong></p>
        </div>
    </div>
    <details class="rounded-xl border border-line bg-white p-5" @if(old('payment_amount') || old('bank_account_id') || $errors->hasAny(['payment_amount','bank_account_id'])) open @endif>
        <summary class="cursor-pointer font-semibold">Pay now (optional)</summary>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            <label class="text-sm">Payment amount (PKR)<input type="number" min="0.0001" step="0.0001" name="payment_amount" value="{{ old('payment_amount') }}" class="mt-1 block w-full rounded-lg border-line"></label>
            <label class="text-sm">Pay from<select name="bank_account_id" class="mt-1 block w-full rounded-lg border-line"><option value="">Choose cashbox or bank</option>
                @foreach($banks as $bank)<option value="{{ $bank->id }}" @selected(old('bank_account_id') == $bank->id)>{{ $bank->name }} ({{ $bank->account_kind }})</option>@endforeach
            </select></label>
            <label class="text-sm">Payment reference (optional)<input name="payment_reference" maxlength="100" value="{{ old('payment_reference') }}" class="mt-1 block w-full rounded-lg border-line"></label>
        </div>
        <p class="mt-3 text-xs text-slate-500">Enter the amount actually paid and select a cashbox or bank. The payment will be applied to this bill.</p>
    </details>
    <button type="submit" class="rounded-lg bg-brand px-5 py-3 text-sm text-white">Confirm Direct Vendor Bill</button>
    <a class="ml-3 text-sm text-brand" href="{{ route('finance.direct-vendor-bills.index') }}">Back to bills</a>
</form>
@endsection
