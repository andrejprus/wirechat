// Exercise the real Livewire JS scheduler. Hold a completed loopback response,
// without editing request metadata, JSON, snapshots, markers or method returns.
import assert from 'node:assert/strict';
import { writeFileSync } from 'node:fs';
import { setTimeout as delay } from 'node:timers/promises';
import { cancelReply, composer, file, history, message, open, peer, ready, row } from './rendering/chat.mjs';
import { signIn, withFixture } from './rendering/fixture.mjs';

const results = [];
const calls = request => request.method() === 'POST' && 'x-livewire' in request.headers()
    ? request.postDataJSON().components.flatMap(c => c.calls) : [];
const callName = call => call.metadata?.island ? 'island.' + call.metadata.island.name : call.method;
const frame = page => page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(() => resolve()))));
const invoke = (locator, method, ...args) => locator.evaluate((el, [method, ...args]) => {
    const id = el.closest('[wire\\:id]').getAttribute('wire:id');
    void window.Livewire.find(id)[method](...args);
}, [method, ...args]);

async function overlap(page, label, [first, start], [second, follow], independent = false) {
    const held = Promise.withResolvers();
    const release = Promise.withResolvers();
    const order = [];
    let blocked = false;
    const intercept = async route => {
        if (blocked || !calls(route.request()).some(c => callName(c) === first)) return route.continue();
        blocked = true;
        try {
            const response = await route.fetch();
            assert.ok(response.ok(), 'Could not hold ' + first + ' ' + response.status());
            held.resolve();
            await release.promise;
            await route.fulfill({ response });
        } catch (error) {
            held.reject(error);
            throw error;
        }
    };
    const seen = request => {
        for (const call of calls(request)) {
            if ([first, second].includes(callName(call))) order.push(callName(call));
        }
    };
    await page.route('**/*', intercept);
    page.on('request', seen);
    const received = method => page.waitForResponse(r => calls(r.request()).some(c => callName(c) === method));
    try {
        const firstResponse = received(first);
        await start();
        await Promise.race([held.promise, firstResponse.then(() => { throw new Error('Did not intercept ' + first); })]);
        const secondResponse = received(second);
        await follow();
        if (independent) {
            await (await secondResponse).finished();
            await frame(page);
        } else {
            // Longer than the search debounce. Scope-matched actions must still be queued.
            await delay(460);
        }
        const sendsBeforeRelease = order.length;
        release.resolve();
        const responses = await Promise.all([firstResponse, secondResponse]);
        await Promise.all(responses.map(r => r.finished()));
        await frame(page);
        assert.equal(sendsBeforeRelease, independent ? 2 : 1, label + ' scheduling');
        assert.deepEqual(order, [first, second], label + ' unexpected duplicate');
        console.log(label, order.join(' then '), independent ? 'second completed first' : 'queued');
        results.push({ label, order, sendsBeforeRelease, secondCompletedFirst: independent });
    } finally {
        release.resolve();
        page.off('request', seen);
        await page.unroute('**/*', intercept);
    }
}

