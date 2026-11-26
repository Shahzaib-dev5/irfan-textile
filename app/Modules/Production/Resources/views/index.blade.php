@extends('module.core::layouts.app')
@section('title',$kind==='batch'?'Production orders / batches':'Production reports')
@section('content')
@include('module.production::nav')<div class="mb-5 flex flex-wrap justify-between gap-4"><div><h1 class="text-2xl font-semibold">{{ $kind==='batch'?'Production orders / batches':'Consumption & output reports' }}</h1><p class="mt-2 text-sm text-slate-500">{{ $kind==='batch'?'Confirm the plan once. Open a batch to record partial output or linked external processing.':'Each report consumes actual input and receives output together. Unfinished material stays as traceable physical WIP.' }}</p></div>@if(auth()->user()->hasPermissionTo('production.manage'))<a class="h-fit rounded-lg bg-brand px-4 py-3 text-sm text-white" href="{{ route('production.'.($kind==='batch'?'batches':'reports').'.create') }}">{{ $kind==='batch'?'New production batch':'Record consumption & output' }}</a>@endif</div>
<form class="mb-5 flex flex-wrap gap-3"><input name="q" value="{{ request('q') }}" placeholder="Document number" aria-label="Document number" class="min-w-0 rounded-lg border border-line p-2"><select name="status" aria-label="Status" class="rounded-lg border border-line p-2"><option value="">All statuses</option>@foreach(['draft','posted','cancelled'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ App\Modules\Core\Support\DocumentPresentation::status($s) }}</option>@endforeach</select><button class="rounded-lg border border-line px-4 py-2">Filter</button></form>
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50"><tr>
            @foreach(['Document','Date','Materials / output','Status'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach
        </tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($documents as $d)
            <tr class="align-top">
                <td class="p-4"><a class="whitespace-nowrap text-brand" href="{{ route('production.show',$d) }}">{{ $d->number ?? 'Saved #'.$d->id }}</a></td>
                <td class="whitespace-nowrap p-4">{{ $d->document_date->format('d M Y') }}</td>
                <td class="p-4"><x-erp.transaction-lines :lines="$summaries[$d->id]['lines'] ?? []" /></td>
                <td class="p-4">{{ App\Modules\Core\Support\DocumentPresentation::status($d->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="p-6 text-slate-500">No documents match. Start with a published recipe and batch.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $documents->links() }}</div>
@endsection
