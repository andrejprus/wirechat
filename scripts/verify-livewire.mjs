// Isolated loopback fixture. Set WIRECHAT_BROWSER to chromium, firefox or
// webkit. Do not write request bodies or snapshots to the verification log.
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';
import { signIn, withFixture } from './rendering/fixture.mjs';
import { composer, file, history, message, open, profile } from './rendering/chat.mjs';

function counter(page) {
    const methods = [];
    let posts = 0;
    page.on('request', request => {
        if (request.method() !== 'POST') return;
        posts++;
        if (!request.headers()['content-type']?.includes('application/json')) return;
        for (const component of request.postDataJSON()?.components ?? []) {
            for (const call of component.calls) {
                methods.push(call.method === '__dispatch' ? call.params[0] : call.method);
            }
        }
    });
    return {
        reset() { posts = methods.length = 0; },
        count(method) { return methods.filter(name => name === method).length; },
        get posts() { return posts; },
    };
}

function pauseTransfer(page) {
    const opened = Promise.withResolvers();
    const released = Promise.withResolvers();
    const armed = page.route(url => url.pathname.endsWith('/upload-file'), async route => {
        opened.resolve();
        await released.promise;
        await route.continue();
    }, { times: 1 });
    return { armed, opened: opened.promise, release: released.resolve };
}

async function uploads(fixture) {
    const page = await signIn(fixture);
    page.setDefaultTimeout(20000);
    await open(page);
    const input = composer(page);
    const calls = counter(page);
    const select = page.locator('[dusk=file-upload-input]');
    const remove = name => page.getByRole('button', { name: 'Remove ' + name });
    const files = ['first.txt', 'second.txt', 'third.txt'].map(name => ({ ...file, name }));

    await select.setInputFiles(files);
    for (const upload of files) await remove(upload.name).waitFor();
    console.log('Three files', calls.posts, 'POSTs', calls.count('_startUpload'), 'starts', calls.count('_finishUpload'), 'finishes');
    const batchPosts = calls.posts;
    await remove('second.txt').click();
    await remove('second.txt').waitFor({ state: 'hidden' });
    assert.equal(await remove('first.txt').count(), 1);
    assert.equal(await remove('third.txt').count(), 1);
    for (const name of ['first.txt', 'third.txt']) {
        await remove(name).click();
        await remove(name).waitFor({ state: 'hidden' });
    }

    calls.reset();
    const caption = 'Text intended to accompany a file';
    await input.fill(caption);
    const cancelling = pauseTransfer(page);
    await cancelling.armed;
    try {
        await select.setInputFiles(file);
        await Promise.race([cancelling.opened, delay(12000, null, { ref: false }).then(() => assert.fail('Transfer never started'))]);
        const aborted = page.waitForEvent('requestfailed', request => new URL(request.url()).pathname.endsWith('/upload-file'));
        await input.evaluate(el => window.Livewire.find(el.closest('[wire\\:id]').getAttribute('wire:id')).cancelUpload('files'));
        cancelling.release();
        const failure = (await aborted).failure().errorText;
        const aborts = { chromium: 'net::ERR_ABORTED', firefox: 'NS_BINDING_ABORTED', webkit: 'cancelled' };
        assert.equal(failure, aborts[fixture.browser.browserType().name()]);
        // Only this intentional abort is expected in the fixture network log.
        const event = fixture.errors.lastIndexOf(failure);
        assert.notEqual(event, -1);
        fixture.errors.splice(event, 1);
    } finally {
        cancelling.release();
    }
    assert.equal(await remove(file.name).count(), 0);
    assert.equal(await input.inputValue(), caption);
    assert.equal(calls.count('_finishUpload'), 0);
    console.log('Cancelled transfer kept the draft and no selection');

    const paused = pauseTransfer(page);
    await paused.armed;
    try {
        await select.setInputFiles(file);
        await Promise.race([paused.opened, delay(12000, null, { ref: false }).then(() => assert.fail('Transfer never started'))]);
        await input.press('Enter');
        assert.equal(await page.locator('#sendMessageButton').isDisabled(), true);
        await input.evaluate(el => el.form.requestSubmit());
        await delay(350);
        console.log('Send calls during transfer', calls.count('sendMessage'));
        assert.equal(calls.count('sendMessage'), 0, 'Caption was submitted before the upload finished');
    } finally {
        paused.release();
    }

    await remove(file.name).waitFor();
    assert.equal(await input.inputValue(), caption);
    await input.press('Enter');
    await message(page, caption).waitFor();
    await history(page).locator('[dusk=message-file-attachment]').filter({ hasText: file.name }).waitFor();
    assert.equal(calls.count('sendMessage'), 1);
    assert.equal(await input.inputValue(), '');
    assert.equal(batchPosts, 3);
    await page.close();
}

