/*
 * Math Olympiad guide: the floating sidebar and the client-side views of
 * the topic map, the learning path and the statistics report. The data
 * arrives already translated from the server (see OlympiadGuide).
 */

const NAV_KEY = 'chintor-olympiad-nav';
const DONE_KEY = 'chintor-bdmo-done';
const URL_DEFAULTS = { category: 'primary', view: 'list' };
const BANGLA = '০১২৩৪৫৬৭৮৯';

function store(key, value) {
    try {
        if (value === undefined) {
            return localStorage.getItem(key);
        }
        localStorage.setItem(key, value);
    } catch {
        return null;
    }

    return null;
}

function numberFormatter(locale) {
    const bangla = locale !== 'en';
    const digits = (value) => (bangla ? String(value).replace(/[0-9]/g, (d) => BANGLA[d]) : String(value));

    return {
        digits,
        pct: (share) => digits(Math.round((share ?? 0) * 100)) + '%',
    };
}

/** Keep ?category= in the address bar in step with the page, without reloading. */
function rememberCategory(category) {
    const url = new URL(window.location.href);
    url.searchParams.set('category', category);
    history.replaceState(history.state, '', url);
    window.dispatchEvent(new CustomEvent('olympiad:url'));
}

export function olympiadNav() {
    return {
        collapsed: document.documentElement.dataset.olympiadNav === 'collapsed',
        flyout: null,
        timer: null,
        section: window.location.hash,
        search: window.location.search,

        init() {
            window.addEventListener('hashchange', () => (this.section = window.location.hash));
            window.addEventListener('olympiad:url', () => (this.search = window.location.search));
            this.spy();
        },

        toggle() {
            this.collapsed = !this.collapsed;
            this.flyout = null;
            const state = this.collapsed ? 'collapsed' : 'expanded';
            document.documentElement.dataset.olympiadNav = state;
            store(NAV_KEY, state);
        },

        hover(key) {
            clearTimeout(this.timer);
            this.flyout = key;
        },

        leave(key) {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                if (this.flyout === key) {
                    this.flyout = null;
                }
            }, 140);
        },

        /** Whether a sidebar link points at what is on screen now. */
        isCurrent(href) {
            const target = new URL(href, window.location.href);

            if (target.pathname.replace(/\/$/, '') !== window.location.pathname.replace(/\/$/, '')) {
                return false;
            }

            if (target.hash) {
                return target.hash === this.section;
            }

            const here = new URLSearchParams(this.search);
            const wanted = Object.fromEntries(target.searchParams);

            return Object.keys(URL_DEFAULTS)
                .filter((key) => key in wanted || here.has(key))
                .every((key) => (here.get(key) ?? URL_DEFAULTS[key]) === (wanted[key] ?? URL_DEFAULTS[key]));
        },

        /** Highlight the section being read, for links to anchors on this page. */
        spy() {
            const ids = [...this.$root.querySelectorAll('a[data-olympiad-link]')]
                .map((link) => new URL(link.href, window.location.href))
                .filter((url) => url.hash && url.pathname === window.location.pathname)
                .map((url) => url.hash.slice(1));
            const targets = [...new Set(ids)].map((id) => document.getElementById(id)).filter(Boolean);

            if (targets.length === 0 || !('IntersectionObserver' in window)) {
                return;
            }

            const visible = new Map();
            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => visible.set(entry.target.id, entry.isIntersecting));
                    const first = targets.find((target) => visible.get(target.id));
                    if (first) {
                        this.section = '#' + first.id;
                    } else if (window.scrollY < 200) {
                        this.section = '';
                    }
                },
                { rootMargin: '-25% 0px -65% 0px' },
            );

            targets.forEach((target) => observer.observe(target));
        },
    };
}

/**
 * Topic map: filter by category, tier (several), area (several) and text,
 * sort by learning order or frequency, tick topics off (saved locally).
 */
export function olympiadTopics({ cards, category, locale, questionsUrl }) {
    const format = numberFormatter(locale);
    let saved = {};

    try {
        (JSON.parse(store(DONE_KEY) || '[]') || []).forEach((id) => (saved[id] = true));
    } catch {
        saved = {};
    }

    return {
        cards,
        category,
        tiers: [],
        areas: [],
        q: '',
        sort: 'order',
        hideDone: false,
        done: saved,
        open: {},
        ...format,

        setCategory(value) {
            this.category = value;
            this.areas = [];
            rememberCategory(value);
        },

        toggleIn(list, value) {
            const index = this[list].indexOf(value);
            index === -1 ? this[list].push(value) : this[list].splice(index, 1);
        },

        get all() {
            return this.cards[this.category] ?? [];
        },

        get visible() {
            const q = this.q.trim().toLowerCase();
            const list = this.all.filter(
                (card) =>
                    (this.tiers.length === 0 || this.tiers.includes(card.tier)) &&
                    (this.areas.length === 0 || this.areas.includes(card.area)) &&
                    (!this.hideDone || !this.done[card.id]) &&
                    (q === '' || (card.name + ' ' + card.points.join(' ')).toLowerCase().includes(q)),
            );

            return this.sort === 'freq' ? [...list].sort((a, b) => (b.share ?? -1) - (a.share ?? -1)) : list;
        },

        countIn(area) {
            return this.all.filter((card) => card.area === area).length;
        },

        progress(tier) {
            const list = this.all.filter((card) => card.tier === tier);
            const finished = list.filter((card) => this.done[card.id]).length;

            return { finished, total: list.length, share: list.length ? finished / list.length : 0 };
        },

        toggleDone(id) {
            this.done[id] = !this.done[id];
            if (!this.done[id]) {
                delete this.done[id];
            }
            store(DONE_KEY, JSON.stringify(Object.keys(this.done)));
        },

        clearDone() {
            this.all.forEach((card) => delete this.done[card.id]);
            store(DONE_KEY, JSON.stringify(Object.keys(this.done)));
        },

        questionsLink(card) {
            const params = new URLSearchParams();
            params.append('category[]', this.category);
            card.concepts.forEach((concept) => params.append('topic[]', concept));

            return questionsUrl + '?' + params.toString();
        },
    };
}

