// Visual regression + axe (CDP, no dependencies). Each URL × 390/1440: full-page screenshot, pixel diff against the baseline, axe.
// Usage: node bin/testy/regresja.mjs --adresy PLIK --baza KATALOG --wyniki KATALOG [--ustal-baze] [--prog 0.5] [--axe axe.min.js]
//   --ustal-baze  saves the screenshots as a new baseline (no comparison);  --prog  allowed % of differing pixels (default 0,5).
//   --widths 390,768,1024  viewport widths in px (default 390,1440).
// Output: KATALOG/raport.md; exit code 1 when the threshold is exceeded, the baseline is missing or axe > 0.
import { spawn } from 'node:child_process';
import { mkdtempSync, mkdirSync, readFileSync, writeFileSync, existsSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const a = process.argv.slice(2);
const opt = k => { const i = a.indexOf(k); return i >= 0 ? a[i + 1] : undefined; };
const urls = readFileSync(opt('--adresy'), 'utf8').split('\n').map(s => s.trim()).filter(s => s && !s.startsWith('#'));
const baseDir = opt('--baza'); const results = opt('--wyniki'); const threshold = +(opt('--prog') ?? 0.5);
const settle = a.includes('--ustal-baze'); const axeFile = opt('--axe');
const widths = (opt('--widths') ?? '390,1440').split(',').map(Number);
mkdirSync(settle ? baseDir : results, { recursive: true });
const sleep = ms => new Promise(r => setTimeout(r, ms));
const fileName = (u, w) => ((new URL(u).pathname + new URL(u).search).replace(/[^a-z0-9]+/gi, '_').replace(/^_|_$/g, '') || 'glowna') + `-${w}.png`;

const port = 9500 + Math.floor(Math.random() * 300);
const dir = mkdtempSync(join(tmpdir(), 'zo-regression-'));
const chrome = spawn('google-chrome', ['--headless=new', '--disable-gpu', '--hide-scrollbars', `--remote-debugging-port=${port}`, `--user-data-dir=${dir}`, 'about:blank'], { stdio: 'ignore' });
let wsUrl;
for (let i = 0; i < 80 && !wsUrl; i++) { try { wsUrl = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find(t => t.type === 'page')?.webSocketDebuggerUrl; } catch { /* start */ } if (!wsUrl) await sleep(150); }
const ws = new WebSocket(wsUrl); await new Promise(r => ws.addEventListener('open', r, { once: true }));
let id = 0; const pending = new Map(); let onLoad = null;
ws.addEventListener('message', e => { const m = JSON.parse(e.data); if (m.id && pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.rej(new Error(m.error.message)) : p.res(m.result); } else if (m.method === 'Page.loadEventFired' && onLoad) onLoad(); });
const send = (method, params = {}) => new Promise((res, rej) => { const i = ++id; pending.set(i, { res, rej }); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async e => (await send('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true })).result.value;
await send('Page.enable');
await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
const axeSrc = axeFile ? readFileSync(axeFile, 'utf8') : null;

// Difference of two PNGs computed in the browser (canvas): % of pixels differing by more than 16 on any channel.
async function diffRatio(p1, p2) {
  await send('Page.navigate', { url: 'about:blank' }); await sleep(200);
  const b1 = readFileSync(p1).toString('base64'); const b2 = readFileSync(p2).toString('base64');
  return ev(`(async()=>{const l=s=>new Promise(r=>{const i=new Image();i.onload=()=>r(i);i.src='data:image/png;base64,'+s});const [x,y]=await Promise.all([l(${JSON.stringify(b1)}),l(${JSON.stringify(b2)})]);
    const w=Math.max(x.width,y.width),h=Math.max(x.height,y.height);const c=n=>{const k=document.createElement('canvas');k.width=w;k.height=h;const g=k.getContext('2d');g.fillStyle='#f0f';g.fillRect(0,0,w,h);g.drawImage(n,0,0);return g.getImageData(0,0,w,h).data};
    const d1=c(x),d2=c(y);let r=0;for(let i=0;i<d1.length;i+=4){if(Math.abs(d1[i]-d2[i])>16||Math.abs(d1[i+1]-d2[i+1])>16||Math.abs(d1[i+2]-d2[i+2])>16)r++}return {proc:100*r/(w*h),rozmiar:x.width+'×'+x.height+(x.height!==y.height?' (baza '+y.width+'×'+y.height+')':'')}})()`);
}

const rows = []; let error = false;
for (const u of urls) for (const w of widths) {
  await send('Page.navigate', { url: 'about:blank' }); await sleep(200); // the same sequence in baseline and comparison mode
  await send('Emulation.setDeviceMetricsOverride', { width: w, height: 900, deviceScaleFactor: 1, mobile: w < 992 });
  await new Promise(r => { onLoad = r; send('Page.navigate', { url: u }); });
  await ev('(async()=>{scrollTo(0,document.body.scrollHeight);await new Promise(r=>setTimeout(r,1200));scrollTo(0,0);await document.fonts.ready;return 1})()');
  let axe = '—';
  if (axeSrc) {
    await ev(`(()=>{const s=document.createElement('script');s.textContent=${JSON.stringify(axeSrc)};document.head.append(s);return 1})()`);
    const v = JSON.parse(await ev(`axe.run({runOnly:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa','best-practice']}).then(x=>JSON.stringify(x.violations.map(v=>v.id+'×'+v.nodes.length)))`));
    axe = v.length ? v.join(', ') : '0'; if (v.length) error = true;
  }
  // Second load in a window as tall as the whole page: no resize after load (stable fractional layouts).
  const h = await ev('document.documentElement.scrollHeight');
  await send('Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile: w < 992 });
  await new Promise(r => { onLoad = r; send('Page.navigate', { url: u }); });
  await ev('(async()=>{await document.fonts.ready;await Promise.race([Promise.all([...document.images].map(i=>i.complete?1:new Promise(r=>{i.onload=i.onerror=r}))),new Promise(r=>setTimeout(r,3000))]);return 1})()');
  await sleep(600);
  const png = Buffer.from((await send('Page.captureScreenshot', { format: 'png' })).data, 'base64');
  const file = fileName(u, w);
  if (settle) { writeFileSync(join(baseDir, file), png); rows.push(`| ${u} | ${w} | baza zapisana | ${axe} |`); continue; }
  writeFileSync(join(results, file), png);
  if (!existsSync(join(baseDir, file))) { error = true; rows.push(`| ${u} | ${w} | ✘ brak bazy | ${axe} |`); continue; }
  const r = await diffRatio(join(results, file), join(baseDir, file));
  const ok = r.proc <= threshold; if (!ok) error = true;
  rows.push(`| ${u} | ${w} | ${ok ? '✔' : '✘'} ${r.proc.toFixed(2)} % (${r.rozmiar}) | ${axe} |`);
}
const report = `# Regresja wizualna + axe\n\n${new Date().toISOString()} · próg ${threshold} % · ${settle ? 'ustalenie bazy' : 'porównanie z bazą ' + baseDir}\n\n| Adres | Szer. | Różnica | axe |\n|---|---|---|---|\n${rows.join('\n')}\n`;
writeFileSync(join(settle ? baseDir : results, 'raport.md'), report);
console.log(report);
ws.close(); chrome.kill(); await sleep(300); rmSync(dir, { recursive: true, force: true });
process.exit(error ? 1 : 0);
