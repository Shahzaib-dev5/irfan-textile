<?php

namespace Tests\Feature;

use App\Models\DirectVendorBill;
use App\Models\Document;
use App\Models\JournalLine;
use App\Models\PartyOpenItem;
use App\Models\PartyRole;
use App\Models\PartyRoleType;
use App\Models\Payment;
use App\Models\ProcessingService;
use App\Models\StockMovement;
use App\Models\VendorProfile;
use App\Modules\Accounting\Services\DirectVendorBilling;
use App\Modules\Accounting\Services\FinanceReports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\FinanceFixtures;
use Tests\TestCase;

class DirectVendorBillTest extends TestCase
{
    use FinanceFixtures, RefreshDatabase;

    private PartyRole $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->financeFixtures();
        $this->vendor = PartyRole::create([
            'party_id' => $this->supplier->party_id,
            'party_role_type_id' => PartyRoleType::where('code', 'vendor')->value('id'),
            'is_active' => true,
        ]);
        VendorProfile::create(['party_role_id' => $this->vendor->id, 'payment_term_id' => $this->supplier->supplierProfile->payment_term_id]);
    }

    private function billData(array $extra = []): array
    {
        $service = ProcessingService::where('code', 'dyeing')->firstOrFail();

        return array_replace([
            'idempotency_key' => (string) Str::uuid(), 'document_date' => $this->date, 'reference' => 'DIRECT-123',
            'vendor_party_role_id' => $this->vendor->id,
            'lines' => [
                ['processing_service_id' => $service->id, 'fabric_component' => 'Dupatta', 'quantity' => '100', 'unit_price_pkr' => '20', 'discount_pkr' => '200', 'description' => 'Dyeing - navy blue batch'],
                ['processing_service_id' => $service->id, 'fabric_component' => 'Front and back', 'quantity' => '10', 'unit_price_pkr' => '20', 'description' => 'Sample lot with finishing and inspection notes.'],
            ],
        ], $extra);
    }

    public function test_bill_with_partial_payment_posts_once_and_exports_service_lines(): void
    {
        $data = $this->billData(['payment_amount' => '600', 'bank_account_id' => $this->bank->id]);
        $this->get(route('finance.index'))->assertOk()->assertSee(route('finance.direct-vendor-bills.index'));
        $this->get(route('finance.direct-vendor-bills.create'))->assertOk()->assertSee('Pay now (optional)')->assertSee('Fabric component');
        $this->post(route('finance.direct-vendor-bills.store'), $data)
            ->assertSessionHasNoErrors()->assertRedirectToRoute('finance.direct-vendor-bills.index');
        $document = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        $this->get(route('finance.direct-vendor-bills.index'))->assertOk()
            ->assertSee('Direct vendor bill confirmed.')->assertSee($document->number)
            ->assertSee('DIRECT-123')->assertSee('Dupatta')->assertSee('100 M');
        $bill = DirectVendorBill::findOrFail($document->id);
        $this->assertSame('2000.0000', $bill->total_pkr);
        $this->assertSame(['1800.0000', '200.0000'], $bill->lines->pluck('net_pkr')->all());
        $this->assertSame('M', $bill->lines->first()->unit_code);
        $payment = Payment::sole();
        $this->assertSame($this->vendor->id, $payment->party_role_id);
        $this->assertSame('1400.0000', app(DirectVendorBilling::class)->summary($document)['outstanding']);
        $ledger = app(FinanceReports::class)->ledger($this->date, $this->date, null, $this->vendor->party_id)['rows'];
        $this->assertSame(['2000.0000', '0.0000'], $ledger->pluck('credit')->all());
        $this->assertSame(['0.0000', '600.0000'], $ledger->pluck('debit')->all());
        $this->assertSame(0, StockMovement::count());
        $this->post(route('finance.direct-vendor-bills.store'), $data)->assertRedirectToRoute('finance.direct-vendor-bills.index');
        $this->assertDatabaseCount('direct_vendor_bills', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('settlement_allocations', 1);
        $this->get(route('finance.report', ['report' => 'open']))->assertOk()->assertSee('Dupatta')->assertSee('100 M');
        $this->get(route('finance.show', $document))->assertOk()->assertSee('Dupatta')->assertSee('Outstanding PKR 1400.0000');
        $this->get(route('finance.document', [$document, 'print']))->assertOk()->assertSee('Dyeing - navy blue batch')->assertSee('1400.0000');
        $pdf = $this->get(route('finance.document', [$document, 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        if (getenv('DIRECT_VENDOR_BILL_PDF_SAMPLE')) {
            file_put_contents(getenv('DIRECT_VENDOR_BILL_PDF_SAMPLE'), $pdf->getContent());
        }
    }

    public function test_pay_now_can_be_omitted_or_pay_the_full_bill(): void
    {
        $billing = app(DirectVendorBilling::class);
        $unpaid = $billing->confirm($this->admin->id, $this->billData());
        $this->assertSame('2000.0000', $billing->summary($unpaid)['outstanding']);
        $this->assertDatabaseCount('payments', 0);
        $paid = $billing->confirm($this->admin->id, $this->billData(['reference' => 'DIRECT-FULL', 'payment_amount' => '2000', 'bank_account_id' => $this->bank->id]));
        $this->assertSame('0.0000', $billing->summary($paid)['outstanding']);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_invalid_vendor_discount_or_payment_leaves_no_bill_or_journal(): void
    {
        $data = $this->billData();
        $inactiveBank = $this->bank;
        $inactiveBank->update(['is_active' => false]);
        $this->postJson(route('finance.direct-vendor-bills.store'), $data + ['payment_amount' => '600', 'bank_account_id' => $inactiveBank->id])->assertUnprocessable();
        $this->postJson(route('finance.direct-vendor-bills.store'), $data + ['payment_amount' => '2001', 'bank_account_id' => $inactiveBank->id])->assertUnprocessable();
        $invalid = array_replace($data, ['vendor_party_role_id' => $this->supplier->id]);
        $this->postJson(route('finance.direct-vendor-bills.store'), $invalid)->assertUnprocessable();
        $data['lines'][0]['discount_pkr'] = '2001';
        $this->postJson(route('finance.direct-vendor-bills.store'), $data)->assertUnprocessable();
        $this->assertDatabaseCount('direct_vendor_bills', 0);
        $this->assertDatabaseCount('direct_vendor_bill_lines', 0);
        $this->assertDatabaseCount('documents', 0);
        $this->assertSame(0, JournalLine::count());
        $this->assertSame(0, PartyOpenItem::count());
    }
}
