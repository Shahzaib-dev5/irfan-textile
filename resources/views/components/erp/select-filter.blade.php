@props(['label'])

<div {{ $attributes->class('space-y-2') }} x-data
    x-on:change="if ($event.target.matches('select')) $root.querySelector('input[type=search]').dispatchEvent(new Event('input'))">
    {{ $heading ?? '' }}
    <input x-cloak type="search" autocomplete="off" aria-label="Search {{ $label }}"
        placeholder="Search {{ $label }}" class="block h-11 w-full rounded-lg border border-line px-3 text-sm"
        x-on:keydown.enter.prevent
        x-on:input="
            const terms = $el.value.trim().toLowerCase().split(/\s+/);
            for (const option of $root.querySelector('select').options) {
                const matches = terms.every(term => option.text.toLowerCase().includes(term));
                option.hidden = Boolean(option.value) && !option.selected && !matches;
            }
        ">
    {{ $slot }}
</div>
