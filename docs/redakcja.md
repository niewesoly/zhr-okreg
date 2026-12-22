# Redakcja: co można zmieniać i lista kontrolna przed publikacją

Dla osób, które piszą i poprawiają treści strony okręgu (rola **Redaktor** albo Administrator). Instalację i ustawienia
opisuje [`instrukcja-administratora.md`](instrukcja-administratora.md).

## Co można zmieniać
- **Sekcje z wzorców są zablokowane układem** (`templateLock: contentOnly`): powitanie, Na skróty, Kim jesteśmy, Kalendarz,
  Jak dołączyć, pas 1,5%, karta „Do wpisania w PIT”, Kontakt, logotypy partnerów, „Kontakt – skrót”, trzy kroki.
  Redakcja zmienia w nich tylko teksty, linki i obrazy; kolejności, kolorów i odstępów nie da się przestawić.
  Administrator może odblokować sekcję (menu bloku → „Odblokuj”), jeśli naprawdę trzeba.
- **Wzorce synchronizowane** „Pas 1,5%”, „Logotypy partnerów”, „Kontakt – skrót” (tworzy je przycisk w Ustawieniach okręgu)
  zmienia się raz (Wygląd → Wzorce) i zmiana działa na całej stronie. Układ w środku też jest zablokowany.
- **Lista bloków dla Redaktora** (rola bez uprawnień administratora): akapit, nagłówek, lista, obraz, galeria, cytat,
  tabela, szczegóły (pytania i odpowiedzi), przyciski, separator, grupa, kolumny, okładka, plik, osadzenie, własny HTML,
  wzorce oraz bloki wtyczki (Lista jednostek (spis ZHR), Tabela z Arkusza Google, Kalendarz Google (po kliknięciu), Karty podstron, kontakty).
  Administrator ma wszystkie bloki. Bloki już obecne w starej treści zostają.
- **Dane okręgu** (adres, telefony, e-maile funkcyjne, KRS, NIP, REGON, OZK, arkusze, kalendarz, funkcje) wpisuje się
  tylko w Ustawienia → Ustawienia okręgu — w treści stron pojawiają się same. Tabele gromad i kodów 1,5% poprawia się
  **w Arkuszu Google**, nie na stronie (zmianę widać na stronie do godziny później).

## Lista kontrolna przed publikacją strony
Przejdź ją dla każdej nowej strony i dla każdej starej strony, którą poprawiasz (zwłaszcza treści przeniesione ze starej
witryny). Pomaga **Widok listy** w edytorze (ikona trzech poziomych kresek u góry, obok strzałek cofania) — pokazuje
wszystkie bloki po kolei, także nagłówki z ich poziomem.

### 1. Nagłówki
- [ ] **Jeden H1** na stronie — tytuł strony (wstawia go szablon). W treści **nie ma** bloku „Nagłówek” ustawionego na H1.
  *Jak poprawić:* kliknij nagłówek → na pasku bloku przycisk „H1” → wybierz **H2**.
- [ ] Nagłówki w treści idą **po kolei**: H2, pod nim H3, pod nim H4 — bez przeskoków (np. H2 → H4).
  Częste w starej treści: pogrubiony akapit udający nagłówek albo H4 wybrany „bo mniejszy”.
  *Jak poprawić:* w Widoku listy sprawdź poziomy; zmień poziom na pasku bloku. Pogrubiony akapit, który jest tytułem
  sekcji, zamień na nagłówek (menu bloku ⋮ → **Przekształć w** → Nagłówek).
- [ ] Nagłówek nie jest pusty i nie służy do robienia odstępu.

### 2. Linki
- [ ] Każdy link ma **tekst, który mówi, dokąd prowadzi** (np. „Regulamin biwaku (PDF, 200 KB)”), nie „kliknij tutaj”,
  „więcej”, sam adres www.
- [ ] **Nie ma linków bez nazwy**: obrazek albo ikona będąca linkiem musi mieć tekst alternatywny opisujący cel linku
  (np. „Strona Związku Harcerstwa Rzeczypospolitej”). Częste w starej treści: sam obrazek-przycisk, pusta ikona.
  *Jak poprawić:* kliknij obrazek → panel po prawej → **Tekst alternatywny** → opisz, dokąd prowadzi link.
  Albo dopisz obok zwykły link tekstowy.
- [ ] Link otwierany w nowej karcie ma dopisek „(otwiera się w nowej karcie)” — lepiej nie otwierać w nowej karcie wcale.

