<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE product_variants
            MODIFY design_id BIGINT UNSIGNED NULL,
            MODIFY color_id BIGINT UNSIGNED NULL,
            MODIFY configuration_code VARCHAR(40) NULL,
            MODIFY piece_count TINYINT UNSIGNED NULL');
    }

    public function down(): void
    {
        throw new LogicException('Item-only variants can be referenced by posted stock and production. Use a reviewed forward migration.');
    }
};
