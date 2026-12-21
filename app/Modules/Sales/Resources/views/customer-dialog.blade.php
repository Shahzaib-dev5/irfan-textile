@if(auth()->user()->hasPermissionTo('sales.customer.manage'))
<dialog id="customer-dialog" class="w-full max-w-3xl rounded-xl border border-line bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/60">
    <form id="quick-customer-form" class="space-y-4 p-5">
        <div class="flex items-start justify-between gap-4"><div><h2 class="text-xl font-semibold">Add customer</h2><p class="mt-1 text-sm text-slate-500">Customer details are saved to Parties and selected for this sale.</p></div><button type="button" id="close-customer-dialog" class="rounded-lg border border-line px-3 py-1.5">Close</button></div>
        <p id="quick-customer-error" class="hidden rounded-lg bg-rose-50 p-3 text-sm text-rose-700" role="alert"></p>
        <section class="rounded-lg border border-line p-4"><h3 class="font-medium">Party details</h3><input type="hidden" name="existing_party_id" value=""><x-erp.party-search label="Search existing parties"><label class="mt-3 block text-sm">Use an existing party identity (optional)<select id="existing-customer-party" class="mt-1 w-full rounded-lg border border-line px-3 py-2"><option value="">Create a new party identity</option>@foreach($eligibleParties as $existing)<option value="{{ $existing->id }}" data-party="{{ json_encode($existing->only(['code','legal_name','trading_name','party_kind','ntn','sales_tax_registration','cnic','email','phone','notes'])) }}" data-address="{{ $existing->addresses->first()?->address_line_1 }}">{{ $existing->legal_name }} / {{ $existing->code }} / {{ $existing->roles->pluck('type.name')->join(', ') }}</option>@endforeach</select><span class="mt-1 block text-xs text-slate-500">This assigns the Customer role to the shared party and preserves its saved details.</span></label></x-erp.party-search><div class="mt-3 grid gap-3 sm:grid-cols-2">
            <label class="text-sm">Code<input required maxlength="40" name="party[code]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label>
            <label class="text-sm">Legal name<input required maxlength="200" name="party[legal_name]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label>
            <label class="text-sm">Party type<select name="party[party_kind]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"><option value="organization">Organization</option><option value="individual">Individual</option></select></label>
            <label class="text-sm">Name<input maxlength="200" name="party[trading_name]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label>
            <label class="text-sm">Phone<input maxlength="40" name="party[phone]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label>
            <label class="text-sm">Email<input type="email" maxlength="254" name="party[email]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label>
            <label class="text-sm">NTN<input maxlength="30" name="party[ntn]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label><label class="text-sm">Sales tax registration<input maxlength="40" name="party[sales_tax_registration]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label>
            <label class="text-sm">CNIC<input maxlength="25" name="party[cnic]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label>
            <label class="text-sm sm:col-span-2">Address<input name="party[address]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label>
            <label class="text-sm sm:col-span-2">Party notes<textarea rows="2" name="party[notes]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></textarea></label>
            <input type="hidden" name="party[is_active]" value="0">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="party[is_active]" value="1" checked> Active</label>
        </div></section>
        <section class="rounded-lg border border-line p-4"><h3 class="font-medium">Customer settings</h3><div class="mt-3 grid gap-3 sm:grid-cols-2">
            <label class="text-sm">Payment terms<select required name="profiles[customer][payment_term_id]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"><option value="">Choose terms</option>@foreach($terms as $term)<option value="{{ $term->id }}">{{ $term->name }} ({{ $term->due_days }} days)</option>@endforeach</select></label>
            @if(auth()->user()->hasPermissionTo('sales.credit.manage'))<label class="text-sm">Credit limit (PKR)<input required type="number" min="0" step="0.0001" name="profiles[customer][credit_limit]" value="0" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></label><input type="hidden" name="profiles[customer][credit_hold]" value="0"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="profiles[customer][credit_hold]" value="1"> Credit hold</label>@else<input type="hidden" name="profiles[customer][credit_limit]" value="0"><input type="hidden" name="profiles[customer][credit_hold]" value="0"><p class="text-sm text-slate-500">Credit settings default to zero and require administrator permission.</p>@endif
            <label class="text-sm sm:col-span-2">Sales notes<textarea rows="2" name="profiles[customer][sales_notes]" class="mt-1 w-full rounded-lg border border-line px-3 py-2"></textarea></label>
        </div></section>
        <div class="flex justify-end gap-3"><button type="button" id="cancel-customer-dialog" class="rounded-lg border border-line px-4 py-2">Cancel</button><button id="save-quick-customer" class="rounded-lg bg-brand px-5 py-2 text-white">Save and continue</button></div>
    </form>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('customer-dialog');
    const form = document.getElementById('quick-customer-form');
    const errorBox = document.getElementById('quick-customer-error');
    const saveButton = document.getElementById('save-quick-customer');
    const pickerForm = document.getElementById('sales-customer-picker');
    const customerSelect = document.getElementById('customer-select');
    const existingPartySelect = document.getElementById('existing-customer-party');
    existingPartySelect?.addEventListener('change', () => {
        const selected = existingPartySelect.selectedOptions[0];
        form.elements.namedItem('existing_party_id').value = existingPartySelect.value;
        const identityFields = ['code', 'legal_name', 'trading_name', 'party_kind', 'ntn', 'sales_tax_registration', 'cnic', 'email', 'phone', 'notes'];
        identityFields.forEach((key) => {
            const field = form.querySelector(`[name="party[${key}]"]`);
            if (field && field.type !== 'hidden') field.readOnly = Boolean(existingPartySelect.value);
        });
        const address = form.querySelector('[name="party[address]"]');
        if (!existingPartySelect.value) {
            identityFields.forEach((key) => {
                const field = form.querySelector(`[name="party[${key}]"]`);
                if (field && field.type !== 'hidden') field.value = key === 'party_kind' ? 'organization' : '';
            });
            address.value = '';
            return;
        }
        const identity = JSON.parse(selected.dataset.party);
        Object.entries(identity).forEach(([key, value]) => {
            const field = form.querySelector(`[name="party[${key}]"]`);
            if (field) field.value = value ?? '';
        });
        address.value = selected.dataset.address ?? '';
    });
    document.getElementById('open-customer-dialog')?.addEventListener('click', () => dialog.showModal());
    document.getElementById('close-customer-dialog')?.addEventListener('click', () => dialog.close());
    document.getElementById('cancel-customer-dialog')?.addEventListener('click', () => dialog.close());
    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        errorBox.classList.add('hidden');
        saveButton.disabled = true;
        saveButton.textContent = 'Saving…';
        try {
            const response = await fetch(@js(route('sales.customers.quick-store')), {
                method: 'POST',
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                body: new FormData(form),
            });
            const payload = await response.json();
            if (!response.ok) {
                const messages = payload.errors ? Object.values(payload.errors).flat() : [payload.message || 'Could not save this customer.'];
                throw new Error(messages.join(' '));
            }
            customerSelect.add(new Option(payload.label, payload.id, true, true));
            const invoiceSelect = pickerForm.querySelector('[name="invoice"]');
            if (invoiceSelect) invoiceSelect.value = '';
            dialog.close();
            pickerForm.requestSubmit();
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.classList.remove('hidden');
        } finally {
            saveButton.disabled = false;
            saveButton.textContent = 'Save and continue';
        }
    });
});
</script>
@endif
