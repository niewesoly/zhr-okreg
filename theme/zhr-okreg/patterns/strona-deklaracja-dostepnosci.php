<?php
/**
 * Title: Strona: Deklaracja dostępności
 * Slug: zhr-okreg/strona-deklaracja-dostepnosci
 * Categories: zhr-okreg-strony
 * Keywords: deklaracja dostępności, a11y
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1440
 * Description: Wzór z ustawy z identyfikatorami a11y-*: podmiot, adres strony i osoba do kontaktu (funkcja z formą ż/m) z Ustawień okręgu, daty w <time>, luki jako [DO UZUPEŁNIENIA]. Szablon: Dokument.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:group {"anchor":"a11y-wstep","tagName":"section","layout":{"type":"default"}} -->
<section id="a11y-wstep" class="wp-block-group"><!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "deklaracja_wstep"}}}}} -->
<p>[wstęp]</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "deklaracja_url"}}}}} -->
<p>[adres strony]</p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->
<!-- wp:html -->
<ul>
<li>Data publikacji strony internetowej: <time id="a11y-data-publikacja" datetime="2000-01-01">[DO UZUPEŁNIENIA: data pierwszej publikacji serwisu; popraw też datetime w kodzie bloku]</time></li>
<li>Data ostatniej istotnej aktualizacji: <time id="a11y-data-aktualizacja" datetime="2000-01-01">[DO UZUPEŁNIENIA: data ostatniej istotnej aktualizacji; popraw też datetime w kodzie bloku]</time></li>
</ul>
<!-- /wp:html -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Stan dostępności cyfrowej', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"anchor":"a11y-status"} -->
<p id="a11y-status"><?php esc_html_e( 'Ta strona internetowa jest częściowo zgodna z załącznikiem do ustawy o dostępności cyfrowej z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych i aplikacji mobilnych podmiotów publicznych z powodu niezgodności i wyłączeń wymienionych poniżej.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Niedostępne treści', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Niezgodność z załącznikiem', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( '[DO UZUPEŁNIENIA po samoocenie: np. dokumenty PDF bez struktury nagłówków, grafiki z tekstem, filmy bez napisów – albo usunąć, jeśli brak]', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Treści nieobjęte przepisami', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( 'Dokumenty opublikowane przed 23 września 2018 r. mogą nie być dostępne cyfrowo (art. 3 ust. 2 pkt 3 ustawy). Jeśli któryś z nich jest Ci potrzebny, napisz, o który dokument chodzi.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Treści, których nie wytworzył okręg, np. materiały władz ZHR i serwisy zewnętrzne, do których prowadzą linki (art. 3 ust. 2 pkt 5 lit. a ustawy).', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Przygotowanie deklaracji dostępności', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:html -->
<ul>
<li>Data sporządzenia deklaracji: <time id="a11y-data-sporzadzenie" datetime="2000-01-01">[DO UZUPEŁNIENIA; popraw też datetime w kodzie bloku]</time></li>
<li>Data ostatniego przeglądu deklaracji: <time id="a11y-data-przeglad" datetime="2000-01-01">[DO UZUPEŁNIENIA; popraw też datetime w kodzie bloku]</time></li>
</ul>
<!-- /wp:html -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Deklarację sporządziliśmy na podstawie samooceny. [DO UZUPEŁNIENIA: czym sprawdzono stronę, np. test automatyczny axe-core, obsługa klawiaturą, powiększenie tekstu, widok na telefonie]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Udogodnienia, ograniczenia i inne informacje', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( 'Strona działa bez myszy. Pierwszy klawisz Tab pokazuje link „Przejdź do treści”.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Przyciski i pozycje menu mają co najmniej 44 piksele.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'Błędy z listy „Niezgodność z załącznikiem” planujemy usunąć do [DO UZUPEŁNIENIA: termin].', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Informacje zwrotne i dane kontaktowe', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Wszystkie problemy z dostępnością cyfrową tej strony internetowej możesz zgłosić mejlowo lub telefonicznie.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "deklaracja_kontakt", "rola": "sekretarz"}}}}} -->
<p>[osoba do kontaktu]</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Każdy ma prawo wystąpić z żądaniem zapewnienia dostępności cyfrowej tej strony internetowej lub jej elementów. Zgłaszając takie żądanie podaj:', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li><?php esc_html_e( 'swoje imię i nazwisko,', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'swoje dane kontaktowe (np. numer telefonu, e-mail),', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'dokładny adres strony internetowej, na której jest niedostępny cyfrowo element lub treść,', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><?php esc_html_e( 'opis na czym polega problem i jaki sposób jego rozwiązania byłby dla Ciebie najwygodniejszy.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Na Twoje zgłoszenie odpowiemy najszybciej jak to możliwe, nie później niż w ciągu 7 dni od jego otrzymania.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Jeżeli ten termin będzie dla nas zbyt krótki, poinformujemy Cię o tym. W tej informacji podamy nowy termin, do którego poprawimy zgłoszone przez Ciebie błędy lub przygotujemy informacje w alternatywny sposób. Ten nowy termin nie będzie dłuższy niż 2 miesiące.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Jeżeli nie będziemy w stanie zapewnić dostępności cyfrowej strony internetowej lub treści, wskazanej w Twoim żądaniu, zaproponujemy Ci dostęp do nich w alternatywny sposób.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:group {"anchor":"a11y-procedura","tagName":"section","layout":{"type":"default"}} -->
<section id="a11y-procedura" class="wp-block-group"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Obsługa wniosków i skarg związanych z dostępnością', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Jeżeli w odpowiedzi na Twój wniosek o zapewnienie dostępności cyfrowej odmówimy zapewnienia żądanej przez Ciebie dostępności cyfrowej, a Ty nie zgadzasz się z tą odmową, masz prawo złożyć skargę. Skargę masz prawo złożyć także, jeśli nie zgadzasz się na skorzystanie z alternatywnego sposobu dostępu, który zaproponowaliśmy Ci w odpowiedzi na Twój wniosek.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Skargę złóż listownie lub mailem. Osoba przyjmująca skargi:', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "rola_tytul", "rola": "przewodniczacy"}}}}} -->
<li>[funkcja]</li>
<!-- /wp:list-item -->
<!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "nazwa_pelna"}}}}} -->
<li>[nazwa]</li>
<!-- /wp:list-item -->
<!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "adres"}}}}} -->
<li>[adres]</li>
<!-- /wp:list-item -->
<!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "rola_email_link", "rola": "przewodniczacy"}}}}} -->
<li>[e-mail]</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( '<a href="https://www.gov.pl/web/gov/zloz-wniosek-o-zapewnienie-dostepnosci-cyfrowej-strony-internetowej-lub-aplikacji-mobilnej">Pomocne mogą być informacje, które można znaleźć na rządowym portalu gov.pl</a>.', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( 'Możesz także poinformować o tej sytuacji <a href="https://bip.brpo.gov.pl/">Rzecznika Praw Obywatelskich</a> i poprosić o interwencję w Twojej sprawie.', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Pozostałe informacje', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:group {"anchor":"a11y-architektura","tagName":"section","layout":{"type":"default"}} -->
<section id="a11y-architektura" class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Dostępność architektoniczna', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( '[DO UZUPEŁNIENIA po obejrzeniu budynku biura: wejście (schody, podjazd, szerokość drzwi), piętro i winda, toaleta dla osób z niepełnosprawnościami, parking, oznaczenia kontrastowe i brajlowskie, godziny, w których ktoś jest na miejscu.]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Do budynku i wszystkich jego pomieszczeń można wejść z psem asystującym i psem przewodnikiem. [DO POTWIERDZENIA]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->
<!-- wp:group {"anchor":"a11y-komunikacja","tagName":"section","layout":{"type":"default"}} -->
<section id="a11y-komunikacja" class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Dostępność komunikacyjno-informacyjna', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( '[DO WYBORU: Nie zapewniamy tłumacza polskiego języka migowego (PJM) online. / Tłumacza PJM online zapewniamy po wcześniejszym umówieniu.]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Możesz skontaktować się z nami mejlowo lub SMS-em na numer podany w sekcji „Informacje zwrotne i dane kontaktowe”.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->
