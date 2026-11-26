@extends('module.core::layouts.app')
@section('title','Packing records')
@section('content')
@include('module.finished-goods::nav')<div class="mb-5 flex flex-wrap justify-between gap-3"><h1 class="text-2xl font-semibold">Packing / recovery records</h1>@if(auth()->user()->hasPermissionTo('finished-goods.manage'))<a href="{{ route('finished-goods.create') }}" class="rounded-lg bg-brand px-4 py-2 text-sm text-white">New packing / recovery</a>@endif</div>
<form method="GET" class="mb-5 flex flex-wrap gap-3"><input name="q" value="{{ request('q') }}" placeholder="Document number" class="rounded-lg border border-line p-2 text-sm"><select name="status" class="rounded-lg border border-line p-2 text-sm"><option value="">All states</option>@foreach(['draft','posted','cancelled'] as $state)<option value="{{ $state }}" @selected(request('status')===$state)>{{ App\Modules\Core\Support\DocumentPresentation::status($state) }}</option>@endforeach</select><button class="rounded-lg border border-line px-4 py-2 text-sm">Filter</button></form>
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50"><tr>
            @foreach(['Reference','Date','Items / output','State'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach
        </tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($records as $d)
            <tr class="align-top">
                <td class="p-4"><a class="whitespace-nowrap text-brand" href="{{ route('finished-goods.show',$d) }}">{{ $d->number ?? 'Saved #'.$d->id }}</a></td>
                <td class="whitespace-nowrap p-4">{{ $d->document_date->format('d M Y') }}</td>
                <td class="p-4"><x-erp.transaction-lines :lines="$summaries[$d->id]['lines'] ?? []" /></td>
                <td class="p-4">{{ App\Modules\Core\Support\DocumentPresentation::status($d->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="p-6 text-slate-500">No packing records.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $records->links() }}</div>
@endsection
