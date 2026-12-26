import assert from 'node:assert/strict';
import { composer, history, open } from '../rendering/chat.mjs';
import { signIn } from '../rendering/fixture.mjs';

const draft = 'A draft across history pages';

async function settle(el) {
    await document.fonts.ready;
    for (let i = 0; i < 4; i++) await new Promise(requestAnimationFrame);
    return el.scrollHeight - el.clientHeight;
}

// These functions run in the page, including the clock. Do not mix Node,
// browser and Testbench timestamps or count the Playwright transport.
async function turn(el, { side, first, last }) {
    const component = el.closest('[wire\\:id]').__livewire;
    const frame = () => new Promise(requestAnimationFrame);
    const start = performance.now();
    el.scrollTop = side === 'older' ? 0 : el.scrollHeight;
    await frame();
    const top = el.getBoundingClientRect().top;
    const anchor = [...el.querySelectorAll('[data-message-id]')].find(row => row.getBoundingClientRect().bottom >= top + 1);
    if (!anchor || anchor.getBoundingClientRect().top >= top + el.clientHeight) throw Error('Empty viewport at edge');
    const id = anchor.dataset.messageId;
    const offset = anchor.getBoundingClientRect().top - top;
    const before = el.study?.loads;
    while (component.canonical.olderId !== first || component.canonical.newerId !== last ||
            el.study?.loading || !el.querySelector('[data-message-id="' + id + '"]')) {
        await frame();
        if (performance.now() - start > 30000) {
            throw Error(JSON.stringify({ side, first, last, id, actual: [component.canonical.olderId, component.canonical.newerId],
                top: el.scrollTop, before, loads: el.study?.loads, count: el.study?.mounted.size }));
        }
    }
    // Wait for paint and the stock two-frame scroll restore as well.
    for (let i = 0; i < 3; i++) await frame();
    const node = el.querySelector('[data-message-id="' + id + '"]');
    const drift = node.getBoundingClientRect().top - el.getBoundingClientRect().top - offset;
    const ms = performance.now() - start;
    const keys = Object.values(component.canonical.loadedMessages).flat();
    const ids = [...el.querySelectorAll('[data-message-id]')].map(row => Number(row.dataset.messageId));
    if (keys.length !== last - first + 1 || keys.some((key, index) => key !== first + index) ||
        ids.some((key, index) => key !== ids[0] + index || key < first || key > last)) throw Error('Discontinuous history');
    if (el.study && (el.study.html.size !== keys.length || el.study.heights.size > keys.length ||
        el.study.mounted.size !== ids.length)) throw Error('The cache no longer matches the server window');
    if (el.study) {
        let day;
        for (const date of el.querySelectorAll('[data-wirechat-local-date-separator]')) {
            const current = date.dataset.wirechatLocalDate.slice(0, 10);
            if (day && (date.style.display !== 'none') !== (day !== current)) throw Error('Incorrect date boundary');
            day = current;
        }
    }
    return { side, first, last, id: Number(id), drift, ms: +ms.toFixed(2), retained: keys.length,
        delivered: el.study?.delivered ?? ids.length, mounted: ids.length };
}

async function motion(el) {
    const frame = () => new Promise(requestAnimationFrame);
    el.scrollTop = Math.round((el.scrollHeight - el.clientHeight) / 2);
    for (let i = 0; i < 5; i++) await frame();
    let previous = await frame();
    const intervals = [];
    let blank = 0, min = Infinity, max = 0;
    // The same distances on every configuration. Slow reading, a fast fling,
    // a reversal and a return to the middle, without requesting another page.
    for (const [steps, delta] of [[10, -70], [10, 70], [6, 235], [12, -235], [6, 235], [8, 24], [8, -24]]) {
        for (let i = 0; i < steps; i++) {
            el.scrollTop = Math.max(50, Math.min(el.scrollHeight - el.clientHeight - 50, el.scrollTop + delta));
            const now = await frame();
            intervals.push(+(now - previous).toFixed(2));
            previous = now;
            const rows = el.querySelectorAll('[data-message-id]');
            min = Math.min(min, rows.length);
            max = Math.max(max, rows.length);
            const top = el.getBoundingClientRect().top;
            if (!rows.length || rows[0].getBoundingClientRect().top > top + 80 ||
                rows[rows.length - 1].getBoundingClientRect().bottom < top + el.clientHeight - 80) blank++;
        }
    }
    return { min, max, blank, intervals };
}

