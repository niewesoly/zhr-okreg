# ZHR Okręg — developer documentation

Block theme + settings plugin for ZHR district websites. Language follows the company rule T441 (see `CONTRIBUTING.md`):
code, comments, docblocks, developer logs, test names, commit messages and developer docs are in English; UI strings,
gettext msgids, user-facing docs (`docs/admin-guide.md`, `docs/editor-guide.md`), `CHANGELOG.md` and pattern
content stay Polish; existing Polish contract names (option and meta keys, hooks, block/pattern/template-part names, file
paths, CSS classes stored in content, manifest keys) keep their names. New identifiers are English; existing Polish
identifiers are renamed only in task T449 phase B.
Requirements: WordPress 7.2+, PHP 8.3+, no other plugins. Local tools: podman, node (≥ 22, built-in `fetch`
and `WebSocket`), Google Chrome (CDP tests), python3.

## Repository layout
| Path | Contents |
|---|---|
| `zhr-okreg.conf` | slug, name, plugin slug, **version**, `UPDATE_URI` — single source for the scripts |
| `theme/zhr-okreg/` | `theme.json` (tokens: colours, typefaces, scale, spacing), `templates/`, `parts/` (header, footer), `patterns/` (sections and starter pages, category „ZHR Okręg”), `styles/` (variants: jezioro, wrzos, ognisko; „Las” is the default `theme.json`), `assets/` (CSS, copy JS, fonts, contour lines), `functions.php` |
| `plugin/zhr-okreg-ustawienia/` | `zhr-okreg-ustawienia.php` (headers, constants `ZHR_OKREG_OPCJA`, `ZHR_OKREG_KRS_ZHR`, `require` of the modules) and `inc/`: |
| ├ `inc/data.php` | data model: fields (`zhr_okreg_pola()`, `_tak_nie()`, `_obrazy()`), roles with masculine/feminine form, `zhr_okreg_wartosc( $klucz, $args )` — the **only** place that turns settings into text/HTML |
| ├ `inc/settings-screen.php` | screen Settings → „Ustawienia okręgu” (Settings API, no JS), sanitisation `zhr_okreg_oczysc()`, checklist |
| ├ `inc/bindings.php` | block binding source `zhr-okreg/ustawienia`, hiding blocks with an empty binding, values in the editor |
| ├ `inc/units.php` + `data/` | unit list from the ZHR unit registry (Spis jednostek): voivodeships (TERYT), PRG boundaries `data/voivodeships.json` (source and licence: `data/SOURCES.md`), towns `data/towns.json` (PRNG, built by `bin/towns.py`), point in polygon, mapping and validation, WP-Cron synchronisation |
| ├ `inc/unit-map.php` + `data/relief.json` | district map: towns with units, outline, marker placement (decorative relief, invented) |
| ├ `inc/blocks.php` + `blocks/` | dynamic blocks `zhr-okreg/arkusz`, `/jednostki`, `/unit-map`, `/kalendarz`, `/podstrony`, `/kontakty`, `/na-tej-stronie` (rendered in PHP, editor in `blocks/editor.js` with `ServerSideRender`), block list for the Editor role |
| ├ `inc/calendar.php` | next events from the public Google calendar: iCal parser, recurrence, hourly WP-Cron copy, list HTML |
| ├ `inc/pages.php` | starter kit (page drafts from theme patterns, synced patterns, menu, privacy page, untouched WordPress sample content to the trash) |
| ├ `inc/breadcrumbs.php` + `assets/breadcrumbs.js` | "breadcrumb parent" (page meta, field in the document panel) for the Breadcrumbs block and Yoast SEO |
| ├ `inc/seo.php`, `security.php` | meta/JSON-LD; security headers, disabled XML-RPC, no user list for guests (REST, sitemap) |
| ├ `uninstall.php` | plugin deletion: removes the downloaded copies (registry, profiles, map, calendar, sheets); the settings option stays |
| ├ `inc/updates.php` | theme and plugin updates from the manifest (Update URI) |
| └ `inc/cloudflare.php` | `data-cfasync="false"` on scripts (Rocket Loader) |
| `bin/release.sh` | release: version headers → gates → `dist/` |
| `bin/voivodeship-boundaries.py` | rebuilds `data/voivodeships.json` from PRG (GUGiK), Python standard library only |
| `bin/tests/` | tests (below) |
| `docs/` | guides (PL), `docs/img/` — screenshots only from the fictional „Okręgu Przykładowego” |
| `dist/` | output of `release.sh` (in `.gitignore`) |

## How it fits together
```
Ustawienia → Ustawienia okręgu (settings-screen.php) ──save──▶ option `zhr_okreg_ustawienia` (array)
                                                         │
                                  zhr_okreg_wartosc( key ) (data.php)
                       ┌─────────────────────┼──────────────────────────┐
  block bindings (bindings.php)      dynamic blocks (blocks/*/render.php)     seo.php
  "metadata":{"bindings":{"content":     arkusz: CSV from Google, cached       JSON-LD
   {"source":"zhr-okreg/ustawienia",     kalendarz: iframe after a click
    "args":{"key":"adres"}}}}            kontakty, podstrony
                       │
  theme patterns and parts (theme/…/patterns, parts): no data, keys only
```
- The theme **does not know the district data**. Patterns and parts use bindings (`"source":"zhr-okreg/ustawienia","args":{"key":"…"}`)
  or the plugin's blocks. A new field = a key in `zhr_okreg_pola()` (it appears on the screen and in sanitisation) + possibly
  a case in `zhr_okreg_wartosc()` for derived values (e.g. `telefon_link`, `krs_1procent_etykieta`, `rola_email_link`).
- Empty binding ⇒ the block is not rendered (`render_block`), the administrator sees the link „Uzupełnij w Ustawieniach okręgu”.
- Name and logo — WordPress core (`blogname`, `site_logo`); logo for dark backgrounds and the outline — attachment IDs
  in the option (the outline goes into CSS as `--zhr-okreg-kontur` + class `ma-kontur`).
- Without the plugin the theme works, but without data (empty places disappear). Theme updates are handled by the plugin too.

### Google blocks
- `zhr-okreg/arkusz` (`render.php`, `zhr_okreg_arkusz_*` in `blocks.php`): address from the settings (`arkusz_jednostki` /
  `arkusz_kody`) → `zhr_okreg_arkusz_csv_url()` — only `https://docs.google.com`; `/d/e/ID/pub…` → `pub?output=csv`,
  `/d/ID/edit` → `export?format=csv`, `gid` from the query or `#gid=`. Fetch with `wp_remote_get` (5 s, 3 redirects),
  an HTML response (login page) = error. RFC 4180 CSV parser, header row = the fullest of the first 5, no
  empty rows/columns, limit 1000. Cache: 1 h transient + last good copy in an option (no autoload) under
  `zhr_okreg_arkusz_<md5(csv_url)>`; on error the copy (at most `ZHR_OKREG_ARKUSZ_KOPIA` = 7 days from its `czas`) +
  a transient of up to 15 min; without a copy a `{"blad": …}` transient for 15 min (no requests to Google).
  While one request waits for Google, the others get the copy (1-minute transient). A sheet removed from the settings loses its copy. The cause (wrong address /
  not published — HTML or 4xx / Google not responding — `WP_Error`, 0, 5xx) in `zhr_okreg_arkusz_blad()`; render
  shows it to the administrator only (`zhr_okreg_podpowiedz()`). „Odśwież teraz”: `admin_post_zhr_okreg_odswiez_arkusze`
  (nonce + `manage_options`) → `zhr_okreg_arkusz_odswiez()` (deletes the transient, fetches; the copy stays).
  Output: `<table>` with `caption`, `th scope`, `data-label` (cards on mobile), `make_clickable` after `esc_html`.
