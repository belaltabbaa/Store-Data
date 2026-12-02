(() => {
    const storageKey = 'aidiyat.theme.v1';
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
    const root = document.documentElement;
    let preference = null;
    try { preference = window.localStorage.getItem(storageKey); } catch {}
    if (!['light', 'dark'].includes(preference)) preference = null;

    function applyTheme() {
        const dark = (preference ?? (systemTheme.matches ? 'dark' : 'light')) === 'dark';
        root.dataset.theme = dark ? 'dark' : 'light';
        root.style.colorScheme = dark ? 'dark' : 'light';
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#191c21' : '#073f3b');
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const label = dark ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الداكن';
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            button.setAttribute('aria-pressed', String(dark));
            const text = button.querySelector('[data-theme-label]');
            if (text) text.textContent = dark ? 'الوضع الفاتح' : 'الوضع الداكن';
        });
    }

    // Apply before styles are loaded to avoid a flash of the other theme.
    applyTheme();
    document.addEventListener('DOMContentLoaded', () => {
        applyTheme();
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                preference = root.dataset.theme === 'dark' ? 'light' : 'dark';
                try { window.localStorage.setItem(storageKey, preference); } catch {}
                applyTheme();
            });
        });
    });
    systemTheme.addEventListener('change', () => { if (preference === null) applyTheme(); });
    window.addEventListener('storage', (event) => {
        if (event.key === storageKey || event.key === null) {
            preference = ['light', 'dark'].includes(event.newValue) ? event.newValue : null;
            applyTheme();
        }
    });
})();
