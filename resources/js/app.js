import Alpine from 'alpinejs';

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
            if (res.status === 401) { window.location = (await res.json()).login || '/login'; return; }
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

window.Alpine = Alpine;
Alpine.start();
