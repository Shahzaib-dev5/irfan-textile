@extends('module.core::layouts.app')
@section('title', $kind==='payment'?'Cash payable voucher':($kind==='receipt'?'Cash receipt voucher':'Party adjustments'))
@section('content')
<div class="finance" x-data="financeGuide(@js($guide))">
    <h1 class="text-3xl font-semibold">{{ $kind === 'receipt' ? 'Cash receipt voucher' : ($kind === 'settlement' ? 'Adjust an advance / existing credit' : 'Cash payable voucher') }}</h1>
    <p class="mt-3 text-slate-500">Choose the party, review what is unpaid, then record money or adjust an advance already recorded.</p>
    @foreach($errors->all() as $error)<p role="alert" class="mt-2 text-sm text-red-600">{{ $error }}</p>@endforeach
    <noscript><p>This guided form requires JavaScript. Enable JavaScript or <a href="{{ route('finance.create', ['kind' => $kind, 'advanced' => 1]) }}">use the standard form</a>.</p></noscript>
    <form method="POST" action="{{ route('finance.store') }}">
        @csrf
        @if(in_array($kind, ['payment', 'receipt'], true))<input type="hidden" name="voucher_list" value="{{ $kind }}">@endif
        <input type="hidden" name="kind" :value="mode === 'settlement' ? 'settlement' : moneyKind">
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) Illuminate\Support\Str::uuid()) }}">
        <section class="panel">
            <h2 class="font-semibold">1. Who is this for?</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <x-erp.party-search label="Search parties and roles"><label>Supplier, processing vendor or customer
                    <select x-model="role" @change="chooseRole()" required>
                        <option value="">Choose party and role</option>
                        <template x-for="r in roles" :key="r.id"><option :value="r.id" x-text="r.name"></option></template>
                    </select>
                </label></x-erp.party-search>
                <label x-show="controls.length > 1">Account for this party
                    <select x-model="account" @change="clearSelection()" :required="controls.length > 1">
                        <option value="">Choose account</option>
                        <template x-for="a in controls" :key="a.id"><option :value="a.id" x-text="a.name"></option></template>
                    </select>
                </label>
            </div>
            <p class="mt-3 text-sm" x-show="role && !controls.length">No matching payable / receivable account is configured. Configure an active posting account in Accounts & cash / bank.</p>
            <div x-show="role && account" class="mt-4 grid gap-4 md:grid-cols-2" aria-live="polite">
                <div class="rounded-lg bg-slate-50 p-4"><p x-text="customer ? 'Invoices still to collect' : 'Bills still to pay'"></p><strong x-text="money(sum(bills))"></strong></div>
                <div class="rounded-lg bg-slate-50 p-4"><p>Available advance / existing credit</p><strong x-text="money(sum(credits))"></strong></div>
            </div>
            <p class="mt-3 text-sm text-slate-500">Remaining amounts for the selected role and account, before this entry. Available credit may include advances, returns or opening credit.</p>
        </section>
        <section class="panel" x-show="role && account">
            <h2 class="font-semibold">2. What do you want to do?</h2>
            <label class="mt-3"><input type="radio" value="money" x-model="mode" @change="switchMode()"> <span x-text="moneyKind === 'payment' ? 'Record a supplier/vendor payment (cash payable voucher)' : 'Record a customer receipt (cash receipt voucher)'"></span></label>
            <label class="mt-3"><input type="radio" value="settlement" x-model="mode" @change="switchMode()"> Adjust an advance / credit already recorded — no new money movement</label>
            <p class="mt-3 text-sm" x-show="credits.length && mode === 'money'">This party has available advance / credit. To use it against a bill, choose the adjustment option above. Record a new cash payable voucher only for additional money actually paid.</p>
        </section>
        <section class="panel" x-show="role && account">
            <h2 class="font-semibold">3. Enter the details</h2>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <label>Transaction date<input type="date" name="document_date" required value="{{ old('document_date', App\Modules\Inventory\Services\InventoryGuard::businessDate()) }}"></label>
                <label>Reference / evidence<input name="reference" maxlength="100" value="{{ old('reference') }}"></label>
                <label class="md:col-span-2">Reason / description<textarea name="description" required minlength="5" maxlength="500">{{ old('description') }}</textarea></label>
            </div>
            <fieldset :disabled="mode !== 'money'" x-show="mode === 'money'" class="mt-4 grid gap-4 md:grid-cols-2">
                <input type="hidden" name="party_role_id" :value="role">
                <input type="hidden" name="settlement_account_id" :value="account">
                <label x-text="moneyKind === 'payment' ? 'Pay from this cash / bank account' : 'Receive into this cash / bank account'"></label><div></div>
                <label>Cash / bank<select name="bank_account_id" x-model="bank" @change="chooseBank()" required><option value="">Choose account</option>@foreach($banks as $b)<option value="{{ $b->id }}">{{ $b->name }} ({{ $b->account_kind }})</option>@endforeach</select></label>
                <label>Method<select name="method" x-model="method" @change="chooseMethod()"><option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="cheque">Cheque</option><option value="other">Other</option></select></label>
                @if($banks->isEmpty())<p class="md:col-span-2 text-sm">No cash / bank account configured. <a class="text-brand" href="{{ route('finance.accounts') }}">Set up your actual cash box or bank account</a> first.</p>@endif
                <div x-show="moneyKind === 'receipt' || !multipleBills || !billPayments.length"
                     x-data="amountInput(() => amount, value => { amount = value; if (!multipleBills) suggest(); })">
                    <input type="hidden" name="amount" :value="amount" :disabled="moneyKind === 'payment' && multipleBills && !!billPayments.length">
                    <label class="text-slate-600">
                        <span x-text="moneyKind === 'receipt' ? 'Total money received' : (multipleBills ? 'Payment on account' : 'Total money paid')"></span> (PKR)
                        <input type="text" inputmode="decimal" :value="displayAmount" @input="enterAmount($event)" @focus="editingAmount = true" @blur="editingAmount = false"
                               x-effect="validateAmount($el)" :disabled="moneyKind === 'payment' && multipleBills && !!billPayments.length"
                               aria-describedby="on-account-amount-words" required>
                    </label>
                    <p class="mt-1 text-sm text-slate-600" id="on-account-amount-words" x-text="amountInWords(amount)"></p>
                </div>
                <div class="md:col-span-2" x-show="multipleBills">
                    <h3 class="font-semibold" x-text="moneyKind === 'receipt' ? 'Invoices to apply this receipt to' : 'Bills to pay'"></h3>
                    <p class="mt-1 text-sm text-slate-600" x-show="bills.length"
                       x-text="moneyKind === 'receipt' ? 'Select one or more invoices and enter the amount received against each.' : 'Select one or more bills and enter the amount to pay on each.'"></p>
                    <p class="mt-1 text-sm text-slate-600" x-show="!bills.length"
                       x-text="moneyKind === 'receipt' ? 'No unpaid invoices for this customer and account.' : 'No unpaid bills for this party and account.'"></p>
                    <div class="mt-3 grid gap-2">
                        <template x-for="item in (multipleBills && mode === 'money' ? bills : [])" :key="item.id">
                            <div class="grid items-start gap-2 rounded-lg border border-slate-200 p-3 md:grid-cols-2">
                                <label class="text-slate-600">
                                    <input type="checkbox" :checked="billPayments.some(row => row.id === item.id)"
                                           :disabled="billPayments.length >= 100 && !billPayments.some(row => row.id === item.id)"
                                           @change="toggleBill(item, $event.target.checked)">
                                    <span x-text="label(item)"></span>
                                </label>
                                <template x-for="row in billPayments.filter(row => row.id === item.id)" :key="row.id">
                                    <div x-data="amountInput(() => row.amount, value => row.amount = value, item.amount)">
                                        <input type="hidden" :name="'bill_payments[' + billPayments.indexOf(row) + '][open_item_id]'" :value="row.id">
                                        <input type="hidden" :name="'bill_payments[' + billPayments.indexOf(row) + '][amount]'" :value="row.amount">
                                        <label class="text-slate-600"><span x-text="moneyKind === 'receipt' ? 'Apply to' : 'Pay on'"></span> <span x-text="item.number"></span> (PKR)
                                            <input type="text" inputmode="decimal" data-bill-payment-amount
                                                   :value="displayAmount" @input="enterAmount($event)" @focus="editingAmount = true" @blur="editingAmount = false"
                                                   x-effect="validateAmount($el)" :aria-describedby="'bill-amount-words-' + item.id" required>
                                        </label>
                                        <p class="mt-1 text-sm text-slate-600" :id="'bill-amount-words-' + item.id" x-text="amountInWords(row.amount)"></p>
                                        <p class="mt-1 text-sm text-slate-600"><span x-text="moneyKind === 'receipt' ? 'Remaining after receipt' : 'Remaining after payment'"></span> <strong x-text="money(billRemaining(item, row.amount))"></strong></p>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                    <p class="mt-2 text-sm" x-show="billPayments.length >= 100" x-text="moneyKind === 'receipt' ? 'Up to 100 invoices per voucher.' : 'Up to 100 bills per voucher.'"></p>
                    <div x-show="billPayments.length" class="mt-3" aria-live="polite">
                        <input type="hidden" name="amount" :value="billPaymentTotal" :disabled="!multipleBills || moneyKind !== 'payment' || !billPayments.length">
                        <span x-text="moneyKind === 'receipt' ? 'Total applied' : 'Total payment'"></span> <strong x-text="money(billPaymentTotal)"></strong>
                        <p class="mt-1 text-sm text-slate-600" x-text="amountInWords(billPaymentTotal)"></p>
                    </div>
                    <p class="mt-3 text-sm text-slate-600" x-show="!billPayments.length"
                       x-text="moneyKind === 'receipt' ? 'Leave invoices unselected to record a receipt on account.' : 'Leave bills unselected to record a payment on account.'"></p>
                    <p class="mt-3 text-sm" x-show="moneyKind === 'receipt' && !receiptOverallocated" aria-live="polite">Remaining on account <strong x-text="money(unapplied)"></strong></p>
                    <p class="mt-3 text-sm text-red-600" x-show="receiptOverallocated" role="alert">Amounts applied cannot exceed the total received.</p>
                </div>
                <label x-show="!multipleBills" class="md:col-span-2">Existing item to refund
                    <select name="apply_to_open_item_id" x-model="bill" @change="suggest()" :disabled="multipleBills"><option value="">No bill — keep as advance / on account</option><template x-for="i in targets" :key="i.id"><option :value="i.id" x-text="label(i)"></option></template></select>
                </label>
                <label x-show="!multipleBills && bill">Amount used against selected item (PKR)<input name="apply_amount" type="number" min="0.0001" step="0.0001" x-model="applied" :disabled="multipleBills || !bill" required></label>
                <p class="text-sm self-center" x-show="!multipleBills" aria-live="polite">Unapplied after this voucher: <strong x-text="money(unapplied)"></strong>.</p>
            </fieldset>
            <fieldset :disabled="mode !== 'settlement'" x-show="mode === 'settlement'" class="mt-4 grid gap-4 md:grid-cols-2">
                <p class="md:col-span-2 text-sm">Use money or credit already recorded. Your bank / cash balance will not change.</p>
                <label>Available advance / credit<select x-model="credit" @change="suggest()" required><option value="">Choose existing advance / credit</option><template x-for="i in credits" :key="i.id"><option :value="i.id" x-text="label(i)"></option></template></select></label>
                <label>Unpaid bill / invoice<select x-model="bill" @change="suggest()" required><option value="">Choose bill / invoice</option><template x-for="i in bills" :key="i.id"><option :value="i.id" x-text="label(i)"></option></template></select></label>
                <input type="hidden" name="allocations[0][debit_open_item_id]" :value="customer ? bill : credit">
                <input type="hidden" name="allocations[0][credit_open_item_id]" :value="customer ? credit : bill">
                <label>Advance / credit to use (PKR)<input name="allocations[0][amount]" type="number" min="0.0001" step="0.0001" x-model="applied" required></label>
                <p class="text-sm self-center" x-show="!credits.length || !bills.length">You need both an available advance / credit and an unpaid bill for this role and account. Record the missing source first.</p>
            </fieldset>
        </section>
        <section class="panel">
            <p class="mb-3 text-sm">Review the party, date and amount. Confirm saves once; posted corrections require a reversal.</p>
            <button :disabled="!role || !account || (mode === 'money' && receiptOverallocated) || (mode === 'settlement' && (!bill || !credit))" x-text="mode === 'settlement' ? 'Confirm advance adjustment' : (moneyKind === 'payment' ? 'Confirm cash payable voucher' : 'Confirm cash receipt voucher')">Confirm</button>
            <a class="ml-4 text-sm" href="{{ in_array($kind, ['payment', 'receipt'], true) ? route('finance.vouchers.index', $kind) : route('finance.index') }}">Cancel</a>
            <a class="ml-4 text-sm text-brand" href="{{ route('finance.create', ['kind' => $kind, 'advanced' => 1]) }}">Advanced form / multiple allocations</a>
        </section>
    </form>
</div>
@endsection
<style>
.finance label{display:block;font-size:.875rem;color:#475569}.finance input:not([type=hidden]):not([type=radio]),.finance select,.finance textarea{width:100%;border:1px solid #cbd5e1;border-radius:.5rem;padding:.6rem;background:white;color:#0f172a}.finance .panel{background:white;border:1px solid #e2e8f0;border-radius:.8rem;padding:1.25rem;margin-top:1rem}.finance button{padding:.6rem 1rem;border-radius:.5rem;background:#126b5b;color:white}.finance button:disabled{opacity:.5;cursor:not-allowed}
.finance input[type=radio],.finance input[type=checkbox]{width:auto!important;display:inline-block!important;margin-right:.5rem}
</style>
