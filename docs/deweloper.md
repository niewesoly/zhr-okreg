# ZHR Okręg — dokumentacja dla dewelopera

Motyw blokowy + wtyczka ustawień dla stron okręgów ZHR. Kod, komentarze i dokumenty po polsku (zob. `CONTRIBUTING.md`).
Wymagania: WordPress 7.2+, PHP 8.3+, bez innych wtyczek. Narzędzia lokalne: podman, node (≥ 22, wbudowany `fetch`
i `WebSocket`), Google Chrome (testy CDP), python3.

## Układ repozytorium
| Ścieżka | Zawartość |
|---|---|
| `zhr-okreg.conf` | slug, nazwa, slug wtyczki, text domain, prefiks, **wersja**, `UPDATE_URI` — jedno źródło dla skryptów |
| `theme/zhr-okreg/` | `theme.json` (tokeny: kolory, kroje, skala, odstępy), `templates/`, `parts/` (nagłówek, stopka), `patterns/` (sekcje i strony startowe, kategoria „ZHR Okręg”), `styles/` (warianty: jezioro, wrzos, ognisko; „Las” to domyślny `theme.json`), `assets/` (CSS, JS kopiowania, czcionki, poziomice), `functions.php` |
| `plugin/zhr-okreg-ustawienia/` | `zhr-okreg-ustawienia.php` (nagłówki, stałe `ZHR_OKREG_OPCJA`, `ZHR_OKREG_KRS_ZHR`, `require` modułów) i `inc/`: |
| ├ `inc/dane.php` | model danych: pola (`zhr_okreg_pola()`, `_tak_nie()`, `_obrazy()`), funkcje z formą m/ż, `zhr_okreg_wartosc( $klucz, $args )` — **jedyne** miejsce, które zamienia ustawienia na tekst/HTML |
| ├ `inc/ekran.php` | ekran Ustawienia → Ustawienia okręgu (Settings API, bez JS), sanitizacja `zhr_okreg_oczysc()`, lista kontrolna |
| ├ `inc/powiazania.php` | źródło powiązań bloków `zhr-okreg/ustawienia`, ukrywanie bloków z pustym powiązaniem, wartości w edytorze |
| ├ `inc/jednostki.php` + `dane/` | lista jednostek ze Spisu jednostek ZHR: województwa (TERYT), granice PRG `dane/wojewodztwa.json` (źródło i licencja: `dane/ZRODLO.md`), punkt w wielokącie, mapowanie i walidacja, synchronizacja WP-Cron |
| ├ `inc/bloki.php` + `blocks/` | bloki dynamiczne `zhr-okreg/arkusz`, `/jednostki`, `/kalendarz`, `/podstrony`, `/kontakty`, `/na-tej-stronie` (render w PHP, edytor w `blocks/edytor.js` z `ServerSideRender`), lista bloków dla Redaktora |
| ├ `inc/strony.php` | kit startowy (szkice stron ze wzorców motywu, wzorce synchronizowane, menu, strona prywatności, nieruszona przykładowa treść WordPressa do kosza) |
| ├ `inc/okruszki.php` + `assets/okruszki.js` | „rodzic w okruszkach” (meta strony, pole w panelu dokumentu) dla bloku Okruszki i Yoast SEO |
| ├ `inc/seo.php`, `bezpieczenstwo.php` | meta/JSON-LD; nagłówki bezpieczeństwa, wyłączone XML-RPC, lista kont REST dla gości |
| ├ `inc/aktualizacje.php` | aktualizacje motywu i wtyczki z manifestu (Update URI) |
| └ `inc/cloudflare.php` | `data-cfasync="false"` na skryptach (Rocket Loader) |
| `bin/wydanie.sh` | wydanie: nagłówki wersji → bramki → `dist/` |
| `bin/granice-wojewodztw.py` | odtworzenie `dane/wojewodztwa.json` z PRG (GUGiK), tylko biblioteka standardowa Pythona |
| `bin/zmien-slug.sh` | zmiana nazwy technicznej — **nieużywana**: slug jest ostateczny |
| `bin/testy/` | testy (niżej) |
| `docs/` | instrukcje (PL), `docs/img/` — zrzuty wyłącznie z fikcyjnego „Okręgu Przykładowego” |
| `dist/` | wynik `wydanie.sh` (w `.gitignore`) |

## Jak to się łączy
```
Ustawienia → Ustawienia okręgu (ekran.php) ──zapis──▶ opcja `zhr_okreg_ustawienia` (tablica)
                                                         │
                                  zhr_okreg_wartosc( klucz ) (dane.php)
                       ┌─────────────────────┼──────────────────────────┐
  powiązania bloków (powiazania.php)   bloki dynamiczne (blocks/*/render.php)   seo.php
  "metadata":{"bindings":{"content":     arkusz: CSV z Google, cache           JSON-LD
   {"source":"zhr-okreg/ustawienia",     kalendarz: iframe po kliknięciu
    "args":{"key":"adres"}}}}            kontakty, podstrony
                       │
  wzorce i części motywu (theme/…/patterns, parts) — bez danych, tylko klucze
```
- Motyw **nie zna danych okręgu**. Wzorce i części używają powiązań (`"source":"zhr-okreg/ustawienia","args":{"key":"…"}`)
  albo bloków wtyczki. Nowe pole = klucz w `zhr_okreg_pola()` (pojawi się na ekranie i w sanitizacji) + ewentualnie
  przypadek w `zhr_okreg_wartosc()` dla wartości pochodnych (np. `telefon_link`, `krs_1procent_etykieta`, `rola_email_link`).
