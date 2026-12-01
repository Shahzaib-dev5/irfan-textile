@php
    $step = $line->step;
    $inputUnit = $step->inputItem->baseUnit;
    $outputUnit = $step->outputItem->baseUnit;
    $outstanding = $processing->outstanding($line);
    $increment = $inputUnit->decimal_places ? '0.'.str_repeat('0', min(6, $inputUnit->decimal_places) - 1).'1' : '1';
    $prefix = "receipt_lines[{$line->id}]";
    $embroidery = str_contains(strtolower($step->service->code), 'embroidery');
    $tracked = $step->inputItem->track_rolls || $step->outputItem->track_rolls;
    $canConvert = $inputUnit->code === 'M' && $outputUnit->code === 'M';
@endphp
<section class="rounded-xl border border-line bg-white p-5" x-data="{
    includeLine: @js($included), result: @js($fields['disposition'] ?? 'accepted'),
    returnUnit: @js($fields['return_unit_code'] ?? $outputUnit->code),
    inputUnit: @js($inputUnit->code), outputUnit: @js($outputUnit->code),
    get converted() { return this.result === 'accepted' && this.returnUnit !== this.outputUnit; }
}">
    <label class="flex items-start gap-3 font-semibold">
        <input type="checkbox" x-model="includeLine" @checked($included) class="mt-1">
        <span>Line {{ $line->line_no }} @if(!empty($specs['component_type'])) · {{ $specs['component_type'] }} @endif · {{ $step->inputItem->name }}</span>
    </label>
    <p class="mt-1 text-sm text-slate-600">{{ $step->service->name }} · Lot {{ $line->source->lot->lot_number }} @if($line->source->roll) · Roll {{ $line->source->roll->roll_number }} @endif · {{ $outstanding }} {{ $inputUnit->code }} outstanding</p>
    <fieldset x-show="includeLine" :disabled="!includeLine" @disabled(!$included) class="mt-4 grid gap-4 md:grid-cols-3">
        <input type="hidden" name="{{ $prefix }}[processing_dispatch_line_id]" value="{{ $line->id }}">
        <label class="text-sm">Result
            <select name="{{ $prefix }}[disposition]" x-model="result" @change="returnUnit = result === 'accepted' ? outputUnit : inputUnit" class="mt-1 block w-full rounded-lg border border-line p-2">
                <option value="accepted">Accepted processing</option><option value="rejected">Returned unchanged / rejected</option>
            </select>
        </label>
        <label class="text-sm">Quantity being closed ({{ $inputUnit->code }})
            <input required type="number" name="{{ $prefix }}[source_quantity]" min="{{ $increment }}" step="{{ $increment }}" max="{{ $outstanding }}" value="{{ $fields['source_quantity'] ?? $outstanding }}" class="mt-1 block w-full rounded-lg border border-line p-2">
        </label>
        <label class="text-sm">Quality
            <select name="{{ $prefix }}[quality_status]" class="mt-1 block w-full rounded-lg border border-line p-2">
                @foreach(['pending' => 'Pending inspection', 'released' => 'Inspected and released', 'held' => 'Held', 'rejected' => 'Rejected'] as $key => $label)
                    <option value="{{ $key }}" @selected(($fields['quality_status'] ?? 'pending') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">Returned stock unit
            <select name="{{ $prefix }}[return_unit_code]" x-model="returnUnit" class="mt-1 block w-full rounded-lg border border-line p-2">
                <option value="{{ $outputUnit->code }}">{{ $outputUnit->code }}</option>
                @if($canConvert)
                    <option value="PCS" :disabled="result !== 'accepted'">PCS / cut pieces</option>
                    <option value="SUIT" :disabled="result !== 'accepted'">SUIT / complete sets</option>
                @endif
            </select>
        </label>
        <label class="text-sm">Actual quantity returned
            <input required type="number" name="{{ $prefix }}[output_quantity]" :min="converted ? '1' : @js($increment)" :step="converted ? '1' : @js($increment)" value="{{ $fields['output_quantity'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-line p-2">
        </label>
        @if($canConvert)
            <label class="text-sm" x-show="converted">Actual meters retained
                <input type="number" :required="converted" :disabled="!converted" name="{{ $prefix }}[output_source_equivalent_quantity]" min="{{ $increment }}" step="{{ $increment }}" value="{{ $fields['output_source_equivalent_quantity'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-line p-2">
            </label>
        @endif
        @if($tracked)
            <label class="text-sm" x-show="!converted">Returned roll number
                <input :required="!converted" :disabled="converted" name="{{ $prefix }}[roll_number]" maxlength="80" value="{{ $fields['roll_number'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-line p-2">
            </label>
        @endif
        <fieldset x-show="result === 'accepted'" :disabled="result !== 'accepted'" class="grid gap-4 md:col-span-3 md:grid-cols-3">
            <label class="text-sm">Loss ({{ $inputUnit->code }})
                <input type="number" name="{{ $prefix }}[loss_quantity]" min="0" step="{{ $increment }}" value="{{ $fields['loss_quantity'] ?? '0' }}" class="mt-1 block w-full rounded-lg border border-line p-2">
            </label>
            <label class="text-sm">Measured gain ({{ $inputUnit->code }})
                <input type="number" name="{{ $prefix }}[gain_quantity]" min="0" step="{{ $increment }}" value="{{ $fields['gain_quantity'] ?? '0' }}" class="mt-1 block w-full rounded-lg border border-line p-2">
            </label>
            @if($embroidery)
                @if(!empty($specs['component_type']))
                    @isset($fields['component_type'])<input type="hidden" name="{{ $prefix }}[component_type]" value="{{ $fields['component_type'] }}">@endisset
                @else
                    <label class="text-sm" x-show="returnUnit !== 'SUIT'">Component type
                        <input :required="returnUnit !== 'SUIT'" :disabled="returnUnit === 'SUIT'" name="{{ $prefix }}[component_type]" maxlength="100" value="{{ $fields['component_type'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-line p-2">
                    </label>
                @endif
                <label class="text-sm" x-show="returnUnit !== 'SUIT'">Actual component count
                    <input type="number" :required="returnUnit !== 'PCS' && returnUnit !== 'SUIT'" :disabled="returnUnit === 'SUIT'" name="{{ $prefix }}[component_count]" min="1" step="1" value="{{ $fields['component_count'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-line p-2">
                </label>
            @endif
            <label class="text-sm">Actual service rate (PKR)
                <input required type="number" name="{{ $prefix }}[actual_unit_rate_pkr]" min="0" step="0.00000001" value="{{ $fields['actual_unit_rate_pkr'] ?? ($restoreSelection && $included ? '' : ($step->rate_pending ? '' : $step->agreed_unit_rate_pkr)) }}" class="mt-1 block w-full rounded-lg border border-line p-2">
            </label>
            <label class="text-sm">Rate per
                <select name="{{ $prefix }}[actual_billing_unit_id]" class="mt-1 block w-full rounded-lg border border-line p-2">
                    @foreach($billingUnits as $unit)
                        <option value="{{ $unit->id }}" @selected((int) ($fields['actual_billing_unit_id'] ?? $step->billing_unit_id) === $unit->id)>{{ $unit->code }} / {{ $unit->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">Billable quantity
                <input type="number" name="{{ $prefix }}[accepted_service_quantity]" min="0" step="0.000001" value="{{ $fields['accepted_service_quantity'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-line p-2">
                <span class="text-xs text-slate-500">Leave blank when the rate uses the returned stock unit or the inspected component count for PCS billing. For another basis, enter the billable quantity and evidence.</span>
            </label>
        </fieldset>
        <label class="text-sm md:col-span-3">Inspection / billing evidence
            <textarea name="{{ $prefix }}[remarks]" :required="converted" maxlength="1000" class="mt-1 block w-full rounded-lg border border-line p-2">{{ $fields['remarks'] ?? '' }}</textarea>
        </label>
    </fieldset>
</section>
