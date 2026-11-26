<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DirectVendorBill extends InventoryDocumentPart
{
    protected $primaryKey = 'document_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['due_on' => 'date', 'total_pkr' => 'decimal:4'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(PartyRole::class, 'vendor_party_role_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DirectVendorBillLine::class, 'document_id', 'document_id')->orderBy('line_no');
    }
}
