// Optional browser smoke test. Requires Playwright with Chromium, PHP and the local Vite dependencies.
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
import { chromium } from 'playwright';

const root = fileURLToPath(new URL('../', import.meta.url));
const dir = mkdtempSync(join(tmpdir(), 'wirechat-settings-'));
const screenshots = process.env.WIRECHAT_SETTINGS_SCREENSHOTS;
const php = process.env.WIRECHAT_PHP ?? 'php';
const router = join(root, 'scripts/settings-fixture.php');
const publicDir = join(dir, 'public');
const issues = [];
let server, browser, base;

async function startFixture() {
    const socket = createServer().listen(0, '127.0.0.1');
    await once(socket, 'listening');
    const address = '127.0.0.1:' + socket.address().port;
    base = 'http://' + address;
    socket.close();

    for (const path of ['public/vendor', 'storage/logs', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views']) {
        mkdirSync(join(dir, path), { recursive: true });
    }
    symlinkSync(join(root, 'dist'), join(publicDir, 'vendor/wirechat'), 'dir');
    symlinkSync(join(root, 'public/brand'), join(publicDir, 'brand'), 'dir');
    const env = {
        ...process.env,
        WIRECHAT_SETTINGS_FIXTURE: dir,
        APP_ENV: 'local', APP_DEBUG: 'false', APP_URL: base, APP_LOCALE: 'en', ASSET_URL: '',
        APP_KEY: 'base64:' + randomBytes(32).toString('base64'),
        APP_CONFIG_CACHE: join(dir, 'config.php'), APP_ROUTES_CACHE: join(dir, 'routes.php'),
        LARAVEL_STORAGE_PATH: join(dir, 'storage'), VIEW_COMPILED_PATH: join(dir, 'storage/framework/views'),
        DB_CONNECTION: 'sqlite', DB_DATABASE: join(dir, 'fixture.sqlite'), DB_URL: '',
        SESSION_DRIVER: 'file', SESSION_DOMAIN: 'null', SESSION_SECURE_COOKIE: 'false',
        CACHE_STORE: 'array', QUEUE_CONNECTION: 'sync', BROADCAST_CONNECTION: 'null',
        LOG_CHANNEL: 'stderr', MAIL_MAILER: 'array', VITE_REVERB_APP_KEY: '',
    };
    writeFileSync(env.DB_DATABASE, '', { flag: 'wx' });
    const options = { env, cwd: root };
    execFileSync(process.execPath, ['node_modules/vite/bin/vite.js', 'build', '--outDir', join(publicDir, 'build'), '--logLevel', 'error'], options);
    const args = ['-d', 'auto_prepend_file='];
    execFileSync(php, [...args, router], options);
    server = spawn(php, [...args, '-S', address, '-t', publicDir, router], options);
    server.stderr.on('data', data => {
        if (/ERROR|Fatal error|Uncaught/.test(data.toString())) process.stderr.write(data);
    });
    for (let retry = 0; retry < 60 && server.exitCode === null; retry++) {
        const response = await fetch(base + '/login').catch(() => null);
        if (response?.ok) return;
        if (response) throw new Error('Login failed with HTTP ' + response.status);
        await delay(100);
    }
    throw new Error('The local fixture did not start');
}

async function signIn(width, height, colorScheme = 'light') {
    const context = await browser.newContext({ viewport: { width, height }, colorScheme });
    const page = await context.newPage();
    page.setDefaultTimeout(7500);
    page.on('console', message => {
        if (['error', 'warning'].includes(message.type())) issues.push(message.text());
    });
    page.on('pageerror', error => issues.push(error.message));
    page.on('response', r => { if (r.status() >= 400) issues.push(r.status() + ' ' + r.url()); });
    await page.goto(base + '/login');
    await page.locator('input[name=email]').fill('alice@example.test');
    await page.locator('input[name=password]').fill('password');
    await page.locator('form[action$="/login"] button[type=submit]').click();
    await page.waitForURL(base + '/test');
    await page.locator('[dusk=header]').waitFor();
    assert.ok(await page.title());
    return page;
}

const item = (page, name) => page.locator('[dusk="' + name + '"]:visible').first();
const menu = page => page.locator('[dusk=header] button[aria-expanded]').first();
const dialog = page => page.locator('#chats-drawer');
const panel = page => dialog(page).locator('> div').first();
const focus = (page, name) => page.waitForFunction(key => document.activeElement?.getAttribute('dusk') === key, name);

async function open(page) {
    await menu(page).click();
    await page.locator('#open-settings-drawer-button').click();
    await focus(page, 'settings-close');
    await page.waitForFunction(() => document.getElementById('chats-drawer').getAttribute('aria-labelledby')
        === document.querySelector('[dusk=settings-heading]').id);
    await assertLayout(page);
}

async function assertLayout(page) {
    await page.waitForFunction(() => !document.querySelector('#chats-drawer').getAnimations({ subtree: true })
        .some(a => a.playState === 'running' && a.effect.getTiming().iterations !== Infinity));
    const pageBody = page.locator('#chats-drawer [x-ref]:not([inert]) > .wc-settings-page:visible').first();
    await pageBody.waitFor();
    assert.ok(await pageBody.evaluate(view => view.offsetHeight > 160 && view.offsetWidth > 200 && view.innerText.trim().length > 10));
    assert.deepEqual(await pageBody.evaluate(view => [...view.querySelectorAll('.wc-settings-body,.wc-settings-row,h2,h3,small')]
        .filter(el => el.scrollWidth > el.clientWidth + 1).map(el => el.outerHTML.slice(0, 100))), []);
    assert.equal(await page.locator('vite-error-overlay, #livewire-error, .livewire-error').count(), 0);
    assert.deepEqual(issues, []);
}

async function capture(page, name, clip) {
    await assertLayout(page);
    if (!screenshots) return;
    mkdirSync(screenshots, { recursive: true });
    await page.screenshot({ path: join(screenshots, name + '.png'), clip, animations: 'disabled' });
}

async function toggle(page, name) {
    const button = item(page, name);
    const wasOn = await button.getAttribute('aria-pressed');
    assert.ok(['true', 'false'].includes(wasOn));
    await button.click();
    await page.locator('[dusk="' + name + '"][aria-pressed="' + (wasOn === 'false') + '"]').waitFor();
}

async function desktop() {
    const page = await signIn(1280, 820);
    const get = name => item(page, name);
    const press = key => page.keyboard.press(key);
    const search = get('settings-search');
    await open(page);
    const bounds = await panel(page).boundingBox();
    assert.ok(bounds.width < 600 && Math.abs(2 * bounds.x + bounds.width - 1280) < 2);
    assert.ok(Math.abs(2 * bounds.y + bounds.height - 820) < 2);
    assert.equal(await dialog(page).getAttribute('aria-modal'), 'true');
    assert.equal(await get('settings-name').innerText(), 'Alice Adams');
    assert.equal(await get('locale').locator('option').count(), 26);
    await capture(page, 'desktop');

    await press('Shift+Tab');
    await focus(page, 'logout');
    await press('Tab');
    await focus(page, 'settings-close');
    await search.fill('zzzzzz');
    await get('settings-empty').waitFor();
    assert.ok(!await get('logout').isVisible());
    await get('settings-search-clear').click();
    await focus(page, 'settings-search');
    await search.fill('  SoUnd ');
    await get('settings-result-sound').waitFor();
    await capture(page, 'search');
    await press('Enter');
    await focus(page, 'settings-notifications-sound-toggle');
    await capture(page, 'notifications');
    await toggle(page, 'settings-notifications-sound-toggle');
    await toggle(page, 'settings-notifications-enabled-toggle');
    await focus(page, 'settings-notifications-enabled-toggle');
    for (const key of ['sound', 'previews', 'groups', 'messages']) {
        assert.ok(await get('settings-notifications-' + key + '-toggle').isDisabled());
    }
    await press('Escape');
    await focus(page, 'settings-search');
    assert.equal(await search.inputValue(), '  SoUnd ');
    await press('Escape');
    assert.equal(await search.inputValue(), '');
    await get('settings-option-notifications').click();
    await focus(page, 'settings-back');
    assert.ok(await get('settings-notifications-sound-toggle').isDisabled());
    await toggle(page, 'settings-notifications-enabled-toggle');
    assert.equal(await get('settings-notifications-sound-toggle').getAttribute('aria-pressed'), 'false');
    await toggle(page, 'settings-notifications-sound-toggle');
    await get('settings-back').click();
    await focus(page, 'settings-option-notifications');
    await search.fill('Read receipts');
    await get('settings-result-read-receipts').click();
    await focus(page, 'settings-security-privacy-read-receipts-toggle');
    await capture(page, 'privacy');
    await toggle(page, 'settings-security-privacy-read-receipts-toggle');
    await toggle(page, 'settings-security-privacy-groups-add-me-toggle');
    await get('settings-back').click();
    await focus(page, 'settings-result-read-receipts');
    await press('Escape');
    await focus(page, 'settings-search');
    await get('settings-option-security-privacy').click();
    await focus(page, 'settings-back');
    for (const key of ['groups-add-me', 'read-receipts']) {
        const name = 'settings-security-privacy-' + key + '-toggle';
        assert.equal(await get(name).getAttribute('aria-pressed'), 'false');
        await toggle(page, name);
    }
    await get('settings-close').click();
    await dialog(page).waitFor({ state: 'hidden' });
    assert.ok(await menu(page).evaluate(el => el === document.activeElement));
    await open(page);

    await get('settings-edit-profile').click();
    await focus(page, 'settings-profile-name');
    await capture(page, 'profile');
    await get('settings-profile-name').fill('   ');
    await get('settings-profile-save').click();
    await dialog(page).locator('[role=alert]').waitFor();
    assert.equal(await get('settings-profile-name').getAttribute('aria-invalid'), 'true');
    await focus(page, 'settings-profile-name');
    await get('settings-profile-name').fill('  Александра   Ким  ');
    await get('settings-profile-save').click();
    await get('settings-name').filter({ hasText: 'Александра Ким' }).waitFor();
    await focus(page, 'settings-edit-profile');
    await page.reload();
    await open(page);
    assert.equal(await get('settings-name').innerText(), 'Александра Ким');
    await get('settings-edit-profile').click();
    await focus(page, 'settings-profile-name');
    await get('settings-profile-name').fill('Alice Adams');
    await get('settings-profile-save').click();
    await get('settings-name').filter({ hasText: 'Alice Adams' }).waitFor();

    const dark = () => page.evaluate(() => document.documentElement.classList.contains('dark'));
    const choose = async mode => {
        await page.locator('[dusk=settings-theme-' + mode + '] + span').click();
        assert.equal(await page.evaluate(() => localStorage.getItem('wirechat.appearance')), mode);
    };
    await get('settings-appearance').click();
    await choose('dark');
    assert.ok(await dark());
    await capture(page, 'dark');
    const otherTab = await page.context().newPage();
    await otherTab.goto(base + '/test');
    assert.ok(await otherTab.locator('html').evaluate(el => el.classList.contains('dark')));
    await page.reload();
    assert.ok(await dark());
    await open(page);
    await get('settings-appearance').click();
    await choose('light');
    await otherTab.waitForFunction(() => !document.documentElement.classList.contains('dark'));
    await otherTab.close();
    await page.emulateMedia({ colorScheme: 'dark' });
    assert.ok(!await dark());
    await choose('system');
    assert.ok(await dark());
    await page.emulateMedia({ colorScheme: 'light' });
    await page.waitForFunction(() => !document.documentElement.classList.contains('dark'));
    await page.mouse.click(100, 100);
    await dialog(page).waitFor({ state: 'hidden' });
    await menu(page).click();
    await page.locator('#open-requests-drawer-button').click();
    await get('requests-tabs').waitFor();
    assert.equal(await dialog(page).getAttribute('data-wc-settings-window'), null);
    assert.equal(await dialog(page).getAttribute('aria-modal'), null);
    await dialog(page).locator('header button').click();
    await dialog(page).waitFor({ state: 'hidden' });
    await page.locator('[id^=conversation-] a[href]').first().click();
    const composer = page.locator('textarea[x-ref=body]').first();
    await composer.fill('Draft in the open conversation');
    await open(page);
    assert.deepEqual(await panel(page).boundingBox(), bounds);
    await page.setViewportSize({ width: 390, height: 844 });
    await assertLayout(page);
    assert.deepEqual(await panel(page).boundingBox(), { x: 0, y: 0, width: 390, height: 844 });
    await get('settings-close').click();
    await dialog(page).waitFor({ state: 'hidden' });
    await page.waitForFunction(() => document.activeElement?.id === 'chatReturn');
    assert.equal(await composer.inputValue(), 'Draft in the open conversation');
    assert.deepEqual(issues, []);
    await page.context().close();
    console.log('Desktop navigation, focus, search, preferences, profile and themes passed');
}

async function phone() {
    const page = await signIn(390, 844, 'dark');
    await open(page);
    assert.deepEqual(await panel(page).boundingBox(), { x: 0, y: 0, width: 390, height: 844 });
    const select = item(page, 'locale');
    await select.selectOption('ru');
    await page.locator('html[lang=ru]').waitFor();
    await open(page);
    assert.equal(await select.inputValue(), 'ru');
    await capture(page, 'phone-ru');
    await item(page, 'settings-search').fill('звук');
    await item(page, 'settings-result-sound').click();
    await focus(page, 'settings-notifications-sound-toggle');
    await capture(page, 'phone-notifications');
    await page.setViewportSize({ width: 320, height: 480 });
    await assertLayout(page);
    await item(page, 'settings-back').click();
    await focus(page, 'settings-result-sound');
    await item(page, 'settings-search-clear').click();
    await capture(page, 'small-ru');
    await item(page, 'logout').click();
    await page.waitForURL(base + '/login');
    assert.equal(await page.locator('html').getAttribute('lang'), 'ru');
    assert.deepEqual(issues, []);
    await page.context().close();
    console.log('Mobile and narrow layouts, language persistence and logout passed');
}

async function widget() {
    const page = await signIn(900, 740);
    await page.goto(base + '/settings-widget');
    await open(page);
    const bounds = await panel(page).boundingBox();
    const host = await page.locator('#widget-box').boundingBox();
    assert.ok(bounds.x >= host.x && bounds.y >= host.y &&
        bounds.x + bounds.width <= host.x + host.width && bounds.y + bounds.height <= host.y + host.height);
    assert.equal(await dialog(page).getAttribute('aria-modal'), null);
    assert.equal(await page.locator('[dusk=settings-appearance]').count(), 0);
    assert.ok(await page.locator('#outside').evaluate(el => !el.closest('[aria-hidden=true], [inert]')));
    await capture(page, 'widget', { x: 15, y: 15, width: 394, height: 600 });
    await page.locator('html').evaluate(html => html.classList.add('dark'));
    await item(page, 'settings-option-notifications').click();
    await focus(page, 'settings-back');
    await capture(page, 'widget-dark', { x: 15, y: 15, width: 394, height: 600 });
    await assertLayout(page);
    assert.deepEqual(await panel(page).boundingBox(), bounds);
    await page.keyboard.press('Escape');
    await focus(page, 'settings-option-notifications');
    await page.keyboard.press('Escape');
    await dialog(page).waitFor({ state: 'hidden' });
    await page.context().close();
    console.log('Widget containment and independent host theme passed');
}

async function languages() {
    const page = await signIn(320, 540);
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await open(page);
    const select = item(page, 'locale');
    const locales = await select.locator('option').evaluateAll(options => options.map(option => option.value));
    assert.equal(new Set(locales).size, 26);
    for (const locale of locales) {
        await select.selectOption(locale);
        await page.locator('html[lang="' + locale + '"]').waitFor();
        await open(page);
        assert.equal(await select.inputValue(), locale);
        assert.doesNotMatch(await dialog(page).innerText(), /(?:wirechat::|app::)/);
        await item(page, 'settings-appearance').click();
        await assertLayout(page);
        if (locale === 'ru') {
            await item(page, 'settings-appearance').click();
            await page.setViewportSize({ width: 1280, height: 820 });
            await page.locator('.wc-settings-body').first().evaluate(body => { body.scrollTop = 0; });
            await capture(page, 'desktop-ru');
            await item(page, 'settings-search').fill('Отчёты');
            await item(page, 'settings-result-read-receipts').waitFor();
            await capture(page, 'search-ru');
            await item(page, 'settings-search-clear').click();
            await page.setViewportSize({ width: 320, height: 540 });
        }
    }
    await page.context().close();
    console.log('All 26 locale selections and narrow settings layouts passed');
}

try {
    await startFixture();
    browser = await chromium.launch();
    await desktop();
    await phone();
    await widget();
    if (process.argv.includes('--all-locales')) await languages();
    assert.deepEqual(issues, []);
    console.log('Browser settings checks passed');
} catch (error) {
    if (issues.length) console.error(issues);
    throw error;
} finally {
    await browser?.close();
    if (server && server.exitCode === null) {
        const exited = once(server, 'exit');
        server.kill();
        await exited;
    }
    rmSync(dir, { recursive: true, force: true });
}
