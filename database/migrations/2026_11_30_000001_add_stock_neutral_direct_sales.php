<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->boolean('is_direct_sale')->default(false)->after('customer_party_role_id');
            $table->enum('direct_payment_mode', ['cash', 'credit'])->nullable()->after('is_direct_sale');
            $table->unsignedBigInteger('direct_receipt_document_id')->nullable()->unique()->after('direct_payment_mode');
            $table->foreign('direct_receipt_document_id', 'fk_sales_direct_receipt')->references('id')->on('documents')->restrictOnUpdate()->restrictOnDelete();
        });

        DB::statement("ALTER TABLE sales_invoices ADD CONSTRAINT chk_sales_direct_mode CHECK ((is_direct_sale=0 AND direct_payment_mode IS NULL AND direct_receipt_document_id IS NULL) OR (is_direct_sale=1 AND direct_payment_mode IS NOT NULL AND (direct_payment_mode='cash' OR direct_receipt_document_id IS NULL)))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE sales_invoices DROP CHECK chk_sales_direct_mode');
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropForeign('fk_sales_direct_receipt');
            $table->dropUnique(['direct_receipt_document_id']);
            $table->dropColumn(['is_direct_sale', 'direct_payment_mode', 'direct_receipt_document_id']);
        });
    }
};
