/* Gemeinsame Oberflächenbausteine: Toasts, Bestätigungsdialog, Befehlspalette, Ladebalken, Offline-Hinweis. */
const t = (key, fallback) => document.getElementById('ui')?.dataset[key] ?? fallback;
const icons = { success: 'bx-check-circle', error: 'bx-error-circle', warning: 'bx-error', info: 'bx-info-circle' };
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Toasts ---------- */
function region() {
    let box = document.getElementById('toasts');
    if (!box) {
        box = document.createElement('div');
        box.id = 'toasts';
        box.className = 'toasts';
        box.setAttribute('aria-live', 'polite');
        document.body.append(box);
    }
    return box;
}

export function dismiss(toast) {
    clearTimeout(toast._timer);
    toast.remove();
}

export function arm(toast, ms) {
    toast.setAttribute('role', toast.dataset.type === 'error' ? 'alert' : 'status');
    if (!toast.querySelector('[data-close]')) {
        const close = document.createElement('button');
        close.type = 'button';
        close.dataset.close = '';
        close.className = 'btn btn-icon btn-sm border-0 bg-transparent';
        close.setAttribute('aria-label', t('close', 'Schliessen'));
        close.innerHTML = '<i class="bx bx-x text-lg" aria-hidden="true"></i>';
        toast.append(close);
    }
    toast.querySelector('[data-close]').addEventListener('click', () => dismiss(toast));
    if (!ms) return;
    toast.style.setProperty('--toast-ms', `${ms}ms`);
    if (!toast.querySelector('.toast-bar')) toast.insertAdjacentHTML('beforeend', '<span class="toast-bar" aria-hidden="true"></span>');
    const start = () => { toast._timer = setTimeout(() => dismiss(toast), ms); };
    toast.addEventListener('mouseenter', () => clearTimeout(toast._timer));
    toast.addEventListener('mouseleave', start);
    toast.addEventListener('focusin', () => clearTimeout(toast._timer));
    start();
}

export function toast(message, type = 'info', { persistent = false } = {}) {
    const box = region();
    // Gleiche Meldung nicht stapeln.
    const same = [...box.children].find((el) => el.dataset.message === message);
    if (same) dismiss(same);
    if (box.children.length >= 4) dismiss(box.firstElementChild);
    const el = document.createElement('div');
    el.className = 'toast';
    el.dataset.type = type;
    el.dataset.message = message;
    el.innerHTML = `<i class="bx ${icons[type] ?? icons.info} mt-0.5 text-xl" aria-hidden="true"></i><span class="min-w-0 flex-1 break-words"></span>`;
    el.querySelector('span').textContent = message;
    box.append(el);
    arm(el, persistent || type === 'error' ? 0 : 5000);
    return el;
}
window.vfToast = toast;

// Vom Server gelieferte Meldungen übernehmen.
document.querySelectorAll('.toast[data-type]').forEach((el) => {
    region().append(el);
    arm(el, el.dataset.persistent ? 0 : (el.dataset.type === 'error' ? 0 : 6000));
});

