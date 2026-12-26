// The fixture uses a real application login, isolated Blade cache and an override of the synthetic probe.
import assert from 'node:assert/strict';
import { writeFileSync } from 'node:fs';
import { signIn, withFixture } from './rendering/fixture.mjs';
import { describe } from './rendering/measure.mjs';
import { cancelReply, open, peer, row } from './rendering/chat.mjs';

const update = request => request.method() === 'POST' && 'x-livewire' in request.headers();
const frame = page => page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(() => resolve()))));

async function probe(page, fixture) {
    const requests = [];
    page.on('request', request => { if (update(request)) requests.push(request); });
    const results = {};
    async function observe(name, action, verify, target, fragments = 1, mode = 'morph') {
        const previous = requests.length;
        const start = performance.now();
        await action();
        await verify();
        await frame(page);
        const duration = Math.round(performance.now() - start);
        assert.equal(requests.length, previous + 1, name + ' expected a single POST');
        const request = requests.at(-1);
        const [component] = request.postDataJSON().components;
        const island = component.calls[0].metadata?.island;
        const stats = await describe(request);
        console.log(name, stats.calls.join(','), island?.name ?? 'root', stats.rootBytes, stats.fragmentBytes);
        assert.equal(island?.name ?? null, target, name + ' sent incorrect metadata');
        assert.equal(stats.fragmentCount, fragments, name);
        assert.equal(stats.rootCount, target ? 0 : 1, name);
        if (target) assert.equal(island.mode, mode, name + ' rendering mode');
        results[name] = { ...stats, duration, target, mode: island?.mode ?? null };
    }

    const click = selector => () => page.locator(selector).click();
    const text = value => () => page.getByText(value, { exact: true }).waitFor();
    let document;
    await observe('deferred', async () => {
        document = await page.goto(fixture.base + '/rendering/islands');
    }, () => page.locator('#deferred').waitFor(), 'deferred');
    const html = await document.text();
    assert.ok(html.includes('Loading lazy') && html.includes('Loading deferred') && html.includes('Waiting'));
    assert.equal(await page.locator('#lazy,#skipped').count(), 0);
    results.document = {
        responseBytes: Buffer.byteLength(html),
        serverWait: await page.evaluate(() => {
            const nav = performance.getEntriesByType('navigation')[0];
            return Math.round(nav.responseStart - nav.requestStart);
        }),
    };
    await observe('lazy', () => page.locator('#hidden').evaluate(e => { e.hidden = false; }),
        text('Late 0'), 'lazy');
    await page.locator('#hidden').evaluate(e => { e.hidden = true; });
    await frame(page);
    await page.locator('#hidden').evaluate(e => { e.hidden = false; });
    await frame(page);
    assert.equal(requests.length, 2);
    await observe('skip', click('#activate'), () => page.locator('#skipped').waitFor(), 'skipped');
    await observe('linked', click('#linked'), () => page.locator('#summary').filter({ hasText: '#1' }).waitFor(), 'linked', 2);
    assert.equal(await page.locator('#detail').innerText(), 'initial #1');
    assert.equal(await page.locator('#always').innerText(), '0');
    await observe('parent', click('#whole'), text('Parent 2'), null, 0);
    assert.equal(await page.locator('#always').innerText(), '2');
    assert.equal(await page.locator('#detail').innerText(), 'initial #1');
    await observe('outer', click('#outer'), text('Outer 3'), 'outer');
    assert.equal(await page.locator('#follows').innerText(), '3');
    assert.equal(await page.locator('#inner').innerText(), 'Inner 0');
    await observe('inner', click('#inner'), text('Inner 4'), 'inner');
    await observe('explicit', click('#explicit'), text('Included 5 directive isolated'), 'included');
    for (const [id, mode, expected] of [['append', 'append', ['0','6']], ['prepend', 'prepend', ['7','0','6']], ['alpine', 'prepend', ['8','7','0','6']]]) {
        await observe(id, click('#' + id), text(expected[mode === 'append' ? 1 : 0]), 'delta', 1, mode);
        assert.deepEqual(await page.locator('#delta li').allTextContents(), expected);
    }
    const input = page.getByLabel('Draft');
    await observe('model', () => input.fill('x'), text('Editor 8 x shared-8 isolated'), 'editor');
    assert.equal(await input.evaluate(el => document.activeElement === el), true);
    await observe('invalid', () => page.getByText('Save', { exact: true }).click(),
        () => page.getByRole('alert').waitFor(), 'editor');
    await observe('external', () => page.locator('#external').fill('outside'),
        text('Editor 8 outside shared-8 isolated'), 'editor');
    await observe('save', () => page.getByText('Save', { exact: true }).click(), text('Editor 9 outside shared-9 isolated'), 'editor');
    assert.equal(await page.getByRole('alert').count(), 0);
    await observe('event', () => page.evaluate(() => window.Livewire.dispatch('probe-refresh')), text('Parent 10'), null, 0);
    assert.equal(await page.locator('#always').innerText(), '10');
    assert.equal(await page.locator('#inner').innerText(), 'Inner 4');
    return results;
}

async function cache(page, fixture) {
    await page.goto(fixture.base + '/test');
    await open(page);
    const results = [];
    for (const [operation, select] of [['view:clear', true], ['warm', false], ['view:cache', true], ['warm', false]]) {
        const state = operation === 'warm' ? {} : fixture.fixtureCommand(operation);
        if (operation === 'view:clear') assert.equal(state.compiled, 0);
        if (operation === 'view:cache') assert.ok(state.compiled > 0);
        const [reply] = await Promise.all([page.waitForRequest(update), select ?
            row(page, 49).locator('[dusk=reply_to_message_icon]').click() : cancelReply(page).click()]);
        await cancelReply(page).waitFor({ state: select ? 'visible' : 'detached' });
        const search = page.locator('#chats-search-field');
        const [result] = await Promise.all([page.waitForRequest(update), search.fill(select ? 'Carol' : '')]);
        await peer(page, 'Bob Brown').waitFor({ state: select ? 'detached' : 'visible' });
        const entries = await Promise.all([describe(reply), describe(result)]);
        for (const entry of entries) {
            assert.equal(entry.rootCount, 0, operation + ' ' + entry.calls.join(','));
            assert.equal(entry.fragmentCount, 1, operation + ' ' + entry.calls.join(','));
        }
        console.log(operation, entries.map(e => e.fragmentBytes));
        results.push({ operation, ...state, entries });
    }
    return results;
}

const report = await withFixture(async fixture => {
    const page = await signIn(fixture);
    try {
        const probes = await probe(page, fixture);
        return { browser: fixture.browser.version(), probes, cache: await cache(page, fixture) };
    } finally {
        if (fixture.errors.length) console.error(fixture.errors);
    }
});
if (process.env.WIRECHAT_ISLAND_BROWSER_OUT) writeFileSync(process.env.WIRECHAT_ISLAND_BROWSER_OUT, JSON.stringify(report, null, 2) + '\n');
console.log('Island browser and isolated cache checks passed');
