<section class="mt-5 rounded-xl border border-line bg-white p-5">
    <h2 class="mb-3 font-semibold">Fabric saved for later</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50"><tr>@foreach(['Draft','Date','Vendor','Fabric / service'] as $label)<th scope="col" class="p-3">{{ $label }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-line">
            @foreach($fabricDrafts as $draft)
                <tr class="align-top">
                    <td class="p-3"><a class="whitespace-nowrap text-brand" href="{{ route('processing.fabric.draft',$draft) }}">Fabric {{ ucfirst($draft->kind) }} #{{ $draft->id }}</a></td>
                    <td class="whitespace-nowrap p-3">{{ $draft->details['document_date'] ?? '—' }}</td>
                    <td class="p-3">{{ $draftSummaries[$draft->id]['party'] ?? '—' }}</td>
                    <td class="p-3"><x-erp.transaction-lines :lines="$draftSummaries[$draft->id]['lines'] ?? []" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $fabricDrafts->links() }}</div>
</section>
