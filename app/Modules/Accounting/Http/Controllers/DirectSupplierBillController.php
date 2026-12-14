<?php

namespace App\Modules\Accounting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DirectSupplierBill;
use App\Models\PartyRole;
use App\Modules\Accounting\Http\Requests\DirectSupplierBillRequest;
use App\Modules\Accounting\Services\DirectSupplierBilling;
use App\Modules\Core\Services\TransactionListSummary;
use Illuminate\Http\Request;

class DirectSupplierBillController extends Controller
{
    public function index(TransactionListSummary $summary)
    {
        $bills = DirectSupplierBill::with('document.type')->latest('document_id')->paginate(10);
        $summaries = $summary->forDocuments($bills->pluck('document'));

        return view('module.accounting::direct-supplier-bills.index', compact('bills', 'summaries'));
    }

    public function create()
    {
        return $this->form();
    }

    public function store(DirectSupplierBillRequest $request, DirectSupplierBilling $billing)
    {
        $billing->confirm($request->user()->id, $request->validated());

        return to_route('finance.direct-supplier-bills.index')->with('status', 'Direct supplier bill confirmed.');
    }

    public function edit(DirectSupplierBill $bill)
    {
        abort_unless($bill->document->status === 'posted', 404);

        return $this->form($bill->load('lines'));
    }

    public function update(DirectSupplierBillRequest $request, DirectSupplierBill $bill, DirectSupplierBilling $billing)
    {
        $replacement = $billing->confirm($request->user()->id, $request->validated(), $bill);

        return to_route('finance.show', $replacement)->with('status', 'Corrected supplier bill confirmed. The original is retained in history.');
    }

    public function destroy(Request $request, DirectSupplierBill $bill, DirectSupplierBilling $billing)
    {
        $data = $request->validate(['idempotency_key' => 'required|uuid', 'correction_date' => 'nullable|date_format:Y-m-d']);
        $billing->reverse($request->user()->id, $bill, $data['idempotency_key'], $data['correction_date'] ?? null);

        return to_route('finance.direct-supplier-bills.index')->with('status', 'Supplier bill deleted by reversal.');
    }

    private function form(?DirectSupplierBill $bill = null)
    {
        $suppliers = PartyRole::with('party')->where('is_active', true)
            ->whereHas('type', fn ($query) => $query->where('code', 'supplier')->where('is_active', true))
            ->whereHas('party', fn ($query) => $query->where('is_active', true))
            ->whereHas('supplierProfile')->get()->sortBy('party.legal_name');

        return view('module.accounting::direct-supplier-bills.form', compact('bill', 'suppliers'));
    }
}
