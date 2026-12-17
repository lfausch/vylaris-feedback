import Alpine from 'alpinejs';

const basePath = document.querySelector('meta[name=base-path]')?.content ?? '';
const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;
const post = (url, data) => fetch(url, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': csrf(), 'Content-Type': 'application/json', Accept: 'application/json' },
    body: JSON.stringify(data ?? {}),
});

Alpine.data('theme', () => ({
    mode: window.vfTheme.get(),
    set(mode) { this.mode = mode; window.vfTheme.set(mode); },
}));

Alpine.data('vote', (url, voted, count) => ({
    voted, count, busy: false,
    async toggle() {
        if (this.busy) return;
        this.busy = true;
        try {
            const res = await post(url);
            if (res.status === 401) {
                const login = new URL((await res.json()).login || '/login', window.location.href);
                login.searchParams.set('next', window.location.pathname.slice(basePath.length) + window.location.search);
                window.location = login;
                return;
            }
            if (res.ok) ({ voted: this.voted, count: this.count } = await res.json());
        } finally { this.busy = false; }
    },
}));

Alpine.data('similar', (url) => ({
    items: [], loading: false, timer: null,
    search(value) {
        clearTimeout(this.timer);
        if (value.trim().length < 4) { this.items = []; return; }
        this.timer = setTimeout(async () => {
            this.loading = true;
            try {
                const res = await fetch(url + '?q=' + encodeURIComponent(value), { headers: { Accept: 'application/json' } });
                if (res.ok) this.items = await res.json();
            } finally { this.loading = false; }
        }, 300);
    },
}));

/* Markdown-Werkzeugleiste */
Alpine.data('editor', () => ({
    wrap(before, after = '') {
        const t = this.$refs.text;
        const { selectionStart: s, selectionEnd: e, value } = t;
        t.value = value.slice(0, s) + before + value.slice(s, e) + after + value.slice(e);
        t.focus();
        t.setSelectionRange(s + before.length, e + before.length);
    },
}));

/* Roadmap-Verwaltung: Karten ziehen */
Alpine.data('kanban', () => ({
    dragged: null,
    start(event) { this.dragged = event.currentTarget; this.dragged.classList.add('dragging'); event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData('text/plain', ''); },
    end() { this.dragged?.classList.remove('dragging'); this.dragged = null; },
    async drop(event) {
        const card = this.dragged;
        if (!card) return;
        const list = event.currentTarget;
        const before = [...list.querySelectorAll('[data-card]')].find((c) => c !== card && event.clientY < c.getBoundingClientRect().top + c.offsetHeight / 2);
        list.insertBefore(card, before ?? null);
        const position = [...list.querySelectorAll('[data-card]')].indexOf(card);
        const res = await post(card.dataset.move, { column: list.dataset.column, position });
        if (!res.ok) window.location.reload();
    },
}));

document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = event.submitter?.dataset.confirm ?? form.dataset.confirm;
    if (message && !window.confirm(message)) { event.preventDefault(); return; }
    // Doppeltes Absenden verhindern und Ladezustand zeigen.
    if (!event.defaultPrevented && form.method !== 'get' && form.method !== 'dialog') {
        setTimeout(() => {
            const button = event.submitter;
            if (button) { button.disabled = true; button.insertAdjacentHTML('afterbegin', '<i class="bx bx-loader-alt bx-spin" aria-hidden="true"></i>'); }
        });
    }
});
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open]');
    if (opener) document.getElementById(opener.dataset.open)?.showModal();
});
window.addEventListener('pageshow', (e) => { if (e.persisted) window.location.reload(); });


/* Entwürfe: Text geht bei Anmeldung, Neuladen oder Fehlern nicht verloren. */
const draftKey = (name) => `vf-draft:${name}`;
const storage = {
    get(key) { try { return JSON.parse(localStorage.getItem(key)); } catch { return null; } },
    set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* Speicher nicht verfügbar */ } },
    remove(key) { try { localStorage.removeItem(key); } catch { /* Speicher nicht verfügbar */ } },
    clearDrafts() { try { Object.keys(localStorage).filter((k) => k.startsWith('vf-draft:')).forEach((k) => localStorage.removeItem(k)); } catch { /* Speicher nicht verfügbar */ } },
};
const sent = document.querySelector('meta[name=clear-draft]')?.content;
if (sent) storage.remove(draftKey(sent));
document.querySelectorAll('form[data-draft]').forEach((form) => {
    const key = draftKey(form.dataset.draft);
    const fields = [...form.querySelectorAll('input[name=title], textarea[name=body]')];
    const saved = storage.get(key);
    fields.forEach((field) => { if (saved?.[field.name] && !field.value) { field.value = saved[field.name]; field.dispatchEvent(new Event('input')); } });
    form.addEventListener('input', () => {
        const values = Object.fromEntries(fields.map((f) => [f.name, f.value]));
        if (Object.values(values).some((v) => v.trim())) storage.set(key, values); else storage.remove(key);
    });
});

/* Warnung, bevor ungespeicherte Änderungen verloren gehen. */
let dirty = false;
document.querySelectorAll('form[data-guard]').forEach((form) => form.addEventListener('input', () => { dirty = true; }));
window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    dirty = false;
    if (event.target.matches('[data-logout]')) storage.clearDrafts();
});

document.addEventListener('change', (event) => {
    if (event.target.matches('form[data-autosubmit] select')) event.target.form.requestSubmit();
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && (event.ctrlKey || event.metaKey) && event.target.matches('textarea')) {
        event.preventDefault();
        event.target.form?.requestSubmit();
        return;
    }
    if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.target.closest('input, textarea, select, [contenteditable]')) {
        const search = document.querySelector('input[type=search]');
        const link = document.querySelector('[data-search]');
        if (search?.offsetParent) { event.preventDefault(); search.focus(); } else if (link) { event.preventDefault(); window.location = link.href; }
    }
});

/* Alle auswählen in Listen mit Sammelaktionen. */
Alpine.data('selection', () => ({
    count: 0,
    update() { this.count = this.$root.querySelectorAll('input[name="numbers[]"]:checked').length; },
    all(checked) { this.$root.querySelectorAll('input[name="numbers[]"]').forEach((box) => { box.checked = checked; }); this.update(); },
}));

/* Umfragen: bedingte Fragen ein- und ausblenden. */
document.querySelectorAll('form[data-survey]').forEach((form) => {
    const questions = [...form.querySelectorAll('[data-question]')];
    const update = () => {
        const answers = {};
        questions.forEach((box) => {
            const rule = box.dataset.condition ? JSON.parse(box.dataset.condition) : null;
            let visible = true;
            if (rule) {
                const given = answers[rule.question] ?? [];
                const hit = given.includes(rule.value);
                if (!given.length) visible = false;
                else if (rule.op === 'lte') visible = Number(given[0]) <= Number(rule.value);
                else if (rule.op === 'gte') visible = Number(given[0]) >= Number(rule.value);
                else visible = rule.op === 'neq' ? !hit : hit;
            }
            box.hidden = !visible;
            const inputs = [...box.querySelectorAll('input, textarea')];
            inputs.forEach((input) => { input.disabled = !visible; });
            if (visible) answers[box.dataset.question] = inputs.filter((i) => !['radio', 'checkbox'].includes(i.type) || i.checked).map((i) => i.value).filter((v) => v !== '');
        });
    };
    form.addEventListener('change', update);
    update();
});

window.Alpine = Alpine;
Alpine.start();
