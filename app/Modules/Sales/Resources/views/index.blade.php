@extends('module.core::layouts.app')
@section('title','Sales '.ucfirst($kind).' records')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl font-semibold">{{ $kind==='order' ? 'Sale order records' : ucfirst($kind).' records' }}</h1>@if(auth()->user()->hasPermissionTo('sales.documents.manage'))<div class="flex gap-2"><a href="{{ route('sales.create',['kind'=>$kind]) }}" class="rounded-lg bg-brand px-4 py-2 text-sm text-white">{{ $kind==='order' ? 'New sale order' : 'New '.$kind }}</a>@if($kind==='dispatch')<a href="{{ route('sales.create',['kind'=>'dispatch','direct'=>1]) }}" class="rounded-lg border border-line px-4 py-2 text-sm">Direct dispatch</a>@endif</div>@endif</div>
<form method="get" class="my-5 flex flex-wrap gap-3"><input type="hidden" name="kind" value="{{ $kind }}"><input name="q" aria-label="Document number" value="{{ request('q') }}" placeholder="Search document number" class="rounded-lg border border-line px-3 py-2 text-sm"><select name="status" aria-label="Status" class="rounded-lg border border-line px-3 py-2 text-sm"><option value="">Active records</option>@foreach(['draft'=>'Saved for later','posted'=>'Confirmed','cancelled'=>'Cancelled','reversed'=>'Reversed'] as $v=>$label)<option value="{{ $v }}" @selected(request('status')===$v)>{{ $label }}</option>@endforeach</select><button class="rounded-lg border border-line bg-white px-4 py-2 text-sm">Filter</button></form>
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500"><tr>
            @foreach(['Document','Type','Date','Customer','Articles / items','Status','PDF / print'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach
        </tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($records as $record)
            <tr class="align-top">
                <td class="p-4"><a class="whitespace-nowrap text-brand" href="{{ route('sales.show',$record) }}">{{ $record->number ?? 'Draft #'.$record->id }}</a></td>
                <td class="p-4">{{ $record->type->name }}@if($summaries[$record->id]['direct'] ?? false)<div class="text-xs text-slate-500">Direct dispatch</div>@endif</td>
                <td class="whitespace-nowrap p-4">{{ $record->document_date->format('d M Y') }}</td>
                <td class="min-w-28 p-4">{{ $summaries[$record->id]['party'] ?? '—' }}</td>
                <td class="p-4"><x-erp.transaction-lines :lines="$summaries[$record->id]['lines'] ?? []" /></td>
                <td class="p-4">{{ \App\Modules\Core\Support\DocumentPresentation::status($record->status) }}</td>
                <td class="p-4"><div class="flex flex-wrap gap-2"><a class="rounded-md border border-line px-3 py-1.5 text-xs text-brand" href="{{ route('sales.document',[$record,'pdf']) }}">Download PDF</a><a class="rounded-md border border-line px-3 py-1.5 text-xs text-brand" target="_blank" rel="noopener" href="{{ route('sales.document',[$record,'print']) }}">View / Print</a></div></td>
            </tr>
        @empty
            <tr><td colspan="7" class="p-6 text-slate-500">No sales records yet. Create an order or record a direct dispatch.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $records->links() }}</div>
@endsection
