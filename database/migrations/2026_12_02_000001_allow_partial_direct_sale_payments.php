<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropCheckIfPresent();
        DB::statement("ALTER TABLE sales_invoices MODIFY direct_payment_mode ENUM('cash','partial','credit') NULL");
        DB::statement("ALTER TABLE sales_invoices ADD CONSTRAINT chk_sales_direct_mode CHECK ((is_direct_sale=0 AND direct_payment_mode IS NULL AND direct_receipt_document_id IS NULL) OR (is_direct_sale=1 AND direct_payment_mode IS NOT NULL AND (direct_payment_mode IN ('cash','partial') OR direct_receipt_document_id IS NULL)))");
    }

    public function down(): void
    {
        if (DB::table('sales_invoices')->where('direct_payment_mode', 'partial')->exists()) {
            throw new LogicException('Cannot remove partial Direct Sale support while partial invoices exist.');
        }
        $this->dropCheckIfPresent();
        DB::statement("ALTER TABLE sales_invoices MODIFY direct_payment_mode ENUM('cash','credit') NULL");
        DB::statement("ALTER TABLE sales_invoices ADD CONSTRAINT chk_sales_direct_mode CHECK ((is_direct_sale=0 AND direct_payment_mode IS NULL AND direct_receipt_document_id IS NULL) OR (is_direct_sale=1 AND direct_payment_mode IS NOT NULL AND (direct_payment_mode='cash' OR direct_receipt_document_id IS NULL)))");
    }

    private function dropCheckIfPresent(): void
    {
        $schema = DB::getDatabaseName();
        $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', $schema)
            ->where('TABLE_NAME', 'sales_invoices')
            ->where('CONSTRAINT_NAME', 'chk_sales_direct_mode')
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->exists();
        if ($exists) {
            $drop = DB::connection()->isMaria() ? 'DROP CONSTRAINT' : 'DROP CHECK';
            DB::statement('ALTER TABLE sales_invoices '.$drop.' chk_sales_direct_mode');
        }
    }
};
