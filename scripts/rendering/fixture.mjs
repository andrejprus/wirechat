import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { once } from 'node:events';
import { mkdirSync, mkdtempSync, rmSync, symlinkSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';
import { chromium, firefox, webkit } from 'playwright';
import { build } from 'vite';
import config from '../../vite.config.js';

const root = fileURLToPath(new URL('../../', import.meta.url));
const php = process.env.WIRECHAT_PHP ?? 'php';
const router = join(root, 'scripts/rendering-fixture.php');
const engine = process.env.WIRECHAT_BROWSER ?? 'chromium';
const engines = { chromium, firefox, webkit };

async function loopback() {
    const listener = createServer().listen(0, '127.0.0.1');
    await once(listener, 'listening');
    const address = '127.0.0.1:' + listener.address().port;
    await new Promise(resolve => listener.close(resolve));
    return address;
}

// The callback may own multiple contexts, but never shares a database or cache with another run.
export async function withFixture(run, { historySize, cacheHistoryViews = false } = {}) {
    const address = await loopback();
    const base = 'http://' + address;
    const dir = mkdtempSync(join(tmpdir(), 'wirechat-rendering-'));
    const publicRoot = join(dir, 'public');
    let server, browser;
    try {
        for (const folder of ['public/vendor', 'storage/logs', 'storage/framework/views', 'storage/framework/sessions',
            'storage/framework/cache/data', 'storage/app/public', 'storage/app/private', 'tmp']) {
            mkdirSync(join(dir, folder), { recursive: true });
        }
        symlinkSync(join(root, 'public/brand'), join(publicRoot, 'brand'), 'dir');
        symlinkSync(join(root, 'dist'), join(publicRoot, 'vendor/wirechat'), 'dir');
        const env = {
            PATH: process.env.PATH, TMPDIR: join(dir, 'tmp'), WIRECHAT_RENDERING_FIXTURE: dir,
            APP_URL: base, APP_ENV: 'local', APP_DEBUG: 'false', APP_KEY: 'base64:' + randomBytes(32).toString('base64'),
            DB_DATABASE: join(dir, 'data.sqlite'), DB_CONNECTION: 'sqlite', DB_URL: '',
            SESSION_DRIVER: 'file', CACHE_STORE: 'array', BROADCAST_CONNECTION: 'null', QUEUE_CONNECTION: 'sync',
            LOG_CHANNEL: 'stderr', MAIL_MAILER: 'array', BCRYPT_ROUNDS: '4', WIRECHAT_PROTECT_ATTACHMENTS: 'true',
            LARAVEL_STORAGE_PATH: join(dir, 'storage'), VIEW_COMPILED_PATH: join(dir, 'storage/framework/views'),
        };
        if (historySize !== undefined) {
            assert.ok([1000, 100000, 1000000].includes(historySize));
            env.WIRECHAT_HISTORY_SIZE = String(historySize);
            if (cacheHistoryViews) env.WIRECHAT_HISTORY_CACHE = '1';
        }
        for (const cache of ['CONFIG', 'ROUTES', 'SERVICES', 'PACKAGES', 'EVENTS']) {
            env['APP_' + cache + '_CACHE'] = join(dir, cache + '.php');
        }
        writeFileSync(env.DB_DATABASE, '', { flag: 'wx' });
        await build({
            ...config, root, configFile: false, envDir: dir, cacheDir: join(dir, 'vite'), logLevel: 'error',
            envPrefix: 'WIRECHAT_RENDERING_PUBLIC_',
            build: { ...config.build, outDir: join(publicRoot, 'build') },
        });
        const flags = ['-d', 'auto_prepend_file=', '-d', 'upload_tmp_dir=' + env.TMPDIR];
        const fixtureCommand = (...args) => JSON.parse(execFileSync(php, [...flags, router, ...args], { cwd: root, env }));
        const seed = fixtureCommand();
        server = spawn(php, [...flags, '-S', address, '-t', publicRoot, router], { cwd: root, env });
        server.stderr.on('data', data => {
            if (/Fatal error|Uncaught|ERROR/.test(data.toString())) process.stderr.write(data);
        });
        for (let attempt = 0; attempt < 50; attempt++) {
            assert.equal(server.exitCode, null, 'Fixture exited during startup');
            const response = await fetch(base + '/login').catch(() => null);
            if (response) {
                assert.equal(response.status, 200);
                assert.ok(Object.hasOwn(engines, engine));
                const options = {};
                if (engine === 'firefox' && process.platform === 'darwin') {
                    // Keep the macOS profile lookup inside the fixture, as in verify-settings.
                    const home = join(dir, 'firefox-home');
                    for (const path of ['Library/Application Support/Firefox', 'Desktop', 'Documents', 'Downloads']) {
                        mkdirSync(join(home, path), { recursive: true });
                    }
                    options.env = { ...process.env, HOME: home, CFFIXED_USER_HOME: home };
                }
                browser = await engines[engine].launch(options);
                const errors = [];
                const warnings = { stylesheetPreloads: 0, modulePreloads: 0, scrollLinked: 0 };
                const result = await run({ browser, base, errors, warnings, seed, fixtureCommand });
                assert.deepEqual(errors, [], 'Browser or network errors');
                if (Object.values(warnings).some(Boolean)) console.warn('Browser advisories', warnings);
                return result;
            }
            await delay(100);
        }
        throw new Error('Loopback fixture failed to start');
    } finally {
        await browser?.close();
        if (server && server.exitCode === null) {
            const exited = once(server, 'exit');
            server.kill();
            await exited;
        }
        rmSync(dir, { recursive: true, force: true, maxRetries: 5 });
    }
}

export async function signIn({ browser, base, errors, warnings }, width = 1280, height = 800, email = 'alice@example.test') {
    const page = await browser.newPage({
        viewport: { width, height }, hasTouch: width < 600, isMobile: width < 600 && engine !== 'firefox', timezoneId: 'UTC',
    });
    page.setDefaultTimeout(30000);
    page.on('pageerror', e => errors.push(e.message));
    page.on('console', m => {
        // Chromium may report a second preload during wire:navigate. Count it
        // separately and check the active stylesheet in the verification script.
        if (m.type() === 'warning' && m.text().startsWith('The resource ' + base + '/build/assets/application-')
            && m.text().includes('.css was preloaded using link preload')) {
            warnings.stylesheetPreloads++;
        } else if (engine === 'webkit' && m.type() === 'warning' &&
            m.text().startsWith('The resource ' + base + '/build/assets/app-') &&
            m.text().includes('.js was preloaded using link preload')) {
            warnings.modulePreloads++;
        } else if (engine === 'firefox' && m.type() === 'warning' &&
            m.text().startsWith('[JavaScript Warning: "This site appears to use a scroll-linked positioning effect.')) {
            warnings.scrollLinked++;
        } else if (['error', 'warning'].includes(m.type())) errors.push(m.text());
    });
    page.on('response', r => { if (r.status() >= 400) errors.push('HTTP ' + r.status()); });
    page.on('requestfailed', r => errors.push(r.failure().errorText));
    await page.goto(base + '/login');
    await page.locator('input[name=email]').fill(email);
    await page.locator('input[name=password]').fill('password');
    await page.locator('form[action$="/login"] button[type=submit]').click();
    await page.waitForURL(base + '/test');
    await page.locator('[dusk=header]').waitFor();
    return page;
}
