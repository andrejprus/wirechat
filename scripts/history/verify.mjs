import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

const directory = process.env.WIRECHAT_HISTORY_RESULTS ?? 'docs/history-scroll/study';
const read = file => readFileSync(join(directory, file), 'utf8').trim();
const data = file => read(file + '.ndjson').split('\n').map(line => JSON.parse(line));
const sizes = [100000, 1000000];
const pairs = [[10, 60], [20, 60], [10, 90], [20, 90], [30, 90], [20, 150], [30, 150]];
const settings = [['shipping', 10, 50], ...pairs.flatMap(pair => [['full', ...pair], ['patch', ...pair]])];
const variants = [
    ['shipping', 10, 50, null], ['full', 20, 90, null], ['full', 20, 90, 'adaptive'],
    ...[30, 50, 80].map(count => ['patch', 20, 90, count]),
    ...pairs.map(pair => ['patch', ...pair, 'adaptive']),
];
const finalists = [[10, 90], [20, 60], [20, 90], [30, 90]].map(pair => ['patch', ...pair, 30]);
const target = [['shipping', 10, 50, null], ['full', 20, 60, null], ['full', 20, 60, 30], ['patch', 20, 60, 30]];
const pairedCases = settings.filter(([mode, chunk, limit]) => mode === 'shipping' ||
    finalists.some(spec => spec[1] === chunk && spec[2] === limit));
const matches = (row, [mode, chunk, limit, budget]) => row.mode === mode && row.chunk === chunk && row.limit === limit &&
    (budget === undefined || row.budget === budget);
const ordered = values => values.toSorted((a, b) => a - b);
const positive = value => assert.ok(Number.isFinite(value) && value > 0, 'Invalid measurement ' + value);
const median = values => {
    const sorted = ordered(values);
    return (sorted[Math.floor((values.length - 1) / 2)] + sorted[Math.floor(values.length / 2)]) / 2;
};
const observed = (rows, key, scale = 1, decimals = 1) =>
    (median(rows.map(row => row[key])) / scale).toFixed(decimals);

function checkServer(samples, cases, runs) {
    assert.equal(samples.length, sizes.length * (2 + 6 + cases.length * 2 * runs.length));
    for (const size of sizes) {
        const batch = samples.filter(row => row.size === size);
        for (const side of ['older', 'newer']) {
            const plan = batch.find(row => row.action === 'plan' && row.side === side);
            assert.match(plan.detail[0], /messages_conv_date_idx .*created_at[<>]/);
            assert.ok(plan.detail.every(line => !line.includes('TEMP B-TREE')));
        }
        for (const variant of cases) {
            for (const action of ['loadOlder', 'loadNewer', ...(variant[0] === 'shipping' ? ['mount', 'resync'] : [])]) {
                const group = batch.filter(row => row.action === action && matches(row, variant));
                assert.deepEqual(ordered(group.map(r => r.run)), action.startsWith('load') ? runs : [1, 2, 3]);
                for (const row of group) {
                    const page = action.startsWith('load');
                    for (const key of ['queries', 'models', 'sql_ms', 'request_ms', 'render_ms', 'peak_bytes', 'response_bytes', 'snapshot_bytes']) {
                        positive(row[key]);
                    }
                    assert.equal(row.retained, page ? row.limit : row.chunk);
                    assert.equal(row.rendered, row.mode === 'patch' ? row.chunk + 4 : row.retained);
                    assert.equal(row.last - row.first + 1, row.retained);
                    assert.equal(row.count_ms > 0, !page);
                    if (!page) assert.equal(row.last, size);
                    if (action === 'loadOlder') {
                        const newer = batch.find(r => matches(r, variant) && r.action === 'loadNewer' && r.run === row.run);
                        assert.equal(newer.first - row.first, row.chunk);
                        assert.ok(Math.abs(newer.last - size / 2) <= row.limit);
                    }
                }
            }
        }
    }
}

