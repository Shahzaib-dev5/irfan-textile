<?php

namespace Tests\Feature;

use App\Models\AccessRole;
use App\Models\AccountingPeriod;
use App\Models\Document;
use App\Models\InventoryValueEntry;
use App\Models\Item;
use App\Models\Party;
use App\Models\PartyRole;
use App\Models\ProcessingDispatch;
use App\Models\ProcessingFabricFlow;
use App\Models\ProcessingReceipt;
use App\Models\ProcessingService;
use App\Models\ProductVariant;
use App\Models\PurchaseInvoice;
use App\Models\StockCostLayer;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\VendorService;
use App\Models\VendorServiceRate;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Modules\Inventory\Services\StockLedger;
use App\Modules\Inventory\Services\PhysicalSuitStock;
use App\Modules\Processing\Services\FabricFlowService;
use Database\Seeders\SalesSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\ProcessingFixtures;
use Tests\TestCase;

class ProcessingFabricFlowTest extends TestCase
{
    use ProcessingFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->processingFixtures();
    }

    private function outData(): array
    {
        return ['kind' => 'out', 'intent' => 'confirm', 'request_key' => (string) Str::uuid(), 'document_date' => $this->date,
            'vendor_party_role_id' => $this->vendor->id, 'vendor_service_id' => $this->capability->id,
            'source_stock_position_id' => $this->position($this->opening()), 'quantity' => '100', 'contractor_location_id' => $this->custody->id,
            'agreed_unit_rate_pkr' => '2', 'fabric_type' => 'Lawn', 'color' => 'Blue', 'component_type' => 'Dupatta', 'design_reference' => 'D-01'];
    }

    private function browserFixture(string $name, $response): void
    {
        if (getenv('FABRIC_BROWSER_FIXTURES')) {
            $directory = storage_path('framework/testing/fabric-browser');
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($directory.'/'.$name.'.html', $response->getContent());
        }
    }

    private function inData(ProcessingFabricFlow $out): array
    {
        return ['kind' => 'in', 'intent' => 'confirm', 'request_key' => (string) Str::uuid(), 'document_date' => $this->date,
            'processing_dispatch_line_id' => ProcessingDispatch::findOrFail($out->document_id)->lines->first()->id,
            'destination' => 'warehouse', 'disposition' => 'accepted', 'source_quantity' => '60', 'output_quantity' => '60',
            'receiving_location_id' => $this->source->id, 'quality_status' => 'released', 'laat_reference' => 'LAAT-34',
            'component_type' => 'Dupatta', 'component_count' => '34'];
    }

    private function nextVendor(): array
    {
        $party = Party::create(['code' => 'PRESS', 'legal_name' => 'Press house', 'party_kind' => 'organization', 'is_active' => true]);
        $role = PartyRole::create(['party_id' => $party->id, 'party_role_type_id' => $this->vendor->party_role_type_id, 'is_active' => true]);
        VendorProfile::create(['party_role_id' => $role->id, 'payment_term_id' => $this->vendor->vendorProfile->payment_term_id]);
        $cap = VendorService::create(['vendor_party_role_id' => $role->id, 'processing_service_id' => ProcessingService::where('code', 'calendaring')->value('id'), 'is_active' => true]);
        VendorServiceRate::create(['vendor_service_id' => $cap->id, 'billing_unit_id' => $this->item->base_unit_id, 'unit_rate' => '3', 'currency_code' => 'PKR', 'effective_from' => today()->startOfYear()->format('Y-m-d'), 'approved_by' => $this->admin->id, 'rate_reason' => 'Signed press contract']);
        $location = WarehouseLocation::factory()->create(['location_type' => 'contractor', 'contractor_vendor_party_role_id' => $role->id]);

        return ['destination' => 'vendor', 'next_agreed_unit_rate_pkr' => '3', 'next_vendor_party_role_id' => $role->id, 'next_vendor_service_id' => $cap->id, 'next_contractor_location_id' => $location->id];
    }

    public function test_simple_out_derives_output_and_retry_does_not_duplicate_stock(): void
    {
        $s = app(FabricFlowService::class);
        $d = $this->outData();
        $flow = $s->execute($this->admin->id, $d);
        $dispatch = ProcessingDispatch::findOrFail($flow->document_id);
        $step = $dispatch->lines->first()->step;
        $this->assertSame('processed_fabric', $step->outputItem->item_type);
        $this->assertNotSame($step->input_item_id, $step->output_item_id);
        $this->assertSame('grey_fabric', $this->item->fresh()->item_type);
        $count = StockMovement::count();
        $this->assertSame($flow->id, $s->execute($this->admin->id, $d)->id);
        $this->assertSame($count, StockMovement::count());
        $this->get(route('processing.show', $flow->document_id))->assertOk()->assertSee('Fabric / laat details');
        $this->expectException(ValidationException::class);
        $s->execute($this->admin->id, array_replace($d, ['quantity' => '99']));
    }

    public function test_one_fabric_out_challan_can_dispatch_independent_fabrics(): void
    {
        $secondItem = Item::factory()->create([
            'category_id' => $this->item->category_id,
            'base_unit_id' => $this->item->base_unit_id,
            'sku' => 'CHIFFON-DUPATTA',
            'item_type' => 'grey_fabric',
            'is_stocked' => true,
            'track_rolls' => false,
            'is_active' => true,
        ]);
        $secondPosition = $this->position($this->opening('30', '20', true, 'CHIFFON-LOT', ['item_id' => $secondItem->id]));
        $data = array_replace($this->outData(), ['additional_lines' => [[
            'source_stock_position_id' => $secondPosition,
            'quantity' => '30',
            'fabric_type' => 'Chiffon',
            'color' => 'Blue',
            'component_type' => 'Dupatta',
            'design_reference' => 'D-01',
        ]]]);

        $response = $this->post(route('processing.fabric.store'), $data);
        $response->assertSessionHasNoErrors();
        $flow = ProcessingFabricFlow::where('request_key', $data['request_key'])->firstOrFail();
        $response->assertRedirect(route('processing.show', $flow->document_id));
        $dispatch = ProcessingDispatch::findOrFail($flow->document_id);

        $this->assertCount(2, $dispatch->lines);
        $this->assertSame('100.000000', $dispatch->lines[0]->quantity);
        $this->assertSame('30.000000', $dispatch->lines[1]->quantity);
        $this->assertTrue($dispatch->lines[1]->step->independent_input);
        $this->assertSame('0.000000', app(StockLedger::class)->onHand($secondPosition));

        $receipt = app(FabricFlowService::class)->execute($this->admin->id, $this->inData($flow));
        $this->get(route('processing.show', $receipt->document_id))->assertOk()->assertDontSee('Dispatch next stage:');
        $this->assertSame('30.000000', $this->processing->outstanding($dispatch->lines[1]));

        $secondReturn = array_replace($this->inData($flow), [
            'processing_dispatch_line_id' => $dispatch->lines[1]->id,
            'disposition' => 'rejected',
            'source_quantity' => '10',
            'output_quantity' => '10',
        ]);
        app(FabricFlowService::class)->execute($this->admin->id, $secondReturn);
        $this->get(route('processing.dispatches.create', [
            'job' => $dispatch->processing_job_document_id,
            'step' => $dispatch->lines[1]->processing_job_step_id,
        ]))->assertOk()->assertViewHas('stock', fn (array $stock) => count($stock) === 1 && $stock[0]['available'] === '10.000000');
    }

    public function test_fabric_in_records_measured_gain_without_rewriting_dispatch(): void
    {
        $service = app(FabricFlowService::class);
        $out = $service->execute($this->admin->id, $this->outData());
        $input = array_replace($this->inData($out), [
            'source_quantity' => '100',
            'output_quantity' => '105',
            'gain_quantity' => '5',
            'remarks' => 'Measured five additional meters after dyeing.',
        ]);

        $received = $service->execute($this->admin->id, $input);
        $line = ProcessingReceipt::findOrFail($received->document_id)->lines->sole();

        $this->assertSame('5.000000', $line->gain_quantity);
        $this->assertSame('105.000000', app(StockLedger::class)->onHand($line->output_stock_position_id));
        $this->assertSame('100.000000', $line->dispatchLine->quantity);
        $this->assertSame('0.000000', $this->processing->outstanding($line->dispatchLine));
    }

    public function test_fabric_in_receives_shirt_and_dupatta_from_one_challan_atomically(): void
    {
        $service = app(FabricFlowService::class);
        $embroidery = VendorService::create([
            'vendor_party_role_id' => $this->vendor->id,
            'processing_service_id' => ProcessingService::where('code', 'embroidery')->value('id'),
            'is_active' => true,
        ]);
        $chiffon = Item::factory()->create([
            'name' => 'Chiffon', 'base_unit_id' => $this->item->base_unit_id, 'category_id' => $this->item->category_id,
            'item_type' => 'grey_fabric', 'is_stocked' => true, 'is_active' => true, 'track_rolls' => false,
        ]);
        $shirtData = $this->outData();
        $chiffonPosition = $this->position($this->opening('30', '20', true, 'RETURN-CHIFFON', ['item_id' => $chiffon->id]));
        $out = $service->execute($this->admin->id, array_replace($shirtData, [
            'vendor_service_id' => $embroidery->id,
            'component_type' => 'Shirt',
            'additional_lines' => [[
                'source_stock_position_id' => $chiffonPosition, 'quantity' => '30', 'fabric_type' => 'Chiffon',
                'component_type' => 'Dupatta', 'design_reference' => 'D-01',
            ]],
        ]));
        $dispatch = ProcessingDispatch::findOrFail($out->document_id);
        [$shirt, $dupatta] = $dispatch->lines->all();
        $form = route('processing.fabric.in', ['dispatch' => $dispatch->document_id]);
        $response = $this->get($form)->assertOk()->assertSee('Load challan')->assertSee('Line 1')->assertSee('Line 2')->assertSee('Chiffon')->assertSee('Confirm Fabric In');
        $this->browserFixture('grouped-in', $response);

        $pcs = Unit::where('code', 'PCS')->value('id');
        $receipt = [
            'kind' => 'in', 'intent' => 'confirm', 'document_date' => $this->date, 'request_key' => (string) Str::uuid(),
            'processing_dispatch_document_id' => $dispatch->document_id, 'receiving_location_id' => $this->source->id, 'laat_reference' => 'JOINT-LAAT',
            'receipt_lines' => [
                $shirt->id => [
                    'processing_dispatch_line_id' => $shirt->id, 'disposition' => 'accepted', 'quality_status' => 'released',
                    'source_quantity' => '60', 'output_quantity' => '62', 'gain_quantity' => '2', 'return_unit_code' => 'M',
                    'actual_unit_rate_pkr' => '10', 'actual_billing_unit_id' => $pcs, 'component_count' => '12',
                ],
                $dupatta->id => [
                    'processing_dispatch_line_id' => $dupatta->id, 'disposition' => 'accepted', 'quality_status' => 'released',
                    'source_quantity' => '30', 'output_quantity' => '15', 'return_unit_code' => 'PCS', 'loss_quantity' => '1',
                    'output_source_equivalent_quantity' => '29', 'remarks' => 'Measured 29 meters in 15 returned dupattas.',
                    'actual_unit_rate_pkr' => '20', 'actual_billing_unit_id' => $pcs,
                ],
            ],
        ];
        $wrong = $receipt;
        $wrong['receipt_lines'][$dupatta->id]['loss_quantity'] = '2';
        $before = [Document::count(), StockMovement::count(), ProcessingFabricFlow::count()];
        $this->from($form)->post(route('processing.fabric.store'), $wrong)->assertRedirect($form)->assertSessionHasErrors();
        $this->get($form)->assertOk()->assertSee('value="62"', false);
        $this->assertSame($before, [Document::count(), StockMovement::count(), ProcessingFabricFlow::count()]);
        $this->assertSame('100.000000', $this->processing->outstanding($shirt));

        $this->post(route('processing.fabric.store'), array_replace($receipt, ['intent' => 'save']))->assertSessionHasNoErrors();
        $saved = ProcessingFabricFlow::where('request_key', $receipt['request_key'])->firstOrFail();
        $this->assertSame('draft', $saved->status);
        $this->get(route('processing.fabric.draft', $saved))->assertOk()->assertSee('JOINT-LAAT');
        $this->assertSame('30.000000', $this->processing->outstanding($dupatta));

        $posted = $this->post(route('processing.fabric.store'), $receipt)->assertSessionHasNoErrors();
        $saved->refresh();
        $posted->assertRedirect(route('processing.show', $saved->document_id));
        $header = ProcessingReceipt::findOrFail($saved->document_id);
        $this->assertSame(1, ProcessingReceipt::count());
        $this->assertSame([$shirt->id, $dupatta->id], $header->lines->pluck('processing_dispatch_line_id')->all());
        $this->assertSame(['62.000000', '15.000000'], $header->lines->pluck('output_quantity')->all());
        $this->assertSame(['M', 'PCS'], $header->lines->map(fn ($line) => $line->output->lot->item->baseUnit->code)->all());
        $this->assertSame(['120.0000', '300.0000'], $header->lines->pluck('service_accrual_pkr')->all());
        $this->assertSame('40.000000', $this->processing->outstanding($shirt));
        $this->assertSame('0.000000', $this->processing->outstanding($dupatta));
        $this->assertTrue($this->processing->custodyMatches($shirt));
        $this->assertTrue($this->processing->custodyMatches($dupatta));

        $this->get(route('processing.print', $saved->document_id))->assertOk()->assertSee('62.000000')->assertSee('15.000000');
        $movements = StockMovement::count();
        $this->post(route('processing.fabric.store'), $receipt)->assertRedirect(route('processing.show', $saved->document_id));
        $this->assertSame($movements, StockMovement::count());
    }

    public function test_dispatch_rate_needs_no_published_contract_and_is_preserved_for_receipt(): void
    {
        VendorServiceRate::where('vendor_service_id', $this->capability->id)->delete();
        $data = array_replace($this->outData(), ['agreed_unit_rate_pkr' => '7.25']);
        $service = app(FabricFlowService::class);
        $out = $service->execute($this->admin->id, $data);
        $step = ProcessingDispatch::findOrFail($out->document_id)->lines->first()->step;
        $this->assertNull($step->vendor_service_rate_id);
        $this->assertSame('7.25000000', $step->agreed_unit_rate_pkr);
        $this->assertSame(0, VendorServiceRate::where('vendor_service_id', $this->capability->id)->count());
        $this->assertDatabaseHas('audit_events', ['document_id' => $step->document_id, 'action' => 'dispatch_rate_agreed']);
        $receipt = $service->execute($this->admin->id, $this->inData($out));
        $this->assertSame('435.0000', ProcessingReceipt::findOrFail($receipt->document_id)->lines->first()->service_accrual_pkr);
        $count = StockMovement::count();
        $this->assertSame($out->id, $service->execute($this->admin->id, $data)->id);
        $this->assertSame($count, StockMovement::count());
        $this->expectException(ValidationException::class);
        $service->execute($this->admin->id, array_replace($data, ['agreed_unit_rate_pkr' => '8']));
    }

    public function test_missing_dispatch_rate_is_pending_and_must_be_finalized_on_receipt(): void
    {
        $service = app(FabricFlowService::class);
        $data = $this->outData();
        unset($data['agreed_unit_rate_pkr']);
        $out = $service->execute($this->admin->id, $data);
        $this->assertTrue(ProcessingDispatch::findOrFail($out->document_id)->lines->first()->step->rate_pending);
        $before = [Document::count(), StockMovement::count(), Item::count()];
        try {
            $service->execute($this->admin->id, $this->inData($out));
            $this->fail('Pending receipt price accepted');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Rate pending', $e->getMessage());
        }
        $this->assertSame($before, [Document::count(), StockMovement::count(), Item::count()]);
        $receipt = $service->execute($this->admin->id, array_replace($this->inData($out), ['actual_unit_rate_pkr' => '0', 'actual_billing_unit_id' => $this->item->base_unit_id]));
        $this->assertSame('0.0000', ProcessingReceipt::findOrFail($receipt->document_id)->lines->first()->service_accrual_pkr);
    }

    public function test_meter_receipts_convert_to_pieces_and_freeze_each_actual_rate_for_billing(): void
    {
        $service = app(FabricFlowService::class);
        $out = $service->execute($this->admin->id, array_replace($this->outData(), ['agreed_unit_rate_pkr' => null]));
        $pcs = Unit::where('code', 'PCS')->value('id');
        $input = array_replace($this->inData($out), ['return_unit_code' => 'PCS', 'output_quantity' => '12', 'output_source_equivalent_quantity' => '60', 'actual_unit_rate_pkr' => '200', 'actual_billing_unit_id' => $pcs, 'remarks' => 'Measured sixty meters cut into twelve pieces.']);
        $received = $service->execute($this->admin->id, $input);
        $line = ProcessingReceipt::findOrFail($received->document_id)->lines->first();
        $this->assertSame('PCS', $line->output->lot->item->baseUnit->code);
        $this->assertSame('60.000000', $line->output_source_equivalent_quantity);
        $this->assertSame('12.000000', app(StockLedger::class)->onHand($line->output_stock_position_id));
        $this->assertSame('40.000000', $this->processing->outstanding($line->dispatchLine));
        $this->assertSame('2400.0000', $line->service_accrual_pkr);
        $this->assertSame('3000.0000', bcadd((string) InventoryValueEntry::whereIn('stock_cost_layer_id', StockCostLayer::where('stock_position_id', $line->output_stock_position_id)->select('id'))->sum('amount_pkr'), '0', 4));
        $second = $service->execute($this->admin->id, array_replace($input, ['request_key' => (string) Str::uuid(), 'source_quantity' => '40', 'output_quantity' => '8', 'output_source_equivalent_quantity' => '40', 'actual_unit_rate_pkr' => '250']));
        $this->assertSame('2000.0000', ProcessingReceipt::findOrFail($second->document_id)->lines->first()->service_accrual_pkr);
        $before = StockMovement::count();
        $bill = $this->contractorBill(Document::findOrFail($received->document_id), '12');
        $invoice = PurchaseInvoice::findOrFail($bill->id);
        $this->assertSame('2400.0000', $invoice->gross_amount);
        $this->assertSame($pcs, $invoice->lines->first()->unit_id);
        $this->assertSame('200.00000000', $invoice->lines->first()->unit_price);
        $this->assertSame($before, StockMovement::count());
        $this->assertSame($received->id, $service->execute($this->admin->id, $input)->id);
        $this->get(route('processing.show', $received->document_id))->assertOk()->assertSee('PCS');
    }

    public function test_invalid_piece_measurements_roll_back_everything(): void
    {
        $service = app(FabricFlowService::class);
        $out = $service->execute($this->admin->id, $this->outData());
        $input = array_replace($this->inData($out), ['return_unit_code' => 'PCS', 'output_quantity' => '12', 'output_source_equivalent_quantity' => '60', 'remarks' => 'Actual cutting measurement evidence.', 'actual_unit_rate_pkr' => '200', 'actual_billing_unit_id' => Unit::where('code', 'PCS')->value('id')]);
        $before = [Document::count(), StockMovement::count(), Item::count()];
        foreach ([['output_source_equivalent_quantity' => '59'], ['output_quantity' => '12.5'], ['remarks' => null], ['source_quantity' => '101', 'output_source_equivalent_quantity' => '101']] as $bad) {
            try {
                $service->execute($this->admin->id, array_replace($input, $bad));
                $this->fail('Invalid conversion accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
            $this->assertSame($before, [Document::count(), StockMovement::count(), Item::count()]);
        }
    }

    public function test_cutting_before_dispatch_is_atomic_and_preserves_cost_and_history(): void
    {
        $service = app(FabricFlowService::class);
        $data = $this->outData();
        $cap = VendorService::create(['vendor_party_role_id' => $this->vendor->id, 'processing_service_id' => ProcessingService::where('code', 'calendaring')->value('id'), 'is_active' => true]);
        $data = array_replace($data, ['vendor_service_id' => $cap->id, 'agreed_unit_rate_pkr' => null, 'cut_before_dispatch' => true, 'cut_piece_quantity' => '20', 'cut_retained_meters' => '90', 'cut_normal_loss' => '0', 'cut_abnormal_loss' => '10', 'cut_evidence' => 'Measured 100 meters; twenty pieces retain 90 meters.']);
        $flow = $service->execute($this->admin->id, $data);
        $dispatch = ProcessingDispatch::findOrFail($flow->document_id)->lines->first();
        $cut = DB::table('fabric_cuttings')->first();
        $this->assertSame('0.000000', app(StockLedger::class)->onHand($data['source_stock_position_id']));
        $this->assertSame('20.000000', app(StockLedger::class)->onHand($dispatch->contractor_stock_position_id));
        $this->assertSame('PCS', $dispatch->step->inputItem->baseUnit->code);
        $this->assertSame('1000.0000', $cut->input_cost_pkr);
        $this->assertSame('100.0000', $cut->abnormal_cost_pkr);
        $this->assertSame('900.0000', bcadd((string) InventoryValueEntry::whereIn('stock_cost_layer_id', StockCostLayer::where('stock_position_id', $dispatch->contractor_stock_position_id)->select('id'))->sum('amount_pkr'), '0', 4));
        $before = StockMovement::count();
        $this->assertSame($flow->id, $service->execute($this->admin->id, $data)->id);
        $this->assertSame($before, StockMovement::count());
        $this->get(route('processing.cutting.show', $cut->document_id))->assertOk()->assertSee('Cut pieces');
        $receipt = $service->execute($this->admin->id, array_replace($this->inData($flow), ['source_quantity' => '20', 'output_quantity' => '20', 'actual_unit_rate_pkr' => '200', 'actual_billing_unit_id' => Unit::where('code', 'PCS')->value('id')]));
        $this->assertSame('4000.0000', ProcessingReceipt::findOrFail($receipt->document_id)->lines->first()->service_accrual_pkr);
    }

    public function test_converted_receipt_can_be_handed_to_next_vendor_with_rate_pending(): void
    {
        $service = app(FabricFlowService::class);
        $out = $service->execute($this->admin->id, $this->outData());
        $input = array_replace($this->inData($out), $this->nextVendor(), ['return_unit_code' => 'PCS', 'output_quantity' => '12', 'output_source_equivalent_quantity' => '60', 'actual_unit_rate_pkr' => '200', 'actual_billing_unit_id' => Unit::where('code', 'PCS')->value('id'), 'remarks' => 'Sixty measured meters returned as twelve pieces.', 'next_agreed_unit_rate_pkr' => null]);
        $flow = $service->execute($this->admin->id, $input);
        $receipt = ProcessingReceipt::findOrFail($flow->document_id)->lines->first();
        $onward = ProcessingDispatch::findOrFail($flow->onward_document_id)->lines->first();
        $this->assertSame('PCS', $onward->step->inputItem->baseUnit->code);
        $this->assertTrue($onward->step->rate_pending);
        $this->assertSame('12.000000', app(StockLedger::class)->onHand($onward->contractor_stock_position_id));
        $this->assertSame('0.000000', app(StockLedger::class)->onHand($receipt->output_stock_position_id));
        $this->assertSame('40.000000', $this->processing->outstanding($receipt->dispatchLine));
    }

    public function test_mixed_return_posts_component_lots_and_one_billable_quantity(): void
    {
        $service = app(FabricFlowService::class);
        $embroidery = VendorService::create([
            'vendor_party_role_id' => $this->vendor->id,
            'processing_service_id' => ProcessingService::where('code', 'embroidery')->value('id'),
            'is_active' => true,
        ]);
        $out = $service->execute($this->admin->id, array_replace($this->outData(), [
            'vendor_service_id' => $embroidery->id, 'component_type' => 'Suit',
        ]));
        $input = array_replace($this->inData($out), [
            'return_unit_code' => 'MIXED', 'source_quantity' => '60', 'loss_quantity' => '6',
            'complete_suit_quantity' => '23', 'complete_suit_meters' => '48', 'component_type' => 'Suit',
            'actual_unit_rate_pkr' => '2', 'actual_billing_unit_id' => Unit::where('code', 'SUIT')->value('id'),
            'incomplete_sets' => [
                ['reference' => 'Set A', 'front' => '1', 'back' => '1', 'bazu' => '1'],
                ['reference' => 'Set B', 'back' => '1', 'dupatta' => '1', 'bazu' => '1'],
            ],
        ]);
        unset($input['output_quantity'], $input['component_count']);
        $this->get(route('processing.fabric.in', ['line' => $input['processing_dispatch_line_id']]))
            ->assertOk()->assertSee('Include incomplete sets')->assertSee('Add incomplete set');
        $this->get(route('processing.fabric.in', ['line' => $input['processing_dispatch_line_id'], 'include_incomplete' => 1]))
            ->assertOk()->assertSee('name="return_unit_code" :value="returnUnit" value="MIXED"', false);
        $bad = array_replace($input, ['source_quantity' => '59']);
        $this->postJson(route('processing.fabric.store'), $bad)->assertUnprocessable();
        $this->assertDatabaseCount('fabric_return_component_items', 0);
        $this->assertDatabaseCount('processing_receipts', 0);

        $draft = $service->execute($this->admin->id, array_replace($input, ['intent' => 'save']));
        $this->assertSame('draft', $draft->status);
        $this->get(route('processing.fabric.draft', $draft))->assertOk()->assertSee('Set A');
        $this->post(route('processing.fabric.store'), $input)->assertSessionHasNoErrors();
        $flow = $draft->fresh();
        $receipt = ProcessingReceipt::findOrFail($flow->document_id);
        $lines = $receipt->lines;
        $this->assertCount(7, $lines);
        $this->assertSame('23.000000', $lines->first()->output_quantity);
        $this->assertSame('SET', $lines->first()->output->lot->item->baseUnit->code);
        $this->assertSame(['1.000000'], $lines->slice(1)->pluck('output_quantity')->unique()->values()->all());
        $this->assertSame(['Set A', 'Set B'], $lines->slice(1)->pluck('output.lot.external_lot_reference')->unique()->values()->all());
        $this->assertSame(['23.000000', '0.000000'], $lines->pluck('accepted_service_quantity')->unique()->values()->all());
        $this->assertSame('46.0000', $lines->first()->service_accrual_pkr);
        $this->assertCount(4, $lines->slice(1)->pluck('output.lot.item_id')->unique());
        $this->assertSame('40.000000', $this->processing->outstanding($lines->first()->dispatchLine));
        $cost = InventoryValueEntry::whereIn('stock_cost_layer_id', StockCostLayer::whereIn('stock_position_id', $lines->pluck('output_stock_position_id'))->select('id'))->sum('amount_pkr');
        $this->assertSame('646.0000', (string) $cost);
        $loose = $lines[1];
        $this->assertGreaterThan(11, (float) InventoryValueEntry::whereIn('stock_cost_layer_id', StockCostLayer::where('stock_position_id', $loose->output_stock_position_id)->select('id'))->sum('amount_pkr'));
        $this->get(route('processing.show', $flow->document_id))->assertOk()
            ->assertSee('Missing Dupatta')->assertSee('Missing Front')->assertSee($loose->output->lot->item->name);
        $this->get(route('processing.bills.create', ['receipt' => $flow->document_id]))->assertOk()->assertViewHas('billLines', fn ($rows) => count($rows) === 1);
        foreach ([['10','3','30.0000','10.0000'], ['13','1.5','19.5000','-6.5000']] as [$qty, $rate, $payable, $delta]) {
            $bill = $this->processingPost($this->processingDraft('bill', [
                'vendor_party_role_id' => $this->vendor->id, 'supplier_invoice_number' => 'MIX-'.Str::random(8),
                'supplier_invoice_date' => $this->date, 'due_on' => $this->date,
                'lines' => [['processing_receipt_line_id' => $lines->first()->id, 'quantity' => $qty, 'unit_price' => $rate]],
            ]));
            $this->assertSame($payable, PurchaseInvoice::findOrFail($bill->id)->gross_amount);
            $values = InventoryValueEntry::where('document_id', $bill->id);
            $this->assertSame($delta, (string) (clone $values)->sum('amount_pkr'));
            $this->assertSame(7, $values->count());
        }
        $this->assertSame('46.0000', (string) DB::table('purchase_invoice_processing_matches')->sum('accrued_value_relieved'));
        $this->assertSame($flow->id, $service->execute($this->admin->id, $input)->id);
        $this->assertDatabaseCount('processing_receipts', 1);

        $followup = $service->execute($this->admin->id, array_replace($input, [
            'request_key' => (string) Str::uuid(), 'complete_suit_quantity' => '0', 'complete_suit_meters' => null,
            'source_quantity' => '1', 'loss_quantity' => '0',
            'incomplete_sets' => [['reference' => 'Set A', 'dupatta' => '1']],
        ]));
        $returned = ProcessingReceipt::findOrFail($followup->document_id)->lines->sole();
        $this->assertDatabaseHas('fabric_return_component_items', ['component_code' => 'dupatta', 'output_item_id' => $returned->output->lot->item_id]);
        $this->assertDatabaseCount('fabric_return_component_items', 4);
        $this->assertSame('Set A', $returned->output->lot->external_lot_reference);
        $this->assertSame('0.0000', $returned->service_accrual_pkr);
        $this->assertSame('39.000000', $this->processing->outstanding($returned->dispatchLine));

        $components = $lines->filter(fn ($line) => $line->output->lot->external_lot_reference === 'Set A')->push($returned);
        $this->get(route('physical-stock.create'))->assertOk()->assertSee('Set A / '.$returned->output->lot->lot_number);
        $report = app(PhysicalSuitStock::class)->confirm($this->admin->id, [
            'request_key' => (string) Str::uuid(), 'source' => 'made', 'document_date' => $this->date,
            'product_variant_id' => ProductVariant::factory()->create()->id, 'quantity' => '1',
            'warehouse_location_id' => $this->source->id, 'batch_number' => 'SET-A-COMPLETED', 'quality_status' => 'released',
            'remarks' => 'Complete Set A after its dupatta is returned.',
            'materials' => $components->map(fn ($line) => ['stock_position_id' => $line->output_stock_position_id, 'quantity' => '1'])->values()->all(),
        ]);
        $finished = \App\Models\StockPosition::whereHas('lot', fn ($query) => $query->where('origin_document_id', $report->id))->sole();
        $stock = app(StockLedger::class);
        $this->assertSame('1.000000', $stock->onHand($finished->id));
        foreach ($components as $component) {
            $this->assertSame('0.000000', $stock->onHand($component->output_stock_position_id));
        }
        $this->assertSame('23.000000', $stock->onHand($lines->first()->output_stock_position_id));
    }

    public function test_complete_suit_return_stays_in_sets_until_later_finished_stock_posting(): void
    {
        $service = app(FabricFlowService::class);
        $out = $service->execute($this->admin->id, $this->outData());
        $inUrl = route('processing.fabric.in', ['line' => $this->inData($out)['processing_dispatch_line_id']]);
        $this->get($inUrl)->assertOk()
            ->assertSee('SUIT / complete suit')
            ->assertDontSee('value="SUIT" disabled', false)
            ->assertDontSee('name="product_variant_id"', false);
        $this->assertSame(0, ProductVariant::count());

        $input = array_replace($this->inData($out), [
            'return_unit_code' => 'SUIT',
            'output_quantity' => '24',
            'output_source_equivalent_quantity' => '54',
            'loss_quantity' => '6',
        ]);
        $response = $this->post(route('processing.fabric.store'), $input)->assertSessionHasNoErrors();
        $flow = ProcessingFabricFlow::where('request_key', $input['request_key'])->firstOrFail();
        $response->assertRedirect(route('processing.show', $flow->document_id));
        $this->assertSame('posted', $flow->status);
        $receipt = ProcessingReceipt::findOrFail($flow->document_id)->lines->firstOrFail();
        $this->assertSame('60.000000', $receipt->accepted_service_quantity);
        $this->assertSame('120.0000', $receipt->service_accrual_pkr);
        $this->assertSame('SET', $receipt->output->lot->item->baseUnit->code);
        $this->assertSame('24.000000', app(StockLedger::class)->onHand($receipt->output_stock_position_id));
        $this->assertNull($flow->onward_document_id);
        $this->assertDatabaseCount('manufacturing_batches', 0);
        $this->assertSame(0, ProductVariant::count());
        $this->assertSame($flow->id, $service->execute($this->admin->id, $input)->id);
        $this->assertSame('24.000000', app(StockLedger::class)->onHand($receipt->output_stock_position_id));
        $this->get(route('physical-stock.create'))->assertOk()
            ->assertViewHas('materials', fn ($materials) => $materials->contains('id', $receipt->output_stock_position_id));

        $variant = ProductVariant::factory()->create();
        $report = app(PhysicalSuitStock::class)->confirm($this->admin->id, [
            'request_key' => (string) Str::uuid(),
            'source' => 'made',
            'document_date' => $this->date,
            'product_variant_id' => $variant->id,
            'quantity' => '24',
            'warehouse_location_id' => $this->source->id,
            'batch_number' => 'AFTER-FABRIC-IN-SUITS',
            'quality_status' => 'released',
            'remarks' => 'Add the inspected suit sets to a finished article.',
            'materials' => [['stock_position_id' => $receipt->output_stock_position_id, 'quantity' => '24']],
        ]);
        $lot = \App\Models\StockLot::where('origin_document_id', $report->id)->firstOrFail();
        $this->assertSame($variant->item_id, $lot->item_id);
        $position = \App\Models\StockPosition::where('stock_lot_id', $lot->id)->firstOrFail();
        $this->assertSame('24.000000', app(StockLedger::class)->onHand($position->id));
        $this->assertSame('720.0000', (string) InventoryValueEntry::where('document_id', $report->id)
            ->whereIn('stock_cost_layer_id', StockCostLayer::where('stock_position_id', $position->id)->select('id'))
            ->sum('amount_pkr'));
        $this->assertSame('0.000000', app(StockLedger::class)->onHand($receipt->output_stock_position_id));
    }

    public function test_actual_loss_exceeds_old_allowance_and_dyeing_bills_before_shrinkage(): void
    {
        $service = app(FabricFlowService::class);
        $out = $service->execute($this->admin->id, $this->outData());
        $flow = $service->execute($this->admin->id, array_replace($this->inData($out), [
            'source_quantity' => '100',
            'output_quantity' => '85',
            'loss_quantity' => '15',
        ]));
        $line = ProcessingReceipt::findOrFail($flow->document_id)->lines->firstOrFail();

        $this->assertSame('85.000000', $line->output_quantity);
        $this->assertSame('15.000000', $line->normal_loss_quantity);
        $this->assertSame('0.000000', $line->abnormal_loss_quantity);
        $this->assertSame('100.000000', $line->accepted_service_quantity);
        $this->assertSame('200.0000', $line->service_accrual_pkr);

        foreach ([['+15', '115.0000'], ['-25', '75.0000']] as [$adjustment, $payable]) {
            $bill = $this->processingDraft('bill', [
                'vendor_party_role_id' => $this->vendor->id,
                'supplier_invoice_number' => 'ADJUST-'.Str::random(8),
                'supplier_invoice_date' => $this->date,
                'due_on' => $this->date,
                'bill_adjustment_pkr' => $adjustment,
                'lines' => [['processing_receipt_line_id' => $line->id, 'quantity' => '50']],
            ]);
            $key = (string) Str::uuid();
            $posted = $this->processingPost($bill, $key);
            $header = \App\Models\PurchaseInvoice::findOrFail($posted->id);
            $this->assertSame('100.0000', $header->lines->firstOrFail()->net_amount);
            $this->assertSame($payable, $header->gross_amount);
            $this->assertSame($posted->id, $this->processing->post($this->admin->id, $bill->id, $key, 0)->id);
            $this->assertDatabaseHas('party_open_items', ['original_amount' => $payable]);
        }
        $this->assertSame('200.0000', (string) DB::table('purchase_invoice_processing_matches')->sum('accrued_value_relieved'));
        $this->assertSame(2, DB::table('party_open_items')->count());
    }

    public function test_converted_receipt_reconciles_losses_and_actual_meter_billing(): void
    {
        $service = app(FabricFlowService::class);
        $out = $service->execute($this->admin->id, array_replace($this->outData(), ['normal_loss_percent' => '5']));
        $input = array_replace($this->inData($out), ['source_quantity' => '100', 'return_unit_code' => 'PCS', 'output_quantity' => '20', 'output_source_equivalent_quantity' => '90', 'normal_loss_quantity' => '5', 'abnormal_loss_quantity' => '5', 'actual_unit_rate_pkr' => '3', 'actual_billing_unit_id' => $this->item->base_unit_id, 'accepted_service_quantity' => '90', 'remarks' => 'Measured 90 meters retained; five normal and five abnormal loss.']);
        $flow = $service->execute($this->admin->id, $input);
        $line = ProcessingReceipt::findOrFail($flow->document_id)->lines->first();
        $this->assertSame('270.0000', $line->service_accrual_pkr);
        $this->assertSame('50.0000', $line->abnormal_loss_cost_pkr);
        $this->assertSame('1220.0000', bcadd((string) InventoryValueEntry::whereIn('stock_cost_layer_id', StockCostLayer::where('stock_position_id', $line->output_stock_position_id)->select('id'))->sum('amount_pkr'), '0', 4));
        $progress = $this->processing->jobProgress($line->step->job);
        $this->assertSame('90.000000', $progress[$line->processing_job_step_id]['accepted']);
    }

    public function test_historical_receipt_rate_fallback_keeps_original_posting_hash_valid(): void
    {
        $job = $this->job();
        $dispatch = $this->dispatch($job, $this->position($this->opening()));
        $receipt = $this->processingReceipt($dispatch);
        // Model an immutable receipt created before the additive snapshot columns existed.
        $header = $this->processing->header($receipt);
        $details = $header->toArray();
        foreach ($details['lines'] as &$line) {
            unset($line['billing_unit_id'],$line['unit_rate_pkr'],$line['gain_quantity']);
        }
        unset($line);
        $legacyHash = hash('sha256', json_encode(['document' => $receipt->only(['document_type_id', 'document_date', 'financial_year_id', 'accounting_period_id', 'external_reference']), 'details' => $details], JSON_THROW_ON_ERROR), true);
        DB::table('processing_receipt_lines')->where('document_id', $receipt->id)->update(['billing_unit_id' => null, 'unit_rate_pkr' => null, 'updated_at' => $header->lines->first()->getRawOriginal('updated_at')]);
        DB::table('documents')->where('id', $receipt->id)->update(['payload_hash' => $legacyHash]);
        $after = $this->processing->header($receipt)->toArray();
        foreach ($after['lines'] as &$row) {
            unset($row['billing_unit_id'],$row['unit_rate_pkr'],$row['gain_quantity']);
        }
        unset($row);
        $this->assertSame($details, $after);
        $replayed = $this->processing->post($this->admin->id, $receipt->id, $receipt->posting_key, $receipt->lock_version);
        $this->assertSame($receipt->id, $replayed->id);
        $bill = $this->contractorBill($receipt);
        $this->assertSame('200.0000', PurchaseInvoice::findOrFail($bill->id)->gross_amount);
    }

    public function test_failed_dispatch_rolls_back_its_cutting(): void
    {
        $service = app(FabricFlowService::class);
        $data = array_replace($this->outData(), ['cut_before_dispatch' => true, 'cut_piece_quantity' => '20', 'cut_retained_meters' => '100', 'cut_evidence' => 'Measured one hundred meters into twenty pieces.']);
        $before = [Document::count(), StockMovement::count(), Item::count()];
        try {
            // The selected meter-only dyeing service cannot receive cut pieces.
            $service->execute($this->admin->id, $data);
            $this->fail('Incompatible dispatch accepted');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Dyeing', $e->getMessage());
        }
        $this->assertSame($before, [Document::count(), StockMovement::count(), Item::count()]);
        $this->assertDatabaseCount('fabric_cuttings', 0);
        $this->assertSame('100.000000', app(StockLedger::class)->onHand($data['source_stock_position_id']));
    }

    public function test_fabric_out_automatically_tracks_vendor_custody_without_another_warehouse(): void
    {
        $this->custody->update(['is_active' => false]);
        $before = Warehouse::count();
        $data = array_replace($this->outData(), ['contractor_location_id' => null]);
        $flow = app(FabricFlowService::class)->execute($this->admin->id, $data);
        $dispatch = ProcessingDispatch::findOrFail($flow->document_id);
        $location = $dispatch->lines->first()->contractor->location;

        $this->assertSame('contractor', $location->location_type);
        $this->assertSame($this->vendor->id, $location->contractor_vendor_party_role_id);
        $this->assertSame($before, Warehouse::count());
        $this->assertTrue($location->warehouse->is_active);
        $this->assertSame($this->source->warehouse_id, $location->warehouse_id);
        $this->assertSame($location->id, ProcessingDispatch::findOrFail($flow->document_id)->lines->first()->contractor->location->id);
        $this->assertSame($flow->id, app(FabricFlowService::class)->execute($this->admin->id, $data)->id);
        $this->assertSame($before, Warehouse::count());
    }

    public function test_partial_receipt_automatically_uses_output_and_preserves_remaining_custody(): void
    {
        $s = app(FabricFlowService::class);
        $out = $s->execute($this->admin->id, $this->outData());
        $in = $s->execute($this->admin->id, $this->inData($out));
        $line = ProcessingReceipt::findOrFail($in->document_id)->lines->first();
        $this->assertSame($line->step->output_item_id, $line->output->lot->item_id);
        $this->assertSame('40.000000', $this->processing->outstanding($line->dispatchLine));
        $this->assertSame('120.0000', $line->service_accrual_pkr);
        $this->assertSame('34', $in->details['component_count']);
        $this->get(route('processing.fabric.in', ['line' => $line->dispatchLine->id]))->assertOk()->assertSee('Directly to another vendor');
    }

    public function test_direct_handover_has_no_warehouse_movement_and_retains_cost_and_custody(): void
    {
        $s = app(FabricFlowService::class);
        $out = $s->execute($this->admin->id, $this->outData());
        $d = array_replace($this->inData($out), $this->nextVendor());
        $this->browserFixture('in', $this->get(route('processing.fabric.in', ['line' => $d['processing_dispatch_line_id']]))->assertOk());
        $in = $s->execute($this->admin->id, $d);
        $receipt = ProcessingReceipt::findOrFail($in->document_id)->lines->first();
        $next = ProcessingDispatch::findOrFail($in->onward_document_id)->lines->first();
        $ledger = app(StockLedger::class);
        $this->assertSame('40.000000', $this->processing->outstanding($receipt->dispatchLine));
        $this->assertSame('60.000000', $this->processing->outstanding($next));
        $this->assertSame('0.000000', $ledger->onHand($receipt->output_stock_position_id));
        $this->assertSame('60.000000', $ledger->onHand($next->contractor_stock_position_id));
        $this->assertSame($receipt->output_stock_position_id, $next->source_stock_position_id);
        $this->assertSame(0, StockMovement::whereIn('document_id', [$in->document_id, $in->onward_document_id])->whereHas('position.location', fn ($q) => $q->where('location_type', 'internal'))->count());
        $this->assertSame('1120.0000', bcadd((string) InventoryValueEntry::sum('amount_pkr'), '0', 4));
        $this->assertTrue($this->processing->custodyMatches($next));
        $count = StockMovement::count();
        $this->assertSame($in->id, $s->execute($this->admin->id, $d)->id);
        $this->assertSame($count, StockMovement::count());
        // The next vendor can return to a real warehouse and accrue only their own charge.
        $nextData = array_replace($this->inData($out), ['processing_dispatch_line_id' => $next->id, 'laat_reference' => 'PRESS-34']);
        $finished = $s->execute($this->admin->id, $nextData);
        $this->assertSame('180.0000', ProcessingReceipt::findOrFail($finished->document_id)->lines->first()->service_accrual_pkr);
        $this->assertSame('1300.0000', bcadd((string) InventoryValueEntry::sum('amount_pkr'), '0', 4));
    }

    public function test_invalid_next_agreed_rate_rolls_back_receipt_costs_and_derived_items(): void
    {
        $s = app(FabricFlowService::class);
        $out = $s->execute($this->admin->id, $this->outData());
        $next = $this->nextVendor();
        $next['next_agreed_unit_rate_pkr'] = '-1';
        $counts = [Document::count(), StockMovement::count(), Item::count(), ProcessingFabricFlow::count()];
        try {
            $s->execute($this->admin->id, array_replace($this->inData($out), $next));
            $this->fail('Invalid rate accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('next_agreed_unit_rate_pkr', $e->errors());
        }
        $this->assertSame($counts, [Document::count(), StockMovement::count(), Item::count(), ProcessingFabricFlow::count()]);
        $this->assertSame('100.000000', $this->processing->outstanding(ProcessingDispatch::findOrFail($out->document_id)->lines->first()));
        // Context resets even after failure: ordinary receipt cannot use contractor storage.
        $this->expectException(ValidationException::class);
        $s->execute($this->admin->id, array_replace($this->inData($out), ['receiving_location_id' => $this->custody->id]));
    }

    public function test_embroidery_bills_suit_count_independently_of_component_count(): void
    {
        $cap = VendorService::create(['vendor_party_role_id' => $this->vendor->id, 'processing_service_id' => ProcessingService::where('code', 'embroidery-suit')->value('id'), 'is_active' => true]);
        VendorServiceRate::create(['vendor_service_id' => $cap->id, 'billing_unit_id' => $cap->processingService->billing_unit_id, 'unit_rate' => '500', 'currency_code' => 'PKR', 'effective_from' => today()->startOfYear()->format('Y-m-d'), 'approved_by' => $this->admin->id, 'rate_reason' => 'Per suit embroidery agreement']);
        $s = app(FabricFlowService::class);
        $out = $s->execute($this->admin->id, array_replace($this->outData(), ['vendor_service_id' => $cap->id, 'agreed_unit_rate_pkr' => '500']));
        $in = $s->execute($this->admin->id, array_replace($this->inData($out), ['component_count' => '66', 'accepted_service_quantity' => '22']));
        $line = ProcessingReceipt::findOrFail($in->document_id)->lines->first();
        $this->assertSame('11000.0000', $line->service_accrual_pkr);
        $this->assertSame('60.000000', $line->output_quantity);
        $this->assertSame('66', $in->details['component_count']);
        $this->assertSame('SUIT', $line->step->billingUnit->code);
        $bill = $this->contractorBill($in->document, '22');
        $this->assertSame('11000.0000', $bill->journal->total_debit);
    }

    public function test_rejected_return_preserves_original_identity_without_charges(): void
    {
        $s = app(FabricFlowService::class);
        $out = $s->execute($this->admin->id, $this->outData());
        $in = $s->execute($this->admin->id, array_replace($this->inData($out), ['disposition' => 'rejected']));
        $line = ProcessingReceipt::findOrFail($in->document_id)->lines->first();
        $this->assertSame($this->item->id, $line->output->lot->item_id);
        $this->assertSame('0.0000', $line->service_accrual_pkr);
    }

    public function test_saved_entry_has_no_posting_effect_and_screens_render(): void
    {
        $s = app(FabricFlowService::class);
        $d = array_replace($this->outData(), ['intent' => 'save']);
        $count = Document::count();
        $flow = $s->execute($this->admin->id, $d);
        $this->assertSame($count, Document::count());
        foreach (['processing.fabric.out', 'processing.fabric.in'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('processing.overview'))->assertRedirect(route('processing.custody'));
        $this->browserFixture('out', $this->get(route('processing.fabric.out'))->assertOk());
        $this->get(route('processing.fabric.draft', $flow))->assertOk()->assertSee('Saved entry');
        $this->get(route('processing.dispatches.index'))->assertOk()
            ->assertSeeInOrder([route('processing.fabric.draft', $flow), $this->vendor->party->legal_name, $this->item->name, 'To send 100 M']);
        $this->get(route('processing.dispatches.index', ['status' => 'posted']))->assertOk()
            ->assertDontSee(route('processing.fabric.draft', $flow));
        $this->assertSame('posted', $s->execute($this->admin->id, array_replace($d, ['intent' => 'confirm']))->status);
    }

    public function test_unreleased_handover_and_overreceipt_are_rejected_atomically(): void
    {
        $s = app(FabricFlowService::class);
        $out = $s->execute($this->admin->id, $this->outData());
        $base = array_replace($this->inData($out), $this->nextVendor());
        $count = StockMovement::count();
        foreach ([['quality_status' => 'pending'], ['source_quantity' => '101', 'output_quantity' => '101']] as $bad) {
            try {
                $s->execute($this->admin->id, array_replace($base, $bad));
                $this->fail('Invalid handover accepted');
            } catch (ValidationException) {
                $this->assertSame($count, StockMovement::count());
            }
        }
    }

    public function test_wholesale_cannot_access_fabric_forms_or_post_and_closed_period_rolls_back(): void
    {
        $this->seed(SalesSetupSeeder::class);
        $d = $this->outData();
        $user = User::factory()->create();
        $role = AccessRole::where('code', 'wholesale')->firstOrFail();
        $user->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);
        $this->actingAs($user)->get(route('processing.fabric.out'))->assertForbidden();
        $this->post(route('processing.fabric.store'), $d)->assertForbidden();
        $this->actingAs($this->admin);
        AccountingPeriod::query()->update(['status' => 'closed', 'closed_by' => $this->admin->id, 'closed_at' => now()]);
        $before = [Document::count(), Item::count(), ProcessingFabricFlow::count()];
        try {
            app(FabricFlowService::class)->execute($this->admin->id, $d);
            $this->fail('Closed period accepted');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('open', $e->getMessage());
        }
        $this->assertSame($before, [Document::count(), Item::count(), ProcessingFabricFlow::count()]);
    }

    public function test_fabric_http_save_and_confirm_and_pdf_include_recorded_details(): void
    {
        $d = array_replace($this->outData(), ['intent' => 'save', 'normal_loss_percent' => '0']);
        $this->post(route('processing.fabric.store'), $d)->assertRedirect();
        $flow = ProcessingFabricFlow::firstOrFail();
        $this->post(route('processing.fabric.store'), array_replace($d, ['intent' => 'confirm']))->assertRedirect();
        $flow->refresh();
        $this->get(route('processing.print', $flow->document_id))->assertOk()->assertSee('Lawn')->assertSee('Blue');
        $this->get(route('processing.pdf', $flow->document_id))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_partial_tracked_roll_and_wrong_vendor_service_are_rejected(): void
    {
        $this->item->update(['track_rolls' => true]);
        $position = $this->position($this->opening('100', '10', true, null, ['roll_number' => 'FULL-ROLL']));
        $base = ['kind' => 'out', 'intent' => 'confirm', 'request_key' => (string) Str::uuid(), 'document_date' => $this->date, 'vendor_party_role_id' => $this->vendor->id, 'vendor_service_id' => $this->capability->id, 'source_stock_position_id' => $position, 'quantity' => '50', 'contractor_location_id' => $this->custody->id, 'fabric_type' => 'Lawn', 'color' => 'Blue'];
        $before = StockMovement::count();
        foreach ([$base, array_replace($base, ['quantity' => '100', 'vendor_service_id' => $this->nextVendor()['next_vendor_service_id']])] as $bad) {
            try {
                app(FabricFlowService::class)->execute($this->admin->id, $bad);
                $this->fail('Invalid source accepted');
            } catch (ValidationException) {
                $this->assertSame($before, StockMovement::count());
            }
        }
    }
}
