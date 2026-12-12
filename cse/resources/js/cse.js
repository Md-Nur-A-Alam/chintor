/*
 * CSE Pathway scripts: Alpine, the light/dark switch and the university
 * watchlist. Kept apart from Chintor's app.js; browser storage uses its own
 * "cse-" keys.
 */
import Alpine from 'alpinejs';

const THEME_KEY = 'cse-theme';
const WATCH_KEY = 'cse-watchlist';
const ANSWERS_KEY = 'cse-answers';
const DONE_KEY = 'cse-done';

function read(key, fallback) {
    try {
        const value = JSON.parse(localStorage.getItem(key));

        return value ?? fallback;
    } catch {
        return fallback;
    }
}

function write(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Storage can be blocked (private mode); the choice still applies to this page.
    }
}

Alpine.store('watchlist', {
    ids: read(WATCH_KEY, []),

    has(id) {
        return this.ids.includes(id);
    },

    toggle(id) {
        this.ids = this.has(id) ? this.ids.filter((item) => item !== id) : [...this.ids, id];
        write(WATCH_KEY, this.ids);
    },
});

Alpine.store('progress', {
    answers: read(ANSWERS_KEY, {}),

    record(id, choice) {
        this.answers = { ...this.answers, [id]: choice };
        write(ANSWERS_KEY, this.answers);
    },

    forget(id) {
        const { [id]: removed, ...rest } = this.answers;

        this.answers = rest;
        write(ANSWERS_KEY, this.answers);
    },
});

Alpine.store('done', {
    items: read(DONE_KEY, {}),

    has(key) {
        return Boolean(this.items[key]);
    },

    toggle(key) {
        const { [key]: removed, ...rest } = this.items;

        this.items = removed ? rest : { ...this.items, [key]: true };
        write(DONE_KEY, this.items);
    },
});

Alpine.data('cseTheme', () => ({
    toggle() {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';

        document.documentElement.dataset.theme = next;

        try {
            localStorage.setItem(THEME_KEY, next);
        } catch {
            // Storage can be blocked (private mode); the theme still applies to this page.
        }
    },
}));

window.Alpine = Alpine;
Alpine.start();
