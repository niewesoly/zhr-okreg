<?php
/**
 * Title: Strona: Polityka prywatności
 * Slug: zhr-okreg/strona-polityka-prywatnosci
 * Categories: zhr-okreg-strony
 * Keywords: polityka prywatności, RODO, cookies
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1440
 * Description: Administrator danych i KRS z Ustawień okręgu; sekcje do sprawdzenia przez osobę od RODO, luki jako [DO UZUPEŁNIENIA]. Szablon: Dokument.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Ta strona opisuje, jakie dane zbiera ta strona internetowa, po co, komu je przekazujemy i jakie prawa mają osoby, których dane dotyczą.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( 'Polityka dotyczy tylko tej strony internetowej. Dane członków ZHR (np. przy zapisie do drużyny) opisuje <a href="https://zhr.pl/rodo/">Informacja o przetwarzaniu danych osobowych ZHR (zhr.pl)</a>.', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Kto jest administratorem danych', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Administratorem danych jest:', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"zo-administrator","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "administrator"}}}}} -->
<p class="zo-administrator">[administrator danych]</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "krs_opis"}}}}} -->
<p>[KRS – opis]</p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Kontakt w sprawie danych osobowych', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "email_link"}}}}} -->
<li>[e-mail]</li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php echo wp_kses_post( __( 'Inspektor ochrony danych ZHR: <a href="mailto:iod@zhr.pl">iod@zhr.pl</a> [DO POTWIERDZENIA: czy inspektor ZHR obejmuje także stronę okręgu]', 'zhr-okreg' ) ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "adres"}}}}} -->
<li>[adres]</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Jakie dane zbieramy i po co', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Wiadomości e-mail i telefony', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( 'Na stronie nie ma formularza kontaktowego. Do okręgu można napisać e-mail lub zadzwonić – adresy i telefony są na stronie <a href="/kontakt/">Kontakt</a>. Gdy ktoś do nas pisze lub dzwoni, otrzymujemy jego adres e-mail albo numer telefonu, podpis i treść wiadomości. Używamy ich tylko po to, żeby odpowiedzieć i załatwić sprawę.', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( 'Podstawa prawna: [DO POTWIERDZENIA przez osobę od RODO: art. 6 ust. 1 lit. f RODO – prawnie uzasadniony interes, czyli odpowiedź na wiadomość].', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Jak długo: [DO UZUPEŁNIENIA: okres przechowywania korespondencji].', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Pocztę obsługuje: [DO UZUPEŁNIENIA: dostawca poczty].', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Formularze Google', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Niektóre sprawy zgłasza się przez Formularze Google, do których prowadzą linki z tej strony. Dane wpisane w formularz trafiają do Google i do osób w okręgu, które ten formularz prowadzą. Sama strona tych danych nie zbiera. Każdy formularz ma na początku informację, kto jest administratorem danych, po co je zbiera i jak długo przechowuje. [DO POTWIERDZENIA]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Lista gromad i drużyn (Spis jednostek ZHR)', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( 'Na stronie „Gromady i drużyny” pokazujemy jednostki ZHR z naszego obszaru. Dane pochodzą z publicznego <a href="https://spis-jednostek.zhr.pl/">Spisu jednostek ZHR</a>: nazwa jednostki, jednostka nadrzędna, adres e-mail kontaktowy i linki do strony i profili jednostki – tak, jak jednostka podała je w spisie do publicznego wglądu. Adres e-mail bywa adresem osoby prowadzącej jednostkę (np. imię i nazwisko w adresie). Używamy tych danych tylko po to, żeby rodzice i kandydaci mogli skontaktować się z jednostką.', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( 'Podstawa prawna: [DO POTWIERDZENIA przez osobę od RODO: art. 6 ust. 1 lit. f RODO – prawnie uzasadniony interes, czyli informowanie o jednostkach ZHR i umożliwienie kontaktu z nimi].', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Aktualność i usuwanie: strona pobiera dane ze spisu automatycznie, raz na dobę. Zmiana albo usunięcie danych w spisie zmienia je na tej stronie przy najbliższym pobraniu (zwykle w ciągu doby), a dane jednostki, której nie ma już w spisie lub na naszym obszarze, są usuwane. Gdy spis jest niedostępny, pokazujemy ostatnie pobrane dane najwyżej przez 30 dni.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Poprawienie danych: dane zmienia się w Spisie jednostek ZHR (robi to drużynowy albo komenda jednostki). W sprawie tych danych na tej stronie można też napisać do nas – adres jest wyżej.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Konta redakcji strony', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Strona ma konta dla osób, które ją redagują. Konto zakłada administrator strony – nie ma publicznej rejestracji. Przy koncie przechowujemy login, adres e-mail, nazwę wyświetlaną i hasło w postaci zaszyfrowanej. Te dane służą tylko do logowania i do przywracania hasła.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Dzienniki serwera', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( '[DO POTWIERDZENIA u firmy hostingowej: czy serwer zapisuje adresy IP, datę i adres odwiedzonej strony oraz jak długo przechowuje te dzienniki.]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Pliki cookies', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Zwykłe przeglądanie strony nie zapisuje plików cookies. Pliki cookies zapisują się tylko w sytuacjach z tabeli.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:table -->
<figure class="wp-block-table"><table><thead><tr><th scope="col">Nazwa</th><th scope="col">Kto zapisuje</th><th scope="col">Kiedy i po co</th></tr></thead><tbody><tr><td><code>wordpress_</code>, <code>wp-settings-</code></td><td>ta strona (WordPress)</td><td>tylko po zalogowaniu (redakcja): utrzymują zalogowanie i ustawienia panelu</td></tr><tr><td>pliki cookies Google</td><td>Google</td><td>tylko po kliknięciu „Pokaż kalendarz z Google” na stronie Kalendarz; zasady i czas określa Google</td></tr></tbody></table><figcaption class="wp-element-caption">Pliki cookies na tej stronie</figcaption></figure>
<!-- /wp:table -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Komu przekazujemy dane', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php echo wp_kses_post( __( '<strong>Firma hostingowa</strong> – przechowuje stronę i jej bazę danych: [DO UZUPEŁNIENIA: nazwa firmy hostingowej i kraj].', 'zhr-okreg' ) ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php echo wp_kses_post( __( '<strong>Google</strong> – Kalendarz Google (po kliknięciu) oraz Dysk, Arkusze i Formularze Google, do których prowadzą linki.', 'zhr-okreg' ) ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( '[DO UZUPEŁNIENIA: inne usługi, np. pośrednik ruchu (CDN), statystyki odwiedzin – albo usunąć ten punkt]', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Strona nie używa narzędzi reklamowych. Czcionki są zapisane na naszym serwerze – strona nie pobiera ich z zewnątrz.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Prawa osób, których dane dotyczą', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Każda osoba, której dane przetwarzamy, może:', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( 'dostać informację, jakie jej dane mamy, i ich kopię,', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'poprawić nieprawidłowe dane,', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'zażądać usunięcia danych albo ograniczenia ich przetwarzania,', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'sprzeciwić się przetwarzaniu danych,', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'przenieść dane do innego administratora, gdy przetwarzamy je na podstawie zgody lub umowy,', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php echo wp_kses_post( __( 'złożyć skargę do <a href="https://uodo.gov.pl/">Prezesa Urzędu Ochrony Danych Osobowych (uodo.gov.pl)</a>.', 'zhr-okreg' ) ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Żeby skorzystać z tych praw, wystarczy napisać na adres z sekcji „Kontakt w sprawie danych osobowych”.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Zmiany polityki', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Politykę aktualizujemy, gdy na stronie zmienia się coś, co dotyczy danych – np. nowa usługa, osadzenie albo formularz.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:html -->
<p>Stan na: <time datetime="2000-01-01">[DO UZUPEŁNIENIA: data publikacji; popraw też datetime w kodzie bloku]</time></p>
<!-- /wp:html -->
