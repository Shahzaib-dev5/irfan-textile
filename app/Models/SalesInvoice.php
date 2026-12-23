<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesInvoice extends InventoryDocumentPart
{
    protected $table = 'sales_invoices';

    protected $primaryKey = 'document_id';

    public $incrementing = false;

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalesInvoiceLine::class, 'document_id', 'document_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(PartyRole::class, 'customer_party_role_id', 'id');
    }

    public function directReceipt(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'direct_receipt_document_id');
    }

    protected function casts(): array
    {
        return ['due_on' => 'date', 'is_direct_sale' => 'boolean', 'is_grey_fabric_sale' => 'boolean', 'net_amount' => 'decimal:4', 'gross_amount' => 'decimal:4'];
    }
}