function server() {
    const samples = data('server');
    const paired = data('paired');
    const reads = data('reads');
    checkServer(samples, settings, [1, 2, 3]);
    checkServer(paired, pairedCases, [1, 2, 3, 4, 5]);
    assert.equal(reads.length, sizes.length * 2 * 4 * 7);
    for (const size of sizes) for (const analyzed of [false, true]) {
        for (const action of ['before', 'after', 'hydrate', 'by-key']) {
            const group = reads.filter(r => r.size === size && r.analyzed === analyzed && r.action === action);
            assert.deepEqual(ordered(group.map(r => r.run)), [1, 2, 3, 4, 5, 6, 7]);
            for (const r of group) {
                positive(r.ms);
                assert.match(r.plan, /^SEARCH wirechat_messages/);
            }
        }
    }
    console.log('Verified server measurements', samples.length + paired.length, 'records and', reads.length, 'query probes');
}

function checkTrials(samples, cases, widgetBudget, widgetLimit = 90, trials = [1, 2]) {
    assert.equal(samples.length, sizes.length * 2 * (cases.length + 1));
    for (const size of sizes) for (const surface of ['page', 'widget']) {
        for (const variant of surface === 'page' ? cases : [['patch', 20, widgetLimit, widgetBudget]]) {
            const group = samples.filter(row => row.size === size && row.surface === surface && matches(row, variant));
            assert.deepEqual(ordered(group.map(row => row.trial)), trials);
            for (const { budget, chunk, mode, limit, baseline, pages, after, final, drag, reflow } of group) {
                const cap = budget === 'adaptive' ? 50 : budget ?? limit;
                for (const sample of [baseline, after, final]) {
                    for (const key of ['heap', 'nodes', 'listeners', 'elements', 'mounted']) positive(sample[key]);
                    assert.ok(sample.mounted <= cap);
                }
                assert.equal(pages.length, 6);
                for (const [i, page] of pages.entries()) {
                    positive(page.ms);
                    assert.equal(page.side, i % 2 ? 'newer' : 'older');
                    assert.equal(page.retained, limit);
                    assert.equal(page.last - page.first + 1, limit);
                    assert.ok(page.first <= page.id && page.id <= page.last && Math.abs(page.drift) <= 2);
                    if (i) assert.equal(page.first - pages[i - 1].first, i % 2 ? chunk : -chunk);
                    assert.equal(page.delivered, mode === 'patch' ? chunk + 4 : limit);
                    assert.ok(page.mounted > 0 && page.mounted <= cap);
                }
                assert.equal(drag.blank, 0);
                assert.equal(drag.intervals.length, 60);
                assert.ok(drag.min >= 30 && drag.max <= cap);
                if (budget === 'adaptive') assert.ok(drag.max > drag.min);
                assert.ok(reflow.added >= 100 && reflow.small < reflow.width);
                if (budget) for (const key of ['grow', 'shrink', 'wrap', 'restore']) assert.ok(Math.abs(reflow[key]) <= 2);
            }
        }
    }
}

