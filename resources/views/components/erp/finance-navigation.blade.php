@if(auth()->user()?->hasPermissionTo('accounting.finance.view'))
<div class="mt-2 rounded-xl border border-line bg-slate-50/60" x-data="{open:@js(request()->is('accounting/finance*'))}">
    <button type="button" @click="open=!open" :aria-expanded="open" aria-controls="finance-sidebar-links" class="flex w-full items-center justify-between px-3 py-3 text-sm font-semibold">
        <span>Accounting & finance</span><span x-text="open?'-':'+'"></span>
    </button>
    <div id="finance-sidebar-links" x-show="open" class="space-y-1 px-2 pb-3">
        <a class="block px-3 py-2 text-sm text-brand" href="{{ route('finance.index') }}">Journals</a>
        <a class="block px-3 py-2 text-sm {{ request()->routeIs('finance.money-transfers.*') ? 'font-semibold text-brand' : '' }}" href="{{ route('finance.money-transfers.index') }}">Money Transfer</a>
        @php($voucherActive = request()->routeIs('finance.vouchers.*', 'finance.expenses.create') || (request()->routeIs('finance.create') && in_array(request()->query('kind'), ['payment', 'receipt'], true)))
        <details @if($voucherActive) open @endif class="rounded-lg">
            <summary class="cursor-pointer px-3 py-2 text-sm">Voucher</summary>
            <div id="finance-sidebar-voucher-links" class="pl-3">
                <a class="block px-3 py-2 text-sm" href="{{ route('finance.vouchers.index', 'expense') }}">Company expense voucher</a>
                @foreach(['payment' => 'Cash payable voucher', 'receipt' => 'Cash receipt voucher'] as $kind => $label)
                    <a class="block px-3 py-2 text-sm" href="{{ route('finance.vouchers.index', $kind) }}">{{ $label }}</a>
                @endforeach
            </div>
        </details>
        @if(auth()->user()->hasPermissionTo('accounting.finance.post'))
            @foreach(['journal' => 'Journal entry', 'cash_journal' => 'Cash / bank journal', 'settlement' => 'Apply existing credit'] as $kind => $label)
                <a class="block px-3 py-2 text-sm" href="{{ route('finance.create', ['kind' => $kind]) }}">{{ $label }}</a>
            @endforeach
        @endif
        <x-erp.finance-textile-bills :sidebar="true" />
        <a class="block px-3 py-2 text-sm" href="{{ route('finance.accounts') }}">Accounts & cash / bank</a>
        <a class="block px-3 py-2 text-sm" href="{{ route('finance.report', ['report' => 'open']) }}">Payables / receivables</a>
        <a class="block px-3 py-2 text-sm" href="{{ route('finance.report') }}">Financial statements</a>
        @if(auth()->user()->hasPermissionTo('accounting.finance.reconcile'))
            <a class="block px-3 py-2 text-sm" href="{{ route('finance.bank') }}">Bank reconciliation</a>
        @endif
    </div>
</div>
@endif

