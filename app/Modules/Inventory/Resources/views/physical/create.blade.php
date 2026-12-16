@extends('module.core::layouts.app')
@section('title','Add ready suits')
@section('content')
<a class="text-sm text-brand" href="{{ route('physical-stock.index') }}">Back to physical suit stock</a>
<h1 class="mt-4 text-2xl font-semibold">Add ready suits</h1>
<p class="my-3 text-sm text-slate-600">Record actual suits at a warehouse. Choose their source so quantity and cost stay correct.</p>
@if($errors->any())
    <ul role="alert" class="mb-4 list-inside list-disc rounded-lg bg-rose-50 p-4 text-sm text-rose-800">
        @foreach($errors->all() as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
<form method="POST" action="{{ route('physical-stock.store') }}" class="space-y-5" x-data="{ source: @js(old('source','made')), rows: @js(array_values(old('materials',[['stock_position_id'=>'','quantity'=>'']]))) }">
@csrf<input type="hidden" name="request_key" value="{{ old('request_key',(string)Illuminate\Support\Str::uuid()) }}">
<section class="grid gap-4 rounded-xl border border-line bg-white p-5 sm:grid-cols-2">
<x-erp.select-filter label="stock source">
    <label class="text-sm">Stock source<select name="source" x-model="source" class="mt-1 block w-full rounded-lg border-line"><option value="made">New suits made from our material</option><option value="opening">Existing suits at system opening</option></select></label>
</x-erp.select-filter>
<label class="text-sm">Date<input required type="date" name="document_date" value="{{ old('document_date',App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}" class="mt-1 block w-full rounded-lg border-line"></label>
<x-erp.select-filter label="finished items" class="sm:col-span-2">
    <label for="ready-suit-item" class="text-sm">Finished textile item</label>
    <div class="mt-1 flex flex-wrap items-center gap-2">
        <select required name="item_id" id="ready-suit-item" class="min-w-0 flex-auto rounded-lg border-line">
            <option value="">{{ $items->isEmpty() ? 'No finished suit items available' : 'Choose a finished textile item' }}</option>
            @foreach($items as $item)
                <option value="{{ $item->id }}" @selected($selectedItem == $item->id)>{{ $item->readySuitLabel() }}</option>
            @endforeach
        </select>
        @if($canCreateItem)
            <button type="button" id="open-ready-suit-item" class="rounded-lg border border-line px-4 py-2 text-sm font-medium text-brand">Add textile item</button>
        @endif
    </div>
</x-erp.select-filter>
<label class="text-sm">Actual suit quantity<input required type="number" min="1" step="1" name="quantity" value="{{ old('quantity') }}" class="mt-1 block w-full rounded-lg border-line"></label>
<x-erp.select-filter label="warehouses">
    <x-erp.main-warehouse-field name="warehouse_location_id" />
</x-erp.select-filter>
<label class="text-sm">New batch number (optional)<input maxlength="50" name="batch_number" value="{{ old('batch_number') }}" placeholder="Generated if left blank" class="mt-1 block w-full rounded-lg border-line"></label>
<label class="text-sm">Vol no / reference (optional)<input maxlength="100" name="volume_reference" value="{{ old('volume_reference') }}" class="mt-1 block w-full rounded-lg border-line"></label>
<x-erp.select-filter label="quality statuses">
    <label class="text-sm">Quality<select name="quality_status" class="mt-1 block w-full rounded-lg border-line">@foreach(['pending'=>'Pending inspection','released'=>'Inspected and ready for sale','held'=>'Held','rejected'=>'Rejected'] as $value=>$label)<option value="{{ $value }}" @selected(old('quality_status','pending')===$value)>{{ $label }}</option>@endforeach</select></label>
</x-erp.select-filter>
<label class="text-sm">Source / inspection notes (optional)<textarea minlength="5" maxlength="1000" name="remarks" class="mt-1 block w-full rounded-lg border-line">{{ old('remarks') }}</textarea></label>
</section>
<fieldset x-show="source==='opening'" :disabled="source!=='opening'" class="grid gap-4 rounded-xl border border-line bg-white p-5 sm:grid-cols-2">
    <p class="text-sm sm:col-span-2">Use this for suits already held when bringing stock into the system. Record each opening quantity once.</p>
    <label class="text-sm">Opening schedule reference (optional)<input name="reference" maxlength="120" value="{{ old('reference') }}" class="mt-1 block w-full rounded-lg border-line"></label>
    <label class="text-sm">Cost per suit (PKR, optional)<input type="number" min="0" step="0.00000001" name="unit_cost" value="{{ old('unit_cost') }}" placeholder="0.00 if left blank" class="mt-1 block w-full rounded-lg border-line"></label>
</fieldset>
<fieldset x-show="source==='made'" :disabled="source!=='made'" class="space-y-4 rounded-xl border border-line bg-white p-5"><h2 class="font-semibold">Actual fabric / material used</h2><p class="text-sm text-slate-600">Enter all material consumed for these suits. Its existing cost, including recorded processing charges, transfers to the suits. The recipe and batch are prepared automatically. Use Advanced Manufacturing for separate waste, WIP or additional cost allocation.</p><template x-for="(row,index) in rows" :key="index"><div class="grid gap-3 sm:grid-cols-3">
<x-erp.select-filter label="material lots" class="sm:col-span-2">
<label class="text-sm">Source fabric / material lot<select required :name="'materials['+index+'][stock_position_id]'" x-model="row.stock_position_id" class="mt-1 block w-full rounded-lg border-line"><option value="">Choose actual stock</option>
@foreach($materials as $p)
<option value="{{ $p->id }}">{{ $p->lot->item->name }} / @if($p->lot->external_lot_reference){{ $p->lot->external_lot_reference }} / @endif{{ $p->lot->lot_number }} / {{ $p->location->warehouse->name }} / {{ $p->lot->item->baseUnit->code }}</option>
@endforeach
</select></label>
</x-erp.select-filter>
<label class="text-sm">Quantity used (source unit)<input required type="number" min="0.000001" step="0.000001" :name="'materials['+index+'][quantity]'" x-model="row.quantity" class="mt-1 block w-full rounded-lg border-line"></label><button type="button" x-show="rows.length>1" @click="rows.splice(index,1)" class="text-left text-sm text-rose-700">Remove material</button></div></template><button type="button" @click="rows.push({stock_position_id:'',quantity:''})" class="rounded-lg border border-line px-4 py-2 text-sm">Add material</button></fieldset>
<button class="rounded-lg bg-brand px-6 py-3 text-sm text-white">Confirm stock in</button>
</form>
@if($canCreateItem)
    @include('module.inventory::physical.item-dialog')
@endif
@endsection