async function keyboard(fixture) {
    const page = await signIn(fixture);
    page.setDefaultTimeout(20000);
    await open(page);
    const calls = counter(page);
    const input = composer(page);
    await input.pressSequentially('Local draft');
    await input.dispatchEvent('keydown', { key: 'Enter', code: 'Enter', isComposing: true });
    await input.dispatchEvent('keydown', { key: 'Enter', code: 'Enter', repeat: true });
    await delay(350);
    assert.equal(calls.posts, 0, 'Typing, composition and key repeat must be local');
    await input.press('Shift+Enter');
    await page.keyboard.insertText('New line');
    const draft = 'Local draft\nNew line';
    assert.equal(await input.inputValue(), draft);
    await input.evaluate(el => {
        for (let i = 0; i < 2; i++) el.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
    });
    await message(page, draft).first().waitFor();
    await delay(180);
    console.log('Typing POSTs 0, rapid Enter send calls', calls.count('sendMessage'), 'rows', await message(page, draft).count());
    assert.equal(calls.count('sendMessage'), 1);
    assert.equal(await message(page, draft).count(), 1);
    await input.fill(draft);
    await input.press('Enter');
    await message(page, draft).nth(1).waitFor();
    assert.equal(await message(page, draft).count(), 2);
    await page.close();
}

async function independentDrawers(fixture) {
    const page = await signIn(fixture, 1400, 800);
    const wide = page.locator('#wide');
    const narrow = page.locator('#narrow');
    const openList = async (widget, feature) => {
        await widget.locator('[dusk=header] button[aria-expanded]').click();
        await widget.locator('#open-' + feature + '-drawer-button').click();
    };
    await page.goto(fixture.base + '/rendering/widgets');
    const calls = counter(page);
    const settings = wide.locator('[dusk=settings-search]');
    await openList(wide, 'settings');
    await settings.waitFor();
    await settings.fill('Sound');
    await openList(narrow, 'settings');
    await narrow.locator('[dusk=settings-option-notifications]').click();
    const back = narrow.locator('[dusk=settings-back]:visible');
    await back.waitFor();
    await back.press('Enter');
    await narrow.locator('[dusk=settings-option-notifications]:focus').waitFor();
    assert.equal(await settings.isVisible(), true, 'Back affected another widget');
    assert.equal(await settings.inputValue(), 'Sound');
    await narrow.locator('[dusk=settings-close]:visible').click();
    const narrowDrawer = narrow.locator('[data-modal-type=ChatListDrawer]');
    await narrowDrawer.waitFor({ state: 'hidden' });
    assert.equal(await settings.isVisible(), true, 'Close affected another widget');
    await openList(narrow, 'requests');
    await narrow.locator('[dusk=requests-heading]').waitFor();
    await narrowDrawer.locator('header button').click();
    await narrowDrawer.waitFor({ state: 'hidden' });
    assert.equal(await settings.isVisible(), true, 'Requests affected another widget');
    assert.equal(await settings.inputValue(), 'Sound');
    await wide.locator('[dusk=settings-close]:visible').click();
    await settings.waitFor({ state: 'detached' });
    assert.equal(calls.count('returnToDialog'), 4);
    console.log('Dual-widget settings, back, close, search and requests remained independent');
    await page.close();
}

