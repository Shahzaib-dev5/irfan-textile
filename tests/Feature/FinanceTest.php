<?php

namespace Tests\Feature;

use App\Models\AccessRole;
use App\Models\AccountingPeriod;
use App\Models\BankStatementLine;
use App\Models\CompanySetting;
use App\Models\CustomerProfile;
use App\Models\Document;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\PartyOpenItem;
use App\Models\PartyRole;
use App\Models\PartyRoleType;
use App\Models\PaymentTerm;
use App\Models\Permission;
use App\Models\Payment;
use App\Models\PostingAccount;
use App\Models\PurchaseInvoiceLine;
use App\Models\PurchaseInvoiceReceiptMatch;
use App\Models\PurchaseReturnLine;
use App\Models\Receipt;
use App\Models\SettlementAllocation;
use App\Models\StockMovement;
use App\Models\User;
use App\Modules\Accounting\Services\BankReconciliationService;
use App\Modules\Accounting\Services\CompanyExpense;
use App\Modules\Accounting\Services\FinanceAccounts;
use App\Modules\Accounting\Services\FinanceReports;
use App\Modules\Accounting\Services\SupplierCreditService;
use Database\Seeders\SalesSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\FinanceFixtures;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    public function test_vouchers_show_ten_rows_and_ledger_shows_twenty_with_running_balance(): void
    {
        $this->cashOpening('100');
        for ($i = 0; $i < 21; $i++) {
            $this->finance->confirm($this->admin->id, $this->paymentData('1'));
        }

        $voucherFilters = ['kind' => 'payment', 'search' => 'PV-'];
        $this->get(route('finance.vouchers.index', $voucherFilters))->assertOk()
            ->assertViewHas('documents', fn ($rows) => $rows->count() === 10 && $rows->total() === 21
                && str_contains($rows->nextPageUrl(), 'search=PV-'));
        $this->get(route('finance.vouchers.index', $voucherFilters + ['page' => 3]))->assertOk()
            ->assertViewHas('documents', fn ($rows) => $rows->count() === 1);

        $ledgerFilters = ['report' => 'ledger', 'account' => $this->bank->ledger_account_id, 'from' => $this->date, 'to' => $this->date];
        $this->get(route('finance.report', $ledgerFilters))->assertOk()
            ->assertViewHas('result', fn ($result) => $result['rows']->count() === 20
                && str_contains($result['rows']->nextPageUrl(), 'account='.$this->bank->ledger_account_id));
        $this->get(route('finance.report', $ledgerFilters + ['page' => 2]))->assertOk()
            ->assertViewHas('result', fn ($result) => $result['rows']->count() === 2
                && $result['rows']->first()->running === '80.0000' && $result['rows']->last()->running === '79.0000');
        $this->get(route('finance.report', $ledgerFilters + ['format' => 'print', 'page' => 2]))->assertOk()
            ->assertViewHas('result', fn ($result) => $result['rows']->count() === 22);

        $this->get(route('parties.ledger', ['party' => $this->supplier->party_id, 'from' => $this->date, 'to' => $this->date]))->assertOk()
            ->assertViewHas('result', fn ($result) => $result['rows']->count() === 20 && $result['rows']->total() === 21);
    }

    public function test_company_expense_creates_gl_and_posts_balanced_cash_journal_once(): void
    {
        $this->get(route('finance.expenses.create'))->assertOk()->assertSee('Company expense voucher');
        $input = [
            'idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date,
            'bank_account_id' => $this->bank->id, 'new_expense_code' => '5300',
            'new_expense_name' => 'Staff refreshments', 'amount' => '500',
            'reference' => 'TEA-001', 'description' => 'Tea for office staff',
        ];
        $expense = app(CompanyExpense::class);
        $document = $expense->confirm($this->admin->id, $input);
        $this->get(route('finance.show', $document))->assertOk()
            ->assertSee('New company expense')
            ->assertSee('<a class="inline-block rounded-lg bg-brand px-4 py-2 text-sm text-white" href="'.route('finance.expenses.create').'">New company expense</a>', false);
        $account = LedgerAccount::where('code', '5300')->firstOrFail();
        $this->assertSame('expense', $account->account_type);
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $document->id, 'ledger_account_id' => $account->id, 'debit' => '500.0000']);
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $document->id, 'ledger_account_id' => $this->bank->ledger_account_id, 'credit' => '500.0000']);
        $count = JournalLine::count();
        $this->assertSame($document->id, $expense->confirm($this->admin->id, $input)->id);
        $this->assertSame($count, JournalLine::count());
        $this->post(route('finance.expenses.store'), array_replace($input, ['idempotency_key' => (string) Str::uuid(), 'new_expense_code' => null, 'new_expense_name' => null, 'expense_account_id' => $account->id]))->assertRedirect();
        $this->assertSame($count + 2, JournalLine::count());

        $optional = array_replace($input, ['idempotency_key' => (string) Str::uuid(), 'new_expense_code' => null, 'new_expense_name' => null, 'expense_account_id' => $account->id]);
        unset($optional['reference'], $optional['description']);
        $this->post(route('finance.expenses.store'), $optional)->assertRedirect()->assertSessionHasNoErrors();
        $autoReference = 'EXP-'.strtoupper(substr(str_replace('-', '', $optional['idempotency_key']), 0, 12));
        $this->assertDatabaseHas('journal_entries', ['description' => '['.$autoReference.'] Staff refreshments paid from '.$this->bank->name]);
    }

    public function test_finance_groups_voucher_lists_and_requires_post_access_to_create(): void
    {
        $bill = $this->billItem()->journalLine->document;
        $response = $this->get(route('finance.index'))->assertOk();
        foreach (['expense', 'payment', 'receipt'] as $kind) {
            $response->assertSee(route('finance.vouchers.index', $kind));
        }

        $role = AccessRole::create(['code' => 'finance-menu-viewer', 'name' => 'Finance menu viewer']);
        $role->permissions()->attach(Permission::where('code', 'accounting.finance.view')->value('id'));
        $viewer = User::factory()->create();
        $viewer->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);
        $this->actingAs($viewer)->get(route('finance.vouchers.index', 'payment'))->assertOk()
            ->assertSee('Cash payable vouchers')->assertDontSee('New cash payable voucher');
        $this->get(route('finance.create', ['kind' => 'payment']))->assertForbidden();
        $this->get(route('finance.report', ['report' => 'open']))->assertOk()->assertSee($bill->number)
            ->assertSee($this->supplier->party->legal_name)->assertDontSee($this->item->name);
        $ledgerUrl = route('finance.report', ['report' => 'ledger', 'from' => $this->date, 'to' => $this->date]);
        $this->get($ledgerUrl)->assertOk()->assertSee($bill->number)->assertDontSee($this->item->name)
            ->assertSee('report-sheet')->assertSee('report-brand')->assertSee('General ledger')
            ->assertSee('Generated from posted journals')
            ->assertSee('class="report-brand" role="banner"', false)
            ->assertDontSee('<header class="report-brand"', false)
            ->assertSee('.no-print,.finance-report form.no-print,.finance-report .screen-heading{display:none!important}', false)
            ->assertSee('margin:0}.no-print', false);
        $this->actingAs($this->admin)->get(route('finance.report', ['report' => 'open']))->assertOk()
            ->assertSee($this->item->name)->assertSee('Billed 100 M');
        $this->get($ledgerUrl)->assertOk()->assertSee($this->item->name)->assertSee('Billed 100 M');
    }

    public function test_ledger_exports_use_the_selected_account_and_print_friendly_columns(): void
    {
        CompanySetting::updateOrCreate(['setting_key' => 'company.invoice_contacts'], [
            'value_json' => ['contacts' => [
                ['name' => 'Sales office', 'number' => '0300-1111111'],
                ['name' => 'Accounts office', 'number' => '0300-2222222'],
            ]],
            'updated_by' => $this->admin->id,
        ]);
        $opening = $this->cashOpening('1234.5678');
        $payment = $this->finance->confirm($this->admin->id, $this->paymentData('234.5678'));
        $filters = ['report' => 'ledger', 'account' => $this->bank->ledger_account_id, 'from' => $this->date, 'to' => $this->date];
        $this->get(route('finance.report', $filters))->assertOk()
            ->assertSee('Running net')->assertSee($opening->number)->assertSee($payment->number)
            ->assertSee('Print report')->assertSee('Download PDF');

        $this->get(route('finance.report', $filters + ['format' => 'print', 'page' => 2]))->assertOk()
            ->assertSeeInOrder(['Sales office:', '0300-1111111', 'Accounts office:', '0300-2222222', '>Debit</th>', '>Credit</th>', 'Opening balance'], false)
            ->assertSee('<td class="amount">1,234.5678</td>', false)
            ->assertSeeInOrder(['<td class="amount">234.5678</td>', '1,000.00', 'Closing balance'], false)
            ->assertSee('<td class="amount"></td>', false)
            ->assertDontSee('>+1,234.5678</td>', false)->assertDontSee('>-234.5678</td>', false)
            ->assertDontSee('0.0000')->assertDontSee('Running net')
            ->assertDontSee($opening->number)->assertDontSee($payment->number)->assertDontSee('Test equity');

        $pdf = $this->get(route('finance.report', $filters + ['format' => 'pdf']))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="general-ledger-'.$this->date.'-to-'.$this->date.'.pdf"');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_supplier_statement_labels_the_payable_without_offsetting_customer_receivables(): void
    {
        $this->billItem();
        $this->finance->confirm($this->admin->id, $this->paymentData('400'));
        $reversed = $this->finance->confirm($this->admin->id, $this->paymentData('50'));
        $this->finance->confirm($this->admin->id, $this->financeData('reversal', ['source_document_id' => $reversed->id]));
        $customer = PartyRole::create([
            'party_id' => $this->supplier->party_id,
            'party_role_type_id' => PartyRoleType::where('code', 'customer')->value('id'),
            'is_active' => true,
        ]);
        CustomerProfile::create(['party_role_id' => $customer->id, 'payment_term_id' => PaymentTerm::firstOrFail()->id]);
        $receivable = PostingAccount::where('purpose_code', 'customer_receivable')->value('ledger_account_id');
        $this->finance->confirm($this->admin->id, $this->financeData('opening', ['lines' => [
            ['ledger_account_id' => $receivable, 'party_role_id' => $customer->id, 'due_on' => $this->date, 'debit' => '200', 'credit' => '0'],
            ['ledger_account_id' => $this->equity->id, 'debit' => '0', 'credit' => '200'],
        ]]));

        $filters = ['report' => 'party', 'party' => $customer->party_id, 'from' => $this->date, 'to' => $this->date];
        $this->get(route('finance.report', $filters))->assertOk()
            ->assertSee('-400.0000')->assertDontSee('Payable to Textile supplier');
        $this->get(route('finance.report', $filters + ['format' => 'print']))->assertOk()
            ->assertSeeInOrder(['Closing ledger balance', '<td class="amount">400.00</td>', 'Total purchases and bills', '1,000.00',
                'Total payments', '400.00', 'Payable to Textile supplier', 'PKR 600.00'], false);
        $this->get(route('finance.report', $filters + ['format' => 'print', 'account' => $receivable]))->assertOk()
            ->assertDontSee('Payable to Textile supplier');

        $supplierPrint = $filters + ['format' => 'print', 'account' => $this->payable];
        $this->get(route('finance.report', $supplierPrint))->assertOk()
            ->assertSeeInOrder([
                'Opening balance',
                '<td class="amount">1,000.00</td>',
                '<td class="amount">1,000.00</td>',
                '<td class="amount">400.00</td>',
                '<td class="amount">600.00</td>',
                'Payable to Textile supplier',
            ], false);

        $this->finance->confirm($this->admin->id, $this->paymentData('700'));
        $this->get(route('finance.report', $supplierPrint))->assertOk()
            ->assertSeeInOrder(['<td class="amount">700.00</td>', '<td class="amount">100.00</td>', 'Advance / debit balance with Textile supplier', 'PKR 100.00'], false)
            ->assertDontSee('Closing ledger balance');
    }

    public function test_voucher_lists_return_after_confirm_and_support_audited_corrections(): void
    {
        $paymentList = route('finance.vouchers.index', 'payment');
        $receiptList = route('finance.vouchers.index', 'receipt');
        $expenseList = route('finance.vouchers.index', 'expense');
        $bill = $this->billItem();
        $input = $this->paymentData('1000', $bill->id);
        $this->get($paymentList)->assertOk()->assertSee('New cash payable voucher')->assertDontSee('Who is this for?');
        $this->get(route('finance.create', ['kind' => 'payment']))->assertOk()->assertSee('Who is this for?');
        $this->post(route('finance.store'), $input + ['voucher_list' => 'payment'])->assertRedirect($paymentList);
        $payment = Document::where('idempotency_key', $input['idempotency_key'])->firstOrFail();
        $this->get($paymentList)->assertOk()->assertSee($payment->number)->assertSee('1000.0000');
        $edit = route('finance.vouchers.edit', ['payment', $payment]);
        $this->get($edit)->assertOk()->assertSee('The existing allocation is preselected');
        $correction = array_replace($this->paymentData('700', $bill->id), ['correction_reason' => 'Correct the cash amount']);
        $update = route('finance.vouchers.update', ['payment', $payment]);
        $this->from($edit)->patch($update, array_replace($correction, ['apply_amount' => '1001']))->assertSessionHasErrors();
        $this->assertSame('posted', $payment->fresh()->status);
        $this->assertFalse(Document::where('reversal_of_document_id', $payment->id)->exists());
        $this->patch($update, $correction)->assertRedirect($paymentList);
        $this->patch($update, $correction)->assertRedirect($paymentList);
        $this->assertSame('reversed', $payment->fresh()->status);
        $this->assertSame('300.0000', $this->finance->outstanding($bill->id));
        $replacement = Payment::where('gross_amount', '700')->firstOrFail()->document_id;
        $this->get(route('finance.vouchers.delete', ['payment', $replacement]))->assertOk()->assertSee('Confirm reversal');
        $this->delete(route('finance.vouchers.destroy', ['payment', $replacement]), [
            'document_date' => $this->date, 'idempotency_key' => (string) Str::uuid(), 'correction_reason' => 'Duplicate voucher entry',
        ])->assertRedirect($paymentList);
        $this->assertSame('1000.0000', $this->finance->outstanding($bill->id));

        $receiptInput = array_replace($this->paymentData('25'), ['kind' => 'receipt', 'voucher_list' => 'receipt']);
        $this->post(route('finance.store'), $receiptInput)->assertRedirect($receiptList);
        $receipt = Document::findOrFail(Receipt::firstOrFail()->document_id);
        $this->get($receiptList)->assertOk()->assertSee($receipt->number)->assertDontSee($payment->number);
        $this->get(route('finance.vouchers.edit', ['payment', $receipt]))->assertNotFound();

        $expenseInput = [
            'idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date, 'bank_account_id' => $this->bank->id,
            'new_expense_code' => '5391', 'new_expense_name' => 'Office snacks', 'amount' => '49', 'description' => 'Snacks for the office',
        ];
        $this->post(route('finance.expenses.store'), $expenseInput)->assertRedirect($expenseList);
        $expense = Document::where('idempotency_key', $expenseInput['idempotency_key'])->firstOrFail();
        $this->get($expenseList)->assertOk()->assertSee($expense->number)->assertSee('Office snacks')->assertDontSee($receipt->number);
        $this->get(route('finance.vouchers.edit', ['expense', $expense]))->assertOk()->assertSee('Snacks for the office');
        $this->patch(route('finance.vouchers.update', ['expense', $expense]), [
            'idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date, 'bank_account_id' => $this->bank->id,
            'expense_account_id' => LedgerAccount::where('code', '5391')->value('id'), 'amount' => '59',
            'description' => 'Corrected snacks expense', 'correction_reason' => 'Correct the expense amount',
        ])->assertRedirect($expenseList);
        $this->assertSame('reversed', $expense->fresh()->status);
        $this->get($expenseList)->assertOk()->assertSee('59.0000')->assertSee('Reversed');
    }

    public function test_editing_a_voucher_carries_over_multiple_allocations_once(): void
    {
        $first = $this->billItem();
        $second = $this->billItem();
        $input = $this->paymentData('1200') + ['voucher_list' => 'payment', 'bill_payments' => [
            ['open_item_id' => $first->id, 'amount' => '1000'],
            ['open_item_id' => $second->id, 'amount' => '200'],
        ]];
        $list = route('finance.vouchers.index', 'payment');
        $invalid = $input;
        $invalid['bill_payments'][1]['amount'] = '1000.0001';
        $invalid['amount'] = '2000.0001';
        $this->from(route('finance.create', ['kind' => 'payment']))->post(route('finance.store'), $invalid)->assertSessionHasErrors();
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('settlement_allocations', 0);
        $this->assertSame('1000.0000', $this->finance->outstanding($first->id));

        $this->post(route('finance.store'), $input)->assertRedirect($list)->assertSessionHasNoErrors();
        $this->post(route('finance.store'), $input)->assertRedirect($list)->assertSessionHasNoErrors();
        $payment = Document::where('idempotency_key', $input['idempotency_key'])->firstOrFail();
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $payment->id, 'ledger_account_id' => $this->bank->ledger_account_id, 'credit' => '1200.0000']);
        $this->assertSame(1, $this->finance->activeAllocations($payment)->pluck('document_id')->unique()->count());
        $this->assertSame('0.0000', $this->finance->outstanding($first->id));
        $this->assertSame('800.0000', $this->finance->outstanding($second->id));
        $this->get(route('finance.show', $payment))->assertOk()->assertSee('Payment allocations')
            ->assertSee($first->journalLine->document->number)->assertSee($second->journalLine->document->number);

        $edit = route('finance.vouchers.edit', ['payment', $payment]);
        $update = route('finance.vouchers.update', ['payment', $payment]);
        $this->get($edit)->assertOk()->assertSee('Existing allocations will carry over');
        $correction = $this->paymentData('1250') + ['correction_reason' => 'Correct the payment amount', 'preserve_allocations' => '1'];
        $this->patch($update, $correction)->assertRedirect($list)->assertSessionHasNoErrors();
        $this->patch($update, $correction)->assertRedirect($list)->assertSessionHasNoErrors();
        $this->assertSame('0.0000', $this->finance->outstanding($first->id));
        $this->assertSame('800.0000', $this->finance->outstanding($second->id));
        $this->assertSame(2, Payment::count());
    }

    public function test_guided_party_forms_show_existing_advance_and_keep_advanced_form_available(): void
    {
        $bill = $this->billItem();
        $this->billItem();
        $this->finance->confirm($this->admin->id, $this->paymentData('300'));
        foreach (['payment', 'receipt', 'settlement'] as $kind) {
            $response = $this->get('/accounting/finance/create?kind='.$kind)
                ->assertOk()->assertSee('Who is this for?')->assertSee('Available advance / existing credit');
            $items = $response->viewData('guide')['items'];
            if ($kind === 'payment') {
                $this->fixture('guided-payment', $response);
            }
            $this->assertTrue($items->contains(fn ($i) => $i['id'] === (string) $bill->id && $i['amount'] === '1000.0000'));
            $this->assertTrue($items->contains(fn ($i) => $i['role'] === (string) $this->supplier->id && $i['debit'] && $i['amount'] === '300.0000'));
        }
        $this->get('/accounting/finance/create?kind=settlement&advanced=1')->assertOk()->assertSee('Debit open item');
    }

    public function test_finance_textile_bill_menu_links_to_existing_bill_screens(): void
    {
        $response = $this->get(route('finance.index'))->assertOk();
        $this->assertSame(1, preg_match('/id="finance-textile-bill-menu"[^>]*>(.*?)<\/div>/s', $response->getContent(), $menu));
        $this->assertStringContainsString('href="'.route('purchasing.bills.index').'"', $menu[1]);
        $this->assertStringContainsString('href="'.route('processing.bills.index').'"', $menu[1]);
        $this->get(route('purchasing.bills.index'))->assertOk()->assertSee('Supplier bills');
        $this->get(route('processing.bills.index'))->assertOk()->assertSee('Contractor bills');
        foreach ([
            ['purchasing.orders.index', 'purchasing', 'Purchasing', 'purchasing.bills.index'],
            ['processing.custody', 'processing', 'Processing', 'processing.bills.index'],
        ] as [$page, $sidebar, $module, $bills]) {
            $html = $this->get(route($page))->assertOk()->getContent();
            $this->assertSame(1, preg_match('~<nav aria-label="'.$module.' sections"[^>]*>(.*?)</nav>~s', $html, $tabs));
            $this->assertSame(1, preg_match('~id="'.$sidebar.'-sidebar-links"[^>]*>(.*?)</div>~s', $html, $side));
            $this->assertStringNotContainsString(route($bills), $tabs[1]);
            $this->assertStringNotContainsString(route($bills), $side[1]);
        }

        $role = AccessRole::create(['code' => 'finance-textile-supplier-viewer', 'name' => 'Finance supplier bill viewer']);
        $role->permissions()->attach(Permission::whereIn('code', ['accounting.finance.view', 'purchasing.documents.view'])->pluck('id'));
        $viewer = User::factory()->create();
        $viewer->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);
        $response = $this->actingAs($viewer)->get(route('finance.index'))->assertOk();
        $this->assertSame(1, preg_match('/id="finance-textile-bill-menu"[^>]*>(.*?)<\/div>/s', $response->getContent(), $menu));
        $this->assertStringContainsString('Supplier bill', $menu[1]);
        $this->assertStringNotContainsString('Vendor bill', $menu[1]);
        $this->get(route('processing.bills.index'))->assertForbidden();
    }

    public function test_zero_activity_statement_reconciles_without_invented_transactions(): void
    {
        $bank = app(BankReconciliationService::class);
        $statement = $bank->statement($this->admin->id, ['bank_account_id' => $this->bank->id, 'statement_reference' => 'NO-ACTIVITY', 'starts_on' => $this->date, 'ends_on' => $this->date, 'opening_balance' => '0', 'closing_balance' => '0', 'lines' => []]);
        $r = $bank->confirm($this->admin->id, ['idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date, 'description' => 'Statement confirms zero activity', 'bank_statement_id' => $statement->id, 'unpresented_outflow' => '0', 'uncredited_inflow' => '0', 'matches' => []]);
        $this->assertSame('posted', $r->status);
        $this->assertSame(0, JournalLine::count());
    }

    public function test_existing_payment_can_be_split_applied_then_unapplied_without_a_second_cash_posting(): void
    {
        $bill = $this->billItem();
        $payment = $this->finance->confirm($this->admin->id, $this->paymentData('1000'));
        $debit = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $payment->id))->firstOrFail();
        $count = JournalLine::count();
        $data = $this->financeData('settlement', ['allocations' => [['debit_open_item_id' => $debit->id, 'credit_open_item_id' => $bill->id, 'amount' => '300'], ['debit_open_item_id' => $debit->id, 'credit_open_item_id' => $bill->id, 'amount' => '200']]]);
        $allocation = $this->finance->confirm($this->admin->id, $data);
        $this->assertSame('500.0000', $this->finance->outstanding($bill->id));
        $this->assertSame($count, JournalLine::count());
        $this->finance->confirm($this->admin->id, $this->financeData('reversal', ['source_document_id' => $allocation->id]));
        $this->assertSame('1000.0000', $this->finance->outstanding($bill->id));
        $this->assertSame($count, JournalLine::count());
        $data['idempotency_key'] = (string) Str::uuid();
        $data['allocations'][1]['amount'] = '800';
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $data));
    }

    public function test_unvalidated_line_parent_and_reversal_fields_cannot_be_injected(): void
    {
        $bill = $this->billItem();
        $payment = $this->finance->confirm($this->admin->id, $this->paymentData());
        $debit = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $payment->id))->firstOrFail();
        $data = $this->financeData('settlement', ['allocations' => [['debit_open_item_id' => $debit->id, 'credit_open_item_id' => $bill->id, 'amount' => '400', 'document_id' => $bill->journalLine->journal_entry_id, 'reverses_allocation_id' => 1]]]);
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $data));
        $this->assertSame(0, SettlementAllocation::count());
    }

    public function test_source_reconciliation_matches_inventory_and_party_ledgers_after_payment(): void
    {
        $bill = $this->billItem();
        $this->finance->confirm($this->admin->id, $this->paymentData('100', $bill->id));
        $report = app(FinanceReports::class)->integrity($this->date);
        $this->assertSame('0.0000', $report['inventory_difference']);
        $this->assertSame([], $report['party_differences']);
        $trial = app(FinanceReports::class)->trial($this->date);
        $this->assertSame($trial['assets'], bcadd(bcadd($trial['liabilities'], $trial['equity'], 4), $trial['profit'], 4));
    }

    public function test_billed_purchase_return_credit_clears_payable_without_stock_duplicate(): void
    {
        $receipt = $this->goods($this->order());
        $bill = $this->supplierBill($receipt);
        $return = $this->supplierReturn($receipt, '20');
        $r = PurchaseReturnLine::where('document_id', $return->id)->firstOrFail();
        $match = PurchaseInvoiceReceiptMatch::whereIn('purchase_invoice_line_id', $bill->type->module_code === 'purchasing' ? PurchaseInvoiceLine::where('document_id', $bill->id)->pluck('id') : [])->firstOrFail();
        $data = ['idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date, 'description' => 'Supplier accepts actual fabric return', 'purchase_invoice_id' => $bill->id, 'supplier_credit_number' => 'CR-001', 'lines' => [['purchase_return_line_id' => $r->id, 'purchase_invoice_receipt_match_id' => $match->id, 'credited_quantity' => '20']]];
        $count = StockMovement::count();
        $s = app(SupplierCreditService::class);
        $doc = $s->confirm($this->admin->id, $data);
        $this->assertSame('200.0000', $doc->journal->total_debit);
        $this->assertSame($count, StockMovement::count());
        $this->assertSame($doc->id, $s->confirm($this->admin->id, $data)->id);
        $data['idempotency_key'] = (string) Str::uuid();
        $data['supplier_credit_number'] = 'CR-002';
        $this->invalid(fn () => $s->confirm($this->admin->id, $data));
        $this->get('/accounting/finance/supplier-credits?invoice='.$bill->id)->assertOk();
        $this->finance->confirm($this->admin->id, $this->financeData('reversal', ['source_document_id' => $doc->id]));
        $this->assertSame('200.0000', $s->confirm($this->admin->id, $data)->journal->total_debit);
    }

    public function test_bank_fee_journal_is_evidenced_and_balanced(): void
    {
        $expense = LedgerAccount::create(['code' => '5900', 'name' => 'Bank charges', 'account_type' => 'expense', 'normal_balance' => 'debit', 'control_type' => 'none']);
        $d = $this->financeData('cash_journal', ['lines' => [['ledger_account_id' => $expense->id, 'debit' => '12.5000', 'credit' => '0'], ['ledger_account_id' => $this->bank->ledger_account_id, 'debit' => '0', 'credit' => '12.5000']]]);
        $doc = $this->finance->confirm($this->admin->id, $d);
        $this->assertSame('12.5000', $doc->journal->total_credit);
        $this->get('/accounting/finance/create?kind=cash_journal')->assertOk();
    }

    use FinanceFixtures,RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->financeFixtures();
    }

    private function invalid(callable $action): void
    {
        try {
            $action();
            $this->fail('Expected validation rejection.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }

    public function test_partial_supplier_payment_settles_without_reposting_the_bill_and_retries_once(): void
    {
        $this->cashOpening();
        $item = $this->billItem();
        $data = $this->paymentData('400', $item->id);
        $doc = $this->finance->confirm($this->admin->id, $data);
        $this->assertSame($doc->id, $this->finance->confirm($this->admin->id, $data)->id);
        $this->assertSame('600.0000', $this->finance->outstanding($item->id));
        $this->assertSame(1, Payment::count());
        $this->assertSame('0.0000', app(FinanceReports::class)->integrity($this->date)['trial_difference']);
        $data['amount'] = '401';
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $data));
        $this->assertSame('1000.0000', $item->fresh()->original_amount);
    }

    public function test_overallocation_rolls_back_cash_journal_and_document_atomically(): void
    {
        $item = $this->billItem();
        $before = Document::count();
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $this->paymentData('1001', $item->id)));
        $this->assertSame($before, Document::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame('1000.0000', $this->finance->outstanding($item->id));
    }

    public function test_payment_reversal_unwinds_settlement_reopens_bill_and_preserves_history(): void
    {
        $item = $this->billItem();
        $payment = $this->finance->confirm($this->admin->id, $this->paymentData('400', $item->id));
        $oldLines = JournalLine::where('journal_entry_id', $payment->id)->get()->toArray();
        $data = $this->financeData('reversal', ['source_document_id' => $payment->id]);
        $reverse = $this->finance->confirm($this->admin->id, $data);
        $this->assertSame($reverse->id, $this->finance->confirm($this->admin->id, $data)->id);
        $this->assertSame('reversed', $payment->fresh()->status);
        $this->assertSame('1000.0000', $this->finance->outstanding($item->id));
        $this->assertSame($oldLines, JournalLine::where('journal_entry_id', $payment->id)->get()->toArray());
        $this->assertSame(3, SettlementAllocation::count());
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $this->financeData('reversal', ['source_document_id' => $payment->id])));
    }

    public function test_manual_journals_balance_and_cannot_bypass_control_accounts(): void
    {
        $expense = LedgerAccount::create(['code' => '5999', 'name' => 'Office costs', 'account_type' => 'expense', 'normal_balance' => 'debit', 'control_type' => 'none']);
        $d = $this->financeData('journal', ['lines' => [['ledger_account_id' => $expense->id, 'debit' => '123.4567', 'credit' => '0'], ['ledger_account_id' => $this->equity->id, 'debit' => '0', 'credit' => '123.4567']]]);
        $doc = $this->finance->confirm($this->admin->id, $d);
        $this->assertSame('123.4567', $doc->journal->total_debit);
        $d['idempotency_key'] = (string) Str::uuid();
        $d['lines'][1]['credit'] = '123.4566';
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $d));
        $d['lines'][1]['credit'] = '123.4567';
        $d['lines'][0]['ledger_account_id'] = $this->bank->ledger_account_id;
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $d));
        $this->assertSame('-123.4567', app(FinanceReports::class)->profit($this->date, $this->date)['profit']);
    }

    public function test_closed_period_rejects_posting_and_reversal(): void
    {
        $doc = $this->cashOpening();
        $period = AccountingPeriod::first();
        $period->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $this->admin->id]);
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $this->paymentData()));
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $this->financeData('reversal', ['source_document_id' => $doc->id])));
    }

    public function test_bank_statement_matching_and_reversal_leave_the_gl_unchanged(): void
    {
        $opening = $this->cashOpening('1000');
        $line = JournalLine::where('journal_entry_id', $opening->id)->where('ledger_account_id', $this->bank->ledger_account_id)->firstOrFail();
        $bank = app(BankReconciliationService::class);
        $input = ['bank_account_id' => $this->bank->id, 'statement_reference' => 'ST-001', 'starts_on' => $this->date, 'ends_on' => $this->date, 'opening_balance' => '0', 'closing_balance' => '1000', 'lines' => [['transaction_on' => $this->date, 'description' => 'Opening transfer evidenced', 'amount' => '1000']]];
        $statement = $bank->statement($this->admin->id, $input);
        $this->assertSame($statement->id, $bank->statement($this->admin->id, $input)->id);
        $s = BankStatementLine::where('bank_statement_id', $statement->id)->firstOrFail();
        $d = ['idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date, 'description' => 'Matched signed bank evidence', 'bank_statement_id' => $statement->id, 'unpresented_outflow' => '0', 'uncredited_inflow' => '0', 'matches' => [['bank_statement_line_id' => $s->id, 'journal_line_id' => $line->id, 'matched_amount' => '1000']]];
        $r = $bank->confirm($this->admin->id, $d);
        $this->assertSame($r->id, $bank->confirm($this->admin->id, $d)->id);
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $this->financeData('reversal', ['source_document_id' => $opening->id])));
        $d['idempotency_key'] = (string) Str::uuid();
        $this->invalid(fn () => $bank->confirm($this->admin->id, $d));
        $count = JournalLine::count();
        $bank->reverse($this->admin->id, ['idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date, 'description' => 'Correct statement reconciliation', 'source_document_id' => $r->id]);
        $this->assertSame($count, JournalLine::count());
        $this->assertSame('reversed', $r->fresh()->status);
    }

    public function test_account_groups_and_referenced_classifications_are_protected(): void
    {
        $accounts = app(FinanceAccounts::class);
        $this->cashOpening();
        $d = ['code' => $this->equity->code, 'name' => 'Renamed equity', 'account_type' => 'expense', 'normal_balance' => 'credit', 'control_type' => 'none', 'is_postable' => 1, 'is_active' => 1];
        $this->invalid(fn () => $accounts->save($this->admin->id, $d, $this->equity->id));
        $group = $accounts->save($this->admin->id, ['code' => 'A-GROUP', 'name' => 'Assets group', 'account_type' => 'asset', 'normal_balance' => 'debit', 'control_type' => 'none', 'is_postable' => 0, 'is_active' => 1]);
        $this->invalid(fn () => $accounts->save($this->admin->id, ['code' => $group->code, 'name' => $group->name, 'parent_id' => $group->id, 'account_type' => 'asset', 'normal_balance' => 'debit', 'control_type' => 'none', 'is_postable' => 0, 'is_active' => 1], $group->id));
    }

    public function test_finance_screens_render_and_wholesale_and_calendar_roles_cannot_post(): void
    {
        $doc = $this->cashOpening();
        foreach (['overview' => '/accounting/finance', 'accounts' => '/accounting/finance/accounts', 'bank' => '/accounting/finance/bank-reconciliation', 'show' => '/accounting/finance/documents/'.$doc->id, 'supplier-credit' => '/accounting/finance/supplier-credits'] as $name => $url) {
            $this->fixture($name, $this->get($url)->assertOk());
        }
        foreach (['journal', 'cash_journal', 'opening', 'payment', 'receipt', 'settlement', 'reversal'] as $kind) {
            $this->fixture($kind, $this->get('/accounting/finance/create?kind='.$kind)->assertOk());
        }
        foreach (['trial', 'profit', 'balance', 'ledger', 'party', 'open', 'reconciliation'] as $report) {
            $this->fixture($report, $this->get('/accounting/finance/reports?report='.$report)->assertOk());
        }
        $pdf = $this->get('/accounting/finance/documents/'.$doc->id.'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        if (getenv('FINANCE_BROWSER_FIXTURES')) {
            file_put_contents(storage_path('framework/testing/finance-browser/opening.pdf'), $pdf->getContent());
        }
        $u = User::factory()->create();
        $u->accessRoles()->attach(AccessRole::where('code', 'calendar-admin')->value('id'), ['assigned_by' => $this->admin->id]);
        $this->actingAs($u)->get('/accounting/finance')->assertForbidden();
        $this->post('/accounting/finance/documents', $this->paymentData())->assertForbidden();
        $this->seed(SalesSetupSeeder::class);
        $wholesale = User::factory()->create();
        $wholesale->accessRoles()->attach(AccessRole::where('code', 'wholesale')->value('id'), ['assigned_by' => $this->admin->id]);
        $this->actingAs($wholesale)->get('/accounting/finance')->assertForbidden();
        $this->get('/accounting/finance/documents/'.$doc->id.'/pdf')->assertForbidden();
    }

    private function fixture(string $name, $response): void
    {
        if (getenv('FINANCE_BROWSER_FIXTURES')) {
            $dir = storage_path('framework/testing/finance-browser');
            if (! is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            file_put_contents($dir.'/'.$name.'.html', $response->getContent());
        }
    }

    public function test_operational_sources_cannot_be_reversed_as_finance_only(): void
    {
        $item = $this->billItem();
        $this->invalid(fn () => $this->finance->confirm($this->admin->id, $this->financeData('reversal', ['source_document_id' => $item->journalLine->journal_entry_id])));
        $integrity = app(FinanceReports::class)->integrity($this->date);
        $this->assertCount(0, $integrity['unbalanced']);
        $this->assertSame(0, $integrity['invalid_open_items']);
    }
}
