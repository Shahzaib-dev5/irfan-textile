<?php

namespace App\Modules\Accounting\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoneyTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('accounting.finance.post');
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => 'required|uuid',
            'document_date' => 'required|date_format:Y-m-d',
            'from_bank_account_id' => 'required|integer|exists:bank_accounts,id',
            'to_bank_account_id' => 'required|integer|different:from_bank_account_id|exists:bank_accounts,id',
            'amount' => 'required|decimal:0,4|gt:0|lt:10000000000000000',
            'reference' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:200',
        ];
    }
}
