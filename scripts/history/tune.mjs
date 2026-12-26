import assert from 'node:assert/strict';
import { appendFileSync } from 'node:fs';
import { withFixture } from '../rendering/fixture.mjs';
import { exercise } from './exercise.mjs';

const out = process.env.WIRECHAT_HISTORY_TUNING_OUT;
assert.ok(out, 'Specify an output file in WIRECHAT_HISTORY_TUNING_OUT');
await withFixture(async fixture => {
    const chromium = fixture.browser.version();
    const order = [30, 'adaptive', 'band'];
    for (const trial of [1, 2, 3]) {
        for (const height of [720, 1280]) {
            for (const budget of order) {
                console.log(trial, height, budget);
                const spec = { mode: 'patch', chunk: 20, limit: 90, budget };
                const result = await exercise(fixture, spec, { height, cycles: 1, repeats: 3 });
                assert.deepEqual(fixture.errors, []);
                appendFileSync(out, JSON.stringify({ chromium, trial, height, ...result }) + '\n');
            }
        }
        order.push(order.shift());
    }
}, { historySize: 100000 });
console.log('Completed overscan trials');
