@extends('module.core::layouts.app')
@section('title', $title)
@section('breadcrumb', 'Identity / Roles / '.$title)
@section('content')
<div class="mb-6"><a class="text-sm text-brand" href="{{ route('identity.roles.index') }}">← Roles</a><h1 class="mt-3 text-2xl font-semibold">{{ $title }}</h1></div>
<form method="POST" action="{{ $role->exists ? route('identity.roles.update', $role) : route('identity.roles.store') }}" class="max-w-4xl space-y-6 rounded-xl border border-line bg-white p-6">@csrf @if($role->exists)@method('PUT')@endif
<div class="grid gap-5 sm:grid-cols-2"><div><label class="mb-1 block text-sm font-medium">Role name</label><input class="w-full rounded-lg border-line text-sm" name="name" required maxlength="100" value="{{ old('name', $role->name) }}">@error('name')<p class="text-sm text-red-600">{{ $message }}</p>@enderror</div><div><label class="mb-1 block text-sm font-medium">Description</label><input class="w-full rounded-lg border-line text-sm" name="description" maxlength="500" value="{{ old('description', $role->description) }}"></div></div>
<div><h2 class="mb-3 text-sm font-semibold">Permissions</h2><div class="space-y-4">@foreach($permissions as $module => $modulePermissions)<fieldset class="rounded-lg border border-line p-4"><legend class="px-2 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $module === 'hr-payroll' ? 'Human Resources' : str($module)->replace('-', ' ')->title() }}</legend><div class="grid gap-2 sm:grid-cols-2">@foreach($modulePermissions as $permission)<label class="flex items-start gap-2 text-sm"><input type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" @checked(in_array($permission->id, old('permission_ids', $selected))) class="mt-1 rounded border-slate-300 text-brand"><span>@if(in_array($module, ['hr-payroll', 'payroll'], true))
    <span class="text-sm font-medium">{{ str($permission->code)->afterLast('.')->title() }} {{ $module === 'hr-payroll' ? 'HR' : 'payroll' }}</span>
@else
    <code class="text-xs">{{ $permission->code }}</code>
@endif<span class="block text-xs text-slate-500">{{ $permission->description }}</span></span></label>@endforeach</div></fieldset>@endforeach</div>@error('permission_ids')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror</div>
@if($warehouseChoices !== null)
    @include('module.identity::roles.warehouse-fields')
@endif
<label class="flex items-center gap-2 text-sm"><input name="is_active" type="hidden" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $role->is_active)) class="rounded border-slate-300 text-brand">Role active</label>@error('is_active')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
<div class="flex justify-end gap-3 border-t border-line pt-5"><a class="rounded-lg border border-line px-4 py-2.5 text-sm" href="{{ route('identity.roles.index') }}">Cancel</a><button class="rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-white">Save role</button></div></form>
@endsection
