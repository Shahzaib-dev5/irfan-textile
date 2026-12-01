@extends('module.core::layouts.app')
@section('title',$kind==='out'?'Fabric Out':'Fabric In')
@section('content')
@php($page=['title'=>$kind==='out'?'Fabric Out':'Fabric In'])
@include('module.processing::nav')
<h1 class="text-2xl font-semibold">{{ $page['title'] }}</h1>
<p class="mb-6 mt-2 text-sm text-slate-600">{{ $kind==='out'?'Choose the vendor, service and actual fabric. The expected processed fabric is prepared automatically.':'Record the processing result, then receive it at your warehouse or hand it directly to another vendor.' }}</p>
@if($errors->any())<div role="alert" class="mb-5 rounded-xl border border-red-300 bg-red-50 p-4 text-sm">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@if($kind==='in' && !$flow)
<form method="GET" action="{{ route('processing.fabric.in') }}" class="mb-5 rounded-xl border border-line bg-white p-5">
    <label class="text-sm">Fabric Out challan
        <select required name="dispatch" class="my-2 block w-full rounded-lg border border-line px-3 py-2">
            <option value="">Choose a challan to receive</option>
            @foreach($challans as $documentId => $openLines)
                @php($dispatch = $openLines->first()->dispatch)
                <option value="{{ $documentId }}" @selected(($selectedChallan?->document_id ?? $selectedLine?->document_id) === $documentId)>{{ $dispatch->document->number }} / {{ $dispatch->vendor->role->party->legal_name }} / {{ $openLines->count() }} {{ Str::plural('outstanding line', $openLines->count()) }}</option>
            @endforeach
        </select>
    </label>
    <button class="rounded-lg bg-brand px-4 py-2 text-sm text-white">Load challan</button>