- Puste powiązanie ⇒ blok nie jest renderowany (`render_block`), administrator widzi link „Uzupełnij w Ustawieniach okręgu”.
- Nazwa i logo — rdzeń WordPressa (`blogname`, `site_logo`); logo na ciemne tło i kontur — identyfikatory załączników
  w opcji (kontur trafia do CSS jako `--zhr-okreg-kontur` + klasa `ma-kontur`).
- Bez wtyczki motyw działa, ale bez danych (puste miejsca znikają). Aktualizacje motywu też obsługuje wtyczka.

### Bloki Google
- `zhr-okreg/arkusz` (`render.php`, `zhr_okreg_arkusz_*` w `bloki.php`): adres z ustawień (`arkusz_jednostki` /
  `arkusz_kody`) → `zhr_okreg_arkusz_csv_url()` — tylko `https://docs.google.com`; `/d/e/ID/pub…` → `pub?output=csv`,
  `/d/ID/edit` → `export?format=csv`, `gid` z zapytania lub `#gid=`. Pobranie `wp_remote_get` (5 s, 3 przekierowania),
  odpowiedź HTML (strona logowania) = błąd. Parser CSV RFC 4180, wiersz nagłówków = najpełniejszy z pierwszych 5, bez
  pustych wierszy/kolumn, limit 1000. Cache: transient 1 h + ostatnia dobra kopia w opcji (bez autoload) pod
  `zhr_okreg_arkusz_<md5(csv_url)>`; przy błędzie kopia (najwyżej `ZHR_OKREG_ARKUSZ_KOPIA` = 7 dni od jej `czas`) +
  transient do 15 min; bez kopii transient `{"blad": …}` na 15 min (bez zapytań do Google). Przyczyna (zły adres /
  nieopublikowany — HTML albo 4xx / Google nie odpowiada — `WP_Error`, 0, 5xx) w `zhr_okreg_arkusz_blad()`; render
  pokazuje ją tylko administratorowi (`zhr_okreg_podpowiedz()`). „Odśwież teraz”: `admin_post_zhr_okreg_odswiez_arkusze`
  (nonce + `manage_options`) → `zhr_okreg_arkusz_odswiez()` (usuwa transient, pobiera; kopia zostaje).
  Wyjście: `<table>` z `caption`, `th scope`, `data-label` (karty na telefonie), `make_clickable` po `esc_html`.
- `zhr-okreg/kalendarz`: `zhr_okreg_kalendarz_embed()` — tylko `https://calendar.google.com`, identyfikator z `src=`,
  `cid=` (base64) albo `/calendar/ical/ID/…`, walidowany wyrażeniem; wynik `embed?src=…&ctz=Europe/Warsaw&mode=AGENDA&hl=pl`.
  HTML bez iframe; `view.js` tworzy iframe (z `title`) dopiero po kliknięciu i przenosi fokus. 0 żądań do Google przed kliknięciem.
- Walidacja przy zapisie: `zhr_okreg_google_blad( $klucz, $adres )` (te same parsery co bloki; tajny iCal
  `/calendar/ical/…/private…` odrzucany). `zhr_okreg_oczysc()` zostawia wtedy poprzednią wartość i dodaje
  `add_settings_error` (tylko gdy jest ekran — zapis z WP-CLI/migracji po cichu zostawia poprzednią wartość).

### Lista jednostek ze Spisu jednostek ZHR (`zhr-okreg/jednostki`, `inc/jednostki.php`)
- **API:** `GET https://spis-jednostek.zhr.pl/api/index.php/scoutGroup` → `{"status":"OK","list":[…]}` (stan 20.12.2026:
  ok. 1000 jednostek, ok. 230 KB, wszystko w jednej odpowiedzi — bez stronicowania; Cloudflare, `cache-control: no-store`,
  bez ETag, bez nagłówków CORS i limitów). Pola (wszystkie tekstem): `id_scout_group`, `sg_url`, `sg_url_qty`, `sg_name`,
  `sg_lat`, `sg_lng`. Strona jednostki: `https://spis-jednostek.zhr.pl/druzyna/{sg_url}` + `-{sg_url_qty}` gdy > 1.
- **Publiczny profil jednostki:** `GET …/scoutGroup/get/{sg_url}[-{qty}]` → `{"scout_group":{…}}` z polami
  `id_scout_group`, `sg_name`, `parent_name` (jednostka nadrzędna), `sg_email_main` (e-mail kontaktowy — w formularzu
  spisu opisany jako publiczny), `sg_links` (linki, jeden w wierszu), `sg_lat`, `sg_lng`, `sg_zoom`, `sg_data_update`
  (stan 20.12.2026, ok. 0,3–0,5 KB, 0,15–0,6 s). **Imienia, nazwiska, stopni i telefonu drużynowego publiczny profil
  nie ma** — są tylko w formularzu edycji po zalogowaniu; tego nie używamy (decyzja CEO 20.12.2026: dane drużynowego
  tylko, gdyby były publiczne).
