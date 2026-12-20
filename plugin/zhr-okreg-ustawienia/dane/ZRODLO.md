# Granice województw (`wojewodztwa.json`)

- **Źródło:** Państwowy Rejestr Granic (PRG), Główny Urząd Geodezji i Kartografii — usługa OGC API Features, kolekcja
  `GranicaWojewodztwa`: <https://ogcapi.geoportal.gov.pl/res/ims/maps/PRG/apiFeatures/collections/GranicaWojewodztwa/items?f=json&limit=20>
  (WGS84, długość/szerokość). Stan danych: pole `stan` w pliku.
- **Licencja:** „Dane PRG są dostępne bezpłatnie i do dowolnego wykorzystania” (geoportal.gov.pl, strona Państwowego
  Rejestru Granic). Podstawa rejestru: rozporządzenie Rady Ministrów z 16 lipca 2021 r. (Dz.U. 2021 poz. 1373).
  Źródło podajemy: „Państwowy Rejestr Granic, GUGiK”.
- **Przetworzenie:** uproszczenie Douglasa–Peuckera z tolerancją 0,003° (ok. 250 m), współrzędne zaokrąglone do 4 miejsc,
  prostokąt otaczający (`bbox`) każdego województwa. Klucze = kody TERYT; nazwy są w `inc/jednostki.php`.
  Sprawdzone 20.12.2026 na Spisie jednostek ZHR: przypisanie jednostek do województw takie samo jak na pełnych granicach.
- **Odtworzenie:** `python3 -I bin/granice-wojewodztw.py` (pobiera z GUGiK; ok. 13 MB, kilkadziesiąt sekund).
