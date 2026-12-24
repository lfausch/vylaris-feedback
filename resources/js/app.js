import Alpine from 'alpinejs';
import { toast } from './ui.js';

Alpine.data('theme', () => ({
    mode: window.vfTheme.get(),
    set(mode) { this.mode = mode; window.vfTheme.set(mode); },
}));

document.addEventListener('submit', (event) => {
    const form = event.target;
    // Doppeltes Absenden verhindern und Ladezustand am Button zeigen.
    if (!event.defaultPrevented && form.method !== 'get' && form.method !== 'dialog' && !form.matches('[data-autosave]')) {
        setTimeout(() => {
            const button = event.submitter;
            if (button && !event.defaultPrevented) {
                button.disabled = true;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
                button.insertAdjacentHTML('afterbegin', '<i class="bx bx-loader-alt bx-spin" aria-hidden="true"></i>');
            }
        });
    }
});
window.addEventListener('pageshow', (e) => { if (e.persisted) window.location.reload(); });

/* Warnung, bevor ungespeicherte Änderungen verloren gehen. */
let dirty = false;
document.querySelectorAll('form[data-guard]').forEach((form) => form.addEventListener('input', () => { dirty = true; }));
window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
document.addEventListener('submit', (event) => {
    if (!event.defaultPrevented) dirty = false;
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && (event.ctrlKey || event.metaKey) && event.target.matches('textarea')) {
        event.preventDefault();
        event.target.form?.requestSubmit();
    }
});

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

/* Formulare, die beim Ändern selbst speichern. */
const pending = new Set();
document.querySelectorAll('form[data-autosave]').forEach((form) => {
    const state = form.querySelector('[data-state]');
    form.querySelector('[data-save]')?.setAttribute('hidden', '');
    const save = () => {
        // Erst auf den vorherigen Stand warten, damit die Reihenfolge stimmt.
        form.saving = (form.saving ?? Promise.resolve()).then(async () => {
            state.textContent = '…';
            try {
                const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form) });
                const data = await response.json().catch(() => ({}));
                state.textContent = response.ok ? form.dataset.saved : (Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? response.statusText);
                state.classList.toggle('text-red-500', !response.ok);
                if (!response.ok) toast(state.textContent, 'error');
                return response.ok;
            } catch (error) {
                state.textContent = error.message;
                state.classList.add('text-red-500');
                toast(navigator.onLine ? error.message : document.getElementById('ui')?.dataset.offlineSave, 'error');
                return false;
            }
        });
        const current = form.saving;
        pending.add(current);
        current.finally(() => pending.delete(current));
    };
    form.addEventListener('change', save);
    form.addEventListener('autosave', save);
    form.addEventListener('submit', (event) => { event.preventDefault(); save(); });
});
// Verschieben, Hinzufügen usw. warten, bis alles gespeichert ist.
document.addEventListener('submit', (event) => {
    if (!pending.size || event.defaultPrevented || event.target.matches('[data-autosave]')) return;
    event.preventDefault();
    const { target, submitter } = event;
    Promise.all([...pending]).then(() => target.requestSubmit(submitter));
}, true);

/* Frage-Editor: Antwortmöglichkeiten und Bedingungen. */
document.querySelectorAll('form[data-question-editor]').forEach((form) => {
    const box = form.querySelector('[data-options]');
    const list = box.querySelector('[data-list]');
    const addOption = () => {
        const row = list.querySelector('[data-option]').cloneNode(true);
        row.querySelector('input').value = '';
        list.append(row);
        row.querySelector('input').focus();
    };
    box.querySelector('[data-add]').addEventListener('click', addOption);
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove]');
        if (!button || list.children.length <= 2) return;
        button.closest('[data-option]').remove();
        form.dispatchEvent(new Event('autosave'));
    });
    list.addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); addOption(); } });
    form.querySelector('select[name=type]').addEventListener('change', (event) => { box.hidden = !['single', 'multi'].includes(event.target.value); });

    const parent = form.querySelector('select[name=condition_question_id]');
    if (!parent) return;
    const value = form.querySelector('select[name=condition_value]');
    const fill = (selected) => {
        const choices = JSON.parse(parent.selectedOptions[0]?.dataset.choices ?? '[]');
        value.replaceChildren(...choices.map(([key, text]) => new Option(text, key, false, key === selected)));
    };
    fill(value.dataset.value);
    parent.addEventListener('change', () => fill());
});

window.Alpine = Alpine;
Alpine.start();
