// Żadna strona nie jest szersza niż okno (bez poziomego przewijania strony) przy 390 / 768 / 1280 / 1440 px
// oraz wymiary z makiet (T434 v7): zwinięte pytanie FAQ 56 px (dłuższe: tekst + 20 px), przyciski powitania na telefonie ≥ 48 px.
// (headless Chrome przez CDP, bez zależności). Dane: dane/szeroka-tabela.php (szerokie tabele w kolumnach).
// Użycie: node szerokosc.mjs <adres strony> [<adres strony> …]   — kod 1 przy pierwszej szerszej stronie.
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const adresy = process.argv.slice(2);
const szerokosci = [390, 768, 1280, 1440];
const sleep = ms => new Promise(r => setTimeout(r, ms));
const profil = mkdtempSync(join(tmpdir(), 'zo-szer-'));
const chrome = spawn(process.env.CHROME || 'google-chrome', ['--headless=new', '--remote-debugging-port=0', `--user-data-dir=${profil}`, '--no-first-run', 'about:blank'], { stdio: ['ignore', 'ignore', 'pipe'] });
const wsUrl = await new Promise((res, rej) => { chrome.stderr.on('data', d => { const m = String(d).match(/ws:\/\/\S+/); if (m) res(m[0]); }); setTimeout(() => rej(new Error('Chrome nie wystartował')), 15000); });
const cel = await (await fetch(wsUrl.replace('ws://', 'http://').replace(/\/devtools\/browser\/.*/, '/json/new?about:blank'), { method: 'PUT' })).json();
const ws = new WebSocket(cel.webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r));
let id = 0; const pending = new Map(); let onLoad = null;
ws.addEventListener('message', e => { const m = JSON.parse(e.data); if (m.id && pending.has(m.id)) { pending.get(m.id)(m.result); pending.delete(m.id); } if (m.method === 'Page.loadEventFired' && onLoad) { onLoad(); onLoad = null; } });
const send = (method, params = {}) => new Promise(r => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const koniec = kod => { ws.close(); chrome.on('exit', () => { rmSync(profil, { recursive: true, force: true, maxRetries: 5 }); process.exit(kod); }); chrome.kill(); };
await send('Page.enable');
let n = 0;
for (const w of szerokosci) {
  await send('Emulation.setDeviceMetricsOverride', { width: w, height: 900, deviceScaleFactor: 1, mobile: w < 992 });
  for (const u of adresy) {
    await new Promise(r => { onLoad = r; send('Page.navigate', { url: u }); }); await sleep(300);
    const r = (await send('Runtime.evaluate', { expression: `(() => { const d = document.documentElement; const szer = [...document.querySelectorAll('body *')].filter(e => e.getBoundingClientRect().right > d.clientWidth + 1 && !e.closest('.zo-przewijana, .wp-block-table, [hidden]')).slice(0, 3).map(e => e.tagName + '.' + String(e.className).split(' ')[0]); const wym = [...document.querySelectorAll('.wp-block-details:not(.zo-szukaj):not([open]) > summary')].filter(e => { const z = document.createRange(); z.selectNodeContents(e); return e.offsetHeight > Math.max(56, z.getBoundingClientRect().height + 20) + 1; }).map(e => 'pytanie ' + e.offsetHeight + ' px').concat(d.clientWidth < 576 ? [...document.querySelectorAll('.zo-hero .wp-block-button__link')].filter(e => e.offsetHeight < 48).map(e => 'przycisk powitania ' + e.offsetHeight + ' px') : []); return { s: d.scrollWidth, k: d.clientWidth, szer, wym }; })()`, returnByValue: true })).result.value;
    if (r.s > r.k) { console.error(`FAIL: ${u} przy ${w} px: strona ${r.s} px > okno ${r.k} px (${r.szer.join(', ')})`); koniec(1); await new Promise(() => {}); }
    if (r.wym.length) { console.error(`FAIL: ${u} przy ${w} px: ${r.wym.join(', ')}`); koniec(1); await new Promise(() => {}); }
    n++;
  }
}
console.log(`OK ${n} (${adresy.length} stron × ${szerokosci.join('/')} px)`);
koniec(0);
