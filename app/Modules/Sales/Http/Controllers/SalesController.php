<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\PartyRole;
use App\Modules\Core\Services\TransactionListSummary;
use App\Modules\Sales\Http\Requests\SalesActionRequest;
use App\Modules\Sales\Http\Requests\SalesDocumentRequest;
use App\Modules\Sales\Services\DirectSaleService;
use App\Modules\Sales\Services\SalesService;
use App\Modules\Sales\Services\SalesWorkspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SalesController extends Controller
{
    public function __construct(private SalesService $sales, private SalesWorkspace $workspace) {}

    public function overview()
    {
        return view('module.sales::overview');
    }

    public function index(Request $r)
    {
        $f = $r->validate(['kind' => 'nullable|in:order,dispatch,invoice,return,credit', 'status' => 'nullable|in:draft,posted,cancelled,reversed', 'q' => 'nullable|string|max:100']);

        $records = $this->workspace->documents($f);
        $summaries = app(TransactionListSummary::class)->forDocuments($records);

        return view('module.sales::index', ['records' => $records, 'kind' => $f['kind'] ?? 'order', 'summaries' => $summaries]);
    }

    public function create(Request $r)
    {
        $f = $r->validate(['kind' => 'required|in:order,dispatch,invoice,return,credit', 'customer' => 'nullable|integer', 'invoice' => 'nullable|integer', 'direct' => 'sometimes|boolean']);

        $direct = $f['kind'] === 'dispatch' && (bool) ($f['direct'] ?? false);

        return view($direct ? 'module.sales::warehouse-sale-form' : 'module.sales::form', $this->workspace->form(
            $f['kind'], isset($f['customer']) ? (int) $f['customer'] : null, isset($f['invoice']) ? (int) $f['invoice'] : null, $direct,
        ));
    }

    public function items(Request $r)
    {
        $f = $r->validate(['q' => 'nullable|string|max:100']);

        return response()->json($this->workspace->items($f['q'] ?? ''));
    }

    public function availability()
    {
        return view('module.sales::availability', ['positions' => $this->workspace->positions()]);
    }

    public function history(PartyRole $customer)
    {
        $data = $this->workspace->history($customer);
        $documents = $data['records']->getCollection()->merge($data['customerLedger']->getCollection()->pluck('document'));
        $data['summaries'] = app(TransactionListSummary::class)->forDocuments($documents);

        return view('module.sales::history', $data);
    }

    public function store(SalesDocumentRequest $r)
    {
        $d = $r->input('intent') === 'confirm' ? $this->sales->confirm($r->user()->id, $r->validated()) : $this->sales->save($r->user()->id, $r->validated());

        if ($invoice = $this->sales->directDispatchInvoice($d)) {
            return to_route('sales.warehouse-sales.index')->with('status', 'Warehouse sale confirmed. Invoice '.$invoice->number.' is ready.');
        }

        return redirect()->route('sales.show', $d)->with('status', $d->status === 'posted' ? 'Sales entry confirmed.' : 'Saved for later. Review the preview, then confirm.');
    }

    public function show(Document $document, DirectSaleService $directSales)
    {
        Gate::authorize('sales.view', $document);

        $detail = $this->workspace->detail($document);
        if ($detail['kind'] === 'invoice' && $detail['header']->is_grey_fabric_sale && request()->user()->hasPermissionTo('accounting.finance.view')) {
            $detail['receipt'] = $directSales->linkedReceipt($detail['header']);
        }

        return view('module.sales::show', $detail);
    }

    public function action(SalesActionRequest $r, Document $document, string $action)
    {
        Gate::authorize('sales.view', $document);
        $d = $r->validated();
        if ($action === 'post') {
            $posted = $this->sales->post($r->user()->id, $document->id, $d['key'] ?? '', (int) $d['lock_version']);
            if ($invoice = $this->sales->directDispatchInvoice($posted)) {
                return to_route('sales.warehouse-sales.index')->with('status', 'Warehouse sale confirmed. Invoice '.$invoice->number.' is ready.');
            }

            return back()->with('status', 'Sales action completed.');
        }

        match ($action) {
            'cancel' => $this->sales->cancel($r->user()->id, $document->id, (int) $d['lock_version'], $d['reason'] ?? ''),
            'close' => $this->sales->close($r->user()->id, $document->id, $d['reason'] ?? ''),
            'reserve' => $this->sales->reserve($r->user()->id, $document->id, $d),
            'release' => $this->sales->release($r->user()->id, $document->id, $d['reason'] ?? ''),
        };

        return back()->with('status', 'Sales action completed.');
    }

    public function destroy(Request $r, Document $document)
    {
        Gate::authorize('sales.view', $document);
        abort_unless($r->user()->hasPermissionTo('sales.documents.manage'), 403);
        $data = $r->validate(['lock_version' => ['required', 'integer', 'min:0']]);
        $kind = $this->sales->kind($document);
        $this->sales->cancel($r->user()->id, $document->id, (int) $data['lock_version'], 'Draft deleted by operator.');

        return to_route('sales.index', ['kind' => $kind])->with('status', 'Draft deleted. Its audit history was retained.');
    }
}
