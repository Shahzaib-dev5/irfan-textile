<?php

namespace Database\Seeders;

use App\Models\LedgerAccount;
use App\Models\PostingAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class ProcessingBillAdjustmentSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $name = 'Processing bill adjustments';
            $account = LedgerAccount::firstOrCreate(['code' => '5121'], [
                'name' => $name, 'account_type' => 'expense', 'normal_balance' => 'debit', 'control_type' => 'none',
            ]);
            if ($account->name !== $name || $account->account_type !== 'expense' || $account->control_type !== 'none') {
                throw new LogicException('Ledger account 5121 is already used for a different purpose.');
            }
            PostingAccount::firstOrCreate(['purpose_code' => 'processing_bill_adjustment'], [
                'ledger_account_id' => $account->id, 'description' => $name,
            ]);
        });
    }
}
