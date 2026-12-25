import { open, settle, measure, BASE } from './F-lib.mjs';
const { browser, page, errors } = await open();
await page.goto(BASE + '/test'); await settle(page, 2000);
await page.locator('[id^="conversation-"]').nth(1).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 2000);
const row = async () => { const m = await measure(page); return { messages: m.messages, domNodes: m.domNodes, listeners: Object.values(m.listeners).reduce((a, b) => a + b, 0), observers: m.observers }; };
const out = [await row()];
for (let i = 0; i < 16 && out.at(-1).messages < 150; i++) {
  await page.evaluate(() => { const el = document.querySelector('[data-message-id]').closest('main'); el.scrollTop = 200; el.scrollTop = 0; });
  await settle(page, 1500); out.push(await row());
}
console.log(JSON.stringify(out));
// list growth through "Load more"
await page.goto(BASE + '/test'); await settle(page, 2000);
const list = [await row()];
for (let i = 0; i < 5; i++) { const b = page.getByRole('button', { name: 'Load more' }); if (!(await b.count()) || !(await b.first().isVisible())) break; await b.first().click(); await settle(page, 1500); const m = await measure(page); list.push({ rows: m.rows, domNodes: m.domNodes, chatOpenedListeners: m.listeners['window:chat-opened:false'], total: Object.values(m.listeners).reduce((a, b) => a + b, 0) }); }
console.log(JSON.stringify(list));
await browser.close();
