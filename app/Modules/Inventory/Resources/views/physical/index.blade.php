@extends('module.core::layouts.app')
@section('title', $fabric ? 'Processed fabric inventory' : 'Physical suit stock')
@section('content')
<h1 class="text-2xl font-semibold">{{ $fabric ? 'Processed fabric inventory' : 'Physical suit stock' }}</h1>
<p class="mt-2 text-sm text-slate-600">{{ $fabric ? 'Actual processing output by batch and warehouse. Open source history for the services and vendors involved.' : 'Ready suits by textile item and warehouse. Quantities come from confirmed stock movements.' }}</p>
<div class="my-5 flex flex-wrap gap-3 text-sm">
@if(!$fabric && auth()->user()->hasPermissionTo('inventory.manage'))<a class="rounded-lg bg-brand px-4 py-2 text-white" href="{{ route('physical-stock.create') }}">Add ready suits</a>@endif
<a class="rounded-lg border border-line px-4 py-2" href="{{ route($fabric ? 'physical-stock.index' : 'physical-stock.fabric') }}">{{ $fabric ? 'Physical suit stock' : 'Processed fabric' }}</a>
@if(auth()->user()->hasPermissionTo('inventory.manage'))<a class="rounded-lg border border-line px-4 py-2" href="{{ route('inventory.documents.create',['kind'=>'adjustment']) }}">Count correction / damage</a>@endif
<a class="rounded-lg border border-line px-4 py-2" href="{{ route('inventory.movements') }}">Stock ledger</a>
@if(!$fabric && auth()->user()->hasPermissionTo('finished-goods.view'))<a class="rounded-lg border border-line px-4 py-2" href="{{ route('finished-goods.inventory') }}">Inspect / release ready stock</a>@endif
@if(auth()->user()->hasPermissionTo('sales.documents.view'))<a class="rounded-lg border border-line px-4 py-2" href="{{ route('sales.overview') }}">Wholesale</a>@endif
</div>
<form method="GET" class="mb-5 flex flex-wrap gap-3"><input aria-label="Search stock" name="q" value="{{ request('q') }}" placeholder="{{ $fabric ? 'Article, name or batch' : 'Article or name' }}" class="rounded-lg border-line"><x-erp.warehouse-filter /><select aria-label="Quality" name="quality_status" class="rounded-lg border-line"><option value="">All quality</option>@foreach(['pending','released','held','rejected'] as $q)<option @selected(request('quality_status')===$q)>{{ $q }}</option>@endforeach</select><button class="rounded-lg border border-line px-4">Filter</button>
@if(!$fabric)
<button type="submit" formaction="{{ route('physical-stock.availability.pdf') }}" class="rounded-lg border border-line px-4 py-2 font-semibold">Download stock PDF</button>
<button type="submit" formaction="{{ route('physical-stock.availability.print') }}" formtarget="_blank" class="rounded-lg border border-line px-4 py-2 font-semibold">Print stock report</button>
@endif
</form>
<div class="overflow-x-auto rounded-xl border border-line bg-white"><table class="w-full whitespace-nowrap text-left text-sm"><thead class="bg-slate-50"><tr>@foreach(['Article / name','Category / configuration',...($fabric ? ['Batch / Vol reference'] : []),'Warehouse','Quality','On hand','Reserved','Available','Cost value PKR','History'] as $label)<th class="p-4">{{ $label }}</th>@endforeach</tr></thead><tbody>
@forelse($positions as $p)<tr class="border-t border-line"><td class="p-4">{{ $p->lot->item->sku }}<div class="max-w-sm whitespace-normal text-xs text-slate-500">{{ $p->lot->item->name }}</div></td><td class="p-4">{{ $p->lot->item->category->name }} @if($configuration = $p->lot->item->variant?->configuration_code)<div class="text-xs text-slate-500">{{ $p->lot->item->variant->designColorLabel() }} / {{ $configuration }}</div>@endif</td>@if($fabric)<td class="p-4">{{ $p->lot->lot_number }}<div class="text-xs">{{ $p->lot->external_lot_reference }}</div></td>@endif<td class="p-4">{{ $p->location->display_name }}</td><td class="p-4">{{ $p->lot->quality_status }}</td><td class="p-4">{{ $p->ledger_quantity }} {{ $p->lot->item->baseUnit->code }}</td><td class="p-4">{{ $p->ledger_reserved }}</td><td class="p-4">{{ bcsub($p->ledger_quantity,$p->ledger_reserved,6) }}</td><td class="p-4">{{ $p->carrying_value }}</td><td class="p-4"><a class="text-brand" href="{{ route('inventory.movements',['position_id'=>$p->id]) }}">Stock movements</a>@if(auth()->user()->hasPermissionTo('finished-goods.view'))@foreach($p->layers as $layer)<a class="mt-2 block text-brand" href="{{ route('finished-goods.trace',$layer->id) }}">Source / process history #{{ $layer->id }}</a>@endforeach @endif</td></tr>
@empty<tr><td colspan="{{ $fabric ? 10 : 9 }}" class="p-6">No stock records match this selection.</td></tr>@endforelse
</tbody></table></div><div class="mt-5">{{ $positions->links() }}</div>
<p class="mt-4 text-sm text-slate-500">Available = on hand minus reservations. Only released stock at eligible internal storage can be dispatched. Quantity is never edited directly.</p>
@endsection
