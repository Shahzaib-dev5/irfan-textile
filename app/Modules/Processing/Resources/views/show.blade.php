@extends('module.core::layouts.app')
@section('title',$document->number ?? 'Processing draft')
@section('content')
@if($document->status==='draft' && auth()->user()->hasPermissionTo('processing.documents.manage'))
<form method="POST" action="{{ route('processing.destroy',$document) }}" class="mb-4 flex justify-end print:hidden" onsubmit="return confirm('Delete this saved draft? Confirmed processing history cannot be deleted.')">@csrf @method('DELETE')<input type="hidden" name="lock_version" value="{{ $document->lock_version }}"><button class="rounded-lg border border-rose-200 px-4 py-2 text-sm text-rose-700">Delete draft</button></form>
@endif
@include('module.processing::nav')
@php($company=App\Models\Company::find(1))
<div class="mb-6 flex flex-wrap justify-between gap-4"><div><p class="text-xs uppercase tracking-widest text-slate-400">{{ $company?->legal_name }}</p><h1 class="mt-1 text-2xl font-semibold">{{ $document->type->name }} · {{ $document->number ?? 'Draft #'.$document->id }}</h1><p class="mt-2 text-sm text-slate-500">{{ $document->document_date->format('d M Y') }} · {{ App\Modules\Core\Support\DocumentPresentation::status($document->status) }}</p></div><div class="flex flex-wrap gap-2 print:hidden"><a class="h-fit rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('processing.pdf',$document) }}">Download PDF</a><a target="_blank" rel="noopener" class="h-fit rounded-lg border border-line bg-white px-4 py-2 text-sm" href="{{ route('processing.print',$document) }}">Print document</a></div></div>
<p class="mb-4 text-xs text-slate-500">{{ $company?->address_text }} @if($company?->phone) | {{ $company->phone }} @endif</p>
<div class="mb-6 grid gap-4 rounded-xl border border-line bg-white p-6 text-sm md:grid-cols-2">
@if($kind==='job')<p><span class="block text-xs text-slate-400">ROUTE</span>{{ $header->route->route_code }} v{{ $header->route->version_number }} · {{ $header->route->name }}</p><p>Planned input: {{ $header->planned_input_quantity }} {{ $header->lines->first()->inputItem->baseUnit->code }}</p><p>Required by: {{ $header->required_by?->format('d M Y') ?? '—' }}</p><p>{{ $header->instructions }}</p>
@elseif($kind==='bill')<p>Contractor: {{ $header->supplier->party->legal_name }}</p><p>Invoice: {{ $header->supplier_invoice_number }} · {{ $header->supplier_invoice_date->format('d M Y') }}</p><p>Due: {{ $header->due_on->format('d M Y') }}</p>@if(bccomp($header->processingBillAdjustment(),'0',4)!==0)<p>Bill adjustment: PKR {{ $header->processingBillAdjustment() }}</p>@endif<p class="font-semibold">Total: PKR {{ $header->gross_amount }}</p>
@else<p>Job: <a class="text-brand" href="{{ route('processing.show',$header->processing_job_document_id) }}">{{ $header->job->document->number }}</a></p><p>Contractor: {{ $header->vendor->role->party->legal_name }}</p><p>Contractor reference: {{ $header->contractor_reference ?? '—' }}</p>@if($kind==='receipt')<p>{{ $header->remarks }}</p>@endif
@endif</div>
<div class="overflow-x-auto rounded-xl border border-line bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-50"><tr>
@if($kind==='job')@foreach(['Stage / service','Input / output','Vendor','Planned input / output','Snapshot PKR rate','Rate date'] as $h)<th class="p-4">{{ $h }}</th>@endforeach
@elseif($kind==='dispatch')@foreach(['Stage','Source lot / item','Contractor location','Issued','Outstanding'] as $h)<th class="p-4">{{ $h }}</th>@endforeach
@elseif($kind==='receipt')@foreach(['Stage / disposition','Dispatch reference','Output lot / roll','Input closed','Returned','Gain','Loss','Service quantity','Charge PKR','Loss cost PKR'] as $h)<th class="p-4">{{ $h }}</th>@endforeach
@else @foreach(['Description','Service quantity','Receipt rate PKR','Invoice rate PKR','Net PKR','Cost difference PKR'] as $h)<th class="p-4">{{ $h }}</th>@endforeach @endif
</tr></thead><tbody class="divide-y divide-line">@foreach($header->lines as $l)<tr>
@if($kind==='job')<td class="p-4">{{ $l->line_no }} · {{ $l->service->name }}</td><td class="p-4">{{ $l->inputItem->sku }} → {{ $l->outputItem->sku }}</td><td class="p-4">{{ $l->vendorService->vendor->role->party->legal_name }}</td><td class="p-4">{{ $l->planned_input_quantity }} / {{ $l->planned_output_quantity }}</td><td class="p-4">{{ $l->rate_pending?'Rate pending':$l->agreed_unit_rate_pkr.' / '.$l->billingUnit->code }}</td><td class="p-4">{{ $l->rate_effective_date->format('d M Y') }}</td>
@elseif($kind==='dispatch')<td class="p-4">{{ $l->step->line_no }} · {{ $l->step->service->name }}</td><td class="p-4">{{ $l->source->lot->lot_number }} / {{ $l->source->roll?->roll_number }} · {{ $l->source->lot->item->sku }}</td><td class="p-4">{{ $l->contractor->location->code }}</td><td class="p-4">{{ $l->quantity }} {{ $l->source->lot->item->baseUnit->code }}</td><td class="p-4">{{ $document->status==='posted'?$service->outstanding($l):'Not posted' }}</td>
@elseif($kind==='receipt')<td class="p-4">{{ $l->step->service->name }} · {{ $l->disposition }}</td><td class="p-4">{{ $l->dispatchLine->dispatch->document->number }} #{{ $l->dispatchLine->line_no }}</td><td class="p-4">
    {{ $l->output->lot->lot_number }} @if($l->output->roll) · {{ $l->output->roll->roll_number }} @endif
    @if(($fabricFlow->details['return_unit_code'] ?? null)==='MIXED' || isset($fabricFlow->details['receipt_lines']))
        <span class="block text-xs text-slate-500">{{ $l->output->lot->item->name }} @if($l->output->lot->external_lot_reference) · {{ $l->output->lot->external_lot_reference }} @endif</span>
    @endif
