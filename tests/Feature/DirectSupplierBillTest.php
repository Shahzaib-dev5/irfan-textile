<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\DirectSupplierBill;
use App\Models\Document;
use App\Models\PartyOpenItem;
use App\Models\User;
use App\Modules\Accounting\Services\FinanceReports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\FinanceFixtures;
use Tests\TestCase;

class DirectSupplierBillTest extends TestCase
{
    use FinanceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->financeFixtures();
    }

    public function test_historical_bill_posts_a_supplier_payable_once_and_exports_a_pdf(): void
    {
        $data = $this->billData(['document_date' => today()->startOfYear()->toDateString()]);
        $this->get(route('finance.index'))->assertOk()->assertSee(route('finance.direct-supplier-bills.index'));
        $form = $this->get(route('finance.direct-supplier-bills.create'))->assertOk()
            ->assertSee('Supplier party')->assertSee('Search suppliers')->assertSee('Add product');
        if (getenv('FINANCE_BROWSER_FIXTURES')) {
            $directory = storage_path('framework/testing/finance-browser');
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($directory.'/direct-supplier-bill.html', $form->getContent());
        }
        $document = $this->postBill($data);
        $previewUrl = route('finance.document', [$document, 'pdf-view']);
        $this->get(route('finance.direct-supplier-bills.index'))->assertOk()
            ->assertSee('Direct supplier bill confirmed.')->assertSee($document->number)
            ->assertSee('Textile supplier')->assertSee('12.5 m')->assertSee($previewUrl);
        $this->postBill($data);
        $this->assertDatabaseCount('direct_supplier_bills', 1);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('payments', 0);
        $bill = DirectSupplierBill::sole();
        $this->assertSame('335.0000', $bill->total_pkr);
        $this->assertSame(['55.0000', '80.0000', '200.0000'], $bill->lines->pluck('net_pkr')->all());
        $this->assertSame($data['document_date'], $document->document_date->toDateString());
        $this->assertSame('335.0000', $document->journal->total_debit);
        $this->assertSame('335.0000', $this->finance->outstanding(PartyOpenItem::sole()->id));
        $this->get(route('finance.show', $document))->assertOk()->assertSee('Cotton lawn')->assertSee('Delete bill')->assertSee($previewUrl);
        $this->get(route('finance.report', ['report' => 'party', 'party' => $this->supplier->party_id, 'from' => $data['document_date']]))
            ->assertOk()->assertSee($document->number)->assertSee('335.0000');
        $ledgerFilters = [
            'report' => 'ledger', 'party' => $this->supplier->party_id,
            'from' => $data['document_date'], 'to' => $data['document_date'],
        ];
        $displayDate = $document->document_date->format('d/m/Y');
        $this->get(route('finance.report', $ledgerFilters + ['format' => 'print']))->assertOk()
            ->assertSee($displayDate.' to '.$displayDate)
            ->assertSee('<td class="date">'.$displayDate.'</td>', false)
            ->assertSee('HIST-0042')->assertSee('Cotton lawn  12.5 m')
            ->assertDontSee('Direct textile purchase')->assertDontSee($document->type->name);
        $ledgerPdf = $this->get(route('finance.report', $ledgerFilters + ['format' => 'pdf']))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $ledgerPdf->getContent());
        if (getenv('TRANSACTION_PDF_FIXTURES')) {
            $directory = storage_path('framework/testing/transaction-pdf');
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($directory.'/general-ledger.pdf', $ledgerPdf->getContent());
        }
        $this->get(route('finance.document', [$document, 'print']))->assertOk()->assertSee('Cotton lawn')->assertSee('2 pc')->assertSee('1 suit');
        $pdf = $this->get(route('finance.document', [$document, 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringStartsWith('attachment;', $pdf->headers->get('Content-Disposition'));
        $preview = $this->get($previewUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline;', $preview->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $preview->getContent());
    }

    public function test_edit_and_delete_keep_history_and_correct_the_party_balance(): void
    {
        $data = $this->billData();
        $original = $this->postBill($data);
        $edit = route('finance.direct-supplier-bills.update', $original->id);
        $this->get(route('finance.direct-supplier-bills.edit', $original->id))->assertOk()->assertSee('Cotton lawn');
        $data['idempotency_key'] = (string) Str::uuid();
        $data['lines'][0]['discount_pkr'] = '99';
        $this->patchJson($edit, $data)->assertUnprocessable();
        $this->assertSame('posted', $original->fresh()->status);
        $this->assertDatabaseCount('documents', 1);

        $data['lines'][0]['discount_pkr'] = '17.50';
        $response = $this->patch($edit, $data)->assertSessionHasNoErrors();
        $replacement = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        $response->assertRedirect(route('finance.show', $replacement));
        $this->patch($edit, $data)->assertRedirect(route('finance.show', $replacement));
        $this->assertSame('reversed', $original->fresh()->status);
        $this->assertSame($original->id, DirectSupplierBill::findOrFail($replacement->id)->replaces_document_id);
        $this->assertSame('335.0000', DirectSupplierBill::findOrFail($original->id)->total_pkr);
        $this->assertSame('-325.0000', $this->partyBalance());
        $this->get(route('finance.show', $original))->assertOk()->assertSee($replacement->number);

        $delete = route('finance.direct-supplier-bills.destroy', $replacement->id);
        $request = ['idempotency_key' => (string) Str::uuid()];
        $this->delete($delete, $request)->assertRedirect(route('finance.direct-supplier-bills.index'));
        $this->delete($delete, $request)->assertRedirect(route('finance.direct-supplier-bills.index'));
        $this->assertSame('reversed', $replacement->fresh()->status);
        $this->assertSame('0.0000', $this->partyBalance());
        $this->assertDatabaseCount('direct_supplier_bills', 2);
        $this->assertDatabaseCount('direct_supplier_bill_lines', 6);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_validation_and_deletion_with_an_applied_payment(): void
    {
        $store = route('finance.direct-supplier-bills.store');
        $invalid = $this->billData();
        $invalid['lines'][1]['quantity'] = '1.5';
        $this->postJson($store, $invalid)->assertUnprocessable()->assertJsonValidationErrors('lines.1.quantity');
        AccountingPeriod::query()->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $this->admin->id]);
        $this->postJson($store, $this->billData())->assertUnprocessable();
        $this->assertDatabaseCount('documents', 0);
        AccountingPeriod::query()->update(['status' => 'open', 'closed_at' => null, 'closed_by' => null]);

        $bill = $this->postBill($this->billData());
        $this->postJson($store, $this->billData())->assertUnprocessable()->assertJsonValidationErrors('reference');
        $this->cashOpening();
        $payment = $this->finance->confirm($this->admin->id, $this->paymentData('50', PartyOpenItem::sole()->id));
        $delete = route('finance.direct-supplier-bills.destroy', $bill->id);
        $this->delete($delete, ['idempotency_key' => (string) Str::uuid()])->assertRedirect(route('finance.direct-supplier-bills.index'));
        $this->assertSame('reversed', $bill->fresh()->status);
        $this->assertSame('posted', $payment->fresh()->status);
        $paymentItem = PartyOpenItem::whereHas('journalLine', fn ($query) => $query->where('journal_entry_id', $payment->id))->sole();
        $this->assertSame('50.0000', $this->finance->outstanding($paymentItem->id));
        $this->actingAs(User::factory()->create())->postJson($store, $this->billData())->assertForbidden();
    }

    private function postBill(array $data): Document
    {
        $this->post(route('finance.direct-supplier-bills.store'), $data)
            ->assertSessionHasNoErrors()->assertRedirectToRoute('finance.direct-supplier-bills.index');

        return Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
    }

    private function billData(array $overrides = []): array
    {
        return array_replace([
            'idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date,
            'supplier_party_role_id' => $this->supplier->id, 'reference' => 'HIST-0042',
            'lines' => [
                ['product' => 'Cotton lawn', 'quantity' => '12.5', 'unit_code' => 'm', 'unit_price_pkr' => '5', 'discount_pkr' => '7.50'],
                ['product' => 'Sample pieces', 'quantity' => '2', 'unit_code' => 'pc', 'unit_price_pkr' => '40'],
                ['product' => 'Three-piece suit', 'quantity' => '1', 'unit_code' => 'suit', 'unit_price_pkr' => '200'],
            ],
        ], $overrides);
    }

    private function partyBalance(): string
    {
        return app(FinanceReports::class)->ledger($this->date, $this->date, null, $this->supplier->party_id)['rows']->last()->running;
    }
}
