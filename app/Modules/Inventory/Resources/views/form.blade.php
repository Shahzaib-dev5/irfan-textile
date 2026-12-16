@extends('module.core::layouts.app')
@section('title','Prepare inventory document')
@section('content')
@php
$header=$document->exists ? ($document->adjustment ?? $document->transfer):null;
$draftLines=[];
foreach($header?->lines ?? [] as $line) {
    $draftLines[]=$kind==='transfer' ? ['source_stock_position_id'=>$line->source_stock_position_id,'destination_location_id'=>$line->destination->warehouse_location_id,'quantity'=>$line->quantity] : ['stock_position_id'=>$line->stock_position_id,'quantity_delta'=>$line->quantity_delta,'counted_quantity'=>$line->counted_quantity,'positive_unit_cost_pkr'=>$line->positive_unit_cost_pkr];
}
$initialLines=old('lines',$draftLines ?: [['quality_status'=>'pending']]);
@endphp
<h1 class="text-2xl font-semibold">{{ $document->exists ? 'Edit draft #'.$document->id : ($kind==='transfer' ? 'Prepare warehouse transfer' : 'Prepare adjustment') }}</h1><p class="mb-6 mt-2 text-sm text-slate-500">Use the item's base unit: meters for fabric and whole units for suits/pieces. {{ $kind==='transfer' ? 'Confirm transfer moves stock immediately between the selected warehouses.' : 'Saving a draft does not change stock.' }}</p>
<form method="POST" action="{{ $document->exists ? route('inventory.documents.update',$document):route('inventory.documents.store') }}" class="space-y-6" x-data="{ lines: @js($initialLines), reason: @js(old('adjustment_reason',$header?->adjustment_reason ?? 'opening')) }">@csrf @if($document->exists)@method('PUT')@endif
<input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="idempotency_key" value="{{ old('idempotency_key',$document->idempotency_key ?? (string)Illuminate\Support\Str::uuid()) }}"><input type="hidden" name="lock_version" value="{{ $document->lock_version ?? 0 }}">
<div class="grid gap-5 rounded-xl border border-line bg-white p-6 md:grid-cols-2"><label class="text-sm">Document date<input required type="date" name="document_date" max="{{ App\Modules\Inventory\Services\InventoryGuard::businessDate() }}" value="{{ old('document_date',$document->document_date?->format('Y-m-d') ?? App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}" class="mt-1 block w-full rounded-lg border-line"></label>
@if($kind==='adjustment')<label class="text-sm">Reason<select name="adjustment_reason" x-model="reason" class="mt-1 block w-full rounded-lg border-line"><option value="opening">Opening stock from supporting records</option><option value="count">Physical count difference</option><option value="damage">Damage issue</option><option value="write_off">Write-off issue</option></select></label><label class="text-sm">Supporting record reference<input name="reference" :required="reason==='opening'" value="{{ old('reference',$header?->reference) }}" maxlength="120" class="mt-1 block w-full rounded-lg border-line"></label>@endif
<label class="text-sm">External reference<input name="external_reference" value="{{ old('external_reference',$document->external_reference) }}" maxlength="100" class="mt-1 block w-full rounded-lg border-line"></label>
@if($kind==='transfer')<label class="text-sm">Related posted transit transfer ID (optional)<input type="number" min="1" name="related_transfer_document_id" value="{{ old('related_transfer_document_id',$header?->related_transfer_document_id) }}" class="mt-1 block w-full rounded-lg border-line"></label>@endif
<label class="text-sm md:col-span-2">Explanation / evidence<textarea required minlength="5" maxlength="1000" name="explanation" class="mt-1 block w-full rounded-lg border-line">{{ old('explanation',$header?->explanation ?? $header?->remarks) }}</textarea><span class="mt-1 block text-xs text-slate-500">{{ $kind==='transfer' ? 'Enter the reason or handover reference for this warehouse transfer.' : 'For opening or count gains, enter supported carrying cost. Explain any zero-cost stock here.' }}</span></label></div>
<template x-for="(line,index) in lines" :key="index"><section class="rounded-xl border border-line bg-white p-6"><div class="mb-4 flex justify-between"><h2 class="font-semibold" x-text="'Line '+(index+1)"></h2><button type="button" x-show="lines.length>1" @click="lines.splice(index,1)" class="text-sm text-red-700">Remove</button></div><div class="grid gap-5 md:grid-cols-2">
@if($kind==='transfer')
<x-erp.party-search label="Search by SKU, item, lot, roll or warehouse">
    <label class="block text-sm">Source stock position
        <select required :name="'lines['+index+'][source_stock_position_id]'" x-model="line.source_stock_position_id" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">
            <option value="">Choose stock</option>
            @foreach($positions as $position)
                <option value="{{ $position->id }}">#{{ $position->id }} {{ $position->lot->item->sku }} / {{ $position->lot->item->name }} / {{ $position->lot->lot_number }}{{ $position->lot->external_lot_reference ? ' ('.$position->lot->external_lot_reference.')' : '' }} / {{ $position->roll?->roll_number ?? 'Unrolled' }} / {{ $position->location->display_name }} ({{ $position->lot->item->baseUnit->code }})</option>
            @endforeach
        </select>
    </label>
