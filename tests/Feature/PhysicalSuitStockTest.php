<?php

namespace Tests\Feature;

use App\Models\AccessRole;
use App\Models\BillOfMaterial;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Document;
use App\Models\Item;
use App\Models\ManufacturingBatch;
use App\Models\Permission;
use App\Models\StockLot;
use App\Models\StockMovement;
use App\Models\User;
use App\Modules\Accounting\Services\FinanceReports;
use App\Modules\Core\Services\CompanyBranding;
use App\Modules\Core\Services\TransactionDocumentRenderer;
use App\Modules\Inventory\Services\InventoryGuard;
use App\Modules\Inventory\Services\InventoryInquiry;
use App\Modules\Inventory\Services\PhysicalSuitStock;
use App\Modules\Inventory\Services\StockLedger;
use App\Modules\Sales\Services\SalesWorkspace;
use Database\Seeders\SalesSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\ProductionFixtures;
use Tests\TestCase;

class PhysicalSuitStockTest extends TestCase
{
    use ProductionFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->productionFixtures();
    }

    private function data(): array
    {
        return ['request_key' => (string) Str::uuid(), 'source' => 'opening', 'document_date' => $this->date, 'product_variant_id' => $this->variant->id, 'quantity' => '20', 'warehouse_location_id' => $this->destination->id, 'batch_number' => 'READY-001', 'volume_reference' => 'VOL-12', 'quality_status' => 'released', 'remarks' => 'Verified physical count and cost evidence.', 'reference' => 'Signed opening schedule', 'unit_cost' => '250'];
    }

    public function test_opening_suits_post_once_with_cost_and_render_stock(): void
    {
        $d = $this->data();
        $service = app(PhysicalSuitStock::class);
        $doc = $service->confirm($this->admin->id, $d);
        $this->assertSame($doc->id, $service->confirm($this->admin->id, $d)->id);
        $this->assertSame(1, StockMovement::count());
        $this->assertSame('VOL-12', StockLot::where('lot_number', 'READY-001')->value('external_lot_reference'));
        $this->get(route('physical-stock.index'))->assertOk()->assertSee('5000.0000')
            ->assertDontSee('Batch / Vol reference')->assertDontSee('READY-001')->assertDontSee('VOL-12');
        $this->get(route('physical-stock.create'))->assertOk()->assertSee('Add ready suits');
        $this->get(route('physical-stock.fabric'))->assertOk();
        $this->assertSame('0.0000', app(FinanceReports::class)->integrity($this->date)['inventory_difference']);
        $d['quantity'] = '21';
        $this->expectException(ValidationException::class);
        $service->confirm($this->admin->id, $d);
    }

    public function test_zero_on_hand_suits_are_excluded_before_pagination(): void
    {
        $doc = app(PhysicalSuitStock::class)->confirm($this->admin->id, $this->data());
        $this->inventory->reverse($this->admin->id, $doc->id, $this->date, 'Correct opening count', (string) Str::uuid());
        $this->get(route('physical-stock.index'))->assertOk()
            ->assertViewHas('positions', fn ($positions) => $positions->total() === 0)
            ->assertSeeText('No stock records match this selection.');
    }

    public function test_availability_pdf_uses_released_unreserved_suit_stock_and_warehouse_access(): void
    {
        $service = app(PhysicalSuitStock::class);
        $data = $this->data();
        $first = $service->confirm($this->admin->id, $data);
        foreach ([
            ['batch_number' => 'READY-002', 'quantity' => '5'],
            ['batch_number' => 'READY-PENDING', 'quality_status' => 'pending'],
            ['batch_number' => 'READY-EXPIRED'],
            ['batch_number' => 'READY-OTHER', 'warehouse_location_id' => $this->source->id],
        ] as $overrides) {
            $service->confirm($this->admin->id, $overrides + ['request_key' => (string) Str::uuid()] + $data);
        }
        StockLot::where('lot_number', 'READY-EXPIRED')->firstOrFail()->update(['expires_on' => now()->subDays(2)->toDateString()]);
        $transfer = $this->transfer($this->position($first), '20', $this->source->id);
        $this->inventory->reserve($this->admin->id, $transfer->id, $transfer->lock_version);

        $viewer = User::factory()->create();
        $role = AccessRole::create(['code' => 'ready-stock-report-reader', 'name' => 'Ready stock report reader', 'is_active' => true]);
        $role->permissions()->attach(Permission::where('code', 'inventory.view')->value('id'));
        $viewer->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);
        $viewer->warehouses()->attach($this->destination->warehouse_id);
        $this->actingAs($viewer);

        $inquiry = app(InventoryInquiry::class);
        $row = $inquiry->readySuitAvailability(['q' => $this->variant->item->sku], $this->date)->sole();
        $this->assertSame('25.000000', $row['onHand']);
        $this->assertSame('20.000000', $row['reserved']);
        $this->assertSame('5.000000', $row['available']);
        $this->assertTrue($inquiry->readySuitAvailability(['warehouse_id' => $this->source->warehouse_id], $this->date)->isEmpty());
        $this->assertTrue($inquiry->readySuitAvailability(['quality_status' => 'pending'], $this->date)->isEmpty());

        $this->get(route('physical-stock.index'))->assertOk()->assertSee('Download stock PDF')->assertSee('Print stock report')
            ->assertSee('formaction="'.route('physical-stock.availability.print').'" formtarget="_blank"', false);
        $filename = 'ready-suit-availability-'.InventoryGuard::businessDate().'.pdf';
        $filters = ['q' => $this->variant->item->sku, 'warehouse_id' => $this->destination->warehouse_id];
        $pdf = $this->get(route('physical-stock.availability.pdf', $filters))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload($filename);
        $this->assertSame(1, preg_match_all('~/Type /Page\b~', $pdf->getContent()));
        $preview = $this->get(route('physical-stock.availability.print', $filters))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="'.$filename.'"');
        $this->assertSame(1, preg_match_all('~/Type /Page\b~', $preview->getContent()));
        $this->actingAs(User::factory()->create())->get(route('physical-stock.availability.pdf'))->assertForbidden();
        $this->get(route('physical-stock.availability.print'))->assertForbidden();
    }

    public function test_availability_pdf_fits_short_reports_and_paginates_long_reports(): void
    {
        $company = Company::findOrFail(1);
        $company->update([
            'legal_name' => 'Sample Textile Company',
            'address_text' => 'Warehouse 17, Industrial Estate, Main Road, Faisalabad, Pakistan',
            'email' => 'office@example.com',
        ]);
        CompanySetting::updateOrCreate(['setting_key' => 'company.invoice_contacts'], [
            'value_json' => ['contacts' => [
                ['name' => 'Main office', 'number' => '0300-1234567'],
                ['name' => 'Dispatch office', 'number' => '0300-7654321'],
            ]],
            'updated_by' => $this->admin->id,
        ]);
        $renderer = app(TransactionDocumentRenderer::class);
        $profile = [
            'company' => $company,
            'asOf' => now($company->timezone),
            'logo' => app(CompanyBranding::class)->documentLogo(),
            'companyContacts' => $renderer->companyContacts(),
        ];

        foreach ([9 => 1, 54 => 4] as $rowCount => $pageCount) {
            $rows = collect(range(1, $rowCount))->map(fn ($line) => [
                'sku' => sprintf('READY-%03d/WHITE-ROSE/THREE-PIECE', $line),
                'name' => 'Printed embroidered lawn three-piece suit with embroidered front and patterned dupatta',
                'warehouse' => $line <= 8 ? 'Main Warehouse' : 'Finished Goods Warehouse',
                'onHand' => '120.000000', 'reserved' => '4.000000', 'available' => '116.000000',
            ]);
            $html = view('module.inventory::stock-availability-pdf', $profile + [
                'rows' => $rows, 'total' => bcmul('116', (string) $rowCount, 6),
            ])->render();
            $pdf = $renderer->pdf($html, 'ready-suits.pdf')->getContent();
            if (getenv('READY_SUIT_PDF_FIXTURES')) {
                $directory = storage_path('framework/testing/ready-suit-pdf');
                if (! is_dir($directory)) {
                    mkdir($directory, 0775, true);
                }
                file_put_contents($directory.'/ready-suits-'.$rowCount.'.pdf', $pdf);
            }
            $this->assertSame($pageCount, preg_match_all('~/Type /Page\b~', $pdf));
        }
    }

    public function test_conversion_consumes_material_and_preserves_value(): void
    {
        $position = $this->position($this->opening('200', '10'));
        $item = Item::factory()->finished()->create(['name' => 'Unstitched lawn suit']);
        $d = $this->data();
        $d['source'] = 'made';
        $d['item_id'] = $item->id;
        unset($d['reference'], $d['unit_cost'], $d['product_variant_id'], $d['remarks'], $d['batch_number']);
        $d['materials'] = [['stock_position_id' => $position, 'quantity' => '120']];
        $service = app(PhysicalSuitStock::class);
        $doc = $service->confirm($this->admin->id, $d);
        $this->assertSame('posted', $doc->status);
        $this->assertStringStartsWith('RS-', StockLot::where('origin_document_id', $doc->id)->sole()->lot_number);
        $this->assertSame('80.000000', app(StockLedger::class)->onHand($position));
        $this->assertSame(3, StockMovement::count());
        $this->assertSame($doc->id, $service->confirm($this->admin->id, $d + ['remarks' => null])->id);
        $this->assertDatabaseHas('production_reports', ['document_id' => $doc->id, 'report_note' => null]);
        $variant = $item->variant()->sole();
        $this->assertNull($variant->design_id);
        $this->assertNull($variant->color_id);
        $this->assertNull($variant->configuration_code);
        $this->assertNull($variant->piece_count);
        $batch = ManufacturingBatch::whereHas('bom', fn ($query) => $query->where('product_variant_id', $variant->id))->sole();
        $this->get(route('physical-stock.index'))->assertOk()->assertSee($item->name)->assertSee('1200.0000');
        $this->get(route('production.boms'))->assertOk()->assertSee($item->name);
        $this->get(route('production.show', $batch->document_id))->assertOk()->assertSee($item->name);
        $this->get(route('production.print', $batch->document_id))->assertOk()->assertSee($item->name);
        $this->get(route('finished-goods.batches'))->assertOk()->assertSee($item->name);
        $this->get(route('catalog.index', ['master' => 'variants']))->assertOk()->assertDontSee($item->sku);
        $this->assertSame($item->id, app(SalesWorkspace::class)->items($item->sku)->sole()['id']);
        $this->assertSame('0.0000', app(FinanceReports::class)->integrity($this->date)['inventory_difference']);
    }

    public function test_opening_posts_once_with_optional_fields_blank(): void
    {
        $data = array_replace($this->data(), ['batch_number' => '', 'reference' => '', 'unit_cost' => '', 'remarks' => '']);

        $this->post(route('physical-stock.store'), $data)->assertRedirect(route('physical-stock.index'))->assertSessionHasNoErrors();
        unset($data['batch_number'], $data['reference'], $data['unit_cost'], $data['remarks']);
        $this->post(route('physical-stock.store'), $data)->assertRedirect(route('physical-stock.index'))->assertSessionHasNoErrors();

        $lot = StockLot::sole();
        $movement = StockMovement::sole();
        $this->assertStringStartsWith('RS-', $lot->lot_number);
        $this->assertSame('20.000000', $movement->quantity_delta);
        $this->assertDatabaseHas('inventory_adjustments', ['document_id' => $lot->origin_document_id, 'reference' => null]);
        $this->assertDatabaseHas('inventory_adjustment_lines', ['document_id' => $lot->origin_document_id, 'positive_unit_cost_pkr' => '0.00000000']);
        $this->assertDatabaseMissing('journal_entries', ['document_id' => $lot->origin_document_id]);
    }

    public function test_multiple_opening_lines_post_individual_costs_and_retry_as_a_group(): void
    {
        $other = Item::factory()->finished()->create();
        $data = $this->lineSubmission('opening', [
            ['item_id' => $this->variant->item_id, 'quantity' => '20', 'unit_cost' => '250', 'batch_number' => 'MULTI-01'],
            ['item_id' => $other->id, 'quantity' => '3', 'unit_cost' => '150', 'batch_number' => 'MULTI-02', 'quality_status' => 'held'],
        ]);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->post(route('physical-stock.store'), $data)->assertRedirect(route('physical-stock.index'))
                ->assertSessionHasNoErrors()->assertSessionHas('status', 'Physical suit stock confirmed for 2 lines. Stock and cost history updated.');
        }
        $this->assertSame(2, StockMovement::count());
        $this->assertDatabaseHas('stock_lots', ['item_id' => $other->id, 'lot_number' => 'MULTI-02', 'quality_status' => 'held']);
        $this->get(route('physical-stock.index'))->assertOk()->assertSee('5000.0000')->assertSee('450.0000');
        $this->assertSame('0.0000', app(FinanceReports::class)->integrity($this->date)['inventory_difference']);

        array_pop($data['lines']);
        $this->post(route('physical-stock.store'), $data)->assertSessionHasErrors('lines.0.inventory');
        $this->assertSame(2, StockMovement::count());
    }

    public function test_new_suit_lines_share_available_material_and_roll_back_on_later_failure(): void
    {
        $position = $this->position($this->opening('200', '10'));
        $items = Item::factory()->finished()->count(2)->create();
        $data = $this->lineSubmission('made', $items->map(fn (Item $item) => [
            'item_id' => $item->id,
            'quantity' => '20',
            'materials' => [['stock_position_id' => $position, 'quantity' => '120']],
        ])->all());
        $documents = Document::count();
        $recipes = BillOfMaterial::count();

        $this->from(route('physical-stock.create'))->post(route('physical-stock.store'), $data)
            ->assertRedirect(route('physical-stock.create'))->assertSessionHasErrors();
        $errors = session('errors')->getBag('default')->getMessages();
        $this->assertStringStartsWith('lines.1.', array_key_first($errors), json_encode($errors));
        $this->get(route('physical-stock.create'))->assertOk()
            ->assertViewHas('lines', fn ($lines) => $lines->pluck('item_id')->all() === $items->modelKeys());
        $this->assertSame($documents, Document::count());
        $this->assertSame($recipes, BillOfMaterial::count());
        $this->assertFalse($items[0]->variant()->exists());
        $this->assertSame('200.000000', app(StockLedger::class)->onHand($position));

        $data['lines'][1]['materials'][0]['quantity'] = '50';
        $this->post(route('physical-stock.store'), $data)->assertRedirect(route('physical-stock.index'))->assertSessionHasNoErrors();
        $this->assertSame('30.000000', app(StockLedger::class)->onHand($position));
        $this->assertSame($recipes + 2, BillOfMaterial::count());
        $this->assertSame(5, StockMovement::count());
    }

    private function lineSubmission(string $source, array $lines): array
    {
        return [
            'request_key' => (string) Str::uuid(),
            'source' => $source,
            'document_date' => $this->date,
            'lines' => array_map(fn ($line) => $line + [
                'warehouse_location_id' => $this->destination->id,
                'quality_status' => 'released',
            ], $lines),
        ];
    }

    public function test_insufficient_material_rolls_back_all_created_records(): void
    {
        $position = $this->position($this->opening('10', '10'));
        $item = Item::factory()->finished()->create();
        $d = $this->data();
        $d['source'] = 'made';
        $d['item_id'] = $item->id;
        unset($d['product_variant_id']);
        $d['materials'] = [['stock_position_id' => $position, 'quantity' => '120']];
        $before = Document::count();
        $recipes = BillOfMaterial::count();
        try {
            app(PhysicalSuitStock::class)->confirm($this->admin->id, $d);
            $this->fail('Expected stock rejection');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('available', $e->getMessage());
        }
        $this->assertSame($before, Document::count());
        $this->assertSame($recipes, BillOfMaterial::count());
        $this->assertSame(1, StockMovement::count());
        $this->assertFalse($item->variant()->exists());
    }

    public function test_rejected_ready_suits_can_be_recorded_without_inspection_notes(): void
    {
        $position = $this->position($this->opening('200', '10'));
        $data = array_replace($this->data(), [
            'source' => 'made',
            'quality_status' => 'rejected',
            'remarks' => '',
            'materials' => [['stock_position_id' => $position, 'quantity' => '120']],
        ]);

        $this->post(route('physical-stock.store'), $data)->assertRedirect(route('physical-stock.index'))->assertSessionHasNoErrors();
        $lot = StockLot::where('lot_number', $data['batch_number'])->sole();
        $this->assertSame('rejected', $lot->quality_status);
        $this->assertDatabaseHas('production_reports', [
            'document_id' => $lot->origin_document_id,
            'report_note' => 'Ready Suit stock entered with rejected quality.',
        ]);
    }

    public function test_popup_saves_finished_textile_item_then_opening_posts_against_that_item(): void
    {
        $category = $this->variant->item->category;
        $payload = ['sku' => 'SUIT-POPUP', 'name' => 'Lawn suit', 'category_id' => $category->id];
        $this->get(route('physical-stock.create'))->assertOk()
            ->assertSee('New item')->assertSeeText('Source / inspection notes (optional)')
            ->assertSeeInOrder(['Stock source', 'Item and quantity', 'Finished textile item', 'Search and choose an item', 'Quality and traceability', 'Opening stock details', 'Add line'], false)
            ->assertSee('list="ready-suit-item-options"', false)
            ->assertDontSee('Search stock source')->assertDontSee('Search warehouses')->assertDontSee('Search quality statuses')
            ->assertSee("field(index, 'item_id')", false)->assertDontSee('name="product_variant_id"', false);
        $response = $this->postJson(route('physical-stock.items.store'), $payload + ['item_type' => 'service'])
            ->assertCreated()->assertJsonPath('label', 'SUIT-POPUP / Lawn suit / '.$category->name);
        $item = Item::findOrFail($response->json('id'));
        $this->assertSame('finished', $item->item_type);
        $this->assertSame('SUIT', $item->baseUnit->code);
        $this->assertFalse($item->variant()->exists());
        $this->assertSame(0, StockMovement::count());
        $this->postJson(route('physical-stock.items.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('sku');
        $this->get(route('physical-stock.create', ['item' => $item->id]))->assertOk()
            ->assertViewHas('lines', fn ($lines) => $lines[0]['item_id'] === $item->id && $lines[0]['itemLabel'] === $item->readySuitLabel())
            ->assertSee('value="'.e($item->readySuitLabel()).'"', false);

        $data = $this->data();
        unset($data['product_variant_id'], $data['remarks']);
        $this->post(route('physical-stock.store'), $data + ['item_id' => $this->item->id])->assertSessionHasErrors('item_id');
        $this->post(route('physical-stock.store'), $data + ['item_id' => $item->id, 'remarks' => ''])
            ->assertRedirect(route('physical-stock.index'))->assertSessionHasNoErrors();
        $lot = StockLot::where('lot_number', $data['batch_number'])->sole();
        $this->assertSame($item->id, $lot->item_id);
        $this->assertDatabaseHas('inventory_adjustments', [
            'document_id' => $lot->origin_document_id,
            'explanation' => 'Opening schedule reference: '.$data['reference'],
        ]);
        $this->assertSame($item->id, app(SalesWorkspace::class)->items($item->sku)->sole()['id']);
    }

    public function test_inventory_operator_without_catalog_access_can_select_but_cannot_create_items(): void
    {
        $operator = User::factory()->create();
        $role = AccessRole::create(['code' => 'suit-stock-operator', 'name' => 'Suit stock operator', 'is_active' => true]);
        $role->permissions()->attach(Permission::whereIn('code', ['inventory.view', 'inventory.manage'])->pluck('id'));
        $operator->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);

        $this->actingAs($operator)->get(route('physical-stock.create'))->assertOk()->assertSee($this->variant->item->sku)
            ->assertDontSee('New item');
        $this->postJson(route('physical-stock.items.store'), [])->assertForbidden();
    }

    public function test_wholesale_cannot_create_physical_stock(): void
    {
        $this->seed(SalesSetupSeeder::class);
        $user = User::factory()->create();
        $role = AccessRole::where('code', 'wholesale')->firstOrFail();
        $user->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);
        $this->actingAs($user)->get(route('physical-stock.create'))->assertForbidden();
        $this->post(route('physical-stock.store'), $this->data())->assertForbidden();
        $this->assertSame(0, StockMovement::count());
    }

    public function test_sidebar_dropdown_shows_physical_stock_actions_and_current_page(): void
    {
        $response = $this->get(route('physical-stock.fabric'))->assertOk();
        $response->assertSee('physical-stock-sidebar-links')
            ->assertSee('open: true', false)
            ->assertSee(route('physical-stock.index'))
            ->assertSee(route('physical-stock.create'))
            ->assertSee(route('inventory.documents.create', ['kind' => 'transfer']))
            ->assertSee(route('inventory.documents.create', ['kind' => 'adjustment']))
            ->assertSee(route('inventory.movements'))
            ->assertSee(route('finished-goods.inventory'))
            ->assertSee(route('sales.overview'));
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('physical-stock.fabric'), '/').'"\s+aria-current="page"/', $response->getContent());
    }

    public function test_sidebar_respects_view_only_and_no_inventory_permissions(): void
    {
        $viewer = User::factory()->create();
        $role = AccessRole::create(['code' => 'stock-viewer', 'name' => 'Stock viewer', 'is_active' => true]);
        $role->permissions()->attach(Permission::where('code', 'inventory.view')->value('id'));
        $viewer->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);

        $this->actingAs($viewer)->get(route('physical-stock.index'))->assertOk()
            ->assertSee('physical-stock-sidebar-links')
            ->assertSee(route('physical-stock.fabric'))
            ->assertDontSee(route('physical-stock.create'))
            ->assertDontSee(route('inventory.documents.create', ['kind' => 'transfer']))
            ->assertDontSee(route('finished-goods.inventory'))
            ->assertDontSee(route('sales.overview'));
        $this->get(route('physical-stock.create'))->assertForbidden();

        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
            ->assertDontSee('physical-stock-sidebar-links');
    }

    public function test_http_confirmation_then_same_batch_under_another_key_is_rejected(): void
    {
        $d = $this->data();
        $this->post(route('physical-stock.store'), $d)->assertRedirect(route('physical-stock.index'));
        $this->post(route('physical-stock.store'), $d)->assertRedirect(route('physical-stock.index'));
        $d['request_key'] = (string) Str::uuid();
        $this->post(route('physical-stock.store'), $d)->assertSessionHasErrors();
        $this->assertSame(1, StockMovement::count());
    }

    public function test_non_whole_suit_count_and_held_material_cannot_create_output(): void
    {
        $d = $this->data();
        $d['quantity'] = '2.5';
        $this->post(route('physical-stock.store'), $d)->assertSessionHasErrors('quantity');
        $position = $this->position($this->opening('200', '10', true, null, ['quality_status' => 'held']));
        $d = $this->data();
        $d['source'] = 'made';
        $d['materials'] = [['stock_position_id' => $position, 'quantity' => '120']];
        $this->post(route('physical-stock.store'), $d)->assertSessionHasErrors();
        $this->assertFalse(StockLot::where('lot_number', 'READY-001')->exists());
        $this->assertSame(1, StockMovement::count());
    }
}