</form>
<details class="mb-5 rounded-xl border border-line bg-white" @if($selectedLine) open @endif>
<summary class="cursor-pointer px-5 py-3 text-sm">Receive an individual line or hand over to another vendor</summary>
<form method="GET" action="{{ route('processing.fabric.in') }}" class="mb-5 rounded-xl border border-line bg-white p-5"><label class="text-sm">Outstanding Fabric Out / vendor / service<select required name="line" class="my-2 block w-full rounded-lg border border-line px-3 py-2"><option value="">Choose fabric to receive</option>@foreach($dispatchLines as $line)<option value="{{ $line->id }}" @selected($selectedLine?->id===$line->id)>{{ $line->dispatch->vendor->role->party->legal_name }} / {{ $line->dispatch->document->number }} line {{ $line->line_no }} / {{ $line->step->service->name }} / {{ $processing->outstanding($line) }} {{ $line->step->inputItem->baseUnit->code }} outstanding</option>@endforeach</select></label><button class="rounded-lg border border-line px-4 py-2 text-sm">Load fabric</button></form>
@unless($selectedLine)
<p class="mb-5 text-sm text-slate-500">Load a meter-based dispatch to receive complete suits and incomplete sets together.</p>
@endunless
</details>
@endif
@if($selectedChallan)
@include('module.processing::grouped-fabric-receipt')
@elseif($kind==='out' || $selectedLine)
@php($initialReturnUnit = old('return_unit_code', $values['return_unit_code'] ?? $selectedLine?->step->outputItem->baseUnit->code ?? 'M'))
<form method="POST" action="{{ route('processing.fabric.store') }}" class="space-y-5" x-data="{date:@js(old('document_date',$values['document_date']??App\Modules\Inventory\Services\InventoryGuard::businessDate())),destination:@js(old('destination',$values['destination']??'warehouse')),cutting:@js((bool)old('cut_before_dispatch',$values['cut_before_dispatch']??false)),returnUnit:@js($initialReturnUnit),disposition:@js(old('disposition',$values['disposition']??'accepted')),additional:@js(array_values(old('additional_lines',$values['additional_lines']??[])))}">
@csrf
<input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="request_key" value="{{ old('request_key',$values['request_key']??(string)Illuminate\Support\Str::uuid()) }}">
<section class="rounded-xl border border-line bg-white p-5"><label class="text-sm">Date<input type="date" required name="document_date" x-model="date" class="mt-1 block rounded-lg border border-line px-3 py-2"></label></section>
@if($kind==='out')
<section class="rounded-xl border border-line bg-white p-5">@include('module.processing::fabric-vendor',['next'=>false])</section>
<section class="grid gap-4 rounded-xl border border-line bg-white p-5 md:grid-cols-2">
<label class="text-sm md:col-span-2">Available fabric / lot / roll<select required name="source_stock_position_id" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"><option value="">Select actual stock</option>@foreach($stock as $p)<option value="{{ $p->id }}" @selected(old('source_stock_position_id',$values['source_stock_position_id']??'')==$p->id)>{{ $p->lot->item->name }} / {{ $p->lot->lot_number }} / {{ $p->roll?->roll_number??'Unrolled' }} / {{ $p->location->name }} / {{ bcsub($p->balance->on_hand_quantity,$p->balance->reserved_quantity,6) }} {{ $p->lot->item->baseUnit->code }} available{{ $p->roll?' (send full roll)':'' }}</option>@endforeach</select></label>
<label class="text-sm">Quantity in the selected fabric's stock unit<input required type="number" min="0.000001" step="0.000001" name="quantity" value="{{ old('quantity',$values['quantity']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"><span class="text-xs text-slate-500">For meter stock, enter measured meters. Roll counts do not convert automatically.</span></label>
<label class="text-sm">Instructions<input name="instructions" maxlength="500" value="{{ old('instructions',$values['instructions']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
</section>
<section class="rounded-xl border border-line bg-white p-5" x-show="!cutting">
<div class="flex items-center justify-between gap-3"><div><h3 class="font-semibold">Other fabric on the same challan</h3><p class="text-xs text-slate-500">Add chiffon dupatta or another stocked fabric going to the same vendor and service.</p></div><button type="button" class="rounded-lg border border-line px-3 py-2 text-sm" @click="additional.push({})">Add fabric</button></div>
<template x-for="(line,index) in additional" :key="index"><div class="mt-4 grid gap-3 border-t border-line pt-4 md:grid-cols-2">
<label class="text-sm md:col-span-2">Available fabric / lot / roll<select required :name="`additional_lines[${index}][source_stock_position_id]`" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"><option value="">Select actual stock</option>@foreach($stock as $p)<option value="{{ $p->id }}" :selected="String(line.source_stock_position_id||'')==='{{ $p->id }}'">{{ $p->lot->item->name }} / {{ $p->lot->lot_number }} / {{ bcsub($p->balance->on_hand_quantity,$p->balance->reserved_quantity,6) }} {{ $p->lot->item->baseUnit->code }}</option>@endforeach</select></label>
<label class="text-sm">Quantity<input required type="number" min="0.000001" step="0.000001" :name="`additional_lines[${index}][quantity]`" x-model="line.quantity" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
<label class="text-sm">Fabric type<input required maxlength="100" :name="`additional_lines[${index}][fabric_type]`" x-model="line.fabric_type" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
<label class="text-sm">Color / shade<input maxlength="100" :name="`additional_lines[${index}][color]`" x-model="line.color" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
<label class="text-sm">Component type<input maxlength="100" :name="`additional_lines[${index}][component_type]`" x-model="line.component_type" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
<label class="text-sm">Design reference<input maxlength="100" :name="`additional_lines[${index}][design_reference]`" x-model="line.design_reference" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
<button type="button" class="text-left text-sm text-red-700" @click="additional.splice(index,1)">Remove this fabric</button>
</div></template>
</section>
<section class="rounded-xl border border-line bg-white p-5">
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="cut_before_dispatch" value="1" x-model="cutting" @change="if(cutting) additional=[]">Cut meter stock into pieces before sending</label>
<fieldset x-cloak x-show="cutting" :disabled="!cutting" class="mt-4 grid gap-4 md:grid-cols-2">
<p class="text-sm md:col-span-2">Enter consumed meters in Quantity above. Confirmation records cutting and sends the resulting pieces together. Consumed meters = retained meters + losses.</p>
@foreach(['cut_piece_quantity'=>'Actual cut pieces (PCS)','cut_retained_meters'=>'Meters retained in these pieces','cut_normal_loss'=>'Normal cutting loss (M)','cut_abnormal_loss'=>'Abnormal cutting loss (M)'] as $field=>$label)
<label class="text-sm">{{ $label }}<input :required="cutting" type="number" min="{{ str_contains($field,'loss')?'0':($field==='cut_piece_quantity'?'1':'0.000001') }}" step="{{ $field==='cut_piece_quantity'?'1':'0.000001' }}" name="{{ $field }}" value="{{ old($field,$values[$field]??(str_contains($field,'loss')?'0':'')) }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
@endforeach
<label class="text-sm md:col-span-2">Cutting / measurement evidence<textarea :required="cutting" minlength="10" maxlength="1000" name="cut_evidence" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">{{ old('cut_evidence',$values['cut_evidence']??'') }}</textarea></label>
</fieldset></section>
@else
<input type="hidden" name="processing_dispatch_line_id" value="{{ $selectedLine->id }}">
<section class="rounded-xl border border-line bg-white p-5 text-sm"><p class="font-semibold">{{ $selectedLine->dispatch->vendor->role->party->legal_name }} / {{ $selectedLine->step->service->name }}</p><p class="mt-2">Expected result: {{ $selectedLine->step->outputItem->name }}</p><p>Outstanding: {{ $processing->outstanding($selectedLine) }} {{ $selectedLine->step->inputItem->baseUnit->code }} · {{ $selectedLine->step->rate_pending?'Rate pending':'Agreed rate: PKR '.$selectedLine->step->agreed_unit_rate_pkr.' / '.$selectedLine->step->billingUnit->code }}</p></section>
@if($canReturnSuitSets)
<div class="rounded-xl border border-brand bg-slate-50 p-4">
    <label class="flex items-center gap-3 text-sm font-semibold">
        <input id="fabric-include-incomplete" type="checkbox" @checked($initialReturnUnit==='MIXED') :checked="returnUnit==='MIXED'" :disabled="disposition==='rejected'" aria-controls="fabric-incomplete-sets"
            @change="returnUnit=$event.target.checked?'MIXED':'SUIT'; destination='warehouse'">
        Include incomplete sets
    </label>
    <p class="mt-1 text-xs text-slate-500">Receive complete suits and loose front, back, dupatta or bazu pieces together.</p>
