# Redakcja: co można zmieniać

- **Sekcje z wzorców są zablokowane układem** (`templateLock: contentOnly`): powitanie, Na skróty, Kim jesteśmy, Kalendarz,
  Jak dołączyć, pas 1,5%, karta „Do wpisania w PIT”, Kontakt, logotypy partnerów, „Kontakt – skrót”, trzy kroki.
  Redakcja zmienia w nich tylko teksty, linki i obrazy; kolejności, kolorów i odstępów nie da się przestawić.
  Administrator może odblokować sekcję (menu bloku → „Odblokuj”), jeśli naprawdę trzeba.
- **Wzorce synchronizowane** „Pas 1,5%”, „Logotypy partnerów”, „Kontakt – skrót” (tworzy je przycisk w Ustawieniach okręgu)
  zmienia się raz (Wygląd → Wzorce) i zmiana działa na całej stronie. Układ w środku też jest zablokowany.
- **Lista bloków dla Redaktora** (rola bez uprawnień administratora): akapit, nagłówek, lista, obraz, galeria, cytat,
  tabela, szczegóły (pytania i odpowiedzi), przyciski, separator, grupa, kolumny, okładka, plik, osadzenie, własny HTML,
  wzorce oraz bloki wtyczki (tabela z Arkusza, kalendarz, karty podstron, kontakty). Administrator ma wszystkie bloki.
- **Dane okręgu** (adres, telefony, e-maile funkcyjne, KRS, NIP, REGON, OZK, arkusze, kalendarz, funkcje) wpisuje się
  tylko w Ustawienia → Ustawienia okręgu — w treści stron pojawiają się same.

## Lista kontrolna przed publikacją strony
- **Jeden H1** — tytuł strony (wstawia go szablon). W treści zaczynaj od **H2**, potem H3 — po kolei, bez przeskakiwania poziomów.
- **Linki zawsze z tekstem**, który mówi, dokąd prowadzą (nie „kliknij tutaj”, nie sam obrazek/ikona bez opisu).
  Link do innej strony w nowej karcie: dopisz „(otwiera się w nowej karcie)”.
- **Kalendarz Google** wstawiaj blokiem „Kalendarz Google (po kliknięciu)”, nie wklejonym kodem `<iframe>` — blok ładuje
  kalendarz dopiero po kliknięciu (bez plików cookies Google wcześniej) i ma tytuł dla czytników ekranu.
- **Każdy inny `<iframe>`** (mapa, dokument, film) musi mieć atrybut `title` z opisem treści; lepiej dać link „Otwórz w …”.
- **Tabele** wstawiaj blokiem „Tabela”: pierwszy wiersz jako nagłówek (ustawienie bloku „Sekcja nagłówka”), podpis pod tabelą.
  Bez pustych kolumn „dla odstępu” i bez tabel do układania tekstu. Szeroka tabela na telefonie przewija się w ramce.
- **Bez tekstów z szablonów**: „Lorem ipsum”, przykładowe pytania i odpowiedzi, „[DO UZUPEŁNIENIA]” — usuń albo uzupełnij przed publikacją.
- **Obrazy**: tekst alternatywny opisuje treść obrazu (ozdobne — pusty); bez tekstu w obrazku (plakaty, grafiki z kwotami).
- **Dokumenty PDF**: z nagłówkami i tekstem (nie skan); w linku podaj format i rozmiar, np. „Regulamin (PDF, 200 KB)”.
