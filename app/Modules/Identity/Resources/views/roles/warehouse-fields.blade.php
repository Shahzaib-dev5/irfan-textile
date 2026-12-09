@php
    $systemAdmin = $role->code === 'super-admin';
    $scope = old('warehouse_scope', $role->warehouse_scope ?? 'user');
    $selectedWarehouses = old('warehouse_scope') !== null
        ? (array) old('warehouse_ids', [])
        : ($role->exists && !$systemAdmin ? $role->warehouses->modelKeys() : []);
@endphp
<fieldset class="rounded-lg border border-line p-4" x-data="{ scope: @js($scope) }">
    <legend class="px-2 text-sm font-semibold">Warehouse permissions</legend>
    @if($systemAdmin)
        <p class="mb-3 text-sm text-slate-600">System administrators have access to every warehouse.</p>
    @else
        <label class="block text-sm">Warehouse access
            <select name="warehouse_scope" x-model="scope" class="mt-1 block w-full rounded-lg border-line text-sm sm:max-w-sm">
                <option value="user" @selected($scope === 'user')>Use each user's warehouse assignments</option>
                <option value="selected" @selected($scope === 'selected')>Use the warehouses selected here</option>
            </select>
        </label>
        <p class="my-3 text-sm text-slate-600">Tick the warehouses this role can see and use. Role selections take precedence over individual assignments. An empty role selection gives the role no warehouses.</p>
    @endif
    <div class="grid gap-2 sm:grid-cols-2">
        @forelse($warehouseChoices as $warehouse)
            <label class="flex items-center gap-2 rounded-lg border border-line p-3 text-sm">
                <input type="checkbox" name="warehouse_ids[]" value="{{ $warehouse->id }}"
                    @checked($systemAdmin || in_array($warehouse->id, $selectedWarehouses))
                    @disabled($systemAdmin) @change="scope = 'selected'" class="rounded border-slate-300 text-brand">
                <span>{{ $warehouse->name }} <span class="text-slate-500">({{ $warehouse->code }}{{ $warehouse->is_active ? '' : ', inactive' }})</span></span>
            </label>
        @empty
            <p class="text-sm text-slate-500">No warehouses are configured.</p>
        @endforelse
    </div>
    @error('warehouse_scope')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    @error('warehouse_ids')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    @error('warehouse_ids.*')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
</fieldset>
