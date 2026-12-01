<?php

namespace App\Modules\Sales\Services;

use App\Models\Company;
use App\Models\Document;
use App\Models\PaymentTerm;
use App\Models\Warehouse;
use App\Modules\Core\Services\TransactionDocument;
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
                $unit = $item->baseUnit->code;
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
                $grossTotal = bcadd($grossTotal, bcmul($line->quantity, $line->unit_price, 4), 4);
                $discountTotal = bcadd($discountTotal, $line->discount_amount, 4);
            }
        }
        $meta = ['Document date' => $document->document_date->format('d M Y'), 'Customer' => $customer->party->legal_name.' / '.$customer->party->code, 'Contact' => $customer->party->phone, 'Address' => $h->ship_to_snapshot ?? $h->billing_address_snapshot ?? $h->invoice?->billing_address_snapshot];
        if ($kind === 'invoice') {
            $meta['Due date'] = $h->due_on->format('d M Y');
            if ($h->is_direct_sale) {
                $open = \App\Models\PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $document->id))->first();
                $paid = $open && bccomp(app(\App\Modules\Accounting\Services\FinanceService::class)->outstanding($open->id), '0', 4) === 0;
                $meta['Payment status'] = $paid ? 'PAID' : 'CREDIT / OUTSTANDING';
                $meta['Stock effect'] = 'None (direct commercial sale)';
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

        $paymentNote = $kind === 'invoice' && $h->is_direct_sale && $h->direct_payment_mode === 'cash'
            ? 'Cash receipt was recorded and applied with this sale.'
            : 'Payments are recorded in Accounting & finance.';

        return ['document' => $document, 'module' => 'sales', 'kind' => $kind, 'company' => Company::find(1), 'logo' => app(TransactionDocument::class)->logo(), 'title' => $kind === 'invoice' && $h->is_direct_sale ? 'Sale Invoice' : $document->type->name, 'meta' => $meta, 'columns' => $columns, 'rows' => $rows, 'total' => $kind === 'return' ? null : $total, 'notes' => trim(($h->notes ?? $h->reason ?? '').' | '.$paymentNote.' Tax calculation is not enabled. Physical returns require a separate commercial credit.', ' |'), 'directSaleInvoice' => $kind === 'invoice' && $h->is_direct_sale, 'summaryTotals' => $kind === 'invoice' && $h->is_direct_sale ? ['Gross total' => $grossTotal, 'Total discount' => $discountTotal, 'Net invoice total' => $total] : null];
    }

    private function decimal(string $value, bool $price = false): string
    {
        $value = rtrim(rtrim(bcadd($value, '0', $price ? 8 : 6), '0'), '.');

        return $price && ! str_contains($value, '.') ? $value.'.00' : $value;
    }
}
