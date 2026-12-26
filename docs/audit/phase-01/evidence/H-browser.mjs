// Browser rendering of one chat at 10/100/250/1000 loaded messages. Run in the throwaway copy made by H-setup.sh, with
// `reverb:start` (8858) and `artisan serve` (8857) running: node H-browser.mjs <runs> <out.jsonl>   (env SIZES=10,100)
// Every message beyond the first 10 is loaded by a real mouse-wheel scroll to the top; `chunk` is never set.
import { chromium } from 'playwright-core';
import { appendFileSync, copyFileSync, readFileSync, readdirSync, rmSync } from 'node:fs';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import os from 'node:os';

const exec = promisify(execFile);
const BASE = 'http://127.0.0.1:8857';
const RUNS = +(process.argv[2] ?? 5), OUT = process.argv[3] ?? 'results.jsonl';
const SIZES = (process.env.SIZES ?? '10,100,250,1000').split(',').map(Number);
const conversation = readFileSync('H-conversation.txt', 'utf8').trim();
const root = os.homedir() + '/Library/Caches/ms-playwright/chromium_headless_shell-1260/';
const exe = root + readdirSync(root).find((d) => d.startsWith('chrome-headless-shell')) + '/chrome-headless-shell';

const INIT = () => {
    const h = (window.__h = { long: [], shifts: [], ws: null });
    performance.setResourceTimingBufferSize(20000);
    new PerformanceObserver((l) => h.long.push(...l.getEntries().map((e) => e.duration))).observe({ type: 'longtask', buffered: true });
    new PerformanceObserver((l) => h.shifts.push(...l.getEntries().map((e) => ({ v: e.value, input: e.hadRecentInput })))).observe({ type: 'layout-shift', buffered: true });
    const WS = window.WebSocket;
    window.WebSocket = class extends WS {
        constructor(...a) {
            super(...a);
            this.addEventListener('message', (e) => { if (String(e.data).includes('MessageCreated')) h.ws = performance.now(); });
        }
    };
    h.count = () => document.querySelectorAll('[data-message-id]').length;
    h.frames = () => new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
    h.until = (test) => new Promise((resolve) => {
        const check = () => { if (test()) resolve(performance.now()); else requestAnimationFrame(check); };
        check();
    });
    // All Livewire update requests since the phase began (chat and chat list); htmlBytes = decoded response bodies.
    h.updates = () => {
        const e = performance.getEntriesByType('resource').filter((r) => /livewire[^/]*\/update/.test(r.name) && r.startTime >= h.mark);
        const sum = (f) => e.reduce((a, r) => a + f(r), 0);
        return { requests: e.length, serverMs: sum((r) => r.responseStart - r.requestStart), requestMs: sum((r) => r.duration), responseBytes: sum((r) => r.decodedBodySize) };
    };
    h.reset = () => { h.long = []; h.shifts = []; h.mark = performance.now(); };
    h.phase = () => ({ longTasks: h.long.length, longTaskMs: h.long.reduce((a, b) => a + b, 0), longestTaskMs: Math.max(0, ...h.long),
        layoutShift: h.shifts.reduce((a, s) => a + s.v, 0), layoutShiftNoInput: h.shifts.filter((s) => !s.input).reduce((a, s) => a + s.v, 0) });
};

const cdpMetrics = async (cdp) => Object.fromEntries((await cdp.send('Performance.getMetrics')).metrics.map((m) => [m.name, m.value]));
const work = (a, b) => ({ scriptMs: (b.ScriptDuration - a.ScriptDuration) * 1000, styleMs: (b.RecalcStyleDuration - a.RecalcStyleDuration) * 1000,
    layoutMs: (b.LayoutDuration - a.LayoutDuration) * 1000, taskMs: (b.TaskDuration - a.TaskDuration) * 1000 });

async function static_(page, cdp) {
    await page.waitForTimeout(1500);
    await cdp.send('HeapProfiler.collectGarbage');
    await cdp.send('HeapProfiler.collectGarbage');
    const m = await cdpMetrics(cdp);
    const dom = await page.evaluate(() => ({ messages: window.__h.count(), elements: document.getElementsByTagName('*').length,
        chatElements: document.querySelector('[data-message-id]').closest('main').getElementsByTagName('*').length }));
    return { ...dom, cdpNodes: m.Nodes, listeners: m.JSEventListeners, heapBytes: m.JSHeapUsedSize };
}

async function phase(page, cdp, action) {
    await page.evaluate(() => window.__h.reset());
    const before = await cdpMetrics(cdp);
    const result = await action();
    await page.waitForTimeout(400);
    return { ...result, ...work(before, await cdpMetrics(cdp)), ...(await page.evaluate(() => window.__h.phase())) };
}