- **RODO (decyzja CEO 20.12.2026):** dane członków organizacji, okręg może je przetwarzać; każdy okręg jest osobnym
  administratorem i decyduje przełącznikiem `spis_email` („Pokazuj kontakt e-mail jednostek”, domyślnie włączony;
  `zhr_okreg_pokaz_email()`). Zapisujemy tylko: nazwę (`sanitize_text_field`, ≤ 200 znaków), adres profilu w spisie (slug
  `^[a-z0-9-]+$`, inaczej bez linku), rodzaj (z nazwy), jednostkę nadrzędną, e-mail (`is_email`, tylko przy włączonym
  przełączniku — wyłączenie od razu czyści adresy w bazie, włączenie pobiera profile ponownie) i linki. Położenie służy
  tylko do przypisania województwa. Wzorzec polityki prywatności ma akapit „Lista gromad i drużyn (Spis jednostek ZHR)”.
  Spis pyta serwer, nie przeglądarka odwiedzającego.
- **Województwa:** `zhr_okreg_wojewodztwa()` (kod TERYT ⇒ nazwa), ustawienie `wojewodztwa` (lista kodów; `zhr_okreg_oczysc()`
  przepuszcza tylko znane kody). Granice: `dane/wojewodztwa.json` z PRG (GUGiK, „bezpłatnie i do dowolnego
  wykorzystania”), Douglas–Peucker 0,003° (ok. 250 m), 4 miejsca po przecinku, ok. 180 KB, `bbox` na województwo; plik
  czytany tylko przy synchronizacji. `zhr_okreg_wojewodztwa_punktu()` — `bbox`, potem parzystość przecięć po wszystkich
  pierścieniach (`zhr_okreg_punkt_w_pierscieniach()`). Klucze JSON „10”… PHP zamienia na liczby — kody zawsze przez
  `str_pad`/`strval`.
- **Mapowanie** `zhr_okreg_spis_mapuj()`: `jednostki` (`id`, `nazwa`, `url`, `typ`, `woj[]`), `bledne` (z `powod`: brak
  id/nazwy, brak współrzędnych, szerokość > 90), `poza` (poza 16 wielokątami), `poprawione` (długość poza ±180
  sprowadzona o wielokrotność 360° — w spisie zdarzają się wartości typu −340). Nic nie ginie po cichu: `bledne` i `poza`
  są na ekranie ustawień. Rodzaj `zhr_okreg_typ_jednostki()` — heurystyka z nazwy (hufiec/szczep/związek drużyn|gromad/
  chorągiew/krąg harcerstwa ⇒ `inne`; gromad/zuch/GZ ⇒ `gromady`; wędrowni ⇒ `wedrownicze`; harcerek/żeńsk/DHek ⇒
  `harcerek`; harcerzy/DH ⇒ `harcerzy`; reszta `inne`).
- **Synchronizacja tylko w tle:** zdarzenie WP-Cron `zhr_okreg_spis_sync` (`ZHR_OKREG_SPIS_CRON`) — cykliczne `twicedaily`
  (planowane na `init`, usuwane przy dezaktywacji wtyczki) + pojedyncze „od razu” przy zmianie `wojewodztwa`
  (`update_option_`/`add_option_` opcji), przy braku kopii w czasie wyświetlenia i przy „Pobierz spis teraz”
  (`admin_post_zhr_okreg_odswiez_spis`, nonce + `manage_options`: czyści zaplanowane, planuje teraz, `spawn_cron()`).
  **Wyświetlenie strony nigdy nie pyta spisu** — `zhr_okreg_spis_dane()` czyta opcję `zhr_okreg_spis` (bez autoload).
  `zhr_okreg_spis_pobierz()`: `wp_safe_remote_get` (10 s, limit 2 MB). Błąd (WP_Error/0/5xx, inny kod HTTP, nieznany
  format lub ucięty JSON, 0 jednostek albo mniej niż połowa poprzedniej liczby) ⇒ kopia zostaje, przyczyna w
  `zhr_okreg_spis_stan` (`blad`, `czas`), ponowienie za 1 h. Kopia starsza niż `ZHR_OKREG_SPIS_KOPIA` (30 dni) nie jest
  pokazywana. Strony z `DISABLE_WP_CRON` muszą mieć systemowy cron wywołujący `wp-cron.php`.
- **Profile w tle:** po udanym pobraniu listy pojedyncze zdarzenie `zhr_okreg_karty_sync` (`ZHR_OKREG_KARTY_CRON`) →
  `zhr_okreg_karty_pobierz()`: tylko jednostki z wybranych województw z adresem w spisie, profil ponownie dopiero po
  `ZHR_OKREG_KARTY_WIEK` (20 h) od ostatniej próby, po jednym z przerwą 1 s (filtr `zhr_okreg_karty_pauza`, testy: 0),
  5 s na żądanie, limit 64 KB; przebieg trwa najwyżej `ZHR_OKREG_KARTY_PRZEBIEG` (20 s — limit czasu PHP na hostingu),
  resztę robi kolejny przebieg za minutę (okręg z 38 jednostkami: 3 przebiegi). Opcja `zhr_okreg_spis_karty` (bez
  autoload, zapis po każdym profilu): id ⇒ `hufiec`, `email`, `linki` (adres ⇒ etykieta), `czas` (ostatni sukces),
  `proba`. Błąd profilu ⇒ zostaje poprzedni; profil starszy niż 30 dni nie jest pokazywany; jednostki spoza okręgu są
  usuwane przy przebiegu. `zhr_okreg_karta_mapuj()` bierze tylko te pola (reszta odpowiedzi pomijana);
  `zhr_okreg_linki_jednostki()`: tylko http(s) z domeną (`javascript:`, `ftp:` itp. odrzucone), bez `https://` —
  dopisany, bez powtórzeń, najwyżej 4; etykieta: Facebook / Instagram / TikTok / YouTube albo domena strony.
