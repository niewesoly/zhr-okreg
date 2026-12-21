// Screenshot of the header and menu in a given state. Usage: node nawigacja-zrzut.mjs <URL> <width> closed|open|submenu|desktop-submenu <plik.png>
import { spawn } from 'node:child_process';
import { mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [URL_, W, MODE, OUT] = process.argv.slice(2);
const PORT = 9900 + Math.floor(Math.random() * 90);
const sleep = ms => new Promise(r => setTimeout(r, ms));
const chrome = spawn('google-chrome', ['--headless=new', '--disable-gpu', `--remote-debugging-port=${PORT}`, `--user-data-dir=${mkdtempSync(join(tmpdir(), 'zhr-ev-'))}`, 'about:blank'], { stdio: 'ignore' });
let wsUrl;
for (let i = 0; i < 80 && !wsUrl; i++) { try { wsUrl = (await (await fetch(`http://127.0.0.1:${PORT}/json/list`)).json()).find(t => t.type === 'page')?.webSocketDebuggerUrl; } catch { /* start */ } if (!wsUrl) await sleep(200); }
const ws = new WebSocket(wsUrl); await new Promise(r => ws.addEventListener('open', r, { once: true }));
let id = 0; const pending = new Map(); let onLoad = null;
ws.addEventListener('message', e => { const m = JSON.parse(e.data); if (m.id && pending.has(m.id)) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.rej(new Error(m.error.message)) : p.res(m.result); } else if (m.method === 'Page.loadEventFired' && onLoad) onLoad(); });
const send = (method, params = {}) => new Promise((res, rej) => { const i = ++id; pending.set(i, { res, rej }); ws.send(JSON.stringify({ id: i, method, params })); });
await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride', { width: +W, height: 900, deviceScaleFactor: 1, mobile: +W < 992 });
await new Promise(r => { onLoad = r; send('Page.navigate', { url: URL_ }); });
// Screenshot of the navigation spike in a given state: closed | open | submenu | desktop-submenu
import { writeFileSync } from 'node:fs';
const ev = async e => (await send('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true })).result.value;
const enter = async () => { for (const type of ['rawKeyDown', 'char', 'keyUp']) await send('Input.dispatchKeyEvent', { type, key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, ...(type === 'char' ? { text: '\r' } : {}) }); await sleep(350); };
await sleep(800);
if (MODE !== 'closed' && MODE !== 'desktop-submenu') { await ev(`document.querySelector('.wp-block-navigation__responsive-container-open').focus();true`); await enter(); }
if (MODE === 'submenu') { await ev(`document.querySelector('.zo-overlay .wp-block-navigation__submenu-icon, .zo-overlay .wp-block-navigation-submenu__toggle').focus();true`); await enter(); }
if (MODE === 'desktop-submenu') { await ev(`document.querySelector('header .wp-block-navigation__submenu-icon, header .wp-block-navigation-submenu__toggle').focus();true`); await enter(); }
const r = await send('Page.captureScreenshot', { format: 'png', clip: { x: 0, y: 0, width: +W, height: +W < 600 ? 844 : 520, scale: 1 } });
writeFileSync(OUT, Buffer.from(r.data, 'base64')); console.log(OUT);
ws.close(); chrome.kill();
