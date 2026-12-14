<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $type = DB::table('document_types')->where('code', 'finance_money_transfer')->first();
            if ($type) {
                if ($type->prefix !== 'MT' || $type->module_code !== 'accounting') {
                    throw new LogicException('Resolve the conflicting Money Transfer document type before deployment.');
                }

                return;
            }

            DB::table('document_types')->insert([
                'code' => 'finance_money_transfer', 'name' => 'Money Transfer',
                'module_code' => 'accounting', 'prefix' => 'MT',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        throw new LogicException('Roll forward to preserve Money Transfer vouchers and journal history.');
    }
};
