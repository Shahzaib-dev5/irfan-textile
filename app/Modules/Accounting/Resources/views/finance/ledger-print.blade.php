<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle }}</title>
    @if($preview)<link rel="icon" href="{{ app(\App\Modules\Core\Services\CompanyBranding::class)->webUrl() }}">@endif
    <style>
        @page { size: A4 portrait; margin: 10mm 11mm 14mm; }
        body { margin: 0; background: #fff; color: #172721; font: 8.5pt/1.2 "DejaVu Sans", Arial, sans-serif; }
        .brand { width: 100%; border-collapse: collapse; border-top: 2pt solid #176b58; border-bottom: 1pt solid #bacbc3; page-break-inside: avoid; }
        .brand td { padding: 6pt 0; vertical-align: top; }
        .brand .mark { width: 36pt; }
        .logo { width: 30pt; height: 30pt; }
        .company { font-size: 10pt; font-weight: bold; }
        .contacts { color: #465850; font-size: 7.5pt; }
        .report-heading { width: 35%; text-align: right; }
        h1 { margin: 0 0 2pt; font-size: 15pt; }
        .scope { margin: 1pt 0 0; }
        .ledger { margin-top: 6pt; width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .ledger th, .ledger td { padding: 3pt 4pt; border-bottom: .5pt solid #d6e0db; vertical-align: top; text-align: left; word-wrap: break-word; }
        thead th { background: #eaf2ee; color: #174f40; }
        .date { width: 13%; }
        .ledger .amount { width: 16%; text-align: right; font-variant-numeric: tabular-nums; }
        .summary td, .summary th { color: #174f40; font-weight: bold; }
        .summary th { text-align: left; }
        .supplier-summary { width: 60%; margin: 7pt 0 0 auto; border-collapse: collapse; page-break-inside: avoid; }
        .supplier-summary th, .supplier-summary td { padding: 3pt 5pt; border-bottom: .5pt solid #d6e0db; }
        .supplier-summary th { text-align: left; font-weight: normal; }
        .supplier-summary td { text-align: right; }
        .supplier-summary .payable { background: #eaf2ee; color: #174f40; }
        .supplier-summary .payable th, .supplier-summary .payable td { font-weight: bold; }
        .detail, .note { color: #465850; font-size: 7.5pt; }
        .note { margin: 5pt 0 0; }
        @media screen {
            body { max-width: 185mm; margin: 18pt auto; padding: 0 12pt; }
            .print-actions { margin-bottom: 12pt; }
            .print-actions button { padding: 6pt 12pt; cursor: pointer; }
        }
        @media print { .print-actions { display: none; } }
    </style>
</head>
<body>
@php
    $supplierSummary = $result['supplierSummary'];
    $date = static fn (string $value): string => \Illuminate\Support\Carbon::parse($value)->format('d/m/Y');
    $amount = static function (string $value): string {
        if (bccomp($value, '0', 4) === 0) {
            return '';
        }

        [$whole, $fraction] = array_pad(explode('.', ltrim($value, '+-'), 2), 2, '');

        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole).'.'.str_pad(rtrim($fraction, '0'), 2, '0');
    };
@endphp
@if($preview)
    <div class="print-actions"><button type="button" onclick="window.print()">Print / Save PDF</button></div>
@endif
<table class="brand">
    <tr>
        @if($logo)
            <td class="mark"><img class="logo" src="{{ $logo }}" alt=""></td>
        @endif
        <td>
            <div class="company">{{ $company?->legal_name ?? 'Company name' }}</div>
            <div class="contacts">
                @if($company?->address_text)<div>{{ $company->address_text }}</div>@endif
                @forelse($companyContacts as $contact)
                    <div><strong>{{ $contact['name'] }}:</strong> {{ $contact['number'] }}</div>
                @empty
                    @if($company?->phone)<div>{{ $company->phone }}</div>@endif
                @endforelse
                @if($company?->email)<div>{{ $company->email }}</div>@endif
            </div>
        </td>
        <td class="report-heading">
            <h1>{{ $reportTitle }}</h1>
            <p class="scope">{{ $date($from) }} to {{ $date($to) }} · PKR</p>
            @if($selectedParty || $selectedAccount)
                <p class="scope">{{ implode(' · ', array_filter([$selectedParty, $selectedAccount])) }}</p>
            @endif
        </td>
    </tr>
</table>
<table class="ledger">
    <thead>
        <tr>
            <th class="date" scope="col">Date</th>
            <th scope="col">Description</th>
            <th class="amount" scope="col">Debit</th>
            <th class="amount" scope="col">Credit</th>
            <th class="amount" scope="col">Balance</th>
        </tr>
    </thead>
    <tbody>
        <tr class="summary"><th colspan="4" scope="row">Opening balance</th><td class="amount">{{ $amount($result['opening']) }}</td></tr>
        @forelse($result['rows'] as $row)
            @php
                $description = trim($row->description ?? '');
                $documentType = $documentTypes->get($row->journal_entry_id);
                $generatedLabel = match ($documentType?->code) {
                    'finance_direct_supplier_bill' => 'Direct textile purchase',
                    'finance_direct_vendor_bill' => 'Direct vendor services',
                    default => null,
                };
                if (preg_match('/^Source document #\d+$/', $description)
                    || strcasecmp($description, $documentType?->name ?? '') === 0
                    || strcasecmp($description, $generatedLabel ?? '') === 0) {
                    $description = '';
                } elseif ($generatedLabel && str_starts_with($description, $generatedLabel.' / ')) {
                    $description = substr($description, strlen($generatedLabel.' / '));
                }
            @endphp
            <tr>
                <td class="date">{{ $date($row->document_date) }}</td>
                <td>
                    {{ $description }}
                    @foreach(array_slice($summaries[$row->journal_entry_id]['lines'] ?? [], 0, 3) as $line)
                        @if($line['label'] !== $description || $line['action'] || $line['quantity'] || $line['note'])
                            <div class="detail">{{ $line['label'] }} {{ $line['action'] }} {{ $line['quantity'] }}@if($line['note']) · {{ $line['note'] }}@endif</div>
                        @endif
                    @endforeach
                </td>
                <td class="amount">{{ $amount($row->debit) }}</td>
                <td class="amount">{{ $amount($row->credit) }}</td>
                <td class="amount">{{ $amount($row->running) }}</td>
            </tr>
        @empty
            <tr><td colspan="5">No ledger entries for this period.</td></tr>
        @endforelse
        @if(! $supplierSummary || $supplierSummary['includesCustomerActivity'])
            <tr class="summary">
                <th colspan="4" scope="row">{{ $supplierSummary ? 'Closing ledger balance' : 'Closing balance' }}</th>
                <td class="amount">{{ $amount($result['rows']->last()?->running ?? $result['opening']) }}</td>
            </tr>
        @endif
    </tbody>
</table>
@if($supplierSummary)
    @php
        $side = bccomp($supplierSummary['closing'], '0', 4);
        $closingLabel = match ($side) {
            1 => 'Payable to '.$selectedParty,
            -1 => 'Advance / debit balance with '.$selectedParty,
            default => 'No supplier balance due',
        };
    @endphp
    <table class="supplier-summary" aria-label="Supplier balance summary">
        <tbody>
            @if(bccomp($supplierSummary['opening'], '0', 4) !== 0)
                <tr>
                    <th scope="row">Opening supplier balance ({{ str_starts_with($supplierSummary['opening'], '-') ? 'Dr.' : 'Cr.' }})</th>
                    <td>PKR {{ $amount($supplierSummary['opening']) }}</td>
                </tr>
            @endif
            <tr><th scope="row">Total purchases and bills</th><td>{{ $amount($supplierSummary['purchases']) }}</td></tr>
            <tr><th scope="row">Total payments</th><td>{{ $amount($supplierSummary['payments']) }}</td></tr>
            @if(bccomp($supplierSummary['adjustments'], '0', 4) !== 0)
                <tr><th scope="row">Other supplier adjustments</th><td>{{ $amount($supplierSummary['adjustments']) }}</td></tr>
            @endif
            <tr class="payable">
                <th scope="row">{{ $closingLabel }}</th>
                <td>@if($side !== 0)PKR {{ $amount($supplierSummary['closing']) }}@endif</td>
            </tr>
        </tbody>
    </table>
@endif
<p class="note">
    @if($payableView)
        Credits increase the payable balance. Debits reduce it. A negative balance indicates an advance.
    @else
        Debits increase the ledger balance and credits decrease it. Journal entries may be non-cash.
    @endif
</p>
</body>
</html>
