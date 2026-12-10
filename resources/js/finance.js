// Display calculations use exact four-decimal units. Posting is revalidated by FinanceService.
const units = value => {
    if (!/^\d*(\.\d*)?$/.test(String(value || '0'))) return 0n;
    const [whole, fraction = ''] = String(value || '0').split('.');
    return BigInt(whole || '0') * 10000n + BigInt((fraction + '0000').slice(0, 4));
};
const decimal = value => `${value / 10000n}.${String(value % 10000n).padStart(4, '0')}`;
const amountPattern = /^\d{1,16}(?:\.\d{1,4})?$/;
const smallNumbers = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight',
    'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen',
    'seventeen', 'eighteen', 'nineteen'];
const tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
const scales = ['', 'thousand', 'million', 'billion', 'trillion', 'quadrillion'];

function integerWords(value) {
    if (value < 20n) return smallNumbers[Number(value)];
    if (value < 100n) {
        const rest = value % 10n;
        return tens[Number(value / 10n)] + (rest ? '-' + integerWords(rest) : '');
    }
    if (value < 1000n) {
        const rest = value % 100n;
        return integerWords(value / 100n) + ' hundred' + (rest ? ' ' + integerWords(rest) : '');
    }
    const groups = [];
    for (let scale = 0; value > 0n; scale++, value /= 1000n) {
        const group = value % 1000n;
        if (group) groups.unshift([integerWords(group), scales[scale]].filter(Boolean).join(' '));
    }
    return groups.join(' ');
}

