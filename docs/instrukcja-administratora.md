# ZHR Okręg — instrukcja dla administratora strony okręgu

Instrukcja jest dla osoby, która prowadzi stronę okręgu w WordPressie i nie jest programistą. Zrzuty pochodzą z fikcyjnego
„Okręgu Przykładowego” (dane nie są prawdziwe). Potrzebujesz konta **Administrator** w WordPressie 7.2 lub nowszym.

## 1. Co dostajesz
- **Motyw „ZHR Okręg”** (`zhr-okreg-<wersja>.zip`) — wygląd strony.
- **Wtyczkę „ZHR Okręg – ustawienia”** (`zhr-okreg-ustawienia-<wersja>.zip`) — dane okręgu w jednym miejscu, gotowe strony,
  tabele z Arkusza Google i kalendarz. Dane trzymamy we wtyczce, żeby nie zginęły przy zmianie albo aktualizacji motywu.
- Plik `SHA256SUMS` — sumy kontrolne paczek (opcjonalnie: porównaj je z sumą pobranego pliku).

Zanim zaczniesz na działającej stronie: **zrób kopię zapasową** (baza + pliki) u swojego dostawcy hostingu.

## 2. Instalacja (ok. 5 minut)
1. **Wtyczka najpierw.** Kokpit → Wtyczki → Dodaj wtyczkę → **Wyślij wtyczkę na serwer** → wybierz plik
   `zhr-okreg-ustawienia-<wersja>.zip` → **Zainstaluj** → **Włącz wtyczkę**.
   ![Wysyłanie wtyczki](img/01-wtyczka-wyslij.png)
   ![Wtyczka zainstalowana](img/02-wtyczka-zainstalowana.png)
2. **Motyw.** Wygląd → Motywy → Dodaj motyw → **Wyślij motyw na serwer** → plik `zhr-okreg-<wersja>.zip` → **Zainstaluj** →
   **Włącz**.
   ![Wysyłanie motywu](img/04-motyw-wyslij.png)
   ![Motyw włączony](img/06-motyw-wlaczony.png)

## 3. Ustawienia okręgu (krok po kroku)
Ustawienia → **Ustawienia okręgu**. Na górze jest **lista kontrolna** — pokazuje, czego jeszcze brakuje.
![Ustawienia okręgu — pusty formularz](img/07-ustawienia-puste.png)

1. **Pełna nazwa** — np. „Związek Harcerstwa Rzeczypospolitej – Okręg …”.
2. **Adres biura, telefon, e-mail** — tylko **funkcyjne** (biuro, sekretariat), nigdy prywatne.
3. **NIP, REGON.** **KRS okręgu** wpisz tylko, jeśli okręg ma własny wpis w KRS — puste pole = strona poda KRS ZHR
   (0000057720) i opis „terenowa jednostka organizacyjna ZHR”. Zaznacz **osobowość prawną** i **status OPP** tylko, gdy okręg
   je ma (od tego zależy administrator danych w polityce prywatności i numer KRS do 1,5%).
4. **Okręgowy Zespół Kryzysowy** — e-mail (wymagany przez Standardy Ochrony Małoletnich ZHR), opcjonalnie telefon.
5. **Arkusze Google i kalendarz** — zob. rozdział 8.
6. **Logo na ciemne tło** (stopka) i **kontur regionu** (ozdoba w pasie „Kim jesteśmy” i w stopce) — najpierw wgraj obrazy
   w Media. Kontur: PNG z przezroczystym tłem, sam kształt regionu, bez napisów.
7. **Funkcje i kontakty** — wybierz funkcję i **formę tytułu dla osoby** (np. Przewodnicząca / Przewodniczący), wpisz
   e-mail funkcyjny i, jeśli trzeba, telefon. W kolumnie **„W jakich sprawach”** napisz, z czym pisać do tej osoby —
   z tych wierszy powstaje tabela „W jakiej sprawie piszesz?” na stronie Kontakt.
8. **Zapisz ustawienia okręgu.**
![Ustawienia okręgu — wypełnione](img/08-ustawienia-wypelnione.png)

Dane z tego ekranu pokazują się same: w stopce, na stronie Kontakt, w polityce prywatności, deklaracji dostępności, pasie 1,5%.
Puste pole = element znika ze strony (zalogowany administrator widzi w tym miejscu podpowiedź „Uzupełnij w Ustawieniach okręgu”).

## 4. Logo i nazwa
- **Nazwa okręgu:** Ustawienia → Ogólne → „Nazwa witryny” (np. „Okręg Przykładowy”).
- **Logo w nagłówku:** Wygląd → Edytor → Szablony → dowolny szablon → kliknij logo w nagłówku → **Wybierz logo**.
  Logo okręgu wgrywa okręg — motyw nie zawiera znaków ZHR. Zasady używania znaku ustala ZHR.

## 5. Wariant kolorystyczny
Wygląd → Edytor → **Style** → **Przeglądaj style** → wybierz „Las” (domyślny), „Jezioro”, „Wrzos” albo „Ognisko” → **Zapisz**.
Zmienia się tylko kolor akcentu i pasów; kroje pisma, układ i odstępy są wspólne dla wszystkich okręgów. Każdy wariant ma
sprawdzony kontrast (dostępność).
![Style](img/13-warianty-stylu.png)