async function resize(el, cycles) {
    const frame = () => new Promise(requestAnimationFrame);
    const wait = async () => { for (let i = 0; i < 5; i++) await frame(); };
    const position = row => row.getBoundingClientRect().top - el.getBoundingClientRect().top;
    // This is intentionally later than the 900 ms prepend stabilization.
    await new Promise(resolve => setTimeout(resolve, 1050));
    const rows = [...el.querySelectorAll('[data-message-id]')];
    const anchor = rows.find(row => position(row) + row.getBoundingClientRect().height >= 1);
    const above = rows[rows.indexOf(anchor) - 2];
    if (!above) throw Error('No overscan above anchor');
    const offset = position(anchor);
    const original = above.getBoundingClientRect().height;
    const image = new Image();
    image.style.cssText = 'display:block;width:24px;flex:none;height:auto';
    above.appendChild(image);
    image.src = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="' +
        Math.ceil(original + 137) + '"></svg>');
    await image.decode();
    await wait();
    const added = above.getBoundingClientRect().height - original;
    const grow = position(anchor) - offset;
    image.remove();
    await wait();
    const shrink = position(anchor) - offset;
    const width = el.clientWidth;
    const old = el.style.width;
    const largest = (a, b) => Math.abs(a) > Math.abs(b) ? a : b;
    let small, wrap = 0, restore = 0;
    for (let i = 0; i < cycles; i++) {
        el.style.width = Math.round(width * 0.7) + 'px';
        await wait();
        small = el.clientWidth;
        wrap = largest(wrap, position(anchor) - offset);
        el.style.width = old;
        await wait();
        restore = largest(restore, position(anchor) - offset);
        if (!anchor.isConnected || small >= width || added < 100) throw Error('Resize probe did not change layout');
    }
    return { added, width, small, grow, shrink, wrap, restore };
}

async function memory(cdp, body) {
    if (!cdp) return;
    await cdp.send('HeapProfiler.collectGarbage');
    const { usedSize, embedderHeapUsedSize } = await cdp.send('Runtime.getHeapUsage');
    const { nodes, jsEventListeners } = await cdp.send('Memory.getDOMCounters');
    return { heap: usedSize, embedder: embedderHeapUsedSize, nodes, listeners: jsEventListeners,
        ...await body.evaluate(el => ({ elements: el.querySelectorAll('*').length,
            mounted: el.querySelectorAll('[data-message-id]').length })) };
}

async function jump(el, target) {
    const component = el.closest('[wire\\:id]').__livewire;
    await component.$wire.jumpToMessage(target);
    for (let i = 0; i < 6; i++) await new Promise(requestAnimationFrame);
    const row = el.querySelector('[data-message-id="' + target + '"]');
    if (!row) throw Error('Jump target missing');
    const box = row.getBoundingClientRect();
    const drift = box.top + box.height / 2 - el.getBoundingClientRect().top - el.clientHeight / 2;
    if (Math.abs(drift) > 2) throw Error('Jump drift ' + drift);
    return { first: component.canonical.olderId, last: component.canonical.newerId };
}