- `zhr-okreg/kalendarz`: `zhr_okreg_kalendarz_embed()` — only `https://calendar.google.com`, identifier from `src=`,
  `cid=` (base64) or `/calendar/ical/ID/…`, validated with a regular expression; result `embed?src=…&ctz=Europe/Warsaw&mode=AGENDA&hl=pl`.
  HTML without an iframe; `view.js` creates the iframe (with `title`) only after a click and moves focus. 0 requests to Google before the click.
  Attributes: `ile` (1–20, default 5), `tylkoLista` (list without the Google calendar).
- Next events (`inc/calendar.php`): `ZHR_OKREG_CALENDAR_CRON` (hourly) reads the public iCal and saves the option `zhr_okreg_events`
  (`wydarzenia`, `pominiete`, `czas`, `blad` — a different reason for a private calendar, no calendar at the address and an outage). Views only read it (at most 7 days old). Stored per event: title, start, end, all-day,
  place — never descriptions, call links or attendees; links are cut out of titles and places. Private and cancelled events are skipped.
  Recurrence: DAILY/WEEKLY/MONTHLY/YEARLY with INTERVAL, COUNT, UNTIL, WKST, BYDAY, BYMONTHDAY, BYMONTH, plus EXDATE and RECURRENCE-ID;
  any other rule is skipped and counted for the administrator. At most 10 dates per title are stored; a title is listed once.
- 1,5% codes: `zhr_okreg_codes_table()` recognises the columns by heading; unknown headings → `zhr_okreg_sheet_table()` as before.
  Search in `blocks/sheet/view.js`, copying by the theme script `copy.js`.
- Validation on save: `zhr_okreg_google_blad( $klucz, $adres )` (the same parsers as the blocks; secret iCal
  `/calendar/ical/…/private…` rejected). `zhr_okreg_oczysc()` then keeps the previous value and adds
  `add_settings_error` (only when the screen exists — a save from WP-CLI/migration silently keeps the previous value).

### Unit list from the ZHR unit registry (`zhr-okreg/jednostki`, `inc/units.php`)
- **API:** `GET https://spis-jednostek.zhr.pl/api/index.php/scoutGroup` → `{"status":"OK","list":[…]}` (as of 20.12.2026:
  approx. 1000 units, approx. 230 KB, everything in one response — no pagination; Cloudflare, `cache-control: no-store`,
  no ETag, no CORS headers and no rate limits). Fields (all as text): `id_scout_group`, `sg_url`, `sg_url_qty`, `sg_name`,
  `sg_lat`, `sg_lng`. Unit page: `https://spis-jednostek.zhr.pl/druzyna/{sg_url}` + `-{sg_url_qty}` when > 1.
- **Public unit profile:** `GET …/scoutGroup/get/{sg_url}[-{qty}]` → `{"scout_group":{…}}` with the fields
  `id_scout_group`, `sg_name`, `parent_name` (parent unit), `sg_email_main` (contact e-mail — described as public in the registry
  form), `sg_links` (links, one per line), `sg_lat`, `sg_lng`, `sg_zoom`, `sg_data_update`
  (as of 20.12.2026, approx. 0.3–0.5 KB, 0.15–0.6 s). **The public profile has no first name, surname, ranks or phone of the
  troop leader** — they are only in the edit form after logging in; we do not use that (CEO decision 20.12.2026: troop leader
  data only if it were public).
- **GDPR (CEO decision 20.12.2026):** data of the organisation's members, the district may process it; each district is a separate
  controller and decides with the switch `spis_email` („Pokazuj kontakt e-mail jednostek”, on by default;
  `zhr_okreg_pokaz_email()`). We store only: the name (`sanitize_text_field`, ≤ 200 characters), the profile address in the registry (slug
  `^[a-z0-9-]+$`, otherwise no link), the type (from the name), the parent unit, the e-mail (`is_email`, only with the switch
  on — turning it off immediately clears the addresses in the database, and again at the start of the next run (a run in progress
  could write them back), turning it on fetches the profiles again) and links. The location is used
  to assign the voivodeship and the nearest town (`zhr_okreg_nearest_town()`: ≤ 5 km = the town itself); coordinates are never printed. The privacy policy pattern has the paragraph „Lista gromad i drużyn (Spis jednostek ZHR)”.
  The server queries the registry, not the visitor's browser.
- **Voivodeships:** `zhr_okreg_wojewodztwa()` (TERYT code ⇒ name), setting `wojewodztwa` (list of codes; `zhr_okreg_oczysc()`
  lets through only known codes). Boundaries: `data/voivodeships.json` from PRG (GUGiK, „bezpłatnie i do dowolnego
  wykorzystania”), Douglas–Peucker 0.003° (approx. 250 m), 4 decimal places, approx. 180 KB, `bbox` per voivodeship; the file is
  read during synchronisation and when a page with the map is shown (outline). `zhr_okreg_wojewodztwa_punktu()` — `bbox`, then crossing parity over all
  rings (`zhr_okreg_punkt_w_pierscieniach()`). PHP turns the JSON keys "10"… into numbers — codes always go through
  `str_pad`/`strval`.
- **Mapping** `zhr_okreg_spis_mapuj()`: `jednostki` (`id`, `nazwa`, `url`, `typ`, `woj[]`), `bledne` (with `powod`: missing
  id/name, missing coordinates, latitude > 90), `poza` (outside the 16 polygons), `poprawione` (longitude outside ±180
  brought back by a multiple of 360° — the registry has values such as −340). Nothing is lost silently: `bledne` and `poza`
  are shown on the settings screen. Type `zhr_okreg_typ_jednostki()` — heuristic from the name (hufiec/szczep/związek drużyn|gromad/
  chorągiew/krąg harcerstwa ⇒ `inne`; gromad/zuch/GZ ⇒ `gromady`; wędrowni ⇒ `wedrownicze`; harcerek/żeńsk/DHek ⇒
  `harcerek`; harcerzy/DH ⇒ `harcerzy`; the rest `inne`).
