/*
 * CSE Pathway scripts: Alpine, the light/dark switch and the owner's
 * progress (answers, topics ticked, universities starred). Progress is kept
 * on the server (window.cseProgress, saved through PUT /cse/progress/{key})
 * so it follows the owner to any device; the browser copy is a cache and a
 * one-time import of what was saved here before sign-in existed.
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

const saveTimers = {};

/**
 * Saves a progress value on the server shortly after the last change.
 */
function save(key, value) {
    clearTimeout(saveTimers[key]);
    saveTimers[key] = setTimeout(() => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;

        fetch(`${window.cseProgressUrl}/${key}`, {
            method: 'PUT',
            keepalive: true,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token ?? '' },
            body: JSON.stringify({ data: value }),
        }).catch(() => {});
    }, 600);
}

/**
 * The saved value of a progress key: the server's copy, or, when the server
 * has none yet, what this browser saved earlier (which is then uploaded).
 */
function progress(key, localKey, fallback) {
    const server = window.cseProgress?.[key];
    const isEmpty = (value) => value === undefined || value === null || (Array.isArray(value) ? value.length === 0 : Object.keys(value).length === 0);
    const local = read(localKey, fallback);

    if (isEmpty(server) && !isEmpty(local)) {
        save(key, local);

        return local;
    }

    return Array.isArray(fallback) ? (Array.isArray(server) ? server : fallback) : (Array.isArray(server) || !server ? fallback : server);
}

Alpine.store('watchlist', {
    ids: progress('watchlist', WATCH_KEY, []),

    has(id) {
        return this.ids.includes(id);
    },

    toggle(id) {
        this.ids = this.has(id) ? this.ids.filter((item) => item !== id) : [...this.ids, id];
        write(WATCH_KEY, this.ids);
        save('watchlist', this.ids);
    },
});

Alpine.store('progress', {
    answers: progress('answers', ANSWERS_KEY, {}),

    record(id, choice) {
        this.answers = { ...this.answers, [id]: choice };
        write(ANSWERS_KEY, this.answers);
        save('answers', this.answers);
    },

    forget(id) {
        const { [id]: removed, ...rest } = this.answers;

        this.answers = rest;
        write(ANSWERS_KEY, this.answers);
        save('answers', this.answers);
    },
});

Alpine.store('done', {
    items: progress('done', DONE_KEY, {}),

    has(key) {
        return Boolean(this.items[key]);
    },

    toggle(key) {
        const { [key]: removed, ...rest } = this.items;

        this.items = removed ? rest : { ...this.items, [key]: true };
        write(DONE_KEY, this.items);
        save('done', this.items);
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
