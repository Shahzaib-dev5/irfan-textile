<!DOCTYPE html>
<html lang="en">
@php
    $inventoryReport ??= false;
    $title = $inventoryReport ? 'Inventory Availability' : 'Ready Suit Availability';
    $quantity = fn (string $value) => str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
@endphp
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 26pt 28pt 34pt; }
        body { margin: 0; color: #18251f; font: 9pt DejaVu Sans, sans-serif; }
        .report { width: 100%; border-collapse: collapse; table-layout: auto; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .profile-cell { padding: 0 0 12pt; }
        .profile { width: 100%; border-collapse: collapse; border-top: 3pt solid #176050; }
        .profile td { vertical-align: middle; padding: 10pt 0 9pt; }
        .profile .logo-cell { width: 62pt; padding-right: 10pt; }
        .logo { max-width: 50pt; max-height: 50pt; }
        .company-name { margin: 0 0 3pt; font-size: 15pt; font-weight: bold; color: #143f35; }
        .company-detail { margin: 1pt 0; font-size: 8pt; color: #43534a; overflow-wrap: break-word; }
        h1 { margin: 0 0 4pt; font-size: 17pt; color: #143f35; }
        .scope { margin: 2pt 0; font-size: 8pt; color: #43534a; }
        .summary { margin: 6pt 0 0; font-size: 9pt; }
        th { padding: 6pt 7pt; background: #eaf2ee; color: #143f35; text-align: left; border-bottom: 1pt solid #bdcec4; }
        tbody td { padding: 4pt 7pt; vertical-align: top; border-bottom: .5pt solid #d9e1dc; overflow-wrap: break-word; line-height: 1.25; }
        tbody tr:nth-child(even) td { background: #f7f9f8; }
        .number { text-align: right; }
        .available { font-weight: bold; color: #143f35; }
        .item-name { margin-top: 1pt; font-size: 8pt; color: #43534a; }
        .empty { padding: 12pt 7pt; }
    </style>
</head>
<body>
<table class="report">
    <thead>
        {{-- The company profile and column headings repeat together on each PDF page. --}}
        <tr>
            <td colspan="{{ $inventoryReport ? 6 : 5 }}" class="profile-cell">
                <table class="profile">
                    <tr>
                        @if($logo)
                            <td class="logo-cell"><img class="logo" src="{{ $logo }}" alt="Company logo"></td>
                        @endif
                        <td>
                            <p class="company-name">{{ $company?->legal_name ?? 'Company profile' }}</p>
                            @if($company?->address_text)<p class="company-detail">{{ $company->address_text }}</p>@endif
                            @forelse($companyContacts as $contact)
                                <p class="company-detail"><strong>{{ $contact['name'] }}:</strong> {{ $contact['number'] }}</p>
                            @empty
                                @if($company?->phone)<p class="company-detail">{{ $company->phone }}</p>@endif
                            @endforelse
                            @if($company?->email)<p class="company-detail">{{ $company->email }}</p>@endif
                        </td>
                    </tr>
                </table>
                <h1>{{ $title }}</h1>
                @if($inventoryReport)
                    <p class="scope">{{ $asOf->format('d M Y, H:i T') }} | Available = on hand less reserved</p>
                @else
                    <p class="scope">{{ $asOf->format('d M Y, H:i T') }} | Released, unexpired warehouse stock | Quantities in suits</p>
                    <p class="summary"><strong>{{ $quantity($total) }} suits available</strong> across {{ $rows->count() }} article/warehouse {{ $rows->count() === 1 ? 'row' : 'rows' }} &middot; Available = on hand less reserved</p>
                @endif
            </td>
        </tr>
        <tr>
            <th scope="col" style="width: {{ $inventoryReport ? '38%' : '43%' }}">{{ $inventoryReport ? 'Item / lot' : 'Article / name' }}</th>
            <th scope="col" style="width: {{ $inventoryReport ? '22%' : '23%' }}">{{ $inventoryReport ? 'Warehouse / custody' : 'Warehouse' }}</th>
            @if($inventoryReport)<th scope="col" style="width: 6%">Unit</th>@endif
            <th scope="col" style="width: 11%" class="number">On hand</th>
            <th scope="col" style="width: 11%" class="number">Reserved</th>
            <th scope="col" style="width: 12%" class="number">Available</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
            <tr>
                <td>
                    <strong>{{ $row['sku'] }}</strong>
                    <div class="item-name">{{ $row['name'] }}</div>
                    @if($inventoryReport)
                        <div class="item-name">Lot {{ $row['lot'] }}@if($row['roll']) / Roll {{ $row['roll'] }}@endif</div>
                    @endif
                </td>
                <td>
                    {{ $row['warehouse'] }}
                    @if($inventoryReport)<div class="item-name">{{ ucfirst($row['quality']) }}</div>@endif
                </td>
                @if($inventoryReport)<td>{{ $row['unit'] }}</td>@endif
                <td class="number">{{ $quantity($row['onHand']) }}</td>
                <td class="number">{{ $quantity($row['reserved']) }}</td>
                <td class="number available">{{ $quantity($row['available']) }}</td>
            </tr>
        @empty
            <tr><td colspan="{{ $inventoryReport ? 6 : 5 }}" class="empty">{{ $inventoryReport ? 'No stock on hand matches these filters.' : 'No available ready suits match these filters.' }}</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>
