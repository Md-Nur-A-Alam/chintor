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
const BOOKMARK_KEY = 'cse-bookmarks';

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

Alpine.store('bookmarks', {
    ids: progress('bookmarks', BOOKMARK_KEY, []),

    has(id) {
        return this.ids.includes(id);
    },

    toggle(id) {
        this.ids = this.has(id) ? this.ids.filter((item) => item !== id) : [...this.ids, id];
        write(BOOKMARK_KEY, this.ids);
        save('bookmarks', this.ids);
    },
});

/*
 * Today's numbers for the header and the practice strip: answers given
 * today against the daily goal, the revision queue, and this page's score.
 */
Alpine.store('study', {
    today: window.cseStudy?.today ?? 0,
    goal: window.cseStudy?.goal ?? 40,
    due: window.cseStudy?.due ?? 0,
    answered: 0,
    correct: 0,

    get percent() {
        return Math.min(100, Math.round((this.today / Math.max(1, this.goal)) * 100));
    },
});

/**
 * Sends one answer to the server, which checks it, keeps it and returns the
 * new size of the revision queue.
 */
function sendAttempt(type, id, choice, mode) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    return fetch(window.cseAttemptUrl, {
        method: 'POST',
        keepalive: true,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token ?? '' },
        body: JSON.stringify({ type, id, choice, mode }),
    })
        .then((response) => (response.ok ? response.json() : null))
        .then((result) => {
            if (result) {
                Alpine.store('study').due = result.due;
            }
        })
        .catch(() => {});
}

/*
 * One question card. Practice answers stay in the owner's progress; a
 * "fresh" card (revision) starts unanswered every time.
 */
Alpine.data('cseQuestion', ({ type, id, answer, fresh = false, mode = 'practice' }) => ({
    type,
    id,
    answer,
    fresh,
    mode,
    local: null,
    shown: false,

    get key() {
        return this.type === 'lesson' ? `l${this.id}` : this.id;
    },

    get choice() {
        return this.fresh ? this.local : (this.$store.progress.answers[this.key] ?? null);
    },

    pick(index) {
        if (this.choice !== null || this.answer < 0) {
            return;
        }

        if (this.fresh) {
            this.local = index;
        } else {
            this.$store.progress.record(this.key, index);
        }

        const study = this.$store.study;
        study.today++;
        study.answered++;
        study.correct += index === this.answer ? 1 : 0;
        sendAttempt(this.type, this.id, index, this.mode);
    },

    retry() {
        if (this.fresh) {
            this.local = null;
        } else {
            this.$store.progress.forget(this.key);
        }
    },

    keys(event) {
        const number = Number(event.key);

        if (event.target.matches('input, textarea, select') || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        if (number >= 1 && number <= 9) {
            event.preventDefault();
            this.pick(number - 1);
        }
    },

    optionClass(index) {
        if (this.choice === null) {
            return 'border-line bg-surface text-ink hover:border-line-strong hover:bg-surface-muted';
        }

        if (index === this.answer) {
            return 'border-emerald-500 bg-emerald-500/10 text-ink';
        }

        return index === this.choice ? 'border-rose-500 bg-rose-500/10 text-ink' : 'border-line bg-surface text-ink-muted';
    },
}));

/*
 * Mock exam: a countdown that submits the paper when time runs out, and a
 * count of questions answered.
 */
Alpine.data('cseExam', ({ endsAt, total }) => ({
    endsAt,
    total,
    left: 0,
    answered: 0,
    timer: null,

    init() {
        this.tick();
        this.timer = setInterval(() => this.tick(), 1000);
        this.count();
    },

    destroy() {
        clearInterval(this.timer);
    },

    tick() {
        this.left = Math.max(0, Math.round((this.endsAt - Date.now()) / 1000));

        if (this.left === 0) {
            clearInterval(this.timer);
            this.$refs.paper?.requestSubmit();
        }
    },

    count() {
        this.answered = new Set([...this.$el.querySelectorAll('input[type=radio]:checked')].map((input) => input.name)).size;
    },

    get clock() {
        const minutes = Math.floor(this.left / 60);
        const seconds = String(this.left % 60).padStart(2, '0');

        return `${minutes}:${seconds}`;
    },
}));

/*
 * Flashcards: turn a card, mark it known or not, move on. What is known is
 * kept in the owner's progress.
 */
Alpine.data('cseFlashcards', ({ ids }) => ({
    ids,
    index: 0,
    flipped: false,

    get current() {
        return this.ids[this.index];
    },

    get known() {
        return this.$store.done.items;
    },

    mark(isKnown) {
        const key = `f${this.current}`;

        if (Boolean(this.$store.done.has(key)) !== isKnown) {
            this.$store.done.toggle(key);
        }

        this.next();
    },

    next() {
        this.flipped = false;
        this.index = (this.index + 1) % this.ids.length;
    },

    previous() {
        this.flipped = false;
        this.index = (this.index - 1 + this.ids.length) % this.ids.length;
    },

    keys(event) {
        if (event.key === ' ' || event.key === 'Enter') {
            event.preventDefault();
            this.flipped = !this.flipped;
        } else if (event.key === 'ArrowRight') {
            this.next();
        } else if (event.key === 'ArrowLeft') {
            this.previous();
        }
    },
}));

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

/**
 * The Ctrl+K search: pages of the site are matched here, everything else
 * (topics, lessons, questions, posts…) comes from GET /cse/search.
 */
Alpine.data('cseSearch', ({ url, pages, pagesLabel }) => ({
    open: false,
    term: '',
    groups: [],
    loading: false,
    active: 0,
    timer: null,
    controller: null,

    init() {
        window.addEventListener('keydown', (event) => {
            const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(event.target.tagName) || event.target.isContentEditable;

            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                this.show();
            } else if (event.key === '/' && !typing && !this.open) {
                event.preventDefault();
                this.show();
            }
        });
        this.$watch('term', () => this.search());
    },

    show() {
        this.open = true;
        this.$nextTick(() => this.$refs.input?.select());
    },

    close() {
        this.open = false;
    },

    get pageHits() {
        const term = this.term.trim().toLowerCase();
        if (term === '') {
            return pages;
        }

        return pages.filter((page) => page.title.toLowerCase().includes(term));
    },

    get sections() {
        const sections = [];
        if (this.pageHits.length > 0) {
            sections.push({ key: 'pages', label: pagesLabel, hits: this.pageHits.slice(0, 8) });
        }

        return sections.concat(this.groups);
    },

    get flat() {
        return this.sections.flatMap((section) => section.hits);
    },

    indexOf(hit) {
        return this.flat.indexOf(hit);
    },

    search() {
        clearTimeout(this.timer);
        this.active = 0;
        const term = this.term.trim();

        if (term.length < 2) {
            this.controller?.abort();
            this.groups = [];
            this.loading = false;

            return;
        }

        this.loading = true;
        this.timer = setTimeout(async () => {
            this.controller?.abort();
            this.controller = new AbortController();

            try {
                const response = await fetch(`${url}?q=${encodeURIComponent(term)}`, { headers: { Accept: 'application/json' }, signal: this.controller.signal });
                const data = await response.json();
                this.groups = data.groups ?? [];
                this.loading = false;
            } catch (error) {
                if (error.name !== 'AbortError') {
                    this.loading = false;
                }
            }
        }, 180);
    },

    move(step) {
        const count = this.flat.length;
        if (count === 0) {
            return;
        }

        this.active = (this.active + step + count) % count;
        this.$nextTick(() => document.querySelector('[role="dialog"] [data-active="true"]')?.scrollIntoView({ block: 'nearest' }));
    },

    go() {
        const hit = this.flat[this.active];
        if (hit) {
            window.location.href = hit.url;
        }
    },
}));

