# ZHR Okręg — instrukcja dla administratora strony okręgu

Instrukcja jest dla osoby, która prowadzi stronę okręgu w WordPressie i nie jest programistą. Każdy krok sprawdziliśmy
na czystej instalacji WordPressa 7.2 z paczkami 0.9.2. Zrzuty pochodzą z fikcyjnego „Okręgu Przykładowego” — dane, adresy
i arkusze na zrzutach nie są prawdziwe. Potrzebujesz konta **Administrator** w WordPressie 7.2 lub nowszym (PHP 8.3+).

Spis: [1. Co dostajesz](#1-co-dostajesz) · [2. Instalacja](#2-instalacja-ok-10-minut) ·
[3. Ustawienia okręgu](#3-ustawienia-okręgu-krok-po-kroku) · [4. Nazwa i logo](#4-nazwa-i-logo) ·
[5. Wariant kolorystyczny](#5-wariant-kolorystyczny) · [6. Strony startowe](#6-strony-startowe) ·
[7. Luki i publikacja](#7-uzupełnianie-luk-i-publikacja) · [8. Arkusze i Kalendarz Google](#8-arkusze-i-kalendarz-google) ·
[9. Lista jednostek ze spisu ZHR](#9-lista-jednostek-ze-spisu-zhr) · [10. Menu i stopka](#10-menu-i-stopka) ·
[11. Deklaracja dostępności](#11-deklaracja-dostępności--coroczny-przegląd) · [12. Aktualizacje](#12-aktualizacje) ·
[13. Czego nie robić](#13-czego-nie-robić)

## 1. Co dostajesz
- **Motyw „ZHR Okręg”** (`zhr-okreg-<wersja>.zip`) — wygląd strony.
- **Wtyczkę „ZHR Okręg – ustawienia”** (`zhr-okreg-ustawienia-<wersja>.zip`) — dane okręgu w jednym miejscu, gotowe strony,
  lista jednostek ze Spisu jednostek ZHR, tabele z Arkusza Google i kalendarz. Dane trzymamy we wtyczce, żeby nie zginęły przy zmianie albo aktualizacji motywu.
- Plik `SHA256SUMS` — sumy kontrolne paczek (opcjonalnie: porównaj je z sumą pobranego pliku).

**Nie rozpakowuj plików ZIP** — WordPress wgrywa je w całości.

Zanim zaczniesz na działającej stronie: **zrób kopię zapasową** (baza + pliki) u swojego dostawcy hostingu i sprawdź,
że umiesz ją przywrócić.

## 2. Instalacja (ok. 10 minut)
1. **Wtyczka najpierw.** Kokpit → Wtyczki → Dodaj wtyczkę → **Wyślij wtyczkę na serwer** → wybierz plik
   `zhr-okreg-ustawienia-<wersja>.zip` → **Zainstaluj** → **Włącz wtyczkę**.
   ![Wysyłanie wtyczki](img/01-wtyczka-wyslij.png)
   ![Wtyczka zainstalowana](img/02-wtyczka-zainstalowana.png)
   Po włączeniu na liście wtyczek widać „ZHR Okręg – ustawienia, Wersja 0.9.2”, a w menu Ustawienia pojawia się
   **Ustawienia okręgu**.
   ![Wtyczka włączona](img/03-wtyczka-wlaczona.png)
2. **Motyw.** Wygląd → Motywy → Dodaj motyw → **Wyślij motyw na serwer** → plik `zhr-okreg-<wersja>.zip` → **Zainstaluj** →
   **Włącz**.
   ![Wysyłanie motywu](img/04-motyw-wyslij.png)
   ![Motyw włączony](img/06-motyw-wlaczony.png)
3. **Adresy stron.** Ustawienia → **Bezpośrednie odnośniki** → zaznacz **Nazwa wpisu** → Zapisz zmiany. Dzięki temu strony
   mają adresy w rodzaju `…/kontakt/` (u większości dostawców hostingu to ustawienie jest już włączone — wtedy nic nie zmieniaj).
4. **Sprzątanie po świeżym WordPressie.** Usuń (przenieś do kosza) przykładowe treści WordPressa: stronę
   „Przykładowa strona” (Sample Page), szkic „Polityka prywatności” utworzony przez WordPress (zostaw tę z kroku 6 —
   przy niej na liście stron jest dopisek „Strona polityki prywatności”) i wpis „Witaj, świecie!”.

## 3. Ustawienia okręgu (krok po kroku)
Ustawienia → **Ustawienia okręgu**. Na górze jest **lista kontrolna** — pokazuje, czego jeszcze brakuje
(✘ = brak, ✔ = gotowe).
![Ustawienia okręgu — pusty formularz](img/07-ustawienia-puste.png)

1. **Pełna nazwa jednostki** — np. „Związek Harcerstwa Rzeczypospolitej – Okręg …”.
2. **Adres biura, telefon, e-mail** — tylko **funkcyjne** (biuro, sekretariat), nigdy prywatne. W polu telefonu najlepiej
   jeden numer; gdy wpiszesz kilka (z opisami w nawiasach, po przecinku albo ukośniku), każdy numer będzie osobnym
   linkiem do zadzwonienia, a przycisk „Zadzwoń: …” na stronie Kontakt weźmie pierwszy.
3. **NIP, REGON.** **KRS okręgu** wpisz tylko, jeśli okręg ma własny wpis w KRS — puste pole = strona poda KRS ZHR
   (0000057720) i opis „terenowa jednostka organizacyjna ZHR”. Zaznacz **Osobowość prawna** i **Status OPP** tylko, gdy okręg
   je ma (od tego zależy administrator danych w polityce prywatności i numer KRS do 1,5%).
4. **Okręgowy Zespół Kryzysowy** — e-mail (wymagany przez Standardy Ochrony Małoletnich ZHR), opcjonalnie telefon.
5. **Kalendarz Google i arkusze Google** — zob. [rozdział 8](#8-arkusze-i-kalendarz-google). Możesz je uzupełnić później.
   **Spis jednostek ZHR — województwa okręgu** (pola wyboru niżej w formularzu) — zob.
   [rozdział 9](#9-lista-jednostek-ze-spisu-zhr).
6. **Facebook, Instagram, YouTube** — pełne adresy profili okręgu (puste = ikona się nie pokazuje).
   **Strony okręgu** — dokąd prowadzą odnośniki stopki, przycisk „Dołącz” i menu na telefonie. Zostaw „automatycznie”,
   jeśli strony powstały przyciskiem „Utwórz brakujące strony”. Gdy strona ma inny adres (np. po przeniesieniu starej
   strony: „Rodzice” pod adresem /rodzice/ zamiast „Dla rodziców”), wybierz ją z listy. Wybraną stronę widzi też lista kontrolna, a przycisk
   „Utwórz brakujące strony” nie utworzy drugiej. Pozycji stopki prowadzącej do strony, której okręg nie ma, odwiedzający
   nie zobaczą (zamiast błędu „nie znaleziono”).
7. **Cloudflare** — pole „Wyłącz Rocket Loader Cloudflare…” jest **zaznaczone** i tak ma zostać (także gdy nie wiesz,
   czy strona stoi za Cloudflare — niczemu nie szkodzi). Bez niego menu na telefonie, przycisk „Kopiuj” i kalendarz mogą
   działać z opóźnieniem. Adresów e-mail na stronie Cloudflare też nie „ukrywa” (inaczej bez JavaScriptu nie dałoby się
   w nie kliknąć) — tego nie trzeba włączać, działa samo.
8. **Logo na ciemne tło** (stopka) i **Kontur regionu** (ozdoba w pasie „Kim jesteśmy” i w stopce) — najpierw wgraj obrazy
   w **Media → Dodaj plik multimedialny**, potem wybierz je z listy. Kontur: PNG z przezroczystym tłem, sam kształt regionu,
   bez napisów. Logo na ciemne tło: jasna wersja logo (biała albo jasna).
   ![Media — wysyłanie pliku](img/17-media-wyslij.png)
   ![Media — lista plików](img/18-media-lista.png)
9. **Funkcje i kontakty** — wybierz funkcję i **formę tytułu** (np. Przewodnicząca / Przewodniczący), wpisz
   e-mail funkcyjny i, jeśli trzeba, telefon. W kolumnie **„W jakich sprawach”** napisz, z czym pisać do tej osoby —
   z tych wierszy powstaje tabela „W jakiej sprawie piszesz?” na stronie Kontakt. Funkcja spoza listy: „Inna funkcja…”
   i nazwa w kolumnie „Inna funkcja (nazwa)”. Wiersz z pustą funkcją jest pomijany.
10. Kliknij **Zapisz ustawienia okręgu** (na samym dole). Na górze pojawi się „Ustawienia zostały zapisane.”
![Ustawienia okręgu — wypełnione](img/08-ustawienia-wypelnione.png)

Dane z tego ekranu pokazują się same: w stopce, na stronie Kontakt, w polityce prywatności, deklaracji dostępności, pasie 1,5%.
Puste pole = element znika ze strony (zalogowany administrator widzi w tym miejscu link „Uzupełnij w Ustawieniach okręgu: …”;
odwiedzający nie widzą nic).

## 4. Nazwa i logo
Najprościej: Wygląd → **Edytor** → **Tożsamość**. Tam są:
- **Nazwa witryny** — np. „Okręg Przykładowy” (krótko: w nagłówku nad nią motyw sam dopisuje „Związek Harcerstwa
  Rzeczypospolitej”),
- **Logo witryny** — kliknij, wybierz **Biblioteka mediów** → logo → **Wybierz**; zmiana zapisuje się od razu,
- **Ikonka witryny** — mały kwadratowy znak na karcie przeglądarki (min. 512 × 512 px).

![Tożsamość: nazwa i logo](img/33-tozsamosc.png)

Przy pierwszym wejściu do Edytora WordPress pokazuje okno „Edytuj swoją witrynę” — kliknij **Rozpocznij** albo ✕.
Logo okręgu wgrywa okręg — motyw nie zawiera znaków ZHR. Zasady używania znaku ustala ZHR.

Inna droga do logo: Wygląd → Edytor → Szablony → dowolny szablon → kliknij logo w nagłówku → **Wybierz logo** /
**Zastąp** → Biblioteka mediów.
![Wybór logo z biblioteki](img/24-logo-biblioteka.png)

## 5. Wariant kolorystyczny
Wygląd → Edytor → **Style** → **Przeglądaj style**. Kafelki (nazwa pokazuje się po najechaniu myszą), po kolei:
**Domyślne** (zielony „Las” — wygląd bez zmian), **Jezioro**, **Ognisko**, **Wrzos**. Kliknij kafelek → **Zapisz**.
Nazwy kafelków pokazuje WordPress (pierwszy zawsze nazywa się „Domyślne”; tej nazwy motyw nie może zmienić).
Zmienia się tylko kolor akcentu i pasów; kroje pisma, układ i odstępy są wspólne dla wszystkich okręgów. Każdy wariant ma
sprawdzony kontrast (dostępność).
![Style](img/13-warianty-stylu.png)

## 6. Strony startowe
W Ustawieniach okręgu kliknij **Utwórz brakujące strony (szkice)**. Powstaną szkice: Strona główna, Jak dołączyć do
harcerstwa, Gromady i drużyny, Kalendarz, Dla rodziców (z podstronami Składki i Bezpieczeństwo dzieci), Dla instruktorek
i instruktorów (z podstroną Dokumenty), Przekaż 1,5% podatku, Kontakt, Polityka prywatności, Deklaracja dostępności — oraz
wzorce synchronizowane „Pas 1,5%”, „Logotypy partnerów”, „Kontakt – skrót”, a jeśli strona nie ma jeszcze własnego menu —
**menu główne** z tymi stronami. Polityka prywatności zostaje od razu wskazana w Ustawienia → Prywatność.
Przycisk **niczego nie nadpisuje**: strona o tym samym adresie zostaje bez zmian. Można go kliknąć ponownie.
Przy okazji przenosi do **kosza** przykładową treść, którą WordPress tworzy przy instalacji — wpis „Witaj, świecie!”,
„Przykładową stronę” i szkic „Polityka prywatności” — ale **tylko nieruszoną** (nikt jej nie edytował ani nie
skomentował). Komunikat po kliknięciu wymienia, co trafiło do kosza; przywrócisz to w Strony / Wpisy → **Kosz** →
„Przywróć”. Zmienionej przykładowej treści przycisk nie rusza.
![Strony startowe utworzone](img/09-strony-startowe-utworzone.png)
![Lista szkiców](img/10-strony-szkice.png)

**Strona główna** — kolejność ma znaczenie, bo WordPress pozwala wybrać jako stronę główną tylko stronę **opublikowaną**:
1. Strony → **Strona główna** → (uzupełnij, zob. rozdział 7) → **Opublikuj**.
2. Ustawienia → **Czytanie** → „Strona główna wyświetla: **statyczną stronę**” → Strona główna: „Strona główna” →
   **Zapisz zmiany**. (Jeśli lista „Strona główna” jest pusta — strona nie jest jeszcze opublikowana.)
![Ustawienia czytania](img/12-czytanie-strona-glowna.png)

**„Na tej stronie”** — na długich stronach (*Jak dołączyć*, *Dla instruktorek i instruktorów*) na górze treści jest blok
**„Na tej stronie (spis sekcji)”**: lista odnośników do nagłówków **H2** strony. Na komputerze stoi w prawej kolumnie
i przewija się razem z czytelnikiem, na telefonie jest listą nad treścią. Spis tworzy się sam z nagłówków (pokazuje się,
gdy są co najmniej dwa); w edytorze widać go po zapisaniu strony. Na innej długiej stronie: **+** → wpisz „na tej
stronie” → wstaw blok **na samej górze** treści. Usuwasz go jak każdy blok (⋮ → Usuń).

## 7. Uzupełnianie luk i publikacja
Otwórz każdy szkic (Strony → nazwa strony). Miejsca do uzupełnienia są oznaczone **[DO UZUPEŁNIENIA …]**,
**[DO POTWIERDZENIA …]** albo **[DO WYBORU …]**. Na stronie (podgląd i po publikacji) takie miejsca są **wyróżnione
żółtym tłem z przerywaną ramką** — łatwo je znaleźć i nie da się ich przeoczyć. Popraw tekst, usuń nawiasy (wyróżnienie
zniknie samo), kliknij **Opublikuj**, a w panelu po prawej jeszcze raz **Opublikuj**. Przed publikacją przejdź listę kontrolną z [`redakcja.md`](redakcja.md).
![Edytor z lukami](img/11-edytor-luki.png)
![Publikacja](img/22-publikacja.png)
- Przy pierwszym otwarciu edytora WordPress pokazuje okno „Witaj w edytorze” — zamknij je ✕.
- Sekcje strony głównej są **zablokowane układem** — zmieniasz teksty, linki i zdjęcia, nie da się przypadkiem rozsypać układu.
- Zdjęcia: tylko kadry **bez rozpoznawalnych osób** albo z potwierdzoną zgodą na wizerunek; poziome, min. 2400 px; bez napisów
  na zdjęciu. Bez zdjęcia sekcja pokazuje oliwkowe tło z poziomicami — to pełnoprawny wygląd. Hosting ogranicza wielkość
  wysyłanego pliku (okno Mediów pokazuje „Maksymalna wielkość dodawanych plików”) — duże zdjęcie zapisz jako JPG o jakości ok. 80%.
- Daty w deklaracji dostępności i polityce prywatności: popraw też wartość `datetime` (menu bloku → „Edytuj jako HTML”).
- Lista kontrolna w Ustawieniach okręgu pokazuje ✔ przy stronie dopiero, gdy jest **opublikowana**.
![Strona główna](img/15-strona-glowna-1280.png)

Odwiedzający nie widzą tych miejsc ani odnośników do stron bez treści. Listę wszystkich luk masz w **Ustawienia → Ustawienia
okręgu → Luki w treści**. Przed publikacją deklaracji dostępności i polityki prywatności uzupełnij wszystkie luki: brak nie będzie
widoczny na stronie, a te dane są obowiązkowe.

## 8. Arkusze i Kalendarz Google
Strona pokazuje dwie tabele z Arkuszy Google (**gromady i drużyny** oraz **kody jednostek do 1,5%**) i **Kalendarz Google**.
Okręg prowadzi je dalej w Google — strona tylko je wyświetla. Kroki w Google robisz na **swoim koncie Google**, na
komputerze (nie w aplikacji na telefon). Nazwy przycisków Google podajemy za pomocą Google (support.google.com); Google
czasem je zmienia — jeśli coś wygląda inaczej, szukaj podobnej nazwy. Tych ekranów Google nie mogliśmy sfotografować
(wymagają logowania) — zrzuty niżej pokazują tylko stronę WordPress.

### 8.1. Tabela z Arkusza Google (gromady i drużyny, kody do 1,5%)
**Przygotuj arkusz** (w Google):
- Każda tabela na **osobnej karcie** arkusza. Pierwszy wiersz tabeli = **nagłówki kolumn** (np. Jednostka, Miejscowość,
  Wiek, Kontakt). Nad tabelą może być jeden wiersz z notatką — strona sama znajdzie wiersz nagłówków (wiersz z największą
  liczbą wypełnionych komórek wśród pierwszych pięciu).
- Puste wiersze i puste kolumny strona pomija. Najwyżej 1000 wierszy.
- Adresy e-mail i stron www w komórkach stają się na stronie klikalnymi linkami.
- **Tylko dane funkcyjne** (e-maile drużyn, nie prywatne telefony; żadnych imion i nazwisk dzieci). Opublikowany arkusz
  może zobaczyć każdy w internecie.

**Opublikuj kartę w internecie** (w Google):
1. Otwórz arkusz → **Plik** → **Udostępnij** → **Opublikuj w internecie**.
2. Zamiast „Cały dokument” wybierz **kartę** z tabelą, a jako format — **wartości rozdzielane przecinkami (.csv)**.
3. Kliknij **Opublikuj** i potwierdź. Skopiuj pokazany link (zaczyna się od `https://docs.google.com/spreadsheets/d/e/…`).
4. W tym samym oknie, w „Opublikowane materiały i ustawienia”, zostaw zaznaczone **„Automatycznie opublikuj ponownie po
   wprowadzeniu zmian”** — wtedy poprawki w arkuszu same trafiają na stronę.
5. Sprawdź: otwórz skopiowany link w oknie prywatnym przeglądarki (bez logowania). Powinny się pokazać albo pobrać dane.
   Jeśli Google każe się zalogować — arkusz nie jest opublikowany (albo konto organizacji na to nie pozwala; zapytaj
   administratora Google Workspace).

Inna droga (działa, ale gorsza): Udostępnij → „Każda osoba mająca link: Przeglądający” i link z paska adresu przeglądarki.
Wtedy każdy z linkiem widzi **wszystkie karty** arkusza — dlatego zalecamy publikację jednej karty.

**Wklej adres na stronie** (WordPress): Ustawienia → Ustawienia okręgu → pole **„Arkusz Google – gromady i drużyny”**
albo **„Arkusz Google – kody jednostek do 1,5%”** → **Zapisz ustawienia okręgu**. Strona przyjmuje tylko adresy Arkusza
Google (`https://docs.google.com/spreadsheets/…` — link z „Opublikuj w internecie” albo link udostępniania). Inny adres
**nie zostanie zapisany**: na górze ekranu pojawi się czerwony komunikat, co jest nie tak i gdzie w Google znaleźć dobry
adres, a w polu zostaje poprzedni adres.
![Odrzucony adres Google](img/30-ustawienia-zly-adres-google.png)
![Pola Google w Ustawieniach okręgu](img/19-ustawienia-google.png)

**Gdzie się pokazuje:** blok **„Tabela z Arkusza Google”**. Jest już na stronach startowych *Gromady i drużyny*
(arkusz jednostek) i *Przekaż 1,5% podatku* (arkusz kodów). Żeby wstawić go gdzie indziej: w edytorze strony **+** →
wpisz „arkusz” → **Tabela z Arkusza Google** → w panelu po prawej (zakładka **Blok**) wybierz **Który arkusz** i ewentualnie
**Podpis tabeli** (puste = domyślny, np. „Gromady i drużyny – Okręg …”). W edytorze od razu widać prawdziwą tabelę.
![Ustawienia bloku tabeli](img/34-blok-arkusz-ustawienia.png)

**Co widzi odwiedzający:** tabelę z podpisem, pod nią „**Stan na:** data, godzina · **Otwórz w Arkuszu Google**”.
Na telefonie każdy wiersz jest kartą (bez przewijania w bok).

**Kody do 1,5%** wyglądają inaczej: lista ułożona według nazw, pole **„Szukaj jednostki albo kodu”** i przycisk **„Kopiuj”**
przy każdym kodzie. Strona rozpoznaje kolumny po nagłówkach: nazwa („Jednostka” albo „Nazwa”), kod („Kod…”) i — jeśli jest —
kod alternatywny („Kod… alternatywny”). Wiersze bez nazwy albo bez kodu są pomijane. Przy innych nagłówkach strona pokazuje
zwykłą tabelę.
![Tabela na stronie](img/26-arkusz-strona.png)
![Tabela na telefonie](img/27-arkusz-telefon.png)

**Odświeżanie:** strona pobiera arkusz z Google **najwyżej raz na godzinę** i pokazuje zapamiętaną kopię. Zmiana w arkuszu
pojawia się na stronie **do godziny** później (plus czas, w którym Google ponownie publikuje arkusz — zwykle kilka minut).
Nowy adres w ustawieniach działa od razu. **Odśwież teraz:** Ustawienia okręgu → sekcja **Arkusze Google** → przycisk
**Odśwież teraz** — strona od razu pobiera oba arkusze i wydarzenia z kalendarza i pisze, ile wierszy pobrała albo co poszło nie tak.

**Gdy coś nie działa:**
| Sytuacja | Co widzi odwiedzający | Co zrobić |
|---|---|---|
| Google chwilowo nie odpowiada | ostatnią dobrą kopię tabeli z datą „Stan na” (strona próbuje ponownie co 15 minut) — **najwyżej 7 dni** od ostatniego udanego pobrania | nic — samo wróci; możesz kliknąć „Odśwież teraz” |
| Google nie odpowiada dłużej niż 7 dni od ostatniej kopii | „Tabela jest chwilowo niedostępna. Otwórz ją bezpośrednio w Arkuszu Google.” i link | sprawdź arkusz w Google, potem „Odśwież teraz” |
| Arkusz nieopublikowany albo zła karta — i nie ma kopii z ostatnich 7 dni | jak wyżej | sprawdź publikację (krok 5 wyżej) |
| Puste pole w ustawieniach | nic (administrator widzi link „Uzupełnij w Ustawieniach okręgu: …”) | wklej adres |

Zalogowany administrator widzi pod komunikatem dla odwiedzających **przyczynę** (np. „Google chwilowo nie odpowiada” albo
„arkusz nie jest opublikowany w internecie…”) i link do Ustawień okręgu. Odwiedzający tego nie widzą.

![Tabela niedostępna](img/29-arkusz-blad.png)

**Uwaga przy wycofaniu arkusza:** jeśli zakończysz publikowanie w Google (Plik → Udostępnij → Opublikuj w internecie →
Opublikowane materiały i ustawienia → **Zakończ publikowanie**), strona nadal pokazuje **ostatnią pobraną kopię**.
Żeby tabela zniknęła ze strony, **wyczyść też pole** w Ustawieniach okręgu albo usuń blok ze strony.

### 8.2. Kalendarz Google
**Udostępnij kalendarz publicznie** (w Google, tylko na komputerze):
1. Kalendarz Google → ikona koła zębatego (prawy górny róg) → **Ustawienia**.
2. Po lewej, w „Ustawienia moich kalendarzy”, kliknij nazwę kalendarza okręgu.
3. W sekcji **„Uprawnienia dostępu do wydarzeń”** zaznacz **„Udostępnij publicznie”** → **OK**.
   Publiczny kalendarz może zobaczyć i znaleźć w wyszukiwarce każdy. W opisach wydarzeń nie wpisuj danych osobowych
   (nazwisk, prywatnych telefonów, danych dzieci).
4. Na tej samej stronie ustawień kliknij **„Integrowanie kalendarza”** i skopiuj **„Publiczny adres URL kalendarza”**
   (zaczyna się od `https://calendar.google.com/calendar/embed?src=…`). Adres „Publiczny adres w formacie iCal” też zadziała.
   **Nigdy nie kopiuj „Tajnego adresu w formacie iCal”** — daje dostęp do całego kalendarza bez udostępniania. Strona go
   nie zapisze (komunikat na ekranie ustawień); jeśli mógł trafić do innych osób, zresetuj go w Google w tym samym miejscu.

**Wklej adres na stronie** (WordPress): Ustawienia → Ustawienia okręgu → **„Kalendarz Google – adres publiczny”** →
**Zapisz ustawienia okręgu**. Strona obsługuje **jeden** kalendarz. Pod kalendarzem są dwa linki: „Otwórz w Kalendarzu
Google” i **„Dodaj do swojego kalendarza”** — publiczny adres iCal tego samego kalendarza (subskrypcja w Google, Apple,
Outlooku); strona tworzy go sama z adresu w ustawieniach.

**Gdzie się pokazuje:** blok **„Kalendarz okręgu”** — jest już na stronie startowej *Kalendarz*
(strona główna ma przycisk „Kalendarz okręgu”, który do niej prowadzi). Gdzie indziej wstawisz go tak: **+** → wpisz
„kalendarz” → **Kalendarz okręgu**. Nie myl go z blokiem WordPressa „Kalendarz” (to kalendarz wpisów).
![Wstawianie bloku kalendarza](img/35-wstawianie-kalendarza.png)

**Co widzi odwiedzający:**
- **Najbliższe wydarzenia:** lista 5 najbliższych wydarzeń (na nowej stronie głównej 3): nazwa, data, godzina i miejsce.
  Wydarzenie, które się powtarza, jest na liście raz, z dopiskiem „Następny termin”. W ustawieniach bloku
  zmienisz liczbę wydarzeń albo zostawisz tylko listę, bez kalendarza Google. Strona **nie pokazuje i nie zapisuje** opisów
  wydarzeń, linków do rozmów wideo ani zaproszonych osób; pomija wydarzenia prywatne i odwołane.
- **Przed kliknięciem:** przycisk **„Pokaż kalendarz z Google”**, zdanie „Kalendarz wczytuje się z Google dopiero po
  kliknięciu. Google może przy tym zapisać swoje pliki cookies.” i link „Otwórz w Kalendarzu Google”. Strona **nie łączy się
  z Google**, dopóki ktoś nie kliknie (sprawdzone: 0 połączeń z Google przed kliknięciem) — dlatego nie potrzeba baneru
  cookies. Polityka prywatności ze stron startowych to opisuje.
- **Po kliknięciu:** w tym samym miejscu wczytuje się kalendarz w widoku **Harmonogram** (lista najbliższych wydarzeń), po
  polsku, w czasie polskim. Przycisk znika, a kursor klawiatury przechodzi do kalendarza; czytnik ekranu ogłasza go jako
  „Kalendarz – <nazwa okręgu> (Google)”.
- Kalendarz po kliknięciu jest pokazywany na żywo z Google. **Listę wydarzeń** serwer strony pobiera w tle raz na godzinę
  (przeglądarka odwiedzającego nie łączy się przy tym z Google); „Odśwież teraz” w Ustawieniach okręgu robi to od razu. Gdy
  Google nie odpowiada, strona pokazuje ostatnią kopię najwyżej 7 dni.
![Kalendarz przed kliknięciem](img/28-kalendarz-przed.png)

**Gdy coś nie działa:**
- Zły adres nie da się zapisać (komunikat na ekranie ustawień). Jeśli w polu jest adres zapisany przed wersją 0.9.3,
  który nie jest adresem Kalendarza Google: odwiedzający widzą „Kalendarz jest chwilowo niedostępny.”, a zalogowany
  administrator — co jest nie tak i link do Ustawień okręgu. Skopiuj adres jeszcze raz (krok 4).
- Puste pole: odwiedzający nie widzą bloku, administrator widzi link „Uzupełnij w Ustawieniach okręgu: …”.
- Nie ma listy wydarzeń albo brakuje jednego: zalogowany administrator widzi przyczynę pod listą (kalendarz nie jest
  publiczny, Google nie odpowiada, wydarzenie ma regułę powtarzania, której strona nie obsługuje).
- Po kliknięciu Google pokazuje pusty kalendarz albo komunikat o braku dostępu: kalendarz nie jest publiczny (krok 3) —
  wyłączenie albo włączenie udostępniania może potrwać u Google do kilku godzin.

## 9. Lista jednostek ze spisu ZHR
Strona sama pokazuje gromady i drużyny okręgu ze **[Spisu jednostek ZHR](https://spis-jednostek.zhr.pl/)**. Nie trzeba
niczego przepisywać: jednostka, która ma w spisie zaznaczone położenie na mapie, pojawia się na liście okręgu, jeśli to
położenie leży w wybranych województwach.

**Włączenie (raz):**
1. Ustawienia → **Ustawienia okręgu** → w formularzu sekcja **„Spis jednostek ZHR — województwa okręgu”** → zaznacz
   województwo albo kilka województw, z których jednostki należą do okręgu.
2. **Zapisz ustawienia okręgu.** Strona od razu zleca pobranie spisu w tle — po kilku sekundach odśwież ekran ustawień:
   w sekcji **„Spis jednostek ZHR”** (nad formularzem) zobaczysz datę ostatniego pobrania i liczbę jednostek w wybranych
   województwach.

**Gdzie się pokazuje:** blok **„Lista jednostek (spis ZHR)”**. Jest już na stronie startowej *Gromady i drużyny* (nad
tabelą z Arkusza Google). Na innej stronie: **+** → wpisz „jednostki” → **Lista jednostek (spis ZHR)**. Blok nie ma
ustawień — zawsze pokazuje województwa z Ustawień okręgu.

**Co widzi odwiedzający:** liczbę jednostek, pole **„Szukaj jednostki”** i przyciski z rodzajami (Wszystkie, Gromady
zuchowe, Drużyny harcerek, Drużyny harcerzy, Drużyny wędrownicze, Hufce i związki drużyn, Inne) z liczbami. Pod nimi karty jednostek pogrupowane wg rodzaju.
Na karcie: rodzaj, numer i nazwa, **miejscowość**, jednostka nadrzędna (hufiec, szczep), **e-mail** jednostki (kliknięcie otwiera
pocztę), linki do strony www i profili (Facebook, Instagram, TikTok, YouTube) i **Profil w spisie ZHR**. Na dole
„**Stan na:** data, godzina · Źródło: Spis jednostek ZHR”.
- Wyszukiwanie działa od razu przy pisaniu (miejscowość, nazwa, numer, hufiec albo słowo „zuchy”, „harcerki”, „harcerze”, „wędrownicy”; polskie znaki można pominąć), liczby na przyciskach
  pokazują, ile jednostek każdego rodzaju pasuje. **Esc** czyści pole. Bez JavaScriptu (rzadko) zamiast pola i przycisków
  są odnośniki do grup.
- Gdy w wpisanym **mieście nie ma jednostki**, strona pokazuje trzy najbliższe z odległością w linii prostej. Gdy nic nie
  pasuje — adresy komendantki i komendanta chorągwi z Ustawień okręgu i przycisk „Pokaż wszystkie jednostki”.
- Na telefonie grupy dłuższe niż 4 jednostki są skrócone do 3, z przyciskiem pokazującym resztę.
- Wszystkie dane na karcie (e-mail, linki, jednostka nadrzędna) jednostka sama wpisała w spisie jako publiczne. **Imienia,
  nazwiska ani telefonu drużynowego** publiczny spis nie podaje, więc strona ich nie pokazuje.
- Rodzaj jednostki strona rozpoznaje **po nazwie** (spis nie podaje rodzaju osobno). Nazwa bez słów „gromada”, „harcerek”,
  „harcerzy”, „wędrowni…” ani skrótu (GZ, DH, DHek) trafia do „Inne jednostki”.
- Spis nie podaje miejscowości, więc strona dobiera **najbliższe miasto** do położenia jednostki w spisie: do 5 km sama nazwa,
  dalej z odległością („– ok. 9 km”). Lista obejmuje miasta, bez wsi. Złą miejscowość poprawia się w spisie (znacznik na mapie).

**Odświeżanie:** strona pobiera spis w tle **dwa razy na dobę** i od razu po zmianie województw. Zaraz potem, też w tle,
pobiera publiczne profile jednostek okręgu (e-mail, linki, jednostka nadrzędna) — każdy raz na dobę, po kolei, z przerwami
(przy ok. 40 jednostkach trwa to ok. minuty). Na ekranie ustawień: „Profile jednostek …: pobrane N z M”. Odwiedzający nigdy na
to nie czekają — widzą ostatnią pobraną listę. Po zmianie w spisie możesz kliknąć **Pobierz spis teraz** (sekcja „Spis
jednostek ZHR”), a po kilku sekundach odświeżyć ekran ustawień. Gdy spis nie odpowiada, strona pokazuje ostatnią pobraną
listę (z datą „Stan na”) najwyżej przez **30 dni** i sama ponawia próbę co godzinę; zalogowany administrator widzi pod
listą, co się stało.

**Jednostki bez położenia i poza Polską:** w sekcji „Spis jednostek ZHR” są dwie rozwijane listy (dla całej Polski):
„Jednostki bez położenia albo z błędnym” i „Jednostki poza granicami Polski”. Tych jednostek nie ma na liście żadnego
okręgu. Jeśli widzisz tam jednostkę swojego okręgu, poproś jej drużynową / drużynowego albo komendę o ustawienie położenia
w Spisie jednostek ZHR — na stronie okręgu niczego się nie poprawia. Jednostka „przy granicy” województwa trafia tam,
gdzie wskazuje jej znacznik w spisie.

**Lista ze spisu czy Arkusz Google?** Lista ze spisu jest automatyczna (nazwy, e-maile, linki). Tabela z Arkusza Google
(rozdział 8) może mieć więcej (miejsca i terminy zbiórek, telefony), ale ktoś musi ją prowadzić. Na stronie
*Gromady i drużyny* są oba bloki; nieskonfigurowany jest niewidoczny dla odwiedzających. Ten, którego nie używasz, usuń
(zaznacz blok → ⋮ → Usuń).

**E-maile jednostek i polityka prywatności:** adres e-mail jednostki bywa adresem osoby (np. imię i nazwisko w adresie).
To dane członków organizacji, które okręg może przetwarzać, ale **każdy okręg jest osobnym administratorem tej kopii** i sam
decyduje: w formularzu ustawień, pod województwami, pole **„Pokazuj kontakt e-mail jednostek”** (domyślnie włączone).
- Gdy jest włączone, polityka prywatności strony powinna mieć akapit o liście jednostek. Strona *Polityka prywatności*
  zakładana przez zestaw startowy już go ma (sekcja „Lista gromad i drużyn (Spis jednostek ZHR)”). Jeśli Twoja strona
  polityki powstała wcześniej, dopisz go (Strony → Polityka prywatności → **+** → Wzorce → „Strona: Polityka prywatności”
  pokazuje gotowy tekst — skopiuj tylko tę sekcję) i daj osobie od RODO do sprawdzenia fragment `[DO POTWIERDZENIA]`.
- Gdy wyłączysz pole i zapiszesz, adresy e-mail są od razu **usuwane** z bazy strony, a karty pokazują tylko linki
  i „Profil w spisie ZHR”. Po ponownym włączeniu strona pobierze profile od nowa.
- Położenie jednostki służy do wyboru województwa i najbliższego miasta. Dokładnych współrzędnych strona nie pokazuje. O odwiedzających nic do spisu nie trafia
  (spis pyta serwer strony, nie przeglądarka odwiedzającego).

## 10. Menu i stopka
Wygląd → Edytor → **Nawigacja** → „Menu główne”. Najwyżej ok. 6 pozycji głównych (więcej nie zmieści się w jednym wierszu
na komputerze); resztę wstaw jako pozycje podrzędne. To samo menu działa na telefonie (przycisk „Menu”).
Pozycje prowadzące do **nieopublikowanych** stron są dla odwiedzających niewidoczne — pojawią się same po publikacji
strony. Przycisk „Dołącz” w nagłówku jest stały (prowadzi do strony „Jak dołączyć”). Nagłówek zostaje u góry ekranu
przy przewijaniu. Lupa obok „Dołącz” otwiera pod nagłówkiem pasek wyszukiwania z przyciskiem „Szukaj” (Esc zamyka).

**Podmenu w dwóch kolumnach z nagłówkami** (np. „Dla instruktorów”: „Pieniądze i formalności”, „Wyjazdy i dokumenty”):
w edytorze nawigacji dodaj pod pozycją główną dwa **podmenu** (bez adresu — sama nazwa grupy), a w nich linki. Na
komputerze grupa wyświetla się jako kolumna z nagłówkiem, na telefonie jako rozwijana grupa, a nawigacja sekcji tej strony
pokazuje wszystkie linki z obu grup.

**Menu na telefonie** to ciemny panel: logo na ciemne tło, wyszukiwarka, przycisk „Jak dołączyć”, menu (grupy rozwija
strzałka obok nazwy) i na dole adres, e-mail i telefon z Ustawień okręgu.

**Nawigacja sekcji.** Na podstronach z grupy menu (np. „Dla rodziców” → „Jak dołączyć”, „Składki”) po lewej stronie
(od 992 px; węższe ekrany mają zwinięte „W tej sekcji: …” nad treścią) są pozostałe strony tej grupy. Bierze się **z menu głównego**:
nazwa grupy jest tytułem, pozycje grupy to lista (bez pozycji prowadzącej do strony samej grupy). Strona, której nie ma
w menu, pokazuje rodzeństwo z drzewa stron (Atrybuty strony → Rodzic). Strona bez innych stron w sekcji nie ma tej
nawigacji. Pozycja menu z kotwicą (np. „/dla-instruktorow/#dokumenty”) prowadzi do części strony i nie jest
zaznaczana jako bieżąca. Spis „Na tej stronie” jest tylko na komputerze (od 1200 px) i tylko na stronach z co
najmniej trzema nagłówkami H2 — także na stronach utworzonych wcześniej.
![Menu](img/14-menu.png)

**Okruszki** („Strona główna › Dla rodziców › Jak dołączyć”; na telefonie skrót „‹ Dla rodziców”) pokazują rodzica
strony z Atrybutów strony. Gdy strona
ma krótki adres bez rodzica (np. `/dolacz/`), a w okruszkach ma stać pod inną stroną: edytor strony → panel **Strona** →
**Okruszki** → „Rodzic w okruszkach” → wybierz stronę → **Zapisz**. Adres strony się nie zmienia; to samo widzi Yoast SEO
(jego okruszki i dane dla Google). „Jak dołączyć” i „Gromady i drużyny” z przycisku „Utwórz brakujące strony” stoją
w okruszkach pod „Dla rodziców”.

**Stopka.** Stopka ma cztery kolumny. **Pierwsza** bierze dane z Ustawień okręgu: logo na ciemne tło, nazwę, adres, telefon biura
i telefony funkcyjne (z tabeli „Funkcje i kontakty”, z nazwą funkcji), e-mail i profile (Facebook, Instagram, YouTube) —
puste pola się nie pokazują. **Na skróty**, **Organizacja** i **Strona** to listy odnośników do stron okręgu — adresy
bierze z Ustawień okręgu → **Strony okręgu** (zob. rozdział 3), więc stopki nie trzeba zmieniać w edytorze, gdy strony
mają inne adresy. Inne pozycje (tekst, dodatkowe odnośniki) zmienisz w Wygląd → Edytor → **Wzorce** → Części szablonu →
**Stopka** (kliknij odnośnik, popraw → **Zapisz**).
Nad kolumnami jest pas logotypów partnerów: wzorzec synchronizowany „Logotypy partnerów” (strona używa też Twojego
wzorca synchronizowanego o tej nazwie, zrobionego ręcznie), pod nimi linia formalna:
„© rok nazwa · NIP Okręgu · REGON Okręgu · KRS” (z Ustawień okręgu).
**Nagłówek, stopka i menu na telefonie zmienione w edytorze witryny** zostają w Twojej wersji — WordPress nie podmienia
ich przy aktualizacji motywu. Nowy wygląd (np. z 0.12.0: pasek wyszukiwania, ciemny panel menu) dostaniesz przez
Wygląd → Edytor → **Wzorce** → Części szablonu → **Nagłówek** / **Stopka** / **Menu mobilne** → ⋮ →
**Wyczyść dostosowania** (to usuwa Twoje zmiany w tej części).

## 11. Deklaracja dostępności — coroczny przegląd
Ustawa o dostępności cyfrowej wymaga aktualnej deklaracji. **Do 31 marca każdego roku**:
1. Przejrzyj stronę, zwłaszcza to, co doszło w ciągu roku: nowe dokumenty PDF, zdjęcia z tekstem, wklejone mapy i filmy,
   tabele (lista kontrolna w [`redakcja.md`](redakcja.md)).
2. W treści deklaracji popraw opis niedostępnych elementów, jeśli się zmienił.
3. Uzupełnij „Data ostatniego przeglądu deklaracji” (tekst **i** `datetime`, zob. rozdział 7) → **Zaktualizuj**.
4. Sprawdź stronę walidatorem deklaracji (deklaracja-dostepnosci.info/walidator).

Osoba do kontaktu w deklaracji to funkcja z Ustawień okręgu (domyślnie Sekretarz / Sekretarka) — zmiana osoby = zmiana
w Ustawieniach, nie w treści. Wpisz przypomnienie w kalendarz okręgu.

## 12. Aktualizacje
**Teraz (wersje 0.9.x): ręcznie.** Gdy dostaniesz nowe paczki:
1. Zrób kopię zapasową (baza + pliki).
2. Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer → nowy `zhr-okreg-ustawienia-<wersja>.zip` → Zainstaluj.
   WordPress pokaże porównanie „Obecnie / Wysłano” → **Zastąp aktualny dodawanym**.
3. To samo dla motywu: Wygląd → Motywy → Dodaj motyw → Wyślij motyw na serwer → **Zastąp aktualny dodawanym**.
![Aktualizacja ręczna](img/32-aktualizacja-reczna.png)

**Od wersji 0.9.3: automatycznie.** Wtyczka sprawdza wydania w GitHub Releases projektu
(`https://github.com/niewesoly/zhr-okreg/releases`). Nowa wersja pojawia się w Kokpit → **Aktualizacje** jak zwykła
aktualizacja WordPressa (zrzut z próby lokalnej) — kliknij **Aktualizuj**. Zanim pojawi się pierwsze wydanie, strona po
prostu nie widzi aktualizacji (bez komunikatów). Inny adres manifestu może wpisać informatyk w `wp-config.php`:
`define( 'ZHR_OKREG_MANIFEST', 'https://…/manifest.json' );` (pusty tekst wyłącza sprawdzanie). Ręczna aktualizacja
(wyżej) działa nadal.
WordPress sprawdza aktualizacje sam **mniej więcej co 12 godzin** — nowa wersja może się pojawić dopiero następnego dnia.
Żeby sprawdzić od razu: Kokpit → **Aktualizacje** → **Sprawdź ponownie** (pyta GitHub o nowe wydanie motywu i wtyczki
od razu; jeśli klikniesz drugi raz w ciągu minuty, WordPress poczeka z ponownym sprawdzeniem do upływu minuty).
![Aktualizacje w kokpicie](img/31-aktualizacje.png)

Aktualizacja (ręczna i automatyczna) **nie zmienia** Twoich ustawień okręgu, treści stron, logo, szablonów zmienionych
w edytorze witryny ani wzorców synchronizowanych. Wtyczka zostaje włączona. Po aktualizacji obejrzyj stronę główną
i stronę Kontakt.

## 13. Czego nie robić
- Nie wpisuj danych okręgu (telefon, adres, KRS) w treść stron ani w szablony — tylko w Ustawienia okręgu.
- Nie wgrywaj zdjęć dzieci bez zgód; nie używaj grafik z tekstem w obrazku (niedostępne dla czytników ekranu).
- Nie zmieniaj kolorów pojedynczych bloków — wybierz wariant stylu (kontrast jest sprawdzony tylko dla wariantów).
- Nie wyłączaj wtyczki „ZHR Okręg – ustawienia” — bez niej znikną dane okręgu ze stopki i stron. Usunięcie wtyczki kasuje
  też pobrane kopie (lista jednostek z e-mailami, wydarzenia, tabele z arkuszy); Ustawienia okręgu zostają w bazie.
- Nie odznaczaj pola „Cloudflare” w Ustawieniach okręgu.
- Nie wklejaj kodu `<iframe>` z Kalendarza Google ani map — używaj bloku „Kalendarz Google (po kliknięciu)” i linków.
- Nie publikuj w Google arkusza z danymi prywatnymi ani „tajnego adresu iCal”.
- Nie instaluj innych motywów potomnych ani wtyczek „page builder” — motyw jest blokowy i ich nie potrzebuje.
- Nie edytuj plików motywu ani wtyczki na serwerze — aktualizacja je nadpisze.

## Konta dla redakcji
Osobom, które tylko piszą treści, załóż konto z rolą **Redaktor** (Użytkownicy → Dodaj nowego użytkownika). Redaktor nie
zmieni ustawień okręgu ani wyglądu, a w edytorze ma tylko bloki, które dobrze działają z motywem.
Co wolno redakcji i lista kontrolna przed publikacją: [`redakcja.md`](redakcja.md).
