<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_user', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->primary(['user_id', 'warehouse_id']);
        });

        DB::transaction(function (): void {
            DB::table('warehouse_user')->insertUsing(['user_id', 'warehouse_id'],
                DB::table('users')->crossJoin('warehouses')->select('users.id', 'warehouses.id'));

            $permissions = [
                'view' => ['View employees, attendance and leave.', 'View payroll runs and salary amounts.'],
                'manage' => ['Manage employee records, attendance and leave requests.', 'Prepare payroll drafts and update employee pay settings.'],
                'approve' => ['Approve or reject leave requests.', 'Approve or reverse payroll payments with the corresponding Finance permission.'],
            ];
            foreach ($permissions as $action => [$hr, $payroll]) {
                DB::table('permissions')->where('code', 'hr-payroll.'.$action)->update(['description' => $hr, 'updated_at' => now()]);
                $id = DB::table('permissions')->insertGetId([
                    'code' => 'hr-payroll.payroll.'.$action, 'module_code' => 'payroll', 'description' => $payroll,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('role_permissions')->insertUsing(['access_role_id', 'permission_id'],
                    DB::table('access_roles')->select('access_roles.id')->selectRaw('? as permission_id', [$id])
                        ->where('code', 'super-admin')
                        ->orWhereExists(fn ($query) => $query->selectRaw('1')->from('role_permissions as grants')
                            ->join('permissions', 'permissions.id', '=', 'grants.permission_id')
                            ->whereColumn('grants.access_role_id', 'access_roles.id')->where('permissions.code', 'hr-payroll.'.$action)));
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Warehouse assignments and payroll grants must be preserved. Use a forward migration.');
    }
};
