import { open, settle, measure, BASE } from './F-lib.mjs';
import { writeFileSync } from 'node:fs';
const out = {};
const { browser, page, errors } = await open();
const openRow = async (i) => { await page.locator('[id^="conversation-"]').nth(i).click(); await page.waitForSelector('#conversation [data-message-id], [data-message-id]', { state: 'attached' }); await settle(page, 900); };
try {
// full page: wire:navigate between chats
await page.goto(BASE + '/test'); await settle(page, 2000);
out.full_list = await measure(page);
await openRow(0); out.full_first_chat = await measure(page);
for (let i = 0; i < 10; i++) await openRow(i % 2 ? 0 : 1);
out.full_after_10_switches = await measure(page);
for (let i = 0; i < 10; i++) await openRow(i % 2 ? 0 : 1);
out.full_after_20_switches = await measure(page);
out.full_errors = errors.splice(0);
writeFileSync('leak.json', JSON.stringify(out, null, 2));
// widget page
await page.goto(BASE + '/widget'); await settle(page, 2000);
out.widget_initial = await measure(page);
const close = async () => { await page.evaluate(() => window.Livewire.dispatch('closeChatWidget', { force: true })); await settle(page, 900); };
await openRow(0); out.widget_first_open = await measure(page);
await close(); out.widget_first_close = await measure(page);
for (let i = 0; i < 10; i++) { await openRow(i % 2); await close(); }
out.widget_after_10_cycles = await measure(page);
for (let i = 0; i < 10; i++) await openRow(i % 2 ? 0 : 1);
out.widget_after_10_switches = await measure(page);
await close(); out.widget_closed_after_switches = await measure(page);
out.widget_errors = errors.splice(0);
writeFileSync('leak.json', JSON.stringify(out, null, 2));
// wire:navigate away and back
for (let i = 0; i < 5; i++) { await page.click('#go-other'); await page.waitForURL('**/other'); await settle(page, 1000); if (i === 0) out.other_page_1 = await measure(page); await page.click('#go-widget'); await page.waitForURL('**/widget'); await settle(page, 1000); }
out.widget_after_5_navigations = await measure(page);
await openRow(0); out.widget_open_after_navigations = await measure(page);
out.navigate_errors = errors.splice(0);
} catch (e) { out.script_error = String(e).slice(0, 600); out.last_errors = errors.splice(0); await page.screenshot({ path: 'fail.png' }); }
writeFileSync('leak.json', JSON.stringify(out, null, 2));
await browser.close();
