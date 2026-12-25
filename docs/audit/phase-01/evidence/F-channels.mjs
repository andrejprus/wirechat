import { open, settle, measure, BASE } from './F-lib.mjs';
const { browser, page, errors } = await open();
const openRow = async (i) => { await page.locator('[id^="conversation-"]').nth(i).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 1000); };
for (const path of ['/test', '/widget']) {
    await page.goto(BASE + path); await settle(page, 2000);
    const counts = [];
    for (let i = 0; i < 10; i++) { await openRow(i); const m = await measure(page); counts.push([Object.keys(m.channels).length, Object.values(m.channels).filter((c) => !Object.keys(c).length).length, Object.values(m.listeners).reduce((a, b) => a + b, 0), m.domNodes]); }
    console.log(path, '[channels, emptyChannels, listeners, domNodes]', JSON.stringify(counts));
}
// reconnect: drop and restore the socket, count Livewire update requests
await page.goto(BASE + '/test'); await settle(page, 2000); await openRow(0);
const reqs = [];
page.on('request', (r) => r.method() === 'POST' && r.url().includes('/livewire') && reqs.push((r.postData() ?? '').match(/"method":"[^"]+"/g)));
await page.evaluate(() => window.Echo.connector.pusher.disconnect()); await page.waitForTimeout(1500);
await page.evaluate(() => window.Echo.connector.pusher.connect()); await page.waitForTimeout(6000);
console.log('after reconnect: POSTs', reqs.length, JSON.stringify(reqs));
reqs.length = 0;
await page.evaluate(() => window.dispatchEvent(new Event('online'))); await page.waitForTimeout(4000);
console.log('after online event: POSTs', reqs.length, JSON.stringify(reqs));
console.log(errors.filter((e) => !e.includes('ETag')));
await browser.close();