function browser() {
    const samples = data('browser');
    const followup = data('finalists');
    const confirmation = data('target');
    checkTrials(samples, variants, 'adaptive');
    checkTrials(followup.filter(row => row.trial <= 2), finalists, 30);
    checkTrials(followup.filter(row => row.trial > 2), finalists, 30, 60, [3, 4]);
    checkTrials(confirmation, target, 30, 60);
    const tuning = data('tuning');
    assert.equal(tuning.length, 18);
    for (const height of [720, 1280]) for (const budget of [30, 'adaptive', 'band']) {
        const group = tuning.filter(r => r.height === height && r.budget === budget);
        assert.deepEqual(ordered(group.map(r => r.trial)), [1, 2, 3]);
        for (const r of group) {
            assert.ok(matches(r, ['patch', 20, 90, budget]) && r.size === 100000);
            assert.equal(r.drag.intervals.length, 180);
            assert.equal(r.drag.blank, 0);
            assert.ok(r.drag.min >= 30 && r.drag.max <= 50);
            assert.ok(r.pages.every(p => Math.abs(p.drift) <= 2));
            for (const key of ['grow', 'shrink', 'wrap', 'restore']) assert.ok(Math.abs(r.reflow[key]) <= 2);
        }
    }
    const walk = data('walk');
    for (const budget of [null, 30, 'adaptive']) for (const side of ['older', 'newer']) {
        const path = walk.filter(r => r.budget === budget && r.side === side);
        const [mode, chunk, limit] = budget === null ? ['shipping', 10, 50] : ['patch', 20, budget === 30 ? 60 : 90];
        const lastDepth = side === 'older' ? 1000 : 1001 - Math.floor(limit / chunk);
        assert.deepEqual(path.map(r => r.depth), [1, 5, 10, 50, 100, 250, 500, 750, lastDepth]);
        let previous = 0;
        const tail = walk.findLast(r => r.budget === budget).last;
        for (const r of path) {
            assert.ok(matches(r, [mode, chunk, limit, budget]) && r.size === 100000);
            assert.equal(r.requests, r.depth - previous);
            assert.ok(r.maxDrift <= 2 && r.maxMounted <= (budget === 30 ? 30 : 50));
            for (const key of ['heap', 'listeners', 'elements', 'nodes', 'medianMs']) positive(r[key]);
            const first = tail + 1 - chunk * (1 + (side === 'older' ? r.depth : 1000 - r.depth));
            assert.equal(r.first, Math.min(first, tail + 1 - limit));
            assert.equal(r.last, Math.min(r.first + limit - 1, tail));
            assert.equal(r.retained, r.last - r.first + 1);
            previous = r.depth;
        }
    }
    assert.equal(walk.length, 54);
    console.log('Verified browser measurements', samples.length + followup.length + confirmation.length, 'sessions,', tuning.length, 'buffer trials and',
        walk.reduce((n, r) => n + r.requests, 0), 'continuous requests');
}

