<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_roles', function (Blueprint $table): void {
            $table->enum('warehouse_scope', ['user', 'selected'])->default('user');
        });

        Schema::create('access_role_warehouse', function (Blueprint $table): void {
            $table->foreignId('access_role_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->primary(['access_role_id', 'warehouse_id']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Role warehouse permissions must be preserved. Use a forward migration.');
    }
};
