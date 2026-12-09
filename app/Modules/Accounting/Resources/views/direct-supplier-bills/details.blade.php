<section class="panel">
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="font-semibold">{{ $bill->supplier->party->legal_name }}</h2>
        <a class="text-sm text-brand no-print" href="{{ route('finance.report', ['report' => 'party', 'party' => $bill->supplier->party_id, 'from' => $document->document_date->toDateString()]) }}">Supplier ledger</a>
        <a class="text-sm text-brand no-print" href="{{ route('finance.direct-supplier-bills.index') }}">All direct supplier bills</a>
        @if($document->status === 'posted' && auth()->user()->hasPermissionTo('accounting.finance.post') && auth()->user()->hasPermissionTo('accounting.finance.reverse'))
            <a class="action no-print" href="{{ route('finance.direct-supplier-bills.edit', $bill) }}">Edit bill</a>
        @endif
    </div>
    @if(session('status'))<p role="status" class="mt-3 text-sm text-emerald-700">{{ session('status') }}</p>@endif
    @if($bill->reference !== null)<p class="mt-3 text-sm">Supplier reference {{ $bill->reference }}</p>@endif
    @if($bill->replacedBill)<p class="mt-2 text-sm">Replaces <a class="text-brand" href="{{ route('finance.show', $bill->replaces_document_id) }}">{{ $bill->replacedBill->document->number }}</a></p>@endif
    @if($bill->replacement)<p class="mt-2 text-sm">Replaced by <a class="text-brand" href="{{ route('finance.show', $bill->replacement->document_id) }}">{{ $bill->replacement->document->number }}</a></p>@endif
    <div class="scroll mt-3">
        <table>
            <thead><tr><th>Product</th><th>Quantity</th><th>Rate PKR</th><th>Discount PKR</th><th>Net PKR</th></tr></thead>
            <tbody>
                @foreach($bill->lines as $line)
                    <tr><td>{{ $line->product }}</td><td>{{ rtrim(rtrim($line->quantity, '0'), '.') }} {{ $line->unit_code }}</td><td>{{ rtrim(rtrim($line->unit_price_pkr, '0'), '.') }}</td><td>{{ $line->discount_pkr }}</td><td>{{ $line->net_pkr }}</td></tr>
                @endforeach
            </tbody>
            <tfoot><tr><th colspan="4">Bill total (PKR)</th><th>{{ $bill->total_pkr }}</th></tr></tfoot>
        </table>
    </div>
    @if($document->status === 'posted' && auth()->user()->hasPermissionTo('accounting.finance.reverse'))
        <details class="no-print mt-4" @if($errors->any()) open @endif>
            <summary class="cursor-pointer text-sm text-rose-700">Delete bill</summary>
            @if($errors->any())
                <div role="alert" class="mt-3 text-sm text-rose-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
            @endif
            <p class="my-3 text-sm">Deleting reverses the ledger entry and retains the original bill in history. Any applied payment remains recorded as available credit.</p>
            <form method="POST" action="{{ route('finance.direct-supplier-bills.destroy', $bill) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                @method('DELETE')
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) Illuminate\Support\Str::uuid()) }}">
                <label>Correction date<input type="date" name="correction_date" min="{{ $document->document_date->toDateString() }}" max="{{ App\Modules\Inventory\Services\InventoryGuard::businessDate() }}" value="{{ old('correction_date', $document->document_date->toDateString()) }}" required></label>
                <button type="submit">Confirm deletion</button>
            </form>
        </details>
    @endif
</section>
