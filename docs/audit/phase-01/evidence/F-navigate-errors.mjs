import { open, settle, BASE } from './F-lib.mjs';
const { browser, page, errors } = await open();
const openRow = async (i) => { await page.locator('[id^="conversation-"]').nth(i).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 1200); };
const n = () => errors.splice(0).filter((x) => x.startsWith('pageerror')).length;
for (let run = 0; run < 3; run++) {
  await page.goto(BASE + '/test'); await settle(page, 2000); n();
  const r = [];
  for (const i of [0,1,2,3,4,5,6,7,8]) { await openRow(i); const e = n(); r.push(e);
    if (e && run === 0 && !globalThis.shot) { globalThis.shot = 1; await page.screenshot({ path: 'after-nav-error.png' });
      await page.getByRole('button', { name: 'More options' }).first().click(); await page.waitForTimeout(800);
      console.log('after error: menu', await page.evaluate(() => [...document.querySelectorAll('[x-show="open"]')].map((x) => getComputedStyle(x).display)), 'clickErrors', n(), await page.evaluate(() => ({ rows: document.querySelectorAll('[id^="conversation-"]').length, headings: document.querySelectorAll('h2').length })));
      await page.keyboard.press('Escape'); await page.waitForTimeout(500);
    }
  }
  console.log('run', run, 'pageerrors per click', JSON.stringify(r));
}
await browser.close();
