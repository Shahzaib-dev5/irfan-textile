<section class="panel">
    <h2 class="font-semibold">Vendor services</h2>
    <p class="mt-2">{{ $bill->vendor->party->legal_name }} · Due {{ $bill->due_on->format('d M Y') }} @if($bill->reference) · Reference {{ $bill->reference }} @endif</p>
    <div class="scroll mt-3"><table>
        <thead><tr>@foreach(['Service', 'Fabric component', 'Description', 'Quantity', 'Rate PKR', 'Discount PKR', 'Net PKR'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>@foreach($bill->lines as $line)
            <tr>
                <td>{{ $line->service_name }}</td><td>{{ $line->fabric_component }}</td><td>{{ $line->description ?? '—' }}</td>
                <td>{{ rtrim(rtrim($line->quantity, '0'), '.') }} {{ $line->unit_code }}</td>
                <td>{{ rtrim(rtrim($line->unit_price_pkr, '0'), '.') }}</td><td>{{ $line->discount_pkr }}</td><td>{{ $line->net_pkr }}</td>
            </tr>
        @endforeach</tbody>
        <tfoot><tr><th colspan="6">Bill total PKR</th><th>{{ $bill->total_pkr }}</th></tr></tfoot>
    </table></div>
    @if($summary['payment'])
        <p class="mt-3">Pay now voucher <a class="text-brand" href="{{ route('finance.show', $summary['payment']) }}">{{ $summary['payment']->number }}</a> · PKR {{ $summary['paidNow'] }} · {{ ucfirst($summary['payment']->status) }}</p>
    @endif
    <p class="mt-2 font-semibold">Outstanding PKR {{ $summary['outstanding'] }}</p>
    <a class="mt-3 inline-block text-brand" href="{{ route('finance.report', ['report'=>'party','party'=>$bill->vendor->party_id]) }}">Open vendor party ledger</a>
</section>