export function financeGuide(data) {
    return {
        ...data, role: '', account: '', mode: data.kind === 'settlement' ? 'settlement' : 'money',
        bank: '', method: 'bank_transfer', amount: '', bill: '', credit: '', applied: '',
        billPayments: [],
        init() {
            const old = data.old || {};
            const allocation = old.allocations?.[0];
            this.role = String(old.party_role_id || '');
            this.account = String(old.settlement_account_id || '');
            if (allocation) {
                const item = this.items.find(i => i.id === String(allocation.debit_open_item_id));
                this.role = item?.role || this.role;
                this.account = item?.account || this.account;
                this.mode = 'settlement';
            }
            this.chooseRole(false);
            const cashbox = String(data.defaultCashbox ?? '');
            this.bank = String(old.bank_account_id ?? (old.method && old.method !== 'cash' ? '' : cashbox));
            this.method = old.method || (this.banks.find(b => b.id === this.bank)?.kind === 'cash' ? 'cash' : 'bank_transfer');
            this.amount = old.amount || '';
            this.bill = String(old.apply_to_open_item_id || (allocation ? (this.customer ? allocation.debit_open_item_id : allocation.credit_open_item_id) : '') || '');
            this.credit = String((allocation ? (this.customer ? allocation.credit_open_item_id : allocation.debit_open_item_id) : '') || '');
            this.applied = old.apply_amount || allocation?.amount || '';
            if (this.multipleBills && this.mode === 'money' && Array.isArray(old.bill_payments)) {
                if (this.moneyKind === 'payment') this.amount = '';
                this.billPayments = old.bill_payments
                    .map(row => ({id: String(row?.open_item_id), amount: row?.amount ?? ''}))
                    .filter(row => this.bills.some(item => item.id === row.id));
            }
        },
        get customer() { return this.roles.find(r => r.id === this.role)?.customer || false; },
        get controls() { return this.role ? this.accounts.filter(a => a.customer === this.customer) : []; },
        get scoped() { return this.items.filter(i => i.role === this.role && i.account === this.account); },
        get bills() { return this.scoped.filter(i => i.debit === this.customer); },
        get credits() { return this.scoped.filter(i => i.debit !== this.customer); },
        get moneyKind() { return data.kind === 'settlement' ? (this.customer ? 'receipt' : 'payment') : data.kind; },
        get normalFlow() { return (this.moneyKind === 'receipt') === this.customer; },
        get multipleBills() { return this.normalFlow; },
        get billPaymentTotal() { return this.sum(this.billPayments); },
        get receiptRemaining() { return units(this.amount) - units(this.billPaymentTotal); },
        get receiptOverallocated() { return this.multipleBills && this.moneyKind === 'receipt' && this.receiptRemaining < 0n; },
        get targets() { return this.normalFlow ? this.bills : this.credits; },
        get selectedBill() { return this.items.find(i => i.id === this.bill); },
        get selectedCredit() { return this.credits.find(i => i.id === this.credit); },
        sum(items) { return decimal(items.reduce((total, i) => total + units(i.amount), 0n)); },
        formatAmount(value, minimumDecimals = 0) {
            const [whole, fraction = ''] = String(value).split('.');
            const digits = fraction.replace(/0+$/, '').padEnd(minimumDecimals, '0');
            const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return digits ? `${grouped}.${digits}` : grouped;
        },
        money(value) { return `${this.formatAmount(value, 2)} PKR`; },
        amountInWords(value) {
            if (!/^\d{1,18}(?:\.\d{1,4})?$/.test(String(value))) return '';
            const amount = units(value);
            const rupees = amount / 10000n;
            const paisa = amount % 10000n;
            let words = `${integerWords(rupees)} Pakistani ${rupees === 1n ? 'rupee' : 'rupees'}`;
            if (paisa) {
                const decimalPaisa = String(paisa % 100n).padStart(2, '0').replace(/0+$/, '');
                const fraction = decimalPaisa ? ' point ' + [...decimalPaisa].map(digit => smallNumbers[Number(digit)]).join(' ') : '';
                words += ` and ${integerWords(paisa / 100n)}${fraction} paisa`;
            }
            return words[0].toUpperCase() + words.slice(1);
        },
        amountInput(read, write, limit = null) {
            return {
                editingAmount: false,
                get displayAmount() {
                    const amount = read();
                    return this.editingAmount || !amountPattern.test(amount) ? amount : this.formatAmount(amount);
                },
                enterAmount(event) {
                    const amount = event.target.value.trim().replaceAll(',', '').replace(/^\./, '0.');
                    event.target.value = amount;
                    write(amount);
                },
                validateAmount(input) {
                    const amount = read();
                    let message = '';
                    if (amount && (!amountPattern.test(amount) || units(amount) === 0n)) {
                        message = 'Enter a positive amount with up to four decimal places.';
                    } else if (limit !== null && units(amount) > units(limit)) {
                        message = 'Amount exceeds the outstanding balance.';
                    }
                    input.setCustomValidity(message);
                },
            };
        },
        label(item) { return `${item.number} · ${item.date} · remaining ${this.money(item.amount)}`; },
        chooseRole(reset = true) {
            if (!this.controls.some(a => a.id === this.account)) this.account = this.controls.length === 1 ? this.controls[0].id : '';
            if (reset) this.clearSelection();
        },
        clearSelection() { this.bill = ''; this.credit = ''; this.applied = ''; this.billPayments = []; },
        toggleBill(item, checked) {
            const selected = new Map(this.billPayments.map(row => [row.id, row]));
            if (checked) {
                const available = this.moneyKind === 'receipt' ? this.receiptRemaining : units(item.amount);
                const outstanding = units(item.amount);
                const suggested = available < outstanding ? available : outstanding;
                selected.set(item.id, {id: item.id, amount: suggested > 0n ? decimal(suggested) : ''});
            }
            else selected.delete(item.id);
            this.billPayments = this.bills.filter(bill => selected.has(bill.id)).map(bill => selected.get(bill.id));
        },
        billRemaining(item, amount) {
            const remaining = units(item.amount) - units(amount);
            return decimal(remaining > 0n ? remaining : 0n);
        },
        switchMode() { this.clearSelection(); },
        chooseBank() {
            this.method = this.banks.find(b => b.id === this.bank)?.kind === 'cash' ? 'cash' : 'bank_transfer';
        },
        chooseMethod() {
            const bank = this.banks.find(b => b.id === this.bank);
            if (this.method === 'cash' && bank?.kind !== 'cash') this.bank = String(data.defaultCashbox ?? '');
            if (this.method !== 'cash' && bank?.kind === 'cash') this.bank = '';
        },
        suggest() {
            const target = this.selectedBill;
            const available = this.mode === 'settlement' ? this.selectedCredit?.amount : this.amount;
            this.applied = target && available && units(available) > 0n ? decimal(units(target.amount) < units(available) ? units(target.amount) : units(available)) : '';
        },
        get unapplied() {
            const remaining = this.multipleBills && this.moneyKind === 'receipt'
                ? this.receiptRemaining
                : units(this.amount) - units(this.bill ? this.applied : '0');
            return decimal(remaining > 0n ? remaining : 0n);
        },
    };
}
