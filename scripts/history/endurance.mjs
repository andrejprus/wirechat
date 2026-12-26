import assert from 'node:assert/strict';
import { appendFileSync } from 'node:fs';
import { withFixture } from '../rendering/fixture.mjs';
import { exercise } from './exercise.mjs';

const out = process.env.WIRECHAT_HISTORY_WALK_OUT;
assert.ok(out, 'Specify an output file in WIRECHAT_HISTORY_WALK_OUT');
const depths = [1, 5, 10, 50, 100, 250, 500, 750, 1000];
const median = values => {
    const sorted = values.toSorted((a, b) => a - b);
    const i = Math.floor(values.length / 2);
    return values.length % 2 ? sorted[i] : (sorted[i - 1] + sorted[i]) / 2;
};

await withFixture(async fixture => {
    const spec = {
        '--shipping': { mode: 'shipping', chunk: 10, limit: 50, budget: null },
        '--fixed': { mode: 'patch', chunk: 20, limit: 60, budget: 30 },
        '--adaptive': { mode: 'patch', chunk: 20, limit: 90, budget: 'adaptive' },
    }[process.argv[2] ?? '--adaptive'];
    assert.ok(spec, 'Choose --shipping, --fixed or --adaptive');
    const chromium = fixture.browser.version();
    await exercise(fixture, spec, {
        async walk({ step, sample, size, last }) {
            const save = async (side, depth, pages) => {
                const end = pages.at(-1);
                const record = {
                    chromium, size, ...spec, side, depth, requests: pages.length,
                    first: end.first, last: end.last, retained: end.retained,
                    maxDrift: Math.max(...pages.map(p => Math.abs(p.drift))),
                    maxMounted: Math.max(...pages.map(p => p.mounted)),
                    medianMs: +median(pages.map(p => p.ms)).toFixed(2),
                    ...await sample(),
                };
                assert.deepEqual(fixture.errors, []);
                assert.ok(record.heap < 256 * 1024 ** 2, 'Stopping an unexpectedly large heap');
                console.log(side, depth, record.first, record.last, record.nodes, record.heap, record.maxDrift);
                appendFileSync(out, JSON.stringify(record) + '\n');
            };
            for (const side of ['older', 'newer']) {
                let pages = [];
                for (let depth = 1; depth <= depths.at(-1); depth++) {
                    const page = await step(side);
                    pages.push(page);
                    const done = side === 'newer' && page.last === last;
                    if (depths.includes(depth) || done) {
                        await save(side, depth, pages);
                        pages = [];
                    }
                    if (done) break;
                }
            }
        },
    });
}, { historySize: 100000, cacheHistoryViews: true });
console.log('Verified long history walk');
