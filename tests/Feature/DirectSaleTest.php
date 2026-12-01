<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Document;
use App\Models\LedgerAccount;
use App\Models\PartyOpenItem;
use App\Models\Receipt;
use App\Models\SalesInvoice;
use App\Models\SettlementAllocation;
use App\Models\StockMovement;
use App\Modules\Accounting\Services\FinanceAccounts;
use App\Modules\Accounting\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\SalesFixtures;
use Tests\TestCase;

class DirectSaleTest extends TestCase
{
    use RefreshDatabase, SalesFixtures;

    private BankAccount $cash;

    protected function setUp(): void
    {
        parent::setUp();
        $this->salesFixtures();
        $account = LedgerAccount::create(['code' => '1009', 'name' => 'Direct sale cash', 'account_type' => 'asset', 'normal_balance' => 'debit', 'control_type' => 'bank_cash']);
        $this->cash = app(FinanceAccounts::class)->bank($this->admin->id, ['code' => 'DIRECT-CASH', 'name' => 'Direct sale cash box', 'account_kind' => 'cash', 'ledger_account_id' => $account->id]);
    }

    private function data(string $mode): array
    {
        return [
            'document_date' => $this->date, 'idempotency_key' => (string) Str::uuid(),
            'customer_party_role_id' => $this->customer->id, 'payment_mode' => $mode,
            'bank_account_id' => $mode === 'cash' ? $this->cash->id : null,
            'customer_reference' => 'COUNTER-001', 'notes' => 'Direct counter sale',
            'overall_discount_type' => 'percent', 'overall_discount_value' => '',
            'lines' => [['item_id' => $this->variant->item_id, 'quantity' => 2, 'unit_price' => '750', 'discount_type' => 'percent', 'discount_value' => '']],
        ];
    }

    public function test_credit_direct_sale_posts_invoice_and_customer_ledger_without_stock_effect(): void
    {
        $before = StockMovement::count();
        $data = $this->data('credit');
        $this->post(route('sales.direct-sale.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $doc = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        $invoice = SalesInvoice::findOrFail($doc->id);
        $open = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $doc->id))->firstOrFail();

        $this->assertTrue($invoice->is_direct_sale);
        $this->assertSame('credit', $invoice->direct_payment_mode);
        $this->assertSame('1500.0000', app(FinanceService::class)->outstanding($open->id));
        $this->assertSame($before, StockMovement::count());
        $this->get(route('sales.document', [$doc, 'print']))->assertOk()
            ->assertSee('CREDIT / OUTSTANDING')->assertSee('Sale Invoice')
            ->assertSee('Invoice number')->assertSee('Invoice details')
            ->assertDontSee('Direct Sale Invoice')->assertDontSee('Source / description')
            ->assertDontSee('Textile manufacturing &amp; wholesale', false)
            ->assertDontSee('Document details')
            ->assertSee('direct-sale-invoice', false)
            ->assertSee('.meta .meta-value { font-weight: bold; }', false)
            ->assertSee('.lines td { border: 1pt solid #cbdad4; }', false);
    }

    public function test_paid_direct_sale_atomically_posts_cash_receipt_settlement_and_paid_invoice_once(): void
    {
        $before = StockMovement::count();
        $data = $this->data('cash');
        $this->post(route('sales.direct-sale.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $doc = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        $invoice = SalesInvoice::findOrFail($doc->id);
        $open = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $doc->id))->firstOrFail();

        $receipt = Receipt::where('party_role_id', $this->customer->id)->where('gross_amount', '1500.0000')->sole();
        $this->assertNull($invoice->direct_receipt_document_id);
        $this->assertDatabaseHas('receipts', ['document_id' => $receipt->document_id, 'gross_amount' => '1500.0000']);
        $this->assertDatabaseHas('settlement_allocations', ['amount' => '1500.0000']);
        $this->assertDatabaseHas('audit_events', ['document_id' => $doc->id, 'action' => 'stock_neutral_direct_sale_confirmed']);
        $this->assertSame('0.0000', app(FinanceService::class)->outstanding($open->id));
        $this->assertSame(1, SettlementAllocation::count());
        $this->assertSame($before, StockMovement::count());
        $receiptCount = Receipt::count();
        $this->post(route('sales.direct-sale.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($receiptCount, Receipt::count());
        $this->get(route('sales.document', [$doc, 'print']))->assertOk()->assertSee('PAID')->assertSee('Cash receipt was recorded');
    }

    public function test_direct_sale_screen_contains_inline_finished_item_and_payment_controls(): void
    {
        $this->get(route('sales.direct-sale.create'))->assertOk()
            ->assertSee('Direct sale')->assertSee('Add new finished item')
            ->assertSee('Paid cash now')->assertSee('On credit')
            ->assertSee('do not issue, reduce, reserve, or create stock')
            ->assertSee('aria-controls="module-menu-sales"', false)
            ->assertSee('id="module-menu-sales"', false)
            ->assertSee('Fabric Out/In')->assertSee('Reports &amp; payables', false)
            ->assertSee('x-data="{childOpen:false}"', false)
            ->assertSee('id="module-menu-finance"', false)
            ->assertSee('absolute right-0 z-50 mt-1 flex w-max max-w-[calc(100vw-2rem)]', false)
            ->assertSee('href="'.route('sales.direct-sale.create').'"', false);
    }

    public function test_item_and_overall_discounts_drive_invoice_receivable_and_pdf_net_amount(): void
    {
        $data = $this->data('credit');
        $data['lines'][0]['discount_type'] = 'percent';
        $data['lines'][0]['discount_value'] = '10';
        $data['overall_discount_type'] = 'pkr';
        $data['overall_discount_value'] = '100';

        $this->post(route('sales.direct-sale.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $doc = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        $invoice = SalesInvoice::with('lines')->findOrFail($doc->id);
        $open = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $doc->id))->firstOrFail();

        $this->assertSame('250.0000', $invoice->lines->sole()->discount_amount);
        $this->assertSame('1250.0000', $invoice->net_amount);
        $this->assertSame('1250.0000', app(FinanceService::class)->outstanding($open->id));
        $this->get(route('sales.document', [$doc, 'print']))->assertOk()
            ->assertSee('Gross total')->assertSee('PKR 1500.0000')
            ->assertSee('Total discount')->assertSee('PKR 250.0000')
            ->assertSee('Net invoice total')->assertSee('PKR 1250.0000');
    }
}
