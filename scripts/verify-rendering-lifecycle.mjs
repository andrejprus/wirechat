// Chromium exposes listener counts through the DevTools protocol, without replacing application event handlers.
import assert from 'node:assert/strict';
import { writeFileSync } from 'node:fs';
import { setTimeout as delay } from 'node:timers/promises';
import { signIn, withFixture } from './rendering/fixture.mjs';
import { cancelReply, composer, drawer, file, history, message, open, peer, row } from './rendering/chat.mjs';

async function listeners(cdp) {
    const counts = {};
    for (const [label, expression] of Object.entries({
        window: 'window', document: 'document',
        body: "document.querySelector('[x-ref=main-chat-body]')",
        composer: "document.querySelector('textarea[x-ref=body]')",
        file: "document.querySelector('[dusk=file-upload-input]')",
    })) {
        const { result } = await cdp.send('Runtime.evaluate', {expression, objectGroup: 'measure'});
        if (!result.objectId) continue;
        const { listeners } = await cdp.send('DOMDebugger.getEventListeners', {objectId: result.objectId});
        for (const { type } of listeners) {
            if (['window', 'document'].includes(label) &&
                !['online','visibilitychange','keydown','scroll-bottom','scroll-to-message','focus-input-field',
                    'chat-closed','open-chat','openWirechatModal','close-chat','refresh','resize'].includes(type)) continue;
            const key = label + '.' + type;
            counts[key] = (counts[key] ?? 0) + 1;
        }
    }
    await cdp.send('Runtime.releaseObjectGroup', { objectGroup: 'measure' });
    return counts;
}

async function chatCycles(page, cdp) {
    await open(page);
    const input = composer(page);
    await input.fill('Stay here with the draft');
    await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce' });
    await page.evaluate(() => {
        document.documentElement.dir = 'rtl';
        document.documentElement.classList.add('dark');
        window.fixed = ['textarea[x-ref=body]', '[x-ref=main-chat-body]', '[dusk=file-upload-input]', '#chats-search-field']
            .map(selector => document.querySelector(selector));
    });
    const target = row(page, 48);
    const quick = target.locator('[dusk=reply_to_message_icon]');
    const reaction = target.locator('[dusk=message_reactions] [aria-pressed=true]');
    const search = page.locator('#chats-search-field');
    const select = async () => {
        await quick.click();
        await cancelReply(page).waitFor();
        await page.locator('textarea[x-ref=body]:focus').waitFor();
        await cancelReply(page).click();
        await cancelReply(page).waitFor({ state: 'detached' });
        await page.locator('textarea[x-ref=body]:focus').waitFor();
    };
    const react = async () => {
        await target.locator('[dusk=message_actions_dropdown]').click();
        await target.locator('[dusk=message_reaction_picker] button').first().click();
        await reaction.waitFor();
        await reaction.click();
        await reaction.waitFor({ state: 'detached' });
    };
    const upload = async () => {
        await page.locator('[dusk=file-upload-input]').setInputFiles(file);
        const remove = page.getByRole('button', { name: 'Remove ' + file.name });
        await remove.click();
        await remove.waitFor({ state: 'detached' });
    };
    await select();
    await react();
    await upload();
    const before = await listeners(cdp);
    const components = await page.evaluate(() => window.Livewire.all().length);
    const calls = {};
    page.on('request', request => {
        if (request.method() !== 'POST' || !('x-livewire' in request.headers())) return;
        for (const component of request.postDataJSON().components) {
            for (const { method } of component.calls) calls[method] = (calls[method] ?? 0) + 1;
        }
    });
    for (let i = 0; i < 5; i++) {
        await select();
        await react();
        await search.pressSequentially('Carol');
        await peer(page, 'Bob Brown').waitFor({ state: 'detached' });
        assert.deepEqual(await search.evaluate(el => [el.selectionStart, el.selectionEnd, document.activeElement === el]), [5, 5, true]);
        await search.clear();
        await peer(page, 'Bob Brown').waitFor();
        assert.equal(await input.inputValue(), 'Stay here with the draft');
        assert.equal(await history(page).locator('[data-message-id]').count(), 10);
        assert.equal(await page.evaluate(() => window.fixed.every(node => node.isConnected)), true);
    }
    await upload();
    await upload();
    assert.equal(calls.setReply, 5);
    assert.equal(calls.removeReply, 5);
    assert.equal(calls.reactToMessage, 10);
    assert.equal(calls.$commit, 10);
    for (const method of ['_startUpload','_finishUpload','_removeUpload']) assert.equal(calls[method], 2);
    const after = await listeners(cdp);
    assert.deepEqual(after, before);
    assert.equal(await page.evaluate(() => window.Livewire.all().length), components);
    console.log('Stable listeners and identity across ten previews, ten reactions, ten searches and repeated uploads');

    // Keep an unrelated child open while an ordinary root render and a fragment arrive.
    const chat = method => history(page).evaluate((el, method) => {
        const component = window.Livewire.find(el.closest('[wire\\:id]').getAttribute('wire:id'));
        return component[method]();
    }, method);
    await drawer(page, 'Bob Brown', async () => {
        await chat('$refresh');
        await chat('removeReply');
    });
    for (let n = 0; n < 3; n++) {
        await page.locator('[dusk=header] button[aria-expanded]').first().click();
        await page.locator('#open-settings-drawer-button').click();
        await page.locator('[dusk=settings-close]:focus').waitFor();
        const field = page.locator('[dusk=settings-search]');
        await field.fill('sound');
        await page.locator('[dusk=settings-result-sound]').waitFor();
        await chat('$refresh');
        await chat('removeReply');
        assert.equal(await field.inputValue(), 'sound');
        await page.locator('[dusk=settings-search]:focus').waitFor();
        await field.press('Escape');
        await page.locator('[dusk=settings-close]').click();
        await field.waitFor({ state: 'hidden' });
    }
    const modal = page.locator('#chat-dialog-container [dusk=search_users_field]');
    const beforeModal = calls.$refresh;
    await page.locator('#open-new-chat-modal-button').click();
    await modal.waitFor();
    assert.equal(calls.$refresh, beforeModal);
    await modal.fill('Carol');
    await chat('$refresh');
    assert.equal(await modal.inputValue(), 'Carol');
    await modal.press('Escape');
    await modal.waitFor({ state: 'hidden' });
    const burst = () => page.evaluate(() => {
        for (let i = 0; i < 5; i++) window.dispatchEvent(new Event('online'));
    });
    // The fixture uses a null broadcaster. No automatic subscriptions in this mode.
    await burst();
    await delay(500);
    assert.equal(calls.resyncConversation ?? 0, 0);
    // Exercise the same Alpine listener used on broadcast-enabled panels without opening a socket.
    await history(page).evaluate(el => window.Alpine.$data(el).startRealtimeSync());
    await Promise.all([
        page.waitForResponse(r => r.request().headers()['x-livewire'] !== undefined &&
            r.request().postDataJSON().components.some(c => c.calls.some(call => call.method === 'resyncConversation'))),
        burst(),
    ]);
    await delay(400);
    assert.equal(calls.resyncConversation, 1);
    assert.equal(await input.inputValue(), 'Stay here with the draft');
    await input.press('Enter');
    await message(page, 'Stay here with the draft').waitFor();
    assert.equal(calls.sendMessage, 1);
    assert.equal(await message(page, 'Stay here with the draft').count(), 1);
    assert.equal(await page.locator('script[data-wirechat-emoji-picker]').count(), 1);
    console.log('Open dialogs, local settings search, keyboard submission and one reconnect for five notices passed');
    return { before, after, components, calls };
}

