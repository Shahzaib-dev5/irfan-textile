@extends('module.core::layouts.app')
@section('title', $user->exists ? 'Edit user' : 'Add user')
@section('breadcrumb', 'Identity / Users / '.($user->exists ? 'Edit' : 'Add'))
@section('content')
<div class="mb-6"><a class="text-sm text-brand" href="{{ route('identity.users.index') }}">← Users</a><h1 class="mt-3 text-2xl font-semibold">{{ $user->exists ? 'Manage user' : 'Create user' }}</h1></div>
<form method="POST" action="{{ $user->exists ? route('identity.users.update', $user) : route('identity.users.store') }}" class="max-w-3xl space-y-6 rounded-xl border border-line bg-white p-6">@csrf @if($user->exists)@method('PUT')@endif
<div class="grid gap-5 sm:grid-cols-2"><div><label class="mb-1 block text-sm font-medium">Full name</label><input class="w-full rounded-lg border-line text-sm" name="name" required maxlength="150" value="{{ old('name', $user->name) }}">@error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div><div><label class="mb-1 block text-sm font-medium">Email</label><input class="w-full rounded-lg border-line text-sm" name="email" type="email" required value="{{ old('email', $user->email) }}">@error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div></div>
<div><label class="mb-1 block text-sm font-medium">{{ $user->exists ? 'Set a new password (optional)' : 'Temporary password' }}</label><input class="w-full rounded-lg border-line text-sm" name="password" type="password" autocomplete="new-password" {{ $user->exists ? '' : 'required' }}><p class="mt-1 text-xs text-slate-500">At least 14 characters, with upper and lower case, a number and a symbol.</p>@error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
<div><h2 class="mb-2 text-sm font-semibold">Authorization roles</h2><div class="grid gap-2 sm:grid-cols-2">@foreach($roles as $role)<label class="flex items-start gap-3 rounded-lg border border-line p-3"><input class="mt-1 rounded border-slate-300 text-brand" type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array($role->id, old('role_ids', $selected)))><span><span class="block text-sm font-medium">{{ $role->name }}</span><span class="text-xs text-slate-500">{{ $role->description }}</span></span></label>@endforeach</div>@error('role_ids')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
@if($warehouseChoices !== null)
<fieldset>
    <legend class="mb-2 text-sm font-semibold">Warehouse access</legend>
    <p class="mb-3 text-sm text-slate-500">These assignments apply when the user has no active role with a warehouse selection. Set role-wide access from Permissions. System administrators have access to every warehouse.</p>
    <input type="hidden" name="warehouse_access" value="1">
    <div class="grid gap-2 sm:grid-cols-2">
        @forelse($warehouseChoices as $warehouse)
            <label class="flex items-start gap-3 rounded-lg border border-line p-3 text-sm">
                <input class="mt-1 rounded border-slate-300 text-brand" type="checkbox" name="warehouse_ids[]" value="{{ $warehouse->id }}" @checked(in_array($warehouse->id, (array) old('warehouse_ids', old('warehouse_access') ? [] : $selectedWarehouses)))>
                <span>{{ $warehouse->name }} <span class="text-slate-500">({{ $warehouse->code }}{{ $warehouse->is_active ? '' : ', inactive' }})</span></span>
            </label>
        @empty
            <p class="text-sm text-slate-500">Create a warehouse before assigning access.</p>
        @endforelse
    </div>
    @error('warehouse_ids')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    @error('warehouse_ids.*')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
</fieldset>
@endif
<label class="flex items-center gap-2 text-sm"><input name="is_active" type="hidden" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300 text-brand">Account active</label>@error('is_active')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
<div class="flex justify-end gap-3 border-t border-line pt-5"><a class="rounded-lg border border-line px-4 py-2.5 text-sm" href="{{ route('identity.users.index') }}">Cancel</a><button class="rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white">Save user</button></div></form>
@endsection
