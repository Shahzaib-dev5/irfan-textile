@php
$user = auth()->user();
$modules = [
    'catalog' => ['Textile', 'catalog.index', ['master' => 'items'], 'catalog.masters.view'],
    'inventory' => ['Inventory', 'inventory.index', [], 'inventory.view'],
    'warehouses' => ['Warehouses', 'warehouses.index', [], 'warehouses.view'],
    'parties' => ['Parties', 'parties.index', [], null],
    'purchasing' => ['Purchasing', 'purchasing.orders.index', [], 'purchasing.documents.view'],
    'processing' => ['Processing', 'processing.custody', [], 'processing.documents.view'],
    'production' => ['Production', 'production.batches.index', [], 'production.view'],
    'finished-goods' => ['Finished goods', 'finished-goods.index', [], 'finished-goods.view'],
    'sales' => ['Sales', 'sales.index', [], 'sales.documents.view'],
    'finance' => ['Finance', 'finance.index', [], 'accounting.finance.view'],
    'hr-payroll' => $user->hasPermissionTo('hr-payroll.view')
        ? ['HR & Payroll', 'hr-payroll.index', [], 'hr-payroll.view']
        : ['HR & Payroll', 'hr-payroll.payroll', [], 'hr-payroll.payroll.view'],
    'reporting' => ['Reporting', 'reporting.index', [], 'reporting.view'],
];
$patterns = [
    'catalog' => 'catalog.*', 'inventory' => 'inventory.*', 'warehouses' => 'warehouses.*',
    'parties' => 'parties.*', 'purchasing' => 'purchasing.*', 'processing' => 'processing.*',
    'production' => 'production.*', 'finished-goods' => 'finished-goods.*', 'sales' => 'sales.*', 'finance' => 'finance.*',
    'hr-payroll' => 'hr-payroll.*', 'reporting' => 'reporting.*',
];
$activeModule = null;
foreach ($patterns as $key => $pattern) {
    if (request()->routeIs($pattern)) { $activeModule = $key; break; }
}
if ($activeModule === null && request()->routeIs('physical-stock.*')) $activeModule = 'inventory';
$serviceTypesActive = request()->routeIs('processing.services.*');
if ($serviceTypesActive && $user->hasPermissionTo('catalog.masters.view')) $activeModule = 'catalog';
$canSeeParties = $user->hasPermissionTo('purchasing.supplier.view') || $user->hasPermissionTo('processing.vendor.view') || $user->hasPermissionTo('sales.customer.view');
$subtabs = match ($activeModule) {
    'catalog' => array_merge(collect(App\Modules\Catalog\Services\CatalogWorkspace::SCREENS)->reject(fn ($screen, $key) => in_array($key, ['categories', 'units', 'designs', 'colors'], true))->map(fn ($screen, $key) => [$screen['title'], 'catalog.index', ['master' => $key], 'catalog.index', 'catalog.masters.view'])->values()->all(), [['Collections / seasons', 'catalog.collections', [], 'catalog.collections', 'catalog.masters.view']]),
    'inventory' => [
        ['Stock', 'inventory.index', [], 'inventory.index', 'inventory.view'], ['Location Transfer', 'inventory.documents.index', [], 'inventory.documents.index', 'inventory.view'],
        ['Stock ledger', 'inventory.movements', [], 'inventory.movements', 'inventory.view'],
        ['Physical suits', 'physical-stock.index', [], 'physical-stock.index', 'inventory.view'],
        ['Add ready suits', 'physical-stock.create', [], 'physical-stock.create', 'inventory.manage'],
    ],
    'warehouses' => [['Warehouses', 'warehouses.index', [], 'warehouses.index', 'warehouses.view'], ['Add warehouse', 'warehouses.create', [], 'warehouses.create', 'warehouses.manage']],
    'parties' => [['Party directory', 'parties.index', [], 'parties.index', null], ['Party ledger', 'parties.ledger', [], 'parties.ledger', 'accounting.finance.view']],
    'purchasing' => collect(App\Modules\Purchasing\Services\PurchasingWorkspace::PAGES)->except('bill')->map(fn ($page) => [$page['title'], 'purchasing.'.$page['path'].'.index', [], 'purchasing.'.$page['path'].'.index', 'purchasing.documents.view'])->values()->all(),
    'processing' => [
        ['Stock with vendors', 'processing.custody', [], 'processing.custody', 'processing.documents.view'],
    ],
    'production' => [['Orders / batches', 'production.batches.index', [], 'production.batches.index', 'production.view'], ['Recipes', 'production.boms', [], 'production.boms', 'production.view'], ['Reports', 'production.reports.index', [], 'production.reports.index', 'production.view'], ['WIP progress', 'production.progress', [], 'production.progress', 'production.view']],
    'finished-goods' => [['Packing records', 'finished-goods.index', [], 'finished-goods.index', 'finished-goods.view'], ['Specifications', 'finished-goods.specifications', [], 'finished-goods.specifications', 'finished-goods.view'], ['Batches & costing', 'finished-goods.batches', [], 'finished-goods.batches', 'finished-goods.view'], ['Stock & quality', 'finished-goods.inventory', [], 'finished-goods.inventory', 'finished-goods.view']],
    'sales' => array_merge(
        [['Direct sale', 'sales.direct-sale.create', [], 'sales.direct-sale.create', 'sales.documents.manage'], ['Grey fabric sale invoice', 'sales.grey-fabric-sale.create', [], 'sales.grey-fabric-sale.create', 'sales.documents.manage']],
        collect(['order' => 'Sale orders', 'dispatch' => 'Sale Dispatch', 'invoice' => 'Sale Invoices', 'return' => 'Sale Returns', 'credit' => 'Returns Credit notes'])->map(fn ($label, $kind) => [$label, 'sales.index', ['kind' => $kind], 'sales.index', 'sales.documents.view'])->values()->all(),
        [['Availability', 'sales.availability', [], 'sales.availability', 'sales.documents.view']]
    ),
    'finance' => [
        ['General ledger statement', 'finance.report', ['report' => 'ledger'], 'finance.report', 'accounting.finance.view'],
        ['Old unpaid balances', 'finance.create', ['kind' => 'opening'], 'finance.create', 'accounting.finance.opening'],
        ['Accounts & cash/bank', 'finance.accounts', [], 'finance.accounts', 'accounting.finance.view'],
        ['Unpaid bills', 'finance.report', ['report' => 'open'], 'finance.report', 'accounting.finance.view'],
        // ['Bank reconciliation', 'finance.bank', [], 'finance.bank', 'accounting.finance.reconcile'],
        ['General ledger journal', 'finance.index', [], 'finance.index', 'accounting.finance.view'],
    ],
    default => [],
};
$isSubtabActive = function (string $routeName, array $parameters) {
    if (! request()->routeIs($routeName)) return false;
    foreach (['master', 'kind', 'report'] as $key) {
        if (array_key_exists($key, $parameters) && request()->route($key) !== null && (string) request()->route($key) !== (string) $parameters[$key]) return false;
        if ($key === 'master' && array_key_exists($key, $parameters) && request()->route('master') !== (string) $parameters[$key]) return false;
        if (in_array($key, ['kind', 'report'], true) && array_key_exists($key, $parameters) && request()->query($key) !== (string) $parameters[$key]) return false;
        if (in_array($key, ['kind', 'report'], true) && ! array_key_exists($key, $parameters) && request()->query($key)) return false;
    }
    return true;
};
$voucherTabs = [
    ['Company expense voucher', 'finance.vouchers.index', ['kind' => 'expense']],
    ['Cash payable voucher', 'finance.vouchers.index', ['kind' => 'payment']],
    ['Cash receipt voucher', 'finance.vouchers.index', ['kind' => 'receipt']],
];
$moduleMenus = [
    'catalog' => array_merge(
        collect(App\Modules\Catalog\Services\CatalogWorkspace::SCREENS)->map(fn ($screen, $key) => [$screen['title'], 'catalog.index', ['master' => $key], 'catalog.masters.view'])->values()->all(),
        [['Collections / seasons', 'catalog.collections', [], 'catalog.masters.view']]
    ),
    'inventory' => [
        ['Stock', 'inventory.index', [], 'inventory.view'], ['Location transfers', 'inventory.documents.index', [], 'inventory.view'],
        ['Stock ledger', 'inventory.movements', [], 'inventory.view'], ['Physical suits', 'physical-stock.index', [], 'inventory.view'],
        ['Add ready suits', 'physical-stock.create', [], 'inventory.manage'],
    ],
    'warehouses' => [['Warehouses', 'warehouses.index', [], 'warehouses.view'], ['Add warehouse', 'warehouses.create', [], 'warehouses.manage']],
    'parties' => [['Party directory', 'parties.index', [], null], ['Party ledger', 'parties.ledger', [], 'accounting.finance.view']],
    'purchasing' => collect(App\Modules\Purchasing\Services\PurchasingWorkspace::PAGES)->except('bill')->map(fn ($page) => [$page['title'], 'purchasing.'.$page['path'].'.index', [], 'purchasing.documents.view'])->values()->all(),
    'processing' => [
        ['Fabric Out', 'processing.fabric.out', [], 'processing.documents.manage'], ['Fabric In', 'processing.fabric.in', [], 'processing.documents.manage'],
        ['Dispatch history', 'processing.dispatches.index', [], 'processing.documents.view'], ['Receipt history', 'processing.receipts.index', [], 'processing.documents.view'],
        ['Stock with vendors', 'processing.custody', [], 'processing.documents.view'], ['Service types', 'processing.services.index', [], 'processing.documents.view'],
    ],
    'sales' => array_merge(
        [['Direct sale', 'sales.direct-sale.create', [], 'sales.documents.manage'], ['Grey fabric sale invoice', 'sales.grey-fabric-sale.create', [], 'sales.documents.manage']],
        collect(['order' => 'Sale orders', 'dispatch' => 'Sale dispatch', 'invoice' => 'Sale invoices', 'return' => 'Sale returns', 'credit' => 'Return credit notes'])->map(fn ($label, $kind) => [$label, 'sales.index', ['kind' => $kind], 'sales.documents.view'])->values()->all(),
        [['Availability', 'sales.availability', [], 'sales.documents.view']]
    ),
    'finance' => [
        ['General ledger statement', 'finance.report', ['report' => 'ledger'], 'accounting.finance.view'], ['General ledger journal', 'finance.index', [], 'accounting.finance.view'],
        ['Unpaid bills', 'finance.report', ['report' => 'open'], 'accounting.finance.view'],
        ['Accounts & cash/bank', 'finance.accounts', [], 'accounting.finance.view'], ['Cash payable voucher', 'finance.vouchers.index', ['kind' => 'payment'], 'accounting.finance.view'],
        ['Cash receipt voucher', 'finance.vouchers.index', ['kind' => 'receipt'], 'accounting.finance.view'], ['Company expense voucher', 'finance.vouchers.index', ['kind' => 'expense'], 'accounting.finance.view'],
    ],
];
$leaf = fn ($label, $route, $parameters = [], $permission = null) => compact('label', 'route', 'parameters', 'permission');
$group = fn ($label, $children) => compact('label', 'children');
$catalogPrimary = collect(App\Modules\Catalog\Services\CatalogWorkspace::SCREENS)
    ->reject(fn ($screen, $key) => in_array($key, ['categories', 'units', 'designs', 'colors'], true))
    ->map(fn ($screen, $key) => $leaf($screen['title'], 'catalog.index', ['master' => $key], 'catalog.masters.view'))->values()->all();
