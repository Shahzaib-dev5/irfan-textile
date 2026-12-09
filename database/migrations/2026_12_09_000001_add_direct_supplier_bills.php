<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('document_types')->where('code', 'finance_direct_supplier_bill')->orWhere('prefix', 'DSB')->exists()
            || DB::table('ledger_accounts')->where('code', '5124')->exists()
            || DB::table('posting_accounts')->where('purpose_code', 'direct_supplier_purchase_expense')->exists()) {
            throw new LogicException('Direct Supplier Bill numbering or account configuration is already in use.');
        }

        Schema::create('direct_supplier_bills', function (Blueprint $table): void {
            $table->foreignId('document_id')->primary()->constrained('documents')->restrictOnDelete();
            $table->foreignId('supplier_party_role_id')->constrained('party_roles')->restrictOnDelete();
            $table->foreignId('replaces_document_id')->nullable()->unique()->constrained('direct_supplier_bills', 'document_id')->restrictOnDelete();
            $table->string('reference', 100)->nullable();
            $table->decimal('total_pkr', 20, 4);
            $table->index(['supplier_party_role_id', 'reference'], 'idx_direct_supplier_reference');
        });
        Schema::create('direct_supplier_bill_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('direct_supplier_bills', 'document_id')->restrictOnDelete();
            $table->unsignedSmallInteger('line_no');
            $table->string('product', 250);
            $table->enum('unit_code', ['m', 'pc', 'suit']);
            $table->decimal('quantity', 20, 6);
            $table->decimal('unit_price_pkr', 20, 8);
            $table->decimal('discount_pkr', 20, 4);
            $table->decimal('net_pkr', 20, 4);
            $table->unique(['document_id', 'line_no']);
        });
        DB::statement('ALTER TABLE direct_supplier_bills ADD CONSTRAINT chk_direct_supplier_total CHECK (total_pkr > 0)');
        DB::statement("ALTER TABLE direct_supplier_bill_lines ADD CONSTRAINT chk_direct_supplier_line CHECK (
            line_no > 0 AND CHAR_LENGTH(TRIM(product)) > 0 AND quantity > 0
            AND (unit_code = 'm' OR quantity = FLOOR(quantity))
            AND unit_price_pkr > 0 AND discount_pkr >= 0 AND net_pkr >= 0
            AND net_pkr = ROUND(quantity * unit_price_pkr, 4) - discount_pkr)");

        DB::transaction(function (): void {
            $timestamps = ['created_at' => now(), 'updated_at' => now()];
            DB::table('document_types')->insert([
                'code' => 'finance_direct_supplier_bill', 'name' => 'Direct Supplier Bill',
                'module_code' => 'accounting', 'prefix' => 'DSB',
            ] + $timestamps);
            $account = DB::table('ledger_accounts')->insertGetId([
                'code' => '5124', 'name' => 'Direct textile purchases', 'account_type' => 'expense',
                'normal_balance' => 'debit', 'control_type' => 'none',
            ] + $timestamps);
            DB::table('posting_accounts')->insert([
                'purpose_code' => 'direct_supplier_purchase_expense', 'ledger_account_id' => $account,
                'description' => 'Historical direct supplier bills',
            ] + $timestamps);
        });
    }

    public function down(): void
    {
        throw new LogicException('Roll forward to preserve direct supplier bill and ledger history.');
    }
};
