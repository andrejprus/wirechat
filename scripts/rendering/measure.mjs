import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';

// Keep only sizes and method names. Livewire payloads include signed state, draft text and CSRF tokens.
export async function describe(request) {
    const response = await request.response();
    assert.ok(response?.ok(), 'A measured POST failed');
    const body = await response.body(); // Decoded HTTP body. Header bytes are excluded in both directions.
    // Chromium omits the multipart body from Playwright's request.sizes().
    // The loopback server receives a Content-Length for every measured POST.
    const requestBodySize = Number(await request.headerValue('content-length'));
    assert.ok(body.length > 0 && requestBodySize > 0, 'Missing HTTP body size');
    const result = {
        requestBytes: requestBodySize, responseBytes: body.length, components: 0, calls: [],
        rootCount: 0, rootBytes: 0, fragmentCount: 0, fragmentBytes: 0,
    };
    if (!request.headers()['content-type']?.includes('application/json')) {
        assert.match(request.headers()['content-type'], /^multipart\/form-data/);
        result.multipartRequestBytes = requestBodySize;
        result.calls.push('upload');
        return result;
    }
    assert.equal(request.postDataBuffer().length, requestBodySize);
    const { components } = JSON.parse(body);
    const sent = request.postDataJSON().components;
    assert.ok(sent.length, 'Expected a Livewire request');
    assert.equal(components.length, sent.length);
    result.components = sent.length;
    for (const { calls, updates } of sent) {
        result.calls.push(...calls.map(c => c.method), ...Object.keys(updates).map(key => 'update.' + key));
    }
    for (const { effects } of components) {
        if (typeof effects.html === 'string') {
            result.rootCount++;
            result.rootBytes += Buffer.byteLength(effects.html);
        }
        if ('islandFragments' in effects) assert.ok(Array.isArray(effects.islandFragments));
        for (const fragment of effects.islandFragments ?? []) {
            assert.equal(typeof fragment, 'string', 'Unexpected Livewire fragment schema');
            result.fragmentCount++;
            result.fragmentBytes += Buffer.byteLength(fragment);
        }
    }
    return result;
}

const expectedCalls = {
    reply_select: ['setReply'], reply_change: ['setReply'], reply_cancel: ['removeReply'],
    upload: ['_startUpload', 'upload', '_finishUpload'], remove_upload: ['_removeUpload'],
    reaction_add: ['reactToMessage'], reaction_remove: ['reactToMessage'],
    load_older: ['loadOlder'], search: ['$commit'], clear_search: ['$commit'],
};

export function checkMeasurements(results, partial) {
    assert.deepEqual(Object.keys(results), Object.keys(expectedCalls));
    for (const [action, expected] of Object.entries(expectedCalls)) {
        const { requests, calls, dom, rootBytes, fragmentBytes, rootCount, fragmentCount } = results[action];
        assert.equal(requests, expected.length, action + ' POST count');
        assert.deepEqual(calls.filter(call => !call.startsWith('update.')), expected, action + ' methods');
        if (action.endsWith('search')) {
            assert.ok(calls.includes('update.search'));
            if (partial) {
                assert.equal(rootCount, 0, 'Search redrew the header');
                assert.equal(fragmentCount, 1, 'Expected one results fragment');
            }
        }
        if (action === 'upload') assert.ok(results.upload.multipartRequestBytes > 0);
        assert.ok(rootBytes + fragmentBytes > 0, action + ' must render a visible result');
        if (action.startsWith('reply') || action.includes('upload')) {
            assert.equal(dom.afterTop, dom.beforeTop, action + ' moved history');
            assert.equal(dom.rowsBefore, dom.rowsAfter);
            if (partial) {
                assert.equal(rootCount, 0, action + ' rendered the whole chat');
                assert.equal(fragmentCount, 1, action + ' expected a single fragment');
                assert.equal(dom.childList + dom.characterData, 0, action + ' mutated history content');
                if (action.startsWith('reply')) assert.ok(dom.composerFocused, action + ' lost composer focus');
            }
        }
    }
    // Positive control for the MutationObserver used by the partial-render checks.
    assert.ok(results.load_older.dom.childList > 0);
    assert.equal(results.load_older.dom.rowsAfter - results.load_older.dom.rowsBefore, 10);
    assert.equal(results.search.dom.childList + results.clear_search.dom.childList, 0);
}

function observe() {
    const history = document.querySelector('[x-ref=main-chat-body]');
    const input = document.querySelector('textarea[x-ref=body]');
    const rows = [...history.querySelectorAll('[data-message-id]')];
    const draft = input.value;
    const beforeTop = history.scrollTop;
    const stats = { childList: 0, attributes: 0, characterData: 0 };
    const observer = new MutationObserver(records => {
        for (const r of records) stats[r.type]++;
    });
    observer.observe(history, { subtree: true, childList: true, attributes: true, characterData: true });
    window.endMeasurement = () => {
        observer.disconnect();
        delete window.endMeasurement;
        const current = document.querySelector('textarea[x-ref=body]');
        const container = document.querySelector('[x-ref=main-chat-body]');
        return {
            ...stats, historyKept: history === container, inputKept: input === current,
            rowsBefore: rows.length, rowsAfter: container.querySelectorAll('[data-message-id]').length,
            rowsKept: rows.filter(row => row.isConnected).length,
            draftKept: current.value === draft, composerFocused: document.activeElement === current,
            beforeTop, afterTop: container.scrollTop,
        };
    };
}

export function meter(page) {
    const results = {};
    let active;
    const pending = new Set();
    page.on('request', request => {
        if (request.method() !== 'POST') return;
        pending.add(request);
        active?.push(request);
    });
    page.on('requestfinished', request => pending.delete(request));
    page.on('requestfailed', request => pending.delete(request));

    // The operation waits on its own visible result. Leave time for Livewire's
    // batched event handlers and animation frames to issue any follow-up POST.
    async function settle() {
        for (let i = 0; i < 50; i++) {
            await delay(100);
            if (!pending.size) return;
        }
        throw new Error('Pending requests after action');
    }

    async function measure(name, operation) {
        await settle();
        await page.evaluate(observe);
        active = [];
        await operation();
        await settle();
        const dom = await page.evaluate(() => window.endMeasurement());
        const requests = await Promise.all(active.map(describe));
        active = undefined;
        const totals = { requests: requests.length, calls: requests.flatMap(r => r.calls) };
        for (const key of ['requestBytes', 'responseBytes', 'components', 'rootCount', 'rootBytes', 'fragmentCount', 'fragmentBytes']) {
            totals[key] = requests.reduce((sum, item) => sum + item[key], 0);
        }
        const upload = requests.find(r => r.multipartRequestBytes);
        if (upload) totals.multipartRequestBytes = upload.multipartRequestBytes;
        console.log(name, 'POST', totals.requests, 'root', totals.rootBytes, 'fragments', totals.fragmentBytes,
            'history mutations', dom.childList, dom.characterData, dom.attributes);
        assert.ok(totals.requests, 'No request measured for ' + name);
        assert.ok(dom.draftKept && dom.historyKept && dom.inputKept, 'Composer/history replaced during ' + name);
        assert.equal(dom.rowsKept, dom.rowsBefore);
        results[name] = { ...totals, dom };
    }
    return { results, measure, settle };
}
