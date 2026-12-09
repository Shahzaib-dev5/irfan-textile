@props(['sidebar' => false])

@php
    $user = auth()->user();
    $links = collect([
        ['Supplier bill', 'purchasing.bills.index', 'purchasing.documents.view'],
        ['Direct Supplier Bill', 'finance.direct-supplier-bills.index', 'accounting.finance.view'],
        ['Vendor bill', 'processing.bills.index', 'processing.documents.view'],
        ['Direct Vendor Bill', 'finance.direct-vendor-bills.index', 'accounting.finance.view'],
    ])->filter(fn ($link) => $user->hasPermissionTo($link[2]));
@endphp

@if($links->isNotEmpty())
    @if($sidebar)
        <details class="rounded-lg">
            <summary class="cursor-pointer px-3 py-2 text-sm">Textile bill</summary>
            <div id="finance-sidebar-textile-bill-links" class="pl-3">
                @foreach($links as [$label, $route])
                    <a class="block rounded-md px-3 py-2 text-sm hover:bg-slate-100" href="{{ route($route) }}">{{ $label }}</a>
                @endforeach
            </div>
        </details>
    @else
        <div class="relative" x-data="{open:false}" @click.outside="open=false" @keydown.escape="if(open) { open=false; $refs.textileBillButton.focus() }">
            <button type="button" x-ref="textileBillButton" @click="open=!open" :aria-expanded="open" aria-expanded="false" aria-controls="finance-textile-bill-menu" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs text-slate-600 hover:bg-white">
                Textile bill <span aria-hidden="true">▾</span>
            </button>
            <div id="finance-textile-bill-menu" x-cloak x-show="open" class="absolute left-0 z-30 mt-1 min-w-48 rounded-lg border border-line bg-white p-1 shadow-lg">
                @foreach($links as [$label, $route])
                    <a target="_blank" rel="noopener" href="{{ route($route) }}" class="block whitespace-nowrap rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    @endif
@endif
