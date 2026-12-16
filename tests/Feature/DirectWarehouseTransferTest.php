<?php

namespace Tests\Feature;

use App\Models\AccessRole;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Document;
use App\Models\Permission;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockPosition;
use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Inventory\Services\StockLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\Support\InventoryFixtures;
use Tests\TestCase;

class DirectWarehouseTransferTest extends TestCase
{
    use InventoryFixtures, RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (config('database.connections.mysql.database') !== 'irfan_textile_phase3_test') {
            throw new \LogicException('Use the isolated test database.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->inventoryFixtures();
    }

    private function payload(int $position): array
    {
        return ['kind' => 'transfer', 'document_date' => $this->date, 'idempotency_key' => (string) Str::uuid(),
            'explanation' => 'Actual warehouse handover', 'lines' => [['source_stock_position_id' => $position,
                'destination_location_id' => $this->destination->id, 'quantity' => '20']]];
    }

    public function test_http_transfer_posts_immediately_and_exact_replay_does_not_move_stock_twice(): void
    {
        $this->destination->warehouse->update(['name' => 'Dispatch Warehouse']);
        $this->destination->update(['code' => 'MAIN']);
        $source = $this->position($this->opening(lot: 'TRANSFER-LOT-01', overrides: ['external_lot_reference' => 'VOL-TRANSFER-01']));
        $data = $this->payload($source);
        $this->get(route('inventory.documents.create', ['kind' => 'transfer']))->assertOk()
            ->assertSee('Confirm transfer')->assertDontSee('Save draft for review')
            ->assertSee('Search by SKU, item, lot, roll or warehouse')
            ->assertSee('#'.$source.' '.$this->item->sku.' / '.$this->item->name.' / TRANSFER-LOT-01 (VOL-TRANSFER-01) / Unrolled / Main Warehouse (M)');
        $this->post(route('inventory.documents.store'), $data)
            ->assertRedirectToRoute('inventory.documents.index')
            ->assertSessionHas('status', 'Warehouse transfer confirmed. Stock has moved.')
            ->assertSessionHasNoErrors();
        $transfer = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();
        $this->assertSame('posted', $transfer->status);
        $this->get(route('inventory.documents.index'))->assertOk()->assertSeeText($transfer->number);
        $this->get(route('inventory.documents.show', $transfer))->assertOk()
            ->assertSeeTextInOrder(['From warehouse', 'To warehouse', $this->item->sku, 'Main Warehouse', 'Dispatch Warehouse', '20 M'])
            ->assertDontSeeText('Batch / lot')->assertDontSee('TRANSFER-LOT-01')->assertDontSee('VOL-TRANSFER-01')
            ->assertDontSeeText('Gain PKR/unit')->assertDontSeeText('FIFO layer #');
        $this->get(route('inventory.documents.print', $transfer))->assertOk()
            ->assertSeeText(Company::findOrFail(1)->legal_name)
            ->assertSeeText($transfer->number)->assertSeeText('Warehouse Transfer')
            ->assertSeeTextInOrder(['Total quantity', '20 M', $this->item->sku, 'Main Warehouse', 'Dispatch Warehouse', '20 M'])
            ->assertSeeText('Actual warehouse handover')->assertDontSee('TRANSFER-LOT-01')
            ->assertDontSeeText('Reverse this posting')->assertDontSeeText('Document history');
        $pdf = $this->get(route('inventory.documents.pdf', $transfer))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')->assertDownload();
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertSame('80.000000', StockBalance::findOrFail($source)->on_hand_quantity);
        $this->assertSame('20.000000', $transfer->transfer->lines->first()->destination->balance->on_hand_quantity);
        $this->post(route('inventory.documents.store'), $data)
            ->assertRedirectToRoute('inventory.documents.index')->assertSessionHasNoErrors();
        $this->assertSame(2, StockMovement::where('document_id', $transfer->id)->count());
        $data['lines'][0]['quantity'] = '21';
        $this->post(route('inventory.documents.store'), $data)->assertSessionHasErrors();
        $this->assertSame('80.000000', StockBalance::findOrFail($source)->on_hand_quantity);
    }

    public function test_transfer_pdf_fits_eleven_lines_and_paginates_larger_transfers(): void
    {
        Company::findOrFail(1)->update([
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
        $this->destination->warehouse->update(['name' => 'Dispatch Warehouse']);
        $this->item->update(['name' => 'Printed embroidered winter collection 3pc 10 colours']);
        $source = $this->position($this->opening());

        foreach ([11 => 1, 22 => 2] as $lineCount => $pageCount) {
            $data = $this->payload($source);
            $data['external_reference'] = 'Dispatch reference WT-12345';
            $data['lines'] = array_fill(0, $lineCount, array_replace($data['lines'][0], ['quantity' => '1']));
            $this->post(route('inventory.documents.store'), $data)
                ->assertRedirectToRoute('inventory.documents.index')->assertSessionHasNoErrors();
            $transfer = Document::where('idempotency_key', $data['idempotency_key'])->firstOrFail();

            $this->get(route('inventory.documents.print', $transfer))->assertOk()
                ->assertSeeTextInOrder(['Sample Textile Company', 'Main office', 'Dispatch office', 'office@example.com', 'From warehouse']);
            $pdf = $this->get(route('inventory.documents.pdf', $transfer))->assertOk()->assertDownload();
            $this->assertSame($pageCount, preg_match_all('~/Type /Page\b~', $pdf->getContent()));
        }
    }

    public function test_post_failure_rolls_back_draft_positions_and_movements(): void
    {
        $source = $this->position($this->opening());
        $data = $this->payload($source);
        $positions = StockPosition::count();
        $ledger = Mockery::mock(StockLedger::class)->makePartial();
        $ledger->shouldReceive('validateRolls')->once()->andThrow(ValidationException::withMessages(['inventory' => 'Injected final posting failure']));
        $service = new InventoryService($ledger, app(AuditLogger::class));
        try {
            $service->confirmTransfer($this->admin->id, $data);
            $this->fail('Expected final posting failure.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Injected', $exception->getMessage());
        }
        $this->assertFalse(Document::where('idempotency_key', $data['idempotency_key'])->exists());
        $this->assertSame($positions, StockPosition::count());
        $this->assertSame(1, StockMovement::count());
        $this->assertSame('100.000000', StockBalance::findOrFail($source)->on_hand_quantity);
    }

    public function test_manage_permission_alone_cannot_confirm_a_transfer(): void
    {
        $source = $this->position($this->opening());
        $role = AccessRole::create(['code' => 'transfer-preparer', 'name' => 'Transfer preparer', 'is_active' => true]);
        $role->permissions()->attach(Permission::whereIn('code', ['inventory.view', 'inventory.manage'])->pluck('id'));
        $user = User::factory()->create();
        $user->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);
        $this->actingAs($user)->post(route('inventory.documents.store'), $this->payload($source))->assertForbidden();
        $this->get(route('inventory.documents.create', ['kind' => 'transfer']))->assertForbidden();
        $this->assertSame(1, Document::count());
    }

    public function test_existing_transfer_draft_can_be_confirmed_from_edit_form(): void
    {
        $batch = 'RS-'.strtoupper((string) Str::uuid());
        $source = $this->position($this->opening(lot: $batch));
        $data = $this->payload($source);
        $draft = $this->inventory->save($this->admin->id, $data);
        $this->get(route('inventory.documents.show', $draft))->assertOk()
            ->assertDontSeeText('Auto-generated batch')->assertDontSee($batch);
        $data['lock_version'] = $draft->lock_version;
        $this->put(route('inventory.documents.update', $draft), $data)
            ->assertRedirectToRoute('inventory.documents.index')->assertSessionHasNoErrors();
        $this->assertSame('posted', $draft->fresh()->status);
        $this->assertSame('80.000000', StockBalance::findOrFail($source)->on_hand_quantity);
    }
}