- **Synchronisation in the background only:** WP-Cron event `zhr_okreg_spis_sync` (`ZHR_OKREG_SPIS_CRON`) — recurring `twicedaily`
  (scheduled on `init`, removed on plugin deactivation) + a single "right now" one on a change of `wojewodztwa`
  (`update_option_`/`add_option_` of the option), when there is no copy at display time (after an error only the retry in 1 h) and on „Pobierz spis teraz”
  (`admin_post_zhr_okreg_odswiez_spis`, nonce + `manage_options`: clears the scheduled ones, schedules now, `spawn_cron()`).
  **Displaying a page never queries the registry** — `zhr_okreg_spis_dane()` reads the option `zhr_okreg_spis` (no autoload).
  `zhr_okreg_spis_pobierz()`: `wp_safe_remote_get` (10 s, limit 2 MB). Error (WP_Error/0/5xx, other HTTP code, unknown
  format or truncated JSON, 0 units or fewer than half the previous count) ⇒ the copy stays, the cause in
  `zhr_okreg_spis_stan` (`blad`, `czas`), retry in 1 h. A copy older than `ZHR_OKREG_SPIS_KOPIA` (30 days) is not
  shown. Sites with `DISABLE_WP_CRON` must have a system cron calling `wp-cron.php`.
- **Profiles in the background:** after a successful list fetch, a single event `zhr_okreg_karty_sync` (`ZHR_OKREG_KARTY_CRON`) →
  `zhr_okreg_karty_pobierz()`: only units from the selected voivodeships with an address in the registry, a profile again only after
  `ZHR_OKREG_KARTY_WIEK` (20 h) since the last attempt, one at a time with a 1 s pause (filter `zhr_okreg_karty_pauza`, tests: 0),
  5 s per request, limit 64 KB; a run lasts at most `ZHR_OKREG_KARTY_PRZEBIEG` (20 s — PHP time limit on the hosting),
  the next run a minute later does the rest (a district with 38 units: 3 runs). Option `zhr_okreg_spis_karty` (no
  autoload, saved after each profile): id ⇒ `hufiec`, `email`, `linki` (address ⇒ label), `czas` (last success),
  `proba`. Profile error ⇒ the previous one stays; a profile older than 30 days is not shown; units outside the district are
  removed during a run. `zhr_okreg_karta_mapuj()` takes only these fields (the rest of the response is skipped);
  `zhr_okreg_linki_jednostki()`: only http(s) with a domain (`javascript:`, `ftp:` etc. rejected), without `https://` —
  added, no duplicates, at most 4; label: Facebook / Instagram / TikTok / YouTube or the site's domain.
- **Render:** no voivodeships — nothing (administrator: link to the settings). Otherwise: a summary, `<nav aria-label="Rodzaje
  jednostek">` (when ≥ 2 types; no JS), per type `<section aria-labelledby>` + `<h2 id="jednostki-…">` (count
  in `.zo-jednostki__ile`) + `<ul class="zo-jednostki__karty">` (sorting with `Collator` pl_PL with numbers or
  `strnatcasecmp`). Card `li.zo-jednostka[data-szukaj]`: type (eyebrow), `<h3>` with the number from the start of the name
  in `.zo-jednostka__nr`, parent unit, „E-mail:” with `mailto:` (`antispambot()` — HTML entities, random; a screen
  reader and the browser read it normally, a simple bot does not), links (`screen-reader-text` with the unit name), „Profil
  w spisie ZHR”. Links in the same card, „Stan na” + source; the error cause for the administrator only.
- **Map** (`inc/unit-map.php`, block `zhr-okreg/unit-map`, attributes `map`, `field`, `dark`): one marker per town with the
  number of its groups and troops (parent units and „Inne” are not counted). No script: links and the „Twoja miejscowość” GET
  form lead to the directory with `?miejscowosc=…`. In the directory the same map has buttons. A town from the map or the
  address filters by the exact town (`data-town`), because a parent unit's name can contain another town.
  **Marker rule:** centres at least 44 px apart on a 278 px wide map (a 320 px phone), labels clear of markers and labels and
  never past the map edge (also hidden ones: they would widen the page); a line leads to the real place. The map is at least
  8 px high per town, so a low map (wide voivodeships) with many towns gets room above and below. A label that does not fit
  appears with the pointer or the focus. The layout is counted before a fetched list is saved and when the voivodeships change
  in the settings (0.5 s for 9 towns, 1 s for 25), and saved in the option `zhr_okreg_unit_map`; the same towns
  always give the same map. After changing the rule, change the number in `zhr_okreg_map_layout()`.
- **Search** (`blocks/units/view.js`, `viewScript` — only on pages with the block, approx. 3 KB, no dependencies):
  the `role="search"` bar is in the HTML with `hidden` (label, `input type=search`, button „Wyczyść”, group of type
  buttons with `aria-pressed`); the script shows it and hides the `<nav>`. Search over `data-szukaj` (name + parent
  unit), ignoring Polish diacritics („l” = „ł”), all words; the counts in the headings and on the type buttons show the
  matching units; `<p role="status">` after 400 ms without typing; Esc clears; no results ⇒ a message. The bar is not
  sticky (on mobile it would cover the list and the focus — WCAG 2.4.11). Styles: `theme.css` (`.zo-jednostki*`,
  `.zo-jednostka*`, type accent from the palette). **Layout by block width, not window width:** `.zo-jednostki { container:
  zo-jednostki / inline-size }`, cards 1 / 2 columns from 40rem / 3 from 60rem of block width, the bar in two columns from
  60rem — the same block in the content column (46rem) and wide (`--zo-szerokosc`) lays out correctly. **Line breaking:** names
  and the parent unit without breaks inside a word (`hyphens: auto` — only Polish hyphenation, the page `lang`);
  an e-mail address may break anywhere (it is not a word); link labels on one line with an ellipsis; type buttons
  `white-space: nowrap` (they wrap whole, like chips). The pattern „Gromady i drużyny” inserts the block as wide.
- **Rebuilding the boundaries:** `python3 -I bin/voivodeship-boundaries.py` (or with a downloaded GeoJSON as an argument).

### Block „Na tej stronie” (`zhr-okreg/na-tej-stronie`)
`zhr_okreg_naglowki_h2( $post_id )` — from the page content (only when it contains this block) collects `core/heading` blocks of level 2,
expands `core/pattern` and `core/block`; anchor = `anchor`/`id` or `sanitize_title( tekst )` (unique, `-2`…). The filter
`render_block_core/heading` adds an `id` to H2 headings without an `id` with the same text (each anchor once). Render: `<nav
aria-label="Na tej stronie">` with `<ol>`, nothing with < 3 headings. Layout in `theme.css`: from 1200 px a `post-content` with the block
is a grid (right column 16rem, from 1440 px 19rem, `position: sticky`), below that the list sits above the content. No JS.

### Header, section navigation, look from the v3.1 mockups (0.12.0, audit T434)
- **Grid from the mockups (0.12.2, measurement T434 v4):** variables in `:root` at the start of `assets/css/theme.css` —
  `--zo-margines` (side margin 1 / 1.5 from 768 / 2rem from 1200 px), `--zo-szerokosc` (content 72 / 78 from 1440 /
  84rem from 1680 px, i.e. 1152 / 1248 / 1344 px) and `--zo-naglowek` (4 / 4.5 / 5.5rem). `theme.json` takes
  `wideSize` and the root's horizontal `padding` from them; patterns and parts have `"contentSize":"var(--zo-szerokosc)"`, and the filter
  `render_block_data` in `functions.php` replaces the old `"75rem"` in the content of pages from before 0.12.2. Fluid typography is
  disabled, so `var()` in `theme.json` is safe.
