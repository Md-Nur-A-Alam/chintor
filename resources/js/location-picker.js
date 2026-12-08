/**
 * District + upazila picker for address forms.
 *
 * Typing a few letters, in Bangla or English (old spellings too, like
 * "Comilla" or "Chittagong"), suggests matching districts; the upazila list
 * then follows the chosen district. The upazila also accepts any typed name,
 * since small areas and new thanas are not all in the list.
 */
const MAX_SUGGESTIONS = 8;

function normalize(text) {
    return String(text ?? '')
        .toLowerCase()
        .normalize('NFC')
        .replace(/[\s.'’\-]+/g, '');
}

/**
 * 0 = the name starts with the query, 1 = a word in it does, 2 = it
 * contains the query somewhere, null = no match.
 */
function score(names, query) {
    let best = null;

    for (const name of names) {
        const whole = normalize(name);

        if (whole.startsWith(query)) {
            return 0;
        }

        const wordMatch = String(name)
            .split(/[\s\-]+/)
            .some((word) => normalize(word).startsWith(query));

        if (wordMatch) {
            best = 1;
        } else if (best === null && whole.includes(query)) {
            best = 2;
        }
    }

    return best;
}

function rank(items, query, namesOf) {
    const needle = normalize(query);

    if (needle === '') {
        return items.slice();
    }

    return items
        .map((item, index) => ({ item, index, score: score(namesOf(item), needle) }))
        .filter((entry) => entry.score !== null)
        .sort((a, b) => a.score - b.score || a.index - b.index)
        .map((entry) => entry.item);
}

export function locationPicker({ districts, district = '', upazila = '', locale = 'bn' }) {
    const byKey = Object.fromEntries(districts.map((entry) => [entry.key, entry]));
    const primary = (entry) => (locale === 'bn' ? entry.bn : entry.en);
    const secondary = (entry) => (locale === 'bn' ? entry.en : entry.bn);

    return {
        districtKey: byKey[district] ? district : '',
        districtQuery: byKey[district] ? primary(byKey[district]) : '',
        districtOpen: false,
        districtActive: 0,

        upazilaQuery: upazila ?? '',
        upazilaOpen: false,
        upazilaActive: 0,

        primary,
        secondary,

        get districtMatches() {
            const query = this.districtKey && this.districtQuery === primary(byKey[this.districtKey]) ? '' : this.districtQuery;

            return rank(districts, query, (entry) => [entry.en, entry.bn, ...entry.aliases]).slice(0, query ? MAX_SUGGESTIONS : districts.length);
        },

        get upazilaOptions() {
            const entry = byKey[this.districtKey];

            return entry ? entry.upazilas.map(([en, bn]) => ({ en, bn })) : [];
        },

        get upazilaMatches() {
            const exact = this.upazilaOptions.some((option) => primary(option) === this.upazilaQuery);

            return rank(this.upazilaOptions, exact ? '' : this.upazilaQuery, (option) => [option.en, option.bn]);
        },

        openDistricts() {
            this.districtOpen = true;
            this.districtActive = 0;
        },

        typeDistrict() {
            this.openDistricts();

            if (this.districtKey && this.districtQuery !== primary(byKey[this.districtKey])) {
                this.setDistrict('');
            }
        },

        chooseDistrict(entry) {
            this.districtQuery = primary(entry);
            this.districtOpen = false;
            this.setDistrict(entry.key);
        },

        setDistrict(key) {
            if (key === this.districtKey) {
                return;
            }

            this.districtKey = key;

            const stillFits = this.upazilaOptions.some((option) => [option.en, option.bn].includes(this.upazilaQuery));

            if (! stillFits) {
                this.upazilaQuery = '';
            }

            this.$dispatch('district-changed', key);
        },

        /**
         * Leaving the field: an exact name or a single suggestion is taken
         * as the choice, so "dhaka" + Tab works without clicking.
         */
        settleDistrict() {
            this.districtOpen = false;

            if (this.districtKey || this.districtQuery.trim() === '') {
                return;
            }

            const needle = normalize(this.districtQuery);
            const exact = districts.find((entry) => [entry.en, entry.bn, ...entry.aliases].some((name) => normalize(name) === needle));
            const matches = this.districtMatches;
            const choice = exact ?? (matches.length === 1 ? matches[0] : null);

            if (choice) {
                this.chooseDistrict(choice);
            }
        },

        districtKeydown(event) {
            this.keyboard(event, 'district', this.districtMatches, (entry) => this.chooseDistrict(entry));
        },

        chooseUpazila(option) {
            this.upazilaQuery = primary(option);
            this.upazilaOpen = false;
        },

        upazilaKeydown(event) {
            this.keyboard(event, 'upazila', this.upazilaMatches, (option) => this.chooseUpazila(option));
        },

        keyboard(event, field, matches, choose) {
            const openKey = `${field}Open`;
            const activeKey = `${field}Active`;

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();

                if (! this[openKey]) {
                    this[openKey] = true;
                    this[activeKey] = 0;

                    return;
                }

                const step = event.key === 'ArrowDown' ? 1 : -1;
                this[activeKey] = (this[activeKey] + step + matches.length) % Math.max(matches.length, 1);
                this.$nextTick(() => this.$root.querySelector(`#${this.$id(field)}-option-${this[activeKey]}`)?.scrollIntoView({ block: 'nearest' }));
            } else if (event.key === 'Enter' && this[openKey] && matches[this[activeKey]]) {
                event.preventDefault();
                choose(matches[this[activeKey]]);
            } else if (event.key === 'Escape') {
                this[openKey] = false;
            }
        },
    };
}
