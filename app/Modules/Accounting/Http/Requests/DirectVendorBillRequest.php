<?php

namespace App\Modules\Accounting\Http\Requests;

use App\Modules\Accounting\Services\DirectVendorBilling;
use Illuminate\Foundation\Http\FormRequest;

class DirectVendorBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('accounting.finance.post') ?? false;
    }

    public function rules(): array
    {
        return DirectVendorBilling::rules();
    }
}
