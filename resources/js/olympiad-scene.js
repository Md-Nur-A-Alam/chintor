/* Figure scene engine: see the class comment. Pages: site/olympiad/solution.blade.php. */
import '../css/olympiad-scene.css';

/**
 * Chintor figure scene engine.
 *
 * A question has one scene: named views (groups of shapes) and a list of steps.
 * Every step only says what changes (show, hide, new points, new class, new view);
 * the engine works out the full state of each step and animates between them,
 * forwards and backwards. Points that move are tweened, so a corner that moves
 * across its fold line looks like the paper being folded.
 */
const NS = 'http://www.w3.org/2000/svg';
const DURATION = 900;

const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const clone = (value) => JSON.parse(JSON.stringify(value));

function make(tag, attrs) {
    const node = document.createElementNS(NS, tag);
    Object.entries(attrs || {}).forEach(([key, value]) => node.setAttribute(key, value));
    return node;
}

function arrowPath(pts, bend) {
    const [[x1, y1], [x2, y2]] = pts;
    const mx = (x1 + x2) / 2;
    const my = (y1 + y2) / 2;
    const len = Math.hypot(x2 - x1, y2 - y1) || 1;
    const cx = mx - ((y2 - y1) / len) * bend;
    const cy = my + ((x2 - x1) / len) * bend;

    return `M${x1},${y1} Q${cx},${cy} ${x2},${y2}`;
}

export class Scene {
    constructor(svg, spec) {
        this.svg = svg;
        this.spec = spec;
        this.nodes = {};
        this.defs = {};
        this.shown = {};
        this.step = -1;
        this.frame = null;

        svg.setAttribute('viewBox', `0 0 ${spec.w} ${spec.h}`);
        svg.classList.add('scene');
        svg.innerHTML =
            '<defs><marker id="arrowhead" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" class="arrowhead"/></marker></defs>';

        this.groups = {};
        Object.entries(spec.views).forEach(([view, shapes]) => {
            const group = make('g', { class: 'view', 'data-view': view });
            svg.appendChild(group);
            this.groups[view] = group;
            shapes.forEach((shape) => {
                this.defs[shape.id] = shape;
                this.nodes[shape.id] = this.build(shape, group);
            });
        });

        this.states = this.computeStates();
    }

    build(shape, group) {
        const tag = { poly: 'polygon', line: 'polyline', dot: 'circle', text: 'text', arrow: 'path' }[shape.type];
        const node = make(tag, { 'data-id': shape.id });
        if (shape.type === 'dot') {
            node.setAttribute('r', shape.r || 5);
        }
        if (shape.type === 'text') {
            node.setAttribute('text-anchor', shape.anchor || 'middle');
            node.setAttribute('dominant-baseline', 'central');
            if (shape.size) {
                node.style.fontSize = shape.size + 'px';
            }
        }
        if (shape.type === 'arrow') {
            node.setAttribute('marker-end', 'url(#arrowhead)');
        }
        group.appendChild(node);

        return node;
    }

    baseState(shape) {
        return { pts: clone(shape.pts), cls: shape.cls || '', show: !shape.hidden, text: shape.text || '' };
    }

    initialState() {
        const current = { view: Object.keys(this.spec.views)[0], shapes: {} };
        Object.values(this.defs).forEach((shape) => {
            current.shapes[shape.id] = this.baseState(shape);
        });

        return current;
    }

    apply(state, step) {
        const current = clone(state);
        if (step.view) {
            current.view = step.view;
        }
        (step.show || []).forEach((id) => (current.shapes[id].show = true));
        (step.hide || []).forEach((id) => (current.shapes[id].show = false));
        (step.reset || []).forEach((id) => (current.shapes[id] = this.baseState(this.defs[id])));
        Object.entries(step.set || {}).forEach(([id, change]) => {
            current.shapes[id] = Object.assign(current.shapes[id], clone(change));
        });

        return current;
    }

    computeStates() {
        const states = [];
        let current = this.initialState();
        this.spec.steps.forEach((step) => {
            current = this.apply(current, step);
            states.push(current);
        });

        return states;
    }

    /** Draws a still frame: steps up to `upTo` (a step index), then any extra changes. */
    still(upTo, extra) {
        let state = upTo >= 0 ? this.states[upTo] : this.initialState();
        (extra || []).forEach((step) => (state = this.apply(state, step)));
        this.states = [state];
        this.go(0, false);
    }

    draw(id, pts, cls, show, text) {
        const shape = this.defs[id];
        const node = this.nodes[id];
        if (shape.type === 'poly' || shape.type === 'line') {
            node.setAttribute('points', pts.map((p) => p.join(',')).join(' '));
        } else if (shape.type === 'dot') {
            node.setAttribute('cx', pts[0][0]);
            node.setAttribute('cy', pts[0][1]);
        } else if (shape.type === 'text') {
            node.setAttribute('x', pts[0][0]);
            node.setAttribute('y', pts[0][1]);
            node.textContent = text;
        } else if (shape.type === 'arrow') {
            node.setAttribute('d', arrowPath(pts, shape.bend || 0));
        }
        node.setAttribute('class', `shape shape-${shape.type} ${cls}${show ? '' : ' is-hidden'}`);
    }

