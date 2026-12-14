<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Document;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\PartyOpenItem;
use App\Models\PostingAccount;
use App\Modules\Accounting\Services\FinanceService;
use App\Modules\Sales\Services\SalesWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\SalesFixtures;
use Tests\TestCase;

class FinanceSalesIntegrationTest extends TestCase
{
    use RefreshDatabase,SalesFixtures;

    public function test_one_customer_receipt_can_apply_to_multiple_invoices_and_keep_an_advance(): void
    {
        $this->salesFixtures();
        $order = $this->salesOrder('80');
        $first = $this->sales->confirm($this->admin->id, $this->invoiceData($this->salesDispatch($order)));
        $second = $this->sales->confirm($this->admin->id, $this->invoiceData($this->salesDispatch($order)));
        $items = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->whereIn('journal_entry_id', [$first->id, $second->id]))
            ->with('journalLine')->get()->keyBy('journalLine.journal_entry_id');

        $account = LedgerAccount::create(['code' => '1002', 'name' => 'Test customer bank', 'account_type' => 'asset', 'normal_balance' => 'debit', 'control_type' => 'bank_cash']);
        $bank = BankAccount::create(['code' => 'BANK', 'name' => 'Customer deposits bank', 'account_kind' => 'bank', 'ledger_account_id' => $account->id]);
        $form = route('finance.create', ['kind' => 'receipt']);
        $list = route('finance.vouchers.index', 'receipt');
        $response = $this->get($form)->assertOk();
        if (getenv('FINANCE_BROWSER_FIXTURES')) {
            $directory = storage_path('framework/testing/finance-browser');
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($directory.'/guided-receipt.html', $response->getContent());
        }
        $input = [
            'kind' => 'receipt', 'voucher_list' => 'receipt', 'document_date' => $this->date,
            'idempotency_key' => (string) Str::uuid(), 'description' => 'Customer receipt for two invoices',
            'party_role_id' => $this->customer->id, 'bank_account_id' => $bank->id, 'method' => 'bank_transfer',
            'settlement_account_id' => PostingAccount::where('purpose_code', 'customer_receivable')->value('ledger_account_id'),
            'amount' => '6000.0001', 'bill_payments' => [
                ['open_item_id' => $items[$first->id]->id, 'amount' => '4000'],
                ['open_item_id' => $items[$second->id]->id, 'amount' => '1500.0001'],
            ],
        ];
        $this->from($form)->post(route('finance.store'), array_replace($input, ['amount' => '5500']))
            ->assertRedirect($form)->assertSessionHasErrors();
        $this->assertDatabaseCount('receipts', 0);

        $this->post(route('finance.store'), $input)->assertRedirect($list)->assertSessionHasNoErrors();
        $this->post(route('finance.store'), $input)->assertRedirect($list)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('receipts', 1);
        $receipt = Document::where('idempotency_key', $input['idempotency_key'])->firstOrFail();
        $service = app(FinanceService::class);
        $this->assertSame('500.0000', $service->outstanding($service->voucherItems($receipt)->sole()->id));
        $this->assertSame('0.0000', $service->outstanding($items[$first->id]->id));
        $this->assertSame('2499.9999', $service->outstanding($items[$second->id]->id));
        $this->get(route('sales.document', [$second, 'print']))->assertOk()
            ->assertSee('Previous outstanding</span><span class="meta-value">PKR 4000.0000</span>', false);
        $this->assertDatabaseHas('journal_lines', ['journal_entry_id' => $receipt->id, 'ledger_account_id' => $account->id, 'debit' => '6000.0001']);
        $this->get(route('finance.show', $receipt))->assertOk()->assertSee('Receipt allocations')
            ->assertSee($first->number)->assertSee($second->number);

        $this->delete(route('finance.vouchers.destroy', ['receipt', $receipt]), [
            'idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date, 'correction_reason' => 'Reverse customer receipt',
        ])->assertRedirect($list)->assertSessionHasNoErrors();
        $this->assertSame('4000.0000', $service->outstanding($items[$first->id]->id));
        $this->assertSame('4000.0000', $service->outstanding($items[$second->id]->id));
    }

    public function test_customer_partial_receipt_reduces_credit_exposure_without_reposting_revenue(): void
    {
        $this->salesFixtures();
        $dispatch = $this->salesDispatch($this->salesOrder('40'));
        $invoice = $this->sales->confirm($this->admin->id, $this->invoiceData($dispatch));
        $this->get(route('sales.show', $invoice))->assertOk()->assertSee('Matches confirmed dispatch')->assertDontSee('Physical stock only')->assertDontSee('@elseif');
        $item = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $invoice->id))->firstOrFail();
        $a = LedgerAccount::create(['code' => '1002', 'name' => 'Test customer bank', 'account_type' => 'asset', 'normal_balance' => 'debit', 'control_type' => 'bank_cash']);
        $b = BankAccount::create(['code' => 'BANK', 'name' => 'Customer deposits bank', 'account_kind' => 'bank', 'ledger_account_id' => $a->id]);
        $before = JournalLine::where('ledger_account_id', PostingAccount::where('purpose_code', 'sales_revenue')->value('ledger_account_id'))->sum('credit');
        $data = ['kind' => 'receipt', 'document_date' => $this->date, 'idempotency_key' => (string) Str::uuid(), 'description' => 'Customer bank receipt against invoice', 'party_role_id' => $this->customer->id, 'bank_account_id' => $b->id, 'settlement_account_id' => PostingAccount::where('purpose_code', 'customer_receivable')->value('ledger_account_id'), 'amount' => '1500', 'method' => 'bank_transfer', 'apply_to_open_item_id' => $item->id, 'apply_amount' => '1500'];
        $service = app(FinanceService::class);
        $receipt = $service->confirm($this->admin->id, $data);
        $this->assertSame('2500.0000', $service->outstanding($item->id));
        $this->assertSame('2500.0000', $this->sales->exposure($this->customer->id));
        $history = app(SalesWorkspace::class)->history($this->customer);
        $this->assertSame('2500.0000', $history['customerBalance']);
        $this->assertCount(2, $history['customerLedger']);
        $this->assertCount(1, $history['deliveries']);
        $this->get(route('sales.history', $this->customer))->assertOk()->assertSee('2500.0000')->assertSee('Actual suits / packs delivered');
        $this->assertEquals($before, JournalLine::where('ledger_account_id', PostingAccount::where('purpose_code', 'sales_revenue')->value('ledger_account_id'))->sum('credit'));
        $this->get('/accounting/finance/documents/'.$receipt->id.'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
