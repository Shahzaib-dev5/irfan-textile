@extends('module.core::layouts.app')
@section('title','Inventory documents')
@section('content')
<div class="mb-6 flex flex-wrap justify-between gap-4"><div><h1 class="text-2xl font-semibold">Inventory documentS</h1><p class="mt-1 text-sm text-slate-500">Opening stock, adjustments and warehouse transfers. Move stock between warehouses using New warehouse transfer.</p></div>@can('create',App\Models\Document::class)<div class="flex flex-wrap gap-3"><a class="rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('inventory.documents.create') }}">Opening / adjustment</a>@if(auth()->user()->hasPermissionTo('inventory.post'))<a class="rounded-lg border border-line bg-white px-4 py-2 text-sm" href="{{ route('inventory.documents.create',['kind'=>'transfer']) }}">New warehouse transfer</a>@endif</div>@endcan</div>
<form class="mb-5 flex gap-3"><input aria-label="Document number" name="q" value="{{ request('q') }}" placeholder="Document number" class="rounded-lg border-line"><select aria-label="Document status" name="status" class="rounded-lg border-line"><option value="">All statuses</option>@foreach(['draft','posted','reversed','cancelled'] as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select><button class="rounded-lg border border-line px-4">Filter</button></form>
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b bg-slate-50 text-slate-500"><tr>
            @foreach(['Document','Date','Type','Stock / warehouse','Status','Reference'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach
        </tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($documents as $document)
            <tr class="align-top">
                <td class="p-4"><a class="whitespace-nowrap font-semibold text-brand" href="{{ route('inventory.documents.show',$document) }}">{{ $document->number ?? 'Draft #'.$document->id }}</a>@if($document->reversal_of_document_id)<div class="text-xs text-slate-500">Reversal</div>@endif</td>
                <td class="whitespace-nowrap p-4">{{ $document->document_date->format('d M Y') }}</td>
                <td class="p-4">{{ $document->type->code === 'inventory_transfer' ? 'Warehouse transfer' : $document->type->name }}</td>
                <td class="p-4"><x-erp.transaction-lines :lines="$summaries[$document->id]['lines'] ?? []" /></td>
                <td class="p-4">{{ ucfirst($document->status) }}</td>
                <td class="p-4">{{ $document->external_reference }}</td>
            </tr>
        @empty
            <tr><td class="p-8 text-slate-500" colspan="6">No inventory documents.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $documents->links() }}</div>
@endsection
