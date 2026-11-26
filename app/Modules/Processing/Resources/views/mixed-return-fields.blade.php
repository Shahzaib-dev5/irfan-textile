@php
    $parts = \App\Modules\Processing\Services\FabricMeasurement::COMPONENTS;
    $blank = ['reference' => ''] + array_fill_keys(array_keys($parts), '');
    $sets = collect((array) old('incomplete_sets', $values['incomplete_sets'] ?? []))
        ->filter(fn ($set) => is_array($set))->take(30)
        ->map(fn ($set) => array_replace($blank, array_intersect_key($set, $blank)))->values()->all() ?: [$blank];
@endphp
<fieldset id="fabric-incomplete-sets" x-cloak x-show="returnUnit==='MIXED'" :disabled="returnUnit!=='MIXED'"
    x-data="{sets:@js($sets).map((set,i)=>({...set,key:i})), blank:@js($blank), nextKey:{{ count($sets) }}}"
    class="space-y-4 rounded-lg border border-line p-4 md:col-span-2">
    <p class="text-sm text-slate-500">For each incomplete set, enter the measured meters in each received piece. Leave missing pieces blank. Count the bazu pair as one suit component.</p>
    <template x-for="(set,index) in sets" :key="set.key">
        <div class="rounded-lg border border-line p-3">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h3 class="font-medium" x-text="'Incomplete set '+(index+1)"></h3>
                <button type="button" x-show="sets.length>1" @click="sets.splice(index,1)" class="text-sm text-rose-700">Remove set</button>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-4">
                <label class="text-sm sm:col-span-2 md:col-span-4">Set reference (optional)
                    <input :name="'incomplete_sets['+index+'][reference]'" x-model="set.reference" maxlength="60" class="mt-1 block w-full rounded-lg border-line">
                </label>
                @foreach($parts as $code=>$label)
                <label class="text-sm">{{ $label }} (retained M)
                    <input type="number" min="0.000001" step="0.000001" placeholder="Missing" :name="'incomplete_sets['+index+'][{{ $code }}]'" x-model="set.{{ $code }}" class="mt-1 block w-full rounded-lg border-line">
                </label>
                @endforeach
            </div>
        </div>
    </template>
    <button type="button" @click="sets.push({...blank,key:nextKey++})" :disabled="sets.length>=30" class="rounded-lg border border-line px-4 py-2 text-sm">Add incomplete set</button>
</fieldset>
