<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DirectSupplierBill extends InventoryDocumentPart
{
    protected $primaryKey = 'document_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['total_pkr' => 'decimal:4'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(PartyRole::class, 'supplier_party_role_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DirectSupplierBillLine::class, 'document_id')->orderBy('line_no');
    }

    public function replacedBill(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_document_id');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(self::class, 'replaces_document_id');
    }
}
