<?php

namespace App\Modules\Warehouses\Services;

use App\Models\Document;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

class WarehouseAccess
{
    public static function restrict($query, string $column, ?User $user = null): mixed
    {
        $user ??= auth()->user();

        return self::restricted($user) ? $query->whereIn($column, self::assignments($user)) : $query;
    }

    public static function atLocation($query, string $relation = 'location', ?User $user = null): mixed
    {
        $user ??= auth()->user();

        return self::restricted($user)
            ? $query->whereHas($relation, fn ($locations) => self::restrict($locations, 'warehouse_locations.warehouse_id', $user))
            : $query;
    }

    public static function canAccess(User $user, int $warehouse): bool
    {
        return ! self::restricted($user) || self::assignments($user)->where('warehouses.id', $warehouse)->exists();
    }

    public static function allWarehouses(User $user): bool
    {
        return ! self::restricted($user) || ! Warehouse::whereNotIn('id', self::assignments($user))->exists();
    }

    public static function documents($query, ?User $user = null): mixed
    {
        $user ??= auth()->user();
        if (! self::restricted($user)) {
            return $query;
        }

        $outside = fn ($locations) => $locations->whereNotIn('warehouse_locations.warehouse_id', self::assignments($user));
        foreach ([
            'movements.position.location',
            'adjustment.lines.position.location', 'transfer.lines.source.location', 'transfer.lines.destination.location',
            'salesDispatch.lines.position.location', 'salesReturn.lines.position.location', 'salesReturn.lines.dispatchLine.position.location',
            'salesInvoice.lines.matches.dispatchLine.position.location',
            'reversalOf.salesInvoice.lines.matches.dispatchLine.position.location',
            'salesCreditNote.invoice.lines.matches.dispatchLine.position.location', 'salesCreditNote.lines.returnLine.position.location',
        ] as $path) {
            $query->whereDoesntHave($path, $outside);
        }
        foreach (['salesDispatch', 'salesReturn'] as $header) {
            $query->whereDoesntHave($header, fn ($source) => $source->whereNotIn('warehouse_id', self::assignments($user)));
        }

        return $query;
    }

    public static function viewDocument(User $user, Document $document): bool
    {
        return ! self::restricted($user) || self::documents(Document::whereKey($document->id), $user)->exists();
    }

    public static function assertDocument(int $actor, Document $document): void
    {
        abort_unless(self::viewDocument(User::findOrFail($actor), $document), 403, 'This document uses a warehouse outside your assigned access.');
    }

    public static function assertWarehouse(int $actor, int $warehouse): void
    {
        abort_unless(self::canAccess(User::findOrFail($actor), $warehouse), 403, 'This warehouse is outside your assigned access.');
    }

    private static function restricted(?User $user): bool
    {
        return $user !== null && ! $user->hasRole('super-admin');
    }

    private static function assignments(User $user)
    {
        $scopedRoles = DB::table('user_roles')
            ->join('access_roles', 'access_roles.id', '=', 'user_roles.access_role_id')
            ->where('user_roles.user_id', $user->id)
            ->where('access_roles.is_active', true)
            ->where('access_roles.warehouse_scope', 'selected')
            ->select('access_roles.id');

        return DB::table('warehouses')->select('warehouses.id')->where(function ($query) use ($scopedRoles, $user) {
            $query->whereExists(DB::table('access_role_warehouse')->selectRaw('1')
                ->whereColumn('access_role_warehouse.warehouse_id', 'warehouses.id')
                ->whereIn('access_role_warehouse.access_role_id', $scopedRoles))
                ->orWhere(function ($fallback) use ($scopedRoles, $user) {
                    $fallback->whereNotExists($scopedRoles)
                        ->whereExists(DB::table('warehouse_user')->selectRaw('1')
                            ->whereColumn('warehouse_user.warehouse_id', 'warehouses.id')->where('user_id', $user->id));
                });
        });
    }
}
