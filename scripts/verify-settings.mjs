// Optional browser smoke test. Requires a Playwright browser, PHP with GD and the local Vite dependencies.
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

const engine = process.argv.find(arg => arg.startsWith('--browser='))?.slice('--browser='.length) ?? 'chromium';
const engines = { chromium, firefox, webkit };
assert.ok(Object.hasOwn(engines, engine), 'Expected --browser=chromium, --browser=firefox or --browser=webkit');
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

async function signIn(width, height, colorScheme = 'light', email = 'alice@example.test') {
    const context = await browser.newContext({ viewport: { width, height }, colorScheme, hasTouch: width < 600 });
    const page = await context.newPage();
    page.setDefaultTimeout(30000);
    // Keep interception active across successive selections, including in Firefox.
    page.on('filechooser', chooser => {
        if (chooser.isMultiple()) issues.push('Expected one image in the settings picker');
    });
    page.on('console', message => {
        if (['error', 'warning'].includes(message.type())) issues.push(message.text());
    });
    page.on('pageerror', error => issues.push(error.message));
    page.on('response', r => { if (r.status() >= 400) issues.push(r.status() + ' ' + r.url()); });
    await page.goto(base + '/login');
    await page.locator('input[name=email]').fill(email);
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
async function focus(page, name) {
    try {
        await page.waitForFunction(key => document.activeElement?.getAttribute('dusk') === key, name);
    } catch (error) {
        const active = await page.evaluate(() => document.activeElement?.getAttribute('dusk') ?? document.activeElement?.tagName);
        throw new Error('Expected focus on ' + name + ', got ' + active, { cause: error });
    }
}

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
    assert.ok(await pageBody.evaluate(view => {
        const save = view.querySelector('[dusk=settings-profile-save]');
        if (!save) return true;
        const rect = save.getBoundingClientRect();
        return rect.bottom <= view.getBoundingClientRect().bottom && rect.height >= 44 &&
            rect.top >= view.querySelector('.wc-settings-body').getBoundingClientRect().bottom &&
            document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2) === save;
    }), 'Save must stay visible and reachable outside the scrolling fields');
    assert.equal(await page.locator('vite-error-overlay, #livewire-error, .livewire-error').count(), 0);
    assert.deepEqual(issues, []);
}

async function capture(page, name, clip) {
    await assertLayout(page);
    if (!screenshots) return;
    mkdirSync(screenshots, { recursive: true });
    await page.screenshot({ path: join(screenshots, name + '.png'), clip, animations: 'disabled' });
}

// An asymmetric, non-square test image makes incorrect centering and lost crops visible.
async function choosePhoto(page, mimeType = 'image/png') {
    const data = await page.evaluate(type => {
        const canvas = document.createElement('canvas');
        canvas.width = 900;
        canvas.height = 600;
        const ctx = canvas.getContext('2d');
        const sky = ctx.createLinearGradient(0, 0, 0, 450);
        sky.addColorStop(0, '#3859b7');
        sky.addColorStop(0.5, '#fa948b');
        sky.addColorStop(1, '#ffe29a');
        ctx.fillStyle = sky;
        ctx.fillRect(0, 0, 900, 600);
        ctx.fillStyle = '#ffefac';
        ctx.beginPath();
        ctx.arc(530, 210, 77, 0, Math.PI * 2);
        ctx.fill();
        for (const [color, path] of [
            ['#ae668b', 'M0 400L180 180L360 345L435 274L515 325L735 185L900 314V600H0Z'],
            ['#614585', 'M0 255L212 335L304 303L517 388L716 268L900 336V600H0Z'],
            ['#2b3671', 'M0 315L213 430L481 380L546 402L784 326L900 444V600H0Z'],
            ['#192653', 'M0 365L277 451L356 415L694 523L900 410V600H0Z'],
        ]) {
            ctx.fillStyle = color;
            ctx.fill(new Path2D(path));
        }
        return canvas.toDataURL(type).split(',')[1];
    }, mimeType);
    const [chooser] = await Promise.all([page.waitForEvent('filechooser'), item(page, 'settings-photo-choose').click()]);
    await chooser.setFiles({ name: 'landscape.' + mimeType.split('/')[1], mimeType, buffer: Buffer.from(data, 'base64') });
    await focus(page, 'settings-photo-crop');
    return item(page, 'settings-photo-crop');
}

async function pixels(locator) {
    return locator.evaluate(async element => {
        if (element instanceof HTMLImageElement) {
            await element.decode();
            if (element.naturalWidth !== 512 || element.naturalHeight !== 512) throw new Error('Unexpected image dimensions');
        }
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 32;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(element, 0, 0, 32, 32);
        return [...ctx.getImageData(0, 0, 32, 32).data];
    });
}