function tables() {
    const server = data('server'), reads = data('reads'), browser = data('browser'), walk = data('walk');
    const lines = [];
    const line = cells => lines.push('| ' + cells.join(' | ') + ' |');
    for (const size of sizes) {
        const group = reads.filter(r => r.size === size);
        const timing = (action, analyzed = false) => observed(group.filter(r => r.action === action && r.analyzed === analyzed), 'ms', 1, 2);
        line([size, timing('before'), timing('after'), timing('hydrate'), timing('by-key'), timing('hydrate', true),
            ...['mount', 'resync'].map(action => observed(server.filter(r => r.size === size && r.action === action), 'count_ms'))]);
    }
    for (const spec of settings) {
        const group = server.filter(r => matches(r, spec) && r.action.startsWith('load'));
        const million = group.filter(r => r.size === 1000000);
        line([...spec, million[0].rendered, observed(million, 'response_bytes', 1024),
            observed(million, 'peak_bytes', 1024 ** 2, 2), observed(million, 'render_ms'),
            ...sizes.map(size => observed(group.filter(r => r.size === size), 'request_ms'))]);
    }
    const paired = data('paired');
    for (const spec of pairedCases) {
        const group = paired.filter(r => matches(r, spec) && r.action.startsWith('load'));
        const million = group.filter(r => r.size === 1000000);
        line([...spec, observed(million, 'sql_ms'), observed(million, 'render_ms'), observed(million, 'peak_bytes', 1024 ** 2, 2),
            ...sizes.map(size => observed(group.filter(r => r.size === size), 'request_ms'))]);
    }
    for (const [surface, specs] of [['page', variants], ['widget', [['patch', 20, 90, 'adaptive']]]]) {
        for (const spec of specs) {
            const group = browser.filter(r => r.surface === surface && matches(r, spec));
            const frames = ordered(group.flatMap(r => r.drag.intervals));
            line([surface, ...spec.slice(0, 3), spec[3] ?? 'all',
                Math.min(...group.map(r => r.drag.min)) + '–' + Math.max(...group.map(r => r.drag.max)),
                observed(group.map(r => r.final), 'elements', 1, 0), observed(group.map(r => r.final), 'heap', 1024 ** 2, 2),
                frames[Math.ceil(0.95 * frames.length) - 1].toFixed(1),
                ...sizes.map(size => observed(group.filter(r => r.size === size).flatMap(r => r.pages), 'ms'))]);
        }
    }
    const tuning = data('tuning');
    for (const height of [720, 1280]) for (const budget of [30, 'adaptive', 'band']) {
        const group = tuning.filter(r => r.height === height && r.budget === budget);
        const frames = ordered(group.flatMap(r => r.drag.intervals));
        line([height, budget, Math.min(...group.map(r => r.drag.min)) + '–' + Math.max(...group.map(r => r.drag.max)),
            observed(group.map(r => r.final), 'heap', 1024 ** 2, 2),
            frames[Math.ceil(0.95 * frames.length) - 1].toFixed(1), frames.filter(ms => ms > 25).length]);
    }
    const followup = data('finalists');
    for (const [surface, specs] of [['page', finalists], ['widget', [['patch', 20, 60, 30], ['patch', 20, 90, 30]]]]) {
        for (const spec of specs) {
            const group = followup.filter(r => r.surface === surface && matches(r, spec));
            const pages = size => group.filter(r => r.size === size).flatMap(r => r.pages);
            const bytes = server.filter(r => matches(r, spec.slice(0, 3)) && r.size === 1000000 && r.action.startsWith('load'));
            line([surface, spec[1], spec[2], observed(bytes, 'response_bytes', 1024 * spec[1], 2),
                ...sizes.map(size => observed(pages(size), 'ms')), observed(pages(1000000), 'ms', spec[1], 2)]);
        }
    }
    const confirmation = data('target');
    for (const [surface, specs] of [['page', target], ['widget', [target.at(-1)]]]) {
        for (const spec of specs) {
            const group = confirmation.filter(r => r.surface === surface && matches(r, spec));
            const million = group.filter(r => r.size === 1000000);
            line([surface, spec[0], spec[1], spec[2], spec[3] ?? 'all',
                observed(million.map(r => r.final), 'heap', 1024 ** 2, 2),
                ...sizes.map(size => observed(group.filter(r => r.size === size).flatMap(r => r.pages), 'ms'))]);
        }
    }
    for (const r of walk.filter(r => r.side === 'older' ? [1, 5, 10, 50, 100, 500, 1000].includes(r.depth) : r.depth > 750)) {
        line([r.budget ?? 'shipping', r.side, r.depth, r.retained, r.mounted, r.elements, r.nodes, (r.heap / 1024 ** 2).toFixed(2), r.medianMs.toFixed(1)]);
    }
    return lines;
}

const task = process.argv[2];
if (task === 'server') server();
else if (task === 'browser') browser();
else if (task === 'tables') console.log(tables().join('\n'));
else if (task === 'report') {
    server();
    browser();
    const report = read('README.md');
    for (const line of tables()) assert.ok(report.includes(line), 'Check report against ' + line);
    for (const marker of ['IntersectionObserver', 'ResizeObserver', 'Livewire', 'Alpine', 'created_at', 'read receipt',
        'server.ndjson', 'browser.ndjson', 'walk.ndjson', 'reads.ndjson', 'paired.ndjson', 'tuning.ndjson',
        'finalists.ndjson', 'target.ndjson', 'Limitations', 'Reproduce']) assert.ok(report.includes(marker), marker);
    console.log('Verified history decision and measurement tables');
} else throw Error('Expected server, browser, tables or report');