</td><td class="p-4">{{ $l->source_quantity }} {{ $l->step->inputItem->baseUnit->code }}</td><td class="p-4">{{ $l->output_quantity }} {{ $l->output->lot->item->baseUnit->code }}<span class="block text-xs text-slate-500">Retained: {{ $l->output_source_equivalent_quantity }} {{ $l->step->inputItem->baseUnit->code }}</span></td><td class="p-4">{{ $l->gain_quantity }} {{ $l->step->inputItem->baseUnit->code }}</td><td class="p-4">{{ bcadd($l->normal_loss_quantity,$l->abnormal_loss_quantity,6) }}</td><td class="p-4">{{ $l->accepted_service_quantity }} {{ $l->billingUnit->code }} @ PKR {{ $l->unit_rate_pkr }}</td><td class="p-4">{{ $l->service_accrual_pkr }}</td><td class="p-4">{{ $l->abnormal_loss_cost_pkr }}</td>
@else<td class="p-4">{{ $l->description }}</td><td class="p-4">{{ $l->quantity }}</td><td class="p-4">{{ $l->processingMatches->first()?->receiptLine?->unit_rate_pkr }}</td><td class="p-4">{{ $l->unit_price }}</td><td class="p-4">{{ $l->net_amount }}</td><td class="p-4">{{ bcsub($l->net_amount,$l->processingMatches->first()?->accrued_value_relieved??'0',4) }}</td>@endif</tr>@endforeach</tbody></table></div>

