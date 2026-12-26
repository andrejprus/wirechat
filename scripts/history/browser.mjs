import assert from 'node:assert/strict';
import { appendFileSync } from 'node:fs';
import { withFixture } from '../rendering/fixture.mjs';
import { exercise } from './exercise.mjs';

const check = process.argv[2] === '--check';
const confirm = process.argv[2] === '--confirm';
const target = process.argv[2] === '--target';
const finalists = confirm || process.argv[2] === '--finalists';
const out = process.env.WIRECHAT_HISTORY_BROWSER_OUT;
assert.ok(check || out, 'Use --check or specify an output file');
const candidate = { mode: 'patch', chunk: 20, limit: 90, budget: 'adaptive' };
const selected = { ...candidate, limit: 60, budget: 30 };
const controls = [
    { mode: 'shipping', chunk: 10, limit: 50, budget: null },
    { ...candidate, mode: 'full', budget: null },
    { ...candidate, mode: 'full' },
];
const variants = finalists ? [[10, 90], [20, 60], [20, 90], [30, 90]].map(([chunk, limit]) =>
    ({ mode: 'patch', chunk, limit, budget: 30 })) : [
    ...controls, candidate,
    ...[30, 50, 80].map(budget => ({ ...candidate, budget })),
    ...[[10, 60], [20, 60], [10, 90], [30, 90], [20, 150], [30, 150]].map(([chunk, limit]) => ({ ...candidate, chunk, limit })),
];
const comparison = [controls[0], { ...selected, mode: 'full', budget: null }, { ...selected, mode: 'full' }, selected];

for (const historySize of check ? [1000] : [100000, 1000000]) {
    await withFixture(async fixture => {
        assert.equal(fixture.seed.study.size, historySize);
        if (check) console.log(fixture.browser.browserType().name(), fixture.browser.version());
        else assert.equal(fixture.browser.browserType().name(), 'chromium', 'Heap measurements require Chromium');
        const chromium = fixture.browser.version();
        const run = async (spec, surface, trial) => {
            console.log(historySize, surface, trial, spec.mode, spec.chunk, spec.limit, spec.budget);
            const record = await exercise(fixture, spec, { surface, check });
            assert.deepEqual(fixture.errors, []);
            if (check) {
                const { grow, shrink, wrap, restore } = record.reflow;
                console.log('Maximum offset in px', Math.max(...[grow, shrink, wrap, restore].map(Math.abs)));
            } else {
                appendFileSync(out, JSON.stringify({ chromium, trial, ...record }) + '\n');
            }
        };
        if (check) {
            for (const spec of [selected, candidate]) {
                await run(spec, 'page', 1);
                await run(spec, 'widget', 1);
            }
        } else if (target) {
            for (const trial of [1, 2]) {
                for (const spec of trial === 1 ? comparison : comparison.toReversed()) await run(spec, 'page', trial);
                await run(selected, 'widget', trial);
            }
        } else {
            for (const trial of confirm ? [3, 4] : [1, 2]) {
                for (const spec of trial % 2 ? variants : variants.toReversed()) await run(spec, 'page', trial);
                await run(finalists ? { ...candidate, limit: confirm ? 60 : 90, budget: 30 } : candidate, 'widget', trial);
            }
        }
    }, { historySize, cacheHistoryViews: target });
}
console.log(check ? 'Verified history viewport' : 'Completed browser measurements');
