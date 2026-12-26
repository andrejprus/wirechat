import assert from 'node:assert/strict';
import { signIn } from './fixture.mjs';
import { cancelReply, chooseUpload, composer, drawer, file, history, message, open, peer, ready, row, send } from './chat.mjs';

// Check the actual row keys and client-side date boundaries after each history operation.
export async function windowRange(page, seed, first, last) {
    await row(page, first).waitFor();
    await row(page, last).waitFor();
    const ids = await history(page).locator('[data-message-id]').evaluateAll(nodes => nodes.map(n => Number(n.dataset.messageId)));
    assert.deepEqual(ids, Array.from({ length: last - first + 1 }, (_, i) => seed.messages[first + i]));
    const lines = await history(page).locator('[dusk=message-text]').allTextContents();
    assert.deepEqual(lines.map(text => text.split('\n')[0]), ids.map((_, i) => 'Entry #' + (first + i)));
    await page.waitForFunction(count => {
        const markers = document.querySelectorAll('[data-wirechat-local-date-separator]');
        let previous;
        return markers.length === count && [...markers].every(marker => {
            const day = new Date(marker.dataset.wirechatLocalDate).toISOString().slice(0, 10);
            const expected = day !== previous;
            previous = day;
            return !!marker.offsetHeight === expected;
        });
    }, ids.length);
}

async function paging(page, seed) {
    // open-attachment is a public Livewire event. The seeded target is outside the current window.
    await page.evaluate(messageId => window.Livewire.dispatch('open-attachment', { messageId }), seed.messages[20]);
    await windowRange(page, seed, 10, 30);
    const dates = history(page).locator('[data-wirechat-local-date-separator]:visible');
    assert.equal(await dates.count(), 2);
    await page.waitForFunction(id => {
        const rect = document.getElementById('message-' + id)?.getBoundingClientRect();
        const history = document.querySelector('[x-ref=main-chat-body]').getBoundingClientRect();
        return rect && Math.abs(rect.y + rect.height / 2 - history.y - history.height / 2) <= 2;
    }, seed.messages[20]);
    for (const end of [40, 50]) {
        await history(page).evaluate(el => { el.scrollTop = el.scrollHeight; });
        await windowRange(page, seed, 10, end);
        assert.equal(await dates.count(), 3);
    }
    assert.equal(await composer(page).inputValue(), 'Keep this draft');
}

async function edit(page) {
    const input = composer(page);
    const original = 'Message sent by keyboard';
    const sent = await send(page, original);
    const edited = 'Edited from the history';
    const form = page.locator('[dusk=edit_message_form]');
    const editor = form.locator('textarea');
    const start = async () => {
        const target = history(page).locator('[data-message-id]').filter({ hasText: original });
        await target.locator('[dusk=message_actions_dropdown]').click();
        await target.locator('[dusk=edit_message_button]').click();
        await form.locator('textarea:focus').waitFor();
        assert.equal(await editor.inputValue(), original);
    };
    await input.fill('Composer draft while editing');
    await start();
    await editor.fill('Discard me');
    await editor.press('Escape');
    await sent.waitFor();
    assert.equal(await input.inputValue(), 'Composer draft while editing');
    await start();
    await editor.clear();
    await editor.press('Enter');
    await form.locator('p').waitFor();
    assert.equal(await input.inputValue(), 'Composer draft while editing');
    await editor.fill(edited);
    await form.locator('button[type=submit]').click();
    await message(page, edited).waitFor();
    await history(page).locator('[dusk=message_edited]').waitFor();
    await peer(page, 'Bob Brown').locator('[dusk=messagePreviewBody]').filter({ hasText: edited }).waitFor();
    assert.equal(await sent.count(), 0);
    assert.equal(await input.inputValue(), 'Composer draft while editing');
    await page.reload();
    await ready(page, 'Bob Brown');
    await message(page, edited).waitFor();
    assert.equal(await sent.count(), 0);
}

async function picture(page) {
    const data = await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        canvas.width = 120;
        canvas.height = 84;
        canvas.getContext('2d').fillRect(8, 8, 60, 40);
        return canvas.toDataURL('image/png').split(',')[1];
    });
    return { name: 'fixture.png', mimeType: 'image/png', buffer: Buffer.from(data, 'base64') };
}