- **Header** (`parts/header.html`) is sticky (`.zo-header-wrap`, height `--zo-naglowek`; `scroll-padding-top`,
  the `top` of the table of contents and of the section navigation account for this height). The search is a **Details** block (`core/details`, class
  `zo-szukaj`) with the Search block: without JS `<details>` works, `assets/js/header.js` adds focus in the field, Esc and closing
  with a click outside. The open bar makes the header taller (`:has(.zo-szukaj[open])`), it does not cover the content. The FAQ styles
  (`.wp-block-details`) exclude `.zo-szukaj`.
- **Menu panel** (`parts/menu-mobilne.html`): logo from the binding `logo_ciemne_url`, Search, „Jak dołączyć”, menu
  (`overlayMenu: never`; submenus hidden, shown by `aria-expanded="true"` of the core button), contact from the bindings
  `adres`, `email_link`, `telefon_link`. No `ariaLabel` on the menu in the panel — core renders it as a `<div>`.
- **Section navigation** — block `zhr-okreg/w-tej-sekcji` (not insertable, in `templates/page.html` and `template-about.html`),
  data from `zhr_okreg_sekcja( $post_id )` (`inc/blocks.php`): the newest published `wp_navigation` (the one the
  header without `ref` uses), a `core/navigation-submenu` with a link to the page (id or URL path) or one leading to it;
  without a link to the page of the group itself; groups in a submenu (submenu in a submenu) give a flat list of their links. Fallback: the page
  tree. `null` when there is no link to another page. From 992 px `.zo-page:has(> .zo-sekcja-nav)` is a grid (column 17rem,
  from 1200 px 14rem, from 1440 px 16rem | content), the „Na tej stronie” table of contents in the content from 1200 px. Submenus with groups in the header
  on desktop: `:has(> .has-child)` → two columns with headings (32rem).
- **1.5% tax donation page:** layout from 0.12.1 (CEO decision, exception to measurement T434 v4): from 782 px the columns `zo-kolumny-odwrocone`
  in reverse order — content on the left (66%), the card „Do wpisania w PIT” on the right (34%, sticky); steps every 24 px,
  „Kopiuj” in the card like ordinary buttons, 32 px from the subpage heading. Rules only under `.zo-kolumny-odwrocone`.
- **Wide tables in columns** scroll inside their own box, the page does not get wider: the Sheet table and the
  contacts table in `div.zo-przewijana` (`role="region"`, `tabindex="0"`, name from the caption — `zhr_okreg_przewijana()`),
  the „Tabela” block — the core `<figure>` (`overflow-x: auto`) with `tabindex="0"` (no `role`: a `<figure>` with a caption cannot
  have one), old tables from classic content — as before; columns `min-width: 0`.
- **The kit saves content through `wp_slash()`:** `wp_insert_post()` strips slashes, and the pattern registry serialises "--"
  in attributes as `\u002d\u002d`; without this "u002du002d" was left behind (in 0.12.2 a broken `contentSize` — repaired at
  display time).
- **Display-time changes for content from before 0.12.0** (page patterns are copied into the content on creation, so
  pattern changes alone do not reach existing pages): `render_block_data` attaches the bindings `telefon_przycisk` /
  `email_przycisk` to the kit's buttons „Zadzwoń”/„Napisz e-mail” (`inc/bindings.php`); `functions.php`: bold title of a
  list item of `is-style-kroki` → `<h3 class="zo-krok__t">` (level 1 only), „NIP”/„REGON” in `.zo-dl__dt` → „… Okręgu”,
  the link title of `zo-arkusz-link` in `<span class="zo-arkusz-link__t">` (underline without the subtitle), the columns
  `zo-footer__links` as `<nav aria-label="Stopka: …">`, the description „(otwiera się w nowej karcie)” for every
  `target="_blank"` link without it (CSS adds the ↗ icon).
- **Phones:** `zhr_okreg_numery()` splits the field into numbers (≥ 9 digits; a run of several numbers separated only by spaces
  at 9 digits each, 11 with "+"), `zhr_okreg_tel_linki()` — each number as a separate `tel:`, `zhr_okreg_tel()` — the first number.
- The codes sheet block (`arkusz_kody`) has a highlighted link „Lista kodów jednostek” above the table; the calendar — „Dodaj do swojego
  kalendarza” (`zhr_okreg_kalendarz_ical()`: `…/calendar/ical/{id}/public/basic.ics`).

### Starter kit: WordPress sample content
`zhr_okreg_przykladowa_tresc()` — before creating pages moves IDs 1–3 from `wp_install_defaults` to the trash („Hello world!” /
„Witaj, świecie!”, „Sample Page” / „Przykładowa strona”, the „Privacy Policy” draft) only when: type, status and slug (en/pl) are as
after installation, `post_modified_gmt` = `post_date_gmt`, no revisions, at most 1 comment, not the front page / posts page;
the privacy policy draft only when the theme provides the pattern `strona-polityka-prywatnosci` (the Polish draft has the slug of the kit page).
Report: `kosz` (titles) in the message after the click.

### Content gaps
Visitors never see content gaps: `zhr_okreg_hide_gaps()` (theme, `the_content`, priority 19) removes the smallest element with
a gap and containers left empty; a complete sentence before the gap and any element with a `mailto:`/`tel:` link stay. Users who
can edit the page get the highlight below. `zhr_okreg_content_gaps()` lists gaps on the settings screen (`#luki`).
Links to pages without content (`zhr_okreg_page_unfinished()`, list in the transient `zhr_okreg_unfinished`, cleared on every page
save) are left out for visitors by `zhr_okreg_hide_link()`: menu, buttons, tiles, stand-alone links, section navigation, sub-page cards.

`zhr_okreg_luki()` (theme, filter `the_content`, priority 20): the text `[DO UZUPEŁNIENIA…]`, `[DO POTWIERDZENIA…]`,
`[DO WYBORU…]` in `<mark class="zo-luka">`. Text nodes only (`wp_html_split`), not inside `script/style/textarea/title/option/svg`
and an existing `<mark>`; attributes (e.g. `href`, `title`, `data-label`) unchanged. Style in `theme.css` (5.4:1, no change to line height).

### Breadcrumb parent
Without the meta below, the parent is the page of the menu group (`zhr_okreg_section()['strona']`), otherwise the real parent.
Page meta `_zhr_okreg_rodzic_okruszkow` (page ID; `show_in_rest`, write = `edit_post`), the field „Rodzic w okruszkach”
in the document panel (`assets/breadcrumbs.js`). `zhr_okreg_rodzic_okruszkow()` accepts only a published page, not the page
itself, not a descendant, not the front page (otherwise 0 = the real parent). `zhr_okreg_okruszki_podmien()` replaces the ancestors
with the parent's trail (its ancestors + itself) in `block_core_breadcrumbs_items` (core block) and `wpseo_breadcrumb_links`
(Yoast: breadcrumbs and `BreadcrumbList` in JSON-LD from one generator). The page URL is unchanged. The kit sets it for
`dolacz` and `jednostki` → `dla-rodzicow`.