- **Render:** bez województw — nic (administrator: link do ustawień). Inaczej: podsumowanie, `<nav aria-label="Rodzaje
  jednostek">` (gdy ≥ 2 rodzaje; bez JS), dla rodzaju `<section aria-labelledby>` + `<h2 id="jednostki-…">` (liczba
  w `.zo-jednostki__ile`) + `<ul class="zo-jednostki__karty">` (sortowanie `Collator` pl_PL z liczbami albo
  `strnatcasecmp`). Karta `li.zo-jednostka[data-szukaj]`: rodzaj (eyebrow), `<h3>` z numerem z początku nazwy
  w `.zo-jednostka__nr`, jednostka nadrzędna, „E-mail:” z `mailto:` (`antispambot()` — encje HTML, losowo; czytnik
  ekranu i przeglądarka czytają normalnie, prosty robot nie), linki (`screen-reader-text` z nazwą jednostki), „Profil
  w spisie ZHR”. Linki w tej samej karcie, „Stan na” + źródło; przyczyna błędu tylko dla administratora.
- **Wyszukiwarka** (`blocks/jednostki/view.js`, `viewScript` — tylko na stronach z blokiem, ok. 3 KB, bez zależności):
  pasek `role="search"` jest w HTML z `hidden` (etykieta, `input type=search`, przycisk „Wyczyść”, grupa przycisków
  rodzaju z `aria-pressed`); skrypt go pokazuje i ukrywa `<nav>`. Szukanie po `data-szukaj` (nazwa + jednostka
  nadrzędna), bez polskich znaków („l” = „ł”), wszystkie słowa; liczby w nagłówkach i na przyciskach rodzajów pokazują
  pasujące jednostki; `<p role="status">` po 400 ms bez pisania; Esc czyści; brak wyników ⇒ komunikat. Pasek nie jest
  przyklejony (na telefonie zasłaniałby listę i fokus — WCAG 2.4.11). Style: `theme.css` (`.zo-jednostki*`,
  `.zo-jednostka*`, akcent rodzaju z palety). **Układ wg szerokości bloku, nie okna:** `.zo-jednostki { container:
  zo-jednostki / inline-size }`, karty 1 / 2 kolumny od 40rem / 3 od 60rem szerokości bloku, pasek w dwóch kolumnach od
  60rem — ten sam blok w kolumnie treści (46rem) i szeroki (`--zo-szerokosc`) układa się poprawnie. **Łamanie tekstu:** nazwy
  i jednostka nadrzędna bez łamania w środku słowa (`hyphens: auto` — tylko dzielenie wyrazów po polsku, `lang` strony);
  adres e-mail może się złamać gdziekolwiek (to nie słowo); etykiety linków w jednej linii z wielokropkiem; przyciski
  rodzaju `white-space: nowrap` (zawijają się całe, jak chipy). Wzorzec „Gromady i drużyny” wstawia blok jako szeroki.
- **Odtworzenie granic:** `python3 -I bin/granice-wojewodztw.py` (albo z pobranym GeoJSON jako argument).

### Blok „Na tej stronie” (`zhr-okreg/na-tej-stronie`)
`zhr_okreg_naglowki_h2( $post_id )` — z treści strony (tylko gdy zawiera ten blok) zbiera bloki `core/heading` poziomu 2,
rozwija `core/pattern` i `core/block`; kotwica = `anchor`/`id` albo `sanitize_title( tekst )` (unikalna, `-2`…). Filtr
`render_block_core/heading` dopisuje `id` nagłówkom H2 bez `id` o tym samym tekście (każda kotwica raz). Render: `<nav
aria-label="Na tej stronie">` z `<ol>`, nic przy < 3 nagłówkach. Układ w `theme.css`: od 1200 px `post-content` z blokiem
jest siatką (prawa kolumna 16rem, od 1440 px 19rem, `position: sticky`), niżej lista nad treścią. Bez JS.

### Nagłówek, nawigacja sekcji, wygląd z makiet v3.1 (0.12.0, audyt T434)
- **Siatka z makiet (0.12.2, pomiar T434 v4):** zmienne w `:root` na początku `assets/css/theme.css` —
  `--zo-margines` (margines boczny 1 / 1,5 od 768 / 2rem od 1200 px), `--zo-szerokosc` (treść 72 / 78 od 1440 /
  84rem od 1680 px, czyli 1152 / 1248 / 1344 px) i `--zo-naglowek` (4 / 4,5 / 5,5rem). `theme.json` bierze z nich
  `wideSize` i poziomy `padding` korzenia; wzorce i części mają `"contentSize":"var(--zo-szerokosc)"`, a filtr
  `render_block_data` w `functions.php` zamienia stare `"75rem"` w treści stron sprzed 0.12.2. Typografia płynna jest
  wyłączona, więc `var()` w `theme.json` jest bezpieczne.
- **Nagłówek** (`parts/header.html`) przyklejony (`.zo-header-wrap`, wysokość `--zo-naglowek`; `scroll-padding-top`,
  `top` spisu i nawigacji sekcji liczą tę wysokość). Wyszukiwarka to blok **Szczegóły** (`core/details`, klasa
  `zo-szukaj`) z blokiem Szukaj: bez JS działa `<details>`, `assets/js/naglowek.js` daje fokus w polu, Esc i zamknięcie
  kliknięciem obok. Otwarty pasek wydłuża nagłówek (`:has(.zo-szukaj[open])`), nie zasłania treści. Style FAQ
  (`.wp-block-details`) wyłączają `.zo-szukaj`.
