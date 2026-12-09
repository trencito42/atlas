/*
 * Accessible toasts for the community front end. Replaces the jQuery-based toastr CDN
 * script; window.toastr is kept as a compatible shim for existing templates.
 */
const ICONS = { success: 'check_circle', error: 'error', warning: 'warning', info: 'info' };

function root() {
    let el = document.getElementById('toasts');
    if (!el) {
        el = document.createElement('div');
        el.id = 'toasts';
        el.className = 'pointer-events-none fixed right-4 top-4 z-[1000] flex w-[min(22rem,calc(100vw-2rem))] flex-col gap-2';
        el.setAttribute('aria-live', 'polite');
        document.body.appendChild(el);
    }
    return el;
}

export function toast(message, type = 'success', title = '') {
    if (!message && !title) return;
    const el = document.createElement('div');
    el.className = 't-toast';
    el.dataset.type = type;
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');

    const icon = document.createElement('span');
    icon.className = 'material-icons';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = ICONS[type] || ICONS.info;

    const body = document.createElement('div');
    body.className = 'min-w-0 flex-1';
    if (title) {
        const t = document.createElement('div');
        t.className = 'font-semibold';
        t.textContent = String(title);
        body.appendChild(t);
    }
    const m = document.createElement('div');
    m.textContent = String(message ?? '');
    body.appendChild(m);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'text-muted hover:text-ink';
    close.setAttribute('aria-label', 'Dismiss');
    close.innerHTML = '<span class="material-icons" aria-hidden="true">close</span>';
    close.addEventListener('click', () => el.remove());

    el.append(icon, body, close);
    root().appendChild(el);
    setTimeout(() => el.remove(), type === 'error' ? 8000 : 5000);
}

window.toast = toast;
window.toastr = {
    options: {},
    success: (m, t) => toast(m, 'success', t),
    info: (m, t) => toast(m, 'info', t),
    warning: (m, t) => toast(m, 'warning', t),
    error: (m, t) => toast(m, 'error', t),
    clear: () => root().replaceChildren(),
    remove: () => root().replaceChildren(),
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-flash]').forEach((el) => toast(el.dataset.flash, el.dataset.flashType || 'success'));
});

/* <form data-confirm="Are you sure?"> asks before submitting. */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    }
}, true);
