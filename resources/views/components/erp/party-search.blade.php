@props(['label' => 'Search parties', 'enabled' => true])

@if($enabled)
<span {{ $attributes->class(['block min-w-0']) }} x-data="partySearch" x-id="['party-results']"
    @click.outside="closePartyResults()"
    @focusout="if (!$el.contains($event.relatedTarget)) closePartyResults()">
    {{ $slot }}
    <span x-cloak class="relative mt-1 block print:hidden">
        <input x-ref="partyQuery" type="search" role="combobox" aria-autocomplete="list"
            aria-label="{{ $label }}" placeholder="{{ $label }}" autocomplete="off"
            :aria-controls="$id('party-results')"
            :aria-expanded="partyResultsOpen"
            :aria-activedescendant="partyResultsOpen && partyActiveIndex >= 0 ? $id('party-results', partyActiveIndex) : null"
            @input="searchParties($event.target.value)" @focus="searchParties($event.target.value)"
            @keydown.arrow-down.prevent="movePartyMatch(1)" @keydown.arrow-up.prevent="movePartyMatch(-1)"
            @keydown.enter.prevent="choosePartyMatch()" @keydown.escape="closePartyResults()"
            class="block w-full rounded-lg border border-line px-3 py-2 text-sm">
        <span x-show="partyResultsOpen" class="absolute inset-x-0 top-full z-30 mt-1 block rounded-lg border border-line bg-white shadow-lg">
            <span role="listbox" aria-label="{{ $label }}" :id="$id('party-results')" x-ref="partyResults" class="block max-h-52 overflow-y-auto">
                <template x-for="(match, index) in partyMatches" :key="match.value">
                    <span role="option" :id="$id('party-results', index)" :aria-selected="partyActiveIndex === index"
                        :class="{ 'bg-slate-100': partyActiveIndex === index }"
                        class="block cursor-pointer break-words px-3 py-2 text-sm hover:bg-slate-50"
                        @mousedown.prevent @click="choosePartyMatch(match)" x-text="match.label"></span>
                </template>
            </span>
            <span x-show="!partyMatches.length" role="status" class="block px-3 py-2 text-sm text-slate-500">No matches</span>
        </span>
    </span>
</span>
@else
<span {{ $attributes->class(['block min-w-0']) }}>{{ $slot }}</span>
@endif