@if($kind==='dispatch')
@foreach($header->lines as $line)
@if($line->source->lot->origin?->type->code==='fabric_cutting')<p class="mt-4 text-sm"><a class="text-brand underline" href="{{ route('processing.cutting.show',$line->source->lot->origin_document_id) }}">View cutting: consumed meters and dispatched pieces</a></p>@endif
@endforeach
@endif
@if($fabricFlow)
@include('module.processing::fabric-details')
@endif
@if($kind==='job')<section class="mt-6 overflow-x-auto rounded-xl border border-line bg-white p-6"><h2 class="mb-3 font-semibold">Stage progress</h2><table class="w-full text-left text-sm"><thead class="text-slate-500"><tr><th class="py-3">Stage / base unit</th>@foreach(['Issued','Accepted (source unit)','Rejected returns','Normal loss','Abnormal loss','Outstanding custody'] as $label)<th class="px-3 py-3">{{ $label }}</th>@endforeach</tr></thead><tbody>@foreach($header->lines as $stage)<tr class="border-t border-line"><td class="py-3">{{ $stage->line_no }} / {{ $stage->inputItem->baseUnit->code }}</td>@foreach($progress[$stage->id] as $quantity)<td class="px-3 py-3">{{ $quantity }}</td>@endforeach</tr>@endforeach</tbody></table></section>@endif
@if($document->status==='posted' && auth()->user()->hasPermissionTo('processing.documents.manage'))
<section class="mt-5 rounded-xl border border-line bg-white p-5 print:hidden"><h2 class="mb-3 font-semibold">What to do next</h2><div class="flex flex-wrap gap-3">
@if($kind==='job')
@foreach($header->lines as $stage)<a class="rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('processing.dispatches.create',['job'=>$document->id,'step'=>$stage->id]) }}">Dispatch stage {{ $stage->line_no }}: {{ $stage->service->name }}</a>@endforeach
<p class="w-full text-xs text-slate-500">Sequential stages use the previous stage's accepted fabric. Grouped Fabric Out lines each use their own released stock.</p>
@elseif($kind==='dispatch')
@if($canReceive)<a class="rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('processing.fabric.in',['dispatch'=>$document->id]) }}">Receive fabric from this dispatch</a>@else<p class="text-sm text-slate-500">All fabric from this dispatch has been received and reconciled.</p>@endif
<a class="rounded-lg border border-line px-4 py-2 text-sm" href="{{ route('processing.custody',['job'=>$header->processing_job_document_id]) }}">Check stock with vendor</a>
@elseif($kind==='receipt')
@if($canBill)<a class="rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('processing.bills.create',['receipt'=>$document->id]) }}">Create contractor bill</a>@else<p class="text-sm text-slate-500">No unbilled charges remain on this receipt.</p>@endif
@if($nextStep)<a class="rounded-lg border border-line px-4 py-2 text-sm" href="{{ route('processing.dispatches.create',['job'=>$header->processing_job_document_id,'step'=>$nextStep->id]) }}">Dispatch next stage: {{ $nextStep->service->name }}</a><p class="w-full text-xs text-slate-500">Returned stock must be quality released before the next dispatch.</p>@endif
<a class="rounded-lg border border-line px-4 py-2 text-sm" href="{{ route('processing.jobs.show',$header->processing_job_document_id) }}">Open job progress</a>
@else<a class="rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('processing.payables') }}">View payable sources</a><p class="w-full text-xs text-slate-500">This records the contractor obligation. Payments are recorded separately in Accounting & finance.</p>@endif
</div></section>
@endif
@if($document->status==='draft')<div class="mt-6 grid gap-5 print:hidden md:grid-cols-2">@if(auth()->user()->hasPermissionTo(App\Modules\Processing\Services\ProcessingService::PERMISSIONS[$kind]))<form method="POST" action="{{ route('processing.action',[$document,'post']) }}" class="rounded-xl border border-line bg-white p-6">@csrf<input type="hidden" name="request_key" value="{{ (string)Illuminate\Support\Str::uuid() }}"><input type="hidden" name="lock_version" value="{{ $document->lock_version }}"><p class="mb-4 text-sm text-slate-500">{{ App\Modules\Core\Support\DocumentPresentation::effect('processing',$kind) }}</p><button class="rounded-lg bg-brand px-5 py-2 text-sm text-white">{{ App\Modules\Core\Support\DocumentPresentation::label('processing',$kind) }}</button></form>@endif
@if(auth()->user()->hasPermissionTo('processing.documents.manage'))<form method="POST" action="{{ route('processing.action',[$document,'cancel']) }}" class="rounded-xl border border-line bg-white p-6">@csrf<input type="hidden" name="request_key" value="{{ (string)Illuminate\Support\Str::uuid() }}"><input type="hidden" name="lock_version" value="{{ $document->lock_version }}"><label class="text-sm">Cancellation reason<input required minlength="10" name="reason" class="my-3 block w-full rounded-lg border border-line p-2"></label><button class="rounded-lg border border-line px-4 py-2 text-sm">Cancel saved entry</button></form>@endif</div>@endif
@if($document->journal)<div class="mt-6 rounded-xl border border-line bg-white p-6"><h2 class="mb-3 font-semibold">Posting journal</h2><table class="w-full text-left text-sm"><thead><tr><th class="py-2">Account</th><th>Debit PKR</th><th>Credit PKR</th></tr></thead><tbody>@foreach($document->journal->lines as $l)<tr><td class="py-2">{{ $l->account->code }} · {{ $l->account->name }}</td><td>{{ $l->debit }}</td><td>{{ $l->credit }}</td></tr>@endforeach</tbody></table></div>@endif
@if($related->isNotEmpty())
<div class="mt-6 rounded-xl border border-line bg-white p-6">
    <h2 class="mb-3 font-semibold">Job execution history</h2>
    <x-erp.transaction-activity :documents="$related" :summaries="$relatedSummaries" show-route="processing.show" party-heading="Vendor" />
</div>
@endif
<div class="mt-6 rounded-xl border border-line bg-white p-6"><h2 class="mb-3 font-semibold">Document history</h2>@foreach($document->events as $e)<p class="py-1 text-xs text-slate-500">{{ $e->created_at }} · {{ $e->reason }} · User #{{ $e->actor_id }}</p>@endforeach</div>
@if(in_array($kind,['dispatch','receipt']))<div class="mt-10 grid grid-cols-2 gap-10 text-xs text-slate-500"><p class="border-t border-line pt-3">Company representative / date</p><p class="border-t border-line pt-3">Contractor representative / date</p></div>@endif
@endsection
