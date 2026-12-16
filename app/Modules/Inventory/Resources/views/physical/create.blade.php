@extends('module.core::layouts.app')
@section('title', 'Add ready suits')

@section('content')
<div class="mx-auto max-w-3xl">
    <a class="inline-flex items-center gap-1 text-sm text-slate-600 underline underline-offset-2" href="{{ route('physical-stock.index') }}">
        <span aria-hidden="true">←</span> Back to physical suit stock
    </a>
    <h1 class="mb-5 mt-2 text-2xl font-semibold tracking-tight">Add ready suits</h1>

    @if($errors->any())
        <ul role="alert" class="mb-4 list-inside list-disc rounded-lg bg-rose-50 p-4 text-sm text-rose-800">
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('physical-stock.store') }}" class="space-y-3"
        x-data="{ source: @js(old('source', 'made')), rows: @js(array_values(old('materials', [['stock_position_id' => '', 'quantity' => '']]))) }">
        @csrf
        <input type="hidden" name="request_key" value="{{ old('request_key', (string) Illuminate\Support\Str::uuid()) }}">

        <section class="rounded-xl border border-line bg-white p-4 sm:p-5">
            <fieldset class="min-w-0">
                <legend class="mb-3 text-sm font-semibold">Stock source</legend>
                <div class="grid gap-3 min-[480px]:grid-cols-2">
                    @foreach(['made' => ['New suits', 'Made from our material'], 'opening' => ['Existing suits', 'Already in stock at system opening']] as $value => [$label, $description])
                        <label class="relative block cursor-pointer">
                            <input type="radio" name="source" value="{{ $value }}" x-model="source"
                                @checked(old('source', 'made') === $value) class="peer absolute left-3 top-3.5 size-4 accent-brand">
                            <span class="block h-full rounded-lg border border-line py-2.5 pl-9 pr-3 hover:bg-slate-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand peer-checked:bg-brand/15 peer-checked:ring-1 peer-checked:ring-brand">
                                <span class="block text-sm font-semibold">{{ $label }}</span>
                                <span class="block text-xs text-slate-600">{{ $description }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </section>

        <section class="space-y-3 rounded-xl border border-line bg-white p-4 sm:p-5" aria-labelledby="ready-suit-item-details">
            <h2 id="ready-suit-item-details" class="text-sm font-semibold">Item and quantity</h2>
            @php($chosenItem = $items->firstWhere('id', $selectedItem))
            <div x-data>
                <label for="ready-suit-item" class="mb-1 block text-sm font-medium">Finished textile item</label>
                <div class="flex items-start gap-2">
                    <input type="hidden" name="item_id" x-ref="itemId" value="{{ $chosenItem?->id }}">
                    <input required id="ready-suit-item" list="ready-suit-item-options" autocomplete="off" type="text"
                        value="{{ $chosenItem?->readySuitLabel() }}" placeholder="Search and choose an item"
                        x-on:input="
                            const match = Array.from($el.list.options).find(option => option.value === $el.value);
                            $refs.itemId.value = match?.dataset.itemId ?? '';
                            $el.setCustomValidity($el.value && !match ? 'Choose a finished textile item from the list.' : '');
                        "
                        class="h-10 w-full min-w-0 flex-1 rounded-lg border border-line bg-slate-50 px-3 text-sm">
                    <datalist id="ready-suit-item-options">
                        @foreach($items as $item)
                            <option value="{{ $item->readySuitLabel() }}" data-item-id="{{ $item->id }}"></option>
                        @endforeach
                    </datalist>
                    @if($canCreateItem)
                        <button type="button" id="open-ready-suit-item" class="min-h-10 shrink-0 rounded-lg border border-line px-3 text-sm font-semibold hover:bg-slate-50"><span aria-hidden="true">+</span> New item</button>
                    @endif
                </div>
            </div>

            <div class="grid gap-3 min-[480px]:grid-cols-[0.8fr_1fr_1fr]">
                <label class="block text-sm font-medium">Suit quantity
                    <input required type="number" min="1" step="1" name="quantity" value="{{ old('quantity') }}" placeholder="0"
                        class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3 text-base font-semibold tabular-nums">
                </label>
                <div class="min-w-0 [&_label]:font-medium [&_select]:h-10 [&_select]:bg-slate-50">
                    <x-erp.main-warehouse-field name="warehouse_location_id" />
                </div>
                <label class="block text-sm font-medium">Date
                    <input required type="date" name="document_date" value="{{ old('document_date', App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}"
                        class="mt-1 block h-10 w-full min-w-0 rounded-lg border border-line bg-slate-50 px-3">
                </label>
            </div>
        </section>

        <section class="space-y-3 rounded-xl border border-line bg-white p-4 sm:p-5" aria-labelledby="ready-suit-quality">
            <h2 id="ready-suit-quality" class="text-sm font-semibold">Quality and traceability</h2>
            <div class="grid gap-3 min-[480px]:grid-cols-3">
                <label class="block text-sm font-medium">Quality
                    <select name="quality_status" class="mt-1 block h-10 w-full min-w-0 rounded-lg border border-line bg-slate-50 px-3">
                        @foreach(['pending' => 'Pending inspection', 'released' => 'Inspected and ready for sale', 'held' => 'Held', 'rejected' => 'Rejected'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('quality_status', 'released') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium">Batch number <span class="font-normal text-slate-500">(optional)</span>
                    <input maxlength="50" name="batch_number" value="{{ old('batch_number') }}" placeholder="Generated if left blank"
                        class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3">
                </label>
                <label class="block text-sm font-medium">Vol no / reference <span class="font-normal text-slate-500">(optional)</span>
                    <input maxlength="100" name="volume_reference" value="{{ old('volume_reference') }}"
                        class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3">
                </label>
            </div>
            <label class="block text-sm font-medium">Source / inspection notes <span class="font-normal text-slate-500">(optional)</span>
                <textarea rows="2" minlength="5" maxlength="1000" name="remarks"
                    class="mt-1 block min-h-[4.75rem] w-full rounded-lg border border-line bg-slate-50 px-3 py-2">{{ old('remarks') }}</textarea>
            </label>
        </section>

        <fieldset x-cloak :class="{ hidden: source !== 'opening' }" :disabled="source !== 'opening'"
            class="min-w-0 rounded-xl border border-line bg-white p-4 sm:p-5" aria-labelledby="ready-suit-opening">
            <h2 id="ready-suit-opening" class="text-sm font-semibold">Opening stock details</h2>
            <p class="mt-1 text-xs text-slate-600">Record each opening quantity once.</p>
            <div class="mt-3 grid gap-3 min-[480px]:grid-cols-2">
                <label class="block text-sm font-medium">Opening schedule reference <span class="font-normal text-slate-500">(optional)</span>
                    <input name="reference" maxlength="120" value="{{ old('reference') }}"
                        class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3">
                </label>
                <div>
                    <label for="ready-suit-unit-cost" class="block text-sm font-medium">Cost per suit, PKR <span class="font-normal text-slate-500">(optional)</span></label>
                    <input type="number" min="0" step="0.00000001" name="unit_cost" id="ready-suit-unit-cost" value="{{ old('unit_cost') }}"
                        aria-describedby="ready-suit-cost-help" placeholder="0"
                        class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3">
                    <p id="ready-suit-cost-help" class="mt-1 text-xs text-slate-600">Left blank, it records PKR 0 per suit.</p>
                </div>
            </div>
        </fieldset>

        <fieldset x-cloak :class="{ hidden: source !== 'made' }" :disabled="source !== 'made'"
            class="min-w-0 space-y-4 rounded-xl border border-line bg-white p-4 sm:p-6" aria-labelledby="ready-suit-materials">
            <div>
                <h2 id="ready-suit-materials" class="font-semibold">Actual fabric / material used</h2>
                <p class="mt-1 text-sm text-slate-600">Enter all material used. Its existing cost, including recorded processing charges, transfers to the suits.</p>
            </div>
            <template x-for="(row, index) in rows" :key="index">
                <div class="grid items-end gap-3 rounded-lg border border-line p-3 sm:grid-cols-3">
                    <x-erp.select-filter label="material lots" class="min-w-0 sm:col-span-2">
                        <x-slot:heading>
                            <label :for="'ready-suit-material-'+index" class="block text-sm font-medium">Source fabric / material lot</label>
                        </x-slot:heading>
                        <select required :id="'ready-suit-material-'+index" :name="'materials['+index+'][stock_position_id]'"
                            x-model="row.stock_position_id" class="h-11 w-full rounded-lg border border-line px-3 text-sm">
                            <option value="">Choose actual stock</option>
                            @foreach($materials as $position)
                                <option value="{{ $position->id }}">{{ $position->lot->item->name }} / @if($position->lot->external_lot_reference){{ $position->lot->external_lot_reference }} / @endif{{ $position->lot->lot_number }} / {{ $position->location->warehouse->name }} / {{ $position->lot->item->baseUnit->code }}</option>
                            @endforeach
                        </select>
                    </x-erp.select-filter>
                    <label class="block text-sm font-medium">Quantity used (source unit)
                        <input required type="number" min="0.000001" step="0.000001" :name="'materials['+index+'][quantity]'"
                            x-model="row.quantity" class="mt-1 block h-11 w-full rounded-lg border border-line px-3">
                    </label>
                    <button type="button" x-show="rows.length > 1" @click="rows.splice(index, 1)" class="text-left text-sm text-rose-700">Remove material</button>
                </div>
            </template>
            <button type="button" @click="rows.push({stock_position_id: '', quantity: ''})"
                class="rounded-lg border border-line px-4 py-2 text-sm font-medium hover:bg-slate-50">Add material</button>
        </fieldset>

        <div class="flex justify-end">
            <button class="min-h-11 w-full rounded-lg bg-brand px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-dark sm:w-auto">Confirm stock in</button>
        </div>
    </form>
    @if($canCreateItem)
        @include('module.inventory::physical.item-dialog')
    @endif
</div>
@endsection
