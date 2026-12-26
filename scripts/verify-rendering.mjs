// Run with Playwright Chromium, PHP and the local Vite dependencies installed.
// --partial also enforces fragment delivery and per-widget input isolation.
// WIRECHAT_BROWSER_OUT writes a sanitized JSON report after successful checks.
import assert from 'node:assert/strict';
import { writeFileSync } from 'node:fs';
import { signIn, withFixture } from './rendering/fixture.mjs';
import { checkMeasurements, meter } from './rendering/measure.mjs';
import { cancelReply, composer, file, history, open, peer, row } from './rendering/chat.mjs';
import { desktop, mobile, windowRange } from './rendering/workflows.mjs';
import { widgets } from './rendering/widgets.mjs';

const partial = process.argv.includes('--partial');
assert.deepEqual(process.argv.slice(2), partial ? ['--partial'] : [], 'Usage: node scripts/verify-rendering.mjs [--partial]');

async function baseline(page, seed) {
    const { results, measure } = meter(page);
    await open(page);
    await windowRange(page, seed, 41, 50);
    await composer(page).fill('Keep this draft');
    for (const [action, number] of [['reply_select', 49], ['reply_change', 48]]) {
        await measure(action, async () => {
            await row(page, number).locator('[dusk=reply_to_message_icon]').click();
            await page.locator('footer').getByText('Entry #' + number).waitFor();
            await page.locator('textarea[x-ref=body]:focus').waitFor();
        });
    }
    await measure('reply_cancel', async () => {
        await cancelReply(page).click();
        await cancelReply(page).waitFor({ state: 'hidden' });
    });
    const remove = page.getByRole('button', { name: 'Remove ' + file.name });
    await measure('upload', async () => {
        await page.locator('[dusk=file-upload-input]').setInputFiles(file);
        await remove.waitFor();
    });
    await measure('remove_upload', async () => {
        await remove.click();
        await remove.waitFor({ state: 'hidden' });
    });
    const entry = row(page, 48);
    const reaction = entry.locator('[dusk=message_reactions] [aria-pressed=true]');
    await measure('reaction_add', async () => {
        await entry.locator('[dusk=message_actions_dropdown]').click();
        await entry.locator('[dusk=message_reaction_picker] button').first().click();
        await reaction.waitFor();
    });
    await measure('reaction_remove', async () => {
        await reaction.click();
        await reaction.waitFor({ state: 'hidden' });
    });
    await measure('load_older', async () => {
        const offset = await history(page).evaluate(el => {
            el.scrollTop = 0;
            return el.querySelector('[data-message-id]').getBoundingClientRect().top;
        });
        await windowRange(page, seed, 31, 50);
        await page.waitForFunction(({ id, offset }) => {
            const anchor = document.getElementById('message-' + id);
            return Math.abs(anchor.getBoundingClientRect().top - offset) <= 2;
        }, { id: seed.messages[41], offset });
    });
    const search = page.locator('#chats-search-field');
    await measure('search', async () => {
        await search.fill('Carol');
        await peer(page, 'Bob Brown').waitFor({ state: 'detached' });
        await peer(page, 'Carol Clark').waitFor();
    });
    await measure('clear_search', async () => {
        await search.clear();
        await peer(page, 'Bob Brown').waitFor();
    });
    assert.equal(await composer(page).inputValue(), 'Keep this draft');
    return results;
}

const report = await withFixture(async fixture => {
    try {
        const page = await signIn(fixture);
        const interactions = await baseline(page, fixture.seed);
        checkMeasurements(interactions, partial);
        await desktop(page, fixture);
        await mobile(fixture, partial);
        await widgets(fixture, partial);
        for (const tab of fixture.browser.contexts().flatMap(context => context.pages())) {
            assert.equal(await tab.locator('vite-error-overlay, #livewire-error, .livewire-error').count(), 0);
            assert.equal(await tab.locator('script[type=module][src*="/build/assets/app-"]').count(), 1);
            assert.ok(await tab.evaluate(() => [...document.styleSheets].some(sheet =>
                sheet.href?.startsWith(location.origin + '/build/assets/application-') && !sheet.disabled && sheet.cssRules.length
            )), 'Expected the built stylesheet on every open page');
        }
        return {
            browser: fixture.browser.version(), viewport: page.viewportSize(),
            errors: fixture.errors, warnings: fixture.warnings, interactions,
        };
    } finally {
        if (fixture.errors.length) console.error(fixture.errors);
    }
});
if (process.env.WIRECHAT_BROWSER_OUT) writeFileSync(process.env.WIRECHAT_BROWSER_OUT, JSON.stringify(report, null, 2) + '\n');
console.log('Rendering workflows passed');
