<?php

namespace App\Modules\Sales\Services;

use App\Models\AuditEvent;
use App\Models\BankAccount;
use App\Models\CustomerProfile;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Item;
use App\Models\LedgerAccount;
use App\Models\PartyOpenItem;
use App\Models\PartyRole;
use App\Models\PostingAccount;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Modules\Accounting\Services\FinanceService;
use App\Modules\Accounting\Services\SourceJournal;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Inventory\Services\InventoryGuard as G;
use App\Modules\Inventory\Support\Decimal as D;
use App\Modules\Purchasing\Services\PurchaseDocuments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DirectSaleService
{
    public function __construct(
        private PurchaseDocuments $documents,
        private SourceJournal $journals,
        private FinanceService $finance,
        private SalesService $sales,
        private AuditLogger $audit,
    ) {}

    public function confirm(int $actor, array $data): Document
    {
        return DB::transaction(function () use ($actor, $data) {
            G::company();
            G::actor($actor, 'sales.documents.confirm');
            $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR), true);
            $existing = Document::with('type')->where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
            if ($existing) {
                if ($existing->type->code !== SalesService::TYPES['invoice'] || $existing->status !== 'posted' || ! hash_equals($existing->payload_hash ?? '', $hash) || ! SalesInvoice::whereKey($existing->id)->where('is_direct_sale', true)->exists()) {
                    G::fail('This request key already belongs to a different transaction.');
                }

                return $existing;
            }

            $customer = PartyRole::with('party', 'type')->lockForUpdate()->findOrFail($data['customer_party_role_id']);
            $profile = CustomerProfile::whereKey($customer->id)->lockForUpdate()->first();
            if (! $customer->is_active || ! $customer->party->is_active || ! $customer->type->is_active || $customer->type->code !== 'customer' || ! $profile) {
                G::fail('Choose an active shared Customer role and profile.', 'customer_party_role_id');
            }

            [$year, $period] = $this->documents->calendar($data['document_date']);
            $type = DocumentType::where('code', SalesService::TYPES['invoice'])->where('is_active', true)->firstOrFail();
            $total = '0.0000';
            $prepared = [];
            foreach ($data['lines'] as $row) {
                $item = Item::with('baseUnit')->lockForUpdate()->findOrFail($row['item_id']);
                if (! $item->is_active || $item->item_type !== 'finished' || ! $item->baseUnit?->is_active || $item->baseUnit->code !== 'SUIT') {
                    G::fail('Direct sale items must be active finished items measured in SUIT.', 'lines');
                }
                $quantity = D::input((string) $row['quantity']);
                $price = D::input((string) $row['unit_price'], 8);
                $gross = D::round(bcmul($quantity, $price, 14));
                $discount = $this->discount($gross, $row['discount_type'] ?? null, $row['discount_value'] ?? null, 'lines');
                $net = bcsub($gross, $discount, 4);
                if (bccomp($net, '0', 4) <= 0) {
                    G::fail('Each direct sale line must have a positive net amount after discount.', 'lines');
                }
                $prepared[] = compact('item', 'quantity', 'price', 'gross', 'discount', 'net');
                $total = bcadd($total, $net, 4);
            }
            $overallDiscount = $this->discount($total, $data['overall_discount_type'] ?? null, $data['overall_discount_value'] ?? null, 'overall_discount_value');
            if (bccomp($overallDiscount, '0', 4) > 0) {
                $remaining = $overallDiscount;
                $baseTotal = $total;
                $last = array_key_last($prepared);
                foreach ($prepared as $i => &$row) {
                    $share = $i === $last ? $remaining : D::round(bcdiv(bcmul($overallDiscount, $row['net'], 8), $baseTotal, 8));
                    if (bccomp($share, $row['net'], 4) >= 0) {
                        G::fail('Overall discount must leave every item with a positive net amount.', 'overall_discount_value');
                    }
                    $row['discount'] = bcadd($row['discount'], $share, 4);
                    $row['net'] = bcsub($row['net'], $share, 4);
                    $remaining = bcsub($remaining, $share, 4);
                }
                unset($row);
                $total = bcsub($total, $overallDiscount, 4);
            }
            if ($data['payment_mode'] === 'credit') {
                $this->sales->assertDirectCredit($customer, $total);
            }

            $doc = Document::create([
                'document_type_id' => $type->id, 'document_date' => $data['document_date'],
                'financial_year_id' => $year->id, 'accounting_period_id' => $period->id,
                'created_by' => $actor, 'idempotency_key' => $data['idempotency_key'],
                'status' => 'draft', 'lock_version' => 0,
            ]);
            $invoice = SalesInvoice::create([
                'document_id' => $doc->id, 'customer_party_role_id' => $customer->id,
                'is_direct_sale' => true, 'direct_payment_mode' => $data['payment_mode'],
                'due_on' => $data['document_date'], 'payment_term_id' => $profile->payment_term_id,
                'billing_address_snapshot' => $customer->party->legal_name,
                'customer_reference' => $data['customer_reference'] ?? null,
                'net_amount' => $total, 'tax_amount' => 0, 'rounding_amount' => 0,
                'gross_amount' => $total, 'notes' => $data['notes'] ?? null,
            ]);
            foreach ($prepared as $i => $row) {
                SalesInvoiceLine::create([
                    'document_id' => $doc->id, 'line_no' => $i + 1, 'sales_order_line_id' => null,
                    'item_id' => $row['item']->id, 'description' => $row['item']->name,
                    'unit_id' => $row['item']->base_unit_id, 'quantity' => $row['quantity'],
                    'base_quantity' => $row['quantity'], 'conversion_factor' => 1,
                    'unit_price' => $row['price'], 'discount_amount' => $row['discount'],
                    'net_amount' => $row['net'], 'tax_amount' => 0, 'gross_amount' => $row['net'],
                ]);
            }

            $receivable = $this->account('customer_receivable');
            $this->journals->post($doc, [$receivable => $total, $this->account('sales_revenue') => D::negative($total, 4)], 'operational', $customer->party_id, $customer->id, $data['document_date']);
            $this->documents->finish($doc, $actor, $data['idempotency_key'], $hash);

            if ($data['payment_mode'] === 'cash') {
                $openItem = PartyOpenItem::whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $doc->id)->where('ledger_account_id', $receivable))->firstOrFail();
                $receipt = $this->finance->confirmSaleReceipt($actor, [
                    'document_date' => $data['document_date'], 'idempotency_key' => (string) Str::uuid(),
                    'description' => 'Cash received with direct sale invoice #'.$doc->id,
                    'reference' => $data['customer_reference'] ?? null, 'party_role_id' => $customer->id,
                    'bank_account_id' => $data['bank_account_id'], 'settlement_account_id' => $receivable,
                    'amount' => $total, 'apply_to_open_item_id' => $openItem->id,
                    'apply_amount' => $total,
                ]);
            }

            $this->audit->record('documents', $doc->id, 'stock_neutral_direct_sale_confirmed', null, [
                'payment_mode' => $data['payment_mode'], 'amount' => $total,
                'stock_effect' => 'none', 'receipt_document_id' => $receipt->id ?? null,
            ], $actor, $doc->id);

            return $doc->fresh();
        }, 3);
    }

    private function account(string $purpose): int
    {
        $account = LedgerAccount::find(PostingAccount::where('purpose_code', $purpose)->value('ledger_account_id'));
        $valid = $purpose === 'customer_receivable'
            ? $account?->control_type === 'party_receivable' && $account?->account_type === 'asset'
            : $account?->control_type === 'none' && $account?->account_type === 'income';
        if (! $account || ! $account->is_active || ! $account->is_postable || ! $valid) {
            G::fail('Configure a valid posting account: '.$purpose);
        }

        return $account->id;
    }

    private function discount(string $base, ?string $type, mixed $value, string $field): string
    {
        if (! $type || $value === null || $value === '') {
            return '0.0000';
        }
        $amount = $type === 'percent'
            ? D::round(bcdiv(bcmul($base, D::input((string) $value, 4), 8), '100', 8))
            : D::round(D::input((string) $value, 4));
        if (bccomp($amount, $base, 4) >= 0) {
            G::fail('Discount must be less than the amount being discounted.', $field);
        }

        return $amount;
    }
}
