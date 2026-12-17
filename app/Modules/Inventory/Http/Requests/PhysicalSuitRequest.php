<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Services\PhysicalSuitStock;
use Illuminate\Foundation\Http\FormRequest;

class PhysicalSuitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermissionTo('inventory.manage');
    }

    public function rules(): array
    {
        if ($this->has('lines')) {
            return array_intersect_key(PhysicalSuitStock::rules(), array_flip(['request_key', 'source', 'document_date'])) + [
                'lines' => 'required|array|list|max:'.PhysicalSuitStock::MAX_LINES,
                'lines.*' => 'required|array',
            ];
        }

        return PhysicalSuitStock::rules();
    }
}
