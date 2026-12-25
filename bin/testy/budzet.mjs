// Performance budget (CDP, no dependencies): cold load, 390 px, CPU ×4, „Slow 4G” network, N runs, median.
// Usage: node bin/testy/budzet.mjs [--przebiegi 3] URL...   Output: Markdown table on stdout, exit code 1 when a target is exceeded.
// Targets: LCP ≤ 2500 ms, CLS 0 (≤ 0,001), home page transfer ≤ 500 KB, JS ≤ 30 KB, 0 third-party domains, no jQuery.
import { openChrome, sleep } from './chrome.mjs';

const argv = process.argv.slice(2);
let runs = 3;
if (argv[0] === '--przebiegi') { runs = +argv[1]; argv.splice(0, 2); }
const median = a => [...a].sort((x, y) => x - y)[Math.floor(a.length / 2)];

async function measure(url) {
  const { send, on, ev, load, close } = await openChrome();
  try {
    const requests = new Map();
    on('Network.responseReceived', p => requests.set(p.requestId, { url: p.response.url, typ: p.type, bajty: 0 }));
    on('Network.loadingFinished', p => { if (requests.has(p.requestId)) requests.get(p.requestId).bajty = p.encodedDataLength; });
    await send('Network.enable');
    await send('Network.setCacheDisabled', { cacheDisabled: true });
    await send('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 1.6 * 1024 * 1024 / 8, uploadThroughput: 750 * 1024 / 8 });
    await send('Emulation.setCPUThrottlingRate', { rate: 4 });
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 2, mobile: true });
    await send('Page.addScriptToEvaluateOnNewDocument', { source: `window.__zo={lcp:0,cls:0,tbt:0};new PerformanceObserver(l=>{for(const e of l.getEntries())window.__zo.lcp=e.startTime}).observe({type:'largest-contentful-paint',buffered:true});new PerformanceObserver(l=>{for(const e of l.getEntries())if(!e.hadRecentInput)window.__zo.cls+=e.value}).observe({type:'layout-shift',buffered:true});new PerformanceObserver(l=>{for(const e of l.getEntries())window.__zo.tbt+=Math.max(0,e.duration-50)}).observe({type:'longtask',buffered:true});` });
    await load(url);
    await sleep(3000);
    const { lcp, cls, tbt } = JSON.parse(await ev('JSON.stringify(window.__zo)'));
    const host = new URL(url).host;
    const r = [...requests.values()];
    const sum = t => Math.round(r.filter(x => !t || x.typ === t).reduce((a, x) => a + x.bajty, 0) / 1024);
    return { lcp: Math.round(lcp), cls, tbt: Math.round(tbt), kb: sum(), js: sum('Script'), css: sum('Stylesheet'), fonty: sum('Font'), obrazy: sum('Image'), zadania: r.length, obce: r.filter(x => /^https?:/.test(x.url) && new URL(x.url).host !== host).map(x => new URL(x.url).host), jquery: r.some(x => /jquery/i.test(x.url)) };
  } finally {
    await close();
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
