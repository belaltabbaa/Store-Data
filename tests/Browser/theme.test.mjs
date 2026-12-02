import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import { test } from 'node:test';
import assert from 'node:assert/strict';

const source = readFileSync(new URL('../../public/js/theme.js', import.meta.url), 'utf8');
const key = 'aidiyat.theme.v1';

function browser({ stored = null, systemDark = false, blockedStorage = false } = {}) {
    const documentEvents = {};
    const windowEvents = {};
    const buttonEvents = {};
    const root = { dataset: {}, style: {} };
    const attributes = {};
    const label = { textContent: '' };
    const storage = new Map(stored === null ? [] : [[key, stored]]);
    let ready = false;
    const button = {
        setAttribute: (name, value) => { attributes[name] = value; },
        querySelector: () => label,
        addEventListener: (name, handler) => { buttonEvents[name] = handler; },
    };
    const media = { matches: systemDark, addEventListener: (_, handler) => { media.change = handler; } };
    const document = {
        documentElement: root,
        querySelector: () => ({ setAttribute() {} }),
        querySelectorAll: () => ready ? [button] : [],
        addEventListener: (name, handler) => { documentEvents[name] = handler; },
    };
    const window = {
        matchMedia: () => media,
        localStorage: {
            getItem: (name) => { if (blockedStorage) throw Error('Storage blocked'); return storage.get(name) ?? null; },
            setItem: (name, value) => { if (blockedStorage) throw Error('Storage blocked'); storage.set(name, value); },
        },
        addEventListener: (name, handler) => { windowEvents[name] = handler; },
    };
    runInNewContext(source, { window, document });
    const bootTheme = root.dataset.theme;
    ready = true;
    documentEvents.DOMContentLoaded();
    return { root, attributes, label, storage, bootTheme, click: () => buttonEvents.click(), system: (dark) => { media.matches = dark; media.change(); }, sync: (value) => windowEvents.storage({ key, newValue: value }) };
}

test('theme is applied before the page body is available', () => {
    const page = browser({ systemDark: true });
    assert.equal(page.bootTheme, 'dark');
    assert.equal(page.attributes['aria-pressed'], 'true');
});

test('saved preference wins over the system setting and survives navigation', () => {
    const first = browser({ stored: 'light', systemDark: true });
    assert.equal(first.root.dataset.theme, 'light');
    first.click();
    assert.equal(first.root.dataset.theme, 'dark');
    assert.equal(first.storage.get(key), 'dark');
    const next = browser({ stored: first.storage.get(key), systemDark: false });
    assert.equal(next.bootTheme, 'dark');
    assert.equal(next.attributes['aria-label'], 'تفعيل الوضع الفاتح');
});

test('system changes are followed until the user chooses a theme', () => {
    const page = browser();
    assert.equal(page.root.dataset.theme, 'light');
    page.system(true);
    assert.equal(page.root.dataset.theme, 'dark');
    page.click();
    page.system(true);
    assert.equal(page.root.dataset.theme, 'light');
});

test('blocked browser storage does not prevent manual switching', () => {
    const page = browser({ blockedStorage: true });
    page.click();
    assert.equal(page.root.dataset.theme, 'dark');
    page.system(false);
    assert.equal(page.root.dataset.theme, 'dark');
});

test('an invalid saved value falls back to the system and other tabs stay in sync', () => {
    const page = browser({ stored: 'invalid', systemDark: true });
    assert.equal(page.root.dataset.theme, 'dark');
    page.sync('light');
    assert.equal(page.root.dataset.theme, 'light');
    page.sync(null);
    assert.equal(page.root.dataset.theme, 'dark');
});