async function groupWindows(fixture) {
    const name = 'Rendering team';
    const group = String(fixture.fixtureCommand('group'));
    fixture.fixtureCommand('activate', group);
    for (const embedded of [false, true]) {
        const page = await signIn(fixture, embedded ? 1400 : 390, embedded ? 800 : 840);
        if (embedded) await page.goto(fixture.base + '/rendering/widgets');
        const host = embedded ? page.locator('#wide') : page;
        const other = page.locator('#narrow');
        const lists = page.locator('[wire\\:name="wirechat.chats"]');
        const identities = () => lists.evaluateAll(nodes => nodes.map(node => node.getAttribute('wire:id')));
        const initial = await identities();
        assert.equal(initial.length, embedded ? 2 : 1);
        await host.locator('[name=chats_search]').fill(name);
        await open(host, name);
        const draft = 'Unsaved group draft';
        await composer(host).fill(draft);
        if (embedded) {
            assert.deepEqual(await identities(), initial, 'Opening a chat remounted an independent list');
            assert.equal(await other.locator('[name=chats_search]').inputValue(), '');
            await other.locator('[name=chats_search]').fill(name);
            await open(other, name);
            assert.deepEqual(await identities(), initial, 'Opening the second widget replaced the filtered list');
            await composer(other).fill('Independent draft');
        }

        const calls = counter(page);
        const info = host.locator('[data-modal-type=ChatDrawer][aria-labelledby]');
        const opener = profile(host, name);
        await opener.press('Enter');
        const members = info.getByRole('button', { name: /Members\s+25/i });
        await members.waitFor();
        await info.locator('button:focus').waitFor();
        if (embedded) assert.equal(await other.locator('[data-modal-type=ChatDrawer]:visible').count(), 0);

        const modal = page.locator('#chat-dialog-container[aria-labelledby]');
        const past = modal.getByRole('button', { name: 'Past Members' });
        await members.press('Enter');
        await past.waitFor();
        await modal.locator('button:focus').waitFor();
        await modal.locator('[dusk=loadMoreButton]').click();
        await modal.getByText('Member 15', { exact: true }).waitFor();
        await past.press('Enter');
        await modal.getByText('No past members found').waitFor();
        await modal.locator('button:focus').press('Escape');
        await modal.locator('button:focus').filter({ hasText: 'Past Members' }).waitFor();
        assert.ok(await modal.getByText('Member 15', { exact: true }).isVisible());
        await page.keyboard.press('Escape');
        await modal.waitFor({ state: 'hidden' });
        await info.locator('button:focus').filter({ hasText: /Members\s+25/i }).waitFor();
        await members.click();
        await past.waitFor();
        await modal.locator('[dusk=close_modal_button]').click();
        await modal.waitFor({ state: 'hidden' });
        await info.locator('button:focus').press('Escape');
        await info.waitFor({ state: 'hidden' });
        await host.locator('[dusk=show_group_info] button:focus').waitFor();
        assert.equal(await composer(host).inputValue(), draft);
        if (embedded) assert.equal(await composer(other).inputValue(), 'Independent draft');
        assert.equal(calls.count('loadMore'), 1);
        assert.equal(calls.count('openWirechatModal'), 3);
        assert.equal(calls.count('returnToDialog'), 4);
        console.log(embedded ? 'Two widgets' : 'Mobile', 'nested group windows, paging, focus and drafts passed');
        await page.close();
    }
}

await withFixture(async fixture => {
    console.log(fixture.browser.browserType().name(), fixture.browser.version());
    await keyboard(fixture);
    await uploads(fixture);
    await independentDrawers(fixture);
    await groupWindows(fixture);
});
console.log('Livewire browser checks passed');