async function attachments(page) {
    const body = 'Attached to a reply';
    const input = composer(page);
    const submit = page.locator('#sendMessageButton');
    await input.fill(body);
    await row(page, 50).locator('[dusk=reply_to_message_icon]').click();
    await cancelReply(page).waitFor();
    // Valid extension, incompatible content. Exercise the server validator
    // without modifying the component state or bypassing the real upload.
    const rejected = await chooseUpload(page, { ...file, name: 'invalid.txt', buffer: (await picture(page)).buffer });
    await submit.click();
    await page.locator('[role=status]').filter({ hasText: /zip.*txt.*pdf/i }).waitFor();
    assert.equal(await message(page, body).count(), 0);
    assert.ok(await rejected.isVisible());
    await rejected.click();
    await rejected.waitFor({ state: 'hidden' });
    assert.ok(await cancelReply(page).isVisible());
    assert.equal(await input.inputValue(), body);

    await page.locator('[dusk=file-upload-input]').setInputFiles(file);
    const remove = page.getByRole('button', { name: 'Remove ' + file.name });
    await remove.waitFor();
    await submit.click();
    const sent = message(page, body);
    await sent.waitFor();
    const attachment = history(page).locator('[dusk=message-file-attachment]').filter({ hasText: file.name });
    await attachment.waitFor();
    assert.equal(await sent.count(), 1);
    assert.equal(await remove.count(), 0);
    assert.equal(await cancelReply(page).count(), 0);
    assert.equal(await input.inputValue(), '');
    const reply = history(page).locator('[data-message-id]').filter({ hasText: body });
    assert.match(await reply.innerText(), /Entry #50/);
    await peer(page, 'Bob Brown').locator('[dusk=messagePreviewBody]').filter({ hasText: body }).waitFor();
    await page.reload();
    await ready(page, 'Bob Brown');
    await attachment.waitFor();
    assert.match(await reply.innerText(), /Entry #50/);
    const fileRow = history(page).locator('[data-message-id]').filter({ has: page.locator('[dusk=message-file-attachment]') });
    await fileRow.locator('[dusk=message_actions_dropdown]').click();
    const [download] = await Promise.all([
        page.waitForEvent('download'),
        fileRow.locator('[dusk=download_attachment_button]').click(),
    ]);
    assert.equal(download.suggestedFilename(), file.name);
    const contents = [];
    for await (const chunk of await download.createReadStream()) contents.push(chunk);
    assert.deepEqual(Buffer.concat(contents), file.buffer);
}

async function deletions(page) {
    for (const action of ['delete_message_for_me', 'delete_message_for_everyone']) {
        const text = 'Disposable ' + action;
        const sent = await send(page, text);
        const target = history(page).locator('[data-message-id]').filter({ hasText: text });
        await target.locator('[dusk=message_actions_dropdown]').click();
        await target.locator('[dusk=reply_to_message_button]').click();
        await cancelReply(page).waitFor();
        await target.locator('[dusk=message_actions_dropdown]').click();
        page.once('dialog', dialog => dialog.accept());
        await target.locator('[dusk=' + action + ']').click();
        await sent.waitFor({ state: 'detached' });
        await cancelReply(page).waitFor({ state: 'detached' });
        assert.equal(await target.count(), 0);
    }
}

async function incoming(page, fixture) {
    // Drive the sender through another authenticated browser context. With
    // Echo off only event delivery is synthetic, using MessageCreated's fields.
    const other = await signIn(fixture, 1280, 800, 'bob@example.test');
    await open(other, 'Alice Adams');
    const text = 'Incoming while drawer is open';
    const input = composer(page);
    const draft = 'Do not lose this draft';
    await page.bringToFront();
    await input.fill(draft);
    await row(page, 49).locator('[dusk=reply_to_message_icon]').click();
    await cancelReply(page).waitFor();
    let event;
    const deliver = () => history(page).evaluate((el, payload) => {
        const id = el.closest('[wire\\:id]').getAttribute('wire:id');
        return window.Livewire.find(id).appendNewMessage(payload);
    }, event);
    await drawer(page, 'Bob Brown', async () => {
        const received = await send(other, text);
        const id = await received.evaluate(el => Number(el.closest('[data-message-id]').dataset.messageId));
        event = { message: { id, conversation_id: fixture.seed.conversation } };
        await deliver();
        await message(page, text).waitFor();
        await deliver();
        assert.equal(await message(page, text).count(), 1);
        assert.equal(await input.inputValue(), draft);
        assert.ok(await cancelReply(page).isVisible());
    });
    await peer(page, 'Bob Brown').locator('[dusk=messagePreviewBody]').filter({ hasText: text }).waitFor();
    await open(page, 'Carol Clark');
    await deliver();
    assert.equal(await message(page, text).count(), 0);
    assert.equal(await input.inputValue(), '');
    assert.equal(await cancelReply(page).count(), 0);
    await message(page, 'Second conversation').waitFor();
    await open(page);
    assert.equal(await message(page, text).count(), 1);
    assert.equal(await input.inputValue(), '');
    await other.close();
}

export async function desktop(page, fixture) {
    await paging(page, fixture.seed);
    await edit(page);
    await attachments(page);
    await incoming(page, fixture);
    await deletions(page);
    console.log('Desktop history, edit, upload, download, reply, deletion, drawer, inbound and switching passed');
}

export async function mobile(fixture, partial) {
    const page = await signIn(fixture, 390, 844);
    await peer(page, 'Carol Clark').tap();
    await ready(page, 'Carol Clark');
    const input = composer(page);
    await input.tap();
    await input.fill(partial ? 'First lineSecond line' : 'First line');
    if (partial) await input.evaluate(el => el.setSelectionRange(10, 10));
    await input.press('Shift+Enter');
    if (!partial) await page.keyboard.insertText('Second line');
    const text = 'First line\nSecond line';
    assert.equal(await input.inputValue(), text);
    await input.press('Enter');
    await message(page, text).waitFor();
    assert.equal(await message(page, text).textContent(), text);
    assert.equal(await input.inputValue(), '');

    const preview = await chooseUpload(page, await picture(page), 'media');
    const image = page.locator('footer img[alt="fixture.png"]');
    await image.evaluate(el => el.decode());
    assert.equal(await image.evaluate(el => el.naturalWidth), 120);
    await page.locator('#sendMessageButton').tap();
    const sent = history(page).locator('img[width="120"]');
    await sent.waitFor();
    await sent.evaluate(el => el.decode());
    assert.equal(await preview.count(), 0);
    await drawer(page, 'Carol Clark');
    await page.locator('#chatReturn').tap();
    await peer(page, 'Carol Clark').waitFor();
    await input.waitFor({ state: 'detached' });
    await open(page, 'Carol Clark');
    assert.equal(await message(page, text).count(), 1);
    assert.equal(await sent.count(), 1);
    console.log('Mobile keyboard, media, drawer, back and reopen passed');
}