- **Panel menu** (`parts/menu-mobilne.html`): logo z powiązania `logo_ciemne_url`, Szukaj, „Jak dołączyć”, menu
  (`overlayMenu: never`; podmenu ukryte, pokazuje je `aria-expanded="true"` przycisku rdzenia), kontakt z powiązań
  `adres`, `email_link`, `telefon_link`. Bez `ariaLabel` w menu w panelu — rdzeń renderuje je jako `<div>`.
- **Nawigacja sekcji** — blok `zhr-okreg/w-tej-sekcji` (bez wstawiania, w `templates/page.html` i `template-about.html`),
  dane z `zhr_okreg_sekcja( $post_id )` (`inc/bloki.php`): najnowsze opublikowane `wp_navigation` (to, którego używa
  nagłówek bez `ref`), `core/navigation-submenu` z linkiem do strony (id albo ścieżka adresu) albo prowadzące do niej;
  bez linku do strony samej grupy; grupy w podmenu (podmenu w podmenu) dają płaską listę ich linków. Fallback: drzewo
  stron. `null`, gdy nie ma linku do innej strony. Od 992 px `.zo-page:has(> .zo-sekcja-nav)` to siatka (kolumna 17rem,
  od 1200 px 14rem, od 1440 px 16rem | treść), spis „Na tej stronie” w treści od 1200 px. Podmenu z grupami w nagłówku
  na komputerze: `:has(> .has-child)` → dwie kolumny z nagłówkami (32rem).
- **Strona 1,5%:** układ z 0.12.1 (decyzja CEO, wyjątek od pomiaru T434 v4): od 782 px kolumny `zo-kolumny-odwrocone`
  w odwrotnej kolejności — treść po lewej (66%), karta „Do wpisania w PIT” po prawej (34%, przyklejona); kroki co 24 px,
  „Kopiuj” w karcie jak zwykłe przyciski, 32 px od nagłówka podstrony. Reguły tylko pod `.zo-kolumny-odwrocone`.
- **Szerokie tabele w kolumnach** przewijają się w swoim pudełku, strona się nie poszerza: tabela z Arkusza i tabela
  kontaktów w `div.zo-przewijana` (`role="region"`, `tabindex="0"`, nazwa z podpisu — `zhr_okreg_przewijana()`),
  blok „Tabela” — `<figure>` rdzenia (`overflow-x: auto`) z `tabindex="0"` (bez `role`: `<figure>` z podpisem nie może
  jej mieć), stare tabele z klasycznej treści — jak wcześniej; kolumny `min-width: 0`.
- **Kit zapisuje treść przez `wp_slash()`:** `wp_insert_post()` zdejmuje ukośniki, a rejestr wzorców serializuje „--”
  w atrybutach jako `\u002d\u002d`; bez tego zostawało „u002du002d” (w 0.12.2 zepsuty `contentSize` — naprawiany przy
  wyświetlaniu).
- **Zmiany przy wyświetlaniu treści sprzed 0.12.0** (wzorce stron kopiują się do treści przy tworzeniu, więc same
  zmiany wzorców nie docierają do istniejących stron): `render_block_data` dopina powiązania `telefon_przycisk` /
  `email_przycisk` do przycisków „Zadzwoń”/„Napisz e-mail” z kitu (`inc/powiazania.php`); `functions.php`: pogrubiony tytuł
  punktu listy `is-style-kroki` → `<h3 class="zo-krok__t">` (tylko poziom 1), „NIP”/„REGON” w `.zo-dl__dt` → „… Okręgu”,
  tytuł linku `zo-arkusz-link` w `<span class="zo-arkusz-link__t">` (podkreślenie bez podtytułu), kolumny
  `zo-footer__links` jako `<nav aria-label="Stopka: …">`, opis „(otwiera się w nowej karcie)” dla każdego linku
  `target="_blank"` bez niego (ikonę ↗ daje CSS).
- **Telefony:** `zhr_okreg_numery()` dzieli pole na numery (≥ 9 cyfr; ciąg kilku numerów oddzielonych samymi spacjami
  po 9 cyfr, 11 z „+”), `zhr_okreg_tel_linki()` — każdy numer osobnym `tel:`, `zhr_okreg_tel()` — pierwszy numer.
- Blok arkusza kodów (`arkusz_kody`) ma wyróżniony link „Lista kodów jednostek” nad tabelą; kalendarz — „Dodaj do swojego
  kalendarza” (`zhr_okreg_kalendarz_ical()`: `…/calendar/ical/{id}/public/basic.ics`).

### Kit startowy: przykładowa treść WordPressa
`zhr_okreg_przykladowa_tresc()` — przed tworzeniem stron przenosi do kosza ID 1–3 z `wp_install_defaults` („Hello world!” /
„Witaj, świecie!”, „Sample Page” / „Przykładowa strona”, szkic „Privacy Policy”) tylko gdy: typ, status i slug (en/pl) jak
po instalacji, `post_modified_gmt` = `post_date_gmt`, bez wersji, najwyżej 1 komentarz, nie strona główna / wpisów;
szkic polityki prywatności tylko gdy motyw daje wzorzec `strona-polityka-prywatnosci` (polski szkic ma slug strony z kitu).
Raport: `kosz` (tytuły) w komunikacie po kliknięciu.

