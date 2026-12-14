<?php

namespace App\Modules\Accounting\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Modules\Accounting\Http\Requests\MoneyTransferRequest;
use App\Modules\Accounting\Services\MoneyTransfer;
use App\Modules\Inventory\Services\InventoryGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MoneyTransferController extends Controller
{
    public function index(MoneyTransfer $service): View
    {
        $today = InventoryGuard::businessDate();
        $accounts = $service->accounts($today);
        $setupMessage = $service->isConfigured() ? null : MoneyTransfer::SETUP_MESSAGE;
        $transfers = Document::with('journal.lines')
            ->whereHas('type', fn ($query) => $query->where('code', MoneyTransfer::DOCUMENT_CODE))
            ->whereIn('status', ['posted', 'reversed'])
            ->orderByDesc('document_date')->orderByDesc('id')->paginate(10);

        return view('module.accounting::finance.money-transfer', compact('accounts', 'today', 'transfers', 'setupMessage'));
    }

    public function store(MoneyTransferRequest $request, MoneyTransfer $service): RedirectResponse
    {
        $transfer = $service->confirm($request->user()->id, $request->validated());

        return to_route('finance.money-transfers.index')->with('status', "Money Transfer {$transfer->number} confirmed.");
    }
}
