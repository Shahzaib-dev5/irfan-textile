<div class="panel">
    <p class="mb-3 text-sm">Saving will reverse {{ $correction->number }} and post the corrected voucher on the selected date.</p>
    <label>Reason for correction<textarea name="correction_reason" required minlength="5" maxlength="500">{{ old('correction_reason') }}</textarea></label>
    @if($fields['preserve_allocations'] ?? false)
        <input type="hidden" name="preserve_allocations" value="1">
        <p class="mt-2 text-sm">Existing allocations will carry over. Keep the same party and control account and enter an amount large enough to cover them.</p>
    @elseif($fields['apply_to_open_item_id'] ?? null)
        <p class="mt-2 text-sm">The existing allocation is preselected. Review its amount before saving the replacement.</p>
    @endif
    @foreach($errors->all() as $error)<p role="alert" class="mt-2 text-sm text-red-600">{{ $error }}</p>@endforeach
</div>
