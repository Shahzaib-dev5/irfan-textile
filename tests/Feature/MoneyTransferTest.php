<?php

namespace Tests\Feature;

use App\Models\AccessRole;
use App\Models\BankAccount;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\LedgerAccount;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Receipt;
use App\Models\User;
use App\Modules\Accounting\Services\FinanceAccounts;
use App\Modules\Accounting\Services\MoneyTransfer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Support\FinanceFixtures;
use Tests\TestCase;

class MoneyTransferTest extends TestCase
{
    use FinanceFixtures, RefreshDatabase;

    private BankAccount $secondCashbox;

    private BankAccount $companyBank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-06-15 12:00:00', 'Asia/Karachi'));
        $this->financeFixtures();
        $this->secondCashbox = $this->makeAccount('1002', 'SHOP-CASH', 'Shop cashbox', 'cash');
        $this->companyBank = $this->makeAccount('1003', 'BANK-OPS', 'Operations bank', 'bank');
    }

    public function test_cashbox_and_bank_transfers_post_once_and_update_balances_and_history(): void
    {
        $this->cashOpening('1000');
        $screen = route('finance.money-transfers.index');
        $this->get(route('finance.index'))->assertOk()->assertSee($screen);
        $this->get($screen)->assertOk()->assertSee('Cashbox and bank balances')
            ->assertSee('Actual cash box (CASH) / PKR 1000.0000')
            ->assertSee('Shop cashbox (SHOP-CASH) / PKR 0.0000');

        $transfer = $this->data($this->bank, $this->secondCashbox, '400.1250');
        $this->post($screen, $transfer)->assertRedirect($screen)->assertSessionHasNoErrors();
        $this->post($screen, array_replace($transfer, ['amount' => '400.125']))->assertRedirect($screen)->assertSessionHasNoErrors();
        $this->post($screen, array_replace($transfer, ['amount' => '400']))->assertSessionHasErrors('inventory');
        $document = Document::where('idempotency_key', $transfer['idempotency_key'])->sole();
        $this->assertSame(MoneyTransfer::DOCUMENT_CODE, $document->type->code);
        $this->assertStringStartsWith('MT-', $document->number);
        $this->assertCount(2, $document->journal->lines);
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $document->id, 'ledger_account_id' => $this->bank->ledger_account_id, 'credit' => '400.1250', 'debit' => '0']);
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $document->id, 'ledger_account_id' => $this->secondCashbox->ledger_account_id, 'debit' => '400.1250', 'credit' => '0']);
        $this->get(route('finance.show', $document))->assertOk()->assertSee('Reverse voucher');
        $this->get(route('finance.document', [$document, 'print']))->assertOk()->assertSee('Money Transfer')->assertSee('DEPOSIT-01');

        $deposit = $this->data($this->secondCashbox, $this->companyBank, '200');
        $this->post($screen, $deposit)->assertRedirect($screen)->assertSessionHasNoErrors();
        $depositVoucher = Document::where('idempotency_key', $deposit['idempotency_key'])->sole();
        $this->get($screen)->assertOk()->assertSee($document->number)->assertSee($depositVoucher->number)
            ->assertSee('Actual cash box (CASH) / PKR 599.8750')
            ->assertSee('Shop cashbox (SHOP-CASH) / PKR 200.1250')
            ->assertSee('Operations bank (BANK-OPS) / PKR 200.0000');
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, Receipt::count());

        $this->post(route('finance.store'), $this->financeData('reversal', ['source_document_id' => $depositVoucher->id]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('reversed', $depositVoucher->fresh()->status);
        $this->get($screen)->assertOk()
            ->assertSee('Reversed')->assertSee('Shop cashbox (SHOP-CASH) / PKR 400.1250')
            ->assertSee('Operations bank (BANK-OPS) / PKR 0.0000');
    }

    public function test_invalid_accounts_and_insufficient_funds_are_rejected(): void
    {
        $this->cashOpening('300');
        $screen = route('finance.money-transfers.index');
        $same = $this->data($this->bank, $this->bank, '40');
        $this->post($screen, $same)->assertSessionHasErrors('to_bank_account_id');
        $tooMuch = $this->data($this->bank, $this->companyBank, '300.0001');
        $this->post($screen, $tooMuch)->assertSessionHasErrors('amount');
        $this->secondCashbox->update(['is_active' => false]);
        $inactive = $this->data($this->bank, $this->secondCashbox, '50');
        $this->post($screen, $inactive)->assertSessionHasErrors('to_bank_account_id');
        $unfunded = $this->data($this->companyBank, $this->bank, '50');
        $this->post($screen, $unfunded)->assertSessionHasErrors('amount');

        foreach ([$same, $tooMuch, $inactive, $unfunded] as $invalid) {
            $this->assertDatabaseMissing('documents', ['idempotency_key' => $invalid['idempotency_key']]);
        }
    }

    public function test_backdated_transfer_checks_the_lowest_intervening_daily_balance(): void
    {
        $screen = route('finance.money-transfers.index');
        $this->finance->confirm($this->admin->id, $this->financeData('opening', [
            'document_date' => '2026-06-12',
            'lines' => [
                ['ledger_account_id' => $this->bank->ledger_account_id, 'debit' => '300', 'credit' => '0'],
                ['ledger_account_id' => $this->equity->id, 'debit' => '0', 'credit' => '300'],
            ],
        ]));
        $spend = array_replace($this->data($this->bank, $this->companyBank, '250'), ['document_date' => '2026-06-13']);
        $this->post($screen, $spend)->assertSessionHasNoErrors();
        $this->cashOpening('300');

        $backdate = array_replace($this->data($this->bank, $this->secondCashbox, '60'), ['document_date' => '2026-06-12']);
        $this->post($screen, $backdate)->assertSessionHasErrors('amount');
        $this->assertDatabaseMissing('documents', ['idempotency_key' => $backdate['idempotency_key']]);
        $this->post($screen, array_replace($backdate, ['amount' => '50']))->assertSessionHasNoErrors();
    }

    public function test_finance_viewer_can_see_balances_but_cannot_confirm(): void
    {
        $role = AccessRole::create(['code' => 'transfer-viewer', 'name' => 'Transfer viewer']);
        $role->permissions()->attach(Permission::where('code', 'accounting.finance.view')->value('id'));
        $viewer = User::factory()->create();
        $viewer->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);
        $screen = route('finance.money-transfers.index');
        $this->actingAs($viewer)->get($screen)->assertOk()->assertSee('Cashbox and bank balances')->assertDontSee('Confirm transfer');
        $this->post($screen, $this->data($this->bank, $this->companyBank, '50'))->assertForbidden();
        $this->actingAs(User::factory()->create())->get($screen)->assertForbidden();
    }

    public function test_missing_voucher_type_returns_a_setup_message_without_posting(): void
    {
        $this->cashOpening('300');
        DocumentType::where('code', MoneyTransfer::DOCUMENT_CODE)->delete();
        $screen = route('finance.money-transfers.index');
        $input = $this->data($this->bank, $this->companyBank, '50');

        $this->get($screen)->assertOk()->assertSee(MoneyTransfer::SETUP_MESSAGE)->assertDontSee('Confirm transfer');
        $this->from($screen)->post($screen, $input)->assertRedirect($screen)->assertSessionHasErrors('money_transfer');
        $this->assertDatabaseMissing('documents', ['idempotency_key' => $input['idempotency_key']]);
    }

    private function makeAccount(string $ledgerCode, string $code, string $name, string $kind): BankAccount
    {
        $ledger = LedgerAccount::create(['code' => $ledgerCode, 'name' => $name, 'account_type' => 'asset', 'normal_balance' => 'debit', 'control_type' => 'bank_cash']);

        return app(FinanceAccounts::class)->bank($this->admin->id, ['code' => $code, 'name' => $name, 'account_kind' => $kind, 'ledger_account_id' => $ledger->id]);
    }

    private function data(BankAccount $from, BankAccount $to, string $amount): array
    {
        return [
            'document_date' => $this->date, 'idempotency_key' => (string) Str::uuid(),
            'from_bank_account_id' => $from->id, 'to_bank_account_id' => $to->id,
            'amount' => $amount, 'reference' => 'DEPOSIT-01',
        ];
    }
}