</div>
@endif
<section class="grid gap-4 rounded-xl border border-line bg-white p-5 md:grid-cols-2">
<label class="text-sm">Quantity being closed ({{ $selectedLine->step->inputItem->baseUnit->code }})<input required type="number" min="0.000001" step="0.000001" name="source_quantity" value="{{ old('source_quantity',$values['source_quantity']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
@if($flow && !array_key_exists('loss_quantity',$values))
<p class="text-sm">Loss ({{ $selectedLine->step->inputItem->baseUnit->code }}) {{ bcadd($values['normal_loss_quantity']??'0',$values['abnormal_loss_quantity']??'0',6) }}</p>
@foreach(['normal_loss_quantity','abnormal_loss_quantity'] as $field)
@isset($values[$field])<input type="hidden" name="{{ $field }}" value="{{ $values[$field] }}">@endisset
@endforeach
@else
<label class="text-sm">Loss ({{ $selectedLine->step->inputItem->baseUnit->code }})<input required type="number" min="0" step="0.000001" name="loss_quantity" value="{{ old('loss_quantity',$values['loss_quantity']??'0') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
@endif
<label class="text-sm">Measured increase / gain ({{ $selectedLine->step->inputItem->baseUnit->code }})<input required type="number" min="0" step="0.000001" name="gain_quantity" value="{{ old('gain_quantity',$values['gain_quantity']??'0') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"><span class="text-xs text-slate-500">Use only when the physical fabric increased during processing.</span></label>
<input type="hidden" name="return_unit_code" :value="returnUnit" value="{{ $initialReturnUnit }}">
<label class="text-sm">Returned stock unit
    <select id="fabric-return-stock-unit" :value="returnUnit==='MIXED'?'SUIT':returnUnit" @change="returnUnit=$event.target.value; if(returnUnit==='SUIT') destination='warehouse'" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">
        <option value="{{ $selectedLine->step->outputItem->baseUnit->code }}">{{ $selectedLine->step->outputItem->baseUnit->code }}</option>
        @if($selectedLine->step->inputItem->baseUnit->code==='M' && $selectedLine->step->outputItem->baseUnit->code!=='PCS')
        <option value="PCS" :disabled="disposition==='rejected'">PCS / cut pieces</option>
        @endif
        @if($canReturnSuitSets)
        <option value="SUIT" :disabled="disposition==='rejected'">SUIT / complete suit</option>
        @endif
    </select>