### Footer
`parts/footer.html`: data column (bindings `logo_ciemne_url`, `adres`, `telefony_linki` — office phone + role
phones without duplicates, `email_link`, `profile_linki` — Facebook/Instagram/YouTube) and three lists of links to the starter
pages. CSS grid: 1 / 3 / 4 columns (< 600, ≥ 600, ≥ 1200 px).
The theme's links to kit pages (`href="/{slug}/"`, also with an anchor) are replaced by the `render_block` filter in `inc/pages.php` with
the address from `zhr_okreg_strona_okregu( $slug )`: the page chosen in the setting `strony` (slug ⇒ ID, screen „Strony okręgu”),
otherwise the published page with the kit slug, for the privacy policy `wp_page_for_privacy_policy`. Works in every block
(also in the header, the menu panel and the content of kit pages). In the `zo-footer__list` list an item without a page disappears, and a
`zo-footer__links` column without any item — together with its heading. `zhr_okreg_stan_strony()` (checklist, kit) also takes
the page chosen in the settings. The migration sets `strony` in the option instead of a customised footer.
`zhr_okreg_synchronizowany()` finds the kit's synced pattern by the marker `_zhr_okreg_wzorzec`, and without it by
the kit title or (for partners) the class `zo-partnerzy`.

## Local environment (podman)
Pattern: a pod with MariaDB and WordPress, the repository mounted read-only, WP-CLI as a separate container in the same pod.
Keep passwords in an env file **outside the repository**.
```sh
podman pod create --name zhrdev -p 127.0.0.1:8090:80
podman run -d --pod zhrdev --name zhrdev-db --env-file ~/zhrdev.env docker.io/library/mariadb:11
podman run -d --pod zhrdev --name zhrdev-web --env-file ~/zhrdev.env -v zhrdev-core:/var/www/html \
  -v "$PWD/theme/zhr-okreg:/var/www/html/wp-content/themes/zhr-okreg:ro,z" \
  -v "$PWD/plugin/zhr-okreg-ustawienia:/var/www/html/wp-content/plugins/zhr-okreg-ustawienia:ro,z" \
  docker.io/library/wordpress:php8.3-apache
wp() { podman run -i --rm --user 33:33 --pod zhrdev --env-file ~/zhrdev.env -v zhrdev-core:/var/www/html \
  -v "$PWD/theme/zhr-okreg:/var/www/html/wp-content/themes/zhr-okreg:ro,z" \
  -v "$PWD/plugin/zhr-okreg-ustawienia:/var/www/html/wp-content/plugins/zhr-okreg-ustawienia:ro,z" \
  -v "$PWD/bin:/bin-zo:ro,z" docker.io/library/wordpress:cli-php8.3 wp "$@"; }
wp core install --url=http://127.0.0.1:8090 --title="Okręg Przykładowy" --admin_user=… --admin_password=… \
  --admin_email=admin@okreg-przykladowy.invalid --skip-email
wp language core install pl_PL --activate && wp rewrite structure '/%postname%/'
wp plugin activate zhr-okreg-ustawienia && wp theme activate zhr-okreg
```
`~/zhrdev.env`: `MARIADB_DATABASE`, `MARIADB_USER`, `MARIADB_PASSWORD`, `MARIADB_RANDOM_ROOT_PASSWORD=1`,
`WORDPRESS_DB_HOST=127.0.0.1`, `WORDPRESS_DB_NAME`, `WORDPRESS_DB_USER`, `WORDPRESS_DB_PASSWORD`.

**Clean install from the packages** (as at a district, for the guide and the update test): the same pod **without** mounting
`theme/` and `plugin/`; the packages from `dist/` are uploaded via wp-admin or `wp plugin install /path/….zip`.

**Sheets without Google** (locally): a mu-plugin with a `pre_http_request` filter that for `https://docs.google.com/…`
with a fictional identifier returns a fictional CSV, and for another one — HTML (the "not published" state) or `WP_Error` (outage).
Do not use real sheets of any district, neither in tests nor in screenshots.

## Tests (`bin/tests/`)
| Command | What it checks |
|---|---|
| `wp eval-file /bin-zo/tests/test-settings.php` | data model and bindings (KRS, data controller, role forms, hiding empty ones, Rocket Loader, phones and profiles in the footer, manifest 404/200) |
| `wp eval-file /bin-zo/tests/test-blocks.php` | CSV from the Sheet, Google addresses and validation on save (secret iCal), escaping, fallback copy (7 days), „Odśwież teraz”, administrator hints, calendar, contacts, „Na tej stronie”, SEO, gaps `zo-luka`, breadcrumb parent (core and Yoast) |
| `wp eval-file /bin-zo/tests/test-calendar.php` | calendar: recurrence, exceptions, moved events, daylight saving, no private fields, saved copy and errors, 0 requests on view (fictional feed) |
| `wp eval-file /bin-zo/tests/test-units.php` | unit list: point in polygon, PRG boundaries (known points), mapping of the fictional recording `tests/data/unit-registry.json` (no coordinates, longitude −338, bad slug, HTML in the name), types, synchronisation only in WP-Cron (display = 0 requests), last copy on errors and retry in 1 h, 30 days, „Pobierz spis teraz”, settings, render and screen; unit profiles (`tests/data/unit-profiles.json`: tags, bad e-mail, `javascript:`, `ftp:`, duplicates, > 4 links, troop leader data in the response — not stored), error 500 and an old copy, 30 days, e-mail switch (database cleanup, refetch), voivodeship change |
| `node bin/tests/units.mjs URL SZER [axe.js]` | layout by block width (number of columns, nothing overflows, names without word breaks, buttons on one line — run it for a wide block and in the content column); the block's search in the browser: without JS the list and navigation, with JS the bar with a label, search without Polish diacritics, counts on the buttons and in the headings, live region with inflection, no results, Esc, type from the keyboard, axe; works on any data |
| `wp eval-file /bin-zo/tests/test-compat.php` | old names after T449: all 0.12.9 functions and constants exist with the same values, hooks keep the old callback names and priorities, old names return the results recorded on 0.12.9 (`tests/data/compat-0.12.9.json`; the English classes added in 0.13.1 are removed before comparing) |
| `wp eval-file /bin-zo/tests/test-pages.php` | starter kit: creation, idempotency, no overwriting, privacy page, `a11y-*` statement, trash only for untouched sample content (IDs 1–3 restored), breadcrumb parent |
| `wp eval-file …/test-update.php przygotuj\|sprawdz` | update N−1 → N from the manifest keeps customisations (install from packages, `ZHR_OKREG_MANIFEST`) |
| `node bin/tests/navigation.mjs URL SZER [axe.js]` | header and menu overlay from the keyboard; exit code 1 when a hidden element gets the focus, Tab leaves the open menu or axe reports anything |
| `node bin/tests/width.mjs URL…` | no page is wider than the window at 320 / 390 / 768 / 820 / 1024 / 1280 / 1440 px, the KRS number fits its card, a collapsed FAQ question is 56 px (longer ones: text + 20 px), welcome buttons on mobile ≥ 48 px; data: `wp eval-file /bin-zo/tests/data/wide-table.php` (kit, codes sheet with 5 columns without Google, page `/test-szeroka-tabela/` with wide tables in columns; `… usun` cleans up) — run it for all kit pages and this page |
| `node bin/tests/budget.mjs URL…` | LCP ≤ 2.5 s, CLS 0, transfer ≤ 500 KB, JS ≤ 30 KB, 0 third-party domains |
| `node bin/tests/regression.mjs --adresy … --baza … --wyniki …` | visual regression + axe, `--widths` (default 390,1440; keep a baseline with district data outside the repository) |
| `node bin/tests/breadcrumbs.mjs` | editor panel „Rodzic w okruszkach” with stand-ins for the WordPress packages (no browser): shown for a page, absent for a post |
| `bin/tests/gates.sh` | release gates with a stand-in for podman: no packages without the PHP check or the WP-CLI tests |
| `bin/tests/leak.sh ADRES\|- LISTA` | no forbidden strings in published pages, files and the **whole git history**; PATH+term exceptions in `bin/tests/leak-allowed.txt` (the names of the 16 voivodeships only in `inc/units.php` and `test-units.php`) |

