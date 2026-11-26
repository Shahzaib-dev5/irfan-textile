<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettlementBatch extends InventoryDocumentPart
{
    protected $table = 'settlement_batches';

    protected $primaryKey = 'document_id';

    public $incrementing = false;

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }
}
