import assert from 'node:assert/strict';
import { signIn, withFixture } from './rendering/fixture.mjs';
import { composer, history, open, ready, send } from './rendering/chat.mjs';

async function exercise(page, scope, keys) {
    // Exercise explicit scroll restoration even in browsers with native anchoring.
    await page.addStyleTag({ content: '[x-ref="main-chat-body"] { overflow-anchor: none !important }' });
    const body = history(scope);
    await composer(scope).fill('Keep this draft');
    for (const [direction, first, last] of [
        ['up', 41, 60], ['up', 31, 60], ['up', 21, 60], ['up', 11, 60],
        ['up', 1, 50], ['down', 11, 60], ['up', 1, 50],
    ]) {
        const anchor = await body.evaluate((el, direction) => {
            el.scrollTop = direction === 'up' ? 0 : el.scrollHeight;
            const top = el.getBoundingClientRect().top;
            const row = [...el.querySelectorAll('[data-message-id]')].find(node => node.getBoundingClientRect().bottom >= top + 1);
            return { id: row.dataset.messageId, offset: row.getBoundingClientRect().top - top };
        }, direction);
        await body.locator('[data-message-id="' + keys[direction === 'up' ? first : last] + '"]').waitFor();
        const result = await body.evaluate(async (el, anchor) => {
            for (let frame = 0; frame < 4; frame++) await new Promise(requestAnimationFrame);
            const row = el.querySelector('[data-message-id="' + anchor.id + '"]');
            return {
                ids: [...el.querySelectorAll('[data-message-id]')].map(node => Number(node.dataset.messageId)),
                shift: row.getBoundingClientRect().top - el.getBoundingClientRect().top - anchor.offset,
            };
        }, anchor);
        assert.deepEqual(result.ids, Array.from({ length: last - first + 1 }, (_, i) => keys[first + i]));
        assert.ok(Math.abs(result.shift) <= 2, direction + ' shifted the first visible message by ' + result.shift + 'px');
        assert.equal(await composer(scope).inputValue(), 'Keep this draft');
    }
}

await withFixture(async fixture => {
    const page = await signIn(fixture, 1400, 800);
    await open(page);
    const keys = { ...fixture.seed.messages };
    for (let i = 51; i <= 60; i++) {
        const sent = await send(page, 'Entry #' + i + '\nNext line\nLast line');
        keys[i] = await sent.evaluate(el => Number(el.closest('[data-message-id]').dataset.messageId));
    }
    await page.reload();
    await ready(page, 'Bob Brown');
    await exercise(page, page, keys);
    await page.goto(fixture.base + '/rendering/widgets');
    const widget = page.locator('#narrow');
    await open(widget);
    await exercise(page, widget, keys);
});
console.log('History scroll positions verified');
