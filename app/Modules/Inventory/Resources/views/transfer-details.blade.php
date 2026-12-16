<section class="mb-6 rounded-xl border border-line bg-white p-6">
    @if($document->external_reference)
        <p class="text-sm"><strong>Reference</strong> {{ $document->external_reference }}</p>
    @endif
    @if($transfer->remarks)
        <p class="mb-4 text-sm text-slate-600"><strong>Remarks</strong> {{ $transfer->remarks }}</p>
    @endif
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b text-slate-500">
                <tr>
                    <th scope="col" class="p-3">Item</th>
                    <th scope="col" class="p-3">From warehouse</th>
                    <th scope="col" class="p-3">To warehouse</th>
                    <th scope="col" class="p-3">Quantity</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transfer->lines as $line)
                    @php($item = $line->source->lot->item)
                    <tr class="border-b border-line">
                        <td class="p-3"><strong>{{ $item->sku }}</strong><div class="text-xs text-slate-500">{{ $item->name }}</div></td>
                        <td class="p-3">{{ $line->source->location->display_name }}</td>
                        <td class="p-3">{{ $line->destination->location->display_name }}</td>
                        <td class="whitespace-nowrap p-3 tabular-nums">{{ rtrim(rtrim($line->quantity, '0'), '.') }} {{ $item->baseUnit->code }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
