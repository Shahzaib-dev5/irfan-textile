@php
    $field = 'mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal';
@endphp

<template x-teleport="body">
    <div x-show="quickOpen" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-slate-950/60 p-4"
        @keydown.escape.window="if (!quickBusy) quickOpen = false">
        <section role="dialog" aria-modal="true" aria-labelledby="grey-fabric-dialog-title"
            @click.outside="if (!quickBusy) quickOpen = false"
            class="max-h-[calc(100dvh-2rem)] w-full max-w-xl overflow-y-auto rounded-xl border border-line bg-white p-5 shadow-xl">
            <h2 id="grey-fabric-dialog-title" class="text-lg font-semibold">Add grey fabric item</h2>
            <form class="mt-4 space-y-4" @submit.prevent="saveQuick()">
                <p x-show="quickError" x-text="quickError" role="alert" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700"></p>
                @if($greyUnits->isEmpty())
                    <p class="text-sm text-slate-500">Activate a grey fabric unit in Textile settings before adding an item.</p>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-medium">SKU
                        <input required x-ref="greyFabricSku" x-model="quick.sku" maxlength="60" class="{{ $field }}">
                    </label>
                    <label class="text-sm font-medium">Name
                        <input required x-model="quick.name" maxlength="200" class="{{ $field }}">
                    </label>
                    <label class="text-sm font-medium">Category
                        <select required x-model="quick.category_id" class="{{ $field }}">
                            <option value="">Select category</option>
                            @foreach($itemCategories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-medium">Unit of measure
                        <select required x-model="quick.base_unit_id" @change="quick.track_rolls = false" class="{{ $field }}">
                            <option value="">Select unit</option>
                            @foreach($greyUnits as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->code }} · {{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-medium sm:col-span-2">Fabric composition (optional)
                        <input x-model="quick.fabric.composition" maxlength="200" placeholder="e.g. 100% cotton" class="{{ $field }}">
                    </label>
                    <label x-show="canTrackGreyRolls()"
                        class="flex items-center gap-2 text-sm sm:col-span-2">
                        <input type="checkbox" x-model="quick.track_rolls"> Track individual rolls
                    </label>
                </div>
                <details>
                    <summary class="cursor-pointer text-sm font-medium">Optional fabric details</summary>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <label class="text-sm font-medium">Weave<input x-model="quick.fabric.weave" maxlength="100" class="{{ $field }}"></label>
                        <label class="text-sm font-medium">Width (mm)<input type="number" min="0.001" step="0.001" x-model="quick.fabric.width_mm" class="{{ $field }}"></label>
                        <label class="text-sm font-medium">GSM<input type="number" min="0.001" step="0.001" x-model="quick.fabric.gsm" class="{{ $field }}"></label>
                    </div>
                </details>
                <div class="flex justify-end gap-3">
                    <button type="button" @click="quickOpen = false" :disabled="quickBusy" class="rounded-lg border border-line px-4 py-2 text-sm">Cancel</button>
                    <button type="submit" :disabled="quickBusy || !quick.base_unit_id" class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white" x-text="quickBusy ? 'Saving…' : 'Add and select'"></button>
                </div>
            </form>
        </section>
    </div>
</template>
