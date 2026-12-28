import assert from 'node:assert/strict';
import { buffer } from 'node:stream/consumers';
import { setTimeout as delay } from 'node:timers/promises';

const primary = 'Андрей Волков';
const partner = 'Елена Соколова';
const list = (page, name) => page.locator('li[id^=conversation-] a')
    .filter({ has: page.locator('span.truncate.font-semibold').filter({ hasText: name }) });
const history = page => page.locator('[x-ref=main-chat-body]');
const row = (page, text) => history(page).locator('[data-message-id]').filter({ hasText: text });
const body = page => page.locator('textarea[x-ref=body]');

async function image(img) {
    await img.scrollIntoViewIfNeeded();
    // In WebKit a lazy image may still be switching from its empty source
    // on the first frame in view. Decode only once that request has loaded.
    const node = await img.elementHandle();
    try {
        await img.page().waitForFunction(el => el.complete && el.naturalWidth > 0, node, { timeout: 20000 });
    } finally {
        await node.dispose();
    }
    assert.ok(await img.evaluate(async element => {
        await element.decode();
        const box = element.getBoundingClientRect();
        return element.complete && element.naturalWidth >= 48 && box.width > 0 && box.height > 0;
    }));
}

async function open(page, name) {
    await list(page, name).click();
    await page.locator('[dusk=show_chat_info] button, [dusk=show_group_info] button').filter({ hasText: name }).waitFor();
    await body(page).waitFor();
    await page.locator('[x-ref=main-chat-body]:not(.pointer-events-none)').waitFor();
}

async function send(page, text) {
    await body(page).fill(text);
    await body(page).press('Enter');
    await history(page).getByText(text, { exact: true }).waitFor();
    assert.equal(await body(page).inputValue(), '');
}

async function actions(page, target, narrow) {
    await page.locator('[x-ref=main-chat-body]:not(.pointer-events-none)').waitFor();
    if (narrow) {
        await target.tap({ trial: true });
        const box = await target.boundingBox();
        const touch = { pointerId: 7, pointerType: 'touch', isPrimary: true, button: 0, clientX: box.x + 5, clientY: box.y + 5 };
        await target.dispatchEvent('pointerdown', touch);
        await target.dispatchEvent('pointermove', { ...touch, clientY: touch.clientY + 35 });
        await delay(550);
        assert.equal(await page.locator('[data-wc-context-open]').count(), 0, 'Scrolling opened a menu');
        await target.dispatchEvent('pointerup', touch);
        // A release after a scroll or initial window positioning can land on
        // another line. Start the real hold on the settled message.
        await target.tap({ trial: true });
        const settled = await target.boundingBox();
        touch.clientX = settled.x + settled.width / 2;
        touch.clientY = settled.y + settled.height / 2;
        if (page.context().browser().browserType().name() === 'chromium') {
            const session = await page.context().newCDPSession(page);
            try {
                await session.send('Input.dispatchTouchEvent', {
                    type: 'touchStart', touchPoints: [{ x: touch.clientX, y: touch.clientY }],
                });
                await page.locator('[data-wc-context-open]').waitFor({ timeout: 5000 });
                await session.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
            } finally {
                await session.detach();
            }
        } else {
            await target.dispatchEvent('pointerdown', touch);
            await delay(550);
            await target.dispatchEvent('pointerup', touch);
        }
        // Moving focus out of the composer can reposition the history.
        // This is not a second touch or a request to dismiss the menu.
        await history(page).dispatchEvent('scroll');
    } else {
        await target.click({ button: 'right' });
    }
    const menu = page.locator('[data-wc-context-open]');
    await menu.waitFor();
    await delay(260);
    await menu.waitFor();
    const rect = await menu.boundingBox();
    const viewport = page.viewportSize();
    assert.ok(rect && rect.x >= 0 && rect.y >= 0 && rect.x + rect.width <= viewport.width + 1
        && rect.y + rect.height <= viewport.height + 1);
    await menu.locator('[dusk=reply_to_message_button]').waitFor();
    assert.ok(await menu.locator('[dusk=message_reaction_picker] button').count() > 0);
    return menu;
}

