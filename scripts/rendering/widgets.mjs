import assert from 'node:assert/strict';
import { signIn } from './fixture.mjs';
import { cancelReply, composer, drawer, message, open, peer, ready, row, send } from './chat.mjs';

async function modal(page, host, choose) {
    await host.locator('[id^=open-new-chat-modal-button]').click();
    const modal = page.locator('#chat-dialog-container[role=dialog][aria-modal=true]');
    const search = modal.locator('[dusk=search_users_field]');
    await modal.locator('input:focus').waitFor();
    assert.equal(await modal.locator('[data-wc-widget-owner]').getAttribute('data-wc-widget-owner'),
        await host.locator('[data-wc-widget]').getAttribute('wire:id'));
    await search.fill('Carol');
    const target = modal.getByRole('button', { name: 'Carol Clark' });
    await target.waitFor();
    if (choose) {
        await target.click();
        await ready(host, 'Carol Clark');
    } else {
        await search.press('Escape');
        await host.locator('[id^=open-new-chat-modal-button]:focus').waitFor();
    }
    await modal.waitFor({ state: 'hidden' });
}

async function widgetIsolation(page, wide, narrow) {
    // The floating picker is teleported to the document body. Its anchor and
    // input must still belong to the same widget after both are mounted.
    for (const host of [wide, narrow]) {
        const trigger = host.locator('[dusk=emoji-trigger-button]');
        await trigger.click();
        const picker = page.locator('emoji-picker:visible');
        const emoji = picker.getByRole('menuitem', { name: /^😃/ }).first();
        await emoji.click();
        const box = await picker.boundingBox();
        const button = await trigger.boundingBox();
        assert.ok(box.x < button.x + button.width && box.x + box.width > button.x, 'Picker anchored to another widget');
        await page.locator('#outside').click();
        await picker.waitFor({ state: 'hidden' });
        assert.equal(await composer(wide).inputValue(), 'Wide😃');
        assert.equal(await composer(narrow).inputValue(), host === wide ? 'Narrow' : 'Narrow😃');
    }
    await row(wide, 49).locator('[dusk=reply_to_message_icon]').click();
    await cancelReply(wide).waitFor();
    await wide.locator('textarea[x-ref=body]:focus').waitFor();
    assert.equal(await cancelReply(narrow).count(), 0);
    await cancelReply(wide).click();
    await cancelReply(wide).waitFor({ state: 'hidden' });
    await composer(narrow).fill('Narrow');
}

export async function widgets(fixture, testIsolation) {
    const page = await signIn(fixture, 1400, 800);
    await page.goto(fixture.base + '/rendering/widgets');
    const wide = page.locator('#wide');
    const narrow = page.locator('#narrow');
    if (testIsolation) {
        await narrow.locator('label[for^=chats-search-field]').click();
        const search = narrow.locator('input[name=chats_search]:focus');
        await search.fill('Carol');
        await peer(narrow, 'Bob Brown').waitFor({ state: 'detached' });
        assert.ok(await peer(wide, 'Bob Brown').isVisible());
        assert.equal(await wide.locator('input[name=chats_search]').inputValue(), '');
        await search.clear();
        await peer(narrow, 'Bob Brown').waitFor();
    }
    await modal(page, wide, false);
    await open(wide);
    await composer(wide).fill('Wide');
    await modal(page, narrow, true);
    assert.equal(await composer(wide).inputValue(), 'Wide');
    await composer(narrow).fill('Narrow');
    if (testIsolation) await widgetIsolation(page, wide, narrow);
    await drawer(wide, 'Bob Brown', async () => {
        assert.equal(await narrow.locator('[data-modal-type=ChatDrawer]:visible').count(), 0);
    });
    await open(wide, 'Carol Clark');
    assert.equal(await composer(wide).inputValue(), '');
    assert.equal(await composer(narrow).inputValue(), 'Narrow');
    if (testIsolation) {
        const ids = await page.locator('[data-wc-widget] [id]').evaluateAll(nodes => nodes.map(node => node.id));
        assert.equal(ids.length, new Set(ids).size, 'Two widgets show the same conversation with duplicate element ids');
    }
    await send(wide, 'A message from the wide widget');
    await wide.locator('[dusk=return_to_home_button_dispatch]').click();
    await wide.locator('[dusk=widget-empty-state]').waitFor();
    await composer(wide).waitFor({ state: 'detached' });
    assert.equal(await composer(narrow).inputValue(), 'Narrow');
    await open(wide, 'Carol Clark');
    await message(wide, 'A message from the wide widget').waitFor();
    await composer(narrow).press('Escape');
    await peer(narrow, 'Bob Brown').waitFor();
    await composer(narrow).waitFor({ state: 'detached' });
    await peer(narrow, 'Bob Brown').press('Enter');
    await ready(narrow, 'Bob Brown');
    assert.equal(await composer(narrow).inputValue(), '');
    await message(wide, 'A message from the wide widget').waitFor();
    assert.equal(await page.locator('[data-wc-widget] textarea[x-ref=body]').count(), 2);
    console.log('Wide and narrow widgets, modal ownership, drawer, switch, close and reopen passed');
}
