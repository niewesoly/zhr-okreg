// Browser test (headless Chrome) of the „Lista jednostek” block search: without JS a list with links to groups,
// with JS a bar with a label, text filter (without Polish diacritics), counts on buttons, live region, Esc, type filter;
// layout by block width (columns, nothing overflows, no mid-word breaks), optionally axe. Works on any data
// (a page with the block, at least 2 unit types) — check the block both wide and in a normal content column.
// Usage: node jednostki.mjs <URL of a page with the block> <width> [axe.min.js]
import { spawn } from 'node:child_process';
import { mkdtempSync, readFileSync } from 'node:fs';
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
const ev = async e => (await send('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true })).result.value;
const load = () => new Promise(r => { onLoad = r; send('Page.navigate', { url: URL_ }); });
const key = async (k, code, vk, text) => { for (const type of text ? ['rawKeyDown', 'char', 'keyUp'] : ['rawKeyDown', 'keyUp']) await send('Input.dispatchKeyEvent', { type, key: k, code, windowsVirtualKeyCode: vk, ...(type === 'char' ? { text } : {}) }); };
let n = 0;
const ok = (c, description) => { if (!c) { console.error('FAIL: ' + description); chrome.kill(); process.exit(1); } n++; };

await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride', { width: +W, height: 900, deviceScaleFactor: 1, mobile: +W < 992 });

// Without JS: bar hidden, type navigation visible, all cards visible.
await send('Emulation.setScriptExecutionDisabled', { value: true });
await load(); await sleep(300);
const noJs = await ev(`(() => { const b = document.querySelector('.zo-jednostki'); const vis = el => !!el && el.getClientRects().length > 0; return { pasek: vis(b.querySelector('.zo-jednostki__pasek')), nav: vis(b.querySelector('.zo-jednostki__rodzaje')), karty: [...b.querySelectorAll('.zo-jednostka')].filter(vis).length, wszystkie: b.querySelectorAll('.zo-jednostka').length }; })()`);
ok(!noJs.pasek && noJs.nav && noJs.karty === noJs.wszystkie && noJs.wszystkie > 1, 'without JS: list and navigation, no bar');
await send('Emulation.setScriptExecutionDisabled', { value: false });

// With JS.
await load(); await sleep(500);
const state = () => ev(`(() => { const b = document.querySelector('.zo-jednostki'); return {
  widoczne: b.querySelectorAll('.zo-jednostka:not([hidden])').length, wszystkie: b.querySelectorAll('.zo-jednostka').length,
  przyciski: [...b.querySelectorAll('.zo-jednostki__typy button')].map(x => [x.dataset.typ, +x.querySelector('.zo-jednostki__ile').textContent, x.getAttribute('aria-pressed')]),
  grupy: [...b.querySelectorAll('.zo-jednostki__grupa')].map(g => [g.dataset.typ, g.hidden, +g.querySelector('.zo-jednostki__ile').textContent, g.querySelectorAll('.zo-jednostka:not([hidden])').length]),
  wynik: b.querySelector('.zo-jednostki__wynik').textContent, czysc: b.querySelector('.zo-jednostki__czysc').hidden, pusto: b.querySelector('.zo-jednostki__pusto').hidden,
  nav: b.querySelector('.zo-jednostki__rodzaje')?.hidden, pasek: b.querySelector('.zo-jednostki__pasek').hidden,
  etykieta: b.querySelector('label[for="' + b.querySelector('.zo-jednostki__pole input').id + '"]')?.textContent, fokus: document.activeElement?.className || document.activeElement?.tagName,
  pierwsza: b.querySelector('.zo-jednostka').dataset.szukaj }; })()`);
let s = await state();
ok(!s.pasek && s.nav === true && s.etykieta === 'Szukaj jednostki' && s.wynik === '' && s.czysc && s.pusto, 'with JS: bar with label, navigation hidden, no message at start');
ok(s.przyciski[0][1] === s.wszystkie && s.przyciski[0][2] === 'true' && s.przyciski.slice(1).reduce((a, p) => a + p[1], 0) === s.wszystkie, 'buttons: Wszystkie = sum of types');

// Query: first word of the first card name without Polish diacritics, typed on the keyboard (insertText).
const word = s.pierwsza.split(/\s+/).find(w => w.length > 3 && /\p{L}/u.test(w));
const noMatches = word.toLowerCase().replace(/ł/g, 'l').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
await ev(`document.querySelector('.zo-jednostki__pole input').focus(); true`);
await send('Input.insertText', { text: noMatches });
await sleep(100);
s = await state();
ok(s.widoczne >= 1 && s.wynik === '' && !s.czysc, `search „${noMatches}”: results at once, message not yet (waits for a pause in typing)`);
await sleep(600);
s = await state();
ok(s.widoczne === s.przyciski[0][1] && s.przyciski.slice(1).reduce((a, p) => a + p[1], 0) === s.widoczne, 'counts on buttons = matching units');
ok(s.grupy.every(([, hidden, count, visible]) => count === visible && hidden === (visible === 0)), 'groups: count in heading = visible cards, empty groups hidden');
ok(s.widoczne === s.wszystkie ? s.wynik.startsWith('Wszystkie jednostki') : s.wynik === `Znaleziono ${s.widoczne} ${s.widoczne === 1 ? 'jednostkę' : (s.widoczne % 10 >= 2 && s.widoczne % 10 <= 4 && (s.widoczne % 100 < 12 || s.widoczne % 100 > 14)) ? 'jednostki' : 'jednostek'} z ${s.wszystkie}.`, 'live region: result count with plural form');

// Layout by block width (container queries): 1 column < 40rem, 2 < 60rem, 3 columns; nothing overflows;
// names do not break mid-word (hyphenation only); each type button on one line.
const layout = await ev(`(() => { const b = document.querySelector('.zo-jednostki'); const rem = parseFloat(getComputedStyle(document.documentElement).fontSize);
  const szer = b.clientWidth; const k = getComputedStyle(b.querySelector('.zo-jednostki__karty')).gridTemplateColumns.split(' ').length;
  const tap = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--zo-tap'));
  const t = getComputedStyle(b.querySelector('.zo-jednostka__nazwa'));
  return { szer, k, oczekiwane: szer < 40 * rem ? 1 : szer < 60 * rem ? 2 : 3, kontener: getComputedStyle(b).containerType,
    wystaje: [...b.querySelectorAll('.zo-jednostka, .zo-jednostka__nazwa, .zo-jednostka__linki a, .zo-jednostki__pasek')].filter(e => e.scrollWidth > e.clientWidth + 1).length,
    nazwy: t.overflowWrap + '/' + t.hyphens, przyciski: [...b.querySelectorAll('.zo-jednostki__typy button')].filter(x => x.getBoundingClientRect().height > tap + 4).length }; })()`);
ok(layout.kontener === 'inline-size' && layout.k === layout.oczekiwane, `columns by block width (${layout.szer} px → ${layout.k}, expected ${layout.oczekiwane})`);
ok(layout.wystaje === 0 && layout.nazwy === 'normal/auto' && layout.przyciski === 0, `nothing overflows (${layout.wystaje}), names ${layout.nazwy}, buttons on one line (${layout.przyciski} broken)`);

// No results: message; Esc clears.
await send('Input.insertText', { text: 'qqqxyz' });
await sleep(600);
s = await state();
ok(s.widoczne === 0 && !s.pusto && s.wynik.startsWith('Znaleziono 0 jednostek') && s.przyciski.every(p => p[1] === 0), 'no results: message, zeros on buttons');
await key('Escape', 'Escape', 27);
await sleep(600);
s = await state();
ok(s.widoczne === s.wszystkie && s.pusto && s.czysc && s.wynik.startsWith('Wszystkie jednostki'), 'Esc: field cleared, all units');

// Type filter by keyboard (Tab to the button, Enter).
const unitType = s.przyciski[1];
await ev(`document.querySelector('.zo-jednostki__typy button[data-typ="${unitType[0]}"]').focus(); true`);
await key('Enter', 'Enter', 13, '\r');
await sleep(600);
s = await state();
ok(s.widoczne === unitType[1] && s.przyciski[1][2] === 'true' && s.przyciski[0][2] === 'false' && s.grupy.filter(g => !g[1]).length === 1, `type „${unitType[0]}”: only its cards, aria-pressed`);

// A town without a unit (data-nearest): its nearest units instead of an empty list (T465 M2).
const nearest = await ev(`JSON.stringify((() => { const b = document.querySelector('.zo-units'); const t = Object.entries(JSON.parse(b.dataset.nearest || '{}'))[0]; if (!t) return null; b.querySelector('.zo-units__filters button')?.click(); const q = b.querySelector('input'); q.value = t[0]; q.dispatchEvent(new Event('input')); return { town: t[0], expected: t[1].length, visible: b.querySelectorAll('.zo-unit:not([hidden])').length, empty: b.querySelector('.zo-units__empty').hidden, counts: [...b.querySelectorAll('.zo-units__filters button .zo-units__count')].map(x => +x.textContent) }; })())`).then(JSON.parse);
ok(!nearest || (nearest.visible === nearest.expected && nearest.empty), `town without a unit: nearest units shown (${JSON.stringify(nearest)})`);
ok(!nearest || (nearest.counts[0] === nearest.expected && nearest.counts.slice(1).reduce((a, x) => a + x, 0) === nearest.expected), `town without a unit: button counts match the cards (${JSON.stringify(nearest)})`);

// Map: a town shows only its own units, also when another unit has the town in its name; typing goes back to text search.
const onMap = await ev(`JSON.stringify((() => { const b = document.querySelector('.zo-units'); const pins = [...b.querySelectorAll('.zo-map button')]; b.querySelector('.zo-units__filters button')?.click(); return pins.map(p => { p.click(); const v = [...b.querySelectorAll('.zo-unit:not([hidden])')]; return { town: p.dataset.town, count: +p.querySelector('b').textContent, own: v.every(li => li.dataset.town === p.dataset.town), join: v.filter(li => !['hufce', 'inne'].includes(li.closest('.zo-units__group').dataset.typ)).length, pressed: pins.filter(x => x.getAttribute('aria-pressed') === 'true').map(x => x.dataset.town).join() }; }); })())`).then(JSON.parse);
ok(onMap.length > 0 && onMap.every(t => t.own && t.join === t.count && t.pressed === t.town), `map: each town shows its own units, as many as its marker says (${JSON.stringify(onMap.filter(t => !t.own || t.join !== t.count))})`);
ok(await ev(`(() => { const b = document.querySelector('.zo-units'); const q = b.querySelector('input'); q.dispatchEvent(new Event('input')); return b.querySelectorAll('.zo-map [aria-pressed="true"]').length; })()`) === 0, 'map: typing clears the chosen town');
// A town in the address (links of the map block, „Twoja miejscowość” field), without Polish diacritics.
const asked = onMap[onMap.length - 1];
await new Promise(r => { onLoad = r; send('Page.navigate', { url: URL_ + (URL_.includes('?') ? '&' : '?') + 'miejscowosc=' + encodeURIComponent(asked.town.toLowerCase()) }); }); await sleep(500);
ok(await ev(`(() => { const v = [...document.querySelectorAll('.zo-unit:not([hidden])')]; return v.length > 0 && v.every(li => li.dataset.town === ${JSON.stringify(asked.town)}); })()`), `address with a town: only units of „${asked.town}”`);

if (AXE) {
  await load(); await sleep(500);
  await send('Runtime.evaluate', { expression: readFileSync(AXE, 'utf8') });
  const v = await ev(`axe.run(document.querySelector('.zo-jednostki'), { runOnly: ['wcag2a','wcag2aa','wcag21a','wcag21aa','best-practice'] }).then(x => x.violations.map(v => v.id + ' (' + v.nodes.length + ')'))`);
  ok(v.length === 0, 'block axe: ' + JSON.stringify(v));
}
console.log(`OK ${n} (${W} px)`);
ws.close(); chrome.kill();
