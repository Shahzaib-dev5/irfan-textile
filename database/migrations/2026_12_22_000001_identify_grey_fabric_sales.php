<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE sales_invoices
            ADD COLUMN is_grey_fabric_sale TINYINT(1) NOT NULL DEFAULT 0 AFTER is_direct_sale,
            ADD CONSTRAINT chk_sales_grey_fabric
                CHECK (is_grey_fabric_sale = 0 OR (is_grey_fabric_sale = 1 AND is_direct_sale = 1))');
    }

    public function down(): void
    {
        if (DB::table('sales_invoices')->where('is_grey_fabric_sale', true)->exists()) {
            throw new RuntimeException('Grey fabric invoices exist. Their sale classification must be preserved.');
        }

        $drop = str_contains(DB::selectOne('SELECT VERSION() AS version')->version, 'MariaDB') ? 'DROP CONSTRAINT' : 'DROP CHECK';
        DB::statement("ALTER TABLE sales_invoices $drop chk_sales_grey_fabric, DROP COLUMN is_grey_fabric_sale");
    }
};