/** Learning path: stages of one category; one topic open at a time. */
export function olympiadPath({ cards, category, questionsUrl }) {
    return {
        cards,
        category,
        open: null,

        setCategory(value) {
            this.category = value;
            this.open = null;
            rememberCategory(value);
        },

        inStage(index) {
            return (this.cards[this.category] ?? []).filter((card) => card.stage === index);
        },

        name(id) {
            return (this.cards[this.category] ?? []).find((card) => card.id === id)?.name ?? '';
        },

        toggle(id) {
            this.open = this.open === id ? null : id;
        },

        practiceLink(codes) {
            const params = new URLSearchParams();
            codes.forEach((code) => params.append('code[]', code));
            params.append('repeats', '1');

            return questionsUrl + '?' + params.toString();
        },
    };
}

/**
 * Statistics report: area shares by round or year, question-number slots,
 * topic ranking with detail, and the coverage curve.
 */
export function olympiadReport({ report, locale, questionsUrl }) {
    const format = numberFormatter(locale);

    return {
        r: report,
        category: 'primary',
        view: 'all',
        sort: 'share',
        showAll: false,
        openConcept: null,
        n: 20,
        ...format,

        get c() {
            return this.r.cats[this.category];
        },

        get areaKeys() {
            return Object.keys(this.r.areas).sort((a, b) => this.c.areas[b].share - this.c.areas[a].share);
        },

        areaValue(category, area) {
            const value = this.r.cats[category].areas[area];
            if (this.view === 'all') {
                return value.share;
            }

            return value.rounds[this.view] ?? value.per_year[this.view] ?? 0;
        },

        get areaMax() {
            const values = Object.keys(this.r.areas).flatMap((area) => [this.areaValue('primary', area), this.areaValue('junior', area)]);

            return Math.max(0.1, Math.ceil(Math.max(...values) * 10) / 10);
        },

        get findings() {
            const c = this.c;
            const [first, second] = this.areaKeys;
            const must = this.r.must[this.category] ?? [0, 0];

            return {
                leadPct: this.pct(c.areas[first].share + c.areas[second].share),
                leadA: this.r.areas[first],
                leadB: this.r.areas[second],
                geoLast: this.pct(c.slots[c.slots.length - 1]?.geo ?? 0),
                geoFirst: this.pct(c.slots[0]?.geo ?? 0),
                mustNational: this.pct(must[1]),
                mustAll: this.pct(must[0]),
            };
        },

        slotAlpha(value) {
            return Math.min(1, value / 0.5);
        },

        sortValue(concept) {
            const value = this.c.concepts[concept];

            return this.sort === 'national' ? value.rounds.national ?? 0 : value[this.sort] ?? 0;
        },

        get ranked() {
            return Object.keys(this.c.concepts)
                .filter((key) => this.c.concepts[key].share > 0)
                .sort((a, b) => this.sortValue(b) - this.sortValue(a));
        },

        get shown() {
            return this.showAll ? this.ranked : this.ranked.slice(0, 12);
        },

        get rankMax() {
            return Math.max(0.0001, ...this.ranked.map((key) => this.sortValue(key)));
        },

        place(value) {
            if (value === null || value === undefined) {
                return 'unknown';
            }

            return value <= 0.35 ? 'early' : value >= 0.65 ? 'late' : 'middle';
        },

        yearMax(concept) {
            return Math.max(0.0001, ...Object.values(this.c.concepts[concept].per_year));
        },

        conceptLink(concept) {
            return questionsUrl + '?' + new URLSearchParams([['category[]', this.category], ['topic[]', concept]]).toString();
        },

        get topicCount() {
            return this.c.coverage.length;
        },

        reading(index) {
            const i = Math.min(this.n, this.topicCount) - 1;

            return index === 'test' ? this.c.backtest[i][0] : this.c.coverage[i][index === 'main' ? 0 : 1];
        },

        /** SVG path for one coverage line (width 600, height 240). */
        line(kind) {
            const points = kind === 'test' ? this.c.backtest.map((row) => row[0]) : this.c.coverage.map((row) => row[kind === 'main' ? 0 : 1]);
            const count = points.length;

            return points
                .map((value, i) => (i ? 'L' : 'M') + (40 + (540 * i) / (count - 1)).toFixed(1) + ' ' + (10 + 210 * (1 - value)).toFixed(1))
                .join(' ');
        },

        get markerX() {
            return 40 + (540 * (Math.min(this.n, this.topicCount) - 1)) / (this.topicCount - 1);
        },
    };
}