### 3. Wklejone ramki (`<iframe>`): kalendarz, mapy, dokumenty, filmy
Stara treść często ma wklejony kod z Google (Kalendarz, Dokumenty, Mapy) w bloku „Własny HTML” albo w klasycznym edytorze.
Taka ramka: nie ma tytułu dla czytników ekranu, łączy się z Google **od razu, bez zgody odwiedzającego**, a często ma
stałą szerokość (np. 800 px) — na telefonie strona przewija się w bok.
- [ ] **Kalendarz Google** — usuń wklejoną ramkę i wstaw blok **„Kalendarz Google (po kliknięciu)”** (**+** → „kalendarz”).
  Adres kalendarza jest w Ustawieniach okręgu (prosi o to administratora). Blok wczytuje kalendarz dopiero po kliknięciu
  i ma tytuł.
- [ ] **Dokument, arkusz, formularz Google** — zamiast ramki daj link, np. „Lista sprzętu (Dokument Google, otwiera się
  w nowej karcie)”. Lista gromad i drużyn ze spisu ZHR — blok **„Lista jednostek (spis ZHR)”**;
  mapa okręgu i pole „Twoja miejscowość” — blok **„Mapa gromad i drużyn”**; tabele z arkusza
  (gromady, kody 1,5%) — blok **„Tabela z Arkusza Google”**.
- [ ] **Mapa** — link „Pokaż na mapie” do Map Google / OpenStreetMap; adres napisz tekstem.
- [ ] **Film YouTube** — blok **Osadzenie → YouTube** (wklej sam adres filmu), nie kod `<iframe>`.
- [ ] Jeśli ramka naprawdę musi zostać: ma atrybut `title` z opisem treści (np. `title="Mapa dojazdu do harcówki"`),
  nie ma stałej szerokości w pikselach (`width="100%"`), a obok jest link do tej samej treści.
  *Jak sprawdzić:* kliknij blok → menu ⋮ → **Edytuj jako HTML** i poszukaj `<iframe`.

### 4. Tabele
- [ ] Tabela jest w bloku **„Tabela”** (nie wklejona jako HTML, nie obrazek tabeli). Starą tabelę HTML przepisz:
  wstaw blok Tabela o tej samej liczbie kolumn i przeklej komórki.
- [ ] Pierwszy wiersz to **nagłówki** — w panelu bloku włącz **Sekcja nagłówka**; pod tabelą **podpis** (co to za tabela).
- [ ] Bez pustych kolumn i wierszy „dla odstępu”, bez scalonych komórek, bez tabel do układania tekstu w kolumny
  (do tego jest blok Kolumny).
- [ ] **Szeroka tabela** (więcej niż 4–5 kolumn) na telefonie przewija się w ramce, ale czyta się ją źle — rozważ podział
  na dwie tabele albo listę. Sprawdź podglądem telefonu (ikona ekranu u góry edytora → **Telefon**): strona nie może
  przewijać się w bok.

### 5. Teksty z szablonów i luki
- [ ] Nie ma „Lorem ipsum”, „[DO UZUPEŁNIENIA …]”, „[DO POTWIERDZENIA …]”, „[liczba]”.
- [ ] Nie ma **stron z szablonu**: przykładowe pytania i odpowiedzi (FAQ wypełnione wzorem motywu albo starej wtyczki),
  „Przykładowa strona”, „Witaj, świecie!”. Strona FAQ: albo prawdziwe pytania okręgu (blok **Szczegóły**, pytanie jako
  podsumowanie), albo strona do kosza.

### 6. Obrazy i dokumenty
- [ ] Każdy obraz ma **tekst alternatywny** opisujący treść (zdjęcie ozdobne — pole puste).
- [ ] Bez tekstu w obrazku (plakaty, grafiki z kwotami i datami) — informację napisz w treści.
- [ ] Zdjęcia dzieci tylko ze zgodą na wizerunek; najlepiej kadry bez rozpoznawalnych osób.
- [ ] **Dokumenty PDF**: z nagłówkami i tekstem (nie skan); w linku podaj format i rozmiar, np. „Regulamin (PDF, 200 KB)”.

### 7. Dane i ostatnie spojrzenie
- [ ] Na stronie nie ma prywatnych telefonów ani e-maili — tylko funkcyjne, najlepiej z Ustawień okręgu.
- [ ] **Podgląd** (u góry edytora) na komputerze i telefonie: nic nie wychodzi poza ekran, przyciski i linki działają.
- [ ] Strona jest w menu (jeśli ma być) — poprosi o to administratora.
