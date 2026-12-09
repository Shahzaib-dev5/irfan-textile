<?php

namespace App\Modules\Accounting\Services;

use App\Models\DirectSupplierBill;
use App\Models\Document;
use App\Models\LedgerAccount;
use App\Models\PurchaseInvoice;
use App\Modules\Inventory\Services\InventoryGuard as Guard;
use App\Modules\Inventory\Support\Decimal;
use App\Modules\Purchasing\Services\PurchaseDocuments;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class DirectSupplierBilling
{
    public function __construct(private FinanceService $finance, private PurchaseDocuments $accounts) {}

    public function confirm(int $actor, array $data, ?DirectSupplierBill $original = null): Document
    {
        $data['kind'] = 'direct_supplier_bill';
        $data['description'] = 'Direct textile purchase';
        $data['reference'] = filled($data['reference'] ?? null) ? Str::upper(Str::squish($data['reference'])) : null;
        if ($data['reference'] !== null && mb_strlen($data['reference']) > 100) {
            Guard::fail('The supplier invoice reference must be at most 100 characters.', 'reference');
        }
        $data['lines'] = array_values($data['lines']);
        $data['replaces_document_id'] = $original?->document_id;
        if ($original) {
            Guard::actor($actor, 'accounting.finance.reverse');
        }

        return $this->finance->execute($actor, $data, function (Document $document) use ($actor, $data, $original): void {
            if ($original) {
                $reversalKey = Uuid::uuid5(Uuid::NAMESPACE_URL, 'textile:direct-supplier-bill:edit:'.$document->idempotency_key)->toString();
                $this->reverse($actor, $original, $reversalKey, $data['correction_date'] ?? null, 'Superseded by an edited direct supplier bill.');
            }
            $this->post($document, $data);
        });
    }

    public function reverse(int $actor, DirectSupplierBill $bill, string $key, ?string $date, string $reason = 'Deleted direct supplier bill.'): Document
    {
        return $this->finance->confirm($actor, [
            'kind' => 'reversal', 'document_date' => $date ?? $bill->document->document_date->toDateString(),
            'description' => $reason, 'source_document_id' => $bill->document_id, 'idempotency_key' => $key,
        ]);
    }

    private function post(Document $document, array $data): void
    {
        $supplier = $this->finance->role($data['supplier_party_role_id']);
        if ($supplier->type->code !== 'supplier') {
            Guard::fail('Select an active supplier party.', 'supplier_party_role_id');
        }

        $reference = $data['reference'];
        if ($reference !== null && (self::hasPostedReference($supplier->id, $reference)
            || PurchaseInvoice::where('payee_party_role_id', $supplier->id)->where('supplier_invoice_number', $reference)
                ->whereHas('document', fn ($query) => $query->where('status', 'posted'))->exists())) {
            Guard::fail('This supplier invoice reference is already recorded on a posted bill.', 'reference');
        }

        $total = '0.0000';
        $lines = [];
        foreach ($data['lines'] as $index => $line) {
            $quantity = Decimal::input($line['quantity']);
            if ($line['unit_code'] !== 'm' && bccomp($quantity, bcadd($quantity, '0', 0), 6) !== 0) {
                Guard::fail('Pieces and suits require a whole quantity.', "lines.$index.quantity");
            }
            $rate = Decimal::input($line['unit_price_pkr'], 8);
            $discount = bcadd($line['discount_pkr'] ?? '0', '0', 4);
            $gross = Decimal::round(bcmul($quantity, $rate, 14));
            $net = bcsub($gross, $discount, 4);
            if (bccomp($net, '0', 4) < 0 || bccomp($gross, '10000000000000000', 4) >= 0) {
                Guard::fail('Discount cannot exceed the gross amount and the gross must fit the supported amount.', "lines.$index.discount_pkr");
            }
            $total = bcadd($total, $net, 4);
            $lines[] = [
                'line_no' => $index + 1, 'product' => $line['product'], 'unit_code' => $line['unit_code'],
                'quantity' => $quantity, 'unit_price_pkr' => $rate, 'discount_pkr' => $discount, 'net_pkr' => $net,
            ];
        }
        if (bccomp($total, '0', 4) <= 0 || bccomp($total, '10000000000000000', 4) >= 0) {
            Guard::fail('The bill total must be positive and within the supported amount.', 'lines');
        }

        $expense = $this->accounts->account('direct_supplier_purchase_expense');
        if (LedgerAccount::findOrFail($expense)->account_type !== 'expense') {
            Guard::fail('Configure an expense account for direct textile purchases.');
        }
        $bill = DirectSupplierBill::create([
            'document_id' => $document->id, 'supplier_party_role_id' => $supplier->id,
            'reference' => $reference, 'total_pkr' => $total, 'replaces_document_id' => $data['replaces_document_id'],
        ]);
        $bill->lines()->createMany($lines);
        $this->finance->writeJournal($document, [
            ['ledger_account_id' => $expense, 'debit' => $total, 'credit' => '0'],
            [
                'ledger_account_id' => $this->accounts->account('supplier_payable'),
                'party_id' => $supplier->party_id, 'party_role_id' => $supplier->id,
                'due_on' => $data['document_date'], 'debit' => '0', 'credit' => $total,
            ],
        ], 'operational', $reference !== null ? $data['description'].' / '.$reference : $data['description']);
    }

    public static function hasPostedReference(int $supplierRole, string $reference): bool
    {
        return DirectSupplierBill::where('supplier_party_role_id', $supplierRole)->where('reference', $reference)
            ->whereHas('document', fn ($query) => $query->where('status', 'posted'))->exists();
    }
}
