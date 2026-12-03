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
    public function create(SalesWorkspace $workspace, array $correction = [])
    {
        return view('module.sales::direct-sale', $correction + [
            'customers' => $workspace->customers(),
            'items' => Item::with('baseUnit')->where('item_type', 'finished')->where('is_active', true)->whereHas('baseUnit', fn ($q) => $q->where('code', 'SUIT')->where('is_active', true))->orderBy('name')->get(),
            'cashAccounts' => BankAccount::with('ledgerAccount')->where('account_kind', 'cash')->where('is_active', true)->orderBy('name')->get(),
            'itemCategories' => ItemCategory::where('is_active', true)->orderBy('name')->get(),
            'suitUnit' => Unit::where('code', 'SUIT')->where('is_active', true)->first(),
        ]);
    }

    public function edit(Document $document, SalesWorkspace $workspace, DirectSaleService $service)
    {
        Gate::authorize('sales.view', $document);
        abort_unless($document->status === 'posted', 409);
        $invoice = SalesInvoice::with('lines')->where('is_direct_sale', true)->findOrFail($document->id);
        $receipt = $service->linkedReceipt($invoice);

        return $this->create($workspace, ['correctionDocument' => $document, 'defaults' => [
            'customer_party_role_id' => $invoice->customer_party_role_id,
            'payment_mode' => $invoice->direct_payment_mode,
            'bank_account_id' => $receipt?->bank_account_id,
            'paid_amount' => $receipt?->gross_amount,
            'customer_reference' => $invoice->customer_reference,
            'notes' => $invoice->notes,
            'lines' => $invoice->lines->map(fn ($line) => [
                'item_id' => (string) $line->item_id, 'quantity' => (int) $line->quantity,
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
