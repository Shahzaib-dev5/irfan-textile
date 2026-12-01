<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Sales\Http\Requests\DirectSaleRequest;
use App\Modules\Sales\Services\DirectSaleService;
use App\Modules\Sales\Services\SalesWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DirectSaleController extends Controller
{
    public function create(SalesWorkspace $workspace)
    {
        return view('module.sales::direct-sale', [
            'customers' => $workspace->customers(),
            'items' => Item::with('baseUnit')->where('item_type', 'finished')->where('is_active', true)->whereHas('baseUnit', fn ($q) => $q->where('code', 'SUIT')->where('is_active', true))->orderBy('name')->get(),
            'cashAccounts' => BankAccount::with('ledgerAccount')->where('account_kind', 'cash')->where('is_active', true)->orderBy('name')->get(),
            'itemCategories' => ItemCategory::where('is_active', true)->orderBy('name')->get(),
            'suitUnit' => Unit::where('code', 'SUIT')->where('is_active', true)->first(),
        ]);
    }

    public function store(DirectSaleRequest $request, DirectSaleService $service)
    {
        $document = $service->confirm($request->user()->id, $request->validated());

        return redirect()->route('sales.show', $document)->with('status', 'Direct sale confirmed and invoice generated.');
    }

    public function quickItem(Request $request, CatalogService $catalog): JsonResponse
    {
        $this->authorize('create', Item::class);
        $suit = Unit::where('code', 'SUIT')->where('is_active', true)->firstOrFail();
        $input = array_replace($request->all(), [
            'item_type' => 'finished', 'base_unit_id' => $suit->id,
            'is_stocked' => true, 'is_active' => true, 'track_rolls' => false,
        ]);
        $item = $catalog->save('items', $input)->load('baseUnit');

        return response()->json(['item' => ['id' => $item->id, 'sku' => $item->sku, 'name' => $item->name, 'base_unit_id' => $item->base_unit_id, 'unit' => $item->baseUnit->code]], 201);
    }
}