</x-erp.party-search>
<x-erp.main-warehouse-field bind-name="'lines['+index+'][destination_location_id]'" model="line.destination_location_id" :locations="$locations" />
<label class="text-sm">Transfer quantity (positive, base unit)<input required inputmode="decimal" :name="'lines['+index+'][quantity]'" x-model="line.quantity" class="mt-1 block w-full rounded-lg border-line"></label>
@else
<label class="text-sm md:col-span-2">Existing stock position (select for counts/issues)<select :name="'lines['+index+'][stock_position_id]'" x-model="line.stock_position_id" class="mt-1 block w-full rounded-lg border-line"><option value="">Create an opening lot / roll below</option>@foreach($positions as $position)<option value="{{ $position->id }}">#{{ $position->id }} {{ $position->lot->item->sku }} / {{ $position->lot->lot_number }} / {{ $position->roll?->roll_number ?? 'Unrolled' }} / {{ $position->location->display_name }} ({{ $position->lot->item->baseUnit->code }})</option>@endforeach</select></label>
<div x-show="!line.stock_position_id" class="grid gap-5 md:col-span-2 md:grid-cols-2">
<label class="text-sm">Stock item<select :name="'lines['+index+'][item_id]'" x-model="line.item_id" class="mt-1 block w-full rounded-lg border-line"><option value="">Choose item</option>@foreach($items as $item)<option value="{{ $item->id }}">{{ $item->sku }} · {{ $item->name }} ({{ $item->baseUnit->code }}){{ $item->track_rolls ? ' · roll required':'' }}</option>@endforeach</select></label>
<x-erp.main-warehouse-field bind-name="'lines['+index+'][warehouse_location_id]'" model="line.warehouse_location_id" :locations="$locations" />
@foreach(['lot_number'=>'Unique lot number','roll_number'=>'Unique roll number (tracked items)','external_lot_reference'=>'Supplier lot reference (optional)','external_roll_reference'=>'Supplier roll reference (optional)','width_mm'=>'Roll width in mm (optional)'] as $field=>$label)<label class="text-sm">{{ $label }}<input :name="'lines['+index+'][{{ $field }}]'" x-model="line.{{ $field }}" class="mt-1 block w-full rounded-lg border-line"></label>@endforeach
<label class="text-sm">Initial quality<select :name="'lines['+index+'][quality_status]'" x-model="line.quality_status" class="mt-1 block w-full rounded-lg border-line">@foreach(['pending','released','held','rejected'] as $quality)<option>{{ $quality }}</option>@endforeach</select></label></div>
<label x-show="reason!=='count'" class="text-sm">Quantity delta (negative for damage/write-off)<input :name="'lines['+index+'][quantity_delta]'" x-model="line.quantity_delta" class="mt-1 block w-full rounded-lg border-line"></label>
<label x-show="reason==='count'" class="text-sm">Physically counted quantity<input :name="'lines['+index+'][counted_quantity]'" x-model="line.counted_quantity" class="mt-1 block w-full rounded-lg border-line"></label>
<label x-show="reason==='opening' || reason==='count'" class="text-sm">PKR per base unit (required for gains; blank for losses)<input :name="'lines['+index+'][positive_unit_cost_pkr]'" x-model="line.positive_unit_cost_pkr" class="mt-1 block w-full rounded-lg border-line"></label>
@endif
</div></section></template>
<div class="flex gap-4"><button type="button" @click="lines.push({quality_status:'pending'})" class="rounded-lg border border-line bg-white px-4 py-2 text-sm">Add line</button><button class="rounded-lg bg-brand px-5 py-2 text-sm text-white">{{ $kind==='transfer' ? 'Confirm transfer' : 'Save draft for review' }}</button><a class="py-2 text-sm text-slate-500" href="{{ route('inventory.documents.index') }}">Cancel</a></div></form>
@endsection
