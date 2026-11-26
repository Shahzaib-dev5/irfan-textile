<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $purpose = 'supplier_return_variance';
        if (! DB::table('posting_accounts')->where('purpose_code', $purpose)->exists()) {
            $name = 'Supplier return cost variance';
            $code = '5123';
            $existing = DB::table('ledger_accounts')->where('code', $code)->first();
            if ($existing && ($existing->name !== $name || $existing->account_type !== 'expense' || $existing->control_type !== 'none')) {
                throw new LogicException('Ledger account 5123 is already assigned to another purpose.');
            }
            $time = ['created_at' => now(), 'updated_at' => now()];
            $account = $existing?->id ?? DB::table('ledger_accounts')->insertGetId(['code' => $code, 'name' => $name, 'account_type' => 'expense', 'normal_balance' => 'debit', 'control_type' => 'none'] + $time);
            DB::table('posting_accounts')->insert(['purpose_code' => $purpose, 'ledger_account_id' => $account, 'description' => $name] + $time);
        }
        if (! Schema::hasColumn('purchase_return_lines', 'invoiced_base_quantity')) {
            Schema::table('purchase_return_lines', fn (Blueprint $table) => $table->decimal('invoiced_base_quantity', 20, 6)->nullable());
        }
        if (! Schema::hasColumn('purchase_return_lines', 'grni_value_relieved')) {
            Schema::table('purchase_return_lines', fn (Blueprint $table) => $table->decimal('grni_value_relieved', 20, 4)->nullable());
        }
        $this->addCheck('purchase_return_lines', 'chk_purchase_return_accrual', '(invoiced_base_quantity IS NULL AND grni_value_relieved IS NULL) OR (invoiced_base_quantity IS NOT NULL AND grni_value_relieved IS NOT NULL AND invoiced_base_quantity BETWEEN 0 AND base_quantity AND grni_value_relieved >= 0 AND (invoiced_base_quantity < base_quantity OR grni_value_relieved = 0))');
        if (! Schema::hasColumn('purchase_credit_note_lines', 'clearing_value_relieved')) {
            Schema::table('purchase_credit_note_lines', fn (Blueprint $table) => $table->decimal('clearing_value_relieved', 20, 4)->nullable());
        }
        $this->addCheck('purchase_credit_note_lines', 'chk_supplier_credit_relief', 'clearing_value_relieved IS NULL OR clearing_value_relieved >= 0');

        if (! Schema::hasTable('inventory_cost_adjustment_lines')) {
            Schema::create('inventory_cost_adjustment_lines', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('purchase_invoice_line_id')->constrained(indexName: 'fk_ica_bill')->restrictOnDelete();
                $table->foreignId('origin_stock_cost_layer_id')->constrained('stock_cost_layers', indexName: 'fk_ica_origin')->restrictOnDelete();
                $table->foreignId('destination_stock_cost_layer_id')->nullable()->constrained('stock_cost_layers', indexName: 'fk_ica_destination')->restrictOnDelete();
                $table->foreignId('expense_account_id')->nullable()->constrained('ledger_accounts', indexName: 'fk_ica_expense')->restrictOnDelete();
                $table->foreignId('issue_allocation_id')->nullable()->constrained('inventory_layer_allocations', indexName: 'fk_ica_issue')->restrictOnDelete();
                $table->foreignId('inventory_value_entry_id')->nullable()->unique()->constrained('inventory_value_entries', indexName: 'fk_ica_value')->restrictOnDelete();
                $table->decimal('amount_pkr', 20, 4);
                $table->decimal('sales_returned_quantity', 20, 6)->nullable();
            });
        }
        $this->addCheck('inventory_cost_adjustment_lines', 'chk_ica_target', 'amount_pkr <> 0 AND ((destination_stock_cost_layer_id IS NOT NULL AND inventory_value_entry_id IS NOT NULL AND expense_account_id IS NULL AND issue_allocation_id IS NULL AND sales_returned_quantity IS NULL) OR (destination_stock_cost_layer_id IS NULL AND inventory_value_entry_id IS NULL AND expense_account_id IS NOT NULL AND issue_allocation_id IS NOT NULL AND (sales_returned_quantity IS NULL OR sales_returned_quantity >= 0)))');

        $table = 'purchase_invoice_processing_matches';
        $this->addCheck($table, 'chk_processing_match_values', 'billed_service_quantity > 0 AND net_amount > 0 AND accrued_value_relieved >= 0', 'chk_p8_'.substr(sha1($table), 0, 16));
    }

    private function addCheck(string $table, string $name, string $expression, ?string $previous = null): void
    {
        $constraints = DB::table('information_schema.TABLE_CONSTRAINTS')->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', $table)->where('CONSTRAINT_TYPE', 'CHECK')->pluck('CONSTRAINT_NAME');
        if ($constraints->contains($name)) {
            return;
        }
        $clauses = [];
        if ($previous && $constraints->contains($previous)) {
            $clauses[] = (DB::connection()->isMaria() ? 'DROP CONSTRAINT ' : 'DROP CHECK ').$previous;
        }
        $clauses[] = "ADD CONSTRAINT {$name} CHECK ({$expression})";

        DB::statement("ALTER TABLE {$table} ".implode(', ', $clauses));
    }

    public function down(): void
    {
        throw new LogicException('Retain posted bill cost adjustments and their audit links.');
    }
};
