@extends('module.core::layouts.app')
@section('title',$page['title']??'All purchase documents')
@section('breadcrumb','Purchasing / '.($page['title']??'All documents'))
@section('content')
@include('module.purchasing::nav')
<div class="mb-4 flex flex-wrap items-center justify-between gap-4"><h1 class="text-2xl font-semibold">{{ $page['title']??'All purchase documents' }}</h1>@if($kind && auth()->user()->hasPermissionTo('purchasing.documents.manage'))<div class="flex flex-wrap gap-2"><a class="rounded-lg bg-brand px-5 py-3 text-sm text-white" href="{{ route(App\Modules\Purchasing\Services\PurchasingWorkspace::route($kind,'create')) }}">{{ $page['new'] }}</a>@if($kind==='receipt')<a class="rounded-lg border border-line bg-white px-5 py-3 text-sm" href="{{ route('purchasing.receipts.create',['direct'=>1]) }}">Receive without order</a>@endif</div>@endif</div>
<form class="mb-5 flex flex-wrap gap-3"><input class="rounded-lg border border-line bg-white p-2" aria-label="Document number" name="q" value="{{ request('q') }}" placeholder="Document number">@unless($kind)<select class="rounded-lg border border-line bg-white p-2" name="kind" aria-label="Document kind"><option value="">All kinds</option>@foreach(['order','receipt','return','bill'] as $filterKind)<option @selected(request('kind')===$filterKind)>{{ $filterKind }}</option>@endforeach</select>@endunless<select class="rounded-lg border border-line bg-white p-2" name="status" aria-label="Status"><option value="">All statuses</option>@foreach(['draft','posted','cancelled'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ App\Modules\Core\Support\DocumentPresentation::status($status) }}</option>@endforeach</select><x-erp.party-search label="Search suppliers"><select class="rounded-lg border border-line bg-white p-2" name="supplier_party_role_id" aria-label="Supplier"><option value="">All suppliers</option>@foreach($suppliers as $role)<option value="{{ $role->id }}" @selected(request('supplier_party_role_id')==$role->id)>{{ $role->party->legal_name }}</option>@endforeach</select></x-erp.party-search><button class="rounded-lg border border-line px-4 py-2">Filter</button></form>
<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b bg-slate-50 text-slate-500"><tr>
            @foreach(['Number','Date','Supplier','Fabric / items','Document','State'] as $label)<th scope="col" class="p-4">{{ $label }}</th>@endforeach
        </tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($documents as $document)
            <tr class="align-top">
                <td class="p-4"><a class="whitespace-nowrap font-medium text-brand" href="{{ route(App\Modules\Purchasing\Services\PurchasingWorkspace::route(array_search($document->type->code,App\Modules\Purchasing\Services\PurchasingService::TYPES,true),'show'),$document) }}">{{ $document->number ?? 'Draft #'.$document->id }}</a></td>
                <td class="whitespace-nowrap p-4">{{ $document->document_date->format('d M Y') }}</td>
                <td class="min-w-32 p-4">{{ $summaries[$document->id]['party'] ?? '—' }}</td>
                <td class="p-4"><x-erp.transaction-lines :lines="$summaries[$document->id]['lines'] ?? []" /></td>
                <td class="p-4">{{ $document->type->name }}</td>
                <td class="p-4">{{ App\Modules\Core\Support\DocumentPresentation::status(app(App\Modules\Purchasing\Services\PurchasingService::class)->workflow($document)) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-8 text-slate-500">No {{ strtolower($page['title']??'purchase documents') }} found. Use the sidebar to choose the appropriate step.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-5">{{ $documents->links() }}</div>
@endsection