async function subscriptions(page) {
    await page.waitForFunction(() => {
        const client = window.Echo?.connector.pusher;
        const names = client?.allChannels().filter(item => item.subscribed).map(item => item.name) || [];
        return client?.connection.state === 'connected' && ['conversation', 'participant'].every(part =>
            names.some(name => name.startsWith('private-test.' + part + '.')));
    });
}

async function delivery(sender, recipient) {
    await open(recipient, primary);
    await open(sender, partner);
    await Promise.all([subscriptions(sender), subscriptions(recipient)]);
    const initial = 'Лена, какое фото оставим на обложке?';
    const revised = 'Лена, какое фото оставим в альбоме?';
    const reply = 'На первом больше света, оставим его.';
    await send(sender, initial);
    await row(recipient, initial).waitFor();
    const menu = await actions(sender, row(sender, initial).getByText(initial, { exact: true }), false);
    await menu.locator('[dusk=edit_message_button]').click();
    const form = sender.locator('[dusk=edit_message_form]');
    await form.locator('textarea').fill(revised);
    await form.locator('button[type=submit]').click();
    await row(recipient, revised).waitFor();
    const original = row(recipient, revised).getByText(revised, { exact: true });
    const picker = await actions(recipient, original, false);
    await picker.locator('[dusk=message_reaction_picker] button').first().click();
    await row(sender, revised).locator('[dusk=message_reactions] button').first().waitFor();
    const respond = await actions(recipient, original, false);
    await respond.locator('[dusk=reply_to_message_button]').click();
    await recipient.locator('footer').getByText(revised).waitFor();
    await send(recipient, reply);
    await row(sender, reply).waitFor();
    await list(sender, partner).locator('[dusk=messagePreviewBody]').filter({ hasText: reply }).waitFor();
    // The loopback PHP server serves requests serially. Wait for the inbox
    // and its subscriptions independently of unrelated lazy-loaded media.
    for (const page of [sender, recipient]) {
        await page.reload({ waitUntil: 'domcontentloaded' });
        await subscriptions(page);
        await row(page, reply).waitFor();
        assert.equal(await row(page, initial).count(), 0);
    }
    await sender.evaluate(() => window.Echo.disconnect());
    await sender.waitForFunction(() => window.Echo.connector.pusher.connection.state === 'disconnected');
    const missed = 'Заберу распечатки в конце недели.';
    await send(recipient, missed);
    await sender.evaluate(() => window.Echo.connector.pusher.connect());
    await subscriptions(sender);
    await row(sender, missed).waitFor();
    assert.equal(await row(sender, missed).count(), 1);
}

