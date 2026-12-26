// One isolated Testbench run. Use a fresh output directory so append-only datasets cannot mix runs.
import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

if (process.argv.length !== 3) throw new Error('Usage: node scripts/measure-rendering.mjs NEW_OUTPUT_DIRECTORY');
const root = dirname(dirname(fileURLToPath(import.meta.url)));
const output = resolve(process.argv[2]);
mkdirSync(output);
const runtime = mkdtempSync(join(tmpdir(), 'wirechat-render.'));
try {
    for (const dir of ['framework/views', 'framework/testing', 'framework/cache/data', 'framework/sessions',
        'logs', 'app/public', 'app/private', 'tmp']) {
        mkdirSync(join(runtime, dir), { recursive: true });
    }
    const env = {
        PATH: process.env.PATH,
        APP_ENV: 'testing', QUEUE_CONNECTION: 'sync', CACHE_STORE: 'array', SESSION_DRIVER: 'array',
        DB_CONNECTION: 'testing', DB_DATABASE: ':memory:', DB_URL: '', LOG_CHANNEL: 'null',
        MAIL_MAILER: 'array', BROADCAST_CONNECTION: 'null', TMPDIR: join(runtime, 'tmp'),
        LARAVEL_STORAGE_PATH: runtime, VIEW_COMPILED_PATH: join(runtime, 'framework/views'),
        WIRECHAT_PERF_OUT: join(output, 'measure.json'),
        WIRECHAT_INTERACTIONS_OUT: join(output, 'instrumented.ndjson'),
        WIRECHAT_LIST_OUT: join(output, 'list.ndjson'),
        WIRECHAT_RENDERING_OUT: join(output, 'growth.ndjson'),
        WIRECHAT_ISLANDS_OUT: join(output, 'islands.json'),
        WIRECHAT_CANDIDATES_OUT: join(output, 'candidates.json'),
    };
    const probes = ['Measure', 'LivewireInteraction', 'ListRendering', 'RenderingGrowth', 'IslandInteraction', 'RenderingCandidates'];
    execFileSync(process.env.WIRECHAT_PHP ?? 'php', [
        '-d', 'memory_limit=1024M', 'vendor/bin/pest', '--colors=never', '--compact',
        '--do-not-record-test-run-history', '--cache-directory=' + env.TMPDIR,
        ...probes.map(name => 'tests/Performance/' + name + 'Test.php'),
    ], { cwd: root, env, stdio: 'inherit' });
} finally {
    rmSync(runtime, { recursive: true, force: true });
}
