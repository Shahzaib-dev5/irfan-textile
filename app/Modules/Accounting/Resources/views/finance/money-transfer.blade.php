@extends('module.core::layouts.app')
@section('title', 'Money Transfer')
@section('breadcrumb', 'Finance / Money Transfer')

@section('content')
@php
    $eligible = $accounts->where('transfer_enabled', true);
    $accountsByLedger = $accounts->keyBy('ledger_account_id');
@endphp
<div class="finance mx-auto max-w-6xl">
    <h1 class="text-3xl font-semibold">Money Transfer</h1>
    <p class="mt-2 text-sm text-slate-600">Record money moved between company cashboxes and bank accounts.</p>

    <section class="panel">
        <h2 class="text-lg font-semibold">Cashbox and bank balances</h2>
        <p class="mt-1 text-sm text-slate-600">Posted ledger balances as of {{ \Illuminate\Support\Carbon::parse($today)->format('d M Y') }}.</p>
        <div class="scroll mt-3">
            <table>
                <thead>
                    <tr><th scope="col">Account</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Balance (PKR)</th></tr>
                </thead>
                <tbody>
                    @forelse($accounts as $account)
                        <tr>
                            <td>{{ $account->code }} / {{ $account->name }}</td>
                            <td>{{ $account->account_kind === 'cash' ? 'Cashbox' : 'Bank' }}</td>
                            <td>{{ $account->transfer_enabled ? 'Active' : 'Unavailable for transfer' }}</td>
                            <td class="tabular-nums">{{ $account->book_balance }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No company cashbox or bank accounts are configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if(auth()->user()->hasPermissionTo('accounting.finance.post'))
        <section class="panel">
            <h2 class="text-lg font-semibold">New transfer</h2>
            @if($setupMessage)
                <p class="mt-2 text-sm" role="status">{{ $setupMessage }}</p>
            @elseif($eligible->count() >= 2)
                <form class="mt-3 grid gap-4 md:grid-cols-2" method="POST" action="{{ route('finance.money-transfers.store') }}">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                    @foreach(['from_bank_account_id' => 'Transfer from', 'to_bank_account_id' => 'Transfer to'] as $field => $label)
                        <label>{{ $label }}
                            <select name="{{ $field }}" required>
                                <option value="">Choose a cashbox or bank account</option>
                                @foreach($eligible as $account)
                                    <option value="{{ $account->id }}" @selected((string) old($field) === (string) $account->id)>
                                        {{ $account->name }} ({{ $account->code }}) / PKR {{ $account->book_balance }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                    <label>Transfer date <input type="date" name="document_date" max="{{ $today }}" value="{{ old('document_date', $today) }}" required></label>
                    <label>Amount (PKR) <input type="number" name="amount" inputmode="decimal" min="0.0001" step="0.0001" value="{{ old('amount') }}" required></label>
                    <label>Reference (optional) <input name="reference" value="{{ old('reference') }}" maxlength="100"></label>
                    <label>Note (optional) <input name="description" value="{{ old('description') }}" maxlength="200"></label>
                    <div class="md:col-span-2"><button type="submit">Confirm transfer</button></div>
                </form>
            @else
                <p class="mt-2 text-sm">Set up at least two active accounts in <a class="text-brand" href="{{ route('finance.accounts') }}">Accounts &amp; cash / bank</a> to record a transfer.</p>
            @endif
        </section>
    @endif

    <section class="panel">
        <h2 class="text-lg font-semibold">Transfer history</h2>
        <div class="scroll mt-3">
            <table>
                <thead>
                    <tr><th scope="col">Voucher</th><th scope="col">Date</th><th scope="col">From</th><th scope="col">To</th><th scope="col">Amount (PKR)</th><th scope="col">Status</th></tr>
                </thead>
                <tbody>
                    @forelse($transfers as $transfer)
                        @php
                            $from = $transfer->journal->lines->firstWhere('line_no', 1);
                            $to = $transfer->journal->lines->firstWhere('line_no', 2);
                        @endphp
                        <tr>
                            <td><a class="text-brand" href="{{ route('finance.show', $transfer) }}">{{ $transfer->number }}</a></td>
                            <td>{{ $transfer->document_date->format('d M Y') }}</td>
                            <td>{{ $accountsByLedger->get($from->ledger_account_id)?->name ?? $from->account->name }}</td>
                            <td>{{ $accountsByLedger->get($to->ledger_account_id)?->name ?? $to->account->name }}</td>
                            <td class="tabular-nums">{{ $transfer->journal->total_debit }}</td>
                            <td>{{ \App\Modules\Core\Support\DocumentPresentation::status($transfer->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No Money Transfer vouchers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $transfers->links() }}
    </section>
</div>
@endsection