/* ---------- Bestätigungsdialog ---------- */
let confirmDialog;
function ask(message, danger) {
    if (!confirmDialog) {
        confirmDialog = document.createElement('dialog');
        confirmDialog.className = 'dialog';
        confirmDialog.setAttribute('aria-labelledby', 'confirm-title');
        confirmDialog.innerHTML = `<form method="dialog" class="p-5">
            <h2 id="confirm-title" class="h2 mb-2"></h2>
            <p class="text-sm muted" data-hint></p>
            <div class="mt-5 flex justify-end gap-2">
                <button value="cancel" class="btn" data-cancel></button>
                <button value="ok" class="btn" data-ok></button>
            </div></form>`;
        document.body.append(confirmDialog);
    }
    confirmDialog.querySelector('h2').textContent = message;
    confirmDialog.querySelector('[data-hint]').textContent = danger ? t('irreversible', '') : '';
    confirmDialog.querySelector('[data-hint]').hidden = !danger || !t('irreversible', '');
    confirmDialog.querySelector('[data-cancel]').textContent = t('cancel', 'Abbrechen');
    const ok = confirmDialog.querySelector('[data-ok]');
    ok.textContent = t('confirm', 'Bestätigen');
    ok.className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
    return new Promise((resolve) => {
        confirmDialog.returnValue = '';
        confirmDialog.addEventListener('close', () => resolve(confirmDialog.returnValue === 'ok'), { once: true });
        confirmDialog.showModal();
        // Bei Zerstörerischem zuerst «Abbrechen» fokussieren.
        (danger ? confirmDialog.querySelector('[data-cancel]') : ok).focus();
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    const submitter = event.submitter;
    const message = submitter?.dataset.confirm ?? form.dataset.confirm;
    if (!message || form.dataset.confirmed) { delete form.dataset.confirmed; return; }
    event.preventDefault();
    event.stopImmediatePropagation();
    const danger = (submitter ?? form).matches('.btn-danger') || !!form.querySelector('.btn-danger');
    ask(message, danger).then((yes) => {
        if (!yes) return;
        form.dataset.confirmed = '1';
        form.requestSubmit(submitter);
    });
}, true);

/* ---------- Kopieren ---------- */
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy], [data-copy-code]');
    if (!button) return;
    const source = button.dataset.copy ? document.querySelector(button.dataset.copy) : button.parentElement.querySelector('code');
    const text = source?.value ?? source?.textContent ?? '';
    try {
        await navigator.clipboard.writeText(text.trim());
        toast(t('copied', 'In die Zwischenablage kopiert.'), 'success');
    } catch {
        source?.select?.();
        toast(t('copyFailed', 'Kopieren nicht möglich. Bitte von Hand markieren.'), 'warning');
    }
});

/* ---------- Ladebalken bei Seitenwechsel ---------- */
let bar;
function startBar() {
    if (bar) return;
    bar = document.createElement('div');
    bar.className = 'navbar';
    bar.setAttribute('role', 'progressbar');
    bar.setAttribute('aria-label', t('loading', 'Lädt'));
    document.body.append(bar);
    // Dauert es auffällig lange, sagen wir das.
    bar._slow = setTimeout(() => toast(t('slow', 'Das dauert länger als gewöhnlich. Bitte einen Moment Geduld.'), 'info'), 12000);
}
function stopBar() { if (bar) { clearTimeout(bar._slow); bar.remove(); bar = null; } }
document.addEventListener('click', (event) => {
    const a = event.target.closest('a[href]');
    if (!a || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || a.target || a.hasAttribute('download')) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
    setTimeout(() => { if (!event.defaultPrevented) startBar(); });
});
document.addEventListener('submit', (event) => { setTimeout(() => { if (!event.defaultPrevented && !event.target.matches('[data-autosave]')) startBar(); }); });
window.addEventListener('pageshow', stopBar);

/* ---------- Offline-Hinweis ---------- */
let offline;
function connection() {
    if (!navigator.onLine && !offline) {
        offline = document.createElement('div');
        offline.className = 'banner';
        offline.setAttribute('role', 'alert');
        offline.innerHTML = '<i class="bx bx-wifi-off" aria-hidden="true"></i><span></span>';
        offline.querySelector('span').textContent = t('offline', 'Keine Verbindung. Änderungen werden erst gespeichert, wenn du wieder online bist.');
        document.body.prepend(offline);
    } else if (navigator.onLine && offline) {
        offline.remove();
        offline = null;
        toast(t('online', 'Wieder verbunden.'), 'success');
    }
}
window.addEventListener('offline', connection);
window.addEventListener('online', connection);
connection();

/* ---------- Fehler in Feldern: zum ersten springen ---------- */
const firstInvalid = document.querySelector('[aria-invalid="true"]');
if (firstInvalid) { firstInvalid.scrollIntoView({ block: 'center', behavior: reduced() ? 'auto' : 'smooth' }); firstInvalid.focus({ preventScroll: true }); }

