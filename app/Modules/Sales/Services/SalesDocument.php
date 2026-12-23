<?php

namespace App\Modules\Sales\Services;

use App\Models\Company;
use App\Models\Document;
use App\Models\PartyOpenItem;
use App\Models\PaymentTerm;
use App\Models\Warehouse;
use App\Modules\Accounting\Services\FinanceReports;
use App\Modules\Accounting\Services\FinanceService;
use App\Modules\Core\Services\TransactionDocument;
use App\Modules\Inventory\Support\Decimal;
use Illuminate\Support\Facades\Gate;

class SalesDocument
{
    public function data(Document $document): array
    {
        Gate::authorize('sales.view', $document);
        $s = app(SalesService::class);
        $kind = $s->kind($document);
        $h = $s->header($document);
        $customer = $kind === 'credit' ? $h->invoice->customer : $h->customer;
        $rows = [];
        $total = '0';
        $grossTotal = '0.0000';
        $discountTotal = '0.0000';
        foreach ($h->lines as $line) {
            if ($kind === 'order') {
                $item = $line->item;
                $qty = $line->quantity;
                $unit = $line->unit->code;
                $reference = $line->description;
                $money = $s->net($line);
            } elseif ($kind === 'dispatch') {
                $item = $line->orderLine?->item ?? $line->directItem;
                $qty = $line->base_quantity;
                $unit = $item->baseUnit->code;
                $reference = ($line->sales_order_line_id ? $line->orderLine->order->document->number : 'Direct dispatch').' / '.$line->position->lot->lot_number;
                $money = $line->net_revenue_amount;
            } elseif ($kind === 'invoice') {
                $item = $line->item;
                $qty = $line->quantity;
                $unit = $line->unit->code;
                $reference = $h->is_direct_sale ? 'Direct sale / no stock movement' : $line->matches->map(fn ($m) => $m->dispatchLine->dispatch->document->number)->implode(', ');
                $money = $line->net_amount;
            } elseif ($kind === 'return') {
                $item = $line->dispatchLine->orderLine?->item ?? $line->dispatchLine->directItem;
                $qty = $line->base_quantity;
                $unit = $item->baseUnit->code;
                $reference = $line->dispatchLine->dispatch->document->number.' / '.$line->condition_code;
                $money = null;
            } else {
                $item = $line->match->line->item;
                $qty = $line->credited_base_quantity;
                $unit = $item->baseUnit->code;
                $reference = $h->invoice->document->number.' / '.$h->credit_kind;
                $money = $line->net_amount;
            }
            $row = [$item->sku."\n".$item->name];
            if (! ($kind === 'invoice' && $h->is_direct_sale)) {
                $row[] = $reference;
            }
            $row[] = $this->decimal($qty);
            $row[] = $unit;
            if (in_array($kind, ['order', 'invoice'])) {
                $row[] = $this->decimal($line->unit_price, true);
                $row[] = $line->discount_amount;
            }
            $row[] = $money === null ? 'Physical return only' : $money;
            $rows[] = $row;
            $total = bcadd($total, $money ?? '0', 4);
            if ($kind === 'invoice' && $h->is_direct_sale) {
                $grossTotal = bcadd($grossTotal, Decimal::round(bcmul($line->quantity, $line->unit_price, 14)), 4);
                $discountTotal = bcadd($discountTotal, $line->discount_amount, 4);
            }
        }
        $meta = ['Document date' => $document->document_date->format('d M Y'), 'Customer' => $customer->party->legal_name.' / '.$customer->party->code, 'Contact' => $customer->party->phone, 'Address' => $h->ship_to_snapshot ?? $h->billing_address_snapshot ?? $h->invoice?->billing_address_snapshot];
        if ($kind === 'invoice') {
            $meta['Due date'] = $h->due_on->format('d M Y');
            $meta['Previous outstanding'] = 'PKR '.app(FinanceReports::class)->customerReceivableBeforeInvoice($customer, $document);
            if ($h->is_direct_sale) {
                $open = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $document->id))->first();
                $outstanding = $open ? app(FinanceService::class)->outstanding($open->id) : $total;
                $paidAmount = bcsub($total, $outstanding, 4);
                $meta['Payment status'] = bccomp($outstanding, '0', 4) === 0 ? 'PAID' : (bccomp($paidAmount, '0', 4) > 0 ? 'PARTIALLY PAID' : 'CREDIT / OUTSTANDING');
            }
        }
        if ($h->payment_term_id) {
            $meta['Payment terms'] = PaymentTerm::find($h->payment_term_id)?->name;
        }
        if ($kind === 'dispatch') {
            $warehouseNames = $h->lines->map(fn ($line) => $line->position->location->warehouse->name)->unique()->values();
            $meta['Warehouse'] = $h->warehouse_id ? Warehouse::find($h->warehouse_id)?->name : ($warehouseNames->count() === 1 ? $warehouseNames->first() : 'Multiple warehouses');
            $meta['Carrier / tracking'] = trim(($h->carrier ?? '').' / '.($h->tracking_reference ?? ''), ' /');
        }
        $columns = in_array($kind, ['order', 'invoice']) ? ['Item', 'Source / description', 'Quantity', 'Unit', 'PKR / unit', 'Discount PKR', 'Net PKR'] : ['Item', 'Source / details', 'Quantity', 'Unit', 'Net PKR'];
        if ($kind === 'invoice' && $h->is_direct_sale) {
            $columns = ['Item', 'Quantity', 'Unit', 'PKR / unit', 'Discount PKR', 'Net PKR'];
        }

        $paymentNote = 'Payments are recorded in Accounting & finance.';
        $summaryTotals = null;
        if ($kind === 'invoice' && $h->is_direct_sale) {
            $open ??= PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $document->id))->first();
            $outstanding ??= $open ? app(FinanceService::class)->outstanding($open->id) : $total;
            $paidAmount ??= bcsub($total, $outstanding, 4);
            $paymentNote = bccomp($paidAmount, '0', 4) > 0
                ? 'Cash receipt of PKR '.$paidAmount.' was recorded and applied; PKR '.$outstanding.' remains due.'
                : 'No payment has been applied; PKR '.$outstanding.' remains due.';
            $summaryTotals = ['Gross total' => $grossTotal, 'Total discount' => $discountTotal, 'Net invoice total' => $total, 'Amount paid' => $paidAmount, 'Balance remaining' => $outstanding];
        }

        $title = $document->type->name;
        if ($kind === 'invoice' && $h->is_direct_sale) {
            $title = $h->is_grey_fabric_sale ? 'Grey Fabric Sale Invoice' : 'Sale Invoice';
        }

        return ['document' => $document, 'module' => 'sales', 'kind' => $kind, 'company' => Company::find(1), 'logo' => app(TransactionDocument::class)->logo(), 'title' => $title, 'meta' => $meta, 'columns' => $columns, 'rows' => $rows, 'total' => $kind === 'return' ? null : $total, 'notes' => trim(($h->notes ?? $h->reason ?? '').' | '.$paymentNote.' Tax calculation is not enabled. Physical returns require a separate commercial credit.', ' |'), 'directSaleInvoice' => $kind === 'invoice' && $h->is_direct_sale, 'summaryTotals' => $summaryTotals];
    }

    private function decimal(string $value, bool $price = false): string
    {
        $value = rtrim(rtrim(bcadd($value, '0', $price ? 8 : 6), '0'), '.');

        return $price && ! str_contains($value, '.') ? $value.'.00' : $value;
    }
}
