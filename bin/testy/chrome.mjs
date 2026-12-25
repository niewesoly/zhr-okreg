// Headless Chrome over CDP (no dependencies), shared by the browser tests: free port, own temporary profile that is
// always removed, commands, events and page load.
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

export const sleep = ms => new Promise(r => setTimeout(r, ms));

const running = new Map(); // Chrome process → its profile directory.
const removeProfile = dir => rmSync(dir, { recursive: true, force: true, maxRetries: 10, retryDelay: 100 });
process.on('exit', () => { // Also after a failed check or an exception; only synchronous code runs here.
  for (const [chrome, dir] of running) {
    chrome.kill('SIGKILL');
    Atomics.wait(new Int32Array(new SharedArrayBuffer(4)), 0, 0, 500); // Helper processes end a moment later and still write to the profile.
    removeProfile(dir);
  }
});

export async function openChrome(flags = []) {
  const profile = mkdtempSync(join(tmpdir(), 'zo-chrome-'));
  const chrome = spawn(process.env.CHROME || 'google-chrome', ['--headless=new', '--disable-gpu', '--no-first-run', '--remote-debugging-port=0', `--user-data-dir=${profile}`, ...flags, 'about:blank'], { stdio: ['ignore', 'ignore', 'pipe'] });
  running.set(chrome, profile);
  const closed = new Promise(r => chrome.once('close', () => { running.delete(chrome); removeProfile(profile); r(); })); // „close”, not „exit”: helper processes may still write to the profile.
  const address = await new Promise((res, rej) => {
    chrome.once('error', rej);
    closed.then(() => rej(new Error('Chrome closed before it started')));
    chrome.stderr.on('data', d => { const m = String(d).match(/ws:\/\/([^/]+)/); if (m) res(m[1]); });
    setTimeout(() => rej(new Error('Chrome did not start')), 15000).unref();
  });
  let page;
  for (let i = 0; i < 80 && !page; i++) { page = (await (await fetch(`http://${address}/json/list`)).json()).find(t => t.type === 'page'); if (!page) await sleep(150); }
  const ws = new WebSocket(page.webSocketDebuggerUrl);
  await new Promise(r => ws.addEventListener('open', r, { once: true }));

  let id = 0; const pending = new Map(); const listeners = new Map();
  ws.addEventListener('message', e => {
    const m = JSON.parse(e.data);
    if (m.id) { const p = pending.get(m.id); pending.delete(m.id); m.error ? p.rej(new Error(m.error.message)) : p.res(m.result); } else listeners.get(m.method)?.(m.params);
  });
  const on = (method, listener) => listeners.set(method, listener);
  const send = (method, params = {}) => new Promise((res, rej) => { const i = ++id; pending.set(i, { res, rej }); ws.send(JSON.stringify({ id: i, method, params })); });
  const ev = async expression => (await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true })).result.value;
  const load = url => new Promise((res, rej) => { on('Page.loadEventFired', res); send('Page.navigate', { url }).catch(rej); });
  const close = () => { send('Browser.close'); return closed; };
  await send('Page.enable');
  return { send, on, ev, load, close };
}
