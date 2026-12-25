# Zmiany

Format: [Keep a Changelog](https://keepachangelog.com/pl/1.1.0/), wersje: [SemVer](https://semver.org/lang/pl/).

## [Nieopublikowane]

## [0.15.2] – 2026-12-25

Wygląd i działanie strony bez zmian (zadanie T518).

### Zmienione
- Pliki motywu, wtyczki, narzędzi i dokumentacji mają angielskie nazwy. Bloki, wzorce, szablony, ustawienia i adresy stron
  zachowują dotychczasowe nazwy, więc na stronie nic nie trzeba poprawiać. Na liście wzorców w edytorze może zmienić się kolejność.
- Dla programistów: uchwyty skryptów (`zhr-okreg-kopiuj`, `zhr-okreg-naglowek`) bez zmian; nowe są tylko nazwy plików.

## [0.15.1] – 2026-12-25

Poprawki po przeglądzie kodu. Wygląd strony bez zmian (poza mapą z bardzo dużą liczbą miejscowości).

### Poprawione
- **Edytor strony: wrócił panel „Okruszki”** (wybór rodzica w okruszkach). Nie było go od wersji 0.13.0.
- **Ustawienia okręgu: zapis nie kasuje już wybranych rzeczy, których formularz nie pokazywał**: logo i konturu, gdy
  w Mediach jest ponad 200 nowszych obrazów, strony czekającej na przegląd oraz funkcji powyżej dziesiątej.
- Szkic o tym samym adresie co opublikowana strona nie usuwa już odnośnika do niej ze stopki i menu.
- Po wyłączeniu „Pokazuj kontakt e-mail jednostek” adresy nie wracają do bazy, także gdy pobieranie trwało w chwili zapisu.
- Gdy Google odpowiada wolno, na nową wersję tabeli czeka jedna osoba, a pozostałe od razu widzą zapisaną kopię.
- Mapa gromad i drużyn: znaczniki są rozmieszczane przed pokazaniem nowych danych i przy zmianie województw w ustawieniach,
  a nie przy pierwszej wizycie. Zapis ustawień po zmianie województw może przez to potrwać kilka sekund.
- Mapa przy dużej liczbie miejscowości (np. 30 w dwóch szerokich województwach): jest wyższa, więc znaczniki mają odstęp
  potrzebny do trafienia palcem, a strona nie przesuwa się w bok na telefonie. Mniejsze mapy bez zmian.
- Kalendarz: gdy pod adresem z ustawień nie ma kalendarza, administrator widzi to wprost, a nie „chwilowo nie odpowiada”.
- Gdy Spis jednostek ZHR nie działa, a strona nie ma jeszcze kopii, następna próba jest po godzinie, a nie przy każdej wizycie.

### Bezpieczeństwo i prywatność
- Mapa witryny (`wp-sitemap.xml`) nie zawiera listy kont.
- Usunięcie wtyczki kasuje pobrane kopie: listę jednostek z e-mailami, wydarzenia i tabele z arkuszy. Ustawienia okręgu zostają.
  Kopia arkusza znika też po usunięciu albo zmianie jego adresu w ustawieniach.

## [0.15.0] – 2026-12-22

Mapa gromad i drużyn. Wygląd strony bez zmian, dochodzą cztery akcenty (decyzja CEO 22.12, zadanie T466).

### Dodane
- **Nowy blok „Mapa gromad i drużyn”**: mapa okręgu z liczbą gromad i drużyn w miejscowościach i pole „Twoja miejscowość”.
  Dane pochodzą ze Spisu jednostek ZHR i odświeżają się razem z listą. Znaczniki nie nakładają się, także na wąskim telefonie;
  cienka kreska pokazuje prawdziwe położenie miejscowości.
- Wzorce „Kim jesteśmy” (mapa zamiast pustego konturu), „Jak dołączyć” (pole) i strona „Jak dołączyć” (pole i mapa) mają
  nowy blok. **Na istniejących stronach trzeba go wstawić ręcznie** (blok „Mapa gromad i drużyn”).
- **Gromady i drużyny: „Wybierz na mapie”** pod wyszukiwarką. Klik w miejscowość pokazuje tylko jednostki z tej miejscowości.
- Adres strony z miejscowością, np. `/jednostki/?miejscowosc=…`, od razu pokazuje jej jednostki.

## [0.14.2] – 2026-12-22

### Poprawione
- Kod pocztowy nie dzieli się na dwie linie (Kontakt i stopka na telefonie).
- Gromady i drużyny: po wpisaniu miasta bez jednostki liczby na przyciskach zgadzają się z pokazanymi kartami, a wybór
  rodzaju działa też dla najbliższych jednostek.
- Podpis listy kodów do 1,5% ma znów szary kolor.

## [0.14.1] – 2026-12-22

### Poprawione
- Lista kodów do 1,5% mieści się na telefonie także przy długich kodach (w 0.14.0 strona dawała się przesuwać w bok).

## [0.14.0] – 2026-12-22

Szukanie po miejscowości, kody 1,5% i kalendarz (audyt T465, zadanie T466).

### Dodane
- **Gromady i drużyny: szukanie po miejscowości.** Na karcie jest najbliższe miasto. Dla miasta bez jednostki strona pokazuje
  trzy najbliższe z odległością. Działają też słowa „zuchy”, „harcerki”, „harcerze”, „wędrownicy”. Gdy nic nie pasuje, są
  adresy obu chorągwi i przycisk „Pokaż wszystkie jednostki”.
- **Kody do 1,5%: wyszukiwarka i przycisk „Kopiuj”.** Lista ułożona według nazw, bez pustych wierszy. Arkusz z innymi
  nagłówkami kolumn wygląda jak dotąd.
- **Najbliższe wydarzenia z kalendarza** na stronie Kalendarz i w sekcji strony głównej: nazwa, data, godzina, miejsce. Lista
  pobiera się w tle raz na godzinę; opisów, linków do rozmów i zaproszonych osób strona nie zapisuje ani nie pokazuje.
  **Uwaga:** na istniejącej stronie głównej dodaj blok „Kalendarz okręgu” z opcją „Tylko listę wydarzeń”.

### Zmienione
- Lista jednostek: pełne nazwy rodzajów na przyciskach, osobna grupa „Hufce i związki drużyn”, na telefonie krótsze karty
  i skrócone długie grupy.
- Krok „Znajdź drużynę” kieruje do wyszukiwarki, także na istniejących stronach.
- Blok „Kalendarz Google (po kliknięciu)” nazywa się „Kalendarz okręgu”.

## [0.13.2] – 2026-12-22

Poprawki po audycie wyglądu i obsługi strony (T465, zadanie T466).

### Poprawione
- **Luki w treści widzą tylko redaktorzy.** Miejsca „[DO UZUPEŁNIENIA…]”, „[DO POTWIERDZENIA…]”, „[DO WYBORU…]”, „[liczba]”, „[data]”
  i „[autor zdjęcia]” znikają dla odwiedzających razem z akapitem lub punktem listy, w którym stoją. Pełne zdanie przed
  dopiskiem zostaje, zostaje też każdy akapit z adresem e-mail lub telefonem. **Uwaga:** sprawdź deklarację dostępności
  i politykę prywatności — brakujące obowiązkowe dane nie są już widoczne na stronie, ale nadal trzeba je uzupełnić.
- Odnośniki do stron bez treści (pustych albo z tekstem przykładowym „Lorem ipsum”) nie pokazują się odwiedzającym
  w menu, na przyciskach i w nawigacji sekcji. Wracają same po uzupełnieniu strony.
- Numer KRS zawsze mieści się w swojej karcie (wcześniej wychodził poza nią przy szerokości 782–1024 px).
- Klawiatura: niewidoczne pozycje podmenu „Dla instruktorów” nie przejmują już fokusu.
- Kontakt: tabela adresów nie obcina e-maili; w wąskim miejscu wiersze są kartami.
- Powiększony tekst w przeglądarce nie rozbija nagłówka strony — menu zmienia się wtedy w przycisk „Menu”.
- Linie poziomicowe łagodnie znikają przy tekście, bez prostokątów w tle.
- Kafle na najwęższych telefonach w jednej kolumnie; listy plików na całą szerokość ramki; zdjęcia osób w jednakowych ramkach.
- Lupa na wysokości menu, ikona w polu wyszukiwania, strzałki podmenu przy swoich nazwach, kolejność klawisza Tab na telefonie.
- Telefony, kody pocztowe i słowo „e-mail” nie dzielą się między linie; linie nie kończą się na „w”, „z”, „i”, „o”, „a”, „u”.
- Zdjęcia w wysokich ramkach są wczytywane w wystarczającym rozmiarze (wcześniej bywały nieostre).

### Zmienione
- Wyniki wyszukiwania: ścieżka do strony, krótki wyciąg z treści, liczba wyników; puste pole nie wypisuje już całej strony.
  Wyszukiwarka, kategorie i „Nie ma takiej strony” mają oliwkowy nagłówek.
- Okruszki pokazują ten sam dział co menu. „Rodzic w okruszkach” ustawiony na stronie nadal ma pierwszeństwo.
- „Aktualizacja: …” tylko na dokumentach, składkach i 1,5%.
- Strony tylko dla zalogowanych nie są wymieniane w nawigacji sekcji.
- Menu na telefonie: grupy w „Dla instruktorów” są od razu rozwinięte.
- Tabele ze starych stron wyglądają jak pozostałe tabele.

### Dodane
- Ustawienia okręgu → **Luki w treści**: lista stron z miejscami do uzupełnienia, bez treści albo z obrazem-odnośnikiem bez opisu.

## [0.13.1] – 2026-12-22

### Zmienione
- Klasy CSS i zmienne CSS, które tworzy tylko kod (nie są zapisane w treści stron), mają teraz także nazwy angielskie
  (standard firmy T441, zadanie T449, etap C). **Bez zmian dla administratorów i odwiedzających:** wygląd, treść,
  klasy używane we wzorcach i style bloków są takie same jak w 0.13.0.
- Dla osób z własnym CSS („Dodatkowy CSS”, motyw potomny): stare nazwy dalej działają — strona wysyła starą i nową
  klasę, a stare zmienne CSS nadal można ustawiać — co najmniej do następnego zapowiedzianego wydania. Zestawienie
  stara → nowa nazwa jest też w `docs/deweloper.md` („Old CSS names”).
- Klasy:
  `zo-arkusz-link--nad` → `zo-arkusz-link--above`, `zo-arkusz__stan` → `zo-arkusz__status`, `zo-jednostki` →
  `zo-units`, `zo-jednostki__czysc` → `zo-units__clear`, `zo-jednostki__grupa` → `zo-units__group`,
  `zo-jednostki__ile` → `zo-units__count`, `zo-jednostki__karty` → `zo-units__cards`, `zo-jednostki__liczba` →
  `zo-units__tally`, `zo-jednostki__pasek` → `zo-units__bar`, `zo-jednostki__pole` → `zo-units__field`,
  `zo-jednostki__pusto` → `zo-units__empty`, `zo-jednostki__razem` → `zo-units__total`, `zo-jednostki__rodzaje` →
  `zo-units__type-nav`, `zo-jednostki__szukaj` → `zo-units__search`, `zo-jednostki__typy` → `zo-units__filters`,
  `zo-jednostki__wynik` → `zo-units__result`, `zo-jednostki--gromady` → `zo-units--gromady`, `zo-jednostki--harcerek`
  → `zo-units--harcerek`, `zo-jednostki--harcerzy` → `zo-units--harcerzy`, `zo-jednostki--wedrownicze` →
  `zo-units--wedrownicze`, `zo-jednostka` → `zo-unit`, `zo-jednostka__email` → `zo-unit__email`, `zo-jednostka__linki`
  → `zo-unit__links`, `zo-jednostka__nadrzedna` → `zo-unit__parent`, `zo-jednostka__nazwa` → `zo-unit__name`,
  `zo-jednostka__nr` → `zo-unit__number`, `zo-jednostka__profil` → `zo-unit__profile`, `zo-jednostka__rodzaj` →
  `zo-unit__type`, `zo-kalendarz` → `zo-calendar`, `zo-kalendarz__linki` → `zo-calendar__links`, `zo-kalendarz__pokaz`
  → `zo-calendar__show`, `zo-kalendarz__ramka` → `zo-calendar__frame`, `zo-karta` → `zo-card`, `zo-karta__t` →
  `zo-card__t`, `zo-karty` → `zo-cards`, `zo-kontakty` → `zo-contacts`, `zo-luka` → `zo-placeholder`, `zo-przewijana`
  → `zo-scrollable`, `zo-tabela` → `zo-table`, `zo-sekcja-nav` → `zo-section-nav`, `zo-sekcja-nav__d` →
  `zo-section-nav__d`, `zo-sekcja-nav__m` → `zo-section-nav__m`, `zo-sekcja-nav__t` → `zo-section-nav__t`,
  `is-skopiowano` → `is-copied`
- Zmienne CSS:
  `--zo-akcent` → `--zo-accent`, `--zo-ikona-ext` → `--zo-icon-ext`, `--zo-ikona-lupa` → `--zo-icon-search`,
  `--zo-ikona-menu` → `--zo-icon-menu`, `--zo-kroki-odstep` → `--zo-steps-gap`, `--zo-naglowek` → `--zo-header-h`,
  `--zo-pasek` → `--zo-bar-h`, `--zo-sekcja-k` → `--zo-section-col`, `--zo-sekcja-o` → `--zo-section-gap`

## [0.13.0] – 2026-12-21

### Zmienione
- Wewnętrzne nazwy w kodzie (funkcje, stałe i zmienne PHP, nazwy w JavaScript i skryptach) są teraz po angielsku
  (standard firmy T441, zadanie T449, etap B). **Bez zmian dla administratorów i odwiedzających:** wygląd, ustawienia,
  treść, nazwy opcji, bloków, wzorców i haków są takie same jak w 0.12.9.
- Dla osób z własnym kodem (fragmenty PHP, motyw potomny): stare nazwy funkcji i stałych dalej działają jako aliasy
  co najmniej do następnego wydania; zestawienie stara → nowa nazwa jest w `docs/deweloper.md` („Old names”).

## [0.12.9] – 2026-12-21
### Zmienione
- Komentarze w kodzie, nazwy testów, komunikaty narzędzi deweloperskich i dokumentacja dla deweloperów są teraz po
  angielsku (standard firmy T441, zadanie T449, etap A). **Bez zmian dla administratorów i odwiedzających:** wykonywany
  kod, wygląd, ustawienia, treść i nazwy techniczne są takie same jak w 0.12.8. Instrukcja administratora i poradnik
  redakcji zostają po polsku.

## [0.12.8] – 2026-12-20
### Poprawione
- Długie nazwy w podmenu na komputerze zawijają się do następnej linii, jak w makiecie (T434 v9). Wcześniej tekst
  wchodził w wewnętrzny margines panelu. Pozycje górnego poziomu menu dalej się nie zawijają.

## [0.12.7] – 2026-12-20
### Poprawione
- Wygląd dopasowany do makiet według pomiaru T434 v8:
  - **Strona główna:** pas „Kim jesteśmy” znowu 64 px pod linkami „Wszystko dla …” (regresja z 0.12.6). W pasie
    „Przekaż 1,5%” 16 px pod przyciskiem, czyli 48 px do „Numer KRS” na telefonie i tablecie. Akapity w sekcjach
    z kolumnami do 68 znaków szerokości.
  - **Podmenu „Dla instruktorów”:** dwie równe kolumny (243 px) niezależnie od długości linków.
  - **Strzałka podmenu** nie obraca się po najechaniu myszą, tylko po otwarciu kliknięciem lub klawiaturą
    (jak w makiecie).
  - **Listy w treści** (zwykłe, bez stylu) z wcięciem 20 px, także te z edytora bloków (np. w deklaracji dostępności).
  - **Tabela wieku na telefonie:** ostatnia karta bez dolnego marginesu, 40 px do następnego nagłówka.
  - **Kontakt:** przyciski „Zadzwoń” / „Napisz” z odstępem 12 px i 16 px pod spodem.

## [0.12.6] – 2026-12-20
### Poprawione
- Wygląd dopasowany do makiet według pomiaru T434 v7:
  - **Regresje z 0.12.5:** przyciski powitania na telefonie znowu 48 px z odstępem 12 px. Limit 68 znaków nie zwęża
    już listy „Szybki kontakt” na stronie Kontakt. Pierwszy akapit deklaracji dostępności jest większy, jak w makiecie.
  - **Częste pytania:** zwinięte pytanie ma 56 px (wcześniej 76 px).
  - **Kontakt:** nagłówki kolumn bez górnego marginesu, 12 px pod spodem.
  - **Podstrony:** pierwszy element treści bez górnego marginesu przy każdej szerokości (np. „Jak dołączyć” przy 1024 px),
    H3 z odstępem 24 px nad i 12 px pod, 40 px od tabeli do następnego nagłówka, listy ze starszej treści (bez klasy)
    z wcięciem 20 px i odstępem 8 px między punktami, na telefonie 16 px między kartami „W tej sekcji”.
  - **Kalendarz:** ramka „Pokaż kalendarz z Google” z odstępem 32 px i wypełnieniem 20 px, ramka „Nie ma tu
    odpowiedzi?” w kolumnie 56rem.
  - **Strona główna:** kolumny bez dodatkowego dolnego marginesu (pas „Przekaż 1,5%” i sekcja „Kalendarz” niższe
    o ok. 30 px), numer KRS nad przyciskiem „Kopiuj”, dolny margines pasa 64 px na telefonie i tablecie, przypis pod
    liczbami w pasie „Kim jesteśmy” bliżej liczb, 16 px nad linkami „Wszystko dla …” i między przyciskiem a akapitem.
  - **Wyszukiwarka:** pole z wypełnieniem 12 px (wysokość bez zmian).
### Testy
- `szerokosc.mjs` sprawdza też wysokość zwiniętych pytań FAQ i przycisków powitania na telefonie.

## [0.12.5] – 2026-12-20
### Zmienione
- Wygląd dopasowany do makiet według pomiaru T434 v6:
  - **Podmenu na komputerze:** linki 44 px, 15 px, tło po najechaniu zamiast podkreślenia, panel z zaokrągleniem 12 px.
    Podmenu z grupami (podmenu w podmenu) wyświetla się w dwóch kolumnach z nagłówkami, jak „Dla instruktorów” w makiecie.
  - **Nawigacja sekcji** po lewej już od 992 px (wcześniej od 1200 px). Lista bierze linki także z grup podmenu.
  - **Strona główna:** więcej miejsca pod tekstem na zdjęciu, w pasie „Przekaż 1,5%” tekst znowu wyśrodkowany w pionie
    (regresja z 0.12.4), pas „Kim jesteśmy” niżej od góry, zdjęcie w sekcji „Kalendarz” wyśrodkowane, przycisk 16 px
    pod akapitem, linki „Wszystko dla …” bez strzałki.
  - **Podstrony:** akapity i punkty list do 68 znaków szerokości, punkty list i karty z odstępem 8 px, kroki z opisem
    8 px niżej, Kalendarz i dokumenty (np. deklaracja dostępności) w szerszej kolumnie 56rem od 1200 px, odstęp kolumn
    na stronie Kontakt 64 / 96 px.
  - **Tabela wieku** na „Jak dołączyć”: podpis tylko dla czytników ekranu (makieta nie ma widocznego podpisu).
  - **Nagłówek na telefonie:** nazwa z dopiskiem „ZHR”, gdy tytuł strony go nie ma.
  - **Panel menu na telefonie:** kontakty zwykłą czcionką, węższy przycisk „Zamknij menu”.
  - **Przyciski** przesuwają się o 1 px przy wciśnięciu.
- Linia „Aktualizacja: …” pod tytułem nie jest też widoczna na stronach Kalendarz i Dla instruktorów (jak w makiecie).
  Deklaracja dostępności pokazuje ją dalej.
### Dokumentacja
- Instrukcja administratora: jak zrobić podmenu w dwóch kolumnach z nagłówkami.
### Testy
- `test-bloki.php`: nawigacja sekcji z grup podmenu, linia „Aktualizacja” na trzech stronach, podpis tabeli wieku,
  dopisek „ZHR”.


## [0.12.4] – 2026-12-20
### Zmienione
- Wygląd dopasowany do makiet według pomiaru T434 v5:
  - **Nagłówek:** nazwa organizacji w dwóch liniach; pozycje menu z podmenu z tym samym odstępem co inne; lupa
    wyszukiwania 18 px w obrysie; pasek wyszukiwania bez cienia i bez lupy w polu, pole w fokusie z zieloną obwódką.
  - **Panel menu na telefonie:** niższe pozycje podmenu, pole wyszukiwania w kroju tekstu, przycisk bez ramki.
  - **Strona główna:** odstępy kroków 24 px, odstęp pod nagłówkami sekcji 12 px, tytuł w nagłówku do 20 znaków
    szerokości, równe kolumny w pasach „Kim jesteśmy” i „Przekaż 1,5%”.
  - **Podstrony:** nagłówki H2 z odstępem 40 / 12 px, ograniczona szerokość tytułu i wstępu w nagłówku strony,
    karty strony zbiorczej na całą szerokość kolumny, gęstsze „Na tej stronie” i „W tej sekcji”.
  - **Stany:** tytuł karty pozostaje ciemny po najechaniu; fokus linków w stopce i w „Na tej stronie” to sam obrys.
  - **Link do arkusza:** węższa interlinia i odstęp 10 px.
- Strona Kontakt nie pokazuje linii „Aktualizacja: …” pod tytułem (jak w makiecie). Inne strony, w tym deklaracja
  dostępności, pokazują ją jak dotąd.
### Testy
- `test-bloki.php`: linia „Aktualizacja” ukryta tylko na stronie Kontakt.


## [0.12.3] – 2026-12-20
### Zmienione
- Strona 1,5%: przywrócony układ z 0.12.1 (decyzja CEO 20.12): treść po lewej, karta „Do wpisania w PIT” po prawej
  (34%), kroki, przycisk „Kopiuj” w karcie i odstęp pod nagłówkiem jak w 0.12.1. Pozostałe strony bez zmian.
### Poprawione
- Strona 1,5% w 0.12.2 poszerzała się w poziomie przy 1280 / 1440 px, gdy w wąskiej kolumnie była szeroka tabela
  z Arkusza (np. 5 kolumn kodów). Szerokie tabele w kolumnach (z Arkusza, kontakty, blok „Tabela”) przewijają się teraz
  we własnym pudełku z fokusem z klawiatury; strona nigdy nie jest szersza niż okno.
- Kit startowy 0.12.2 zapisywał w nowych stronach i wzorcach zepsutą szerokość treści („u002du002d” zamiast „--”), przez
  co treść tych bloków nie miała ograniczonej szerokości. Kit zapisuje treść poprawnie, a strony już utworzone są
  naprawiane przy wyświetlaniu.
### Testy
- Nowy `szerokosc.mjs` (przeglądarka): żadna strona szersza niż okno przy 390 / 768 / 1280 / 1440 px, z danymi
  `dane/szeroka-tabela.php` (szeroki arkusz kodów i tabele w kolumnach, dane fikcyjne).
- `test-bloki.php`: tabela z Arkusza w przewijanym regionie z nazwą, tabela bloku z fokusem (bez `role`), naprawa
  zepsutej szerokości; `test-strony.php`: kit zapisuje „--” w atrybutach poprawnie.

## [0.12.2] – 2026-12-20
### Zmienione
- Wygląd zmierzony z makietami v3.1 (audyt pikselowy T434 v4, 28 różnic):
  - Siatka strony jak w makiecie: treść 1152 px (od 1200 px), 1248 px (od 1440 px), 1344 px (od 1680 px), marginesy
    boczne 16 / 24 / 32 px. Wspólne zmienne `--zo-szerokosc`, `--zo-margines`, `--zo-naglowek`; treść stron sprzed tej
    wersji (stałe 75rem) dostosowuje się przy wyświetlaniu.
  - Nagłówek: wysokość 65 / 73 / 89 px, logo 40 / 52 px, nazwa okręgu, pozycje menu (rozmiar, odstępy, bieżąca pozycja
    pogrubiona z zieloną kreską), strzałka podmenu 24 px, lupa w kształcie przycisku, „Dołącz” i „Menu” jak w makiecie.
  - Nagłówek podstrony: odstępy nad okruszkami, H1 z interlinią 1,1, 48 px do treści.
  - Kafle „Na skróty”: wypełnienie 20 px, odstęp rzędów 32 px; karty na stronach grup (np. „Dla instruktorów”) bez
    zielonego akcentu, z tytułem 18 px.
  - Kroki co 32 px, przycisk „Kopiuj” 6 / 14 px, wypełnienia nawigacji sekcji i „Na tej stronie”, nagłówki wierszy
    tabel, karty tabel na telefonie (12 / 16 px).
  - Stopka: dwie kolumny przy 768 px, kolumna marki 2 : 1 od 1200 px, nazwa okręgu, dolna linia; pas logotypów
    partnerów mieści się w kontenerze.
  - Strona 1,5%: karta „Do wpisania w PIT” po lewej i szeroka, tekst obok (od 992 px).
  - Panel menu na telefonie i pasek wyszukiwania: lupa w polu, wysokość pozycji 52 / 48 px, wcięcie podmenu.
### Poprawione
- Strona główna: treść okładki zaczynała się 14 px na prawo od logo przy 1440 px (rdzeń zwężał kontener do tekstu).
- Strzałki podmenu w nagłówku nie zachodzą już na link (cel 24 px, WCAG 2.5.8; wcześniej axe: `target-size`).
### Testy
- `test-bloki.php`: szerokość treści „75rem” → `var(--zo-szerokosc)` przy wyświetlaniu, inne szerokości bez zmian.

## [0.12.1] – 2026-12-20
### Dodane
- Ustawienia okręgu → **Strony okręgu**: wybór stron, do których prowadzą stopka, przycisk „Dołącz” i menu na telefonie
  (dla stron o innych adresach, np. po migracji). Lista kontrolna i „Utwórz brakujące strony” biorą wybraną stronę.
### Poprawione
- Audyt makiet v3.1, wersja 2 (T434):
  - „Na tej stronie” tylko przy co najmniej trzech nagłówkach H2 — przy wyświetlaniu, więc także na istniejących
    stronach (wcześniej od dwóch; usunięcie ze wzorca nie obejmowało stron sprzed 0.12.0).
  - Nawigacja sekcji: pozycja menu z kotwicą do strony grupy (np. „Dokumenty” → `/dla-instruktorow/#dokumenty`) nie
    jest już zaznaczana jako bieżąca strona i zostaje na liście.
  - Pod zwiniętą „W tej sekcji” stały odstęp 32 px jak w makiecie (było 72 px przy ukrytym spisie, 40 px bez niego).
  - Odstęp między linkiem „Lista kodów jednostek” a podpisem tabeli kodów.
- Arkusz stylów i skrypty motywu mają w `?ver` wersję motywu (np. `0.12.1-…`): nowy adres po każdej aktualizacji
  (Cloudflare nie poda starego pliku) i wersja widoczna w źródle strony.
- Stopka nie zakładała już adresów stron z kitu (`/dla-rodzicow/`, `/deklaracja-dostepnosci/` …): odnośniki prowadzą do
  stron okręgu (wybranych, o slugu z kitu albo polityki z Ustawienia → Prywatność). Pozycja do strony, której okręg nie
  ma, znika zamiast błędu 404, a kolumna bez żadnej pozycji — razem z nagłówkiem. „Wyczyść dostosowania” stopki nie
  psuje już odnośników.
- Logotypy partnerów: stopka używa wzorca synchronizowanego okręgu także wtedy, gdy powstał poza kitem (po tytule
  „Logotypy partnerów” albo klasie `zo-partnerzy`).
### Testy
- `test-bloki.php`: strony okręgu (zapis, lista kontrolna, zapis z kodu), odnośniki stopki (strona wybrana, kotwica,
  slug z kitu, polityka prywatności, brak strony, pusta kolumna), wzorzec partnerów bez znacznika; spis „Na tej
  stronie” przy dwóch nagłówkach — nic; nawigacja sekcji z pozycją z kotwicą (nie bieżąca, na liście).

## [0.12.0] – 2026-12-20
Wszystkie poprawki z audytu makiet v3.1 (T434).
### Dodane
- **Nawigacja sekcji**: na podstronach z grupy menu lewa kolumna od 1200 px (przyklejona), na telefonie i tablecie
  zwinięte „W tej sekcji: … ▾” nad treścią. Z grupy menu głównego, w której jest strona; bez niej — z drzewa stron.
- **Ciemny panel menu** na telefonie i tablecie: logo na ciemne tło, wyszukiwarka, „Jak dołączyć”, grupy rozwijane
  strzałką, na dole adres, e-mail i telefon z Ustawień okręgu; ikona ≡ na przycisku „Menu”.
- **Przyklejony nagłówek** (z odstępem dla kotwic, spisu „Na tej stronie” i nawigacji sekcji).
- Kalendarz: link **„Dodaj do swojego kalendarza”** (publiczny adres iCal kalendarza z ustawień).
- Strona 1,5%: wyróżniony link **„Lista kodów jednostek”** nad tabelą kodów.
- Ikona ↗ i opis „(otwiera się w nowej karcie)” przy każdym linku otwieranym w nowej karcie (także w menu).
- „Kopiuj” (KRS, NIP, REGON) pokazuje na przycisku „Skopiowano ✓” przez 2 s.
### Zmienione
- Wyszukiwarka na komputerze: lupa obok „Dołącz” otwiera **pasek pod nagłówkiem** z przyciskiem „Szukaj” (wcześniej pole
  wjeżdżało na logo); otwarty pasek przesuwa treść w dół.
- Stopka: linia formalna „© rok nazwa · NIP Okręgu · REGON Okręgu · KRS (ZHR)”; kolumny linków jako obszary nawigacji
  z nazwą; logo obok nazwy; linki w listach bez podkreślenia (podkreślenie przy najechaniu).
- Kontakt: przyciski „Zadzwoń: numer” i „Napisz: adres”; etykiety „NIP Okręgu”, „REGON Okręgu”; tabele jako karty na
  telefonie bez ramki wokół (podpis nie dotyka ramki). Działa też na istniejących stronach z kitu.
- Kroki (styl listy „kroki”): tytuły kroków jako nagłówki H3 (także na istniejących stronach).
- „Na tej stronie” tylko od 1200 px; usunięty ze wzorca „Dla instruktorek i instruktorów”.
- Okruszki na telefonie skrócone do „‹ rodzic”; nagłówek podstrony z zaokrąglonymi dolnymi rogami od 768 px.
- Pas 1,5% na telefonie z dolnym pasem poziomic, podtytuł linku do arkusza bez podkreślenia; kafle na podstronach na
  telefonie w 1 kolumnie bez akcentu.
### Poprawione
- **Telefony:** pole z kilkoma numerami (opisy w nawiasach, przecinki, ukośniki, same spacje) dawało jeden link `tel:`
  ze sklejonymi cyframi. Każdy numer jest teraz osobnym linkiem (stopka, Kontakt, „Nie ma tu odpowiedzi?”, deklaracja
  dostępności, OZK, tabela spraw); stopka nie powtarza numeru podanego już w polu biura.
- Lista jednostek w zwykłej kolumnie treści (nie szeroka) na dużym ekranie: trzy wąskie kolumny kart łamały nazwy
  w środku słów. Układ zależy teraz od **szerokości samego bloku** (zapytania kontenerowe): 1 kolumna, 2 od 40rem,
  3 od 60rem; pasek wyszukiwania w dwóch kolumnach dopiero przy szerokim bloku. Nazwy bez łamania w środku słowa
  (tylko dzielenie wyrazów), przyciski rodzaju zawijają się w całości, długie etykiety linków z wielokropkiem.
- **Cloudflare Email Address Obfuscation** podmieniał odnośniki e-mail na stronę Cloudflare (bez JS nie działały).
  Bloki z adresem e-mail są teraz w znacznikach `<!--email_off-->` (wyłącza to bez dostępu do panelu Cloudflare);
  własne kodowanie adresów na liście jednostek zostaje.
### Testy
- `test-ustawienia.php`: kilka numerów w polu telefonu (11 przypadków), przyciski Kontaktu, linia formalna stopki;
  `test-bloki.php`: nawigacja sekcji (menu, drzewo stron, brak), blok sekcji, zmiany przy wyświetlaniu (przyciski,
  H3 w krokach, „NIP Okręgu”, opis linku w nowej karcie, `<nav>` w stopce), link nad tabelą kodów, iCal.
- `test-bloki.php`: znaczniki email_off (odnośnik, adres tekstem, „@” bez adresu, grupa bez zagnieżdżeń);
  `test-jednostki.php`: para wokół e-maila jednostki; `jednostki.mjs`: kolumny wg szerokości bloku, nic nie wystaje,
  nazwy bez łamania słów, przyciski w jednej linii.

## [0.11.0] – 2026-12-20
### Dodane
- **Karty jednostek** w bloku „Lista jednostek (spis ZHR)” (decyzja CEO 20.12.2026, wariant B): numer i nazwa, rodzaj,
  jednostka nadrzędna, **e-mail jednostki** (mailto, zakodowany encjami przeciw prostym robotom, czytelny dla czytnika
  ekranu), linki jednostki (www, Facebook, Instagram, TikTok, YouTube) i „Profil w spisie ZHR”. Akcent rodzaju z palety,
  karty 1/2/3 kolumny. Dane z publicznego profilu jednostki w spisie, pobierane **w tle** raz na dobę, po kolei
  z przerwą, porcjami do 20 s (kolejna porcja za minutę); błąd = poprzedni profil, do 30 dni. Imienia, nazwiska
  i telefonu drużynowego publiczny spis nie podaje — strona ich nie pokazuje ani nie pobiera.
- **Wyszukiwarka** nad listą (bez JS zostaje lista z odnośnikami do grup): pole z etykietą, szukanie od razu przy pisaniu
  (nazwa, numer, jednostka nadrzędna; polskie znaki można pominąć), przyciski rodzaju z liczbami pasujących jednostek,
  liczba wyników ogłaszana czytnikowi ekranu, Esc czyści, komunikat przy braku wyników. Skrypt ok. 3 KB tylko na
  stronach z blokiem.
- Ustawienie **„Pokazuj kontakt e-mail jednostek”** (domyślnie włączone; każdy okręg decyduje jako osobny administrator
  danych). Wyłączenie od razu usuwa adresy z bazy strony. Ekran ustawień pokazuje, ile profili jednostek pobrano.
- Wzorzec „Strona: Polityka prywatności”: sekcja „Lista gromad i drużyn (Spis jednostek ZHR)” (źródło, cel, aktualizacja
  raz na dobę, usuwanie po zmianie w spisie, poprawianie danych).
- Test przeglądarkowy `bin/testy/jednostki.mjs` (wyszukiwarka z klawiatury, bez JS, axe).
### Zmienione
- Wzorzec „Gromady i drużyny”: wstęp o wyszukiwaniu i e-mailu. Dokumentacja: rozdział 9 instrukcji administratora
  (karty, wyszukiwarka, przełącznik e-maila, polityka prywatności), deweloper (profil jednostki, RODO, pobieranie w tle).
### Poprawione
- Dokumentacja dewelopera błędnie podawała, że publiczny profil jednostki w spisie zawiera dane drużynowego.
- „Sprawdź ponownie” (Kokpit → Aktualizacje) nie widziało nowego wydania motywu i wtyczki nawet przez 6 h: manifest
  z GitHub Releases był w pamięci podręcznej. Teraz „Sprawdź ponownie” pobiera manifest od razu (tylko dla osób
  z uprawnieniem do aktualizacji), a zwykła pamięć podręczna trwa 1 h zamiast 6 h. Test w `test-ustawienia.php`.

## [0.10.0] – 2026-12-20
### Dodane
- **Lista jednostek ze Spisu jednostek ZHR** — blok „Lista jednostek (spis ZHR)” (`zhr-okreg/jednostki`): gromady
  i drużyny, których położenie w spisie (spis-jednostek.zhr.pl) leży w województwach zaznaczonych w Ustawieniach okręgu
  (nowa sekcja „Spis jednostek ZHR — województwa okręgu”, 16 pól wyboru). Pogrupowane wg rodzaju rozpoznanego z nazwy
  (gromady zuchowe, drużyny harcerek, harcerzy, wędrownicze, inne), nawigacja po rodzajach, nazwy prowadzą do stron
  jednostek w spisie, „Stan na”. Bez JS; kolumny 1/2/3 (telefon / od 768 / od 1200 px).
- Pobieranie spisu **w tle** (WP-Cron dwa razy na dobę, od razu po zmianie województw i po „Pobierz spis teraz”);
  wyświetlenie strony nigdy nie czeka na spis. Przy awarii spisu — ostatnia pobrana lista do 30 dni i ponowienie co
  godzinę; przyczyna widoczna tylko dla administratora.
- Ekran ustawień: data ostatniego i następnego pobrania, liczba jednostek, ostatni błąd, rozwijane listy jednostek bez
  położenia (lub z błędnym) i poza Polską — z linkami do spisu (dane nie znikają po cichu). Długość geograficzna
  przesunięta o 360° poprawiana automatycznie.
- Granice województw z Państwowego Rejestru Granic (GUGiK, dane otwarte), uproszczone do ok. 180 KB
  (`dane/wojewodztwa.json`, źródło i licencja w `dane/ZRODLO.md`, odtworzenie: `bin/granice-wojewodztw.py`).
- Test `bin/testy/test-jednostki.php` (fikcyjne nagranie odpowiedzi spisu, bez sieci); w bramce wydania.
### Zmienione
- Wzorzec „Strona: Gromady i drużyny” (kit startowy): najpierw lista ze spisu ZHR, pod nią tabela z Arkusza Google;
  nieskonfigurowany blok jest niewidoczny dla odwiedzających. Istniejące strony bez zmian.
- Test wycieku: wyjątki ŚCIEŻKA+termin (`bin/testy/wyciek-dozwolone.txt`) — nazwy województw dozwolone tylko w etykietach
  listy jednostek i jej teście; reszta tych plików (także w historii git) sprawdzana jak dotąd.
### Dokumentacja
- Instrukcja administratora: nowy rozdział 9 „Lista jednostek ze spisu ZHR” (kolejne rozdziały przesunięte o jeden).
  Dokumentacja dewelopera: API spisu (pola, RODO), granice PRG, synchronizacja, test.

## [0.9.4] – 2026-12-19
### Dodane
- „Rodzic w okruszkach”: strona może stać w okruszkach pod inną stroną niż w drzewie stron, bez zmiany adresu (np.
  „Strona główna › Dla rodziców › Jak dołączyć” przy `/dolacz/`). Pole w edytorze strony (panel Strona → Okruszki),
  meta `_zhr_okreg_rodzic_okruszkow` (REST, zapis z uprawnieniem edycji strony). Ten sam ślad w bloku Okruszki i — gdy
  działa Yoast SEO — w jego okruszkach i JSON-LD. Kit startowy ustawia „Dla rodziców” dla „Jak dołączyć” i „Gromady
  i drużyny”. Bez ustawienia (albo z nieprawidłową stroną) — prawdziwy rodzic jak dotąd.
- Luki w treści widoczne jak w makietach: `[DO UZUPEŁNIENIA…]`, `[DO POTWIERDZENIA…]`, `[DO WYBORU…]` wyróżnione
  `<mark class="zo-luka">` (żółte tło, przerywana ramka, kontrast 5,4:1), tylko w tekście — linki i atrybuty bez zmian.
- „Utwórz brakujące strony” przenosi do kosza nieruszoną przykładową treść WordPressa („Witaj, świecie!”, „Przykładowa
  strona”, szkic „Polityka prywatności”) i wymienia ją w komunikacie; edytowanej nie rusza.
- Nagłówek `Author: ZHR Okręg` we wtyczce i motywie; „tested” (zgodność z WordPress 7.2) w danych aktualizacji — znika
  „Zgodność z WordPressem: Nie sprawdzono”. Manifest: nowe pole `testowano_wp`.
### Zmienione
- „Na tej stronie” od 1200 px w **prawej** kolumnie (makieta `dolacz.html`: 16rem, od 1440 px 19rem); telefon bez zmian.
### Poprawione
- Edytor witryny: okrągły przycisk „Menu” ucinał napis w wąskim podglądzie (komponent edytora zerował odstępy).
- Nagłówek dokumentu (deklaracja dostępności, polityka prywatności) na komputerze był wyższy niż w makiecie (min. 320 px)
  — teraz wysokość z treści.
- Opisy w pierwszej linii `bin/testy/nawigacja.mjs` i `nawigacja-zrzut.mjs`.
### Dokumentacja
- Instrukcja administratora: WordPress sprawdza aktualizacje co ok. 12 h („Sprawdź ponownie” wymusza), kosz dla
  przykładowej treści, wyróżnione luki, rodzic w okruszkach, „Na tej stronie” po prawej.

## [0.9.3] – 2026-12-19
### Dodane
- Sprawdzanie adresów Google przy zapisie ustawień: arkusz musi być adresem Arkusza Google (publikacja CSV albo link
  udostępniania), kalendarz — publicznym adresem Kalendarza Google (embed, `cid`, publiczny iCal). „Tajny adres
  w formacie iCal” jest odrzucany (ujawniłby cały kalendarz). Zły adres nie nadpisuje poprzedniego; komunikat mówi, co
  jest nie tak i gdzie w Google znaleźć właściwy adres. Podpowiedzi pól w brzmieniu Google.
- Blok „Na tej stronie (spis sekcji)” (`zhr-okreg/na-tej-stronie`): lista odnośników do nagłówków H2 strony
  (`<nav aria-label="Na tej stronie">`), render na serwerze bez JS; nagłówki bez kotwicy dostają `id` z tekstu.
  Od 1200 px przyklejona lewa kolumna, na telefonie lista nad treścią. Dodany do wzorców „Jak dołączyć” i „Dla
  instruktorów”; redakcja może go wstawić i usunąć. Pokazuje się przy co najmniej dwóch nagłówkach H2.
- „Odśwież teraz” w Ustawieniach okręgu (sekcja Arkusze Google): pobiera arkusze od razu (nonce, `manage_options`).
- Podpowiedzi dla administratora na stronie, gdy adres Google jest wpisany, ale nie działa: zły adres / arkusz
  nieopublikowany albo Google chwilowo nie odpowiada. Goście widzą neutralny komunikat.
### Zmienione
- Zrzut motywu `screenshot.png` (1200×900, 40 KB) z czystej instalacji z fikcyjnym „Okręgiem Przykładowym”.
- Stopka w 4 kolumnach wg makiet v3.1: dane kontaktowe (logo, nazwa, adres, telefony biura i funkcji, e-mail,
  profile Facebook/Instagram/YouTube — z Ustawień okręgu) oraz „Na skróty”, „Organizacja”, „Strona” (odnośniki do stron
  startowych; redakcja zmienia je w edytorze witryny). Pas partnerów i linia z KRS/NIP/REGON bez zmian. Telefon:
  jedna kolumna, tablet: trzy, od 1200 px: cztery. Nowe wartości powiązań `telefony_linki`, `profile_linki`.
  Stopka zmieniona wcześniej w edytorze witryny zostaje (WordPress); nowa — po „Wyczyść dostosowania”.
- Aktualizacje automatyczne z GitHub Releases: domyślny manifest
  `https://github.com/niewesoly/zhr-okreg/releases/latest/download/manifest.json` (stała `ZHR_OKREG_MANIFEST`
  w `wp-config.php` ma pierwszeństwo). Przed pierwszym wydaniem (404) — brak aktualizacji, bez komunikatów.
- Ostatnia dobra kopia arkusza jest pokazywana (z datą „Stan na”) najwyżej 7 dni od ostatniego udanego pobrania; potem
  komunikat „Tabela jest chwilowo niedostępna”. Błąd pobrania jest zapamiętywany na 15 min (bez pytania Google przy
  każdym wyświetleniu).
### Poprawione
- Wariant „Las” był kopią domyślnego (dwa identyczne kafelki w Style → Przeglądaj style). Plik `styles/las.json` usunięty:
  „Domyślne” = Las. Strony z wybranym kafelkiem „Las” wyglądają tak samo (WordPress trzyma kopię palety w stylach
  użytkownika, a paleta jest identyczna).
- Blok kalendarza mówił „Uzupełnij w Ustawieniach okręgu”, gdy adres był wpisany, ale nieprawidłowy.
### Dokumentacja
- Instrukcja administratora: walidacja adresów Google, „Odśwież teraz”, kopia arkusza do 7 dni, podpowiedzi dla
  administratora, blok „Na tej stronie”, stopka (rozdział 9 „Menu i stopka”), aktualizacje z GitHub Releases, 4 kafelki
  stylów (nowy zrzut). `docs/deweloper.md`: bloki Google, „Na tej stronie”, stopka, manifest w GitHub Releases.
- Instrukcja administratora sprawdzona krok po kroku na czystej instalacji 0.9.2: nowe zrzuty, Tożsamość (nazwa i logo),
  bezpośrednie odnośniki, strona główna dopiero po publikacji, pełny rozdział o Arkuszach i Kalendarzu Google (publikacja
  w Google, gdzie wkleić adres, bloki, widok przed i po kliknięciu, odświeżanie, stany błędów), aktualizacja ręczna.
- Lista kontrolna redakcji (`docs/redakcja.md`) do przejścia przy każdej stronie: nagłówki, linki bez nazwy, wklejone
  ramki Google, tabele, teksty z szablonów (FAQ), obrazy i PDF.
- Nowy `docs/deweloper.md`: układ kodu, podman, powiązania i bloki, testy, wydanie, Update URI i manifest, Cloudflare.

## [0.9.2] – 2026-12-19 (lokalnie, po drugiej próbie na teście)
### Poprawione
- Ustawienie „Wyłącz Rocket Loader Cloudflare” wyłączało się samo przy każdym zapisie ustawień z kodu (np. skrypt
  migracji): brak klucza był zapisywany jako 0. Teraz brak klucza = wartość domyślna (włączone), a formularz wysyła
  jawne 0 dla odznaczonego pola. Wykryte w drugiej próbie na teście.

## [0.9.1] – 2026-12-19 (lokalnie, po próbie na teście)
### Dodane
- Opcja „Wyłącz Rocket Loader Cloudflare dla skryptów strony” (domyślnie włączona): `data-cfasync="false"` we wszystkich
  skryptach WordPressa — klasycznych, modułach (Interactivity API), importmap, danych JSON, JSON-LD (filtry
  `wp_script_attributes`, `wp_inline_script_attributes`, `script_loader_tag`). Rocket Loader przepisywał `type` skryptów
  (błędy walidatora HTML i opóźnione menu/Kopiuj/kalendarz).
- Lista kontrolna redakcji w `docs/redakcja.md` (H1, kolejność nagłówków, linki z tekstem, iframe z tytułem, kalendarz blokiem, tabele z nagłówkami, bez tekstów z szablonów).
### Poprawione
- Karty podstron bez nagłówka sekcji są nagłówkami h2 (wcześniej h3 bez h2 — skok poziomów).
- Szerokie tabele ze starej treści (klasyczny edytor, „Własny HTML”) przewijają się w kontenerze z nazwą i fokusem
  z klawiatury — strona nie poszerza się na telefonie (WCAG 1.4.10).

## [0.9.0] – 2026-12-19 (lokalnie)
### Dodane
- Szkielet motywu blokowego: `theme.json` (kolory, kroje z płynną skalą, odstępy, szerokości, przyciski, linki), nagłówek
  z menu i nakładką na telefonie, stopka, szablony `index`, `page`, `front-page`, `search`, `404`.
- Wtyczka „ZHR Okręg – ustawienia”: ekran Ustawienia → Ustawienia okręgu (dane, KRS własny albo ZHR, osobowość prawna,
  status OPP, Okręgowy Zespół Kryzysowy, arkusze i kalendarz, profile, logo na ciemne tło, kontur regionu, funkcje z formą
  żeńską/męską), lista kontrolna stron obowiązkowych, źródło powiązań bloków `zhr-okreg/ustawienia` z wartościami w edytorze,
  ukrywanie bloków z pustym powiązaniem, nagłówki bezpieczeństwa, wyłączone XML-RPC i lista kont w REST dla gości.
- Bloki dynamiczne wtyczki: „Tabela z Arkusza Google” (`zhr-okreg/arkusz`: adres edycji albo „Opublikuj w internecie” →
  CSV, pobieranie z limitem 5 s, pamięć podręczna 1 h, ostatnia dobra kopia przy błędzie sieci, „Stan na”, link do Arkusza,
  tabela z `caption` i `th scope`, na telefonie wiersze jako karty), „Kalendarz Google (po kliknięciu)” (`zhr-okreg/kalendarz`:
  iframe w trybie Harmonogram dopiero po kliknięciu, link do Kalendarza Google), „Karty podstron” (`zhr-okreg/podstrony`:
  strony podrzędne w kolejności „Kolejność”, opis z zajawki). Test `bin/testy/test-bloki.php`.
- Wartości do powiązań: `nazwa_zhr`, `krs_1procent_etykieta`, `rola_email_link`, `rola_telefon_link`; kontur regionu
  przekazywany motywowi jako zmienna CSS (`--zhr-okreg-kontur`) i klasa `ma-kontur` (bez konturu — bez ozdoby).
- Wzorce motywu (kategoria „ZHR Okręg”): powitanie ze zdjęciem (bez zdjęcia oliwka z poziomicami), Na skróty (6 kafli,
  etykieta odbiorcy, akcent 6 px, przy najechaniu tylko przesunięcie/cień/kolor), Kim jesteśmy (pas oliwkowy z konturem),
  Kalendarz i Jak dołączyć (tekst + zdjęcie redakcji), trzy kroki, pas 1,5% (KRS z ustawień, „Kopiuj”, link do arkusza
  kodów), karta „Do wpisania w PIT”, Kontakt („Napisz lub zadzwoń”, dane organizacji, „W jakiej sprawie piszesz?” z funkcji
  w ustawieniach), logotypy partnerów w stopce, strona „Bezpieczeństwo dzieci”, strona główna z kompletem sekcji.
- Szablony: `page` (nagłówek z poziomicami, okruszki, zajawka jako lead, pas „Nie ma tu odpowiedzi?”), `page-dokument`
  (nagłówek bez wzoru), `template-about` (dział z kartami podstron), `template-contact`, `page-full-width`; `front-page`
  pokazuje treść strony głównej złożoną z wzorców (układ sekcji zablokowany, teksty i zdjęcia do edycji).
- Warianty stylu: Grupa „Pas oliwkowy”, „Pas jasny”; Przycisk „Na ciemnym tle” (obok „Obrysu” z rdzenia).
- Kit startowy: 13 wzorców stron (kategoria „ZHR Okręg – strony startowe”): strona główna, Jak dołączyć, Gromady i drużyny,
  Kalendarz, Dla rodziców, Składki, Bezpieczeństwo dzieci, Dla instruktorów, Dokumenty, 1,5%, Kontakt, Polityka prywatności
  (administrator danych i KRS z ustawień), Deklaracja dostępności (wzór z ustawy, identyfikatory `a11y-*`, podmiot, adres
  strony i osoba do kontaktu z ustawień).
- Przycisk „Utwórz brakujące strony (szkice)” w Ustawieniach okręgu: szkice brakujących stron z kitu (z szablonem, zajawką
  i miejscem w drzewie), wzorce synchronizowane „Pas 1,5%”, „Logotypy partnerów”, „Kontakt – skrót” (motyw używa ich
  wszędzie zamiast własnej kopii), strona polityki prywatności w Ustawienia → Prywatność, gdy pusta. Niczego nie nadpisuje.
  Test `bin/testy/test-strony.php`.
- Warianty stylu (robocze nazwy): „Las” (domyślny), „Jezioro”, „Wrzos”, „Ognisko” — tylko kolory akcentu i pasów.
- Test wycieku `bin/testy/wyciek.sh ADRES PLIK_Z_CIĄGAMI` (strony z mapy witryny + pliki repozytorium; lista ciągów spoza repozytorium).
- Wartości do powiązań: `deklaracja_wstep`, `deklaracja_url`, `deklaracja_kontakt`.
- Blok „Kontakty do spraw” (`zhr-okreg/kontakty`): tabela sprawa → funkcja (forma ż/m) → e-mail/telefon z ustawień, z OZK
  i biurem; kolumna „W jakich sprawach” przy funkcjach w Ustawieniach okręgu.
- Wariant „Kroki” bloku Lista (lista numerowana `<ol>` zamiast grup), data aktualizacji w nagłówku podstrony, szablon `single.html`.
- Lista bloków dla Redaktora (`allowed_block_types_all`; administrator bez ograniczeń), blokady `contentOnly` w kolejnych
  wzorcach, opis w `docs/redakcja.md`.
- SEO bez wtyczki SEO: JSON-LD Organization (KRS/NIP/REGON, `parentOrganization` ZHR dla okręgu bez KRS), Open Graph, opis,
  `noindex` dla wyszukiwania; pomijane, gdy działa Yoast SEO albo Rank Math.
- Style druku. Narzędzia: `bin/testy/budzet.mjs` (budżet wydajności), `bin/testy/regresja.mjs` (regresja wizualna + axe);
  test wycieku skanuje też historię git.
- Kontur regionu widoczny w edytorze.
- Wydania: `bin/wydanie.sh` (wersja z `zhr-okreg.conf` → nagłówki, bramki: php -l, PHPCS, wyciek z historią, testy WP-CLI;
  powtarzalne paczki `dist/*.zip`, `SHA256SUMS`, notka z CHANGELOG, `manifest.json`).
- Aktualizacje z manifestu JSON przez nagłówek `Update URI` (motyw i wtyczka; adres manifestu: stała `ZHR_OKREG_MANIFEST`),
  test `bin/testy/test-aktualizacji.php` (aktualizacja N−1 → N zachowuje szablon z edytora, ustawienia, wzorce synchronizowane).
- `bin/zmien-slug.sh` — zmiana nazwy technicznej (slug, text domain, prefiksy, bloki, wzorce) z kontrolą, że nie zostaje stara nazwa.
- Dokumentacja: `docs/instrukcja-administratora.md` (ze zrzutami z okręgu przykładowego), README dla deweloperów, `CONTRIBUTING.md`.
### Zmienione
- Kit startowy tworzy menu główne, gdy strona ma tylko menu zastępcze WordPressa (lista wszystkich stron przepełniała nagłówek
  na świeżej instalacji: poziome przewijanie i błąd axe „list”).
- Kit startowy wskazuje swoją politykę prywatności także wtedy, gdy ustawienie prywatności wskazuje domyślny szkic WordPressa.
- Licencja czcionki Arimo potwierdzona (SIL OFL 1.1) i dopisana do `LICENSE-OFL.txt`.
- Czcionki: podzbiory latin-ext ograniczone do Latin Extended-A (polskie znaki), preload czcionek nad zgięciem; obrazy poza
  pierwszym leniwie; logo w stopce w rozmiarze miniatury.
- Menu w nakładce bez `aria-label` na elemencie `div` (walidator HTML).
- Pas „Nie ma tu odpowiedzi?” pochodzi z wzorca „Kontakt – skrót”.
- Lista kontrolna widzi szkice stron także przy uruchomieniu z WP-CLI.
- Stopka: pas logotypów partnerów (pokazuje się, gdy okręg wybierze obraz) i kontur regionu jako znak wodny.
- Przyciski z obramowaniem 2 px (ta sama wysokość wariantu pełnego i obrysu).
