@php
    $submitted = collect(old('receipt_lines', $values['receipt_lines'] ?? []))->filter(fn ($line) => is_array($line))->keyBy('processing_dispatch_line_id');
    $restoreSelection = $flow || old('processing_dispatch_document_id');
@endphp
<form method="POST" action="{{ route('processing.fabric.store') }}" class="space-y-5" x-data="{}">
    @csrf
    <input type="hidden" name="kind" value="in">
    <input type="hidden" name="processing_dispatch_document_id" value="{{ $selectedChallan->document_id }}">
    <input type="hidden" name="request_key" value="{{ old('request_key', $values['request_key'] ?? (string) Illuminate\Support\Str::uuid()) }}">
    <section class="grid gap-4 rounded-xl border border-line bg-white p-5 md:grid-cols-3">
        <div class="md:col-span-3">
            <h2 class="font-semibold">{{ $selectedChallan->document->number }} / {{ $selectedChallan->vendor->role->party->legal_name }}</h2>
            <p class="mt-1 text-sm text-slate-600">Confirm the returned fabrics on one receipt. Uncheck a fabric that is still with the vendor.</p>
        </div>
        <label class="text-sm">Receipt date
            <input required type="date" name="document_date" value="{{ old('document_date', $values['document_date'] ?? App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}" class="mt-1 block w-full rounded-lg border border-line p-2">
        </label>
        <x-erp.main-warehouse-field name="receiving_location_id" :value="$values['receiving_location_id'] ?? null" />
        <label class="text-sm">Laat / return reference
            <input required name="laat_reference" maxlength="80" value="{{ old('laat_reference', $values['laat_reference'] ?? '') }}" class="mt-1 block w-full rounded-lg border border-line p-2">
        </label>
        <label class="text-sm md:col-span-3">Receipt notes
            <textarea name="remarks" maxlength="1000" class="mt-1 block w-full rounded-lg border border-line p-2">{{ old('remarks', $values['remarks'] ?? '') }}</textarea>
        </label>
    </section>
    @foreach($challanLines as $line)
        @include('module.processing::grouped-fabric-receipt-line', [
            'fields' => $submitted->get($line->id, []),
            'included' => !$restoreSelection || $submitted->has($line->id),
            'specs' => $challanSpecs->get($line->id, []),
        ])
    @endforeach
    @if($flow)
        <p class="text-sm text-slate-500">Review the saved quantities before confirming. To change a saved entry, load the challan again and start a new entry.</p>
    @endif
    <div class="flex flex-wrap gap-3">
        <button name="intent" value="confirm" class="rounded-lg bg-brand px-6 py-3 text-sm text-white">Confirm Fabric In</button>
        <button name="intent" value="save" class="rounded-lg border border-line bg-white px-5 py-3 text-sm">Save for later</button>
    </div>
</form>
