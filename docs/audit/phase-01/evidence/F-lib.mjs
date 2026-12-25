import { chromium } from 'playwright-core';
import os from 'node:os';
import { readdirSync } from 'node:fs';
export const BASE = process.env.WC_URL ?? 'http://127.0.0.1:8857';
const cache = os.homedir() + '/Library/Caches/ms-playwright/chromium_headless_shell-1260/';
const exe = cache + readdirSync(cache).find((d) => d.startsWith('chrome-headless-shell')) + '/chrome-headless-shell';
export const INSTRUMENT = () => {
    if (window.__wc) return;
    const s = (window.__wc = { listeners: {}, timeouts: new Set(), intervals: new Set(), observers: new Set() });
    const names = new Map([[window, 'window'], [document, 'document']]);
    const reg = new Map();
    const add = EventTarget.prototype.addEventListener, rem = EventTarget.prototype.removeEventListener;
    const label = (t) => names.get(t) ?? (t === document.documentElement ? 'html' : t === document.body ? 'body' : (window.MediaQueryList && t instanceof MediaQueryList ? 'mql' : null));
    EventTarget.prototype.addEventListener = function (type, fn, opts) {
        const l = label(this);
        if (l && fn) {
            const key = `${l}:${type}:${typeof opts === 'boolean' ? opts : !!opts?.capture}`;
            if (!reg.has(key)) reg.set(key, new Set());
            reg.get(key).add(fn);
            opts?.signal && add.call(opts.signal, 'abort', () => reg.get(key).delete(fn));
        }
        return add.call(this, type, fn, opts);
    };
    EventTarget.prototype.removeEventListener = function (type, fn, opts) {
        const l = label(this);
        if (l) reg.get(`${l}:${type}:${typeof opts === 'boolean' ? opts : !!opts?.capture}`)?.delete(fn);
        return rem.call(this, type, fn, opts);
    };
    s.snapshot = () => Object.fromEntries([...reg].map(([k, v]) => [k, v.size]).filter(([, n]) => n).sort());
    const st = window.setTimeout, ct = window.clearTimeout, si = window.setInterval, ci = window.clearInterval;
    window.setTimeout = function (fn, ms, ...a) { const id = st(function (...x) { s.timeouts.delete(id); typeof fn === 'function' ? fn.apply(this, x) : eval(fn); }, ms, ...a); s.timeouts.add(id); return id; };
    window.clearTimeout = (id) => { s.timeouts.delete(id); ct(id); };
    window.setInterval = (...a) => { const id = si(...a); s.intervals.add(id); return id; };
    window.clearInterval = (id) => { s.intervals.delete(id); ci(id); };
    for (const name of ['MutationObserver', 'ResizeObserver', 'IntersectionObserver']) {
        const O = window[name];
        window[name] = class extends O {
            observe(t, o) { this.__t ??= new Set(); this.__t.add(t); s.observers.add(this); return super.observe(t, o); }
            unobserve(t) { this.__t?.delete(t); return super.unobserve(t); }
            disconnect() { s.observers.delete(this); this.__t?.clear(); return super.disconnect(); }
        };
    }
};
export const measure = (page) => page.evaluate(() => {
    const s = window.__wc;
    const channels = window.Echo?.connector?.channels ?? {};
    const chan = {};
    for (const [n, c] of Object.entries(channels)) {
        const cb = c.subscription?.callbacks?._callbacks ?? {};
        chan[n.replace(/[0-9a-f-]{20,}/g, 'X')] = Object.fromEntries(Object.entries(cb).filter(([k]) => !k.includes('pusher')).map(([k, v]) => [k.replace(/^_.*\\/, ''), v.length]));
    }
    const obsDetached = [...s.observers].filter((o) => [...o.__t].every((t) => !t.isConnected)).length;
    return { listeners: s.snapshot(), pendingTimeouts: s.timeouts.size, intervals: s.intervals.size, observers: s.observers.size, observersOnlyDetached: obsDetached,
        domNodes: document.getElementsByTagName('*').length, messages: document.querySelectorAll('[data-message-id]').length,
        rows: document.querySelectorAll('[id^="conversation-"]').length, channels: chan, chatDrawers: document.querySelectorAll('#chat-drawer').length };
});
export async function open({ width = 1280, height = 800, scheme = 'light', mobile = false } = {}) {
    const browser = await chromium.launch({ executablePath: exe });
    const context = await browser.newContext({ viewport: { width, height }, colorScheme: scheme, isMobile: mobile, hasTouch: mobile });
    if (!process.env.NO_INSTRUMENT) await context.addInitScript(INSTRUMENT);
    const page = await context.newPage();
    page.setDefaultTimeout(90000);
    const errors = [];
    page.on('console', (m) => ['error', 'warning'].includes(m.type()) && errors.push(`${m.type()}: ${m.text().slice(0, 300)}`));
    page.on('pageerror', (e) => errors.push('pageerror: ' + e.message.slice(0, 300)));
    page.on('requestfailed', (r) => errors.push(`requestfailed: ${r.url().slice(0, 150)} ${r.failure()?.errorText}`));
    page.on('response', (r) => r.status() >= 400 && errors.push(`http ${r.status()}: ${r.url().slice(0, 150)}`));
    await page.goto(BASE + '/login');
    await page.fill('input[name=email]', 'demo@example.test');
    await page.fill('input[name=password]', 'password');
    await Promise.all([page.waitForURL((u) => !u.pathname.includes('login')), page.click('button[type=submit]')]);
    return { browser, context, page, errors };
}
export const settle = (page, ms = 1500) => page.waitForLoadState('networkidle').then(() => page.waitForTimeout(ms));
