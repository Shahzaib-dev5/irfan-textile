<section class="space-y-3 rounded-xl border border-line bg-white p-4 sm:p-5">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-sm font-semibold">Item and quantity <span x-show="lines.length > 1" x-text="'· Line ' + (index + 1)"></span></h2>
        <button type="button" x-show="lines.length > 1" @click="removeLine(index)" class="text-sm text-rose-700">Remove line</button>
    </div>
    <div>
        <label :for="'ready-suit-item-' + line.id" class="mb-1 block text-sm font-medium">Finished textile item</label>
        <div class="flex items-start gap-2">
            <input type="hidden" :name="field(index, 'item_id')" :value="line.item_id">
            <input required :id="'ready-suit-item-' + line.id" list="ready-suit-item-options" autocomplete="off" type="text"
                :value="line.itemLabel" placeholder="Search and choose an item"
                @input="selectItem(line, $el)"
                class="h-10 w-full min-w-0 flex-1 rounded-lg border border-line bg-slate-50 px-3 text-sm">
            @if($canCreateItem)
                <button type="button" @click="$dispatch('ready-suit-item-open', { picker: document.getElementById('ready-suit-item-' + line.id) })"
                    class="min-h-10 shrink-0 rounded-lg border border-line px-3 text-sm font-semibold hover:bg-slate-50"><span aria-hidden="true">+</span> New item</button>
            @endif
        </div>
    </div>
    <div class="grid gap-3 min-[480px]:grid-cols-2">
        <label class="block text-sm font-medium">Suit quantity
            <input required type="number" min="1" max="999999999" step="1" :name="field(index, 'quantity')" x-model="line.quantity" placeholder="0"
                class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3 text-base font-semibold tabular-nums">
        </label>
        <div class="min-w-0 [&_label]:font-medium [&_select]:h-10 [&_select]:bg-slate-50">
            <x-erp.main-warehouse-field bind-name="field(index, 'warehouse_location_id')" model="line.warehouse_location_id" />
        </div>
    </div>

    <h3 class="border-t border-line pt-3 text-sm font-semibold">Quality and traceability</h3>
    <div class="grid gap-3 min-[480px]:grid-cols-3">
        <label class="block text-sm font-medium">Quality
            <select :name="field(index, 'quality_status')" x-model="line.quality_status" class="mt-1 block h-10 w-full min-w-0 rounded-lg border border-line bg-slate-50 px-3">
                @foreach(['pending' => 'Pending inspection', 'released' => 'Inspected and ready for sale', 'held' => 'Held', 'rejected' => 'Rejected'] as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">Batch number <span class="font-normal text-slate-500">(optional)</span>
            <input maxlength="50" :name="field(index, 'batch_number')" x-model="line.batch_number" placeholder="Generated if left blank"
                class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3">
        </label>
        <label class="block text-sm font-medium">Vol no / reference <span class="font-normal text-slate-500">(optional)</span>
            <input maxlength="100" :name="field(index, 'volume_reference')" x-model="line.volume_reference"
                class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3">
        </label>
    </div>
    <label class="block text-sm font-medium">Source / inspection notes <span class="font-normal text-slate-500">(optional)</span>
        <textarea rows="2" minlength="5" maxlength="1000" :name="field(index, 'remarks')" x-model="line.remarks"
            class="mt-1 block min-h-[4.75rem] w-full rounded-lg border border-line bg-slate-50 px-3 py-2"></textarea>
    </label>

    <fieldset x-show="source === 'opening'" :disabled="source !== 'opening'" class="min-w-0 space-y-2 border-t border-line pt-3">
        <h3 class="text-sm font-semibold">Opening stock details</h3>
        <p class="text-xs text-slate-600">Record each opening quantity once.</p>
        <div class="grid gap-3 min-[480px]:grid-cols-2">
            <label class="block text-sm font-medium">Opening schedule reference <span class="font-normal text-slate-500">(optional)</span>
                <input :name="field(index, 'reference')" x-model="line.reference" maxlength="120"
                    class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3">
            </label>
            <label class="block text-sm font-medium">Cost per suit, PKR <span class="font-normal text-slate-500">(optional)</span>
                <input type="number" min="0" step="0.00000001" :name="field(index, 'unit_cost')" x-model="line.unit_cost"
                    :aria-describedby="'ready-suit-cost-help-' + line.id" placeholder="0"
                    class="mt-1 block h-10 w-full rounded-lg border border-line bg-slate-50 px-3">
                <span :id="'ready-suit-cost-help-' + line.id" class="mt-1 block text-xs text-slate-600">Left blank, it records PKR 0 per suit.</span>
            </label>
        </div>
    </fieldset>

    <fieldset x-show="source === 'made'" :disabled="source !== 'made'" class="min-w-0 space-y-3 border-t border-line pt-3">
        <div>
            <h3 class="text-sm font-semibold">Actual fabric / material used</h3>
            <p class="mt-1 text-sm text-slate-600">Enter all material used for this line. Its existing cost, including recorded processing charges, transfers to the suits.</p>
        </div>
        <template x-for="(row, materialIndex) in line.materials" :key="row.id">
            <div class="grid items-end gap-3 rounded-lg border border-line p-3 sm:grid-cols-3">
                <x-erp.select-filter label="material lots" class="min-w-0 sm:col-span-2">
                    <x-slot:heading>
                        <label :for="'ready-suit-material-' + row.id" class="block text-sm font-medium">Source fabric / material lot</label>
                    </x-slot:heading>
                    <select required :id="'ready-suit-material-' + row.id" :name="materialField(index, materialIndex, 'stock_position_id')"
                        x-model="row.stock_position_id" class="h-11 w-full rounded-lg border border-line px-3 text-sm">
                        <option value="">Choose actual stock</option>
                        @foreach($materials as $position)
                            <option value="{{ $position->id }}">{{ $position->lot->item->name }} / @if($position->lot->external_lot_reference){{ $position->lot->external_lot_reference }} / @endif{{ $position->lot->lot_number }} / {{ $position->location->warehouse->name }} / {{ $position->lot->item->baseUnit->code }}</option>
                        @endforeach
                    </select>
                </x-erp.select-filter>
                <label class="block text-sm font-medium">Quantity used (source unit)
                    <input required type="number" min="0.000001" step="0.000001" :name="materialField(index, materialIndex, 'quantity')"
                        x-model="row.quantity" class="mt-1 block h-11 w-full rounded-lg border border-line px-3">
                </label>
                <button type="button" x-show="line.materials.length > 1" @click="line.materials.splice(materialIndex, 1)" class="text-left text-sm text-rose-700">Remove material</button>
            </div>
        </template>
        <button type="button" @click="line.materials.push(newMaterial())" :disabled="line.materials.length >= 100 || materialCount >= maxMaterials"
            class="rounded-lg border border-line px-4 py-2 text-sm font-medium hover:bg-slate-50 disabled:opacity-50">Add material</button>
    </fieldset>
</section>
