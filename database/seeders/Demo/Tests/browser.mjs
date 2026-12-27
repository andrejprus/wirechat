// Run from the project root after npm run build. Only requested screenshots outlive the fixture.
import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { once } from 'node:events';
import { mkdirSync, mkdtempSync, rmSync, symlinkSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { chromium, webkit } from 'playwright';
import { build } from 'vite';
import config from '../../../../vite.config.js';
import { check } from './interactions.mjs';

const flags = process.argv.slice(2);
assert.ok(flags.every(flag => ['--standard', '--realtime', '--screenshots'].includes(flag)));
const router = resolve('database/seeders/Demo/Tests/host.php');
const realtime = flags.includes('--realtime');
const profile = flags.includes('--standard') ? 'standard' : 'small';
const secret = bytes => randomBytes(bytes).toString('hex');
const services = [];
let screenshots;

async function capture(page, name) {
    if (!flags.includes('--screenshots')) return;
    if (!screenshots) {
        const root = resolve('storage/app/private/wirechat-demo-qa');
        mkdirSync(root, { mode: 0o700, recursive: true });
        screenshots = mkdtempSync(join(root, 'screens-'));
        console.log('Private screenshots ·', screenshots);
    }
    const engine = page.context().browser().browserType().name();
    const size = page.viewportSize().width;
    await page.evaluate(() => document.fonts.ready.then(() => undefined));
    const png = await page.screenshot({ animations: 'disabled', caret: 'hide' });
    writeFileSync(join(screenshots, engine + '-' + size + '-' + name + '.png'), png, { mode: 0o600, flag: 'wx' });
}

async function freePort() {
    const server = createServer().listen(0, '127.0.0.1');
    await once(server, 'listening');
    const { port } = server.address();
    server.close();
    await once(server, 'close');
    return port;
}

const base = 'http://127.0.0.1:' + await freePort();
const port = await freePort();
const dir = mkdtempSync(join(tmpdir(), 'wc-browser-'));
const env = {
    ...process.env, APP_ENV: 'testing', APP_URL: base, ASSET_URL: '', APP_DEBUG: 'false',
    APP_KEY: 'base64:' + randomBytes(32).toString('base64'), ADMIN_EMAILS: '', APP_LOCALE: 'ru',
    APP_CONFIG_CACHE: dir + '/config.php', APP_ROUTES_CACHE: dir + '/routes.php',
    WIRECHAT_BROWSER_FIXTURE: dir, LARAVEL_STORAGE_PATH: dir + '/storage',
    VIEW_COMPILED_PATH: dir + '/storage/framework/views', CACHE_STORE: 'array',
    DB_CONNECTION: 'sqlite', DB_DATABASE: dir + '/test.sqlite', DB_URL: '',
    BCRYPT_ROUNDS: '5', LOG_CHANNEL: 'stderr', QUEUE_CONNECTION: 'sync', MAIL_MAILER: 'array',
    SESSION_DRIVER: 'file', SESSION_DOMAIN: 'null', SESSION_SECURE_COOKIE: 'false',
    WIRECHAT_SEED_DEMO: 'false', WIRECHAT_DEMO_PASSWORD: secret(16), WIRECHAT_DEMO_MEDIA: 'null',
    WIRECHAT_PROTECT_ATTACHMENTS: 'true', WIRECHAT_STORAGE_DISK: 'public', WIRECHAT_ENCRYPTION_ENABLED: 'true',
    BROADCAST_CONNECTION: 'null', REVERB_HOST: '127.0.0.1', REVERB_PORT: String(port), REVERB_SCHEME: 'http',
    REVERB_SERVER_HOST: '127.0.0.1', REVERB_SERVER_PORT: String(port), REVERB_SCALING_ENABLED: 'false',
    REVERB_APP_ID: '1010', REVERB_APP_KEY: secret(10), REVERB_APP_SECRET: secret(24),
};
const php = ['-d', 'auto_prepend_file=', '-d', 'opcache.enable_cli=1'];
const run = (...args) => execFileSync('php', [...php, ...args], { env, stdio: 'inherit' });

async function listen(url, args) {
    const child = spawn('php', [...php, ...args], { env, stdio: 'ignore' });
    services.push(child);
    const deadline = Date.now() + 45000;
    while (Date.now() < deadline) {
        assert.equal(child.exitCode, null, 'Loopback service exited');
        const res = await fetch(url, { signal: AbortSignal.timeout(2500) }).catch(() => null);
        if (res) {
            await res.body?.cancel();
            assert.ok(res.ok, 'Unexpected fixture status ' + res.status);
            return;
        }
        await delay(120);
    }
    throw new Error('Loopback service did not start');
}

// Only the test build changes the connection to plain WebSockets on a random loopback port.
const loopback = {
    name: 'demo-reverb',
    transform(code, id) {
        if (!realtime || !id.endsWith('/resources/js/app.js')) return;
        const local = code.replace(/wsPort:\s*443/, 'wsPort: ' + port).replace(/forceTLS:\s*true/, 'forceTLS: false');
        assert.ok(local.includes('wsPort: ' + port) && local.includes('forceTLS: false'));
        return local;
    },
};

try {
    for (const path of ['public/vendor', 'storage/logs', 'storage/framework/cache/data', 'storage/framework/sessions',
        'storage/framework/views', 'storage/app/public', 'storage/app/private']) {
        mkdirSync(join(dir, path), { recursive: true, mode: 0o700 });
    }
    for (const [source, path] of [['dist', 'vendor/wirechat'], ['public/brand', 'brand'], [dir + '/storage/app/public', 'storage']]) {
        symlinkSync(resolve(source), join(dir, 'public', path), 'dir');
    }
    symlinkSync(resolve('public/manifest.json'), join(dir, 'public/manifest.json'), 'file');
    writeFileSync(env.DB_DATABASE, '', { flag: 'wx', mode: 0o600 });
    run(router);
    await build({
        ...config, root: resolve('.'), configFile: false, envDir: dir, cacheDir: dir + '/vite', logLevel: 'error',
        envPrefix: 'WIRECHAT_BROWSER_PUBLIC_', plugins: [...config.plugins, loopback],
        define: { 'import.meta.env.VITE_REVERB_APP_KEY': JSON.stringify(realtime ? env.REVERB_APP_KEY : '') },
        build: { ...config.build, outDir: dir + '/public/build' },
    });
    run('artisan', 'migrate', '--no-interaction', '--quiet');
    run('artisan', 'wirechat:demo', '--profile=' + profile, '--no-ansi');
    if (realtime) {
        env.BROADCAST_CONNECTION = 'reverb';
        await listen('http://127.0.0.1:' + port + '/up', ['artisan', 'reverb:start', '--host=127.0.0.1', '--port=' + port]);
    }
    await listen(base + '/login', ['-S', new URL(base).host, '-t', dir + '/public', router]);
    for (const engine of [webkit, chromium]) {
        const browser = await engine.launch();
        try {
            await check(browser, base, env.WIRECHAT_DEMO_PASSWORD, true, false, capture);
            console.log(engine.name(), profile, 'mobile browser checks passed');
            if (engine === chromium) {
                for (const context of browser.contexts()) await context.close();
                await check(browser, base, env.WIRECHAT_DEMO_PASSWORD, false, realtime, capture);
                console.log(engine.name(), profile, 'desktop checks passed', realtime ? 'with Reverb' : 'without broadcasting');
            }
        } finally {
            await browser.close();
        }
    }
} finally {
    for (const child of services.reverse()) {
        if (child.exitCode !== null) continue;
        child.kill();
        await Promise.race([once(child, 'close'), delay(4000, null, { ref: false })]);
    }
    rmSync(dir, { recursive: true, force: true });
}
