<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AccessRole;
use App\Models\Permission;
use App\Models\Warehouse;
use App\Modules\Identity\Http\Requests\UpdateRoleWarehousesRequest;
use App\Modules\Identity\Services\AccessRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermissionsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()->hasPermissionTo('identity.permissions.view'), 403);

        $canManage = $request->user()->hasRole('super-admin') && $request->user()->can('create', AccessRole::class);
        $roles = $canManage ? AccessRole::orderBy('name')->get() : collect();
        $role = $roles->firstWhere('id', $request->integer('role')) ?? $roles->firstWhere('code', '!=', 'super-admin') ?? $roles->first();

        return view('module.identity::permissions.index', [
            'permissions' => Permission::query()->withCount('roles')->orderBy('module_code')->orderBy('code')->get()->groupBy('module_code'),
            'roles' => $roles,
            'role' => $role,
            'warehouseChoices' => $role ? Warehouse::orderBy('name')->get() : null,
        ]);
    }

    public function updateWarehouses(UpdateRoleWarehousesRequest $request, AccessRole $role, AccessRoleService $service): RedirectResponse
    {
        $service->updateWarehouses($role, $request->validated(), $request->user());

        return to_route('identity.permissions.index', ['role' => $role->id])->with('status', 'Warehouse permissions saved.');
    }
}
