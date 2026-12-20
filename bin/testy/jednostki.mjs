// Test wyszukiwarki bloku „Lista jednostek” w przeglądarce (headless Chrome): bez JS lista z odnośnikami do grup,
// z JS pasek z etykietą, filtr tekstu (bez polskich znaków), liczby na przyciskach, region na żywo, Esc, filtr rodzaju;
// układ wg szerokości bloku (kolumny, nic nie wystaje, bez łamania słów), opcjonalnie axe. Działa na dowolnych danych
// (strona z blokiem, co najmniej 2 rodzaje jednostek) — sprawdź blok szeroki i w zwykłej kolumnie treści.
// Użycie: node jednostki.mjs <URL strony z blokiem> <szerokość> [axe.min.js]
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
const ok = (c, opis) => { if (!c) { console.error('FAIL: ' + opis); chrome.kill(); process.exit(1); } n++; };

await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride', { width: +W, height: 900, deviceScaleFactor: 1, mobile: +W < 992 });

// Bez JS: pasek ukryty, nawigacja po rodzajach widoczna, wszystkie karty widoczne.
await send('Emulation.setScriptExecutionDisabled', { value: true });
await load(); await sleep(300);
const bezJs = await ev(`(() => { const b = document.querySelector('.zo-jednostki'); const vis = el => !!el && el.getClientRects().length > 0; return { pasek: vis(b.querySelector('.zo-jednostki__pasek')), nav: vis(b.querySelector('.zo-jednostki__rodzaje')), karty: [...b.querySelectorAll('.zo-jednostka')].filter(vis).length, wszystkie: b.querySelectorAll('.zo-jednostka').length }; })()`);
ok(!bezJs.pasek && bezJs.nav && bezJs.karty === bezJs.wszystkie && bezJs.wszystkie > 1, 'bez JS: lista i nawigacja, bez paska');
await send('Emulation.setScriptExecutionDisabled', { value: false });

// Z JS.
await load(); await sleep(500);
const stan = () => ev(`(() => { const b = document.querySelector('.zo-jednostki'); return {
  widoczne: b.querySelectorAll('.zo-jednostka:not([hidden])').length, wszystkie: b.querySelectorAll('.zo-jednostka').length,
  przyciski: [...b.querySelectorAll('.zo-jednostki__typy button')].map(x => [x.dataset.typ, +x.querySelector('.zo-jednostki__ile').textContent, x.getAttribute('aria-pressed')]),
  grupy: [...b.querySelectorAll('.zo-jednostki__grupa')].map(g => [g.dataset.typ, g.hidden, +g.querySelector('.zo-jednostki__ile').textContent, g.querySelectorAll('.zo-jednostka:not([hidden])').length]),
  wynik: b.querySelector('.zo-jednostki__wynik').textContent, czysc: b.querySelector('.zo-jednostki__czysc').hidden, pusto: b.querySelector('.zo-jednostki__pusto').hidden,
  nav: b.querySelector('.zo-jednostki__rodzaje')?.hidden, pasek: b.querySelector('.zo-jednostki__pasek').hidden,
  etykieta: b.querySelector('label[for="' + b.querySelector('.zo-jednostki__pole input').id + '"]')?.textContent, fokus: document.activeElement?.className || document.activeElement?.tagName,
  pierwsza: b.querySelector('.zo-jednostka').dataset.szukaj }; })()`);
let s = await stan();
ok(!s.pasek && s.nav === true && s.etykieta === 'Szukaj jednostki' && s.wynik === '' && s.czysc && s.pusto, 'z JS: pasek z etykietą, nawigacja ukryta, bez komunikatu na starcie');
ok(s.przyciski[0][1] === s.wszystkie && s.przyciski[0][2] === 'true' && s.przyciski.slice(1).reduce((a, p) => a + p[1], 0) === s.wszystkie, 'przyciski: Wszystkie = suma rodzajów');

