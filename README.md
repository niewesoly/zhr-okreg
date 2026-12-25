# ZHR Okręg — WordPress theme for ZHR districts

Version: 0.15.0

> The slug `zhr-okreg` (theme directory, plugin `zhr-okreg-ustawienia`, prefixes) is **final**. The display name and the palette are **provisional** — to be agreed with ZHR headquarters before sharing with other districts.

A block theme (`theme/zhr-okreg`) and a district settings plugin (`plugin/zhr-okreg-ustawienia`). No data of any specific
district is stored in the code: the name and logo come from the WordPress settings, and the address, contacts, KRS, calendar
and sheet addresses — from the „Ustawienia okręgu” screen (plugin).

## For the district administrator
Installation and configuration guide (Polish): [`docs/instrukcja-administratora.md`](docs/instrukcja-administratora.md);
what editors may do (Polish): [`docs/redakcja.md`](docs/redakcja.md).

## For the developer
Code layout, local environment (podman), bindings and blocks, tests, release, updates, Cloudflare, what not to
keep in the repository: [`docs/deweloper.md`](docs/deweloper.md).

## Requirements
WordPress 7.2+, PHP 8.3+. No other plugins.

## Structure
| Path | Contents |
|---|---|
| `theme/zhr-okreg/` | theme: `theme.json` (tokens), `templates/`, `parts/`, `patterns/` (sections and starter pages), `styles/` (colour variants), `assets/` (CSS, copy JS, fonts, contour lines) |
| `plugin/zhr-okreg-ustawienia/` | `inc/dane.php` (data model, `zhr_okreg_wartosc()`), `ekran.php` (settings), `powiazania.php` (binding source `zhr-okreg/ustawienia`), `bloki.php` + `blocks/` (sheet, calendar, unit map, subpages, contacts), `strony.php` (starter kit), `seo.php`, `aktualizacje.php`, `bezpieczenstwo.php` |
| `zhr-okreg.conf` | slug, name, version, update identifier — a single place |
| `bin/wydanie.sh` | release: version → headers → gates → `dist/*.zip`, `SHA256SUMS`, note, `manifest.json` |
| `bin/testy/` | tests (described below) |
| `docs/` | guides (PL) |

## Tests and gates
| Command | What it checks |
|---|---|
| `wp eval-file bin/testy/test-ustawienia.php` | data model and bindings (KRS, data controller, role forms, hiding empty ones) |
| `wp eval-file bin/testy/test-bloki.php` | CSV from the Sheet, Google addresses, escaping, fallback copy, calendar, contacts, SEO |
| `wp eval-file bin/testy/test-jednostki.php` | unit list from the ZHR registry: fetch, errors, copies, profiles, map, settings |
| `wp eval-file bin/testy/test-kalendarz.php` | next events: iCal parsing, recurrence, saved copy, errors |
| `wp eval-file bin/testy/test-compat.php` | old function and constant names still work as in 0.12.9 |
| `wp eval-file bin/testy/test-strony.php` | starter kit: creation, idempotency, no overwriting, privacy page, `a11y-*` statement |
| `wp eval-file bin/testy/test-aktualizacji.php przygotuj\|sprawdz` | update N−1 → N keeps customisations |
| `node bin/testy/nawigacja.mjs URL SZER [axe.js]` | header and menu overlay from the keyboard, axe |
| `node bin/testy/okruszki.mjs` | editor panel „Rodzic w okruszkach” (no browser) |
| `bin/testy/bramki.sh` | release gates stop the release when a check cannot run |
| `node bin/testy/budzet.mjs URL…` | performance budget (LCP, CLS, weights, third-party domains) |
| `node bin/testy/regresja.mjs --adresy … --baza …` | visual regression + axe (keep the baseline outside the repository if it contains district data) |
| `bin/testy/wyciek.sh ADRES\|- LISTA` | no data of a specific district in pages, files and **git history** |

PHPCS: WordPress-Extra standard, 0 issues. Release: `ZHR_LISTA_ZAKAZANYCH=… ZHR_TEST_POD=… ZHR_TEST_ENV=… ZHR_TEST_MOUNTS=… bin/wydanie.sh` (publishes nothing).

## Rules
- District data only in the settings; the repository (history included) holds no data of any district — the "leak" test checks this
  with a list of strings kept outside the repository. Screenshots in `docs/img/` only from the fictional „Okręgu Przykładowego”.
- Accessibility: WCAG 2.1 AA (Polish law) as the minimum, 2.2 AA as the target; axe 0, HTML validator (Nu) 0.
- Animations only `transform`/`opacity`, with `prefers-reduced-motion`; no layout shifts (CLS 0).
- Tokens only in `theme.json` (no "magic numbers" in CSS); local fonts (latin subsets and Polish characters), 0 external resources.
- Patterns (contour lines, outline) never under a paragraph, table, list or form.

## Licence
GPL-2.0-or-later (file `LICENSE`). Fonts: Poppins and Arimo — SIL OFL 1.1 (`theme/zhr-okreg/assets/fonts/LICENSE-OFL.txt`;
Arimo confirmed in the „name” table of the files: Copyright 2020 The Arimo Project Authors, licence openfontlicense.org).
