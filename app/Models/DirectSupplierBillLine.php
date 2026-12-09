<?php

namespace App\Models;

class DirectSupplierBillLine extends InventoryDocumentPart
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['quantity' => 'decimal:6', 'unit_price_pkr' => 'decimal:8', 'discount_pkr' => 'decimal:4', 'net_pkr' => 'decimal:4'];
    }
}
