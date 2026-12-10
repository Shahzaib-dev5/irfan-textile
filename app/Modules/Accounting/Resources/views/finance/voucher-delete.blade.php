@extends('module.core::layouts.app')
@section('title', 'Delete voucher')
@section('content')
<div class="finance max-w-xl">
    <h1 class="text-2xl font-semibold">Delete voucher {{ $voucher->number }}</h1>
    <p class="mt-2 text-sm">This posts a reversal, reopens any affected outstanding items and keeps the original voucher in history.</p>
    <form class="panel space-y-4" method="POST" action="{{ route('finance.vouchers.destroy', [$kind, $voucher]) }}">
        @csrf
        @method('DELETE')
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) Illuminate\Support\Str::uuid()) }}">
        <label>Reversal date<input type="date" name="document_date" required value="{{ old('document_date', max(App\Modules\Inventory\Services\InventoryGuard::businessDate(), $voucher->document_date->format('Y-m-d'))) }}"></label>
        <label>Reason for reversal<textarea name="correction_reason" required minlength="5" maxlength="500">{{ old('correction_reason') }}</textarea></label>
        @foreach($errors->all() as $error)<p role="alert" class="text-sm text-red-600">{{ $error }}</p>@endforeach
        <button type="submit">Confirm reversal</button>
        <a class="ml-3 text-sm text-brand" href="{{ route('finance.vouchers.index', $kind) }}">Cancel</a>
    </form>
</div>
@endsection
