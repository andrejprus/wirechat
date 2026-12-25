import { open, settle, measure, BASE } from './F-lib.mjs';
const { browser, page } = await open();
await page.goto(BASE + '/test'); await settle(page, 2000);
await page.locator('[id^="conversation-"]').nth(1).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 2000);
const a = await measure(page);
for (let i = 0; i < 6; i++) { await page.evaluate(() => { const el = document.querySelector('[data-message-id]').closest('main'); el.scrollTop = 200; el.scrollTop = 0; }); await settle(page, 1500); const m = await measure(page); if (m.messages > a.messages) { console.log('messages', a.messages, '->', m.messages, 'observers', a.observers, '->', m.observers); for (const [k, v] of Object.entries(m.listeners)) if (v !== (a.listeners[k] ?? 0)) console.log(k, a.listeners[k] ?? 0, '->', v); break; } }
await browser.close();
