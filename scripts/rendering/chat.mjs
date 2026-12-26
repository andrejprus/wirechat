import assert from 'node:assert/strict';

export const composer = scope => scope.locator('textarea[x-ref=body]');
export const history = scope => scope.locator('[x-ref=main-chat-body]');
export const row = (scope, index) => history(scope).locator('[data-message-id]').filter({ hasText: new RegExp('Entry #' + index + '\\b') });
export const message = (scope, text) => history(scope).getByText(text, { exact: true });
export const peer = (scope, name) => scope.locator('[id^=conversation-] a').filter({ hasText: name });
export const profile = (scope, name) => scope.locator('[dusk=show_chat_info] button, [dusk=show_group_info] button').filter({ hasText: name });
export const cancelReply = scope => scope.getByRole('button', { name: 'Cancel reply' });
export const file = { name: 'draft.txt', mimeType: 'text/plain', buffer: Buffer.from('A small generated document.\n') };

export async function ready(scope, name) {
    await profile(scope, name).waitFor();
    await composer(scope).waitFor();
    await scope.locator('[x-ref=main-chat-body]:not(.pointer-events-none)').waitFor();
    assert.equal(await history(scope).count(), 1);
}

export async function open(scope, name = 'Bob Brown') {
    await peer(scope, name).click();
    await ready(scope, name);
}

export async function send(scope, text) {
    const input = composer(scope);
    await input.fill(text);
    await input.press('Enter');
    const sent = message(scope, text);
    await sent.waitFor();
    assert.equal(await input.inputValue(), '');
    assert.equal(await sent.count(), 1, 'Expected one message');
    return sent;
}

export async function chooseUpload(page, upload, type = 'file') {
    const trigger = page.locator('button:has([dusk=upload-trigger-button])');
    await trigger.click();
    const [chooser] = await Promise.all([
        page.waitForEvent('filechooser'),
        page.locator('label:has([dusk=' + type + '-upload-input])').click(),
    ]);
    await chooser.setFiles(upload);
    const remove = page.getByRole('button', { name: 'Remove ' + upload.name });
    await remove.waitFor();
    return remove;
}

export async function drawer(scope, name, visit = async () => {}) {
    const opener = profile(scope, name);
    await opener.click();
    const dialog = scope.locator('[data-modal-type=ChatDrawer][aria-labelledby]');
    await dialog.locator('#info-modal h5').filter({ hasText: name }).waitFor();
    await dialog.locator('button:focus').waitFor();
    await visit();
    assert.ok(await dialog.isVisible());
    await dialog.locator('button:focus').press('Escape');
    await dialog.waitFor({ state: 'hidden' });
    await scope.locator('[dusk=show_chat_info] button:focus').waitFor();
}