</label>
<label class="text-sm">
    <span x-text="['SUIT','MIXED'].includes(returnUnit)?'Complete suits':'Actual returned quantity ('+returnUnit+')'"></span>
    <input required type="number" :name="returnUnit==='MIXED'?'complete_suit_quantity':'output_quantity'" :min="returnUnit==='MIXED'?'0':(returnUnit==='M'?'0.000001':'1')" :step="returnUnit==='M'?'0.000001':'1'"
        value="{{ $initialReturnUnit==='MIXED' ? old('complete_suit_quantity',$values['complete_suit_quantity']??'') : old('output_quantity',$values['output_quantity']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">
    <span x-cloak x-show="returnUnit==='MIXED'" class="text-xs text-slate-500">Enter 0 when you received only loose parts.</span>
</label>
@foreach(['product_variant_id','complete_suit_components'] as $legacyField)
@isset($values[$legacyField])<input type="hidden" name="{{ $legacyField }}" value="{{ $values[$legacyField] }}">@endisset
@endforeach
@if($selectedLine->step->inputItem->baseUnit->code==='M')
<fieldset x-cloak x-show="['PCS','SUIT','MIXED'].includes(returnUnit)" :disabled="!['PCS','SUIT','MIXED'].includes(returnUnit)">
    <label class="text-sm">Actual meters retained in <span x-text="returnUnit==='PCS'?'returned pieces':'complete suits'"></span>
        <input :required="returnUnit!=='MIXED'" type="number" :min="returnUnit==='MIXED'?'0':'0.000001'" step="0.000001" :name="returnUnit==='MIXED'?'complete_suit_meters':'output_source_equivalent_quantity'"
            value="{{ $initialReturnUnit==='MIXED' ? old('complete_suit_meters',$values['complete_suit_meters']??'') : old('output_source_equivalent_quantity',$values['output_source_equivalent_quantity']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">
    </label>
