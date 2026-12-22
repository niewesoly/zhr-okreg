// Header and menu test with keyboard and mouse (overlay, focus trap, submenu, Esc) + optionally axe. Usage: node nawigacja.mjs <URL> <width> [axe.min.js]
import { spawn } from 'node:child_process';
import { mkdtempSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const [URL_, W, AXE] = process.argv.slice(2);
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
// Spike T421: keyboard/mouse behaviour of core/navigation with a custom overlay (navigation-overlay template part).
const ev = async e => (await send('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true })).result.value;
const key = async (k, shift = false) => { const code = { Tab: 9, Escape: 27, Enter: 13 }[k]; for (const type of ['rawKeyDown', ...(k === 'Enter' ? ['char'] : []), 'keyUp']) await send('Input.dispatchKeyEvent', { type, key: k, code: k, windowsVirtualKeyCode: code, modifiers: shift ? 8 : 0, ...(type === 'char' ? { text: '\r' } : {}) }); await sleep(120); };
const act = () => ev(`(()=>{const a=document.activeElement;return (a.tagName+'.'+(a.className||'').toString().split(' ')[0]+' "'+(a.getAttribute('aria-label')||a.textContent||a.value||'').trim().slice(0,30)+'"')})()`);
const out = { width: +W };
await sleep(800);
const W_ = +W;
const mobileMode = await ev(`(()=>{const b=document.querySelector('.wp-block-navigation__responsive-container-open');return !!b&&getComputedStyle(b).display!=='none'})()`);
out.mode = mobileMode ? 'overlay' : 'inline';
if (mobileMode) {
  out.openButton = await ev(`(()=>{const b=document.querySelector('.wp-block-navigation__responsive-container-open');if(!b)return null;const r=b.getBoundingClientRect();return {name:(b.getAttribute('aria-label')||b.textContent).trim(),haspopup:b.getAttribute('aria-haspopup'),expanded:b.getAttribute('aria-expanded'),w:Math.round(r.width),h:Math.round(r.height),visible:r.width>0}})()`);
  // open with keyboard: focus the button, press Enter
  await ev(`document.querySelector('.wp-block-navigation__responsive-container-open').focus();true`); await key('Enter'); await sleep(500);
  out.afterOpen = await ev(`(()=>{const c=document.querySelector('.wp-block-navigation__responsive-container');const d=c&&c.querySelector('.wp-block-navigation__responsive-dialog');return {open:c&&c.classList.contains('is-menu-open'),role:d&&d.getAttribute('role'),ariaModal:d&&d.getAttribute('aria-modal'),ariaLabel:d&&d.getAttribute('aria-label'),customOverlay:!!(c&&c.querySelector('.zo-overlay')),htmlScrollLock:document.documentElement.classList.contains('has-modal-open'),focusInside:!!(c&&c.contains(document.activeElement))}})()`);
  out.firstFocus = await act();
  const seen = []; let escaped = false;
  for (let i = 0; i < 40; i++) { await key('Tab'); const inside = await ev(`document.querySelector('.wp-block-navigation__responsive-container').contains(document.activeElement)`); if (!inside) { escaped = true; break; } seen.push(await act()); }
  out.tabTrap = { escaped, uniqueStops: [...new Set(seen)].length, sample: [...new Set(seen)].slice(0, 14) };
  await ev(`document.querySelector('.zo-overlay .wp-block-navigation-overlay-close, .zo-overlay button')&&true`);
  // shift+tab from the first focusable should stay inside
  await ev(`(()=>{const c=document.querySelector('.wp-block-navigation__responsive-dialog');const f=c.querySelector('a,button,input');f.focus();return true})()`); await key('Tab', true);
  out.shiftTabFromFirst = { inside: await ev(`document.querySelector('.wp-block-navigation__responsive-container').contains(document.activeElement)`), now: await act() };
  // submenu toggles inside overlay
  out.submenus = await ev(`JSON.stringify([...document.querySelectorAll('.zo-overlay .wp-block-navigation-submenu__toggle')].map(b=>({name:(b.getAttribute('aria-label')||b.textContent).trim(),expanded:b.getAttribute('aria-expanded'),h:Math.round(b.getBoundingClientRect().height)})))`);
  await ev(`document.querySelector('.zo-overlay .wp-block-navigation-submenu__toggle').focus();true`); await key('Enter'); await sleep(250);
  out.submenuAfterEnter = await ev(`(()=>{const b=document.querySelector('.zo-overlay .wp-block-navigation-submenu__toggle');const ul=b.parentElement.querySelector('.wp-block-navigation__submenu-container');const r=ul.getBoundingClientRect();return {expanded:b.getAttribute('aria-expanded'),visible:r.height>0&&getComputedStyle(ul).visibility!=='hidden',childLinks:ul.querySelectorAll('a').length}})()`);
  await key('Escape'); await sleep(400);
  out.afterEsc1 = await ev(`(()=>{const c=document.querySelector('.wp-block-navigation__responsive-container');return {menuOpen:c.classList.contains('is-menu-open'),focus:document.activeElement.className.toString().split(' ')[0]}})()`);
  if (out.afterEsc1.menuOpen) { await key('Escape'); await sleep(400); out.afterEsc2 = await ev(`(()=>{const c=document.querySelector('.wp-block-navigation__responsive-container');return {menuOpen:c.classList.contains('is-menu-open'),focus:document.activeElement.className.toString().split(' ')[0]}})()`); }
  // reopen with mouse, close with custom close block
  const [x, y] = JSON.parse(await ev(`(()=>{const r=document.querySelector('.wp-block-navigation__responsive-container-open').getBoundingClientRect();return JSON.stringify([r.x+r.width/2,r.y+r.height/2])})()`));
  for (const type of ['mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', { type, x, y, button: 'left', clickCount: 1 }); await sleep(500);
  out.closeBlock = await ev(`(()=>{const b=document.querySelector('.zo-overlay .wp-block-navigation-overlay-close');if(!b)return null;const r=b.getBoundingClientRect();return {tag:b.tagName,name:(b.getAttribute('aria-label')||b.textContent).trim(),w:Math.round(r.width),h:Math.round(r.height)}})()`);
  await ev(`document.querySelector('.zo-overlay .wp-block-navigation-overlay-close').click();true`); await sleep(500);
  out.afterCloseBlock = await ev(`(()=>{const c=document.querySelector('.wp-block-navigation__responsive-container');return {menuOpen:c.classList.contains('is-menu-open'),focus:document.activeElement.className.toString().split(' ')[0]}})()`);
  // reopen for axe
  for (const type of ['mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', { type, x, y, button: 'left', clickCount: 1 }); await sleep(500);
} else {
  // Closed header: every element reached with Tab is visible (T465 B2: links of nested menu groups took focus while hidden).
  await ev(`document.activeElement.blur();true`);
  const hidden = [];
  for (let i = 0; i < 60; i++) { await key('Tab'); const s = await ev(`(()=>{const a=document.activeElement;if(!a.closest('header'))return a===document.body||!a.classList.contains('skip-link')?'end':'';return a.checkVisibility({opacityProperty:true,visibilityProperty:true})?'':(a.textContent||a.tagName).trim().slice(0,30)})()`); if (s === 'end') break; if (s) hidden.push(s); }
  out.hiddenFocus = hidden;
  out.desktop = await ev(`JSON.stringify([...document.querySelectorAll('header .wp-block-navigation-submenu__toggle')].map(b=>({name:(b.getAttribute('aria-label')||b.textContent).trim(),expanded:b.getAttribute('aria-expanded')})))`);
  await ev(`document.querySelector('header .wp-block-navigation-submenu__toggle').focus();true`); await key('Enter'); await sleep(250);
  out.desktopAfterEnter = await ev(`document.querySelector('header .wp-block-navigation-submenu__toggle').getAttribute('aria-expanded')`);
  await key('Escape'); await sleep(250);
  out.desktopAfterEsc = { expanded: await ev(`document.querySelector('header .wp-block-navigation-submenu__toggle').getAttribute('aria-expanded')`), focus: await act() };
  out.openButtonVisible = await ev(`(()=>{const b=document.querySelector('.wp-block-navigation__responsive-container-open');return b?getComputedStyle(b).display!=='none':null})()`);
}
if (AXE) { await ev(`new Promise((r,j)=>{const s=document.createElement('script');s.textContent=${JSON.stringify((await import('node:fs')).readFileSync(AXE, 'utf8'))};document.head.append(s);r(true)})`);
  out.axe = await ev(`axe.run({runOnly:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa','best-practice']}).then(x=>JSON.stringify(x.violations.map(v=>[v.id,v.impact,v.nodes.length,v.nodes[0].html.slice(0,120)])))`); }
console.log(JSON.stringify(out, null, 1));
ws.close(); chrome.kill();
if (out.hiddenFocus?.length) { console.error('FAIL: focus on hidden menu items: ' + out.hiddenFocus.join(', ')); process.exitCode = 1; }
