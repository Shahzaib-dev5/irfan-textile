<?php

namespace App\Modules\Processing\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FabricFlowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('processing.documents.manage') ?? false;
    }

    public static function fields(): array
    {
        return [
            'kind' => 'required|in:out,in', 'intent' => 'required|in:save,confirm',
            'request_key' => 'required|uuid', 'document_date' => 'required|date_format:Y-m-d',
            'vendor_party_role_id' => 'required_if:kind,out|nullable|integer',
            'vendor_service_id' => 'required_if:kind,out|nullable|integer',
            'source_stock_position_id' => 'required_if:kind,out|nullable|integer',
            'quantity' => 'required_if:kind,out|nullable|numeric|gt:0',
            'additional_lines' => 'nullable|array|max:19',
            'additional_lines.*.source_stock_position_id' => 'required|integer',
            'additional_lines.*.quantity' => 'required|numeric|gt:0',
            'additional_lines.*.fabric_type' => 'required|string|max:100',
            'additional_lines.*.color' => 'nullable|string|max:100',
            'additional_lines.*.component_type' => 'nullable|string|max:100',
            'additional_lines.*.design_reference' => 'nullable|string|max:100',
            'contractor_location_id' => 'nullable|integer',
            'agreed_unit_rate_pkr' => 'nullable|decimal:0,8|min:0',
            'cut_before_dispatch' => 'nullable|boolean',
            'cut_piece_quantity' => 'required_if:cut_before_dispatch,1|nullable|integer|min:1',
            'cut_retained_meters' => 'required_if:cut_before_dispatch,1|nullable|decimal:0,6|gt:0',
            'cut_normal_loss' => 'nullable|decimal:0,6|min:0',
            'cut_abnormal_loss' => 'nullable|decimal:0,6|min:0',
            'cut_evidence' => 'required_if:cut_before_dispatch,1|nullable|string|min:10|max:1000',
            'return_unit_code' => 'nullable|in:M,PCS,SET,SUIT,THAAN,MIXED',
            'complete_suit_quantity' => 'exclude_unless:return_unit_code,MIXED|required|integer|min:0|max:999999999',
            'complete_suit_meters' => 'exclude_unless:return_unit_code,MIXED|nullable|decimal:0,6|min:0',
            'incomplete_sets' => 'exclude_unless:return_unit_code,MIXED|required|array|min:1|max:30',
            'incomplete_sets.*' => 'required|array:reference,front,back,dupatta,bazu',
            'incomplete_sets.*.reference' => 'nullable|string|max:60',
            'incomplete_sets.*.front' => 'nullable|decimal:0,6|gt:0',
            'incomplete_sets.*.back' => 'nullable|decimal:0,6|gt:0',
            'incomplete_sets.*.dupatta' => 'nullable|decimal:0,6|gt:0',
            'incomplete_sets.*.bazu' => 'nullable|decimal:0,6|gt:0',
            // Preserve the request details of old SUIT drafts without requiring Catalog setup.
            'product_variant_id' => 'exclude_unless:return_unit_code,SUIT|nullable|integer',
            'complete_suit_components' => 'exclude_unless:return_unit_code,SUIT|nullable|boolean',
            'output_source_equivalent_quantity' => 'nullable|decimal:0,6|gt:0',
            'actual_unit_rate_pkr' => 'nullable|decimal:0,8|min:0',
            'actual_billing_unit_id' => 'required_with:actual_unit_rate_pkr|nullable|integer|exists:units,id',
            'override_reason' => 'nullable|string|max:500',
            'normal_loss_percent' => 'nullable|numeric|min:0|lt:100',
            'fabric_type' => 'required_if:kind,out|nullable|string|max:100',
            'color' => 'nullable|string|max:100', 'design_reference' => 'nullable|string|max:100',
            'component_type' => 'nullable|string|max:100', 'instructions' => 'nullable|string|max:500',
            'manufacturing_batch_document_id' => 'nullable|integer|exists:manufacturing_batches,document_id',
            'processing_dispatch_document_id' => 'prohibited_unless:kind,in|nullable|integer|min:1',
            'receipt_lines' => 'exclude_without:processing_dispatch_document_id|required|array|min:1|max:100',
            'receipt_lines.*' => 'required|array:processing_dispatch_line_id,source_quantity,output_quantity,loss_quantity,gain_quantity,disposition,quality_status,return_unit_code,output_source_equivalent_quantity,roll_number,actual_unit_rate_pkr,actual_billing_unit_id,accepted_service_quantity,component_count,component_type,remarks',
            'receipt_lines.*.processing_dispatch_line_id' => 'required|integer|min:1|distinct',
            'receipt_lines.*.source_quantity' => 'required|decimal:0,6|gt:0',
            'receipt_lines.*.output_quantity' => 'required|decimal:0,6|gt:0',
            'receipt_lines.*.loss_quantity' => 'nullable|decimal:0,6|min:0',
            'receipt_lines.*.gain_quantity' => 'nullable|decimal:0,6|min:0',
            'receipt_lines.*.disposition' => 'required|in:accepted,rejected',
            'receipt_lines.*.quality_status' => 'required|in:pending,released,held,rejected',
            'receipt_lines.*.return_unit_code' => 'nullable|in:M,PCS,SET,SUIT,THAAN',
            'receipt_lines.*.output_source_equivalent_quantity' => 'nullable|decimal:0,6|gt:0',
            'receipt_lines.*.roll_number' => 'nullable|string|max:80',
            'receipt_lines.*.actual_unit_rate_pkr' => 'nullable|decimal:0,8|min:0',
            'receipt_lines.*.actual_billing_unit_id' => 'required_with:receipt_lines.*.actual_unit_rate_pkr|nullable|integer|exists:units,id',
            'receipt_lines.*.accepted_service_quantity' => 'nullable|decimal:0,6|min:0',
            'receipt_lines.*.component_count' => 'nullable|integer|min:1|max:1000000000',
            'receipt_lines.*.component_type' => 'nullable|string|max:100',
            'receipt_lines.*.remarks' => 'nullable|string|max:1000',
            'processing_dispatch_line_id' => 'exclude_with:processing_dispatch_document_id|required_if:kind,in|nullable|integer',
            'destination' => 'exclude_with:processing_dispatch_document_id|required_if:kind,in|nullable|in:warehouse,vendor',
            'disposition' => 'exclude_with:processing_dispatch_document_id|required_if:kind,in|nullable|in:accepted,rejected',
            'source_quantity' => 'exclude_with:processing_dispatch_document_id|required_if:kind,in|nullable|numeric|gt:0',
            'output_quantity' => 'exclude_with:processing_dispatch_document_id|exclude_if:return_unit_code,MIXED|required_if:kind,in|nullable|numeric|gt:0',
            'loss_quantity' => 'nullable|decimal:0,6|min:0',
            'gain_quantity' => 'nullable|decimal:0,6|min:0',
            'normal_loss_quantity' => 'nullable|numeric|min:0', 'abnormal_loss_quantity' => 'nullable|numeric|min:0',
            'accepted_service_quantity' => 'nullable|numeric|min:0', 'remarks' => 'nullable|string|max:1000',
            'receiving_location_id' => 'required_with:processing_dispatch_document_id|nullable|integer', 'quality_status' => 'nullable|in:pending,released,held,rejected',
            'laat_reference' => 'required_if:kind,in|nullable|string|max:80',
            'component_count' => 'nullable|integer|min:1|max:1000000000',
            'roll_number' => 'nullable|string|max:80',
            'next_vendor_party_role_id' => 'required_if:destination,vendor|nullable|integer',
            'next_vendor_service_id' => 'required_if:destination,vendor|nullable|integer',
            'next_contractor_location_id' => 'nullable|integer',
            'next_agreed_unit_rate_pkr' => 'nullable|decimal:0,8|min:0',
            'next_override_reason' => 'nullable|string|max:500',
            'next_normal_loss_percent' => 'nullable|numeric|min:0|lt:100',
        ];
    }

    public function rules(): array
    {
        return self::fields();
    }
}
