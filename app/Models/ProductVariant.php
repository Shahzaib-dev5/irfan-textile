<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends CatalogMaster
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'piece_count' => 'integer'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function isAvailableForManufacturing(): bool
    {
        return $this->is_active
            && ($this->design_id === null || $this->design?->is_active)
            && ($this->color_id === null || $this->color?->is_active);
    }

    public function designColorLabel(): ?string
    {
        return $this->design && $this->color ? $this->design->name.' / '.$this->color->name : null;
    }
}