/**
 * Long reading pages: gives every h2/h3 in the article an id, lists them as
 * "on this page" links, marks the one being read and shows how far down the
 * article the reader is.
 */
Alpine.data('cseReading', () => ({
    toc: [],
    current: null,
    progress: 0,

    init() {
        const article = this.$refs.article;
        if (!article) {
            return;
        }

        const used = new Set();
        const headings = [...article.querySelectorAll('h2, h3')].filter((heading) => heading.offsetParent !== null || heading.closest('[x-show]'));

        this.toc = headings.map((heading, index) => {
            if (!heading.id) {
                let id = heading.textContent.trim().toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '-').replace(/^-|-$/g, '') || `section-${index + 1}`;
                while (used.has(id)) {
                    id += '-' + (index + 1);
                }
                heading.id = id;
            }
            used.add(heading.id);
            heading.classList.add('scroll-mt-24');

            return { id: heading.id, title: heading.textContent.trim(), level: heading.tagName === 'H3' ? 3 : 2 };
        });

        if ('IntersectionObserver' in window && headings.length > 0) {
            const observer = new IntersectionObserver((entries) => {
                entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
                    this.current = entry.target.id;
                });
            }, { rootMargin: '-80px 0px -70% 0px' });
            headings.forEach((heading) => observer.observe(heading));
        }

        const update = () => {
            const box = article.getBoundingClientRect();
            const height = box.height - window.innerHeight;
            this.progress = height <= 0 ? 100 : Math.min(100, Math.max(0, Math.round((-box.top / height) * 100)));
        };
        window.addEventListener('scroll', update, { passive: true });
        update();
    },
}));

window.Alpine = Alpine;
Alpine.start();
