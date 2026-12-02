<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CatalogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('catalog.masters.view');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('catalog.masters.manage');
    }

    public function update(User $user, Model $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Item && $user->hasPermissionTo('catalog.masters.manage');
    }
}
