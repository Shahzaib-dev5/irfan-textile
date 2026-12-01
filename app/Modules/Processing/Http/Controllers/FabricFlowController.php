<?php

namespace App\Modules\Processing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\ProcessingDispatchLine;
use App\Models\ProcessingFabricFlow;
use App\Models\StockPosition;
use App\Models\Unit;
use App\Models\VendorService;
use App\Models\WarehouseLocation;
use App\Modules\Processing\Http\Requests\FabricFlowRequest;
use App\Modules\Processing\Services\FabricFlowService;
use App\Modules\Processing\Services\ProcessingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FabricFlowController extends Controller
{
    public function cutting(Document $document)
    {
        abort_unless($document->type->code === 'fabric_cutting', 404);
        $cutting = DB::table('fabric_cuttings')->where('document_id', $document->id)->first();
        abort_unless($cutting, 404);
        $source = StockPosition::with('lot.item', 'location.warehouse')->findOrFail($cutting->source_stock_position_id);
        $output = StockPosition::with('lot.item')->findOrFail($cutting->output_stock_position_id);

        return view('module.processing::cutting', compact('document', 'cutting', 'source', 'output'));
    }

    public function form(Request $request, ProcessingService $processing, FabricFlowService $fabric, ?ProcessingFabricFlow $flow = null)
    {
        $this->authorize('processing.create');
        $f = $request->validate(['line' => 'nullable|integer', 'dispatch' => 'nullable|integer', 'include_incomplete' => 'sometimes|boolean']);
        $kind = $flow?->kind ?? $request->route('flow_kind');
        abort_unless(in_array($kind, ['in', 'out'], true), 404);
        if ($flow?->status === 'posted') {
            return redirect()->route('processing.show', $flow->document_id);
        }
        $values = $flow?->details ?? [];
        $capabilities = VendorService::with('vendor.role.party', 'processingService.billingUnit')->where('is_active', true)->whereHas('processingService', fn ($q) => $q->where('is_active', true))->whereHas('vendor.role', fn ($q) => $q->where('is_active', true)->whereHas('party', fn ($q) => $q->where('is_active', true)))->get();
        $vendors = $capabilities->map(fn ($c) => $c->vendor->role)->unique('id');
        $locations = WarehouseLocation::with('warehouse')->where('is_active', true)->whereHas('warehouse', fn ($q) => $q->where('is_active', true))->get();
        $stock = StockPosition::with('lot.item.baseUnit', 'roll', 'location.warehouse', 'balance')->whereHas('balance', fn ($q) => $q->whereRaw('on_hand_quantity > reserved_quantity'))->whereHas('location', fn ($q) => $q->where('location_type', 'internal')->where('is_active', true))->whereHas('lot', fn ($q) => $q->where('quality_status', 'released')->whereHas('item', fn ($q) => $q->whereIn('item_type', ['grey_fabric', 'processed_fabric'])->where('is_active', true)))->get();
        $dispatchLines = ProcessingDispatchLine::with('dispatch.document', 'dispatch.job', 'dispatch.vendor.role.party', 'step.service', 'step.inputItem.baseUnit', 'step.outputItem.baseUnit', 'step.billingUnit', 'source.lot', 'source.roll')->whereHas('dispatch.document', fn ($q) => $q->where('status', 'posted'))->latest('id')->get()->filter(fn ($line) => bccomp($processing->outstanding($line), '0', 6) > 0);
        $challans = $dispatchLines->groupBy('document_id');
        $savedChallanId = (int) old('processing_dispatch_document_id', $values['processing_dispatch_document_id'] ?? 0);
        $challanId = $savedChallanId ?: (int) ($f['dispatch'] ?? 0);
        $challanLines = $challans->get($challanId, collect())->sortBy('line_no')->values();
        $selectedId = old('processing_dispatch_line_id', $values['processing_dispatch_line_id'] ?? $f['line'] ?? null);
        $grouped = $kind === 'in' && ! $selectedId && empty($f['include_incomplete']) && ($savedChallanId || $challanLines->count() > 1);
        $selectedChallan = $grouped ? $challanLines->first()?->dispatch : null;
        abort_if($kind === 'in' && $challanId && $challanLines->isEmpty(), 422, 'This Fabric Out challan has no outstanding fabric.');
        if (! $selectedId && ! $grouped) {
            $selectedId = $challanLines->first()?->id;
        }
        $selectedLine = $dispatchLines->firstWhere('id', (int) $selectedId);
        if ($selectedId && ! $selectedLine) {
            abort(422, 'This Fabric Out line is fully received or unavailable. Open an outstanding line.');
        }
        if ($selectedLine && ! $flow) {
            $specs = $fabric->specifications($selectedLine);
            foreach (['fabric_type', 'color', 'design_reference', 'component_type'] as $attribute) {
                $values[$attribute] = $specs[$attribute] ?? '';
            }
        }

        $billingUnits = Unit::where('is_active', true)->whereIn('code', ['M', 'PCS', 'SUIT', 'SET', 'THAAN'])->get();
        $canReturnSuitSets = $kind === 'in' && $selectedLine
            && $selectedLine->step->inputItem->baseUnit->code === 'M' && $selectedLine->step->outputItem->baseUnit->code === 'M';
        if ($canReturnSuitSets && ! $flow && ! empty($f['include_incomplete'])) {
            $values['return_unit_code'] = 'MIXED';
        }

        $challanSpecs = $selectedChallan ? $challanLines->mapWithKeys(fn ($line) => [$line->id => $fabric->specifications($line)]) : collect();

        return view('module.processing::fabric-form', compact('kind', 'flow', 'values', 'capabilities', 'vendors', 'locations', 'stock', 'dispatchLines', 'selectedLine', 'processing', 'billingUnits', 'canReturnSuitSets', 'challans', 'selectedChallan', 'challanLines', 'challanSpecs'));
    }

    public function store(FabricFlowRequest $request, FabricFlowService $service)
    {
        $flow = $service->execute($request->user()->id, $request->validated());

        $status = match (true) {
            isset($flow->details['receipt_lines']) => 'Fabric In confirmed. The selected fabrics were received on one receipt.',
            ($flow->details['return_unit_code'] ?? null) === 'MIXED' => 'Fabric In confirmed. Suit sets and individual components are in stock.',
            ($flow->details['return_unit_code'] ?? null) === 'SUIT' => 'Fabric In confirmed. Returned suit sets are in stock.',
            (bool) $flow->onward_document_id => 'Processing received and handed directly to the next vendor.',
            default => 'Fabric '.$flow->kind.' confirmed.',
        };

        return $flow->status === 'posted'
            ? redirect()->route('processing.show', $flow->document_id)->with('status', $status)
            : redirect()->route('processing.fabric.draft', $flow)->with('status', 'Saved for later. Review and Confirm when ready.');
    }
}
