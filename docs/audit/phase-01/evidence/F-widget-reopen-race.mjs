import { open, settle, BASE } from './F-lib.mjs';
const { browser, page, errors } = await open();
page.on('pageerror', (e) => console.log('STACK', e.stack?.split('\n').slice(0, 4).join(' / ').slice(0, 500)));
await page.goto(BASE + '/widget'); await settle(page, 2000);
const state = () => page.evaluate(() => { const w = window.Livewire.all().find((c) => c.name === 'wirechat'); return { messages: document.querySelectorAll('[data-message-id]').length, selected: w?.$wire.selectedConversationId, components: Object.keys(w?.$wire.widgetComponents ?? {}).length, placeholderShown: !document.querySelector('#conversation') }; });
const row = (i) => page.locator('[id^="conversation-"]').nth(i);
for (const [a, b] of [[1, 0], [1, 1], [0, 1]]) {
  for (const delay of [50, 150]) {
    await page.goto(BASE + '/widget'); await settle(page, 2000);
    await row(a).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 1500);
    await page.evaluate(() => window.Livewire.dispatch('closeChatWidget', { force: true }));
    await page.waitForTimeout(delay); await row(b).click(); await settle(page, 5000);
    console.log(`row ${a} close, row ${b} after ${delay}ms ->`, JSON.stringify(await state()));
    if (a === 1 && b === 0 && delay === 50) await page.screenshot({ path: 'race.png' });
    await row(b).click(); await settle(page, 3000); console.log('   clicked again ->', JSON.stringify(await state()));
  }
}
await browser.close();
