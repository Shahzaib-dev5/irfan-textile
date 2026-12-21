<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Modules\Core\Services\TransactionListSummary;
use App\Modules\Inventory\Services\InventoryGuard as G;
use App\Modules\Sales\Http\Requests\WarehouseSaleRequest;
use App\Modules\Sales\Services\SalesService;
use App\Modules\Sales\Services\SalesWorkspace;
use App\Modules\Sales\Services\WarehouseSaleCorrection;
use App\Modules\Warehouses\Services\WarehouseAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WarehouseSaleController extends Controller
{
    public function __construct(private SalesWorkspace $workspace, private WarehouseSaleCorrection $corrections) {}

    public function index(Request $request, TransactionListSummary $summary)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:draft,posted,cancelled,reversed']);
        $records = WarehouseAccess::documents(Document::query())
            ->whereHas('salesDispatch', fn ($q) => $q->whereHas('lines', fn ($lines) => $lines->whereNotNull('direct_item_id'))
                ->whereDoesntHave('lines', fn ($lines) => $lines->whereNotNull('sales_order_line_id')))
            ->with('salesDispatch.lines.invoiceMatches.line', 'type')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, fn ($q, $search) => $q->where(fn ($match) => $match
                ->where('number', 'like', '%'.$search.'%')
                ->orWhereHas('salesDispatch.customer.party', fn ($party) => $party->where('legal_name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%'))))
            ->latest('id')->paginate(10)->withQueryString();

        $invoiceIds = $records->getCollection()->flatMap(fn ($record) => $record->salesDispatch->lines
            ->flatMap->invoiceMatches->map(fn ($match) => $match->line->document_id))->unique();
        $invoices = WarehouseAccess::documents(Document::whereIn('id', $invoiceIds))
            ->whereIn('status', ['posted', 'reversed'])->get()->keyBy('id');

        return view('module.sales::warehouse-sales', [
            'records' => $records,
            'summaries' => $summary->forDocuments($records),
            'invoices' => $invoices,
        ]);
    }

    public function edit(Request $request, Document $document)
    {
        Gate::authorize('sales.view', $document);
        $dispatch = $this->corrections->dispatch($document);
        abort_unless(in_array($document->status, ['draft', 'posted']), 409);
        $posted = $document->status === 'posted';
        if ($posted) {
            $this->corrections->assertPostedPermission($request->user()->id);
        }
        $customer = $request->validate(['customer' => 'nullable|integer'])['customer'] ?? null;
        $customer = $request->has('customer') ? ($customer ? (int) $customer : null) : $dispatch->customer_party_role_id;
        if (! $request->has('customer') && ! $this->workspace->customers()->contains('id', $customer)) {
            $customer = null;
        }
        $restored = [];
        if ($posted) {
            foreach ($dispatch->lines as $line) {
                $position = $line->stock_position_id;
                $restored[$position] = bcadd($restored[$position] ?? '0', $line->base_quantity, 6);
            }
        }

        return view('module.sales::warehouse-sale-form', $this->workspace->form('dispatch', $customer, null, true, $restored) + [
            'editing' => $document,
            'defaults' => [
                'document_date' => $posted ? G::businessDate() : $document->document_date->format('Y-m-d'),
                'warehouse_id' => $dispatch->warehouse_id,
                'ship_to_snapshot' => $customer === $dispatch->customer_party_role_id ? $dispatch->ship_to_snapshot : null,
                'carrier' => $dispatch->carrier,
                'tracking_reference' => $dispatch->tracking_reference,
                'notes' => $dispatch->notes,
                'lines' => $dispatch->lines->sortBy('line_no')->map(fn ($line) => [
                    'item_id' => $line->direct_item_id,
                    'stock_position_id' => $line->stock_position_id,
                    'base_quantity' => bcadd($line->base_quantity, '0', 0),
                    'unit_price' => $line->direct_unit_price,
                    'discount_amount' => $line->direct_discount_amount,
                    'description' => $line->description,
                ])->values()->all(),
            ],
        ]);
    }

    public function update(WarehouseSaleRequest $request, Document $document, SalesService $sales)
    {
        Gate::authorize('sales.view', $document);
        $data = $request->validated();
        $replacement = $this->corrections->replace($request->user()->id, $document->id, (int) $data['lock_version'], $data);
        if ($invoice = $sales->directDispatchInvoice($replacement)) {
            return to_route('sales.warehouse-sales.index')->with('status', 'Warehouse sale updated. Replacement invoice '.$invoice->number.' is ready.');
        }

        return to_route('sales.warehouse-sales.index')->with('status', 'Updated warehouse sale draft saved.');
    }

    public function destroy(Request $request, Document $document)
    {
        Gate::authorize('sales.view', $document);
        $data = $request->validate(['lock_version' => 'required|integer|min:0']);
        $this->corrections->remove($request->user()->id, $document->id, (int) $data['lock_version']);

        return to_route('sales.warehouse-sales.index')->with('status', $document->status === 'draft'
            ? 'Warehouse sale draft deleted.'
            : 'Warehouse sale voided. Stock and accounting entries were reversed.');
    }
}
