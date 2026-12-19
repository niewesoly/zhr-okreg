<?php
/**
 * Title: Kontakt: napisz lub zadzwoń + z czym do kogo
 * Slug: zhr-okreg/kontakt
 * Categories: zhr-okreg
 * Keywords: kontakt, e-mail, telefon, funkcje
 * Viewport Width: 1440
 * Description: Dwie kolumny: szybki kontakt i dane organizacji (z Ustawień okręgu, z przyciskami Kopiuj) oraz lista „W jakiej sprawie piszesz?” z funkcjami i adresami funkcyjnymi z Ustawień okręgu. Wiersz bez uzupełnionej funkcji się nie pokazuje.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:columns {"align":"wide","className":"zo-kontakt","templateLock":"contentOnly"} -->
<div class="wp-block-columns alignwide zo-kontakt"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"className":"zo-bar"} -->
<h2 class="wp-block-heading zo-bar"><?php esc_html_e( 'Napisz lub zadzwoń', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:buttons {"className":"zo-kontakt__przyciski"} -->
<div class="wp-block-buttons zo-kontakt__przyciski"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"telefon_url"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#"><?php esc_html_e( 'Zadzwoń', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"email_url"}}}}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#"><?php esc_html_e( 'Napisz e-mail', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- wp:list {"className":"zo-kontakt__lista"} -->
<ul class="wp-block-list zo-kontakt__lista"><!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "telefon_link"}}}}} -->
<li>[telefon]</li>
<!-- /wp:list-item -->
<!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "email_link"}}}}} -->
<li>[e-mail]</li>
<!-- /wp:list-item -->
<!-- wp:list-item {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "adres"}}}}} -->
<li>[adres]</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:group {"tagName":"section","anchor":"dane","className":"zo-dane","layout":{"type":"default"}} -->
<section id="dane" class="wp-block-group zo-dane"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Dane organizacji', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "nazwa_pelna"}}}}} -->
<p>[pełna nazwa]</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "adres"}}}}} -->
<p>[adres]</p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"zo-dl__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dl__w"><!-- wp:paragraph {"className":"zo-dl__dt"} -->
<p class="zo-dl__dt"><?php esc_html_e( 'NIP', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"zo-kopiuj","layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group zo-kopiuj"><!-- wp:paragraph {"className":"zo-kopiuj__wartosc zo-dane__nr","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "nip"}}}}} -->
<p class="zo-kopiuj__wartosc zo-dane__nr">[NIP]</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"tagName":"button","className":"is-style-outline zo-kopiuj__przycisk"} -->
<div class="wp-block-button is-style-outline zo-kopiuj__przycisk"><button type="button" class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Kopiuj', 'zhr-okreg' ); ?></button></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-dl__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dl__w"><!-- wp:paragraph {"className":"zo-dl__dt"} -->
<p class="zo-dl__dt"><?php esc_html_e( 'REGON', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"zo-kopiuj","layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group zo-kopiuj"><!-- wp:paragraph {"className":"zo-kopiuj__wartosc zo-dane__nr","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "regon"}}}}} -->
<p class="zo-kopiuj__wartosc zo-dane__nr">[REGON]</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"tagName":"button","className":"is-style-outline zo-kopiuj__przycisk"} -->
<div class="wp-block-button is-style-outline zo-kopiuj__przycisk"><button type="button" class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Kopiuj', 'zhr-okreg' ); ?></button></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-dl__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dl__w"><!-- wp:paragraph {"className":"zo-dl__dt"} -->
<p class="zo-dl__dt">KRS</p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"zo-kopiuj","layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group zo-kopiuj"><!-- wp:paragraph {"className":"zo-kopiuj__wartosc zo-dane__nr","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "krs"}}}}} -->
<p class="zo-kopiuj__wartosc zo-dane__nr">[KRS]</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"tagName":"button","className":"is-style-outline zo-kopiuj__przycisk"} -->
<div class="wp-block-button is-style-outline zo-kopiuj__przycisk"><button type="button" class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Kopiuj', 'zhr-okreg' ); ?></button></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"zo-dl__opis","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "krs_opis"}}}}} -->
<p class="zo-dl__opis">[KRS – opis]</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></section>
<!-- /wp:group --></div>
<!-- /wp:column -->
<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"className":"zo-bar"} -->
<h2 class="wp-block-heading zo-bar"><?php esc_html_e( 'W jakiej sprawie piszesz?', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"zo-dokogo","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dokogo"><!-- wp:group {"className":"zo-dokogo__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dokogo__w"><!-- wp:paragraph {"className":"zo-dokogo__sprawa"} -->
<p class="zo-dokogo__sprawa"><?php esc_html_e( 'Zapisy dziecka, drużyna w okolicy', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( home_url( '/dolacz/' ) ); ?>"><?php esc_html_e( 'Jak dołączyć', 'zhr-okreg' ); ?></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-dokogo__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dokogo__w"><!-- wp:paragraph {"className":"zo-dokogo__sprawa"} -->
<p class="zo-dokogo__sprawa"><?php esc_html_e( 'Bezpieczeństwo dziecka, zgłoszenie krzywdy', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "ozk"}}}}} -->
<p>[Okręgowy Zespół Kryzysowy]</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Zespół Bezpieczny ZHR:', 'zhr-okreg' ); ?> <a href="mailto:bezpieczny@zhr.pl">bezpieczny@zhr.pl</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-dokogo__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dokogo__w"><!-- wp:paragraph {"className":"zo-dokogo__sprawa"} -->
<p class="zo-dokogo__sprawa"><?php esc_html_e( 'Faktura, płatności, składki, kody 1,5%', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"zo-dokogo__kto","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "rola_tytul", "rola": "skarbnik"}}}}} -->
<p class="zo-dokogo__kto">[funkcja]</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "rola_email_link", "rola": "skarbnik"}}}}} -->
<p>[e-mail funkcyjny]</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-dokogo__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dokogo__w"><!-- wp:paragraph {"className":"zo-dokogo__sprawa"} -->
<p class="zo-dokogo__sprawa"><?php esc_html_e( 'Sprawy do Zarządu Okręgu', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"zo-dokogo__kto","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "rola_tytul", "rola": "przewodniczacy"}}}}} -->
<p class="zo-dokogo__kto">[funkcja]</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "rola_email_link", "rola": "przewodniczacy"}}}}} -->
<p>[e-mail funkcyjny]</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-dokogo__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dokogo__w"><!-- wp:paragraph {"className":"zo-dokogo__sprawa"} -->
<p class="zo-dokogo__sprawa"><?php esc_html_e( 'Wszystkie inne sprawy', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "email_link"}}}}} -->
<p>[e-mail]</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->
