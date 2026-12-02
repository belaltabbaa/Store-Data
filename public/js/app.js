document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    if (event.defaultPrevented || form.method.toLowerCase() === 'get') return;
    if (form.dataset.submitting) { event.preventDefault(); return; }
    form.dataset.submitting = 'true';
    const button = event.submitter;
    if (button) { button.disabled = true; button.textContent = 'جارٍ الحفظ…'; }
});
window.addEventListener('pageshow', (event) => { if (event.persisted) window.location.reload(); });

const navigationToggle = document.querySelector('[data-nav-toggle]');
const sidebar = document.querySelector('.sidebar');
const workspaceContent = document.querySelector('.workspace-content');
const mobileNavigation = window.matchMedia('(max-width: 1000px)');
function syncNavigation() {
    const open = document.body.classList.contains('nav-open') && mobileNavigation.matches;
    if (sidebar) sidebar.inert = mobileNavigation.matches && !open;
    if (workspaceContent) workspaceContent.inert = open;
    navigationToggle?.setAttribute('aria-expanded', String(open));
}
function closeNavigation() {
    document.body.classList.remove('nav-open');
    syncNavigation();
}
navigationToggle?.addEventListener('click', () => {
    const open = document.body.classList.toggle('nav-open');
    syncNavigation();
    if (open) document.querySelector('.side-link.active')?.focus();
});
document.querySelectorAll('[data-nav-close]').forEach((button) => button.addEventListener('click', () => { closeNavigation(); navigationToggle?.focus(); }));
mobileNavigation.addEventListener('change', closeNavigation);
syncNavigation();
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && document.body.classList.contains('nav-open')) {
        closeNavigation(); navigationToggle?.focus();
    }
});
document.querySelectorAll('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));
document.querySelectorAll('input[type="password"]').forEach((input) => {
    const wrapper = document.createElement('div');
    wrapper.className = 'password-wrap';
    input.before(wrapper);
    wrapper.append(input);
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'password-toggle';
    button.textContent = 'إظهار';
    button.setAttribute('aria-label', 'إظهار كلمة المرور');
    button.setAttribute('aria-pressed', 'false');
    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.textContent = visible ? 'إخفاء' : 'إظهار';
        button.setAttribute('aria-label', visible ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
        button.setAttribute('aria-pressed', String(visible));
    });
    wrapper.append(button);
});
document.addEventListener('input', (event) => {
    const form = event.target.closest('main form');
    if (form && form.method.toLowerCase() !== 'get') form.dataset.dirty = 'true';
});
window.addEventListener('beforeunload', (event) => {
    if (document.querySelector('form[data-dirty="true"]:not([data-submitting])')) {
        event.preventDefault(); event.returnValue = '';
    }
});
