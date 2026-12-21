<?php

namespace App\Modules\Sales\Http\Requests;

class WarehouseSaleRequest extends SalesDocumentRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['kind' => 'dispatch', 'direct_dispatch' => true]);
    }

    public function rules(): array
    {
        return parent::rules() + ['lock_version' => 'required|integer|min:0'];
    }
}
