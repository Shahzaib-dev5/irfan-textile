<?php

namespace App\Modules\Accounting\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DirectSupplierBillRequest extends FormRequest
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
            'correction_date' => 'nullable|date_format:Y-m-d',
            'supplier_party_role_id' => 'required|integer|exists:party_roles,id',
            'reference' => 'nullable|string|max:100',
            'lines' => 'required|array|list|min:1|max:100',
            'lines.*' => 'required|array:product,unit_code,quantity,unit_price_pkr,discount_pkr',
            'lines.*.product' => 'required|string|max:250',
            'lines.*.unit_code' => 'required|in:m,pc,suit',
            'lines.*.quantity' => 'required|decimal:0,6|gt:0|lt:1000000000000',
            'lines.*.unit_price_pkr' => 'required|decimal:0,8|gt:0|lt:1000000000000',
            'lines.*.discount_pkr' => 'nullable|decimal:0,4|min:0|lt:10000000000000000',
        ];
    }
}