$nestedModuleMenus = [
    'hr-payroll' => [
        $leaf('Employees', 'hr-payroll.index', [], 'hr-payroll.view'),
        $leaf('Add employee', 'hr-payroll.employees.create', [], 'hr-payroll.manage'),
        $leaf('Attendance', 'hr-payroll.attendance', [], 'hr-payroll.view'),
        $leaf('Leave requests', 'hr-payroll.leave', [], 'hr-payroll.view'),
        $leaf('Payroll', 'hr-payroll.payroll', [], 'hr-payroll.payroll.view'),
    ],
    'reporting' => [$leaf('Business reports', 'reporting.index', [], 'reporting.view')],
    'catalog' => array_merge($catalogPrimary, [
        $leaf('Collections / seasons', 'catalog.collections', [], 'catalog.masters.view'),
        $group('Textile settings', [
            $leaf('Item categories', 'catalog.index', ['master' => 'categories'], 'catalog.masters.view'), $leaf('Units of measure', 'catalog.index', ['master' => 'units'], 'catalog.masters.view'),
            $leaf('Designs', 'catalog.index', ['master' => 'designs'], 'catalog.masters.view'), $leaf('Colors', 'catalog.index', ['master' => 'colors'], 'catalog.masters.view'),
            $leaf('Service types', 'processing.services.index', [], 'processing.documents.view'),
        ]),
    ]),
    'inventory' => [$leaf('Stock', 'inventory.index', [], 'inventory.view'), $leaf('Location transfers', 'inventory.documents.index', [], 'inventory.view'), $leaf('Stock ledger', 'inventory.movements', [], 'inventory.view'), $leaf('Physical suits', 'physical-stock.index', [], 'inventory.view'), $leaf('Add ready suits', 'physical-stock.create', [], 'inventory.manage')],
    'warehouses' => [$leaf('Warehouses', 'warehouses.index', [], 'warehouses.view'), $leaf('Add warehouse', 'warehouses.create', [], 'warehouses.manage')],
    'parties' => [$leaf('Party directory', 'parties.index'), $leaf('Party ledger', 'parties.ledger', [], 'accounting.finance.view')],
    'purchasing' => array_merge(
        collect(App\Modules\Purchasing\Services\PurchasingWorkspace::PAGES)->except('bill')->map(fn ($page) => $leaf($page['title'], 'purchasing.'.$page['path'].'.index', [], 'purchasing.documents.view'))->values()->all(),
        [$group('Payables & history', [$leaf('Payables', 'purchasing.payables', [], 'purchasing.documents.view'), $leaf('Prices & history', 'purchasing.history', [], 'purchasing.documents.view')])]
    ),
    'processing' => [
        $group('Fabric Out/In', [$leaf('Fabric Out', 'processing.fabric.out', [], 'processing.documents.manage'), $leaf('Fabric In', 'processing.fabric.in', [], 'processing.documents.manage')]),
        $group('Fabric history', [$leaf('Dispatch history', 'processing.dispatches.index', [], 'processing.documents.view'), $leaf('Receipt history', 'processing.receipts.index', [], 'processing.documents.view')]),
        $leaf('Stock with vendors', 'processing.custody', [], 'processing.documents.view'),
        $group('Reports & payables', [$leaf('Reports', 'processing.reports', [], 'processing.documents.view'), $leaf('Payables', 'processing.payables', [], 'processing.documents.view')]),
    ],
    'sales' => array_merge([$leaf('Direct sale', 'sales.direct-sale.create', [], 'sales.documents.manage'), $leaf('Grey fabric sale invoice', 'sales.grey-fabric-sale.create', [], 'sales.documents.manage'), $leaf('Warehouse sales', 'sales.warehouse-sales.index', [], 'sales.documents.view')], collect(['order' => 'Sale orders', 'dispatch' => 'Sale dispatch', 'invoice' => 'Sale invoices', 'return' => 'Sale returns', 'credit' => 'Return credit notes'])->map(fn ($label, $kind) => $leaf($label, 'sales.index', ['kind' => $kind], 'sales.documents.view'))->values()->all(), [$leaf('Availability', 'sales.availability', [], 'sales.documents.view')]),
    'finance' => [
        $group('Voucher', [$leaf('Company expense voucher', 'finance.vouchers.index', ['kind' => 'expense'], 'accounting.finance.view'), $leaf('Cash payable voucher', 'finance.vouchers.index', ['kind' => 'payment'], 'accounting.finance.view'), $leaf('Cash receipt voucher', 'finance.vouchers.index', ['kind' => 'receipt'], 'accounting.finance.view')]),
        $leaf('Money Transfer', 'finance.money-transfers.index', [], 'accounting.finance.view'),
        $group('Textile bill', [$leaf('Supplier bill', 'purchasing.bills.index', [], 'purchasing.documents.view'), $leaf('Direct Supplier Bill', 'finance.direct-supplier-bills.index', [], 'accounting.finance.view'), $leaf('Vendor bill', 'processing.bills.index', [], 'processing.documents.view'), $leaf('Direct Vendor Bill', 'finance.direct-vendor-bills.index', [], 'accounting.finance.view')]),
        $leaf('General ledger statement', 'finance.report', ['report' => 'ledger'], 'accounting.finance.view'), $leaf('General ledger journal', 'finance.index', [], 'accounting.finance.view'),
        $leaf('Unpaid bills', 'finance.report', ['report' => 'open'], 'accounting.finance.view'), $leaf('Accounts & cash/bank', 'finance.accounts', [], 'accounting.finance.view'),
    ],
];
@endphp
<nav aria-label="Modules" class="border-b border-line bg-white px-4 sm:px-7">
    <div class="flex flex-wrap gap-1 py-2">
        @foreach($modules as $key => [$label, $route, $parameters, $permission])
            @continue(in_array($key, ['production', 'finished-goods'], true))
            @if(($permission && $user->hasPermissionTo($permission)) || ($key === 'parties' && $canSeeParties))
                <div class="relative" x-data="{open:false,menuStyle:'',positionMenu(){const button=this.$refs.trigger.getBoundingClientRect();const margin=16;const available=window.innerWidth-(margin*2);this.menuStyle=`left:${Math.max(margin,Math.min(button.left,window.innerWidth-margin))}px;top:${button.bottom+4}px;max-width:${available}px`;this.$nextTick(()=>{const width=Math.min(this.$refs.menu.scrollWidth,available);const left=Math.max(margin,Math.min(button.left,window.innerWidth-width-margin));this.menuStyle=`left:${left}px;top:${button.bottom+4}px;max-width:${available}px`})}}" @click.outside="open=false" @keydown.escape="open=false" @resize.window="if(open) positionMenu()" @scroll.window="if(open) positionMenu()">
                    <button x-ref="trigger" type="button" @click="if(open){open=false}else{positionMenu();open=true}" :aria-expanded="open" aria-controls="module-menu-{{ $key }}" @if($activeModule === $key) aria-current="page" @endif class="whitespace-nowrap rounded-lg px-3 py-2 text-sm {{ $activeModule === $key ? 'bg-emerald-50 font-semibold text-brand' : 'text-slate-600 hover:bg-slate-50' }}">{{ $label }} <span aria-hidden="true" x-text="open?'▴':'▾'">▾</span></button>
                    <div x-ref="menu" :style="menuStyle" id="module-menu-{{ $key }}" x-cloak x-show="open" class="fixed z-50 flex w-max flex-wrap items-start gap-1 rounded-lg border border-line bg-white p-1 shadow-xl">
                        @foreach($nestedModuleMenus[$key] ?? [$leaf($label, $route, $parameters, $permission)] as $item)
                            @if(isset($item['children']))
                                @php($visibleChildren = collect($item['children'])->filter(fn ($child) => !$child['permission'] || $user->hasPermissionTo($child['permission'])))
                                @if($visibleChildren->isNotEmpty())<div class="relative" x-data="{childOpen:false}" @click.outside="childOpen=false"><button type="button" @click="childOpen=!childOpen" :aria-expanded="childOpen" class="whitespace-nowrap rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">{{ $item['label'] }} <span aria-hidden="true">▾</span></button><div x-cloak x-show="childOpen" class="absolute {{ in_array($key, ['sales','finance'], true) ? 'right-0' : 'left-0' }} z-50 mt-1 min-w-44 max-w-[calc(100vw-2rem)] rounded-lg border border-line bg-white p-1 shadow-xl">@foreach($visibleChildren as $child)<a @unless($child['route'] === 'finance.vouchers.index') target="_blank" rel="noopener" @endunless href="{{ route($child['route'], $child['parameters']) }}" class="block whitespace-nowrap rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50 hover:text-brand">{{ $child['label'] }}</a>@endforeach</div></div>@endif
                            @elseif(!$item['permission'] || $user->hasPermissionTo($item['permission']))
                                <a target="_blank" rel="noopener" href="{{ route($item['route'], $item['parameters']) }}" class="whitespace-nowrap rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50 hover:text-brand">{{ $item['label'] }}</a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</nav>
