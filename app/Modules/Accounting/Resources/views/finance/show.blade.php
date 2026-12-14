@extends('module.core::layouts.app')
@section('title',$document->number)
@section('content')
@if($document->type->code === \App\Modules\Accounting\Services\MoneyTransfer::DOCUMENT_CODE)
    <a class="mb-4 inline-block text-sm text-brand no-print" href="{{ route('finance.money-transfers.index') }}">Back to Money Transfer</a>
@endif
@if($document->type->code === 'finance_cash_journal' && auth()->user()->hasPermissionTo('accounting.finance.post'))
<div class="mb-4 no-print"><a class="inline-block rounded-lg bg-brand px-4 py-2 text-sm text-white" href="{{ route('finance.expenses.create') }}">New company expense</a></div>
@endif
<div class="finance"><h1 class="text-2xl font-semibold">{{ \App\Modules\Accounting\Support\FinanceVoucherLabel::forCode($document->type->code,$document->type->name) }} · {{ $document->number }}</h1><p class="mt-2 text-sm">{{ $document->document_date->format('d M Y') }} · {{ $document->status }} · Source ID #{{ $document->id }}</p><div class="mt-4 flex flex-wrap gap-3 no-print">@if($directSupplierBill)<a class="action" href="{{ route('finance.document', [$document, 'pdf-view']) }}" target="_blank" rel="noopener">View PDF</a>@endif<a class="action" href="{{ route('finance.document',[$document,'pdf']) }}">Download A4 PDF</a><a class="action" href="{{ route('finance.document',[$document,'print']) }}" target="_blank">Print</a>@if($document->type->module_code==='accounting' && $document->status==='posted' && !$document->reversal_of_document_id && !$reconciliation && auth()->user()->hasPermissionTo('accounting.finance.reverse'))<a class="action" href="{{ route('finance.create',['kind'=>'reversal','source_document_id'=>$document->id]) }}">Reverse voucher</a>@endif</div>
@if($document->reversal_of_document_id)<p class="panel">Reversal of <a class="text-brand" href="{{ route('finance.show',$document->reversal_of_document_id) }}">document #{{ $document->reversal_of_document_id }}</a>: {{ $document->reason }}</p>@endif
@if($directVendorBill)
    @include('module.accounting::direct-vendor-bills.details', ['bill' => $directVendorBill, 'summary' => $directVendorSummary])
@endif
@if($directSupplierBill)
    @include('module.accounting::direct-supplier-bills.details', ['bill' => $directSupplierBill])
@endif
@if($cashApplications->isNotEmpty())
    <div class="panel">
        <h2 class="font-semibold">{{ $receiptVoucher ? 'Receipt allocations' : 'Payment allocations' }}</h2>
        <div class="scroll">
            <table>
                <thead><tr><th>Applied to</th><th>{{ $receiptVoucher ? 'Received' : 'Paid' }} (PKR)</th></tr></thead>
                <tbody>
                    @foreach($cashApplications as $application)
                        <tr><td>{{ $application['number'] }}</td><td>{{ $application['amount'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@if($document->journal)<div class="panel"><p>{{ $document->journal->description }}</p><div class="scroll"><table><thead><tr><th>Account</th><th>Party</th><th>Description</th><th>Debit PKR</th><th>Credit PKR</th></tr></thead><tbody>@foreach($document->journal->lines as $line)<tr><td>{{ $line->account->code }} — {{ $line->account->name }}</td><td>{{ $line->party?->legal_name ?? '—' }}</td><td>{{ $line->description }}</td><td>{{ $line->debit }}</td><td>{{ $line->credit }}</td></tr>@endforeach</tbody><tfoot><tr><th colspan="3">Balanced total</th><th>{{ $document->journal->total_debit }}</th><th>{{ $document->journal->total_credit }}</th></tr></tfoot></table></div></div>@endif
@if($allocations->isNotEmpty())<div class="panel"><h2 class="font-semibold">Settlement allocations</h2><table><tr><th>Debit item</th><th>Credit item</th><th>PKR</th><th>Reverses</th></tr>@foreach($allocations as $a)<tr><td>#{{ $a->debit_open_item_id }}</td><td>#{{ $a->credit_open_item_id }}</td><td>{{ $a->amount }}</td><td>{{ $a->reverses_allocation_id ?? '—' }}</td></tr>@endforeach</table></div>@endif
@if($reconciliation)<div class="panel"><h2 class="font-semibold">Bank reconciliation</h2><p>Statement {{ $reconciliation->statement_closing_balance }} − unpresented {{ $reconciliation->unpresented_outflow }} + uncredited {{ $reconciliation->uncredited_inflow }} = books {{ $reconciliation->book_closing_balance }}</p><p>{{ $reconciliation->explanation }}</p><table><tr><th>Statement line</th><th>Journal line</th><th>Matched PKR</th></tr>@foreach($matches as $m)<tr><td>{{ $m->bank_statement_line_id }}</td><td>{{ $m->journal_line_id }}</td><td>{{ $m->matched_amount }}</td></tr>@endforeach</table>
@if($document->status==='posted' && !$document->reversal_of_document_id && auth()->user()->hasPermissionTo('accounting.finance.reverse') && auth()->user()->hasPermissionTo('accounting.finance.reconcile'))<form class="no-print mt-4" method="POST" action="{{ route('finance.bank.confirm') }}">@csrf<input type="hidden" name="action" value="reverse"><input type="hidden" name="source_document_id" value="{{ $document->id }}"><input type="hidden" name="idempotency_key" value="{{ (string)Illuminate\Support\Str::uuid() }}"><label>Reversal date<input type="date" name="document_date" required value="{{ App\Modules\Inventory\Services\InventoryGuard::businessDate() }}"></label><label>Reason<input name="description" minlength="5" required></label><button class="mt-3">Reverse reconciliation</button></form>@endif</div>@endif
<div class="panel"><h2 class="font-semibold">Audit history</h2>@foreach($document->events as $event)<p class="mt-2 text-sm">{{ $event->created_at }} · {{ $event->to_status }} · User #{{ $event->actor_id }} · {{ $event->reason }}</p>@endforeach</div></div>
@endsection