const loadOlder = (page, cdp) => phase(page, cdp, async () => {
    await page.evaluate(() => {
        const h = window.__h, el = document.querySelector('[data-message-id]').closest('main'), before = h.count();
        let start = null;
        const onScroll = () => { if (start === null && el.scrollTop <= 10) start = performance.now(); };
        el.addEventListener('scroll', onScroll, { capture: true });
        h.step = h.until(() => h.count() > before).then(async () => {
            await h.frames();
            const painted = performance.now();
            await h.until(() => el.scrollTop > 10);
            el.removeEventListener('scroll', onScroll, { capture: true });
            return { from: before, to: h.count(), ms: painted - start, restoredMs: performance.now() - start, ...h.updates() };
        });
    });
    const box = await page.locator('main[x-data]').filter({ has: page.locator('[data-message-id]') }).last().boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.wheel(0, -1000000);
    return page.evaluate(() => window.__h.step);
});

const rerender = (page, cdp) => phase(page, cdp, () => page.evaluate(async () => {
    const chat = window.Livewire.all().find((c) => c.name === 'wirechat.chat');
    const start = performance.now();
    await chat.$wire.$refresh();
    await window.__h.frames();
    return { ms: performance.now() - start, ...window.__h.updates() };
}));

async function newMessage(page, cdp, tag) {
    await page.evaluate(() => { const el = document.querySelector('[data-message-id]').closest('main'); el.scrollTop = el.scrollHeight; });
    await page.waitForTimeout(800);
    return phase(page, cdp, async () => {
        await page.evaluate(() => {
            const h = window.__h, before = h.count();
            h.ws = null;
            h.step = h.until(() => h.count() > before).then(async () => {
                await h.frames();
                return { ms: performance.now() - h.ws, added: h.count() - before };
            });
        });
        await exec('php', ['H-send.php', tag]);
        const r = await Promise.race([page.evaluate(() => window.__h.step),
            page.waitForTimeout(60000).then(() => { throw new Error('incoming message never appeared'); })]);
        await page.waitForTimeout(1500);
        return { ...r, ...(await page.evaluate(() => window.__h.updates())) };
    });
}

for (let run = 1; run <= RUNS; run++) {
    copyFileSync('database/audit.pristine.sqlite', 'database/audit.sqlite');
    for (const s of ['-wal', '-shm', '-journal']) rmSync('database/audit.sqlite' + s, { force: true });
    const browser = await chromium.launch({ executablePath: exe });
    const page = await (await browser.newContext({ viewport: { width: 1280, height: 800 } })).newPage();
    page.setDefaultTimeout(180000);
    const errors = [];
    page.on('pageerror', (e) => errors.push('pageerror: ' + e.message.slice(0, 200)));
    page.on('console', (m) => m.type() === 'error' && errors.push('console: ' + m.text().slice(0, 200)));
    page.on('response', (r) => r.status() >= 400 && errors.push(`http ${r.status()}`));
    const write = (row) => appendFileSync(OUT, JSON.stringify({ run, at: new Date().toISOString(), load1: os.loadavg()[0], ...row }) + '\n');
    await page.goto(BASE + '/login');
    await page.fill('input[name=email]', 'demo@example.test');
    await page.fill('input[name=password]', 'password');
    await Promise.all([page.waitForURL((u) => !u.pathname.includes('login')), page.click('button[type=submit]')]);
    await page.addInitScript(INIT);
    const cdp = await page.context().newCDPSession(page);
    await cdp.send('Performance.enable');

    const before = await cdpMetrics(cdp);
    await page.goto(`${BASE}/test/${conversation}`, { waitUntil: 'commit' });
    await page.waitForFunction(() => window.__h && document.readyState !== 'loading');
    const nav = await page.evaluate(async () => {
        const h = window.__h;
        const visible = await h.until(() => h.count() >= 10 && !document.querySelector('[data-message-id]').closest('main').className.includes('opacity-0'));
        const n = performance.getEntriesByType('navigation')[0];
        return { visibleMs: visible, responseStartMs: n.responseStart, domContentLoadedMs: n.domContentLoadedEventEnd,
            firstContentfulPaintMs: performance.getEntriesByName('first-contentful-paint')[0]?.startTime ?? null };
    });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(1500);
    const navigation = { ...nav, ...work(before, await cdpMetrics(cdp)), ...(await page.evaluate(() => window.__h.phase())) };

    for (const size of SIZES) {
        while ((await page.evaluate(() => window.__h.count())) < size) {
            const step = await loadOlder(page, cdp);
            write({ type: 'loadOlder', ...step });
        }
        const state = await static_(page, cdp);
        const render = await rerender(page, cdp);
        // Latency of one scroll-to-load-older with `size` messages already loaded.
        const older = await loadOlder(page, cdp);
        write({ type: 'loadOlder', ...older });
        const incoming = await newMessage(page, cdp, `${run}-${size}`);
        write({ type: 'checkpoint', size, navigation: size === 10 ? navigation : null, state, rerender: render, loadOlder: older, newMessage: incoming });
        console.log(run, size, state.messages, Math.round(render.ms), Math.round(older.ms), Math.round(incoming.ms), errors.length);
    }
    write({ type: 'errors', errors: [...new Set(errors)].slice(0, 20), total: errors.length });
    await browser.close();
}
