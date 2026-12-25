import { open, settle, BASE } from './F-lib.mjs';
const { browser, page } = await open();
const focus = () => page.evaluate(() => { const e = document.activeElement; if (!e) return 'null'; const vis = getComputedStyle(e); return `${e.tagName}[${e.getAttribute('aria-label') || e.id || (e.textContent || '').trim().slice(0, 25)}] dialog=${e.closest('[role=dialog]')?.id || e.closest('[role=dialog]')?.getAttribute('aria-modal') || (e.closest('[role=dialog]') ? 'y' : 'n')} ring=${vis.outlineStyle !== 'none' || vis.boxShadow !== 'none'}`; });
const tabs = async (n, shift) => { const out = []; for (let i = 0; i < n; i++) { await page.keyboard.press(shift ? 'Shift+Tab' : 'Tab'); out.push(await focus()); } return out; };
const dialogs = () => page.evaluate(() => [...document.querySelectorAll('[role=dialog]')].filter((d) => d.getClientRects().length).map((d) => ({ id: d.id, modal: d.getAttribute('aria-modal'), label: d.getAttribute('aria-labelledby') })));
await page.goto(BASE + '/test'); await settle(page, 2000);
console.log('TAB list', await tabs(12));
// New chat modal
await page.goto(BASE + '/test'); await settle(page, 1500);
await page.getByRole('button', { name: 'New chat' }).first().focus(); console.log('before', await focus());
await page.keyboard.press('Enter'); await settle(page, 2000);
console.log('modal open: focus', await focus(), await dialogs());
const t = await tabs(20); console.log('tab x20 inside modal; escaped dialog:', t.filter((x) => x.includes('dialog=n')).length, t.filter((x) => x.includes('dialog=n')).slice(0, 4));
await page.keyboard.press('Escape'); await settle(page, 1000);
console.log('after Esc: focus', await focus(), 'open dialogs', await dialogs());
// chat info drawer
await page.goto(BASE + '/test'); await settle(page, 1500);
await page.locator('[id^="conversation-"]').nth(0).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 2000);
console.log('chat opened: focus', await focus());
const info = page.locator('header button, header [role=button], header [tabindex="0"]');
console.log('header focusables', await info.evaluateAll((els) => els.map((e) => e.tagName + ' ' + (e.getAttribute('aria-label') || e.textContent.trim().slice(0, 30)))));
console.log('header click-only wrappers', await page.evaluate(() => [...document.querySelectorAll('header [wire\\:click], header [x-on\\:click], header [\\@click]')].filter((e) => !e.matches('button,a,[tabindex]') && !e.querySelector('button,a,[tabindex]')).map((e) => e.tagName + ' ' + e.textContent.trim().slice(0, 40))));
await page.locator('header').getByRole('button').last().focus(); await page.keyboard.press('Enter'); await page.waitForTimeout(700);
console.log('header menu open, next tabs', await tabs(3));
await page.keyboard.press('Escape'); await page.waitForTimeout(600); console.log('after Esc', await focus());
await page.locator('header').getByText('GroupName').first().click(); await settle(page, 2000);
console.log('info drawer: focus', await focus(), await dialogs());
const d = await tabs(25); console.log('drawer tab x25 escaped:', d.filter((x) => x.includes('dialog=n')).length, d.filter((x) => x.includes('dialog=n')).slice(0, 4));
await page.keyboard.press('Escape'); await settle(page, 1200); console.log('after Esc', await focus(), await dialogs());
// message actions by keyboard
console.log('message action buttons', await page.evaluate(() => [...document.querySelectorAll('[data-message-id] button')].slice(0, 6).map((b) => ({ n: b.getAttribute('aria-label'), vis: getComputedStyle(b).visibility, op: getComputedStyle(b.closest('[class*=opacity]') ?? b).opacity, size: [b.getBoundingClientRect().width, b.getBoundingClientRect().height].map(Math.round) }))));
console.log('targets <24px', await page.evaluate(() => [...document.querySelectorAll('button,a[href]')].filter((e) => { const r = e.getBoundingClientRect(); return r.width && (r.width < 24 || r.height < 24); }).map((e) => (e.getAttribute('aria-label') || e.textContent.trim().slice(0, 20)) + ' ' + Math.round(e.getBoundingClientRect().width) + 'x' + Math.round(e.getBoundingClientRect().height))));
// reduced motion + live region
console.log('live regions', await page.evaluate(() => [...document.querySelectorAll('[aria-live],[role=log],[role=status]')].map((e) => (e.getAttribute('role') || '') + ':' + (e.getAttribute('aria-live') || '') + ':' + e.textContent.trim().slice(0, 20))));
// forced rtl
await page.evaluate(() => { document.documentElement.dir = 'rtl'; }); await page.waitForTimeout(500); await page.screenshot({ path: 'rtl.png' });
await browser.close();
