# ZHR Okręg — motyw WordPress dla okręgów ZHR

> Nazwa i paleta są **robocze** — do uzgodnienia z centralą ZHR przed udostępnieniem innym okręgom.

Motyw blokowy (`theme/zhr-okreg`) i wtyczka z ustawieniami okręgu (`plugin/zhr-okreg-ustawienia`). Żadne dane konkretnego
okręgu nie są zapisane w kodzie: nazwa i logo pochodzą z ustawień WordPressa, a adres, kontakty, KRS, adresy kalendarza
i arkuszy — z ekranu „Ustawienia okręgu” (wtyczka).

## Wymagania
WordPress 7.2+, PHP 8.3+. Bez innych wtyczek.

## Struktura
| Ścieżka | Zawartość |
|---|---|
| `theme/zhr-okreg/` | motyw: `theme.json`, `templates/`, `parts/`, `patterns/`, `styles/` (warianty), `assets/` |
| `plugin/zhr-okreg-ustawienia/` | ustawienia okręgu, źródło powiązań bloków, bloki dynamiczne |
| `zhr-okreg.conf` | nazwa/slug/text domain w jednym miejscu |
| `bin/` | skrypty: wydanie, zmiana nazwy, testy |
| `docs/` | instrukcja dla administratora okręgu (PL) |

## Zasady
- Dane okręgu tylko w ustawieniach; w repozytorium brak danych żadnego okręgu (sprawdza to test „wycieku”).
- Dostępność: WCAG 2.1 AA (polska ustawa) jako minimum, 2.2 AA jako cel; axe 0, walidator HTML 0.
- Animacje tylko `transform`/`opacity`, z `prefers-reduced-motion`; bez przesunięć układu.
- Czcionki lokalne (Poppins, Arimo — podzbiory latin i latin-ext), bez zasobów zewnętrznych.

## Licencja
GPL-2.0-or-later (plik `LICENSE`). Czcionki: Poppins — SIL OFL 1.1 (`theme/zhr-okreg/assets/fonts/LICENSE-OFL.txt`);
Arimo — licencję potwierdzić przed pierwszym wydaniem.
