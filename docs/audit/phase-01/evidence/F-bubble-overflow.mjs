// Usage: node F-bubble-overflow.mjs  (server and data as described in F-seed.php). Opens chats by URL and compares
// each bubble's box with its descendants' boxes.
import { open, settle, BASE } from './F-lib.mjs';
const out = [];
for (const [width, height, mobile] of [[1280, 800, false], [375, 812, true]]) {
  const { browser, page } = await open({ width, height, mobile });
  for (const id of [41, 1, 2]) {
    await page.goto(`${BASE}/test/${id}`); await page.waitForSelector('[data-message-id]', { state: 'attached' }); await settle(page, 2000);
    const r = await page.evaluate(() => {
      const bubbles = [...document.querySelectorAll('[data-message-id] *')].filter((e) => /rounded-(3xl|2xl)|rounded-\[/.test(String(e.className)) && getComputedStyle(e).backgroundColor !== 'rgba(0, 0, 0, 0)' && e.getBoundingClientRect().height > 25);
      const bad = [];
      for (const b of bubbles) { const bb = b.getBoundingClientRect(); for (const d of b.querySelectorAll('*')) { const db = d.getBoundingClientRect(); const over = Math.round(Math.max(db.right - bb.right, bb.left - db.left)); if (db.width && over > 1) bad.push({ over, tag: d.tagName, text: d.textContent.trim().slice(0, 30), bubbleWidth: Math.round(bb.width), elWidth: Math.round(db.width) }); } }
      const m = document.querySelector('[data-message-id]').closest('main');
      return { bubbles: bubbles.length, overflowing: bad.length, sample: bad.slice(0, 5), listScrollWidth: m.scrollWidth, listClientWidth: m.clientWidth, docScrollWidth: document.documentElement.scrollWidth, viewport: document.documentElement.clientWidth };
    });
    out.push({ width, chat: id, ...r });
    await page.screenshot({ path: `b-${width}-${id}.png` });
  }
  await browser.close();
}
console.log(JSON.stringify(out, null, 1));
