/*
 * Admin Control Panel bundle. Independent of the public theme bundle.
 */
import '@fontsource-variable/manrope';
import 'material-icons/iconfont/filled.css';
import '@fortawesome/fontawesome-free/css/all.min.css';
import axios from 'axios';
import Alpine from 'alpinejs';

window.axios = axios;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/* ---------- Toasts ---------- */
const toastRoot = () => document.getElementById('acp-toasts');
function toast(message, type = 'success') {
    const root = toastRoot();
    if (!root || !message) return;
    const el = document.createElement('div');
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.className = 'acp-toast acp-alert ' + ({ success: 'acp-alert-success', error: 'acp-alert-danger', warning: 'acp-alert-warning' }[type] || 'acp-alert-success')
        + ' bg-acp-surface shadow-lg shadow-black/30 pointer-events-auto';
    el.textContent = String(message);
    root.appendChild(el);
    setTimeout(() => el.remove(), 5000);
}
window.acpToast = toast;
// Compatibility for legacy admin pages that call toastr.*
window.toastr = {
    success: (m) => toast(m, 'success'),
    info: (m) => toast(m, 'success'),
    warning: (m) => toast(m, 'warning'),
    error: (m) => toast(m, 'error'),
};

/* ---------- Confirm dangerous actions: <form data-confirm="..."> ---------- */
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.dataset.confirm && !form.dataset.confirmed) {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }
}, true);

/* ---------- Unsaved changes: <form data-dirty-guard> ---------- */
let dirtyForms = new Set();
document.addEventListener('input', (event) => {
    const form = event.target.closest?.('form[data-dirty-guard]');
    if (form) dirtyForms.add(form);
});
document.addEventListener('submit', (event) => dirtyForms.delete(event.target), true);
window.addEventListener('beforeunload', (event) => {
    if (dirtyForms.size > 0) {
        event.preventDefault();
        event.returnValue = '';
    }
});

/* ---------- Global admin search (Ctrl/Cmd + K) ---------- */
Alpine.data('acpSearch', (items) => ({
    open: false,
    query: '',
    active: 0,
    items,
    users: [],
    get results() {
        const q = this.query.trim().toLowerCase();
        if (!q) return this.items.slice(0, 12);
        return this.items.filter((i) => (i.label + ' ' + i.section + ' ' + (i.keywords || '')).toLowerCase().includes(q)).slice(0, 12);
    },
    toggle() {
        this.open = !this.open;
        if (this.open) this.$nextTick(() => this.$refs.input?.focus());
    },
    async searchUsers() {
        const q = this.query.trim();
        this.active = 0;
        if (q.length < 2) { this.users = []; return; }
        try {
            const { data } = await axios.get('/api/users/search', { params: { q } });
            this.users = (data.users || data || []).slice(0, 5);
        } catch { this.users = []; }
    },
    go(url) { if (url) window.location.href = url; },
    choose() {
        const all = [...this.results.map((r) => r.url), ...this.users.map((u) => '/admin/users/' + u.id + '/edit')];
        this.go(all[this.active]);
    },
    move(delta) {
        const total = this.results.length + this.users.length;
        if (total) this.active = (this.active + delta + total) % total;
    },
}));

/* ---------- Bulk selection for tables (see components/acp/bulk-bar) ---------- */
Alpine.data('acpBulk', () => ({
    selected: [],
    boxes() { return [...this.$root.querySelectorAll('input[data-bulk-item]:not(:disabled)')]; },
    allChecked() { const n = this.boxes().length; return n > 0 && this.selected.length === n; },
    toggleAll(event) { this.selected = event.target.checked ? this.boxes().map((b) => b.value) : []; },
}));

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-flash]').forEach((el) => toast(el.dataset.flash, el.dataset.flashType || 'success'));
});