async function widgetCycles(page, cdp, fixture) {
    await page.goto(fixture.base + '/rendering/widgets');
    const host = page.locator('#wide');
    await page.evaluate(() => { window.closedInputs = []; });
    const cycle = async () => {
        await open(host);
        await page.evaluate(() => {
            const input = document.querySelector('#wide textarea[x-ref=body]');
            window.closedInputs.push(new WeakRef(input));
        });
        await composer(host).press('Escape');
        await host.locator('[dusk=widget-empty-state]').waitFor();
        await composer(host).waitFor({ state: 'detached' });
    };
    const advanceFocus = async () => {
        await page.locator('#outside').focus();
        await host.locator('input[name=chats_search]').focus();
    };
    await host.locator('[dusk=widget-empty-state]').waitFor();
    const before = await listeners(cdp);
    const count = await page.evaluate(() => window.Livewire.all().length);
    for (let i = 0; i < 10; i++) await cycle();
    await delay(600);
    const after = await listeners(cdp);
    assert.deepEqual(after, before);
    assert.equal(await page.evaluate(() => window.Livewire.all().length), count);
    assert.equal(await page.locator('emoji-picker').count(), 0);
    const collect = async () => {
        await cdp.send('HeapProfiler.collectGarbage');
        return page.evaluate(() => window.closedInputs.flatMap((ref, index) => ref.deref() ? [index] : []));
    };
    const immediately = await collect();
    // Alpine's focus plugin stores both the current and previous focus targets.
    // Advance those two references to connected controls before checking disposal.
    await advanceFocus();
    const retained = await collect();
    console.log('Ten repeated widget closes. Detached inputs remaining after GC', { immediately, retained });
    assert.deepEqual(retained, []);
    return { before, after, components: count, immediately, retained };
}

const report = await withFixture(async fixture => {
    const page = await signIn(fixture, 1400);
    const cdp = await page.context().newCDPSession(page);
    try {
        const chat = await chatCycles(page, cdp);
        const widgets = await widgetCycles(page, cdp, fixture);
        return { browser: fixture.browser.version(), chat, widgets, warnings: fixture.warnings, errors: fixture.errors };
    } finally {
        if (fixture.errors.length) console.error(fixture.errors);
    }
});
if (process.env.WIRECHAT_LIFECYCLE_OUT) writeFileSync(process.env.WIRECHAT_LIFECYCLE_OUT, JSON.stringify(report, null, 2) + '\n');
console.log('Rendering lifecycle verified');
