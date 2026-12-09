@extends('module.core::layouts.app')
@section('title', 'Permission catalog')
@section('breadcrumb', 'Identity / Permissions')
@section('content')
<div class="mb-6"><h1 class="text-2xl font-semibold">Permission catalog</h1><p class="mt-1 text-sm text-slate-500">Registered application capabilities. Assign them through authorization roles.</p></div>
@if($role)
    <section class="mb-6 max-w-4xl space-y-4 rounded-xl border border-line bg-white p-5">
        <form method="GET" action="{{ route('identity.permissions.index') }}" class="flex flex-wrap items-end gap-3">
            <label class="text-sm font-medium">Role
                <select name="role" class="mt-1 block rounded-lg border-line text-sm">
                    @foreach($roles as $choice)
                        <option value="{{ $choice->id }}" @selected($choice->id === $role->id)>{{ $choice->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-lg border border-line px-4 py-2 text-sm">Load permissions</button>
            <a href="{{ route('identity.roles.edit', $role) }}" class="px-2 py-2 text-sm text-brand">Edit role permissions</a>
        </form>
        @if(session('status'))<p role="status" class="text-sm text-emerald-700">{{ session('status') }}</p>@endif
        @if($role->code === 'super-admin')
            @include('module.identity::roles.warehouse-fields')
        @else
            <form method="POST" action="{{ route('identity.permissions.warehouses.update', $role) }}" class="space-y-3">
                @csrf
                @method('PUT')
                @include('module.identity::roles.warehouse-fields')
                <button class="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white">Save warehouse permissions</button>
            </form>
        @endif
    </section>
@endif
<div class="grid gap-4 lg:grid-cols-2">@foreach($permissions as $module => $items)<section class="rounded-xl border border-line bg-white p-5"><h2 class="mb-4 font-semibold">{{ str($module)->replace('-', ' ')->title() }}</h2><div class="divide-y divide-line">@foreach($items as $permission)<div class="flex items-start justify-between gap-4 py-3"><div><code class="text-xs font-semibold text-brand">{{ $permission->code }}</code><p class="mt-1 text-sm text-slate-500">{{ $permission->description }}</p></div><span class="whitespace-nowrap text-xs text-slate-400">{{ $permission->roles_count }} roles</span></div>@endforeach</div></section>@endforeach</div>
@endsection