    go(index, animate = true) {
        const target = this.states[index];
        const previous = this.shown;
        this.step = index;

        Object.entries(this.groups).forEach(([view, group]) => group.classList.toggle('on', view === target.view));

        cancelAnimationFrame(this.frame);
        const moving = [];
        Object.entries(target.shapes).forEach(([id, to]) => {
            const from = previous[id];
            const sameLength = from && from.pts.length === to.pts.length;
            const moved = sameLength && from.pts.some((p, i) => p[0] !== to.pts[i][0] || p[1] !== to.pts[i][1]);
            if (animate && moved && from.show && to.show) {
                moving.push({ id, from, to });
                this.draw(id, from.pts, from.cls, true, to.text);
            } else {
                this.draw(id, to.pts, to.cls, to.show, to.text);
            }
        });
        this.shown = clone(target.shapes);

        if (!moving.length) {
            return;
        }
        const start = performance.now();
        const tick = (now) => {
            const raw = Math.min(1, (now - start) / DURATION);
            const t = ease(raw);
            moving.forEach(({ id, from, to }) => {
                const pts = from.pts.map((p, i) => [p[0] + (to.pts[i][0] - p[0]) * t, p[1] + (to.pts[i][1] - p[1]) * t]);
                this.draw(id, pts, raw < 0.5 ? from.cls : to.cls, true, to.text);
            });
            if (raw < 1) {
                this.frame = requestAnimationFrame(tick);
            }
        };
        this.frame = requestAnimationFrame(tick);
    }
}



/**
 * The solution page: answer check, step player (buttons, dots, list, keys,
 * auto-play) and reading aloud with the browser's Bangla voice. Settings
 * (speed, voice, read every step) are kept in localStorage. Without a Bangla
 * voice the read-aloud controls stay hidden.
 */
