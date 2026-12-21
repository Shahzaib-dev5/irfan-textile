<?php

namespace Tests\Feature;

use App\Models\AccessRole;
use App\Models\BankAccount;
use App\Models\Document;
use App\Models\LedgerAccount;
use App\Models\PartyOpenItem;
use App\Models\PostingAccount;
use App\Models\User;
use App\Modules\Accounting\Services\FinanceReports;
use App\Modules\Accounting\Services\FinanceService;
use App\Modules\Inventory\Services\StockLedger;
use Database\Seeders\SalesSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SalesFixtures;
use Tests\TestCase;

class WarehouseSaleTest extends TestCase
{
    use RefreshDatabase, SalesFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->salesFixtures();
    }

    private function sale(string $quantity = '10', string $price = '100', string $intent = 'confirm'): array
    {
        return $this->salesData('dispatch', [[
            'item_id' => $this->variant->item_id,
            'stock_position_id' => $this->sellPosition,
            'base_quantity' => $quantity,
            'unit_price' => $price,
        ]]) + ['direct_dispatch' => true, 'intent' => $intent];
    }

    public function test_warehouse_sales_list_filters_order_dispatches_and_allows_draft_edit_and_delete(): void
    {
        $orderDispatch = $this->salesDispatch($this->salesOrder());
        $draft = $this->sales->save($this->admin->id, $this->sale(intent: 'draft'));
        $this->get(route('sales.warehouse-sales.index'))->assertOk()
            ->assertSee('Draft #'.$draft->id)->assertSee('Edit')->assertSee('Delete')->assertDontSee($orderDispatch->number);
        $this->get(route('sales.warehouse-sales.edit', $draft))->assertOk()
            ->assertSee('this.form.requestSubmit()', false)->assertSee('Save draft changes')->assertDontSee('Load customer sources');

        $input = $this->sale('12', '110', 'draft') + ['lock_version' => $draft->lock_version];
        $this->put(route('sales.warehouse-sales.update', $draft), $input)->assertSessionHasNoErrors()
            ->assertRedirect(route('sales.warehouse-sales.index'));
        $replacement = Document::where('idempotency_key', $input['idempotency_key'])->sole();
        $this->assertSame('cancelled', $draft->fresh()->status);
        $this->assertSame('12.000000', $replacement->salesDispatch->lines->sole()->base_quantity);
        $this->put(route('sales.warehouse-sales.update', $draft), $input)->assertSessionHasNoErrors();
        $this->delete(route('sales.warehouse-sales.destroy', $replacement), ['lock_version' => $replacement->lock_version])
            ->assertSessionHasNoErrors()->assertRedirect(route('sales.warehouse-sales.index'));
        $this->assertSame('cancelled', $replacement->fresh()->status);
        $this->assertSame('60.000000', app(StockLedger::class)->onHand($this->sellPosition));
    }

    public function test_posted_edit_and_void_reverse_inventory_and_receivables_atomically(): void
    {
        $original = $this->sales->confirm($this->admin->id, $this->sale('100'));
        $invoice = $this->sales->directDispatchInvoice($original);
        $this->get(route('sales.warehouse-sales.index', ['q' => $this->customer->party->legal_name]))->assertOk()
            ->assertSee($original->number)->assertSee($invoice->number)->assertSee('Void');
        $this->get(route('sales.warehouse-sales.edit', $original))->assertOk()
            ->assertViewHas('positions', fn ($positions) => $positions->firstWhere('id', $this->sellPosition)['available'] === '100.000000');

        $failed = $this->sale('101') + ['lock_version' => $original->lock_version];
        $this->put(route('sales.warehouse-sales.update', $original), $failed)->assertSessionHasErrors();
        $this->assertSame('posted', $original->fresh()->status);
        $this->assertSame('posted', $invoice->fresh()->status);
        $this->assertSame('0.000000', app(StockLedger::class)->onHand($this->sellPosition));

        $input = $this->sale('25', '200') + ['lock_version' => $original->lock_version];
        $response = $this->put(route('sales.warehouse-sales.update', $original), $input)->assertSessionHasNoErrors();
        $replacement = Document::where('idempotency_key', $input['idempotency_key'])->sole();
        $newInvoice = $this->sales->directDispatchInvoice($replacement);
        $response->assertRedirect(route('sales.warehouse-sales.index'));
        $this->put(route('sales.warehouse-sales.update', $original), $input)->assertRedirect(route('sales.warehouse-sales.index'));
        $this->assertSame('reversed', $original->fresh()->status);
        $this->assertSame('reversed', $invoice->fresh()->status);
        $this->assertSame('75.000000', app(StockLedger::class)->onHand($this->sellPosition));
        $this->assertSame('5000.0000', $this->sales->exposure($this->customer->id));

        $this->delete(route('sales.warehouse-sales.destroy', $replacement), ['lock_version' => $replacement->lock_version])
            ->assertSessionHasNoErrors()->assertRedirect(route('sales.warehouse-sales.index'));
        $this->assertSame('reversed', $newInvoice->fresh()->status);
        $this->assertSame('100.000000', app(StockLedger::class)->onHand($this->sellPosition));
        $this->assertSame('0.0000', $this->sales->exposure($this->customer->id));
        $this->assertSame('0.0000', app(FinanceReports::class)->integrity($this->date)['inventory_difference']);
        $reversal = Document::where('reversal_of_document_id', $replacement->id)->sole();
        $this->assertSame($replacement->movements()->sole()->id, $reversal->movements()->sole()->reversal_of_movement_id);
    }

    public function test_posted_corrections_require_finance_permission_and_an_unsettled_invoice(): void
    {
        $original = $this->sales->confirm($this->admin->id, $this->sale());
        $invoice = $this->sales->directDispatchInvoice($original);
        $this->seed(SalesSetupSeeder::class);
        $operator = User::factory()->create();
        $operator->accessRoles()->attach(AccessRole::where('code', 'wholesale')->value('id'), ['assigned_by' => $this->admin->id]);
        $operator->warehouses()->attach($this->destination->warehouse_id);
        $url = route('sales.warehouse-sales.destroy', $original);
        $version = ['lock_version' => $original->lock_version];
        $this->actingAs($operator)->delete($url, $version)->assertForbidden();

        $this->actingAs($this->admin);
        $item = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $invoice->id))->sole();
        $ledger = LedgerAccount::create(['code' => 'WS-BANK', 'name' => 'Test bank', 'account_type' => 'asset', 'normal_balance' => 'debit', 'control_type' => 'bank_cash']);
        $bank = BankAccount::create(['code' => 'WS-BANK', 'name' => 'Test bank', 'account_kind' => 'bank', 'ledger_account_id' => $ledger->id]);
        app(FinanceService::class)->confirm($this->admin->id, [
            'kind' => 'receipt', 'document_date' => $this->date, 'idempotency_key' => (string) \Illuminate\Support\Str::uuid(),
            'description' => 'Receipt applied to warehouse invoice', 'party_role_id' => $this->customer->id,
            'bank_account_id' => $bank->id, 'settlement_account_id' => PostingAccount::where('purpose_code', 'customer_receivable')->value('ledger_account_id'),
            'amount' => '50', 'method' => 'bank_transfer', 'apply_to_open_item_id' => $item->id, 'apply_amount' => '50',
        ]);
        $this->delete($url, $version)->assertSessionHasErrors();
        $this->assertSame('posted', $original->fresh()->status);
        $this->assertSame('posted', $invoice->fresh()->status);
        $this->assertSame('90.000000', app(StockLedger::class)->onHand($this->sellPosition));
    }
}