## 6. Strony startowe
W Ustawieniach okręgu kliknij **Utwórz brakujące strony (szkice)**. Powstaną szkice: Strona główna, Jak dołączyć, Gromady
i drużyny, Kalendarz, Dla rodziców, Składki, Bezpieczeństwo dzieci, Dla instruktorów, Dokumenty, 1,5% podatku, Kontakt,
Polityka prywatności, Deklaracja dostępności — oraz wzorce synchronizowane „Pas 1,5%”, „Logotypy partnerów”, „Kontakt – skrót”,
a jeśli strona nie ma jeszcze własnego menu — **menu główne** z tymi stronami (Dla rodziców, Kalendarz, Dla instruktorów, 1,5% podatku, Kontakt).
Przycisk **niczego nie nadpisuje**: strona o tym samym adresie zostaje bez zmian. Można go kliknąć ponownie.
![Strony startowe utworzone](img/09-strony-startowe-utworzone.png)
![Lista szkiców](img/10-strony-szkice.png)

**Strona główna:** Ustawienia → Czytanie → „Strona główna wyświetla: Stronę statyczną” → Strona główna: „Strona główna” → Zapisz.
![Ustawienia czytania](img/12-czytanie-strona-glowna.png)

## 7. Uzupełnianie luk i publikacja
Otwórz każdy szkic (Strony → nazwa strony). Miejsca do uzupełnienia są oznaczone **[DO UZUPEŁNIENIA …]**
albo **[DO POTWIERDZENIA …]**. Popraw tekst, usuń nawiasy, kliknij **Opublikuj**.
![Edytor z lukami](img/11-edytor-luki.png)
- Sekcje strony głównej są **zablokowane układem** — zmieniasz teksty, linki i zdjęcia, nie da się przypadkiem rozsypać układu.
- Zdjęcia: tylko kadry **bez rozpoznawalnych osób** albo z potwierdzoną zgodą na wizerunek; poziome, min. 2400 px; bez napisów
  na zdjęciu. Bez zdjęcia sekcja pokazuje oliwkowe tło z poziomicami — to pełnoprawny wygląd.
- Daty w deklaracji dostępności i polityce prywatności: popraw też wartość `datetime` (menu bloku → „Edytuj jako HTML”).
![Strona główna](img/15-strona-glowna-1280.png)

## 8. Arkusze i kalendarz Google
- **Arkusz „Gromady i drużyny” i arkusz kodów 1,5%:** w Arkuszach Google → Udostępnij → „Każda osoba mająca link: przeglądający”
  (albo Plik → Udostępnij → **Opublikuj w internecie**). Skopiuj adres z paska przeglądarki i wklej w Ustawieniach okręgu.
  Strona pobiera tabelę co godzinę; gdy Google nie odpowiada, pokazuje ostatnią dobrą kopię z datą „Stan na”.
  Pierwszy wiersz z największą liczbą wypełnionych komórek to nagłówki tabeli. Nie wpisuj tam danych prywatnych (tylko adresy funkcyjne).
- **Kalendarz:** Kalendarz Google → Ustawienia kalendarza → „Udostępnij publicznie” → skopiuj **Adres publiczny tego kalendarza**
  → wklej w Ustawieniach okręgu. Kalendarz wczytuje się dopiero po kliknięciu „Pokaż kalendarz z Google” (bez plików cookies Google wcześniej).

## 9. Menu
Wygląd → Edytor → **Nawigacja**. Najwyżej ok. 6 pozycji głównych (więcej się nie zmieści w jednym wierszu na komputerze);
resztę wstaw jako pozycje podrzędne. To samo menu działa na telefonie.
![Menu](img/14-menu.png)

## 10. Deklaracja dostępności — coroczny przegląd
Ustawa o dostępności cyfrowej wymaga aktualnej deklaracji. **Do 31 marca każdego roku**: przejrzyj stronę (zwłaszcza nowe
dokumenty PDF i zdjęcia z tekstem), uzupełnij „Data ostatniego przeglądu deklaracji”, opublikuj. Po publikacji sprawdź stronę
walidatorem deklaracji (deklaracja-dostepnosci.info/walidator). Osoba do kontaktu w deklaracji to funkcja z Ustawień okręgu
(domyślnie Sekretarz / Sekretarka) — zmiana osoby = zmiana w Ustawieniach, nie w treści.

## 11. Aktualizacje
Nowe wersje pojawiają się w Kokpit → Aktualizacje jak zwykłe aktualizacje WordPressa (motyw i wtyczka sprawdzają manifest
wydań). Przed aktualizacją zrób kopię zapasową. Aktualizacja **nie zmienia** Twoich ustawień, treści stron, szablonów
zmienionych w edytorze witryny ani wzorców synchronizowanych.

## 12. Czego nie robić
- Nie wpisuj danych okręgu (telefon, adres, KRS) w treść stron ani w szablony — tylko w Ustawienia okręgu.
- Nie wgrywaj zdjęć dzieci bez zgód; nie używaj grafik z tekstem w obrazku (niedostępne dla czytników ekranu).
- Nie zmieniaj kolorów pojedynczych bloków — wybierz wariant stylu (kontrast jest sprawdzony tylko dla wariantów).
- Nie wyłączaj wtyczki „ZHR Okręg – ustawienia” — bez niej znikną dane okręgu ze stopki i stron.
- Nie instaluj innych motywów potomnych ani wtyczek „page builder” — motyw jest blokowy i ich nie potrzebuje.