</fieldset>
@endif
@if($canReturnSuitSets)
@include('module.processing::mixed-return-fields')
@endif
<p class="text-xs text-slate-500 md:col-span-2">Quantity closed + measured gain = retained source quantity + loss. For pieces returned against meters, enter actual retained meters separately. The remaining source quantity stays with the vendor.</p>
<fieldset x-show="disposition==='accepted'" :disabled="disposition!=='accepted'" class="grid gap-4 md:col-span-2 md:grid-cols-2">
<label class="text-sm">Actual service rate (PKR)<input :required="disposition==='accepted'" type="number" min="0" step="0.00000001" name="actual_unit_rate_pkr" value="{{ old('actual_unit_rate_pkr',$values['actual_unit_rate_pkr']??($selectedLine->step->rate_pending?'':$selectedLine->step->agreed_unit_rate_pkr)) }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
<label class="text-sm">Rate per<select name="actual_billing_unit_id" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">@foreach($billingUnits as $unit)<option value="{{ $unit->id }}" @selected(old('actual_billing_unit_id',$values['actual_billing_unit_id']??$selectedLine->step->billing_unit_id)==$unit->id)>{{ $unit->code }} / {{ $unit->name }}</option>@endforeach</select></label>
<p class="text-xs text-slate-500 md:col-span-2">This receipt records its own actual rate. Enter 0 only for an explicitly free service.</p>
</fieldset>
<label class="text-sm">Laat reference<input required maxlength="80" name="laat_reference" value="{{ old('laat_reference',$values['laat_reference']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
<label x-show="returnUnit!=='MIXED'" class="text-sm">Actual component count (for example 66 dupattas)<input :disabled="returnUnit==='MIXED'" type="number" min="1" step="1" name="component_count" value="{{ old('component_count',$values['component_count']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
<label class="text-sm">Billable quantity (in the selected rate unit)<input type="number" min="0" step="0.000001" name="accepted_service_quantity" value="{{ old('accepted_service_quantity',$values['accepted_service_quantity']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"><span x-show="returnUnit==='MIXED'" class="text-xs text-slate-500">Enter the billable quantity once. Meter billing uses measured meters, and suit billing defaults to complete suits only. For other units, enter the inspected billable quantity and notes.</span><span x-show="returnUnit!=='MIXED'" class="text-xs text-slate-500">For dyeing billed per meter, leave blank to use the meters being closed before shrinkage. When returning and billing complete suits, leave blank to use the suit count. For other services, leave blank when the rate unit matches returned stock. Otherwise enter the inspected billable quantity.</span></label>
<label class="text-sm">Result<select x-model="disposition" @change="if(disposition==='rejected') returnUnit=@js($selectedLine->step->inputItem->baseUnit->code)" name="disposition" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">@foreach(['accepted'=>'Accepted processing','rejected'=>'Returned unchanged / rejected'] as $v=>$label)<option value="{{ $v }}" @selected(old('disposition',$values['disposition']??'accepted')===$v)>{{ $label }}</option>@endforeach</select></label>
<label class="text-sm">Quality<select name="quality_status" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">@foreach(['pending'=>'Pending inspection','released'=>'Inspected and released','held'=>'Held','rejected'=>'Rejected'] as $v=>$label)<option value="{{ $v }}" @selected(old('quality_status',$values['quality_status']??'pending')===$v)>{{ $label }}</option>@endforeach</select></label>
@if($selectedLine->step->outputItem->track_rolls)<label class="text-sm">New returned roll number<input :required="returnUnit==='M'" :disabled="returnUnit!=='M'" name="roll_number" maxlength="80" value="{{ old('roll_number',$values['roll_number']??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>@endif
<label class="text-sm md:col-span-2">Inspection / billing evidence<textarea name="remarks" maxlength="1000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2">{{ old('remarks',$values['remarks']??'') }}</textarea></label>
</section>
@endif
<section class="grid gap-4 rounded-xl border border-line bg-white p-5 md:grid-cols-2">
@foreach(['fabric_type'=>'Fabric type (lawn, chiffon, etc.)','color'=>'Color / target shade','component_type'=>'Component / laat type (dupatta, shirt, suit, etc.)','design_reference'=>'Embroidery design / reference'] as $field=>$label)
<label class="text-sm">{{ $label }}<input name="{{ $field }}" maxlength="100" @if($kind==='out' && $field==='fabric_type') required @endif value="{{ old($field,$values[$field]??'') }}" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"></label>
@endforeach
<p class="text-xs text-slate-500 md:col-span-2">Use the cutting or returned-stock fields for actual meter-to-piece conversion. Component counts describe the batch. Complete suit stock is posted through Production.</p>
</section>
@if($kind==='in')
<section class="space-y-4 rounded-xl border border-line bg-white p-5"><label class="text-sm">Where did this fabric go?<select name="destination" x-model="destination" class="mt-1 block w-full rounded-lg border border-line px-3 py-2"><option value="warehouse">Our warehouse</option><option value="vendor" :disabled="['SUIT','MIXED'].includes(returnUnit)">Directly to another vendor</option></select></label>
<fieldset x-show="destination==='warehouse'" :disabled="destination!=='warehouse'"><x-erp.main-warehouse-field name="receiving_location_id" :value="$values['receiving_location_id'] ?? null" /></fieldset>
<fieldset x-cloak x-show="destination==='vendor'" :disabled="destination!=='vendor'" class="space-y-4"><p class="text-sm text-slate-600">Confirm only after the next vendor has received the fabric. Accepted, inspected and released output moves directly between vendors; no warehouse receipt is created.</p>@include('module.processing::fabric-vendor',['next'=>true])</fieldset>
</section>
@endif
@if(!empty($values['manufacturing_batch_document_id']))<input type="hidden" name="manufacturing_batch_document_id" value="{{ $values['manufacturing_batch_document_id'] }}">@endif
@if($flow)<p class="text-sm text-slate-500">Saved entry: confirm these saved details. To change them, start a new Fabric {{ ucfirst($kind) }} entry.</p>@endif
<div class="flex gap-3"><button name="intent" value="confirm" class="rounded-lg bg-brand px-6 py-3 text-sm text-white">Confirm Fabric {{ ucfirst($kind) }}</button><button name="intent" value="save" class="rounded-lg border border-line bg-white px-5 py-3 text-sm">Save for later</button></div>
</form>
@endif
@endsection
