<?php

namespace Tests\Feature;

use App\Models\AccessRole;
use App\Models\Permission;
use App\Models\StockPosition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\SalesFixtures;
use Tests\TestCase;

class WarehouseAndPayrollPermissionsTest extends TestCase
{
    use RefreshDatabase, SalesFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->salesFixtures();
    }

    public function test_user_assignment_limits_stock_reports_sales_picker_and_forged_posts(): void
    {
        $operator = $this->operator(['inventory.view', 'sales.documents.view', 'sales.documents.manage', 'sales.documents.confirm']);
        $finishedWarehouse = StockPosition::findOrFail($this->sellPosition)->location->warehouse_id;
        $sourceWarehouse = $this->source->warehouse_id;
        $order = $this->salesOrder('10');
        $raw = $this->opening('10', '1', lot: 'WAREHOUSE-RESTRICTED-RAW');
        $finished = StockPosition::with('lot')->findOrFail($this->sellPosition);
        $this->get(route('identity.users.edit', $operator))->assertOk()->assertSee('Warehouse access')->assertSee('warehouse_ids[]', false);

        $payload = ['name' => $operator->name, 'email' => $operator->email, 'is_active' => 1,
            'role_ids' => $operator->accessRoles->modelKeys(), 'warehouse_access' => 1, 'warehouse_ids' => [$sourceWarehouse]];
        $this->put(route('identity.users.update', $operator), $payload)->assertRedirect();
        $this->assertDatabaseHas('warehouse_user', ['user_id' => $operator->id, 'warehouse_id' => $sourceWarehouse]);
        $this->actingAs($operator)->get(route('inventory.index'))->assertOk()->assertSee('WAREHOUSE-RESTRICTED-RAW')->assertDontSee($finished->lot->lot_number);
        $this->get(route('inventory.index', ['warehouse_id' => $finishedWarehouse]))->assertOk()->assertDontSee($finished->lot->lot_number);
        $this->get(route('inventory.movements'))->assertOk()->assertDontSee($finished->lot->lot_number);
        $this->get(route('inventory.documents.show', $raw))->assertOk();
        $this->get(route('sales.availability'))->assertOk()->assertDontSee($finished->lot->lot_number);
        $this->get(route('sales.create', ['kind' => 'dispatch', 'direct' => 1, 'customer' => $this->customer->id]))
            ->assertOk()->assertDontSee($finished->lot->lot_number);
        $before = $finished->balance->on_hand_quantity;
        $this->postJson(route('sales.store'), $this->dispatchData($order, '2') + ['intent' => 'confirm'])->assertForbidden();
        $this->assertSame($before, $finished->balance()->firstOrFail()->on_hand_quantity);

        $this->actingAs($this->admin)->put(route('identity.users.update', $operator), array_replace($payload, ['warehouse_ids' => [$finishedWarehouse]]))->assertRedirect();
        $this->actingAs($operator)->get(route('inventory.index'))->assertOk()->assertDontSee('WAREHOUSE-RESTRICTED-RAW')->assertSee($finished->lot->lot_number);
        $this->get(route('sales.availability'))->assertOk()->assertSee($finished->lot->lot_number);
        $response = $this->post(route('sales.store'), $this->dispatchData($order, '2') + ['intent' => 'confirm'])->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertSame(bcsub($before, '2', 6), $finished->balance()->firstOrFail()->on_hand_quantity);
        $this->actingAs($this->admin)->put(route('identity.users.update', $operator), array_diff_key($payload, ['warehouse_ids' => true]))->assertRedirect();
        $this->assertDatabaseMissing('warehouse_user', ['user_id' => $operator->id, 'warehouse_id' => $finishedWarehouse]);
        $this->actingAs($operator)->get($response->headers->get('Location'))->assertForbidden();
    }

    public function test_payroll_is_independent_and_role_checkboxes_control_each_action(): void
    {
        $hr = $this->operator(['hr-payroll.view', 'hr-payroll.manage']);
        $payroll = $this->operator(['hr-payroll.payroll.view']);
        $role = $hr->accessRoles->firstOrFail();
        $this->get(route('identity.roles.edit', $role))->assertOk()->assertSee('Human Resources')
            ->assertSee('View payroll')->assertSee('Manage payroll')->assertSee('Approve payroll');

        $id = DB::table('employees')->insertGetId([
            'employee_no' => 'TEST-HR-1', 'full_name' => 'Permission test employee',
            'joined_on' => $this->date, 'base_salary' => '99999.1234',
        ]);
        $this->actingAs($hr)->get(route('hr-payroll.index'))->assertOk();
        $this->get(route('hr-payroll.employees.edit', $id))->assertOk()->assertDontSee('99999.1234');
        $this->get(route('hr-payroll.payroll'))->assertForbidden();
        $this->actingAs($payroll)->get(route('hr-payroll.index'))->assertForbidden();
        $this->get(route('hr-payroll.payroll'))->assertOk()->assertDontSee('Prepare draft run');
        $this->postJson(route('hr-payroll.payroll.store'))->assertForbidden();
        $this->postJson(route('hr-payroll.payroll.pay', 1))->assertForbidden();
    }

    public function test_attendance_renders_for_hr_viewers_and_managers(): void
    {
        $viewer = $this->operator(['hr-payroll.view']);
        $manager = $this->operator(['hr-payroll.view', 'hr-payroll.manage']);
        $attendance = route('hr-payroll.attendance', ['date' => $this->date]);

        $this->actingAs($viewer)->get($attendance)->assertOk()
            ->assertSee('Entries for '.$this->date)->assertDontSee('Save attendance');
        $this->actingAs($manager)->get($attendance)->assertOk()
            ->assertSee('Entries for '.$this->date)->assertSee('Save attendance');
    }

    public function test_permissions_page_role_selection_overrides_legacy_user_warehouse_assignments(): void
    {
        $operator = $this->operator(['warehouses.view', 'inventory.view', 'sales.documents.view', 'sales.documents.manage', 'sales.documents.confirm']);
        $role = $operator->accessRoles->firstOrFail();
        $finished = StockPosition::with('lot', 'location.warehouse')->findOrFail($this->sellPosition);
        $allowed = $this->source->warehouse;
        $outside = $finished->location->warehouse;
        $operator->warehouses()->attach([$allowed->id, $outside->id]);
        $raw = $this->opening('10', '1', lot: 'ROLE-WAREHOUSE-LAWN');
        $order = $this->salesOrder('10');
        $permissions = route('identity.permissions.index', ['role' => $role->id]);
        $update = route('identity.permissions.warehouses.update', $role);

        $this->get($permissions)->assertOk()->assertSee('Warehouse permissions')->assertSee($allowed->name)->assertSee($outside->name);
        $this->get(route('identity.roles.edit', $role))->assertOk()->assertSee($allowed->name)->assertSee($outside->name);
        $this->put($update, ['warehouse_scope' => 'selected', 'warehouse_ids' => [$allowed->id]])->assertRedirect($permissions);
        $this->assertDatabaseHas('access_role_warehouse', ['access_role_id' => $role->id, 'warehouse_id' => $allowed->id]);
        $this->assertDatabaseCount('warehouse_user', 2);

        $this->actingAs($operator)->get(route('warehouses.index'))->assertOk()->assertSee($allowed->name)->assertDontSee($outside->name);
        $this->get(route('inventory.index'))->assertOk()->assertSee('ROLE-WAREHOUSE-LAWN')->assertDontSee($finished->lot->lot_number);
        $this->get(route('inventory.documents.show', $raw))->assertOk();
        $this->get(route('sales.availability'))->assertOk()->assertDontSee($finished->lot->lot_number);
        $this->postJson(route('sales.store'), $this->dispatchData($order, '2') + ['intent' => 'confirm'])->assertForbidden();
        $this->putJson($update, ['warehouse_scope' => 'user'])->assertForbidden();

        $this->actingAs($this->admin)->put($update, ['warehouse_scope' => 'selected'])->assertRedirect($permissions);
        $this->actingAs($operator)->get(route('inventory.index'))->assertOk()->assertDontSee('ROLE-WAREHOUSE-LAWN');
        $this->actingAs($this->admin)->get(route('warehouses.index'))->assertOk()->assertSee($allowed->name)->assertSee($outside->name);
    }

    private function operator(array $permissions): User
    {
        $role = AccessRole::create(['code' => 'scope-'.strtolower(Str::random(10)), 'name' => 'Scoped operator']);
        $role->permissions()->attach(Permission::whereIn('code', $permissions)->pluck('id'));
        $user = User::factory()->create();
        $user->accessRoles()->attach($role->id, ['assigned_by' => $this->admin->id]);

        return $user;
    }
}
