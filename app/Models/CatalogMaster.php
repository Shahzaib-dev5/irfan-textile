<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use LogicException;

abstract class CatalogMaster extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(function (CatalogMaster $record): void {
            if (! $record->allowsDeletion()) {
                throw new LogicException('Deactivate catalog records to retain references.');
            }
        });
    }

    protected function allowsDeletion(): bool
    {
        return false;
    }
}
