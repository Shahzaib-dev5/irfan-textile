<fieldset class="grid gap-4 rounded-lg bg-slate-50 p-4 md:grid-cols-3">
    <legend class="px-1 text-sm font-semibold" x-text="`Stage ${index + 1}`"></legend>
    <label class="text-sm">
        Processing service
        <select required :name="`steps[${index}][processing_service_id]`" x-model="step.processing_service_id" class="mt-1 block w-full rounded-lg border border-line bg-white p-2">
            <option value="">Choose service</option>
            @foreach($services as $service)
                <option value="{{ $service->id }}">{{ $service->name }}</option>
            @endforeach
        </select>
    </label>
    <template x-if="index === 0">
        <label class="text-sm">
            Input fabric / item
            <select required :name="`steps[${index}][input_item_id]`" x-model="step.input_item_id" class="mt-1 block w-full rounded-lg border border-line bg-white p-2">
                <option value="">Choose item</option>
                @foreach($items as $item)
                    <option value="{{ $item->id }}">{{ $itemLabels[$item->id] }} · {{ $item->baseUnit->code }}</option>
                @endforeach
            </select>
        </label>
    </template>
    <template x-if="index > 0">
        <div class="text-sm">
            Input from stage <span x-text="index"></span>
            <input type="hidden" :name="`steps[${index}][input_item_id]`" :value="steps[index - 1]?.output_item_id || ''">
            <p class="mt-1 rounded-lg border border-line p-2" x-text="itemLabels[steps[index - 1]?.output_item_id] || 'Choose the previous stage’s output first.'"></p>
        </div>
    </template>
    <label class="text-sm">
        Output fabric / item
        <select required :name="`steps[${index}][output_item_id]`" x-model="step.output_item_id" class="mt-1 block w-full rounded-lg border border-line bg-white p-2">
            <option value="">Choose item</option>
            @foreach($items as $item)
                <option value="{{ $item->id }}">{{ $itemLabels[$item->id] }} · {{ $item->baseUnit->code }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm">
        Planned yield ratio
        <input required :name="`steps[${index}][planned_yield_ratio]`" x-model="step.planned_yield_ratio" class="mt-1 block w-full rounded-lg border border-line bg-white p-2">
    </label>
    <label class="text-sm">
        Normal loss fraction (0.05 = 5%)
        <input required :name="`steps[${index}][permitted_normal_loss_fraction]`" x-model="step.permitted_normal_loss_fraction" class="mt-1 block w-full rounded-lg border border-line bg-white p-2">
    </label>
    <button type="button" x-show="steps.length > 1" @click="steps.splice(index, 1)" class="self-end p-2 text-left text-xs text-slate-500">Remove stage</button>
</fieldset>