The browser tests share `bin/tests/chrome.mjs` (starting Chrome, commands, removing its profile).
Every PHP test ends with `Success: …` or `Error: …`. In addition: PHPCS WordPress-Extra 0 issues, axe 0 and Nu validator 0
on the changed templates (390 and 1440 px).

## Release (`bin/release.sh`)
1. Change `VERSION` in `zhr-okreg.conf`, move the entries from `## [Nieopublikowane]` in `CHANGELOG.md` to the version section.
2. `ZHR_LISTA_ZAKAZANYCH=/poza/repo/zakazane.txt ZHR_TEST_POD=… ZHR_TEST_ENV=… ZHR_TEST_MOUNTS="-v …" [ZHR_URL_WYDAN=https://…/wydania] bin/release.sh`

The script: writes the version and `Update URI` into `style.css`, the plugin header, `README.md` and `*.asset.php` → **gates**:
`php -l`, PHPCS WordPress-Extra (image `composer:2`, volume `zhr-phpcs` with the standard installed), leak test
(requires `ZHR_LISTA_ZAKAZANYCH`, otherwise aborts), editor panel test, WP-CLI tests in the pod `ZHR_TEST_POD` (aborts when absent) →
reproducible ZIPs (sorted files, fixed date, no hidden files) → `SHA256SUMS`, `NOTKA-<wersja>.md` (section
from CHANGELOG + checksums), `manifest.json` (package addresses from `ZHR_URL_WYDAN`, by default `https://example.invalid/wydania`).
**It publishes nothing.** `--bez-bramek` only for local trials.

## Updates (Update URI + manifest)
- The theme and the plugin have the header `Update URI: https://aktualizacje.zhr-okreg.invalid/`. WordPress then does not query
  wordpress.org, it only calls the filters `update_plugins_{host}` / `update_themes_{host}` — `inc/updates.php` handles them
  (nobody visits the Update URI address; only the host counts).
