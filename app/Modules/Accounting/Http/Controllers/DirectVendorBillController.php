<?php

namespace App\Modules\Accounting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\DirectVendorBill;
use App\Models\PartyRole;
use App\Models\ProcessingService;
use App\Modules\Accounting\Http\Requests\DirectVendorBillRequest;
use App\Modules\Accounting\Services\DirectVendorBilling;
use App\Modules\Core\Services\TransactionListSummary;

class DirectVendorBillController extends Controller
{
    public function index()
    {
        $bills = DirectVendorBill::with('document', 'vendor.party', 'lines')
            ->latest('document_id')->paginate(10);
        $summaries = app(TransactionListSummary::class)->forDirectVendorBills($bills);

        return view('module.accounting::direct-vendor-bills.index', compact('bills', 'summaries'));
    }

    public function create()
    {
        $vendors = PartyRole::with('party')->where('is_active', true)
            ->whereHas('type', fn ($q) => $q->where('code', 'vendor')->where('is_active', true))
            ->whereHas('party', fn ($q) => $q->where('is_active', true))
            ->whereHas('vendorProfile')->get()->sortBy('party.legal_name');
        $services = ProcessingService::with('billingUnit')->where('is_active', true)
            ->whereHas('billingUnit', fn ($q) => $q->where('is_active', true))->orderBy('name')->get();
        $banks = BankAccount::where('is_active', true)->whereHas('ledgerAccount', fn ($q) => $q->where('is_active', true)
            ->where('is_postable', true)->where('account_type', 'asset')->where('control_type', 'bank_cash'))->orderBy('name')->get();

        return view('module.accounting::direct-vendor-bills.create', compact('vendors', 'services', 'banks'));
    }

    public function store(DirectVendorBillRequest $request, DirectVendorBilling $billing)
    {
        $billing->confirm($request->user()->id, $request->validated());

        return to_route('finance.direct-vendor-bills.index')->with('status', 'Direct vendor bill confirmed.');
    }
}
