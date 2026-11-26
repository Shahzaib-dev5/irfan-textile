@props(['documents', 'summaries', 'showRoute', 'partyHeading' => null, 'empty' => 'No transactions yet.'])

<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500"><tr>
            @foreach(['Document','Date',...($partyHeading ? [$partyHeading] : []),'Items / details','Status'] as $label)
                <th scope="col" class="p-3">{{ $label }}</th>
            @endforeach
        </tr></thead>
        <tbody class="divide-y divide-line">
        @forelse($documents as $document)
            <tr class="align-top">
                <td class="p-3">
                    <a class="whitespace-nowrap font-medium text-brand" href="{{ route($showRoute, $document) }}">{{ $document->number ?? 'Draft #'.$document->id }}</a>
                    <div class="text-xs text-slate-500">{{ $document->type->name }}</div>
                </td>
                <td class="whitespace-nowrap p-3">{{ $document->document_date->format('d M Y') }}</td>
                @if($partyHeading)<td class="min-w-28 p-3">{{ $summaries[$document->id]['party'] ?? '—' }}</td>@endif
                <td class="p-3"><x-erp.transaction-lines :lines="$summaries[$document->id]['lines'] ?? []" /></td>
                <td class="p-3">{{ \App\Modules\Core\Support\DocumentPresentation::status($document->status) }}</td>
            </tr>
        @empty
            <tr><td class="p-3 text-slate-500" colspan="{{ $partyHeading ? 5 : 4 }}">{{ $empty }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
