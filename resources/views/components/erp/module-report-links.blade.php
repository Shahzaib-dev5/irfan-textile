@props(['module', 'sidebar' => false])

@php
    [$title, $links] = match ($module) {
        'processing' => ['Reports & payables', ['processing.reports' => 'Reports', 'processing.payables' => 'Payables']],
        'purchasing' => ['Payables & history', ['purchasing.payables' => 'Payables', 'purchasing.history' => 'Prices & history']],
    };
    $active = request()->routeIs(...array_keys($links));
    $menuId = $module.($sidebar ? '-sidebar-report-links' : '-report-menu');
@endphp

@if(auth()->user()->hasPermissionTo($module.'.documents.view'))
    @if($sidebar)
        <details @if($active) open @endif class="rounded-lg">
            <summary class="cursor-pointer px-3 py-2 text-sm">{{ $title }}</summary>
            <div id="{{ $menuId }}" class="pl-3">
                @foreach($links as $target => $label)
                    <a target="_blank" rel="noopener" href="{{ route($target) }}" @if(request()->routeIs($target)) aria-current="page" @endif class="block rounded-lg px-3 py-2 text-sm {{ request()->routeIs($target) ? 'bg-emerald-100 font-semibold text-brand' : 'text-slate-600 hover:bg-white' }}">{{ $label }}</a>
                @endforeach
            </div>
        </details>
    @else
        <div class="relative" x-data="{open:false}" @click.outside="open=false" @keydown.escape="if(open) { open=false; $refs.trigger.focus() }">
            <button type="button" x-ref="trigger" @click="open=!open" :aria-expanded="open" aria-expanded="false" aria-controls="{{ $menuId }}" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs {{ $active ? 'bg-white font-semibold text-brand shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                {{ $title }} <span aria-hidden="true">▾</span>
            </button>
            <div id="{{ $menuId }}" x-cloak x-show="open" class="absolute left-0 z-30 mt-1 min-w-48 rounded-lg border border-line bg-white p-1 shadow-lg">
                @foreach($links as $target => $label)
                    <a target="_blank" rel="noopener" href="{{ route($target) }}" @if(request()->routeIs($target)) aria-current="page" @endif class="block whitespace-nowrap rounded-md px-3 py-2 text-xs {{ request()->routeIs($target) ? 'bg-slate-50 font-semibold text-brand' : 'text-slate-700 hover:bg-slate-50' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    @endif
@endif