### Luki w treści
`zhr_okreg_luki()` (motyw, filtr `the_content`, priorytet 20): tekst `[DO UZUPEŁNIENIA…]`, `[DO POTWIERDZENIA…]`,
`[DO WYBORU…]` w `<mark class="zo-luka">`. Tylko węzły tekstowe (`wp_html_split`), bez `script/style/textarea/title/option/svg`
i istniejącego `<mark>`; atrybuty (np. `href`, `title`, `data-label`) bez zmian. Styl w `theme.css` (5,4:1, bez zmiany wysokości wiersza).

### Rodzic w okruszkach
Meta strony `_zhr_okreg_rodzic_okruszkow` (ID strony; `show_in_rest`, zapis = `edit_post`), pole „Rodzic w okruszkach”
w panelu dokumentu (`assets/okruszki.js`). `zhr_okreg_rodzic_okruszkow()` przyjmuje tylko opublikowaną stronę, nie samą
stronę, nie potomka, nie stronę główną (inaczej 0 = prawdziwy rodzic). `zhr_okreg_okruszki_podmien()` zamienia przodków
na ślad rodzica (jego przodkowie + on) w `block_core_breadcrumbs_items` (blok rdzenia) i `wpseo_breadcrumb_links`
(Yoast: okruszki i `BreadcrumbList` w JSON-LD z jednego generatora). Adres strony bez zmian. Kit ustawia go dla
`dolacz` i `jednostki` → `dla-rodzicow`.

### Stopka
`parts/footer.html`: kolumna danych (powiązania `logo_ciemne_url`, `adres`, `telefony_linki` — telefon biura + telefony
funkcji bez powtórzeń, `email_link`, `profile_linki` — Facebook/Instagram/YouTube) i trzy listy odnośników do stron
startowych. Siatka CSS: 1 / 3 / 4 kolumny (< 600, ≥ 600, ≥ 1200 px).
Odnośniki motywu do stron z kitu (`href="/{slug}/"`, też z kotwicą) zamienia filtr `render_block` w `inc/strony.php` na
adres z `zhr_okreg_strona_okregu( $slug )`: strona wybrana w ustawieniu `strony` (slug ⇒ ID, ekran „Strony okręgu”),
inaczej opublikowana strona o slugu z kitu, dla polityki prywatności `wp_page_for_privacy_policy`. Działa w każdym bloku
(też w nagłówku, panelu menu i treści stron z kitu). W liście `zo-footer__list` pozycja bez strony znika, a kolumna
`zo-footer__links` bez żadnej pozycji — razem z nagłówkiem. `zhr_okreg_stan_strony()` (lista kontrolna, kit) też bierze
stronę wybraną w ustawieniach. Migracja ustawia `strony` w opcji zamiast dostosowanej stopki.
`zhr_okreg_synchronizowany()` znajduje wzorzec synchronizowany z kitu po znaczniku `_zhr_okreg_wzorzec`, a bez niego po
tytule z kitu albo (dla partnerów) klasie `zo-partnerzy`.

## Lokalne środowisko (podman)
Wzorzec: pod z MariaDB i WordPressem, repozytorium zamontowane tylko do odczytu, WP-CLI jako osobny kontener w tym samym podzie.
Hasła trzymaj w pliku env **poza repozytorium**.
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

**Czysta instalacja z paczek** (jak u okręgu, do instrukcji i testu aktualizacji): ten sam pod **bez** montowania
`theme/` i `plugin/`; paczki z `dist/` wgrywa się przez wp-admin albo `wp plugin install /ścieżka/….zip`.

**Arkusze bez Google** (lokalnie): mu-plugin z filtrem `pre_http_request`, który dla `https://docs.google.com/…`
o fikcyjnym identyfikatorze zwraca fikcyjny CSV, a dla innego — HTML (stan „nieopublikowany”) albo `WP_Error` (awaria).
Nie używaj prawdziwych arkuszy żadnego okręgu ani w testach, ani na zrzutach.