export async function exercise(fixture, spec, { surface = 'page', check = false, cycles = 3, walk, height = 720, repeats = 1 } = {}) {
    const { mode, chunk, limit, budget } = spec;
    const { size, first, last } = fixture.seed.study;
    assert.equal(last - first + 1, size);
    const page = await signIn(fixture, 1280, height);
    page.setDefaultTimeout(90000);
    try {
        if (mode !== 'shipping') await page.setExtraHTTPHeaders({ 'X-Wirechat-Study': [chunk, limit, mode].join('-') });
        if (budget) {
            await page.addInitScript(value => { window.historyBudget = value; }, budget);
            await page.addInitScript({ path: 'scripts/history/viewport.js' });
        }
        const widget = surface === 'widget';
        await page.goto(fixture.base + (widget ? '/rendering/widgets' : '/test'));
        const scope = widget ? page.locator('#narrow') : page;
        await open(scope, 'History study');
        const body = history(scope);
        if (budget) await body.locator('[data-key]').first().waitFor();
        assert.ok(await body.evaluate(settle) > 0, 'Initial page should scroll');
        await composer(scope).fill(draft);
        const info = await body.evaluate(el => {
            const state = el.closest('[wire\\:id]').__livewire.canonical;
            return [state.chunk, state.historyLimit ?? 50, state.pagePatch ?? false, !!el.study, state.olderId, state.newerId];
        });
        assert.deepEqual(info, [chunk, limit, mode === 'patch', !!budget, last - chunk + 1, last]);
        let low = last - chunk + 1, high = last;
        const step = async side => {
            if (side === 'older') {
                low = Math.max(first, low - chunk);
                high = Math.min(high, low + limit - 1);
            } else {
                high = Math.min(last, high + chunk);
                low = Math.max(low, high - limit + 1);
            }
            const result = await body.evaluate(turn, { side, first: low, last: high });
            assert.deepEqual(fixture.errors, [], 'Browser error during history load');
            assert.ok(Math.abs(result.drift) <= 2, JSON.stringify(result));
            assert.ok(result.mounted > 0 && result.mounted <= (typeof budget === 'string' ? 50 : budget || limit));
            assert.equal(result.delivered, Math.min(result.retained, mode === 'patch' ? chunk + 4 : limit));
            return result;
        };
        const cdp = check ? null : await page.context().newCDPSession(page);
        if (walk) {
            await walk({ step, sample: () => memory(cdp, body), size, last });
            assert.deepEqual([low, high], [last - limit + 1, last]);
            assert.equal(await composer(scope).inputValue(), draft);
            return;
        }
        // Fill the window, evict at least one key, then walk the same page
        // in both directions. Every measured pair restores the starting IDs.
        while (high === last) await step('older');
        const initial = [low, high];
        const baseline = await memory(cdp, body);
        const pages = [];
        for (let i = 0; i < cycles; i++) {
            pages.push(await step('older'), await step('newer'));
            assert.deepEqual([low, high], initial);
        }
        const after = await memory(cdp, body);
        const drag = await body.evaluate(motion);
        for (let i = 1; i < repeats; i++) {
            const more = await body.evaluate(motion);
            drag.min = Math.min(drag.min, more.min);
            drag.max = Math.max(drag.max, more.max);
            drag.blank += more.blank;
            drag.intervals.push(...more.intervals);
        }
        assert.equal(drag.blank, 0, JSON.stringify(drag));
        const reflow = await body.evaluate(resize, check ? 5 : 1);
        if (budget) for (const name of ['grow', 'shrink', 'wrap', 'restore']) {
            assert.ok(Math.abs(reflow[name]) <= 2, JSON.stringify(reflow));
        }
        const final = await memory(cdp, body);
        if (check) {
            // An ID still in the server window but outside the DOM, then an
            // evicted ID. Refill both directions after replacing the window.
            assert.equal(await body.locator('[data-message-id="' + (low + 6) + '"]').count(), 0);
            await body.evaluate(jump, low + 6);
            const target = first + Math.floor(size / 2);
            const range = await body.evaluate(jump, target);
            assert.deepEqual(range, { first: target - chunk, last: target + chunk });
            assert.equal(await body.evaluate((el, target) =>
                el.querySelector('[data-message-id="' + target + '"]').previousElementSibling.style.display, target), 'flex');
            low = range.first;
            high = range.last;
            await step('older');
            await step('newer');
        }
        assert.equal(await composer(scope).inputValue(), draft);
        if (check && widget) {
            const previous = await body.elementHandle();
            await composer(scope).press('Escape');
            await body.waitFor({ state: 'detached' });
            assert.equal(await previous.evaluate(el => !!el.study), false, 'Viewport was not disposed');
            await previous.dispose();
            await open(scope, 'History study');
            await body.locator('[data-key]').first().waitFor();
            await body.evaluate(settle);
            assert.equal(await body.evaluate(el => el.study.loads), 0);
            assert.equal(await body.evaluate(el => el.study.keys.length), chunk);
        }
        return { size, surface, ...spec, baseline, pages, after, drag, reflow, final };
    } finally {
        await page.context().close();
    }
}
