# Jak współpracować

- Język: polski (kod, komentarze, dokumenty). Nazwy funkcji z prefiksem `zhr_okreg_`, text domain `zhr-okreg`.
- **Żadnych danych konkretnego okręgu** w kodzie, wzorcach, testach, zrzutach i opisach commitów (nazwy, adresy, NIP,
  e-maile, identyfikatory arkuszy, zdjęcia, logo, kontur regionu). Dane — tylko w Ustawieniach okręgu na stronie.
  Przed commitem: `bin/testy/wyciek.sh - PLIK_Z_CIĄGAMI` (plik trzymaj poza repozytorium).
- Małe commity z opisem „co i po co”. Każda zmiana przechodzi: PHPCS WordPress-Extra 0, testy z `bin/testy/`, axe 0
  i walidator HTML 0 na zmienionych szablonach (390 i 1440 px).
- Wygląd tylko przez tokeny `theme.json`; animacje tylko `transform`/`opacity` z `prefers-reduced-motion`.
- Zmiany dla użytkowników opisz w `CHANGELOG.md` (sekcja „Nieopublikowane”).
