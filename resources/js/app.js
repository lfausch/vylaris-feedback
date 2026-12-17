import Alpine from 'alpinejs';

Alpine.data('theme', () => ({
    mode: window.vfTheme.get(),
    set(mode) { this.mode = mode; window.vfTheme.set(mode); },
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

window.Alpine = Alpine;
Alpine.start();
