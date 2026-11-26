@extends('module.core::layouts.app')
@section('title',$page['title']??'All processing documents')
@section('breadcrumb','Processing / '.($page['title']??'All documents'))
@section('content')
@include('module.processing::nav')
<div class="mb-6 flex flex-wrap items-start justify-between gap-4"><div><h1 class="text-2xl font-semibold">{{ $page['title']??'All processing documents' }}</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">{{ $page['help']??'An archive of jobs, challans, receipts and contractor bills. Use the sidebar for a focused workflow.' }}</p></div>@if($kind && auth()->user()->hasPermissionTo('processing.documents.manage'))<a href="{{ route(match($kind){'dispatch'=>'processing.fabric.out','receipt'=>'processing.fabric.in',default=>App\Modules\Processing\Services\ProcessingWorkspace::route($kind,'create')}) }}" class="rounded-lg bg-brand px-5 py-3 text-sm font-medium text-white">{{ $page['new'] }}</a>@endif</div>
@if($kind)<div class="mb-5 rounded-xl border border-line bg-white p-4 text-sm text-slate-600"><strong class="text-ink">What happens here?</strong> {{ ['job'=>'Choose the route, check each vendor and rate, then confirm. Next: dispatch the actual fabric.','dispatch'=>'Confirm only the fabric physically handed over. Next: receive fabric against that challan.','receipt'=>'Confirm actual returned output and measured loss. Next: release inspected output for the next stage, or prepare the contractor bill.','bill'=>'Match unbilled accepted service quantities. Review the invoice number carefully; saved processing drafts cannot currently be edited.'][$kind] }}</div>@endif
<form class="mb-5 flex flex-wrap gap-3"><input aria-label="Search documents" name="q" value="{{ request('q') }}" placeholder="Number or contractor reference" class="rounded-lg border border-line bg-white p-2">@unless($kind)<select aria-label="Document type" name="kind" class="rounded-lg border border-line bg-white p-2"><option value="">All documents</option>@foreach(App\Modules\Processing\Services\ProcessingWorkspace::PAGES as $k=>$p)<option value="{{ $k }}" @selected(request('kind')===$k)>{{ $p['title'] }}</option>@endforeach</select>@endunless<select aria-label="Status" name="status" class="rounded-lg border border-line bg-white p-2"><option value="">All states</option>@foreach(['draft','posted','cancelled'] as $state)<option value="{{ $state }}" @selected(request('status')===$state)>{{ App\Modules\Core\Support\DocumentPresentation::status($state) }}</option>@endforeach</select><button class="rounded-lg border border-line px-4 py-2">Filter</button></form>
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500"><tr>
            @foreach(['Document','Type','Date','Vendor','Fabric / service','Reference','Status','Next action'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach
        </tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($documents as $d)
            @php($showUrl = route(App\Modules\Processing\Services\ProcessingWorkspace::route(str_replace('processing_','',$d->type->code),'show'),$d))
            <tr class="align-top">
                <td class="p-4"><a class="whitespace-nowrap font-medium text-brand" href="{{ $showUrl }}">{{ $d->number ?? 'Draft #'.$d->id }}</a></td>
                <td class="p-4">{{ $d->type->name }}</td>
                <td class="whitespace-nowrap p-4">{{ $d->document_date->format('d M Y') }}</td>
                <td class="min-w-28 p-4">{{ $summaries[$d->id]['party'] ?? '—' }}</td>
                <td class="p-4"><x-erp.transaction-lines :lines="$summaries[$d->id]['lines'] ?? []" /></td>
                <td class="p-4">{{ $summaries[$d->id]['reference'] ?? $d->external_reference ?? '—' }}</td>
                <td class="p-4">{{ App\Modules\Core\Support\DocumentPresentation::status($d->status) }}</td>
                <td class="p-4"><a class="text-brand" href="{{ $showUrl }}">{{ $d->status==='draft' ? 'Open saved entry' : 'Open details' }} &rarr;</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="p-8 text-center text-slate-500">No {{ strtolower($page['title']??'documents') }} found. {{ $kind?'Use the button above to begin.':'Choose a workflow from the sidebar.' }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $documents->links() }}</div>
@if($fabricDrafts?->isNotEmpty())
    @include('module.processing::fabric-drafts')
@endif
@endsection
