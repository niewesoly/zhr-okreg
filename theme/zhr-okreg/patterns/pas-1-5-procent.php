<?php
/**
 * Title: Pas 1,5% podatku (KRS, kopiuj, arkusz kodów)
 * Slug: zhr-okreg/pas-1-5-procent
 * Categories: zhr-okreg
 * Keywords: 1,5%, KRS, podatek
 * Viewport Width: 1440
 * Description: Pas oliwkowy z poziomicami: zachęta i przycisk, obok numer KRS z Ustawień okręgu (duży), przycisk Kopiuj i link do arkusza kodów jednostek.
 *
 * @package zhr-okreg
 */

$zhr_ref = function_exists( 'zhr_okreg_synchronizowany' ) ? zhr_okreg_synchronizowany( 'pas-1-5-procent' ) : 0;
if ( $zhr_ref ) { // The District has a synced pattern created from this pattern: insert a reference to it.
	echo '<!-- wp:block {"ref":' . (int) $zhr_ref . '} /-->';
	return;
}
?>
<!-- wp:group {"tagName":"section","align":"full","className":"is-style-pas-oliwka zo-sekcja zo-pit","templateLock":"contentOnly","layout":{"type":"constrained","contentSize":"var(--zo-szerokosc)"}} -->
<section class="wp-block-group alignfull is-style-pas-oliwka zo-sekcja zo-pit"><!-- wp:columns {"className":"zo-split"} -->
<div class="wp-block-columns zo-split"><!-- wp:column {"className":"zo-split__tekst"} -->
<div class="wp-block-column zo-split__tekst"><!-- wp:heading {"className":"zo-bar"} -->
<h2 class="wp-block-heading zo-bar"><?php esc_html_e( 'Przekaż 1,5% podatku', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( '1,5% przekazane ZHR z kodem jednostki z naszego okręgu wspiera harcerki i harcerzy z regionu.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-na-ciemnym"} -->
<div class="wp-block-button is-style-na-ciemnym"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/1-5procent/' ) ); ?>"><?php esc_html_e( 'Jak przekazać 1,5%', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->
<!-- wp:column {"className":"zo-krs"} -->
<div class="wp-block-column zo-krs"><!-- wp:paragraph {"className":"zo-eyebrow","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "krs_1procent_etykieta"}}}}} -->
<p class="zo-eyebrow">Numer KRS</p>
<!-- /wp:paragraph -->
<!-- wp:group {"className":"zo-kopiuj","layout":{"type":"flex","flexWrap":"wrap","verticalAlignment":"center"}} -->
<div class="wp-block-group zo-kopiuj"><!-- wp:paragraph {"className":"zo-kopiuj__wartosc zo-krs__num","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key": "krs_1procent"}}}}} -->
<p class="zo-kopiuj__wartosc zo-krs__num">0000057720</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"tagName":"button","className":"is-style-outline zo-kopiuj__przycisk"} -->
<div class="wp-block-button is-style-outline zo-kopiuj__przycisk"><button type="button" class="wp-block-button__link wp-element-button"><?php esc_html_e( 'Kopiuj', 'zhr-okreg' ); ?></button></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
<!-- wp:paragraph {"className":"zo-eyebrow zo-krs__cel"} -->
<p class="zo-eyebrow zo-krs__cel"><?php esc_html_e( 'Cel szczegółowy · kod drużyny, hufca albo szczepu', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"zo-arkusz"} -->
<div class="wp-block-buttons zo-arkusz"><!-- wp:button {"linkTarget":"_blank","rel":"noopener","className":"zo-arkusz-link","metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"arkusz_kody"}}}}} -->
<div class="wp-block-button zo-arkusz-link"><a class="wp-block-button__link wp-element-button" href="#" target="_blank" rel="noopener"><?php esc_html_e( 'Lista kodów jednostek', 'zhr-okreg' ); ?> <em><?php esc_html_e( 'Arkusz Google · otwiera się w nowej karcie', 'zhr-okreg' ); ?></em></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