@if(false && $subtabs)
<nav aria-label="{{ $modules[$activeModule][0] }} sections" class="border-b border-line bg-slate-50 px-4 sm:px-7">
    <div class="flex flex-wrap gap-1 py-1.5">
        @if($activeModule === 'finance' && $user->hasPermissionTo('accounting.finance.post'))
            @php($voucherActive = collect($voucherTabs)->contains(fn ($tab) => $isSubtabActive($tab[1], $tab[2])))
            <div class="relative" x-data="{open:false}" @click.outside="open=false" @keydown.escape="if(open) { open=false; $refs.voucherButton.focus() }">
                <button type="button" x-ref="voucherButton" @click="open=!open" :aria-expanded="open" aria-expanded="false" aria-controls="finance-voucher-menu" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs {{ $voucherActive ? 'bg-white font-semibold text-brand shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                    Voucher <span aria-hidden="true">▾</span>
                </button>
                <div id="finance-voucher-menu" x-cloak x-show="open" class="absolute left-0 z-30 mt-1 min-w-48 rounded-lg border border-line bg-white p-1 shadow-lg">
                    @foreach($voucherTabs as [$voucherLabel, $voucherRoute, $voucherParameters])
                        @php($currentVoucher = $isSubtabActive($voucherRoute, $voucherParameters))
                        <a target="_blank" rel="noopener" href="{{ route($voucherRoute, $voucherParameters) }}" @if($currentVoucher) aria-current="page" @endif class="block whitespace-nowrap rounded-md px-3 py-2 text-xs {{ $currentVoucher ? 'bg-slate-50 font-semibold text-brand' : 'text-slate-700 hover:bg-slate-50' }}">{{ $voucherLabel }}</a>
                    @endforeach
                </div>
            </div>
        @endif
        @if($activeModule === 'finance' && $user->hasPermissionTo('accounting.finance.view'))
            <x-erp.finance-textile-bills />
        @endif
        @if($activeModule === 'catalog' && $user->hasPermissionTo('catalog.masters.view'))
            @php($textileSettingsActive = $serviceTypesActive || (request()->routeIs('catalog.index', 'catalog.create', 'catalog.show', 'catalog.edit') && in_array(request()->route('master'), ['categories', 'units', 'designs', 'colors'], true)))
            <div class="relative" x-data="{open:false}" @click.outside="open=false">
                <button type="button" @click="open=!open" :aria-expanded="open" aria-controls="textile-settings-menu" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs {{ $textileSettingsActive ? 'bg-white font-semibold text-brand shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                    Textile settings <span aria-hidden="true">▾</span>
                </button>
                <div id="textile-settings-menu" x-cloak x-show="open" class="absolute left-0 z-30 mt-1 min-w-48 rounded-lg border border-line bg-white p-1 shadow-lg">
                    @foreach(['categories' => 'Item categories', 'units' => 'Units of measure', 'designs' => 'Designs', 'colors' => 'Colors'] as $master => $label)
                        <a target="_blank" rel="noopener" href="{{ route('catalog.index', ['master' => $master]) }}" class="block rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">{{ $label }}</a>
                    @endforeach
                    @if($user->hasPermissionTo('processing.documents.view'))
                        <a target="_blank" rel="noopener" href="{{ route('processing.services.index') }}" @if($serviceTypesActive) aria-current="page" @endif class="block rounded-md px-3 py-2 text-xs {{ $serviceTypesActive ? 'bg-slate-50 font-semibold text-brand' : 'text-slate-700 hover:bg-slate-50' }}">Service types</a>
                    @endif
                </div>
            </div>
        @endif
        @if($activeModule === 'processing' && $user->hasPermissionTo('processing.documents.manage'))
            @php($fabricActive = request()->routeIs('processing.fabric.out') || request()->routeIs('processing.fabric.in'))
            <div class="relative" x-data="{open:false}" @click.outside="open=false">
                <button type="button" @click="open=!open" :aria-expanded="open" aria-controls="processing-fabric-menu" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs {{ $fabricActive ? 'bg-white font-semibold text-brand shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                    Fabric Out/In <span aria-hidden="true">▾</span>
                </button>
                <div id="processing-fabric-menu" x-cloak x-show="open" class="absolute left-0 z-30 mt-1 min-w-40 rounded-lg border border-line bg-white p-1 shadow-lg">
                    <a target="_blank" rel="noopener" href="{{ route('processing.fabric.out') }}" class="block rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">Fabric Out</a>
                    <a target="_blank" rel="noopener" href="{{ route('processing.fabric.in') }}" class="block rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">Fabric In</a>
                </div>
            </div>
        @endif
        @if($activeModule === 'processing' && $user->hasPermissionTo('processing.documents.view'))
            @php($fabricHistoryActive = request()->routeIs('processing.dispatches.index') || request()->routeIs('processing.receipts.index'))
            <div class="relative" x-data="{open:false}" @click.outside="open=false">
                <button type="button" @click="open=!open" :aria-expanded="open" aria-controls="processing-fabric-history-menu" class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs {{ $fabricHistoryActive ? 'bg-white font-semibold text-brand shadow-sm' : 'text-slate-600 hover:bg-white' }}">
                    Fabric history <span aria-hidden="true">▾</span>
                </button>
                <div id="processing-fabric-history-menu" x-cloak x-show="open" class="absolute left-0 z-30 mt-1 min-w-40 rounded-lg border border-line bg-white p-1 shadow-lg">
                    <a target="_blank" rel="noopener" href="{{ route('processing.dispatches.index') }}" class="block rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">Dispatch history</a>
                    <a target="_blank" rel="noopener" href="{{ route('processing.receipts.index') }}" class="block rounded-md px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">Receipt history</a>
                </div>
            </div>
        @endif
        @foreach($subtabs as [$label, $route, $parameters, $routeName, $permission])
            @if(!$permission || $user->hasPermissionTo($permission))
                @php($active = $isSubtabActive($routeName, $parameters))
                <a target="_blank" rel="noopener" href="{{ route($route, $parameters) }}" @if($active) aria-current="page" @endif class="whitespace-nowrap rounded-md px-3 py-1.5 text-xs {{ $active ? 'bg-white font-semibold text-brand shadow-sm' : 'text-slate-600 hover:bg-white' }}">{{ $label }}</a>
            @endif
        @endforeach
        @if(in_array($activeModule, ['processing', 'purchasing'], true))
            <x-erp.module-report-links :module="$activeModule" />
        @endif
    </div>
</nav>
@endif
