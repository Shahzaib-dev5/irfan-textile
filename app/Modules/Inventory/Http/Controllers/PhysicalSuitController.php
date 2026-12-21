<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ProductVariant;
use App\Models\StockPosition;
use App\Models\Unit;
use App\Models\Warehouse;
use App\Modules\Catalog\CatalogRegistry;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Core\Services\CompanyBranding;
use App\Modules\Core\Services\TransactionDocumentRenderer;
use App\Modules\Inventory\Http\Requests\PhysicalSuitRequest;
use App\Modules\Inventory\Services\InventoryGuard;
use App\Modules\Inventory\Services\InventoryInquiry;
use App\Modules\Inventory\Services\PhysicalSuitStock;
use App\Modules\Warehouses\Services\WarehouseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class PhysicalSuitController extends Controller
{
    public function index(Request $request, InventoryInquiry $inquiry)
    {
        $fabric = $request->routeIs('physical-stock.fabric');
        $positions = $inquiry->positions($request->only('q', 'warehouse_id', 'quality_status') + [
            'item_type' => $fabric ? 'processed_fabric' : 'finished',
            'hide_zero' => ! $fabric,
        ]);
        $positions->getCollection()->load('lot.item.category', 'lot.item.variant.design', 'lot.item.variant.color');
        $warehouses = WarehouseAccess::restrict(Warehouse::query(), 'warehouses.id')->orderBy('name')->get();

        return view('module.inventory::physical.index', compact('positions', 'warehouses', 'fabric'));
    }

    public function availabilityPdf(Request $request, InventoryInquiry $inquiry, CompanyBranding $branding, TransactionDocumentRenderer $renderer)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'quality_status' => ['nullable', 'in:pending,released,held,rejected'],
        ]);
        $company = Company::find(1);
        $asOf = now($company?->timezone ?? 'Asia/Karachi');
        $rows = $inquiry->readySuitAvailability($filters, $asOf->toDateString());
        $total = $rows->reduce(fn ($sum, $row) => bcadd($sum, $row['available'], 6), '0.000000');
        $logo = $branding->documentLogo();
        $companyContacts = $renderer->companyContacts();
        $html = view('module.inventory::stock-availability-pdf', compact('company', 'asOf', 'rows', 'total', 'logo', 'companyContacts'))->render();

        return $renderer->pdf($html, 'ready-suit-availability-'.$asOf->toDateString().'.pdf', inline: $request->routeIs('physical-stock.availability.print'));
    }

    public function create(Request $request)
    {
        $items = Item::readySuit()->with('category')->orderBy('sku')->get();
        $selectedItem = $request->old('item_id', $request->integer('item'));
        if ($legacyVariant = $request->old('product_variant_id')) {
            $selectedItem = ProductVariant::whereKey($legacyVariant)->value('item_id');
        }
        $old = $request->old();
        $lines = collect($request->old('lines'))
            ->filter(fn ($line) => is_array($line))->take(PhysicalSuitStock::MAX_LINES)->values();
        if ($lines->isEmpty()) {
            $lines->push(array_replace($old, ['item_id' => $selectedItem]));
        }
        $labels = $items->mapWithKeys(fn (Item $item) => [$item->id => $item->readySuitLabel()]);
        $lines = $lines->map(function (array $line) use ($labels) {
            $fields = Arr::only(array_filter($line, 'is_scalar'), [
                'item_id', 'quantity', 'warehouse_location_id', 'quality_status', 'batch_number',
                'volume_reference', 'remarks', 'reference', 'unit_cost',
            ]);
            $fields['itemLabel'] = $labels->get($fields['item_id'] ?? '', '');
            $fields['materials'] = collect($line['materials'] ?? [])->filter(fn ($row) => is_array($row))->take(100)
                ->map(fn ($row) => Arr::only(array_filter($row, 'is_scalar'), ['stock_position_id', 'quantity']))
                ->values();

            return $fields;
        });
        $canCreateItem = $request->user()->can('create', Item::class);
        $categories = $canCreateItem ? ItemCategory::where('is_active', true)->orderBy('name')->get() : collect();
        $materials = WarehouseAccess::atLocation(StockPosition::query())->with('lot.item.baseUnit', 'location.warehouse')->whereHas('lot', fn ($q) => $q->where('quality_status', 'released')->whereHas('item', fn ($q) => $q->where('is_active', true)->where('item_type', '<>', 'finished')))->whereHas('location', fn ($q) => $q->where('location_type', 'internal'))->whereHas('balance', fn ($q) => $q->where('on_hand_quantity', '>', 0))->get();

        return view('module.inventory::physical.create', compact('items', 'lines', 'canCreateItem', 'categories', 'materials'));
    }

    public function storeItem(Request $request, CatalogService $catalog): JsonResponse
    {
        $this->authorize('create', Item::class);
        $fields = $request->validate(Arr::only(CatalogRegistry::rules('items'), ['sku', 'name', 'category_id']));
        $unit = Unit::where('code', 'SUIT')->where('is_active', true)->where('dimension', 'count')->where('decimal_places', 0)->first();
        if (! $unit) {
            InventoryGuard::fail('Set up an active whole-count SUIT unit before creating a ready suit item.', 'base_unit_id');
        }
        $item = $catalog->save('items', $fields + [
            'item_type' => 'finished', 'base_unit_id' => $unit->id,
            'is_stocked' => true, 'track_rolls' => false, 'is_active' => true,
        ]);

        return response()->json(['id' => $item->id, 'label' => $item->readySuitLabel()], 201);
    }

    public function store(PhysicalSuitRequest $request, PhysicalSuitStock $service)
    {
        $input = $request->validated();
        $actor = $request->user()->id;
        $documents = isset($input['lines']) ? $service->confirmLines($actor, $input) : [$service->confirm($actor, $input)];
        $message = count($documents) === 1
            ? 'Physical suit stock confirmed: '.$documents[0]->number.'.'
            : 'Physical suit stock confirmed for '.count($documents).' lines.';

        return redirect()->route('physical-stock.index')->with('status', $message.' Stock and cost history updated.');
    }
}
