# ZHR Okręg — motyw WordPress dla okręgów ZHR

Wersja: 0.12.0

> Slug `zhr-okreg` (katalog motywu, wtyczka `zhr-okreg-ustawienia`, prefiksy) jest **ostateczny**. Nazwa wyświetlana i paleta są **robocze** — do uzgodnienia z centralą ZHR przed udostępnieniem innym okręgom.

Motyw blokowy (`theme/zhr-okreg`) i wtyczka z ustawieniami okręgu (`plugin/zhr-okreg-ustawienia`). Żadne dane konkretnego
okręgu nie są zapisane w kodzie: nazwa i logo pochodzą z ustawień WordPressa, a adres, kontakty, KRS, adresy kalendarza
i arkuszy — z ekranu „Ustawienia okręgu” (wtyczka).

## Dla administratora okręgu
Instrukcja instalacji i konfiguracji: [`docs/instrukcja-administratora.md`](docs/instrukcja-administratora.md);
co wolno redakcji: [`docs/redakcja.md`](docs/redakcja.md).

## Dla dewelopera
Układ kodu, lokalne środowisko (podman), powiązania i bloki, testy, wydanie, aktualizacje, Cloudflare, czego nie
trzymać w repozytorium: [`docs/deweloper.md`](docs/deweloper.md).

## Wymagania
WordPress 7.2+, PHP 8.3+. Bez innych wtyczek.

## Struktura
| Ścieżka | Zawartość |
|---|---|
| `theme/zhr-okreg/` | motyw: `theme.json` (tokeny), `templates/`, `parts/`, `patterns/` (sekcje i strony startowe), `styles/` (warianty kolorów), `assets/` (CSS, JS kopiowania, czcionki, poziomice) |
| `plugin/zhr-okreg-ustawienia/` | `inc/dane.php` (model danych, `zhr_okreg_wartosc()`), `ekran.php` (ustawienia), `powiazania.php` (źródło powiązań `zhr-okreg/ustawienia`), `bloki.php` + `blocks/` (arkusz, kalendarz, podstrony, kontakty), `strony.php` (kit startowy), `seo.php`, `aktualizacje.php`, `bezpieczenstwo.php` |
| `zhr-okreg.conf` | slug, nazwa, text domain, prefiks, wersja, identyfikator aktualizacji — jedno miejsce |
| `bin/wydanie.sh` | wydanie: wersja → nagłówki → bramki → `dist/*.zip`, `SHA256SUMS`, notka, `manifest.json` |
| `bin/zmien-slug.sh` | zmiana nazwy technicznej — nieużywana (slug ostateczny) |
| `bin/testy/` | testy (opis niżej) |
| `docs/` | instrukcje (PL) |

## Testy i bramki
| Polecenie | Co sprawdza |
|---|---|
| `wp eval-file bin/testy/test-ustawienia.php` | model danych i powiązania (KRS, administrator danych, formy funkcji, ukrywanie pustych) |
| `wp eval-file bin/testy/test-bloki.php` | CSV z Arkusza, adresy Google, escapowanie, kopia zapasowa, kalendarz, kontakty, SEO |
| `wp eval-file bin/testy/test-strony.php` | kit startowy: tworzenie, idempotencja, brak nadpisania, strona prywatności, deklaracja `a11y-*` |
| `wp eval-file bin/testy/test-aktualizacji.php przygotuj\|sprawdz` | aktualizacja N−1 → N zachowuje dostosowania |
| `node bin/testy/nawigacja.mjs URL SZER [axe.js]` | nagłówek i nakładka menu z klawiatury, axe |
| `node bin/testy/budzet.mjs URL…` | budżet wydajności (LCP, CLS, wagi, obce domeny) |
| `node bin/testy/regresja.mjs --adresy … --baza …` | regresja wizualna + axe (bazę trzymaj poza repozytorium, jeśli zawiera dane okręgu) |
| `bin/testy/wyciek.sh ADRES\|- LISTA` | brak danych konkretnego okręgu w stronach, plikach i **historii git** |

PHPCS: standard WordPress-Extra, 0 uwag. Wydanie: `ZHR_LISTA_ZAKAZANYCH=… bin/wydanie.sh` (niczego nie publikuje).

## Zasady
- Dane okręgu tylko w ustawieniach; w repozytorium (także w historii) brak danych żadnego okręgu — sprawdza to test „wycieku”
  z listą ciągów trzymaną poza repozytorium. Zrzuty w `docs/img/` wyłącznie z fikcyjnego „Okręgu Przykładowego”.
- Dostępność: WCAG 2.1 AA (polska ustawa) jako minimum, 2.2 AA jako cel; axe 0, walidator HTML (Nu) 0.
- Animacje tylko `transform`/`opacity`, z `prefers-reduced-motion`; bez przesunięć układu (CLS 0).
- Tokeny tylko w `theme.json` (bez „magicznych liczb” w CSS); czcionki lokalne (podzbiory latin i polskie znaki), 0 zasobów zewnętrznych.
- Wzory (poziomice, kontur) nigdy pod akapitem, tabelą, listą ani formularzem.

## Licencja
GPL-2.0-or-later (plik `LICENSE`). Czcionki: Poppins i Arimo — SIL OFL 1.1 (`theme/zhr-okreg/assets/fonts/LICENSE-OFL.txt`;
Arimo potwierdzone w tabeli „name” plików: Copyright 2020 The Arimo Project Authors, licencja openfontlicense.org).