## Testy (`bin/testy/`)
| Polecenie | Co sprawdza |
|---|---|
| `wp eval-file /bin-zo/testy/test-ustawienia.php` | model danych i powiązania (KRS, administrator danych, formy funkcji, ukrywanie pustych, Rocket Loader, telefony i profile w stopce, manifest 404/200) |
| `wp eval-file /bin-zo/testy/test-bloki.php` | CSV z Arkusza, adresy Google i walidacja przy zapisie (tajny iCal), escapowanie, kopia zapasowa (7 dni), „Odśwież teraz”, podpowiedzi administratora, kalendarz, kontakty, „Na tej stronie”, SEO, luki `zo-luka`, rodzic w okruszkach (rdzeń i Yoast) |
| `wp eval-file /bin-zo/testy/test-jednostki.php` | lista jednostek: punkt w wielokącie, granice PRG (znane punkty), mapowanie fikcyjnego nagrania `testy/dane/spis-jednostek.json` (bez współrzędnych, długość −338, zły slug, HTML w nazwie), rodzaje, synchronizacja tylko w WP-Cron (wyświetlenie = 0 zapytań), ostatnia kopia przy błędach i ponowienie za 1 h, 30 dni, „Pobierz spis teraz”, ustawienia, render i ekran; profile jednostek (`testy/dane/spis-karty.json`: tagi, zły e-mail, `javascript:`, `ftp:`, powtórzenia, > 4 linki, dane drużynowego w odpowiedzi — niezapisywane), błąd 500 i stara kopia, 30 dni, przełącznik e-maila (czyszczenie bazy, ponowne pobranie), zmiana województw |
| `node bin/testy/jednostki.mjs URL SZER [axe.js]` | układ wg szerokości bloku (liczba kolumn, nic nie wystaje, nazwy bez łamania słów, przyciski w jednej linii — uruchom dla bloku szerokiego i w kolumnie treści); wyszukiwarka bloku w przeglądarce: bez JS lista i nawigacja, z JS pasek z etykietą, szukanie bez polskich znaków, liczby na przyciskach i w nagłówkach, region na żywo z odmianą, brak wyników, Esc, rodzaj z klawiatury, axe; działa na dowolnych danych |
| `wp eval-file /bin-zo/testy/test-strony.php` | kit startowy: tworzenie, idempotencja, brak nadpisania, strona prywatności, deklaracja `a11y-*`, kosz tylko dla nieruszonej przykładowej treści (ID 1–3 przywracane), rodzic w okruszkach |
| `wp eval-file …/test-aktualizacji.php przygotuj\|sprawdz` | aktualizacja N−1 → N z manifestu zachowuje dostosowania (instalacja z paczek, `ZHR_OKREG_MANIFEST`) |
| `node bin/testy/nawigacja.mjs URL SZER [axe.js]` | nagłówek i nakładka menu z klawiatury, axe |
| `node bin/testy/szerokosc.mjs URL…` | żadna strona nie jest szersza niż okno przy 390 / 768 / 1280 / 1440 px, zwinięte pytanie FAQ ma 56 px (dłuższe: tekst + 20 px), przyciski powitania na telefonie ≥ 48 px; dane: `wp eval-file /bin-zo/testy/dane/szeroka-tabela.php` (kit, arkusz kodów z 5 kolumnami bez Google, strona `/test-szeroka-tabela/` z szerokimi tabelami w kolumnach; `… usun` sprząta) — uruchom dla wszystkich stron kitu i tej strony |
| `node bin/testy/budzet.mjs URL…` | LCP ≤ 2,5 s, CLS 0, transfer ≤ 500 KB, JS ≤ 30 KB, 0 obcych domen |
| `node bin/testy/regresja.mjs --adresy … --baza … --wyniki …` | regresja wizualna + axe 390/1440 (bazę z danymi okręgu trzymaj poza repozytorium) |
| `bin/testy/wyciek.sh ADRES\|- LISTA` | brak zakazanych ciągów w opublikowanych stronach, plikach i **całej historii git**; wyjątki ŚCIEŻKA+termin w `bin/testy/wyciek-dozwolone.txt` (nazwy 16 województw tylko w `inc/jednostki.php` i `test-jednostki.php`) |

Każdy test PHP kończy się `Success: …` albo `Error: …`. Dodatkowo: PHPCS WordPress-Extra 0 uwag, axe 0 i walidator Nu 0
na zmienionych szablonach (390 i 1440 px).

## Wydanie (`bin/wydanie.sh`)
1. Zmień `VERSION` w `zhr-okreg.conf`, przenieś wpisy z `## [Nieopublikowane]` w `CHANGELOG.md` do sekcji wersji.
2. `ZHR_LISTA_ZAKAZANYCH=/poza/repo/zakazane.txt [ZHR_URL_WYDAN=https://…/wydania] [ZHR_TEST_POD=… ZHR_TEST_ENV=… ZHR_TEST_MOUNTS="-v …"] bin/wydanie.sh`

Skrypt: wpisuje wersję i `Update URI` do `style.css`, nagłówka wtyczki, `README.md` i `*.asset.php` → **bramki**:
`php -l`, PHPCS WordPress-Extra (obraz `composer:2`, wolumen `zhr-phpcs` z zainstalowanym standardem), test wycieku
(wymaga `ZHR_LISTA_ZAKAZANYCH`, inaczej przerywa), testy WP-CLI w podzie `ZHR_TEST_POD` (pomijane, gdy brak) →
powtarzalne ZIP-y (posortowane pliki, stała data, bez plików ukrytych) → `SHA256SUMS`, `NOTKA-<wersja>.md` (sekcja
z CHANGELOG + sumy), `manifest.json` (adresy paczek z `ZHR_URL_WYDAN`, domyślnie `https://example.invalid/wydania`).
**Niczego nie publikuje.** `--bez-bramek` tylko do prób lokalnych.

## Aktualizacje (Update URI + manifest)
- Motyw i wtyczka mają nagłówek `Update URI: https://aktualizacje.zhr-okreg.invalid/`. WordPress nie pyta wtedy
  wordpress.org, tylko wywołuje filtry `update_plugins_{host}` / `update_themes_{host}` — obsługuje je `inc/aktualizacje.php`
  (adresu z Update URI nikt nie odwiedza; liczy się sam host).
