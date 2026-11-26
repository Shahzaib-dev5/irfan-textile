<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('document_types')->where('code', 'finance_direct_vendor_bill')->orWhere('prefix', 'DVB')->exists()
            || DB::table('ledger_accounts')->where('code', '5122')->exists()
            || DB::table('posting_accounts')->where('purpose_code', 'direct_vendor_service_expense')->exists()) {
            throw new LogicException('Direct Vendor Bill document numbering or account 5122 is already in use.');
        }

        Schema::create('direct_vendor_bills', function (Blueprint $table): void {
            $table->foreignId('document_id')->primary()->constrained('documents')->restrictOnDelete();
            $table->foreignId('vendor_party_role_id')->constrained('party_roles')->restrictOnDelete();
            $table->string('reference', 100)->nullable();
            $table->date('due_on');
            $table->decimal('total_pkr', 20, 4);
            $table->unique(['vendor_party_role_id', 'reference'], 'uq_direct_vendor_reference');
        });
        Schema::create('direct_vendor_bill_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('direct_vendor_bills', 'document_id')->restrictOnDelete();
            $table->unsignedSmallInteger('line_no');
            $table->foreignId('processing_service_id')->constrained('processing_services')->restrictOnDelete();
            $table->string('service_name', 150);
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('unit_code', 20);
            $table->string('fabric_component', 100);
            $table->string('description', 500)->nullable();
            $table->decimal('quantity', 20, 6);
            $table->decimal('unit_price_pkr', 20, 8);
            $table->decimal('discount_pkr', 20, 4);
            $table->decimal('net_pkr', 20, 4);
            $table->unique(['document_id', 'line_no']);
        });
        DB::statement('ALTER TABLE direct_vendor_bills ADD CONSTRAINT chk_direct_vendor_bill_total CHECK (total_pkr > 0)');
        DB::statement('ALTER TABLE direct_vendor_bill_lines ADD CONSTRAINT chk_direct_vendor_line_amounts CHECK (line_no > 0 AND quantity > 0 AND unit_price_pkr > 0 AND discount_pkr >= 0 AND net_pkr >= 0 AND net_pkr = ROUND(quantity * unit_price_pkr, 4) - discount_pkr)');

        DB::transaction(function (): void {
            $time = ['created_at' => now(), 'updated_at' => now()];
            DB::table('document_types')->insert(['code' => 'finance_direct_vendor_bill', 'name' => 'Direct Vendor Bill', 'module_code' => 'accounting', 'prefix' => 'DVB'] + $time);
            $account = DB::table('ledger_accounts')->insertGetId(['code' => '5122', 'name' => 'Direct vendor services', 'account_type' => 'expense', 'normal_balance' => 'debit', 'control_type' => 'none'] + $time);
            DB::table('posting_accounts')->insert(['purpose_code' => 'direct_vendor_service_expense', 'ledger_account_id' => $account, 'description' => 'Direct vendor services'] + $time);
        });
    }

    public function down(): void
    {
        $type = DB::table('document_types')->where('code', 'finance_direct_vendor_bill')->value('id');
        $account = DB::table('posting_accounts')->where('purpose_code', 'direct_vendor_service_expense')->value('ledger_account_id');
        if (DB::table('direct_vendor_bills')->exists() || DB::table('documents')->where('document_type_id', $type)->exists()
            || DB::table('journal_lines')->where('ledger_account_id', $account)->exists()) {
            throw new LogicException('Direct vendor bill or ledger history exists. Roll forward to preserve it.');
        }
        Schema::dropIfExists('direct_vendor_bill_lines');
        Schema::dropIfExists('direct_vendor_bills');
        DB::table('posting_accounts')->where('purpose_code', 'direct_vendor_service_expense')->delete();
        DB::table('ledger_accounts')->where('id', $account)->where('code', '5122')->delete();
        DB::table('document_types')->where('id', $type)->delete();
    }
};
