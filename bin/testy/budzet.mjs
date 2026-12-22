// Performance budget (CDP, no dependencies): cold load, 390 px, CPU ×4, „Slow 4G” network, N runs, median.
// Usage: node bin/testy/budzet.mjs [--przebiegi 3] URL...   Output: Markdown table on stdout, exit code 1 when a target is exceeded.
// Targets: LCP ≤ 2500 ms, CLS 0 (≤ 0,001), home page transfer ≤ 500 KB, JS ≤ 30 KB, 0 third-party domains, no jQuery.
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const argv = process.argv.slice(2);
let runs = 3;
if (argv[0] === '--przebiegi') { runs = +argv[1]; argv.splice(0, 2); }
const sleep = ms => new Promise(r => setTimeout(r, ms));
const median = a => [...a].sort((x, y) => x - y)[Math.floor(a.length / 2)];

async function measure(url) {
  const port = 9300 + Math.floor(Math.random() * 600);
  const dir = mkdtempSync(join(tmpdir(), 'zo-budget-'));
  const chrome = spawn('google-chrome', ['--headless=new', '--disable-gpu', `--remote-debugging-port=${port}`, `--user-data-dir=${dir}`, 'about:blank'], { stdio: 'ignore' });
  let ws;
  try {
    let wsUrl;
    for (let i = 0; i < 80 && !wsUrl; i++) { try { wsUrl = (await (await fetch(`http://127.0.0.1:${port}/json/list`)).json()).find(t => t.type === 'page')?.webSocketDebuggerUrl; } catch { /* start */ } if (!wsUrl) await sleep(150); }
    ws = new WebSocket(wsUrl); await new Promise(r => ws.addEventListener('open', r, { once: true }));
    let id = 0; const pending = new Map(); let onLoad = null; const requests = new Map();
    ws.addEventListener('message', e => {
      const m = JSON.parse(e.data);
      if (m.id && pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.rej(new Error(m.error.message)) : p.res(m.result); return; }
      if (m.method === 'Page.loadEventFired' && onLoad) onLoad();
      if (m.method === 'Network.responseReceived') requests.set(m.params.requestId, { url: m.params.response.url, typ: m.params.type, bajty: 0 });
      if (m.method === 'Network.loadingFinished' && requests.has(m.params.requestId)) requests.get(m.params.requestId).bajty = m.params.encodedDataLength;
    });
    const send = (method, params = {}) => new Promise((res, rej) => { const i = ++id; pending.set(i, { res, rej }); ws.send(JSON.stringify({ id: i, method, params })); });
    await send('Page.enable'); await send('Network.enable');
    await send('Network.setCacheDisabled', { cacheDisabled: true });
    await send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 1.6 * 1024 * 1024 / 8, uploadThroughput: 750 * 1024 / 8 });
    await send('Emulation.setCPUThrottlingRate', { rate: 4 });
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 2, mobile: true });
    await send('Page.addScriptToEvaluateOnNewDocument', { source: `window.__zo={lcp:0,cls:0,tbt:0};new PerformanceObserver(l=>{for(const e of l.getEntries())window.__zo.lcp=e.startTime}).observe({type:'largest-contentful-paint',buffered:true});new PerformanceObserver(l=>{for(const e of l.getEntries())if(!e.hadRecentInput)window.__zo.cls+=e.value}).observe({type:'layout-shift',buffered:true});new PerformanceObserver(l=>{for(const e of l.getEntries())window.__zo.tbt+=Math.max(0,e.duration-50)}).observe({type:'longtask',buffered:true});` });
    await new Promise(r => { onLoad = r; send('Page.navigate', { url }); });
    await sleep(3000);
    const w = (await send('Runtime.evaluate', { expression: 'JSON.stringify(window.__zo)', returnByValue: true })).result.value;
    const { lcp, cls, tbt } = JSON.parse(w);
    const host = new URL(url).host;
    const r = [...requests.values()];
    const sum = t => Math.round(r.filter(x => !t || x.typ === t).reduce((a, x) => a + x.bajty, 0) / 1024);
    return { lcp: Math.round(lcp), cls, tbt: Math.round(tbt), kb: sum(), js: sum('Script'), css: sum('Stylesheet'), fonty: sum('Font'), obrazy: sum('Image'), zadania: r.length, obce: r.filter(x => /^https?:/.test(x.url) && new URL(x.url).host !== host).map(x => new URL(x.url).host), jquery: r.some(x => /jquery/i.test(x.url)) };
  } finally {
    try { ws?.close(); } catch { /* end */ }
    chrome.kill(); await sleep(300); rmSync(dir, { recursive: true, force: true });
  }
}

let error = false;
console.log('| URL | LCP ms | CLS | TBT ms | Total KB | JS KB | CSS KB | Fonts KB | Images KB | Requests | Third-party domains | jQuery | Targets |');
console.log('|---|---|---|---|---|---|---|---|---|---|---|---|---|');
for (const url of argv) {
  const p = [];
  for (let i = 0; i < runs; i++) p.push(await measure(url));
  const m = k => median(p.map(x => x[k]));
  const thirdParty = [...new Set(p.flatMap(x => x.obce))];
  const firstParty = new URL(url).pathname === '/';
  const deviation = [];
  if (m('lcp') > 2500) deviation.push('LCP');
  if (m('cls') > 0.001) deviation.push('CLS');
  if (firstParty && m('kb') > 500) deviation.push('waga');
  if (m('js') > 30) deviation.push('JS');
  if (thirdParty.length) deviation.push('obce');
  if (p.some(x => x.jquery)) deviation.push('jQuery');
  if (deviation.length) error = true;
  console.log(`| ${new URL(url).pathname}${new URL(url).search} | ${m('lcp')} | ${m('cls').toFixed(3)} | ${m('tbt')} | ${m('kb')} | ${m('js')} | ${m('css')} | ${m('fonty')} | ${m('obrazy')} | ${m('zadania')} | ${thirdParty.join(', ') || '0'} | ${p.some(x => x.jquery) ? 'yes' : 'no'} | ${deviation.length ? '✘ ' + deviation.join(', ') : '✔'} |`);
}
process.exit(error ? 1 : 0);
