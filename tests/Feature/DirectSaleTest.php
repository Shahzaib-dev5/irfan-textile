<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Document;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\PartyOpenItem;
use App\Models\Receipt;
use App\Models\SalesInvoice;
use App\Models\SettlementAllocation;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Modules\Accounting\Services\FinanceAccounts;
use App\Modules\Accounting\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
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
            'bank_account_id' => in_array($mode, ['cash', 'partial'], true) ? $this->cash->id : null,
            'paid_amount' => $mode === 'partial' ? '500' : null,
            'customer_reference' => 'COUNTER-001', 'notes' => 'Direct counter sale',
            'overall_discount_type' => 'percent', 'overall_discount_value' => '',
            'lines' => [['item_id' => $this->variant->item_id, 'quantity' => 2, 'unit_price' => '750', 'discount_type' => 'percent', 'discount_value' => '']],
        ];
    }

    public function test_grey_fabric_invoice_uses_catalog_units_and_posts_one_applied_receipt(): void
    {
        $meter = Item::factory()->grey()->create(['name' => 'Grey cotton by meter']);
        $piece = Item::factory()->grey()->create([
            'name' => 'Grey fabric by piece', 'base_unit_id' => Unit::where('code', 'PCS')->value('id'), 'track_rolls' => false,
        ]);
        $before = StockMovement::count();
        $this->get(route('sales.grey-fabric-sale.create'))->assertOk()
            ->assertSee('Confirm grey fabric sale')->assertSee('Search grey fabric by SKU or name')
            ->assertViewHas('items', fn ($items) => $items->contains('id', $meter->id)
                && $items->contains('id', $piece->id) && $items->every(fn (Item $item) => $item->item_type === 'grey_fabric'));

        $data = $this->data('partial');
        $data['lines'] = [
            ['item_id' => $meter->id, 'quantity' => '12.5', 'unit_price' => '100'],
            ['item_id' => $piece->id, 'quantity' => 2, 'unit_price' => '200'],
        ];
        for ($retry = 0; $retry < 2; $retry++) {
            $this->post(route('sales.grey-fabric-sale.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        }

        $invoice = SalesInvoice::with('lines.unit')->sole();
        $this->assertTrue($invoice->is_grey_fabric_sale);
        $this->assertSame('1650.0000', $invoice->gross_amount);
        $this->assertEquals([$meter->base_unit_id, $piece->base_unit_id], $invoice->lines->sortBy('line_no')->pluck('unit_id')->values()->all());
        $this->assertSame('12.500000', $invoice->lines->firstWhere('item_id', $meter->id)->quantity);
        $receipt = Receipt::where('party_role_id', $this->customer->id)->sole();
        $this->assertEquals(500, $receipt->gross_amount);
        $open = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $invoice->document_id))->sole();
        $this->assertSame('1150.0000', app(FinanceService::class)->outstanding($open->id));
        $this->assertDatabaseHas('settlement_allocations', ['debit_open_item_id' => $open->id, 'amount' => '500.0000']);
        $this->assertSame($before, StockMovement::count());

        $this->get(route('sales.show', $invoice->document_id))->assertOk()
            ->assertSee('Grey Fabric Sale Invoice')->assertSee(route('finance.show', $receipt->document_id));
        $this->get(route('sales.document', [$invoice->document_id, 'print']))->assertOk()
            ->assertSee('Grey Fabric Sale Invoice')->assertSee('>M</td>', false)->assertSee('>PCS</td>', false);
        $this->get(route('sales.document', [$invoice->document_id, 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('sales.direct-sale.edit', $invoice->document_id))->assertOk()
            ->assertViewHas('defaults', fn ($defaults) => $defaults['lines'][0]['quantity'] === '12.500000');
        $this->get(route('finance.report', [
            'report' => 'ledger', 'format' => 'print', 'party' => $this->customer->party_id, 'from' => $this->date, 'to' => $this->date,
        ]))->assertOk()->assertSee('Invoiced 12.5 M')->assertSee('Invoiced 2 PCS')
            ->assertSee('Cash received with grey fabric sale invoice #'.$invoice->document_id)->assertSee('1,150.00');
    }

    public function test_grey_fabric_route_rejects_suits_and_fractional_piece_quantities(): void
    {
        $data = $this->data('credit');
        $this->post(route('sales.grey-fabric-sale.store'), $data)->assertSessionHasErrors('lines.0.item_id');
        $piece = Item::factory()->grey()->create([
            'base_unit_id' => Unit::where('code', 'PCS')->value('id'), 'track_rolls' => false,
        ]);
        $data['lines'][0]['item_id'] = $piece->id;
        $data['lines'][0]['quantity'] = '1.5';
        $this->post(route('sales.grey-fabric-sale.store'), $data)->assertSessionHasErrors('lines.0.quantity');
        $this->assertDatabaseCount('sales_invoices', 0);
    }

    public function test_grey_fabric_popup_creates_the_catalog_item_without_stock_or_an_invoice(): void
    {
        $this->get(route('sales.grey-fabric-sale.create'))->assertOk()
            ->assertSee('grey-fabric-dialog-title', false)->assertSee('Fabric composition (optional)')
            ->assertDontSee('required x-model="quick.fabric.composition"', false)
            ->assertSee('Add and select');

        $pieceId = Unit::where('code', 'PCS')->value('id');
        $data = [
            'sku' => 'GREY-POPUP-PCS',
            'name' => 'Grey fabric popup item',
            'category_id' => ItemCategory::where('code', 'grey-fabric')->firstOrFail()->id,
            'base_unit_id' => $pieceId,
            'fabric' => ['composition' => '100% cotton', 'gsm' => '125'],
        ];
        $before = StockMovement::count();
        $response = $this->postJson(route('sales.grey-fabric-sale.items.store'), $data)->assertCreated()
            ->assertJsonPath('item.unit', 'PCS')->assertJsonPath('item.decimals', 0);
        $item = Item::findOrFail($response->json('item.id'));
        $this->assertSame('grey_fabric', $item->item_type);
        $this->assertSame('100% cotton', $item->fabricSpecification->composition);
        $blank = $this->postJson(route('sales.grey-fabric-sale.items.store'), array_replace($data, [
            'sku' => 'GREY-POPUP-M',
            'base_unit_id' => Unit::where('code', 'M')->value('id'),
            'fabric' => ['composition' => ''],
        ]))->assertCreated()->assertJsonPath('item.unit', 'M');
        $this->assertNull(Item::findOrFail($blank->json('item.id'))->fabricSpecification->composition);
        $this->assertSame($before, StockMovement::count());
        $this->assertDatabaseCount('sales_invoices', 0);

        $this->postJson(route('sales.grey-fabric-sale.items.store'), array_replace($data, [
            'sku' => 'GREY-POPUP-INVALID', 'base_unit_id' => Unit::where('code', 'SUIT')->value('id'),
        ]))->assertUnprocessable()->assertJsonValidationErrors('base_unit_id');
    }

    public function test_edit_and_delete_correct_the_linked_cash_and_receivable(): void
    {
        $this->travelTo(Carbon::parse($this->date.' 12:00:00', 'Asia/Karachi'));
        $this->actingAs($this->admin)->post(route('sales.direct-sale.store'), $this->data('partial'))->assertRedirect();
        $old = SalesInvoice::firstOrFail();
        $this->get(route('sales.show', $old->document_id))->assertOk()->assertSee('Edit invoice')->assertSee('Delete invoice');
        $this->get(route('sales.direct-sale.edit', $old->document_id))->assertOk()->assertSee('Save changes');
        $this->put(route('sales.direct-sale.update', $old->document_id), array_replace($this->data('partial'), [
            'lock_version' => $old->document->lock_version, 'paid_amount' => '300',
        ]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('reversed', $old->document->fresh()->status);
        $new = SalesInvoice::latest('document_id')->firstOrFail();
        $open = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $new->document_id))->sole();
        $this->assertSame('1200.0000', app(FinanceService::class)->outstanding($open->id));
        $cash = JournalLine::where('ledger_account_id', $this->cash->ledger_account_id);
        $this->assertEquals(300, (clone $cash)->selectRaw('SUM(debit-credit) AS net')->value('net'));

        $this->delete(route('sales.direct-sale.destroy', $new->document_id), [
            'lock_version' => $new->document->lock_version,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(0, $cash->selectRaw('SUM(debit-credit) AS net')->value('net'));
        $this->assertSame('0.0000', app(FinanceService::class)->outstanding($open->id));
        $this->get(route('sales.history', $this->customer))->assertOk()->assertViewHas('customerLedger', fn ($ledger) => $ledger->isEmpty());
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
        $this->get(route('sales.show', $doc))->assertOk()
            ->assertSee('href="'.route('sales.direct-sale.create').'">New Direct Sale Invoice</a>', false);
        $this->get(route('finance.report', [
            'report' => 'ledger', 'format' => 'print', 'party' => $this->customer->party_id,
            'from' => $this->date, 'to' => $this->date,
        ]))->assertOk()
            ->assertSee($this->variant->item->name)->assertSee('Invoiced 2 SUIT')
            ->assertDontSee('Source document #')->assertDontSee($doc->type->name);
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
        $this->get(route('sales.document', [$doc, 'print']))->assertOk()->assertSee('PAID')->assertSee('Cash receipt of PKR 1500.0000')->assertSee('Balance remaining')->assertSee('PKR 0.0000');
    }

    public function test_partially_paid_direct_sale_receives_cash_and_leaves_only_the_balance_on_credit(): void
    {
        $before = StockMovement::count();
        $this->customer->party->addresses()->create(['label' => 'Main address', 'address_type' => 'business', 'address_line_1' => 'Lahore', 'city' => 'Karachi', 'country_code' => 'PK', 'is_active' => true]);
        Company::findOrFail(1)->update(['email' => 'sales@ibfashion.test']);
        CompanySetting::updateOrCreate(['setting_key' => 'company.invoice_contacts'], ['value_json' => ['contacts' => [['name' => 'Hasan', 'number' => '0300-1111111'], ['name' => 'Accounts', 'number' => '0300-2222222']]], 'updated_by' => $this->admin->id]);
        $data = $this->data('partial');
        $this->post(route('sales.direct-sale.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $doc = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        $invoice = SalesInvoice::findOrFail($doc->id);
        $open = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $doc->id))->firstOrFail();
        $receipt = Receipt::where('party_role_id', $this->customer->id)->where('gross_amount', '500.0000')->sole();

        $this->assertSame('partial', $invoice->direct_payment_mode);
        $this->assertNull($invoice->direct_receipt_document_id);
        $this->assertSame('1000.0000', app(FinanceService::class)->outstanding($open->id));
        $this->assertDatabaseHas('settlement_allocations', ['amount' => '500.0000']);
        $this->assertSame($before, StockMovement::count());
        $this->get(route('sales.document', [$doc, 'print']))->assertOk()
            ->assertSee('PARTIALLY PAID')->assertSee('Amount paid')->assertSee('PKR 500.0000')
            ->assertSee('Balance remaining')->assertSee('PKR 1000.0000')
            ->assertSee('Lahore')->assertDontSee('Lahore, Karachi, PK')
            ->assertSee('<strong>Hasan:</strong> 0300-1111111', false)
            ->assertSee('<strong>Accounts:</strong> 0300-2222222', false)
            ->assertSee('sales@ibfashion.test')->assertDontSee('Stock effect');

        $invalid = $this->data('partial');
        $invalid['paid_amount'] = '1500';
        $this->post(route('sales.direct-sale.store'), $invalid)->assertSessionHasErrors('paid_amount');
    }

    public function test_direct_sale_screen_contains_inline_finished_item_and_payment_controls(): void
    {
        $this->get(route('sales.direct-sale.create'))->assertOk()
            ->assertSee('Direct sale')->assertSee('Add new finished item')
            ->assertSee('Paid cash now')->assertSee('Partially paid')->assertSee('On credit')
            ->assertSee('Amount paid now (PKR)')->assertSee('Remaining PKR')
            ->assertSee('do not issue, reduce, reserve, or create stock')
            ->assertSee('aria-controls="module-menu-sales"', false)
            ->assertSee('id="module-menu-sales"', false)
            ->assertSee('Fabric Out/In')->assertSee('Reports &amp; payables', false)
            ->assertSee('x-data="{childOpen:false}"', false)
            ->assertSee('id="module-menu-finance"', false)
            ->assertSee('positionMenu()', false)
            ->assertSee('x-ref="menu" :style="menuStyle"', false)
            ->assertDontSee('absolute right-0 z-50 mt-1 flex w-max', false)
            ->assertSee('class="fixed z-50 flex w-max', false)
            ->assertSee('if(open){open=false}else{positionMenu();open=true}', false)
            ->assertSee('href="'.route('sales.direct-sale.create').'"', false);
    }

    public function test_invoice_print_and_pdf_use_customer_balance_before_the_sale(): void
    {
        $sales = [];
        foreach (['partial', 'cash', 'credit'] as $mode) {
            $data = $this->data($mode);
            $this->post(route('sales.direct-sale.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
            $sales[] = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        }

        foreach (['0.0000', '1000.0000', '1000.0000'] as $index => $previousOutstanding) {
            $this->get(route('sales.document', [$sales[$index], 'print']))->assertOk()
                ->assertSee('Previous outstanding</span><span class="meta-value">PKR '.$previousOutstanding.'</span>', false);
        }

        $pdf = $this->get(route('sales.document', [$sales[1], 'pdf']))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        if (getenv('TRANSACTION_PDF_FIXTURES')) {
            $directory = storage_path('framework/testing/transaction-pdf');
            File::ensureDirectoryExists($directory);
            File::put($directory.'/direct-sale-outstanding.pdf', $pdf->getContent());
        }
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