/* ---------- Befehlspalette (Strg+K) ---------- */
const dataEl = document.getElementById('palette-data');
if (dataEl) {
    const items = JSON.parse(dataEl.textContent);
    const dialog = document.createElement('dialog');
    dialog.className = 'dialog palette';
    dialog.setAttribute('aria-label', t('paletteTitle', 'Suchen und springen'));
    dialog.innerHTML = `<div class="flex items-center gap-2 border-b border-line px-4 py-3"><i class="bx bx-search text-xl muted" aria-hidden="true"></i>
        <input class="w-full bg-transparent text-sm outline-none" type="text" role="combobox" aria-expanded="true" aria-controls="palette-list" aria-autocomplete="list" autocomplete="off" spellcheck="false">
        <span class="kbd">Esc</span></div>
        <ul id="palette-list" role="listbox" class="max-h-80 overflow-y-auto p-2"></ul>
        <p class="hidden px-4 py-6 text-center text-sm muted" data-none></p>`;
    document.body.append(dialog);
    const input = dialog.querySelector('input');
    const list = dialog.querySelector('ul');
    const none = dialog.querySelector('[data-none]');
    input.placeholder = t('palettePlaceholder', 'Umfrage oder Seite suchen');
    none.textContent = t('paletteNone', 'Nichts gefunden.');
    let shown = [];
    let index = 0;
    const render = () => {
        const q = input.value.trim().toLowerCase();
        shown = items.filter((i) => !q || i.label.toLowerCase().includes(q)).slice(0, 30);
        index = Math.min(index, Math.max(0, shown.length - 1));
        list.replaceChildren(...shown.map((item, n) => {
            const li = document.createElement('li');
            li.id = `palette-${n}`;
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', String(n === index));
            li.className = 'flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm';
            li.innerHTML = '<i class="bx text-lg muted" aria-hidden="true"></i><span class="min-w-0 flex-1 truncate"></span><span class="hint"></span>';
            li.querySelector('i').classList.add(item.icon);
            li.querySelector('span').textContent = item.label;
            li.lastElementChild.textContent = item.group;
            li.addEventListener('click', () => go(item));
            li.addEventListener('mousemove', () => { if (index !== n) { index = n; mark(); } });
            return li;
        }));
        none.classList.toggle('hidden', shown.length > 0);
        input.setAttribute('aria-activedescendant', shown.length ? `palette-${index}` : '');
    };
    const mark = () => {
        [...list.children].forEach((li, n) => li.setAttribute('aria-selected', String(n === index)));
        input.setAttribute('aria-activedescendant', `palette-${index}`);
        list.children[index]?.scrollIntoView({ block: 'nearest' });
    };
    const go = (item) => { dialog.close(); startBar(); location.href = item.url; };
    input.addEventListener('input', () => { index = 0; render(); });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') { event.preventDefault(); index = (index + 1) % Math.max(1, shown.length); mark(); }
        else if (event.key === 'ArrowUp') { event.preventDefault(); index = (index - 1 + shown.length) % Math.max(1, shown.length); mark(); }
        else if (event.key === 'Enter' && shown[index]) { event.preventDefault(); go(shown[index]); }
    });
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    const open = () => { if (dialog.open) return; input.value = ''; index = 0; render(); dialog.showModal(); input.focus(); };
    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); dialog.open ? dialog.close() : open(); }
    });
    document.querySelectorAll('[data-palette]').forEach((button) => button.addEventListener('click', open));
}

/* ---------- Dashboard: Filter ---------- */
document.querySelectorAll('[data-filter-root]').forEach((root) => {
    const search = root.querySelector('[data-filter-search]');
    const chips = [...root.querySelectorAll('[data-filter-status]')];
    const cards = [...root.querySelectorAll('[data-filter-item]')];
    const empty = root.querySelector('[data-filter-empty]');
    const count = root.querySelector('[data-filter-count]');
    let status = 'all';
    const apply = () => {
        const q = search.value.trim().toLowerCase();
        let visible = 0;
        cards.forEach((card) => {
            const hit = (status === 'all' || card.dataset.status === status) && (!q || card.dataset.title.includes(q));
            card.hidden = !hit;
            if (hit) visible++;
        });
        empty.hidden = visible > 0;
        count.textContent = count.dataset.template.replace(':shown', visible).replace(':total', cards.length);
    };
    search.addEventListener('input', apply);
    chips.forEach((chip) => chip.addEventListener('click', () => {
        status = chip.dataset.filterStatus;
        chips.forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
        apply();
    }));
    root.querySelector('[data-filter-reset]').addEventListener('click', () => { search.value = ''; chips[0].click(); search.focus(); });
});
if (location.hash === '#neu') document.querySelector('[data-new-survey]')?.focus();
