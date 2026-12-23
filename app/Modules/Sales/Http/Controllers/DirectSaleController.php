<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Document;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\SalesInvoice;
use App\Models\Unit;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Sales\Http\Requests\DirectSaleRequest;
use App\Modules\Sales\Services\DirectSaleService;
use App\Modules\Sales\Services\SalesWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DirectSaleController extends Controller
{
    public function create(Request $request, SalesWorkspace $workspace)
    {
        return $this->form($workspace, (bool) $request->route('greyFabric', false));
    }

    private function form(SalesWorkspace $workspace, bool $greyFabric, array $correction = [])
    {
        return view('module.sales::direct-sale', $correction + [
            'customers' => $workspace->customers(),
            'greyFabric' => $greyFabric,
            'items' => Item::with('baseUnit')->where('item_type', $greyFabric ? 'grey_fabric' : 'finished')
                ->where('is_active', true)->whereHas('baseUnit', fn ($q) => $q->where('is_active', true)
                ->when(! $greyFabric, fn ($q) => $q->where('code', 'SUIT')))->orderBy('name')->get(),
            'cashAccounts' => BankAccount::with('ledgerAccount')->where('account_kind', 'cash')->where('is_active', true)->orderBy('name')->get(),
            'itemCategories' => ItemCategory::where('is_active', true)->orderBy('name')->get(),
            'suitUnit' => Unit::where('code', 'SUIT')->where('is_active', true)->first(),
            'greyUnits' => $greyFabric ? Unit::where('is_active', true)->where(function ($query) {
                $query->where(fn ($unit) => $unit->where('code', 'M')->where('dimension', 'length'))
                    ->orWhere(fn ($unit) => $unit->whereIn('code', ['PCS', 'SET', 'THAAN'])->where('dimension', 'count')->where('decimal_places', 0));
            })->orderBy('code')->get(['id', 'code', 'name']) : collect(),
        ]);
    }

    public function edit(Document $document, SalesWorkspace $workspace, DirectSaleService $service)
    {
        Gate::authorize('sales.view', $document);
        abort_unless($document->status === 'posted', 409);
        $invoice = SalesInvoice::with('lines')->where('is_direct_sale', true)->findOrFail($document->id);
        $receipt = $service->linkedReceipt($invoice);

        return $this->form($workspace, $invoice->is_grey_fabric_sale, ['correctionDocument' => $document, 'defaults' => [
            'customer_party_role_id' => $invoice->customer_party_role_id,
            'payment_mode' => $invoice->direct_payment_mode,
            'bank_account_id' => $receipt?->bank_account_id,
            'paid_amount' => $receipt?->gross_amount,
            'customer_reference' => $invoice->customer_reference,
            'notes' => $invoice->notes,
            'lines' => $invoice->lines->map(fn ($line) => [
                'item_id' => (string) $line->item_id, 'quantity' => $invoice->is_grey_fabric_sale ? $line->quantity : (int) $line->quantity,
                'unit_price' => $line->unit_price, 'discount_type' => 'pkr', 'discount_value' => $line->discount_amount,
            ])->all(),
        ]]);
    }

    public function update(DirectSaleRequest $request, Document $document, DirectSaleService $service)
    {
        Gate::authorize('sales.view', $document);
        $version = $request->validate(['lock_version' => 'required|integer|min:0'])['lock_version'];
        $updated = $service->correct($request->user()->id, $document->id, (int) $version, 'Edited invoice', $request->validated());

        return to_route('sales.show', $updated)->with('status', 'Invoice and ledger updated.');
    }

    public function destroy(Request $request, Document $document, DirectSaleService $service)
    {
        Gate::authorize('sales.view', $document);
        $version = $request->validate(['lock_version' => 'required|integer|min:0'])['lock_version'];
        $service->correct($request->user()->id, $document->id, (int) $version, 'Deleted invoice');

        return to_route('sales.index', ['kind' => 'invoice'])->with('status', 'Invoice and its linked payment were removed from active balances.');
    }

    public function store(DirectSaleRequest $request, DirectSaleService $service)
    {
        $document = $service->confirm($request->user()->id, $request->validated(), (bool) $request->route('greyFabric', false));

        return redirect()->route('sales.show', $document)->with('status', 'Direct sale confirmed and invoice generated.');
    }

    public function quickItem(Request $request, CatalogService $catalog): JsonResponse
    {
        $this->authorize('create', Item::class);
        $greyFabric = (bool) $request->route('greyFabric', false);
        $unitId = $greyFabric
            ? $request->input('base_unit_id')
            : Unit::where('code', 'SUIT')->where('is_active', true)->firstOrFail()->id;
        $input = array_replace($request->all(), [
            'item_type' => $greyFabric ? 'grey_fabric' : 'finished', 'base_unit_id' => $unitId,
            'is_stocked' => true, 'is_active' => true, 'track_rolls' => $greyFabric ? $request->input('track_rolls', false) : false,
        ]);
        $item = $catalog->save('items', $input, allowMissingComposition: $greyFabric)->load('baseUnit');

        return response()->json(['item' => [
            'id' => $item->id, 'sku' => $item->sku, 'name' => $item->name,
            'base_unit_id' => $item->base_unit_id, 'unit' => $item->baseUnit->code,
            'decimals' => $item->baseUnit->decimal_places,
        ]], 201);
    }
}
