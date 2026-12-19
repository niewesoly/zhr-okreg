<?php
/**
 * Title: Karta „Do wpisania w PIT”
 * Slug: zhr-okreg/karta-pit
 * Categories: zhr-okreg
 * Keywords: 1,5%, PIT, KRS
 * Viewport Width: 1440
 * Description: Mocna karta bez wzoru: numer KRS z Ustawień okręgu z przyciskiem Kopiuj, cel szczegółowy z linkiem do arkusza kodów, termin.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:group {"tagName":"section","className":"zo-karta-pit","templateLock":"contentOnly","layout":{"type":"default"}} -->
<section class="wp-block-group zo-karta-pit"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Do wpisania w PIT', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"zo-dl__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dl__w"><!-- wp:paragraph {"className":"zo-dl__dt","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "krs_1procent_etykieta"}}}}} -->
<p class="zo-dl__dt">Numer KRS</p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"zo-kopiuj","layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group zo-kopiuj"><!-- wp:paragraph {"className":"zo-kopiuj__wartosc zo-karta-pit__krs","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "krs_1procent"}}}}} -->
<p class="zo-kopiuj__wartosc zo-karta-pit__krs">0000057720</p>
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
<p class="zo-dl__dt"><?php esc_html_e( 'Cel szczegółowy', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Kod jednostki – drużyny, hufca albo szczepu. Kody są w tabeli niżej i w arkuszu:', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"zo-arkusz"} -->
<div class="wp-block-buttons zo-arkusz"><!-- wp:button {"linkTarget":"_blank","rel":"noopener","className":"zo-arkusz-link","metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"arkusz_kody"}}}}} -->
<div class="wp-block-button zo-arkusz-link"><a class="wp-block-button__link wp-element-button" href="#" target="_blank" rel="noopener"><?php esc_html_e( 'Lista kodów jednostek', 'zhr-okreg' ); ?> <em><?php esc_html_e( 'Arkusz Google · otwiera się w nowej karcie', 'zhr-okreg' ); ?></em></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-dl__w","layout":{"type":"default"}} -->
<div class="wp-block-group zo-dl__w"><!-- wp:paragraph {"className":"zo-dl__dt"} -->
<p class="zo-dl__dt"><?php esc_html_e( 'Termin', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'od 15 lutego do 30 kwietnia', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
