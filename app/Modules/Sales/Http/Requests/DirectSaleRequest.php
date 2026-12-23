<?php

namespace App\Modules\Sales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DirectSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('sales.documents.manage')
            && $this->user()?->hasPermissionTo('sales.documents.confirm');
    }

    public function rules(): array
    {
        $greyFabric = $this->route('greyFabric', false) || $this->route('document')?->salesInvoice?->is_grey_fabric_sale;

        return [
            'document_date' => 'required|date_format:Y-m-d',
            'idempotency_key' => 'required|uuid',
            'customer_party_role_id' => 'required|integer|exists:customer_profiles,party_role_id',
            'payment_mode' => 'required|in:cash,partial,credit',
            'bank_account_id' => 'required_unless:payment_mode,credit|nullable|integer|exists:bank_accounts,id',
            'paid_amount' => 'required_if:payment_mode,partial|prohibited_unless:payment_mode,partial|nullable|decimal:0,4|gt:0|lt:10000000000000000',
            'customer_reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:5000',
            'overall_discount_type' => 'nullable|in:percent,pkr',
            'overall_discount_value' => 'nullable|decimal:0,4|gte:0',
            'lines' => 'required|array|min:1|max:100',
            'lines.*' => 'required|array:item_id,quantity,unit_price,discount_type,discount_value',
            'lines.*.item_id' => 'required|integer|exists:items,id',
            'lines.*.quantity' => $greyFabric ? 'required|decimal:0,6|gt:0|max:999999999' : 'required|integer|min:1|max:999999999',
            'lines.*.unit_price' => 'required|decimal:0,8|gte:0|lt:10000000000000000',
            'lines.*.discount_type' => 'nullable|in:percent,pkr',
            'lines.*.discount_value' => 'nullable|decimal:0,4|gte:0',
        ];
    }
}
