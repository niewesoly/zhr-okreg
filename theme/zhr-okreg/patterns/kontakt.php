<?php
/**
 * Title: Kontakt: napisz lub zadzwoń + z czym do kogo
 * Slug: zhr-okreg/kontakt
 * Categories: zhr-okreg
 * Keywords: kontakt, e-mail, telefon, funkcje
 * Viewport Width: 1440
 * Description: Dwie kolumny: szybki kontakt i dane organizacji (z Ustawień okręgu, z przyciskami Kopiuj) oraz tabela „W jakiej sprawie piszesz?” z funkcji w Ustawieniach okręgu (blok „Kontakty do spraw”).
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
<div class="wp-block-buttons zo-kontakt__przyciski"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"telefon_url"}},"text":{"source":"zhr-okreg/ustawienia","args":{"key":"telefon_przycisk"}}}}} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#"><?php esc_html_e( 'Zadzwoń', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline","metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"email_url"}},"text":{"source":"zhr-okreg/ustawienia","args":{"key":"email_przycisk"}}}}} -->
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
<p class="zo-dl__dt"><?php esc_html_e( 'NIP Okręgu', 'zhr-okreg' ); ?></p>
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
<p class="zo-dl__dt"><?php esc_html_e( 'REGON Okręgu', 'zhr-okreg' ); ?></p>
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
<!-- wp:zhr-okreg/kontakty /--></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->