async function photos() {
    const other = await signIn(1000, 740, 'light', 'bob@example.test');
    const page = await signIn(1280, 820);
    const peer = other.locator('[id^=conversation-] a').filter({ hasText: 'Alice Adams' }).first();
    const search = other.locator('#chats-search-field');
    await peer.waitFor();
    assert.equal(await peer.locator('img').count(), 0);
    const get = name => item(page, name);
    const avatar = dialog(page).locator('.wc-settings-picture img:visible');
    const edit = async () => {
        await get('settings-edit-profile').click();
        await focus(page, 'settings-profile-name');
    };
    const save = async () => {
        await get('settings-profile-save').click();
        await focus(page, 'settings-edit-profile');
        await assertLayout(page);
    };
    await open(page);
    await get('settings-search').fill('photo');
    await get('settings-result-profile').click();
    await focus(page, 'settings-profile-name');
    const posts = [];
    page.on('request', request => { if (request.method() === 'POST') posts.push(request.url()); });
    const input = page.locator('[dusk=settings-photo-file]');
    await input.setInputFiles({ name: 'invalid.png', mimeType: 'image/png', buffer: Buffer.from('not a picture') });
    await get('settings-photo-invalid').waitFor();
    assert.ok(await get('settings-profile-save').isDisabled());
    await get('settings-photo-undo').click();
    await focus(page, 'settings-photo-choose');
    assert.ok(await get('settings-profile-save').isEnabled());
    await input.setInputFiles({ name: 'huge.jpg', mimeType: 'image/jpeg', buffer: Buffer.alloc(8 * 1024 * 1024 + 1) });
    await get('settings-photo-invalid').waitFor();
    await choosePhoto(page, 'image/webp');
    assert.ok(!await get('settings-photo-invalid').isVisible());
    await get('settings-photo-undo').click();
    await focus(page, 'settings-photo-choose');
    await choosePhoto(page, 'image/jpeg');
    assert.deepEqual(posts, [], 'files and crop must stay on the device until Save');
    await page.keyboard.press('Escape');
    await focus(page, 'settings-result-profile');
    await get('settings-search').focus();
    await page.keyboard.press('Enter');
    await focus(page, 'settings-profile-name');
    await page.keyboard.press('Escape');
    await focus(page, 'settings-search');
    await get('settings-search-clear').click();
    await edit();
    assert.equal(await get('settings-photo-current').count(), 0);
    assert.equal(await get('settings-photo-crop').count(), 0);

    const crop = await choosePhoto(page);
    const start = await pixels(crop);
    await page.keyboard.press('Shift+ArrowLeft');
    const moved = await pixels(crop);
    assert.notDeepEqual(moved, start);
    const zoom = get('settings-photo-zoom');
    await zoom.press('PageUp');
    assert.ok(Number(await zoom.inputValue()) > 1);
    const closer = await pixels(crop);
    assert.notDeepEqual(closer, moved);
    const box = await crop.boundingBox();
    await page.mouse.move(box.x + 80, box.y + 80);
    await page.mouse.down();
    await page.mouse.move(box.x + 71, box.y + 84, { steps: 4 });
    await page.mouse.up();
    const framed = await pixels(crop);
    assert.notDeepEqual(framed, closer);
    await capture(page, 'photo-crop');
    await get('settings-profile-name').fill('  ');
    await get('settings-profile-save').click();
    await focus(page, 'settings-profile-name');
    await dialog(page).locator('[role=alert]:visible').waitFor();
    assert.deepEqual(await pixels(crop), framed, 'invalid name must preserve the crop');
    await get('settings-profile-name').fill('Alice Adams');
    await save();
    const saved = await pixels(avatar);
    for (const offset of [0, 31, 31 * 32, 32 * 32 - 1]) {
        assert.ok(saved.slice(offset * 4, offset * 4 + 3).every(value => value >= 250), 'hidden corners must be blank');
    }
    const difference = saved.reduce((sum, value, i) => sum + Math.abs(value - framed[i]), 0) / saved.length;
    assert.ok(difference < 5, 'saved JPEG differs from the preview by ' + difference);
    const first = await avatar.getAttribute('src');
    await capture(page, 'photo-saved');
    await page.reload();
    await open(page);
    assert.equal(await avatar.getAttribute('src'), first);
    await search.fill('Alice');
    const peerPhoto = peer.locator('img[src="' + first + '"]');
    await peerPhoto.waitFor({ state: 'attached' });
    await peerPhoto.waitFor();
    assert.deepEqual(await pixels(peerPhoto), saved);
    await other.reload();
    assert.deepEqual(await pixels(peerPhoto), saved);
    await edit();
    await get('settings-photo-remove').click();
    await focus(page, 'settings-photo-undo');
    assert.ok(!await get('settings-photo-current').isVisible());
    await get('settings-photo-undo').click();
    assert.equal(await get('settings-photo-current').getAttribute('src'), first);
    await choosePhoto(page, 'image/webp');
    await save();
    await page.waitForFunction(old => {
        const src = document.querySelector('.wc-settings-picture img')?.getAttribute('src');
        return src && src !== old;
    }, first);
    const second = await avatar.getAttribute('src');
    assert.equal((await page.request.get(base + first)).status(), 404);
    await search.fill('Alice');
    const replacement = peer.locator('img[src="' + second + '"]');
    await replacement.waitFor();
    assert.deepEqual(await pixels(replacement), await pixels(avatar));
    await edit();
    await get('settings-photo-remove').click();
    await save();
    await avatar.waitFor({ state: 'hidden' });
    assert.equal((await page.request.get(base + second)).status(), 404);
    await search.clear();
    await replacement.waitFor({ state: 'detached' });
    await peer.locator('svg.rounded-full:visible').first().waitFor();
    await other.context().close();
    await page.reload();
    await open(page);
    assert.equal(await avatar.count(), 0);
    assert.deepEqual(issues, []);
    await page.context().close();
    console.log('Private profile photos, local preview, cancellation, keyboard and drag crop, validation, peer visibility, replacement and removal passed');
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
    await dialog(page).locator('[role=alert]:visible').waitFor();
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
    await item(page, 'settings-search').fill('фото');
    await item(page, 'settings-result-profile').click();
    await focus(page, 'settings-profile-name');
    const crop = await choosePhoto(page);
    const box = await crop.boundingBox();
    const before = await pixels(crop);
    if (engine === 'chromium') {
        const touch = await page.context().newCDPSession(page);
        for (const [type, dx] of [['touchStart', 0], ['touchMove', -18], ['touchEnd', 0]]) {
            const touchPoints = type === 'touchEnd' ? [] : [{ x: box.x + 80 + dx, y: box.y + 80 }];
            await touch.send('Input.dispatchTouchEvent', { type, touchPoints });
        }
        await touch.detach();
    } else {
        await crop.press('Shift+ArrowLeft');
    }
    assert.notDeepEqual(await pixels(crop), before);
    await capture(page, 'phone-crop-ru');
    await page.setViewportSize({ width: 320, height: 480 });
    await capture(page, 'small-crop-ru');
    await page.setViewportSize({ width: 390, height: 844 });
    await item(page, 'settings-back').click();
    await focus(page, 'settings-result-profile');
    await item(page, 'settings-search-clear').click();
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
    await item(page, 'settings-edit-profile').click();
    await focus(page, 'settings-profile-name');
    await choosePhoto(page);
    await capture(page, 'widget-crop', { x: 15, y: 15, width: 394, height: 600 });
    await page.locator('html').evaluate(html => html.classList.remove('dark'));
    await capture(page, 'widget-crop-light', { x: 15, y: 15, width: 394, height: 600 });
    await page.locator('html').evaluate(html => html.classList.add('dark'));
    await item(page, 'settings-profile-save').click();
    await focus(page, 'settings-edit-profile');
    await dialog(page).locator('.wc-settings-picture img:visible').waitFor();
    await item(page, 'settings-edit-profile').click();
    await focus(page, 'settings-profile-name');
    await item(page, 'settings-photo-remove').click();
    await item(page, 'settings-profile-save').click();
    await focus(page, 'settings-edit-profile');
    await dialog(page).locator('.wc-settings-picture img').waitFor({ state: 'detached' });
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
        await item(page, 'settings-edit-profile').click();
        await focus(page, 'settings-profile-name');
        await choosePhoto(page);
        await assertLayout(page);
        assert.doesNotMatch(await dialog(page).innerText(), /(?:wirechat::|app::)/);
        if (locale === 'ru') {
            await page.setViewportSize({ width: 1280, height: 820 });
            await item(page, 'settings-photo-zoom').press('PageUp');
            await capture(page, 'desktop-crop-ru');
            await page.setViewportSize({ width: 320, height: 540 });
        }
        await item(page, 'settings-back').click();
        await focus(page, 'settings-edit-profile');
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
    const options = {};
    if (engine === 'firefox' && process.platform === 'darwin') {
        // Firefox looks up the macOS profile directory even with a temporary Playwright profile.
        const home = join(dir, 'firefox-home');
        for (const path of ['Library/Application Support/Firefox', 'Desktop', 'Documents', 'Downloads']) {
            mkdirSync(join(home, path), { recursive: true });
        }
        options.env = { ...process.env, HOME: home, CFFIXED_USER_HOME: home };
    }
    browser = await engines[engine].launch(options);
    await photos();
    if (!process.argv.includes('--photos-only')) {
        await desktop();
        await phone();
        await widget();
        if (process.argv.includes('--all-locales')) await languages();
    }
    assert.deepEqual(issues, []);
    console.log('Browser settings checks passed in ' + engine);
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
    rmSync(dir, { recursive: true, force: true, maxRetries: 5 });
}
