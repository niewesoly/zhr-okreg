// No page is wider than the window (no horizontal page scrolling) at 320 / 390 / 768 / 820 / 1024 / 1280 / 1440 px
// plus mockup dimensions (T434 v7): collapsed FAQ question 56 px (longer: text + 20 px), welcome buttons on mobile ≥ 48 px.
// (headless Chrome via CDP, no dependencies). Data: dane/szeroka-tabela.php (wide tables in columns).
// Usage: node szerokosc.mjs <page URL> [<page URL> …]   — exit code 1 at the first wider page.
import { openChrome, sleep } from './chrome.mjs';

const urls = process.argv.slice(2);
const widths = [320, 390, 768, 820, 1024, 1280, 1440];
const { send, ev, load, close } = await openChrome();
let n = 0;
for (const w of widths) {
  await send('Emulation.setDeviceMetricsOverride', { width: w, height: 900, deviceScaleFactor: 1, mobile: w < 992 });
  for (const u of urls) {
    await load(u); await sleep(300);
    const r = await ev(`(() => { const d = document.documentElement; const szer = [...document.querySelectorAll('body *')].filter(e => e.getBoundingClientRect().right > d.clientWidth + 1 && !e.closest('.zo-przewijana, .wp-block-table, [hidden]')).slice(0, 3).map(e => e.tagName + '.' + String(e.className).split(' ')[0]); const krs = [...document.querySelectorAll('.zo-karta-pit__krs, .zo-krs__num')].filter(e => { const q = document.createRange(); q.selectNodeContents(e); const c = e.closest('.zo-karta-pit, .zo-krs'); return q.getBoundingClientRect().right > c.getBoundingClientRect().right - parseFloat(getComputedStyle(c).paddingRight) + 1; }).map(() => 'KRS number wider than its card'); const wym = [...krs, ...[...document.querySelectorAll('.wp-block-details:not(.zo-szukaj):not([open]) > summary')].filter(e => { const z = document.createRange(); z.selectNodeContents(e); return e.offsetHeight > Math.max(56, z.getBoundingClientRect().height + 20) + 1; }).map(e => 'pytanie ' + e.offsetHeight + ' px').concat(d.clientWidth < 576 ? [...document.querySelectorAll('.zo-hero .wp-block-button__link')].filter(e => e.offsetHeight < 48).map(e => 'przycisk powitania ' + e.offsetHeight + ' px') : [])]; return { s: d.scrollWidth, k: d.clientWidth, szer, wym }; })()`);
    if (r.s > r.k) { console.error(`FAIL: ${u} at ${w} px: page ${r.s} px > window ${r.k} px (${r.szer.join(', ')})`); process.exit(1); }
    if (r.wym.length) { console.error(`FAIL: ${u} at ${w} px: ${r.wym.join(', ')}`); process.exit(1); }
    n++;
  }
}
console.log(`OK ${n} (${urls.length} pages × ${widths.join('/')} px)`);
await close();