export async function check(browser, base, password, narrow, realtime, capture) {
    const errors = [];
    async function login(user) {
        const page = await browser.newPage({
            viewport: narrow ? { width: 390, height: 844 } : { width: 1360, height: 940 },
            timezoneId: 'Europe/Vilnius', hasTouch: narrow, isMobile: narrow, colorScheme: narrow ? 'dark' : 'light',
        });
        page.setDefaultTimeout(60000);
        page.on('pageerror', issue => errors.push(issue.message));
        page.on('console', item => { if (item.type() === 'error') errors.push(item.text().slice(0, 140)); });
        page.on('response', res => { if (res.status() >= 400) errors.push([res.status(), new URL(res.url()).pathname]); });
        await page.goto(base + '/login');
        await page.locator('input[name=email]').fill(user + '@example.test');
        await page.locator('input[name=password]').fill(password);
        await page.locator('form[action$="/login"] button[type=submit]').click();
        await page.waitForURL(base + '/chats');
        await page.locator('[dusk=header]').waitFor();
        return page;
    }
    const page = await login('andrey.volkov');
    const developers = 'Laravel Developers';
    await image(list(page, partner).locator('img').first());
    await image(list(page, developers).locator('img').first());
    await capture(page, 'inbox');
    const search = page.locator('input[name=chats_search]');
    await search.fill('Laravel');
    await list(page, partner).waitFor({ state: 'hidden' });
    await list(page, developers).waitFor();
    await search.fill('');
    await list(page, partner).waitFor();
    await open(page, partner);
    const quote = row(page, 'Вот эту кухню').locator('[dusk=reply-photo-quote]');
    await image(quote);
    const block = row(page, 'Вот эту кухню').locator('[data-wc-quote]');
    assert.equal((await block.innerText()).trim(), '', 'A photo with no caption must not say Attachment');
    await capture(page, 'original-quote');
    const originalButton = block.locator('button[wire\\:click^="jumpToMessage"]');
    const jump = await originalButton.getAttribute('wire:click');
    const parent = jump.match(/^jumpToMessage\((\d+)\)$/)?.[1];
    assert.ok(parent, 'The saved photo must link to its original');
    const url = await quote.getAttribute('src');
    const guest = await browser.newContext();
    try {
        assert.match(url, /\/wirechat\/attachments\/\d+/);
        assert.equal((await page.request.get(url)).status(), 200);
        assert.ok([401, 403, 404].includes((await guest.request.get(url)).status()));
    } finally {
        await guest.close();
    }
    await quote.click();
    const viewer = page.locator('[dusk=media-viewer]');
    await image(viewer.locator('[dusk=viewer-photo]'));
    await viewer.locator('[dusk=viewer-close]').click();
    await viewer.waitFor({ state: 'hidden' });
    await originalButton.click();
    const original = history(page).locator('[data-message-id="' + parent + '"] [dusk=message-attachment-shell] img');
    await image(original);
    await delay(400);
    const menu = await actions(page, original, narrow);
    await menu.locator('[dusk=download_attachment_button]').waitFor();
    await capture(page, 'photo-menu');
    await menu.locator('[dusk=reply_to_message_button]').click();
    const preview = page.locator('[dusk=reply-photo-preview]');
    await image(preview);
    assert.equal(await preview.getAttribute('src'), url);
    await capture(page, 'preview');
    const text = narrow ? 'Угол у окна хочется оставить свободным.' : 'Сюда хорошо впишется дубовый столик.';
    await send(page, text);
    const saved = row(page, text).locator('[dusk=reply-photo-quote]');
    await image(saved);
    assert.equal(await saved.getAttribute('src'), url);
    await page.reload();
    await page.locator('[x-ref=main-chat-body]:not(.pointer-events-none)').waitFor();
    await image(saved);
    assert.equal(await saved.getAttribute('src'), url);
    await page.waitForLoadState('networkidle');
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1));
    await capture(page, 'sent-reply');
    const own = await actions(page, row(page, text).getByText(text, { exact: true }), narrow);
    await capture(page, 'actions');
    page.once('dialog', dialog => dialog.accept());
    await own.locator('[dusk=delete_message_for_everyone]').click();
    await row(page, text).waitFor({ state: 'detached' });
    await page.reload();
    await image(quote);
    assert.equal(await row(page, text).count(), 0, 'Deleted reply reappeared after reload');
    if (narrow) {
        await page.locator('[dusk=return_to_home_button_link]:visible,[dusk=return_to_home_button_dispatch]:visible').first().click();
        await search.waitFor();
    }
    await open(page, developers);
    const pdf = history(page).locator('[dusk=message-file-attachment]').filter({ hasText: '.pdf' }).last();
    await pdf.scrollIntoViewIfNeeded();
    await capture(page, 'group');
    const [download] = await Promise.all([page.waitForEvent('download'), pdf.locator('button').click()]);
    assert.match(download.suggestedFilename(), /\.pdf$/);
    assert.equal(await download.failure(), null);
    const document = await buffer(await download.createReadStream());
    assert.equal(document.subarray(0, 5).toString('ascii'), '%PDF-');
    assert.equal(document.subarray(-6).toString('ascii').trim(), '%%EOF');
    if (realtime && !narrow) await delivery(page, await login('elena.sokolova'));
    assert.deepEqual(errors, []);
}