- Filtry czytają **manifest** spod stałej `ZHR_OKREG_MANIFEST` (w `wp-config.php`, pierwszeństwo; pusta = brak
  sprawdzania) albo `ZHR_OKREG_MANIFEST_DOMYSLNY` = `https://github.com/niewesoly/zhr-okreg/releases/latest/download/manifest.json`
  (GitHub Releases; `latest/download` przekierowuje na plik z ostatniego wydania, `wp_safe_remote_get` idzie za
  przekierowaniami). Cache 1 h (`zhr_okreg_manifest`, site transient); błąd sieci albo 404 (przed pierwszym wydaniem) =
  brak aktualizacji, bez komunikatów. „Sprawdź ponownie” (`update-core.php?force-check=1`) usuwa ten cache:
  `zhr_okreg_manifest_wymus()` na `load-update-core.php` z priorytetem 9 (przed `wp_update_plugins/themes` rdzenia, 10),
  tylko dla `update_plugins`/`update_themes`. Rdzeń sprawdza na tym ekranie najwyżej raz na minutę.
- Wydanie na GitHubie: `ZHR_URL_WYDAN=https://github.com/niewesoly/zhr-okreg/releases/download/v<wersja> bin/wydanie.sh`,
  potem tag `v<wersja>` i wydanie z plikami z `dist/` (oba ZIP-y, `manifest.json`, `SHA256SUMS`, `NOTKA-<wersja>.md`).
- Format: `{"wersja","wymaga_wp","testowano_wp","wymaga_php","notka","motyw":{"paczka"},"wtyczka":{"paczka"}}`; aktualizacja, gdy
  `wersja` > zainstalowana.
- Aktualizacja nie rusza opcji, treści, szablonów zmienionych w edytorze (`wp_template*` w bazie) ani `wp_block`.

## Cloudflare: `data-cfasync` (domyślnie włączone)
Strona produkcyjna stoi za Cloudflare centrali, którego **nie zmieniamy** (nie prosimy o zmiany). Rocket Loader przepisuje
`type` skryptów i ładuje je z opóźnieniem: walidator HTML zgłasza błędy, a menu, „Kopiuj” i kalendarz startują późno.
`inc/cloudflare.php` dopisuje `data-cfasync="false"` do wszystkich skryptów WordPressa (`wp_script_attributes`,
`wp_inline_script_attributes`, zapas `script_loader_tag`) — to wyłącza Rocket Loader per skrypt, bez dostępu do Cloudflare.
Ustawienie `bez_rocket`: brak klucza w opcji = **włączone** (zapis z kodu, np. migracja, nie może go wyłączyć);
formularz wysyła jawne `0` dla odznaczonego pola. Bez Cloudflare atrybut jest nieszkodliwy.

**Email Address Obfuscation** (Cloudflare) podmienia adresy e-mail i odnośniki `mailto:` na
`/cdn-cgi/l/email-protection`, co działa tylko z JS (bez JS odnośnik prowadzi na stronę Cloudflare, adres widać jako
„[email protected]”). Filtr `render_block` (priorytet 100, `zhr_okreg_bez_ukrywania_email()`) otacza każdy blok, którego HTML ma
`mailto:` albo adres e-mail tekstem, znacznikami `<!--email_off-->` … `<!--/email_off-->` (Cloudflare pomija taki
fragment). Blok, który ma już znaczniki (wewnętrzny blok grupy, lista jednostek — tam para jest wokół samego akapitu
z e-mailem), zostaje bez zmian, więc pary się nie zagnieżdżają. WordPress nie usuwa komentarzy HTML z wyjścia; motyw
i wtyczka niczego nie minifikują (Auto Minify Cloudflare wycofano w 2024 r.). Adresy w liście jednostek mają dodatkowo
własne kodowanie encjami (`antispambot()`). Bez Cloudflare znaczniki są nieszkodliwe. Nie obejmuje adresów poza blokami
(np. w atrybutach elementów spoza treści) — w motywie takich nie ma.

## Slug
`zhr-okreg` (katalog motywu, `zhr-okreg-ustawienia`, text domain, prefiks `zhr_okreg_`, przestrzeń bloków, źródło
powiązań) jest **ostateczny** (decyzja CEO 19.12.2026). `bin/zmien-slug.sh` nie jest potrzebny i nie wolno go uruchamiać
po wdrożeniu (osieroca opcję i dostosowania z edytora). Nazwa wyświetlana (`NAME`) i paleta są robocze.

## Nowy okręg — bez kodu
Okręg instaluje dwie paczki ZIP i konfiguruje wszystko w wp-admin: Ustawienia okręgu (dane, funkcje, arkusze, kalendarz,
logo na ciemne tło, kontur), Tożsamość (nazwa, logo), wariant stylu, „Utwórz brakujące strony”, luki, menu.
Instrukcja: [`instrukcja-administratora.md`](instrukcja-administratora.md). Jeśli okręg czegoś potrzebuje „w kodzie”
(inny kolor, własne pole), to zmiana produktu dla wszystkich okręgów — nie gałąź jednego okręgu.

## Czego nigdy nie ma w repozytorium
- **Danych żadnego okręgu**: nazw, adresów, telefonów, e-maili, NIP/REGON/KRS okręgu, nazwisk, nazw jednostek, identyfikatorów
  arkuszy i kalendarzy, logo, konturów regionu, zdjęć — także w testach, zrzutach, opisach commitów i **historii**.
  Przykłady tylko fikcyjne („Okręg Przykładowy”, `*.invalid`). Lista zakazanych ciągów żyje poza repozytorium;
  `bin/testy/wyciek.sh - LISTA` przed każdym commitem.
- Haseł, plików env, kopii baz, ciasteczek logowania, baz regresji ze stron okręgu.
- `dist/` i ZIP-ów (wynik wydania).
- Autor commitów: neutralna tożsamość projektu (`ZHR Okręg`), nie prywatne dane.