function solutionPage(root) {
    const data = JSON.parse(root.querySelector('script[type="application/json"]').textContent);
    const labels = data.labels;
    const steps = data.scene.steps;
    const $ = (name) => root.querySelector(`[data-part="${name}"]`);
    const digits = (value) => (data.bangla ? String(value).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : String(value));
    const latin = (value) => String(value).replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d));

    const scene = new Scene($('figure'), data.scene);
    let index = 0;
    let timer = null;
    let userStarted = false;

    $('dots').innerHTML = steps.map((_, i) => `<button type="button" aria-label="${labels.step} ${digits(i)}"></button>`).join('');
    $('log').innerHTML = steps.map((s, i) => `<li><button type="button">${digits(i)}. ${s.title}</button></li>`).join('');
    [...$('dots').children].forEach((b, i) => b.addEventListener('click', () => { userStarted = true; stop(); show(i); }));
    [...$('log').querySelectorAll('button')].forEach((b, i) => b.addEventListener('click', () => { userStarted = true; stop(); show(i); }));

    /* ---------- voice ---------- */
    const synth = window.speechSynthesis;
    let prefs = { rate: '1', voice: '', auto: false };
    try { prefs = Object.assign(prefs, JSON.parse(localStorage.getItem('chintorVoice') || '{}')); } catch (e) { /* keep defaults */ }
    let voices = [];
    const spoken = (text) => text
        .replace(/÷/g, ' ভাগ ').replace(/×/g, ' গুণ ').replace(/−/g, ' বিয়োগ ').replace(/\+/g, ' যোগ ')
        .replace(/=/g, ' সমান ').replace(/√/g, ' বর্গমূল ').replace(/→/g, ', তাই ').replace(/²/g, ' বর্গ ').replace(/³/g, ' ঘন ')
        .replace(/(\d+)\/(\d+)/g, '$2 ভাগের $1').replace(/✓/g, ' ঠিক আছে ');

    function loadVoices() {
        voices = synth.getVoices().filter((v) => /^bn/i.test(v.lang) || location.hash === '#anyvoice');
        $('voice').hidden = !voices.length;
        $('speak-answer').hidden = !voices.length;
        $('voice-list').innerHTML = voices.map((v) => `<option value="${v.name}">${v.name}</option>`).join('');
        if (voices.some((v) => v.name === prefs.voice)) { $('voice-list').value = prefs.voice; }
    }
    function savePrefs() {
        prefs = { rate: $('rate').value, voice: $('voice-list').value, auto: $('auto-read').checked };
        localStorage.setItem('chintorVoice', JSON.stringify(prefs));
    }
    function say(text, button, onEnd) {
        if (!voices.length) { return; }
        synth.cancel();
        root.querySelectorAll('.is-speaking').forEach((b) => b.classList.remove('is-speaking'));
        const utterance = new SpeechSynthesisUtterance(spoken(text));
        utterance.lang = 'bn-BD';
        utterance.voice = voices.find((v) => v.name === prefs.voice) || voices[0];
        utterance.rate = parseFloat(prefs.rate);
        button.classList.add('is-speaking');
        utterance.onend = () => { button.classList.remove('is-speaking'); if (onEnd) { onEnd(); } };
        synth.speak(utterance);
    }
    const stepText = () => `${steps[index].title}। ${steps[index].say} ${steps[index].eq || ''}`;

    if (synth) {
        $('rate').value = prefs.rate;
        $('auto-read').checked = prefs.auto;
        ['rate', 'voice-list', 'auto-read'].forEach((name) => $(name).addEventListener('change', savePrefs));
        $('voice-settings').addEventListener('click', () => {
            $('voice-panel').hidden = !$('voice-panel').hidden;
            $('voice-settings').setAttribute('aria-expanded', String(!$('voice-panel').hidden));
        });
        $('speak').addEventListener('click', () => {
            userStarted = true;
            if (synth.speaking && $('speak').classList.contains('is-speaking')) { synth.cancel(); $('speak').classList.remove('is-speaking'); return; }
            say(stepText(), $('speak'));
        });
        $('speak-answer').addEventListener('click', () => say(`${labels.answer} ${data.answer_text}। ${data.key_idea}`, $('speak-answer')));
        loadVoices();
        synth.addEventListener('voiceschanged', loadVoices);
    }

    /* ---------- player ---------- */
    function show(i, animate = true) {
        index = Math.max(0, Math.min(steps.length - 1, i));
        const step = steps[index];
        scene.go(index, animate);
        $('count').textContent = index === 0 ? labels.question : `${labels.step} ${digits(index)} / ${digits(steps.length - 1)}`;
        $('title').textContent = step.title;
        $('say').textContent = step.say;
        $('eq').textContent = step.eq || '';
        $('eq').hidden = !step.eq;
        $('prev').disabled = index === 0;
        $('next').textContent = index === steps.length - 1 ? labels.again : labels.next;
        [...$('dots').children].forEach((b, k) => b.classList.toggle('is-on', k === index));
        [...$('log').children].forEach((li, k) => { li.classList.toggle('is-on', k === index); li.classList.toggle('is-done', k < index); });
        if (index === steps.length - 1) { $('answer').hidden = false; }
        if (userStarted && prefs.auto && voices.length) {
            say(stepText(), $('speak'), () => { if (timer) { timer = setTimeout(advance, 700); } });
        } else if (synth) {
            synth.cancel();
        }
    }
    function stop() { clearTimeout(timer); timer = null; $('play').textContent = labels.play; }
    function advance() {
        if (!timer) { return; }
        if (index >= steps.length - 1) { stop(); return; }
        show(index + 1);
        if (!(prefs.auto && voices.length)) { timer = setTimeout(advance, 4200); }
    }

    $('next').addEventListener('click', () => { userStarted = true; stop(); show(index === steps.length - 1 ? 0 : index + 1); });
    $('prev').addEventListener('click', () => { userStarted = true; stop(); show(index - 1); });
    $('play').addEventListener('click', () => {
        if (timer) { stop(); return; }
        userStarted = true;
        if (index === steps.length - 1) { show(0); }
        $('play').textContent = labels.pause;
        timer = setTimeout(advance, 600);
    });
    document.addEventListener('keydown', (e) => {
        if (['INPUT', 'SELECT', 'TEXTAREA'].includes(e.target.tagName)) { return; }
        if (e.key === 'ArrowRight') { userStarted = true; stop(); show(index + 1); }
        if (e.key === 'ArrowLeft') { userStarted = true; stop(); show(index - 1); }
    });

    $('try').addEventListener('submit', (e) => {
        e.preventDefault();
        const value = parseFloat(latin($('try-input').value).replace(/[^\d.-]/g, ''));
        const box = $('feedback');
        if (Number.isNaN(value)) {
            box.dataset.state = 'no';
            box.textContent = labels.need_number;
            return;
        }
        if (Math.abs(value - Number(data.answer)) < 1e-9) {
            box.dataset.state = 'ok';
            box.textContent = labels.correct;
            $('answer').hidden = false;
        } else {
            box.dataset.state = 'no';
            box.textContent = `${labels.wrong} ${data.hint}`;
        }
    });
    $('skip').addEventListener('click', () => {
        $('player').scrollIntoView({ behavior: 'smooth', block: 'start' });
        userStarted = true;
        show(1);
    });
    $('share').addEventListener('click', async () => {
        if (navigator.share) {
            try { await navigator.share({ title: document.title, text: labels.share_text, url: location.href.split('#')[0] }); } catch (e) { /* closed */ }
            return;
        }
        await navigator.clipboard.writeText(location.href.split('#')[0]);
        $('share').textContent = labels.copied;
    });

    show(0, false);
}

document.querySelectorAll('[data-olympiad-solution]').forEach(solutionPage);