async function chatRaces(page, fixture) {
    await open(page);
    const input = composer(page);
    const body = history(page);
    const chat = (method, ...args) => [method, () => invoke(body, method, ...args)];
    const incoming = label => ['appendNewMessage', () => invoke(body, 'appendNewMessage', {
        message: { id: fixture.fixtureCommand('incoming', label), conversation_id: fixture.seed.conversation },
    })];
    const draft = 'Concurrent draft';
    await input.fill(draft);
    const check = async label => {
        await message(page, 'Peer event ' + label).waitFor();
        const ids = await body.locator('[data-message-id]').evaluateAll(nodes => nodes.map(n => Number(n.dataset.messageId)));
        assert.deepEqual(ids, [...new Set(ids)].sort((a, b) => a - b));
        assert.equal(await input.inputValue(), draft);
    };
    await overlap(page, 'A1', chat('loadOlder'), incoming('A1'));
    await check('A1');
    await row(page, 31).waitFor();
    await overlap(page, 'A2', incoming('A2'), chat('loadOlder'));
    await check('A2');
    await row(page, 21).waitFor();

    const send = label => ['sendMessage', async () => {
        await input.fill('Single send ' + label);
        await input.press('Enter');
    }];
    for (const label of ['B1', 'B2']) {
        const sync = chat('resyncConversation');
        const submit = send(label);
        await overlap(page, label, ...label === 'B1' ? [submit, sync] : [sync, submit]);
        const sent = message(page, 'Single send ' + label);
        await sent.waitFor();
        assert.equal(await sent.count(), 1);
        assert.equal(await input.inputValue(), '');
    }

    await input.fill(draft);
    const upload = ['_finishUpload', () => page.locator('[dusk=file-upload-input]').setInputFiles(file)];
    await overlap(page, 'E1', upload, incoming('E1'));
    await check('E1');
    const remove = page.getByRole('button', { name: 'Remove ' + file.name });
    await remove.waitFor();
    await overlap(page, 'E2', incoming('E2'), ['_removeUpload', () => remove.click()]);
    await remove.waitFor({ state: 'detached' });
    await check('E2');

    const target = row(page, 49);
    const start = ['startEditingMessage', async () => {
        await target.locator('[dusk=message_actions_dropdown]').click();
        await target.locator('[dusk=edit_message_button]').click();
    }];
    const editor = page.locator('[dusk=edit_message_form] textarea');
    await overlap(page, 'C1', ['refreshChangedMessage', () => {
        assert.equal(fixture.fixtureCommand('remote-edit'), true);
        return invoke(body, 'refreshChangedMessage', { message: { id: fixture.seed.messages[49], conversation_id: fixture.seed.conversation } });
    }], start);
    await editor.waitFor();
    assert.match(await editor.inputValue(), /Changed by another client/);
    await editor.fill('Local editing text');
    await incoming('C2')[1]();
    await check('C2');
    assert.equal(await editor.inputValue(), 'Local editing text');
    await editor.press('Escape');
    await editor.waitFor({ state: 'detached' });
    await overlap(page, 'C2', start, ['removeDeletedMessage', () => {
        assert.equal(fixture.fixtureCommand('remote-delete'), true);
        return invoke(body, 'removeDeletedMessage', { message: { id: fixture.seed.messages[49], conversation_id: fixture.seed.conversation } });
    }]);
    await target.waitFor({ state: 'detached' });
    assert.equal(await editor.count(), 0);
    assert.equal(await input.inputValue(), draft);

    const search = page.locator('#chats-search-field');
    const change = term => ['$commit', () => search.fill(term)];
    const reorder = label => ['refreshComponent', () => {
        fixture.fixtureCommand('incoming', label);
        return invoke(search, 'refreshComponent', { is_request: false });
    }];
    await overlap(page, 'F1', change('Carol'), reorder('F1'));
    await peer(page, 'Bob Brown').waitFor({ state: 'detached' });
    await peer(page, 'Carol Clark').waitFor();
    assert.equal(await search.inputValue(), 'Carol');
    await overlap(page, 'F2', reorder('F2'), change('Bo'));
    await peer(page, 'Bob Brown').locator('[dusk=messagePreviewBody]').filter({ hasText: 'Peer event F2' }).waitFor();
    await peer(page, 'Carol Clark').waitFor({ state: 'detached' });
    assert.equal(await search.inputValue(), 'Bo');
    await search.clear();
    await peer(page, 'Carol Clark').waitFor();
    assert.equal(await input.inputValue(), draft);
}

async function draftWhileSending(page, fixture) {
    await page.goto(fixture.base + '/test');
    await open(page);
    const input = composer(page);
    await input.fill('Only the first message');
    await overlap(page, 'B3', ['sendMessage', () => input.press('Enter')], ['resyncConversation', async () => {
        await input.fill('Next draft');
        await input.evaluate(el => el.setSelectionRange(2, 6));
        await input.press('Enter');
        await invoke(history(page), 'resyncConversation');
    }]);
    await message(page, 'Only the first message').waitFor();
    assert.equal(await message(page, 'Next draft').count(), 0);
    assert.equal(await input.inputValue(), 'Next draft');
    assert.deepEqual(await input.evaluate(el => [el.selectionStart, el.selectionEnd, document.activeElement === el]), [2, 6, true]);
}

