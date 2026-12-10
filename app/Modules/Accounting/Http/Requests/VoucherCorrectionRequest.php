<?php

namespace App\Modules\Accounting\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoucherCorrectionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'idempotency_key' => 'required|uuid',
            'document_date' => 'required|date_format:Y-m-d',
            'correction_reason' => 'required|string|min:5|max:500',
            'preserve_allocations' => 'sometimes|boolean',
        ];
    }
}