- The filters read the **manifest** from the constant `ZHR_OKREG_MANIFEST` (in `wp-config.php`, takes precedence; empty = no
  checking) or `ZHR_OKREG_MANIFEST_DOMYSLNY` = `https://github.com/niewesoly/zhr-okreg/releases/latest/download/manifest.json`
  (GitHub Releases; `latest/download` redirects to the file from the latest release, `wp_safe_remote_get` follows
  redirects). Cache 1 h (`zhr_okreg_manifest`, site transient); a network error or 404 (before the first release) =
  no update, no messages. „Sprawdź ponownie” (`update-core.php?force-check=1`) clears this cache:
  `zhr_okreg_manifest_wymus()` on `load-update-core.php` with priority 9 (before core's `wp_update_plugins/themes`, 10),
  only for `update_plugins`/`update_themes`. On this screen core checks at most once a minute.
- Release on GitHub: `ZHR_URL_WYDAN=https://github.com/niewesoly/zhr-okreg/releases/download/v<wersja> bin/release.sh`,
  then the tag `v<wersja>` and a release with the files from `dist/` (both ZIPs, `manifest.json`, `SHA256SUMS`, `NOTKA-<wersja>.md`).
- Format: `{"wersja","wymaga_wp","testowano_wp","wymaga_php","notka","motyw":{"paczka"},"wtyczka":{"paczka"}}`; an update when
  `wersja` > the installed one.
- An update does not touch options, content, templates changed in the editor (`wp_template*` in the database) or `wp_block`.

## Cloudflare: `data-cfasync` (on by default)
The production site sits behind headquarters' Cloudflare, which we **do not change** (we do not ask for changes). Rocket Loader rewrites
the `type` of scripts and loads them with a delay: the HTML validator reports errors, and the menu, „Kopiuj” and the calendar start late.
`inc/cloudflare.php` adds `data-cfasync="false"` to all WordPress scripts (`wp_script_attributes`,
`wp_inline_script_attributes`, fallback `script_loader_tag`) — this disables Rocket Loader per script, without access to Cloudflare.
Setting `bez_rocket`: no key in the option = **on** (a save from code, e.g. a migration, cannot turn it off);
the form sends an explicit `0` for an unchecked field. Without Cloudflare the attribute is harmless.

**Email Address Obfuscation** (Cloudflare) replaces e-mail addresses and `mailto:` links with
`/cdn-cgi/l/email-protection`, which works only with JS (without JS the link leads to a Cloudflare page, the address shows as
"[email protected]"). The `render_block` filter (priority 100, `zhr_okreg_bez_ukrywania_email()`) wraps every block whose HTML has
`mailto:` or an e-mail address as text in the markers `<!--email_off-->` … `<!--/email_off-->` (Cloudflare skips such a
fragment). A block that already has the markers (an inner block of a group, the unit list — there the pair is around the paragraph
with the e-mail only) is left unchanged, so the pairs do not nest. WordPress does not strip HTML comments from the output; the theme
and the plugin minify nothing (Cloudflare Auto Minify was withdrawn in 2024). Addresses in the unit list additionally have
their own entity encoding (`antispambot()`). Without Cloudflare the markers are harmless. Does not cover addresses outside blocks
(e.g. in attributes of elements outside the content) — the theme has none.

## Slug
`zhr-okreg` (theme directory, `zhr-okreg-ustawienia`, text domain, prefix `zhr_okreg_`, block namespace, binding
source) is **final** (CEO decision 19.12.2026). Do not change it after deployment (it orphans the option and the editor
customisations). The display name (`NAME`) and the palette are provisional.

## New district — no code
A district installs two ZIP packages and configures everything in wp-admin: „Ustawienia okręgu” (data, roles, sheets, calendar,
logo for dark backgrounds, outline), Identity (name, logo), style variant, „Utwórz brakujące strony”, gaps, menu.
Guide (Polish): [`admin-guide.md`](admin-guide.md). If a district needs something "in code"
(a different colour, its own field), that is a product change for all districts — not one district's branch.

## Old names (T449, 0.13.0)

Since 0.13.0 the PHP functions and constants have English names. Every old function name still works as a silent
alias (no deprecation notice) in `plugin/…/inc/deprecated.php` (theme: end of `functions.php`), and every old
constant is still defined with the same value; the new constant is defined from the old one. Hooks stay registered
under the old callback names, so `remove_action()`/`remove_filter()` with an old name keeps working. In 0.13.0 the
theme still calls the plugin's old names. The aliases are removed in a later, announced release.

**File names (T518, 0.15.2):** the files have English names too. These keep the old names, because sites store them: the
plugin and theme directories, the template parts `menu-mobilne`, `naglowek-dokumentu`, `naglowek-strony` and `pomoc`, the
template `page-dokument`, block names, pattern slugs and script handles. No other file gets a name from the WordPress template
hierarchy (`page-*`, `single-*`, `archive-*`, …): a pattern is `join-page.php`, not `page-join.php`. `bin/tests/leak-allowed.txt`
lists the old paths as well, because the leak check reads the git history.
`bin/tests/test-compat.php` checks the old names against 0.12.9.

Not renamed (contracts): option, meta, transient, cron hook and filter names, nonces and admin-post actions, block,
pattern and template names and attributes, gettext strings, manifest keys, env vars and CLI flags, file names.

| Old function | New function |
|---|---|
| `zhr_okreg_aktualizacja()` | `zhr_okreg_update_data()` |
| `zhr_okreg_arkusz_blad()` | `zhr_okreg_sheet_error()` |
| `zhr_okreg_arkusz_csv_url()` | `zhr_okreg_sheet_csv_url()` |
| `zhr_okreg_arkusz_dane()` | `zhr_okreg_sheet_data()` |
| `zhr_okreg_arkusz_odswiez()` | `zhr_okreg_sheet_refresh()` |
| `zhr_okreg_arkusz_tabela()` | `zhr_okreg_sheet_table()` |
| `zhr_okreg_bez_rocket_loadera()` | `zhr_okreg_skip_rocket_loader()` |
| `zhr_okreg_bez_ukrywania_email()` | `zhr_okreg_no_email_obfuscation()` |
| `zhr_okreg_blad_zapisu()` | `zhr_okreg_save_error()` |
| `zhr_okreg_brak_danych()` | `zhr_okreg_no_data_hint()` |
| `zhr_okreg_csv_wiersze()` | `zhr_okreg_csv_rows()` |
| `zhr_okreg_ekran()` | `zhr_okreg_settings_screen()` |
| `zhr_okreg_funkcje()` | `zhr_okreg_role_titles()` |
| `zhr_okreg_google_blad()` | `zhr_okreg_google_error()` |
| `zhr_okreg_granice()` | `zhr_okreg_boundaries()` |
| `zhr_okreg_jednostki_lista()` | `zhr_okreg_unit_list()` |
| `zhr_okreg_jednostki_okregu()` | `zhr_okreg_district_units()` |
| `zhr_okreg_jest_wtyczka_seo()` | `zhr_okreg_has_seo_plugin()` |
| `zhr_okreg_kalendarz_embed()` | `zhr_okreg_calendar_embed()` |
| `zhr_okreg_kalendarz_ical()` | `zhr_okreg_calendar_ical()` |
| `zhr_okreg_karta_mapuj()` | `zhr_okreg_profile_map()` |
| `zhr_okreg_karty()` | `zhr_okreg_profiles()` |
| `zhr_okreg_karty_pobierz()` | `zhr_okreg_profiles_fetch()` |
| `zhr_okreg_karty_wyczysc()` | `zhr_okreg_profiles_clear()` |
| `zhr_okreg_karty_zapisane()` | `zhr_okreg_profiles_saved()` |
| `zhr_okreg_kit_synchronizowane()` | `zhr_okreg_kit_synced_patterns()` |
| `zhr_okreg_klucze()` | `zhr_okreg_keys()` |
| `zhr_okreg_linki_jednostki()` | `zhr_okreg_unit_links()` |
| `zhr_okreg_luki()` | `zhr_okreg_placeholders()` |
| `zhr_okreg_manifest_wymus()` | `zhr_okreg_manifest_force_check()` |
| `zhr_okreg_naglowki_h2()` | `zhr_okreg_h2_headings()` |
| `zhr_okreg_numery()` | `zhr_okreg_phone_numbers()` |
| `zhr_okreg_oczysc()` | `zhr_okreg_sanitize()` |
| `zhr_okreg_odmiana()` | `zhr_okreg_plural()` |
| `zhr_okreg_okruszki_podmien()` | `zhr_okreg_breadcrumbs_replace()` |
| `zhr_okreg_organizacja()` | `zhr_okreg_organization()` |
| `zhr_okreg_podpowiedz()` | `zhr_okreg_admin_hint()` |
| `zhr_okreg_pokaz_email()` | `zhr_okreg_show_email()` |
| `zhr_okreg_pola()` | `zhr_okreg_fields()` |
| `zhr_okreg_pola_obrazy()` | `zhr_okreg_image_fields()` |
| `zhr_okreg_pola_tak_nie()` | `zhr_okreg_yes_no_fields()` |
| `zhr_okreg_pole()` | `zhr_okreg_field()` |
| `zhr_okreg_przewijana()` | `zhr_okreg_scrollable()` |
| `zhr_okreg_przykladowa_tresc()` | `zhr_okreg_sample_content()` |
| `zhr_okreg_punkt_w_pierscieniach()` | `zhr_okreg_point_in_rings()` |
| `zhr_okreg_rodzic_okruszkow()` | `zhr_okreg_breadcrumb_parent()` |
| `zhr_okreg_sekcja()` | `zhr_okreg_section()` |
| `zhr_okreg_spis_blad()` | `zhr_okreg_registry_error()` |
| `zhr_okreg_spis_dane()` | `zhr_okreg_registry_data()` |
| `zhr_okreg_spis_mapuj()` | `zhr_okreg_registry_map()` |
| `zhr_okreg_spis_odswiez()` | `zhr_okreg_registry_refresh()` |
| `zhr_okreg_spis_pobierz()` | `zhr_okreg_registry_fetch()` |
| `zhr_okreg_spis_sekcja()` | `zhr_okreg_registry_section()` |
| `zhr_okreg_spis_zaplanuj()` | `zhr_okreg_registry_schedule()` |
| `zhr_okreg_stan_strony()` | `zhr_okreg_page_state()` |
| `zhr_okreg_strona_okregu()` | `zhr_okreg_district_page()` |
| `zhr_okreg_strony_linkowane()` | `zhr_okreg_linked_pages()` |
| `zhr_okreg_strony_obowiazkowe()` | `zhr_okreg_required_pages()` |
| `zhr_okreg_synchronizowany()` | `zhr_okreg_synced_pattern()` |
| `zhr_okreg_tel_linki()` | `zhr_okreg_tel_links()` |
| `zhr_okreg_tresc_wzorca()` | `zhr_okreg_pattern_content()` |
| `zhr_okreg_typ_jednostki()` | `zhr_okreg_unit_type()` |
| `zhr_okreg_typy_jednostek()` | `zhr_okreg_unit_types()` |
| `zhr_okreg_ustawienia()` | `zhr_okreg_settings()` |
| `zhr_okreg_utworz_strony()` | `zhr_okreg_create_pages()` |
| `zhr_okreg_wartosc()` | `zhr_okreg_value()` |
| `zhr_okreg_wojewodztwa()` | `zhr_okreg_voivodeships()` |
| `zhr_okreg_wojewodztwa_punktu()` | `zhr_okreg_point_voivodeships()` |
| `zhr_okreg_wybrane_wojewodztwa()` | `zhr_okreg_selected_voivodeships()` |

| Old constant | New constant |
|---|---|
| `ZHR_OKREG_ARKUSZ_KOPIA` | `ZHR_OKREG_SHEET_COPY_MAX_AGE` |
| `ZHR_OKREG_KARTY_CRON` | `ZHR_OKREG_PROFILES_CRON` |
| `ZHR_OKREG_KARTY_PRZEBIEG` | `ZHR_OKREG_PROFILES_RUN_SECONDS` |
| `ZHR_OKREG_KARTY_WIEK` | `ZHR_OKREG_PROFILES_MAX_AGE` |
| `ZHR_OKREG_MANIFEST_DOMYSLNY` | `ZHR_OKREG_MANIFEST_DEFAULT` |
| `ZHR_OKREG_OPCJA` | `ZHR_OKREG_OPTION` |
| `ZHR_OKREG_RODZIC_OKRUSZKOW` | `ZHR_OKREG_BREADCRUMB_PARENT_META` |
| `ZHR_OKREG_ROLE_WIERSZE` | `ZHR_OKREG_ROLE_ROWS` |
| `ZHR_OKREG_SPIS_CRON` | `ZHR_OKREG_REGISTRY_CRON` |
| `ZHR_OKREG_SPIS_KOPIA` | `ZHR_OKREG_REGISTRY_COPY_MAX_AGE` |
| `ZHR_OKREG_SPIS_STRONA` | `ZHR_OKREG_REGISTRY_PAGE` |
| `ZHR_OKREG_SPIS_URL` | `ZHR_OKREG_REGISTRY_URL` |

## Old CSS names (T449, 0.13.1)

Since 0.13.1 the classes and custom properties that only the code renders have English names, next to the old ones:

- Markup from PHP carries the old class and then the English one (`class="zo-tabela zo-table"`).
- CSS selectors match either name: `:is(.zo-table, .zo-tabela)`, with the same specificity as before.
- Custom properties keep their old definitions; uses read `var(--zo-accent, var(--zo-akcent))`, so a site can set either name.
- JS queries either name and toggles both state classes (`is-skopiowano`, `is-copied`).

Not renamed (content and contracts): every class used in patterns, template parts and templates (admins and the kit save
them in page content), block style names (`is-style-*`), all `.zo-kolumny-odwrocone` rules (the 1.5 % page),
`--zo-margines`, `--zo-szerokosc`, element suffixes that are not Polish words (`__t`, `__d`, `__m`), the runtime unit-type
modifier values (`--gromady`, `--harcerek` …, data keys), the `@container zo-jednostki` name, keyframe names, element
ids and anchors (`#jednostki-gromady`). `--zo-ikona-x` is defined but not used, so it has no new name.
The old names are removed in a later, announced release.

| Old class | New class |
|---|---|
| `zo-arkusz-link--nad` | `zo-arkusz-link--above` |
| `zo-arkusz__stan` | `zo-arkusz__status` |
| `zo-jednostki` | `zo-units` |
| `zo-jednostki__czysc` | `zo-units__clear` |
| `zo-jednostki__grupa` | `zo-units__group` |
| `zo-jednostki__ile` | `zo-units__count` |
| `zo-jednostki__karty` | `zo-units__cards` |
| `zo-jednostki__liczba` | `zo-units__tally` |
| `zo-jednostki__pasek` | `zo-units__bar` |
| `zo-jednostki__pole` | `zo-units__field` |
| `zo-jednostki__pusto` | `zo-units__empty` |
| `zo-jednostki__razem` | `zo-units__total` |
| `zo-jednostki__rodzaje` | `zo-units__type-nav` |
| `zo-jednostki__szukaj` | `zo-units__search` |
| `zo-jednostki__typy` | `zo-units__filters` |
| `zo-jednostki__wynik` | `zo-units__result` |
| `zo-jednostki--gromady` | `zo-units--gromady` |
| `zo-jednostki--harcerek` | `zo-units--harcerek` |
| `zo-jednostki--harcerzy` | `zo-units--harcerzy` |
| `zo-jednostki--wedrownicze` | `zo-units--wedrownicze` |
| `zo-jednostka` | `zo-unit` |
| `zo-jednostka__email` | `zo-unit__email` |
| `zo-jednostka__linki` | `zo-unit__links` |
| `zo-jednostka__nadrzedna` | `zo-unit__parent` |
| `zo-jednostka__nazwa` | `zo-unit__name` |
| `zo-jednostka__nr` | `zo-unit__number` |
| `zo-jednostka__profil` | `zo-unit__profile` |
| `zo-jednostka__rodzaj` | `zo-unit__type` |
| `zo-kalendarz` | `zo-calendar` |
| `zo-kalendarz__linki` | `zo-calendar__links` |
| `zo-kalendarz__pokaz` | `zo-calendar__show` |
| `zo-kalendarz__ramka` | `zo-calendar__frame` |
| `zo-karta` | `zo-card` |
| `zo-karta__t` | `zo-card__t` |
| `zo-karty` | `zo-cards` |
| `zo-kontakty` | `zo-contacts` |
| `zo-luka` | `zo-placeholder` |
| `zo-przewijana` | `zo-scrollable` |
| `zo-tabela` | `zo-table` |
| `zo-sekcja-nav` | `zo-section-nav` |
| `zo-sekcja-nav__d` | `zo-section-nav__d` |
| `zo-sekcja-nav__m` | `zo-section-nav__m` |
| `zo-sekcja-nav__t` | `zo-section-nav__t` |
| `is-skopiowano` | `is-copied` |

| Old custom property | New custom property |
|---|---|
| `--zo-akcent` | `--zo-accent` |
| `--zo-ikona-ext` | `--zo-icon-ext` |
| `--zo-ikona-lupa` | `--zo-icon-search` |
| `--zo-ikona-menu` | `--zo-icon-menu` |
| `--zo-kroki-odstep` | `--zo-steps-gap` |
| `--zo-naglowek` | `--zo-header-h` |
| `--zo-pasek` | `--zo-bar-h` |
| `--zo-sekcja-k` | `--zo-section-col` |
| `--zo-sekcja-o` | `--zo-section-gap` |

## What is never in the repository
- **Data of any district**: names, addresses, phones, e-mails, the district's NIP/REGON/KRS, surnames, unit names, sheet
  and calendar identifiers, logos, region outlines, photos — also in tests, screenshots, commit messages and **history**.
  Fictional examples only („Okręg Przykładowy”, `*.invalid`). The forbidden-strings list lives outside the repository;
  `bin/tests/leak.sh - LISTA` before every commit.
- Passwords, env files, database copies, login cookies, regression baselines from district sites.
- `dist/` and ZIPs (release output).
- Commit author: the project's neutral identity (`ZHR Okręg`), not private data.
