@props(['size' => 40, 'alt' => 'IB Fashion'])

<img src="{{ app(\App\Modules\Core\Services\CompanyBranding::class)->webUrl() }}" alt="{{ $alt }}"
    width="{{ $size }}" height="{{ $size }}"
    {{ $attributes->class(['shrink-0 rounded-lg object-contain']) }}>
