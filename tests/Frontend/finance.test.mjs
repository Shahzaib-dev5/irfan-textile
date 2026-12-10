import { test } from 'node:test';
import assert from 'node:assert/strict';
import { financeGuide } from '../../resources/js/finance.js';

const fixture = (kind = 'payment', old = {}) => financeGuide({kind, old, defaultCashbox: 1,
    roles: [{id:'1',customer:false},{id:'2',customer:false},{id:'3',customer:true}],
    accounts: [{id:'21',customer:false},{id:'12',customer:true}],
    banks: [{id:'1',kind:'cash'},{id:'2',kind:'bank'}],
    items: [
        {id:'10',role:'1',account:'21',debit:false,amount:'100000.0000'},
        {id:'15',role:'1',account:'21',debit:false,amount:'500.0001'},
        {id:'11',role:'1',account:'21',debit:true,amount:'30000.0000'},
        {id:'12',role:'2',account:'21',debit:true,amount:'50000.0000'},
        {id:'13',role:'3',account:'12',debit:true,amount:'900.0000'},
        {id:'16',role:'3',account:'12',debit:true,amount:'500.0000'},
        {id:'14',role:'3',account:'12',debit:false,amount:'200.0000'},
    ]});

test('supplier scope excludes other roles and suggests advance adjustment without cash', () => {
    const f = fixture(); f.init(); f.role = '1'; f.chooseRole();
    assert.equal(f.account, '21');
    assert.equal(f.sum(f.credits), '30000.0000');
    assert.deepEqual(f.bills.map(i=>i.id), ['10', '15']);
    f.mode='settlement'; f.bill='10'; f.credit='11'; f.suggest();
    assert.equal(f.applied,'30000.0000');
    f.role='2'; f.chooseRole();
    assert.equal(f.bill,''); assert.equal(f.credit,''); assert.equal(f.applied,'');
});
test('a receipt can cover multiple invoices with exact unapplied and outstanding amounts', () => {
    const f=fixture('receipt'); f.init(); f.role='3'; f.chooseRole();
    f.amount='1000.0001';
    f.toggleBill(f.bills[0], true);
    f.toggleBill(f.bills[1], true);
    assert.equal(f.billPayments[0].amount,'900.0000');
    assert.equal(f.billPayments[1].amount,'100.0001');
    assert.equal(f.unapplied,'0.0000');
    f.billPayments[1].amount = '200';
    assert.equal(f.receiptOverallocated, true);
    f.billPayments[1].amount = '100';
    assert.equal(f.unapplied,'0.0001');
    f.toggleBill(f.bills[1], false);
    assert.equal(f.unapplied,'100.0001');
    const restored = fixture('receipt', {party_role_id: 3, amount: '1000.0001', bill_payments: [
        {open_item_id: 13, amount: '900.0000'}, {open_item_id: 16, amount: '100'},
    ]});
    restored.init();
    assert.equal(restored.unapplied, '0.0001');
    f.bank='1'; f.chooseBank(); assert.equal(f.method,'cash');
    f.bank='2'; f.chooseBank(); assert.equal(f.method,'bank_transfer');
});

test('bill payments support exact partial amounts, removal and restoration', () => {
    const f = fixture('payment', {party_role_id: 1, bill_payments: [{open_item_id: 15, amount: '200.0001'}]});
    f.init();
    assert.equal(f.billPaymentTotal, '200.0001');
    assert.equal(f.billRemaining(f.bills[1], f.billPayments[0].amount), '300.0000');
    f.toggleBill(f.bills[0], true);
    assert.deepEqual(f.billPayments.map(row => row.id), ['10', '15']);
    assert.equal(f.billPaymentTotal, '100200.0001');
    f.toggleBill(f.bills[1], false);
    assert.equal(f.billPaymentTotal, '100000.0000');
    f.role = '2';
    f.chooseRole();
    assert.deepEqual(f.billPayments, []);
});

test('payable amounts group digits and spell out exact PKR amounts', () => {
    const f = fixture();
    assert.equal(f.formatAmount('1200000.0000'), '1,200,000');
    assert.equal(f.money('1210000.0000'), '1,210,000.00 PKR');
    assert.equal(f.amountInWords('1210000.0000'), 'One million two hundred ten thousand Pakistani rupees');
    assert.equal(f.amountInWords('1.2300'), 'One Pakistani rupee and twenty-three paisa');
    assert.equal(f.amountInWords('0.0001'), 'Zero Pakistani rupees and zero point zero one paisa');
    assert.equal(f.money('9999999999999999.1234'), '9,999,999,999,999,999.1234 PKR');
});
test('customer receipts and refunds choose the correct side; validation restores settlement', () => {
    const f=fixture('receipt'); f.init(); f.role='3'; f.chooseRole();
    assert.equal(f.account,'12'); assert.deepEqual(f.targets.map(i=>i.id),['13', '16']);
    const refund=fixture('payment'); refund.init(); refund.role='3'; refund.chooseRole();
    assert.deepEqual(refund.targets.map(i=>i.id),['14']);
    const restored=fixture('settlement',{allocations:[{debit_open_item_id:13,credit_open_item_id:14,amount:'100'}]});
    restored.init(); assert.equal(restored.role,'3'); assert.equal(restored.bill,'13'); assert.equal(restored.credit,'14'); assert.equal(restored.applied,'100');
});

test('new payments default to cash and a bank choice survives validation', () => {
    const fresh = fixture();
    fresh.init();
    assert.equal(fresh.bank, '1');
    assert.equal(fresh.method, 'cash');
    fresh.method = 'bank_transfer';
    fresh.chooseMethod();
    assert.equal(fresh.bank, '');
    fresh.method = 'cash';
    fresh.chooseMethod();
    assert.equal(fresh.bank, '1');

    const restored = fixture('payment', {bank_account_id: 2, method: 'cheque'});
    restored.init();
    assert.equal(restored.bank, '2');
    assert.equal(restored.method, 'cheque');
});