async function widgetRaces(page, fixture) {
    await page.goto(fixture.base + '/rendering/widgets');
    const host = page.locator('#wide');
    const widget = host.locator('[data-wc-widget]');
    const id = name => peer(host, name).evaluate(el => el.closest('[id^=conversation-]').id.slice('conversation-'.length));
    const show = async name => {
        const conversation = await id(name);
        return ['openChatWidget', () => invoke(widget, 'openChatWidget', conversation)];
    };
    const bob = await show('Bob Brown');
    const carol = await show('Carol Clark');
    const close = ['closeChatWidget', () => invoke(widget, 'closeChatWidget')];
    const empty = host.locator('[dusk=widget-empty-state]');
    await overlap(page, 'H1', bob, close);
    await empty.waitFor();
    assert.equal(await composer(host).count(), 0);
    await open(host);
    const reply = ['setReply', () => history(host).locator('[data-message-id] [dusk=reply_to_message_icon]').last().click()];
    await overlap(page, 'D1', reply, carol, true);
    await ready(host, 'Carol Clark');
    assert.equal(await cancelReply(host).count(), 0);
    await open(host);
    await overlap(page, 'D2', carol, reply, true);
    await ready(host, 'Carol Clark');
    assert.equal(await cancelReply(host).count(), 0);
    await overlap(page, 'H2', close, bob);
    await ready(host, 'Bob Brown');
    assert.equal(await composer(host).count(), 1);
    assert.equal(await composer(host).inputValue(), '');
}

async function panelRaces(page, fixture) {
    const group = String(fixture.fixtureCommand('group'));
    await page.goto(fixture.base + '/rendering/panels/' + group);
    const more = page.locator('#members [dusk=loadMoreButton]');
    const rows = page.locator('#members li[wire\\:key]');
    const actions = page.locator('#members [wire\\:target=removeFromGroup]');
    const load = ['loadMore', () => more.click()];
    const refresh = ['$refresh', () => {
        assert.equal(fixture.fixtureCommand('demote', group), true);
        return invoke(page.locator('[x-ref=members]'), '$refresh');
    }];
    for (const label of ['G1', 'G2']) {
        if (label === 'G2') {
            assert.equal(fixture.fixtureCommand('promote', group), true);
            await page.reload();
        }
        await more.waitFor();
        assert.equal(await rows.count(), 10);
        assert.ok(await actions.count() > 0);
        await overlap(page, label, ...label === 'G1' ? [load, refresh] : [refresh, load]);
        assert.equal(await rows.count(), 20);
        assert.equal(await actions.count(), 0);
    }
    const toggle = page.locator('[dusk=settings-notifications-sound-toggle]');
    const toggleSetting = ['toggleNotificationSetting', () => toggle.click()];
    const reread = ['$refresh', () => invoke(toggle, '$refresh')];
    const initial = await toggle.getAttribute('aria-pressed');
    await overlap(page, 'I1', toggleSetting, reread);
    assert.notEqual(await toggle.getAttribute('aria-pressed'), initial);
    assert.ok(await toggle.isEnabled());
    await overlap(page, 'I2', reread, toggleSetting);
    await page.reload();
    assert.equal(await toggle.getAttribute('aria-pressed'), initial);
    await page.goto(fixture.base + '/test');
    const list = page.locator('[x-ref=chatList]');
    const count = () => list.locator('[id^=conversation-]').count();
    await list.waitFor();
    assert.equal(await count(), 10);
    for (const expected of [20, 25]) {
        await list.evaluate(el => { window.currentList = el; el.scrollTop = el.scrollHeight; });
        await page.waitForFunction(n => document.querySelectorAll('[x-ref=chatList] [id^=conversation-]').length >= n, expected);
        assert.equal(await count(), expected);
        assert.ok(await list.evaluate(el => el === window.currentList && el.scrollTop > 0));
    }
    assert.equal(await list.locator('[dusk=loadMoreButton]').count(), 0);
    console.log('Conversation cursor, retained list and final page passed');

    fixture.fixtureCommand('activate', group);
    await page.goto(fixture.base + '/rendering/widgets');
    const host = page.locator('#wide');
    await open(host, 'Rendering team');
    await message(host, 'Members only').waitFor();
    await composer(host).fill('Unsaved group draft');
    await history(host).locator('[dusk=reply_to_message_icon]').first().click();
    await cancelReply(host).waitFor();
    assert.equal(fixture.fixtureCommand('restrict', group), true);
    await cancelReply(host).click();
    await composer(host).waitFor({ state: 'detached' });
    assert.equal(await history(host).locator('[dusk=reply_to_message_icon]').count(), 0);
    assert.equal(await cancelReply(host).count(), 0);
    assert.equal(fixture.fixtureCommand('permit', group), true);
    await invoke(history(host), 'resyncConversation');
    await composer(host).waitFor();
    assert.equal(await composer(host).inputValue(), 'Unsaved group draft');
    await history(host).locator('[dusk=reply_to_message_icon]').first().click();
    await cancelReply(host).waitFor();
    await composer(host).press('Enter');
    await message(host, 'Unsaved group draft').waitFor();
    await cancelReply(host).waitFor({ state: 'detached' });
    await history(host).locator('[dusk=reply_to_message_icon]').first().click();
    await cancelReply(host).waitFor();
    console.log('Posting restriction removed controls. Restored permission preserved a draft and allowed one reply');
    fixture.fixtureCommand('revoke', group);
    await invoke(history(host), 'resyncConversation');
    await host.locator('[dusk=widget-empty-state]').waitFor();
    await peer(host, 'Rendering team').waitFor({ state: 'detached' });
    assert.equal(await host.getByText('Members only').count(), 0);
    assert.equal(await cancelReply(host).count(), 0);
    console.log('Stale membership removed the mounted chat, reply and list row');
}

