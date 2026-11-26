<?php

namespace App\Modules\Accounting\Services;

use App\Models\BankAccount;
use App\Models\DirectVendorBill;
use App\Models\Document;
use App\Models\LedgerAccount;
use App\Models\PartyOpenItem;
use App\Models\Payment;
use App\Models\ProcessingService;
use App\Modules\Inventory\Services\InventoryGuard as Guard;
use App\Modules\Inventory\Support\Decimal;
use App\Modules\Purchasing\Services\PurchaseDocuments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class DirectVendorBilling
{
    public function __construct(private FinanceService $finance, private PurchaseDocuments $accounts) {}

    public static function rules(): array
    {
        return [
            'idempotency_key' => 'required|uuid',
            'document_date' => 'required|date_format:Y-m-d',
            'due_on' => 'nullable|date_format:Y-m-d|after_or_equal:document_date',
            'reference' => 'nullable|string|max:100',
            'vendor_party_role_id' => 'required|integer|exists:party_roles,id',
            'lines' => 'required|array|min:1|max:100',
            'lines.*' => 'required|array:processing_service_id,fabric_component,description,quantity,unit_price_pkr,discount_pkr',
            'lines.*.processing_service_id' => 'required|integer|exists:processing_services,id',
            'lines.*.fabric_component' => 'required|string|max:100',
            'lines.*.description' => 'nullable|string|max:500',
            'lines.*.quantity' => 'required|decimal:0,6|gt:0|lt:1000000000000',
            'lines.*.unit_price_pkr' => 'required|decimal:0,8|gt:0|lt:1000000000000',
            'lines.*.discount_pkr' => 'nullable|decimal:0,4|min:0|lt:10000000000000000',
            'payment_amount' => 'required_with:bank_account_id,payment_reference|nullable|decimal:0,4|gt:0|lt:10000000000000000',
            'bank_account_id' => 'required_with:payment_amount|nullable|integer|exists:bank_accounts,id',
            'payment_reference' => 'nullable|string|max:100',
        ];
    }

    public static function paymentKey(Document $document): string
    {
        return Uuid::uuid5(Uuid::NAMESPACE_URL, 'textile:direct-vendor-bill:payment:'.$document->idempotency_key)->toString();
    }

    public function summary(Document $document): array
    {
        $payment = Document::where('idempotency_key', self::paymentKey($document))->first();
        $paidNow = $payment ? Payment::findOrFail($payment->id)->gross_amount : null;

        return [
            'payment' => $payment,
            'paidNow' => $paidNow,
            'outstanding' => $this->finance->outstanding($this->payable($document)->id),
        ];
    }

    public function confirm(int $actor, array $input): Document
    {
        $data = validator($input, self::rules())->validate();
        $data['kind'] = 'direct_vendor_bill';
        $data['description'] = 'Direct vendor services';
        $data['reference'] = filled($data['reference'] ?? null) ? Str::upper(Str::squish($data['reference'])) : null;
        $data['due_on'] ??= $data['document_date'];
        $data['lines'] = array_values($data['lines']);

        return DB::transaction(function () use ($actor, $data) {
            $bill = $this->finance->execute($actor, $data, fn (Document $doc) => $this->postBill($doc, $data));
            if (isset($data['payment_amount']) && ! Document::where('idempotency_key', self::paymentKey($bill))->exists()) {
                $this->pay($actor, $bill, $data);
            }

            return $bill;
        }, 3);
    }

    private function postBill(Document $doc, array $data): void
    {
        $vendor = $this->finance->role($data['vendor_party_role_id']);
        if ($vendor->type->code !== 'vendor') {
            Guard::fail('Select an active vendor role.');
        }
        if ($data['reference'] !== null && DirectVendorBill::where('vendor_party_role_id', $vendor->id)->where('reference', $data['reference'])->exists()) {
            Guard::fail('This vendor invoice reference is already recorded on a direct bill.');
        }

        $total = '0.0000';
        $lines = [];
        foreach ($data['lines'] as $index => $input) {
            $service = ProcessingService::with('billingUnit')->lockForUpdate()->findOrFail($input['processing_service_id']);
            $unit = $service->billingUnit;
            if (! $service->is_active || ! $unit->is_active) {
                Guard::fail('Choose an active service with an active billing unit.');
            }
            $quantity = Decimal::input($input['quantity']);
            if (bccomp($quantity, bcadd($quantity, '0', min($unit->decimal_places, 6)), 6) !== 0) {
                Guard::fail('Line '.($index + 1).' exceeds the quantity precision of '.$unit->code.'.');
            }
            $rate = Decimal::input($input['unit_price_pkr'], 8);
            $discount = bcadd($input['discount_pkr'] ?? '0', '0', 4);
            $gross = Decimal::round(bcmul($quantity, $rate, 14));
            $net = bcsub($gross, $discount, 4);
            if (bccomp($net, '0', 4) < 0 || bccomp($gross, '10000000000000000', 4) >= 0) {
                Guard::fail('Line '.($index + 1).' has a discount above its gross amount or exceeds the supported amount.');
            }
            $total = bcadd($total, $net, 4);
            $lines[] = [
                'line_no' => $index + 1, 'processing_service_id' => $service->id, 'service_name' => $service->name,
                'unit_id' => $unit->id, 'unit_code' => $unit->code, 'fabric_component' => $input['fabric_component'],
                'description' => $input['description'] ?? null, 'quantity' => $quantity, 'unit_price_pkr' => $rate,
                'discount_pkr' => $discount, 'net_pkr' => $net,
            ];
        }
        if (bccomp($total, '0', 4) <= 0 || bccomp($total, '10000000000000000', 4) >= 0) {
            Guard::fail('The bill total must be positive and within the supported amount.');
        }
        if (isset($data['payment_amount']) && bccomp($data['payment_amount'], $total, 4) > 0) {
            Guard::fail('Pay now cannot exceed the bill total.');
        }

        $expense = $this->accounts->account('direct_vendor_service_expense');
        if (LedgerAccount::findOrFail($expense)->account_type !== 'expense') {
            Guard::fail('Configure an expense account for direct vendor services.');
        }
        $bill = DirectVendorBill::create([
            'document_id' => $doc->id, 'vendor_party_role_id' => $vendor->id, 'total_pkr' => $total,
            'due_on' => $data['due_on'], 'reference' => $data['reference'],
        ]);
        $bill->lines()->createMany($lines);
        $description = $data['reference'] === null ? $data['description'] : $data['description'].' / '.$data['reference'];
        $this->finance->writeJournal($doc, [
            ['ledger_account_id' => $expense, 'debit' => $total, 'credit' => '0'],
            ['ledger_account_id' => $this->accounts->account('supplier_payable'), 'party_id' => $vendor->party_id,
                'party_role_id' => $vendor->id, 'due_on' => $data['due_on'], 'debit' => '0', 'credit' => $total],
        ], 'operational', $description);
    }

    private function pay(int $actor, Document $bill, array $data): void
    {
        $open = $this->payable($bill);
        $bank = BankAccount::lockForUpdate()->findOrFail($data['bank_account_id']);
        $this->finance->confirm($actor, [
            'kind' => 'payment', 'document_date' => $data['document_date'], 'idempotency_key' => self::paymentKey($bill),
            'description' => 'Payment for direct vendor bill '.$bill->number, 'reference' => $data['payment_reference'] ?? $bill->number,
            'party_role_id' => $data['vendor_party_role_id'], 'bank_account_id' => $bank->id,
            'settlement_account_id' => $open->journalLine->ledger_account_id, 'amount' => $data['payment_amount'],
            'method' => $bank->account_kind === 'cash' ? 'cash' : 'bank_transfer',
            'apply_to_open_item_id' => $open->id, 'apply_amount' => $data['payment_amount'],
        ]);
    }

    private function payable(Document $bill): PartyOpenItem
    {
        return PartyOpenItem::with('journalLine')->whereHas('journalLine', fn ($q) => $q->where('journal_entry_id', $bill->id)->where('credit', '>', 0))->sole();
    }
}
