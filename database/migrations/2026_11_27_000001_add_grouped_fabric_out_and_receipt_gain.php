<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('processing_route_steps', function (Blueprint $table) {
            $table->boolean('independent_input')->default(false)->after('step_number');
        });
        Schema::table('processing_job_steps', function (Blueprint $table) {
            $table->boolean('independent_input')->default(false)->after('line_no');
        });
        Schema::table('processing_receipt_lines', function (Blueprint $table) {
            $table->decimal('gain_quantity', 20, 6)->default(0)->after('source_quantity');
        });

        $existingCheck = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'processing_receipt_lines')
            ->where('CONSTRAINT_NAME', 'chk_p8_b2e03d0b142bcfb8')
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->exists();
        if ($existingCheck) {
            $maria = str_contains(strtolower(DB::selectOne('SELECT VERSION() AS v')->v), 'mariadb');
            DB::statement('ALTER TABLE processing_receipt_lines DROP '.($maria ? 'CONSTRAINT' : 'CHECK').' chk_p8_b2e03d0b142bcfb8');
        }
        DB::statement("ALTER TABLE processing_receipt_lines ADD CONSTRAINT chk_p8_b2e03d0b142bcfb8 CHECK (line_no>0 AND disposition IN ('accepted','rejected') AND source_stock_position_id<>output_stock_position_id AND source_quantity>0 AND gain_quantity>=0 AND output_quantity>0 AND output_source_equivalent_quantity>0 AND normal_loss_quantity>=0 AND abnormal_loss_quantity>=0 AND accepted_service_quantity>=0 AND service_accrual_pkr>=0 AND abnormal_loss_cost_pkr>=0 AND source_quantity+gain_quantity=output_source_equivalent_quantity+normal_loss_quantity+abnormal_loss_quantity AND ((abnormal_loss_quantity=0 AND abnormal_loss_account_id IS NULL) OR (abnormal_loss_quantity>0 AND abnormal_loss_account_id IS NOT NULL)) AND (disposition='accepted' OR (gain_quantity=0 AND normal_loss_quantity=0 AND abnormal_loss_quantity=0 AND accepted_service_quantity=0 AND service_accrual_pkr=0 AND source_quantity=output_quantity)))");
    }

    public function down(): void
    {
        throw new LogicException('Forward-only processing history migration; restore an approved backup instead.');
    }
};
