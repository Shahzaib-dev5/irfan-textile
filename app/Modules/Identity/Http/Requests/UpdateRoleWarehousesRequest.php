<?php

namespace App\Modules\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleWarehousesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('super-admin') && $this->user()->can('update', $this->route('role'));
    }

    public function rules(): array
    {
        return ['warehouse_scope' => ['required', Rule::in(['user', 'selected'])]] + self::selectionRules();
    }

    public static function selectionRules(): array
    {
        return [
            'warehouse_ids' => ['sometimes', 'array', 'list'],
            'warehouse_ids.*' => ['integer', 'distinct', Rule::exists('warehouses', 'id')],
        ];
    }
}
