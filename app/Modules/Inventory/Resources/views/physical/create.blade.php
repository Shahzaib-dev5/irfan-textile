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

    <form method="POST" action="{{ route('physical-stock.store') }}" class="space-y-3" x-data="{
        source: @js(old('source', 'made')),
        lines: @js($lines),
        nextId: 0,
        maxLines: {{ App\Modules\Inventory\Services\PhysicalSuitStock::MAX_LINES }},
        maxMaterials: {{ App\Modules\Inventory\Services\PhysicalSuitStock::MAX_MATERIAL_ROWS }},
        get materialCount() {
            return this.lines.reduce((count, line) => count + line.materials.length, 0);
        },
        init() {
            this.lines = this.lines.map(line => this.newLine(line));
        },
        newMaterial(row = {}) {
            return { stock_position_id: '', quantity: '', ...row, id: ++this.nextId };
        },
        newLine(line = {}) {
            return {
                item_id: '', itemLabel: '', quantity: '', warehouse_location_id: '', quality_status: 'released',
                batch_number: '', volume_reference: '', remarks: '', reference: '', unit_cost: '',
                ...line, id: ++this.nextId,
                materials: (line.materials?.length ? line.materials : [{}]).map(row => this.newMaterial(row)),
            };
        },
        focusLine(line) {
            this.$nextTick(() => document.getElementById('ready-suit-item-' + line.id)?.focus());
        },
        addLine() {
            const line = this.newLine({ warehouse_location_id: this.lines.at(-1).warehouse_location_id });
            this.lines.push(line);
            this.focusLine(line);
        },
        removeLine(index) {
            this.lines.splice(index, 1);
            this.focusLine(this.lines[Math.min(index, this.lines.length - 1)]);
        },
        field(index, name) {
            return 'lines[' + index + '][' + name + ']';
        },
        materialField(index, materialIndex, name) {
            return this.field(index, 'materials') + '[' + materialIndex + '][' + name + ']';
        },
        selectItem(line, input) {
            const match = Array.from(input.list.options).find(option => option.value === input.value);
            line.itemLabel = input.value;
            line.item_id = match?.dataset.itemId ?? '';
            input.setCustomValidity(input.value && !match ? 'Choose a finished textile item from the list.' : '');
        },
    }">
        @csrf
        <input type="hidden" name="request_key" value="{{ old('request_key', (string) Illuminate\Support\Str::uuid()) }}">

        <section class="space-y-3 rounded-xl border border-line bg-white p-4 sm:p-5">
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
            <label class="block max-w-56 text-sm font-medium">Date for all lines
                <input required type="date" name="document_date" value="{{ old('document_date', App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}"
                    class="mt-1 block h-10 w-full min-w-0 rounded-lg border border-line bg-slate-50 px-3">
            </label>
        </section>

        <template x-for="(line, index) in lines" :key="line.id">
            @include('module.inventory::physical.suit-line')
        </template>
        <datalist id="ready-suit-item-options">
            @foreach($items as $item)
                <option value="{{ $item->readySuitLabel() }}" data-item-id="{{ $item->id }}"></option>
            @endforeach
        </datalist>

        <div x-cloak class="flex flex-wrap items-center justify-between gap-3">
            <button type="button" @click="addLine()" :disabled="lines.length >= maxLines || materialCount >= maxMaterials"
                class="min-h-11 rounded-lg border border-line px-4 py-2 text-sm font-semibold hover:bg-slate-50 disabled:opacity-50"><span aria-hidden="true">+</span> Add line</button>
            <button class="min-h-11 rounded-lg bg-brand px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-dark"
                x-text="lines.length === 1 ? 'Confirm stock in' : 'Confirm ' + lines.length + ' lines'">Confirm stock in</button>
        </div>
    </form>
    @if($canCreateItem)
        @include('module.inventory::physical.item-dialog')
    @endif
</div>
@endsection
