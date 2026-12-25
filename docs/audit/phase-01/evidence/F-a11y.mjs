import { open, settle, BASE } from './F-lib.mjs';
import { readFileSync, writeFileSync } from 'node:fs';
const axe = readFileSync('node_modules/axe-core/axe.min.js', 'utf8');
const results = [], overflow = [];
async function scan(page, label) {
  await page.addScriptTag({ content: axe });
  const r = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] })).violations.map((v) => ({ id: v.id, impact: v.impact, n: v.nodes.length, sample: v.nodes.slice(0, 3).map((x) => x.target.join(' ') + ' :: ' + (x.any[0]?.message ?? '').slice(0, 140)) })));
  results.push({ label, violations: r });
  overflow.push({ label, ...(await page.evaluate(() => {
    const w = document.documentElement.clientWidth;
    const out = [...document.querySelectorAll('body *')].filter((e) => { const b = e.getBoundingClientRect(); return b.width && b.right > w + 1 && b.left < w && getComputedStyle(e).visibility !== 'hidden'; });
    return { viewport: w, docScrollWidth: document.documentElement.scrollWidth, offscreenRight: out.length, sample: out.slice(0, 3).map((e) => e.tagName + '.' + String(e.className).slice(0, 80)) };
  })) });
}
for (const [vp, width, height, mobile] of [['desktop', 1280, 800, false], ['mobile', 375, 812, true]]) {
  for (const scheme of ['light', 'dark']) {
    const { browser, page } = await open({ width, height, mobile, scheme });
    const tag = `${vp}-${scheme}`;
    await page.goto(BASE + '/test'); await settle(page); await scan(page, tag + ' chat list');
    await page.locator('[id^="conversation-"]').nth(0).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 2000); await scan(page, tag + ' group chat (long names)');
    if (scheme === 'light') await page.screenshot({ path: `${vp}-group.png` });
    await page.goto(BASE + '/test'); await settle(page);
    await page.locator('[id^="conversation-"]').nth(1).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 1500); await scan(page, tag + ' private chat');
    await page.goto(BASE + '/widget'); await settle(page); await scan(page, tag + ' widget list');
    await page.locator('[id^="conversation-"]').nth(1).click(); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 1500); await scan(page, tag + ' widget chat');
    if (tag === 'mobile-light') await page.screenshot({ path: 'mobile-widget.png' });
    await browser.close();
  }
}
writeFileSync('axe.json', JSON.stringify({ results, overflow }, null, 1));
const agg = {};
for (const r of results) for (const v of r.violations) { agg[v.id] ??= { impact: v.impact, pages: [], max: 0, sample: v.sample }; agg[v.id].pages.push(r.label); agg[v.id].max = Math.max(agg[v.id].max, v.n); }
for (const [k, v] of Object.entries(agg)) console.log(k, v.impact, 'max', v.max, 'pages', v.pages.length + '/' + results.length, JSON.stringify(v.sample).slice(0, 700), v.pages.slice(0, 4));
for (const o of overflow) if (o.offscreenRight || o.docScrollWidth > o.viewport) console.log('OVERFLOW', JSON.stringify(o));