// Fraza: pierwsze słowo nazwy pierwszej karty bez polskich znaków, wpisane klawiaturą (insertText).
const slowo = s.pierwsza.split(/\s+/).find(w => w.length > 3 && /\p{L}/u.test(w));
const bezZnakow = slowo.toLowerCase().replace(/ł/g, 'l').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
await ev(`document.querySelector('.zo-jednostki__pole input').focus(); true`);
await send('Input.insertText', { text: bezZnakow });
await sleep(100);
s = await stan();
ok(s.widoczne >= 1 && s.wynik === '' && !s.czysc, `szukanie „${bezZnakow}”: wynik od razu, komunikat jeszcze nie (czeka na przerwę w pisaniu)`);
await sleep(600);
s = await stan();
ok(s.widoczne === s.przyciski[0][1] && s.przyciski.slice(1).reduce((a, p) => a + p[1], 0) === s.widoczne, 'liczby na przyciskach = pasujące jednostki');
ok(s.grupy.every(([, ukryta, ile, widoczne]) => ile === widoczne && ukryta === (widoczne === 0)), 'grupy: liczba w nagłówku = widoczne karty, puste grupy ukryte');
ok(s.widoczne === s.wszystkie ? s.wynik.startsWith('Wszystkie jednostki') : s.wynik === `Znaleziono ${s.widoczne} ${s.widoczne === 1 ? 'jednostkę' : (s.widoczne % 10 >= 2 && s.widoczne % 10 <= 4 && (s.widoczne % 100 < 12 || s.widoczne % 100 > 14)) ? 'jednostki' : 'jednostek'} z ${s.wszystkie}.`, 'region na żywo: liczba wyników z odmianą');

// Układ wg szerokości bloku (zapytania kontenerowe): 1 kolumna < 40rem, 2 < 60rem, 3 kolumny; nic nie wystaje;
// nazwy bez łamania w środku słowa (tylko dzielenie wyrazów); przyciski rodzaju w jednej linii każdy.
const uklad = await ev(`(() => { const b = document.querySelector('.zo-jednostki'); const rem = parseFloat(getComputedStyle(document.documentElement).fontSize);
  const szer = b.clientWidth; const k = getComputedStyle(b.querySelector('.zo-jednostki__karty')).gridTemplateColumns.split(' ').length;
  const tap = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--zo-tap'));
  const t = getComputedStyle(b.querySelector('.zo-jednostka__nazwa'));
  return { szer, k, oczekiwane: szer < 40 * rem ? 1 : szer < 60 * rem ? 2 : 3, kontener: getComputedStyle(b).containerType,
    wystaje: [...b.querySelectorAll('.zo-jednostka, .zo-jednostka__nazwa, .zo-jednostka__linki a, .zo-jednostki__pasek')].filter(e => e.scrollWidth > e.clientWidth + 1).length,
    nazwy: t.overflowWrap + '/' + t.hyphens, przyciski: [...b.querySelectorAll('.zo-jednostki__typy button')].filter(x => x.getBoundingClientRect().height > tap + 4).length }; })()`);
ok(uklad.kontener === 'inline-size' && uklad.k === uklad.oczekiwane, `kolumny wg szerokości bloku (${uklad.szer} px → ${uklad.k}, oczekiwane ${uklad.oczekiwane})`);
ok(uklad.wystaje === 0 && uklad.nazwy === 'normal/auto' && uklad.przyciski === 0, `nic nie wystaje (${uklad.wystaje}), nazwy ${uklad.nazwy}, przyciski w jednej linii (${uklad.przyciski} złamanych)`);

// Brak wyników: komunikat; Esc czyści.
await send('Input.insertText', { text: 'qqqxyz' });
await sleep(600);
s = await stan();
ok(s.widoczne === 0 && !s.pusto && s.wynik.startsWith('Znaleziono 0 jednostek') && s.przyciski.every(p => p[1] === 0), 'brak wyników: komunikat, zera na przyciskach');
await key('Escape', 'Escape', 27);
await sleep(600);
s = await stan();
ok(s.widoczne === s.wszystkie && s.pusto && s.czysc && s.wynik.startsWith('Wszystkie jednostki'), 'Esc: pole wyczyszczone, wszystkie jednostki');

// Filtr rodzaju klawiaturą (Tab do przycisku, Enter).
const typ = s.przyciski[1];
await ev(`document.querySelector('.zo-jednostki__typy button[data-typ="${typ[0]}"]').focus(); true`);
await key('Enter', 'Enter', 13, '\r');
await sleep(600);
s = await stan();
ok(s.widoczne === typ[1] && s.przyciski[1][2] === 'true' && s.przyciski[0][2] === 'false' && s.grupy.filter(g => !g[1]).length === 1, `rodzaj „${typ[0]}”: tylko jego karty, aria-pressed`);

if (AXE) {
  await load(); await sleep(500);
  await send('Runtime.evaluate', { expression: readFileSync(AXE, 'utf8') });
  const v = await ev(`axe.run(document.querySelector('.zo-jednostki'), { runOnly: ['wcag2a','wcag2aa','wcag21a','wcag21aa','best-practice'] }).then(x => x.violations.map(v => v.id + ' (' + v.nodes.length + ')'))`);
  ok(v.length === 0, 'axe bloku: ' + JSON.stringify(v));
}
console.log(`OK ${n} (${W} px)`);
ws.close(); chrome.kill();
