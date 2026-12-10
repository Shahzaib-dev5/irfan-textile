const normalize = (text) => text.trim().toLowerCase();

export function partySearch() {
    return {
        partyMatches: [],
        partyActiveIndex: -1,
        partyResultsOpen: false,

        searchParties(query) {
            const terms = normalize(query).split(/\s+/).filter(Boolean);
            const select = this.$root.querySelector('select');
            this.partyMatches = [];
            this.partyActiveIndex = -1;
            this.partyResultsOpen = terms.length > 0 && !select.matches(':disabled');
            if (!this.partyResultsOpen) return;

            for (const option of select.options) {
                if (!option.value || option.hidden || option.matches(':disabled')) continue;

                const text = normalize(option.label);
                if (terms.every((term) => text.includes(term))) {
                    this.partyMatches.push({ value: option.value, label: option.label });
                }
                if (this.partyMatches.length === 12) break;
            }
        },

        closePartyResults() {
            this.partyResultsOpen = false;
            this.partyActiveIndex = -1;
        },

        movePartyMatch(direction) {
            if (!this.partyResultsOpen) this.searchParties(this.$refs.partyQuery.value);
            const count = this.partyMatches.length;
            if (!count) return;

            const start = this.partyActiveIndex < 0 && direction < 0 ? 0 : this.partyActiveIndex;
            this.partyActiveIndex = (start + direction + count) % count;
            this.$nextTick(() => this.$refs.partyResults.querySelectorAll('[role="option"]')[this.partyActiveIndex]?.scrollIntoView({ block: 'nearest' }));
        },

        choosePartyMatch(match = this.partyMatches[Math.max(0, this.partyActiveIndex)]) {
            if (!this.partyResultsOpen || !match) return;

            const select = this.$root.querySelector('select');
            const available = [...select.options].some((option) =>
                option.value === match.value && !option.hidden && !option.matches(':disabled'));
            if (select.matches(':disabled') || !available) {
                this.searchParties(this.$refs.partyQuery.value);
                return;
            }
            if (select.value !== match.value) {
                select.value = match.value;
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            this.$refs.partyQuery.value = '';
            this.closePartyResults();
            select.focus();
        },
    };
}
