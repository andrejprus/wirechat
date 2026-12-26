// Exercise actual HTTP denials. Keep the framework's first error dialog and
// check the application beneath it without recording response bodies or tokens.
import assert from 'node:assert/strict';
import { writeFileSync } from 'node:fs';
import { setTimeout as delay } from 'node:timers/promises';
import { signIn, withFixture } from './rendering/fixture.mjs';
import { cancelReply, composer, history, message, open, peer } from './rendering/chat.mjs';

async function denial(scope) {
    return withFixture(async fixture => {
        const page = await signIn(fixture, 1400);
        const group = String(fixture.fixtureCommand('group'));
        fixture.fixtureCommand('demote', group);
        fixture.fixtureCommand('activate', group);
        await page.goto(fixture.base + '/rendering/widgets');
        const host = page.locator('#wide');
        const other = page.locator('#narrow');
        await open(other, 'Member 23');
        await composer(other).fill('Another widget');
        await open(host, 'Rendering team');
        await history(host).locator('[dusk=reply_to_message_icon]').first().click();
        await cancelReply(host).waitFor();
        const responses = [];
        page.on('response', r => {
            if (!('x-livewire' in r.request().headers())) return;
            const methods = r.request().postDataJSON().components.flatMap(c => c.calls.map(call => call.method));
            responses.push({ methods, status: r.status() });
        });
        fixture.fixtureCommand(scope, group);
        const operation = scope === 'restrict' ? 'reactToMessage' : 'removeReply';
        if (scope === 'restrict') {
            await history(host).locator('[dusk=message_actions_dropdown]').first().click();
            await history(host).locator('[dusk=message_reaction_picker] button').first().click();
            await composer(host).waitFor({ state: 'detached' });
            await message(host, 'Members only').waitFor();
            assert.equal(await host.locator('[dusk=message_reaction_picker]').count(), 0);
        } else {
            await cancelReply(host).click();
            if (scope === 'revoke') {
                await host.locator('[dusk=widget-empty-state]').waitFor();
                await peer(host, 'Rendering team').waitFor({ state: 'detached' });
                assert.equal(await history(host).count(), 0);
                assert.equal(await host.getByText('Members only').count(), 0);
            } else {
                await host.locator('[data-wc-widget]').waitFor({ state: 'hidden' });
                await other.locator('[data-wc-widget]').waitFor({ state: 'hidden' });
                assert.equal(await history(host).isVisible(), false);
            }
        }
        if (scope !== 'unverify') {
            assert.equal(await composer(other).inputValue(), 'Another widget');
            assert.ok(await composer(other).isVisible());
        }
        await delay(400);
        const expected = scope === 'unverify' ? 2 : 1;
        const methods = responses.flatMap(r => r.methods);
        assert.equal(responses.filter(r => r.status === 403).length, expected);
        assert.equal(responses.find(r => r.methods.includes(operation)).status, 403);
        assert.equal(methods.filter(m => m === operation).length, 1, 'Never repeat the denied mutation');
        assert.equal(methods.filter(m => m === '$refresh').length, 1, 'One passive recheck');
        assert.equal(fixture.errors.filter(error => error === 'HTTP 403').length, expected);
        // Chromium also logs every rejected fetch in the console.
        for (const error of fixture.errors) {
            assert.match(error, /^(HTTP 403|Failed to load resource: the server responded with a status of 403 \(Forbidden\))$/);
        }
        fixture.errors.length = 0;
        console.log(scope, 'verified with', expected, 'expected HTTP denials');
        return { scope, responses };
    });
}

const checks = [];
for (const scope of ['restrict', 'revoke', 'unverify']) checks.push(await denial(scope));
if (process.env.WIRECHAT_ACCESS_OUT) writeFileSync(process.env.WIRECHAT_ACCESS_OUT, JSON.stringify(checks, null, 2) + '\n');
console.log('Active denials verified');