// Negative control. Two names permit parallel writes to the same snapshot.
async function independentIslands(page, fixture) {
    const advance = (name, by) => ['island.' + name, () => page.locator('#probe').evaluate((el, [name, by]) => {
        void window.Livewire.find(el.getAttribute('wire:id')).$island(name).advance(by);
    }, [name, by])];
    for (const [label, a, b] of [['control1', 'linked', 'always'], ['control2', 'always', 'linked']]) {
        await page.goto(fixture.base + '/rendering/islands');
        await page.locator('#deferred').waitFor();
        await overlap(page, label, advance(a, 1), advance(b, 10), true);
        const revision = await page.locator('#probe').evaluate(el => window.Livewire.find(el.getAttribute('wire:id')).revision);
        results.at(-1).revision = revision;
        // The regions show two independently computed values. Neither could include the other write.
        assert.equal(await page.locator('#always').innerText(), a === 'always' ? '1' : '10');
        assert.equal(await page.locator('#summary').innerText(), 'initial #' + (a === 'linked' ? '1' : '10'));
        assert.notEqual(revision, 11);
    }
}

const report = await withFixture(async fixture => {
    const page = await signIn(fixture, 1400);
    try {
        const parts = { chat: chatRaces, draft: draftWhileSending, widgets: widgetRaces, panels: panelRaces, controls: independentIslands };
        const selected = process.argv.slice(2);
        for (const section of selected.length ? selected : Object.keys(parts)) await parts[section](page, fixture);
        return { browser: fixture.browser.version(), results, errors: fixture.errors, warnings: fixture.warnings };
    } finally {
        if (fixture.errors.length) console.error(fixture.errors);
    }
});
if (process.env.WIRECHAT_ORDER_OUT) writeFileSync(process.env.WIRECHAT_ORDER_OUT, JSON.stringify(report, null, 2) + '\n');
console.log('Rendering order verified');
