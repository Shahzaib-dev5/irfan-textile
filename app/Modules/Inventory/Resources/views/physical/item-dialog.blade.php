<dialog id="ready-suit-item-dialog" aria-labelledby="ready-suit-item-title"
    class="m-auto max-h-[90vh] w-[calc(100%-2rem)] max-w-lg rounded-xl border border-line bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/60">
    <form method="POST" action="{{ route('physical-stock.items.store') }}" class="space-y-4 p-5">
        @csrf
        <h2 id="ready-suit-item-title" class="text-lg font-semibold">Add finished textile item</h2>
        <p class="text-sm text-slate-600">The item will be saved as a Finished Product measured in whole suits.</p>
        <div data-item-errors role="alert" hidden class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800"></div>
        <label class="block text-sm">Item code / SKU
            <input name="sku" maxlength="60" required autofocus class="mt-1 block w-full rounded-lg border-line">
        </label>
        <label class="block text-sm">Item name
            <input name="name" maxlength="200" required class="mt-1 block w-full rounded-lg border-line">
        </label>
        <x-erp.select-filter label="categories">
        <label class="block text-sm">Category
            <select name="category_id" required class="mt-1 block w-full rounded-lg border-line">
                <option value="">Choose category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        </x-erp.select-filter>
        @if($categories->isEmpty())
            <p class="text-sm text-slate-600">Create an active item category in Textile settings before adding a finished item.</p>
        @endif
        <div class="flex justify-end gap-2">
            <button type="button" data-cancel-item class="rounded-lg border border-line px-4 py-2 text-sm">Cancel</button>
            <button type="submit" @disabled($categories->isEmpty()) class="rounded-lg bg-brand px-4 py-2 text-sm text-white disabled:opacity-50">Save and select</button>
        </div>
    </form>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('ready-suit-item-dialog');
        const form = dialog.querySelector('form');
        const save = form.querySelector('[type="submit"]');
        const cancel = form.querySelector('[data-cancel-item]');
        const errors = form.querySelector('[data-item-errors]');
        let picker;
        let saving = false;

        document.addEventListener('ready-suit-item-open', (event) => {
            picker = event.detail.picker;
            dialog.showModal();
        });
        cancel.addEventListener('click', () => dialog.close());
        dialog.addEventListener('cancel', (event) => {
            if (saving) event.preventDefault();
        });
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (save.disabled) return;
            errors.hidden = true;
            saving = save.disabled = cancel.disabled = true;
            save.textContent = 'Saving…';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(form),
                });
                const payload = await response.json();
                if (!response.ok) {
                    errors.textContent = payload.errors
                        ? Object.values(payload.errors).flat().join(' ')
                        : 'The item could not be saved. Check your access and try again.';
                    errors.hidden = false;
                    return;
                }

                const option = new Option(payload.label, payload.label);
                option.dataset.itemId = payload.id;
                picker.list.append(option);
                picker.value = payload.label;
                picker.dispatchEvent(new Event('input', { bubbles: true }));
                form.reset();
                form.querySelector('input[type="search"]').dispatchEvent(new Event('input'));
                dialog.close();
                picker.focus();
            } catch {
                errors.textContent = 'The save could not be verified. Check the item list before trying again.';
                errors.hidden = false;
            } finally {
                saving = save.disabled = cancel.disabled = false;
                save.textContent = 'Save and select';
            }
        });
    })();
</script>
