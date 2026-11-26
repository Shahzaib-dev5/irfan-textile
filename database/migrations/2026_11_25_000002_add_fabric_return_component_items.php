<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fabric_return_component_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('source_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('output_item_id')->unique()->constrained('items')->restrictOnDelete();
            $table->string('component_code', 12);
            $table->unique(['source_item_id', 'component_code'], 'uq_fabric_return_component');
        });
        DB::statement("ALTER TABLE fabric_return_component_items ADD CONSTRAINT chk_fabric_return_component CHECK (component_code IN ('front','back','dupatta','bazu'))");
    }

    public function down(): void
    {
        if (DB::table('fabric_return_component_items')->exists()) {
            throw new LogicException('Retain component mappings that may be referenced by receipt history.');
        }
        Schema::dropIfExists('fabric_return_component_items');
    }
};
