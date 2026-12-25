import { open, settle, BASE } from './F-lib.mjs';
import { spawn } from 'node:child_process';
const W = process.env.WC_ROOT; // prepared copy of the repo, see F-seed.php
let reverb;
const start = async () => { reverb = spawn('php', ['artisan', 'reverb:start', '--host=127.0.0.1', '--port=8858'], { cwd: W, stdio: 'ignore' }); await new Promise((r) => setTimeout(r, 5000)); };
const stop = async () => { const done = new Promise((r) => reverb.once('exit', r)); reverb.kill('SIGTERM'); await done; };
await start();
try {
const { browser, page, errors } = await open();
const state = () => page.evaluate(() => window.Echo.connector.pusher.connection.state);
const subs = () => page.evaluate(() => Object.entries(window.Echo.connector.channels).map(([n, c]) => [n.replace(/participant\..*/, 'participant'), !!c.subscription.subscribed, Object.keys(c.subscription.callbacks._callbacks).filter((k) => !k.includes('pusher')).length]));
await page.goto(BASE + '/test'); await settle(page, 3000);
const openRow = async (i) => { await page.locator('[id^="conversation-"]').nth(i).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 1500); };
for (const i of [2, 3, 4, 5, 1]) await openRow(i);
console.log('state', await state(), 'subscriptions after 5 chats [name, subscribed, eventsWithListeners]', JSON.stringify(await subs()));
// second user sends into the open chat
const other = await open();
await other.page.goto(BASE + '/test/' + page.url().split('/').pop()).catch(() => {});
await other.browser.close();
const reqs = [];
page.on('request', (r) => r.method() === 'POST' && r.url().includes('/livewire') && reqs.push(((r.postData() ?? '').match(/"method":"[^"]+"/g) ?? []).join()));
await stop(); await page.waitForTimeout(3000);
console.log('reverb stopped: state', await state());
await start(); await page.waitForTimeout(20000);
console.log('reverb restarted: state', await state(), 'Livewire POSTs', reqs.length, JSON.stringify(reqs));
console.log(errors.filter((e) => !/ETag|preload|WebSocket/.test(e)).slice(0, 6));
await browser.close();
} finally { await stop(); }
