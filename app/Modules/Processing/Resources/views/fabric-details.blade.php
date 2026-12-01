<section class="mt-5 rounded-xl border border-line bg-white p-5 text-sm">
<h2 class="mb-3 font-semibold">Fabric / laat details</h2>
<div class="grid gap-2 md:grid-cols-2">
@foreach(['fabric_type'=>'Fabric type','color'=>'Color / shade','design_reference'=>'Design','component_type'=>'Component / laat type','laat_reference'=>'Laat reference','component_count'=>'Actual components recorded at receipt','instructions'=>'Instructions'] as $field=>$label)
@if(!empty($fabricFlow->details[$field]))<p><span class="text-slate-500">{{ $label }}:</span> {{ $fabricFlow->details[$field] }}</p>@endif
@endforeach
</div>
@if(isset($fabricFlow->details['receipt_lines']))
<p class="mt-3">{{ count($fabricFlow->details['receipt_lines']) }} Fabric Out lines received on this receipt.</p>
@endif
@if(($fabricFlow->details['return_unit_code'] ?? null) === 'MIXED')
@php($componentLabels = \App\Modules\Processing\Services\FabricMeasurement::COMPONENTS)
<div class="mt-4 space-y-2">
    <h3 class="font-semibold">Mixed return</h3>
    <p>Complete suits received: {{ $fabricFlow->details['complete_suit_quantity'] }}</p>
    @foreach($fabricFlow->details['incomplete_sets'] as $set)
    <p>{{ $set['reference'] ?? 'Incomplete set '.$loop->iteration }} · Received {{ implode(', ',array_intersect_key($componentLabels,$set)) }} · Missing {{ implode(', ',array_diff_key($componentLabels,$set)) }}</p>
    @endforeach
    @if(auth()->user()->hasPermissionTo('inventory.view') && auth()->user()->hasPermissionTo('inventory.manage'))
        <a class="text-brand underline" href="{{ route('physical-stock.create') }}">Open Ready Suit Stock</a>
    @endif
</div>
@endif
@if($fabricFlow->onward_document_id && ($fabricFlow->details['return_unit_code'] ?? null) === 'SUIT')
<p class="mt-3">Complete suits posted: @if(auth()->user()->hasPermissionTo('production.view'))<a class="text-brand underline" href="{{ route('production.show',$fabricFlow->onward_document_id) }}">{{ $fabricFlow->onwardDocument->number }}</a>@else{{ $fabricFlow->onwardDocument->number }}@endif</p>
@elseif(($fabricFlow->details['return_unit_code'] ?? null) === 'SUIT')
<p class="mt-3">Complete suit sets received. Use them as material when adding a finished article later.@if(auth()->user()->hasPermissionTo('inventory.view') && auth()->user()->hasPermissionTo('inventory.manage')) <a class="text-brand underline" href="{{ route('physical-stock.create') }}">Open Ready Suit Stock</a>@endif</p>
@elseif($fabricFlow->onward_document_id)
<p class="mt-3">Direct vendor handover: <a class="text-brand underline" href="{{ route('processing.show',$fabricFlow->onward_document_id) }}">{{ $fabricFlow->onwardDocument->number }}</a>. No warehouse receipt was recorded.</p>
@endif
<p class="mt-3 text-xs text-slate-500">Component counts describe this receipt. Physical custody is tracked in the fabric stock unit; suit billing is recorded separately.</p>
</section>
