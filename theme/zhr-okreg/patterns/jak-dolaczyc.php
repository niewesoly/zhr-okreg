<?php
/**
 * Title: Jak dołączyć (3 kroki + zdjęcie)
 * Slug: zhr-okreg/jak-dolaczyc
 * Categories: zhr-okreg
 * Keywords: dołącz, kroki, zdjęcie
 * Viewport Width: 1440
 * Description: Dwie kolumny: kroki i zdjęcie wybrane przez redakcję (bez rozpoznawalnych osób). Bez zdjęcia: oliwka z poziomicami.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:group {"tagName":"section","align":"full","className":"zo-sekcja","templateLock":"contentOnly","layout":{"type":"constrained","contentSize":"75rem"}} -->
<section class="wp-block-group alignfull zo-sekcja"><!-- wp:columns {"className":"zo-split zo-split--odwroc"} -->
<div class="wp-block-columns zo-split zo-split--odwroc"><!-- wp:column {"className":"zo-foto zo-foto--45"} -->
<div class="wp-block-column zo-foto zo-foto--45"><!-- wp:image {"sizeSlug":"large","className":"zo-foto__img"} -->
<figure class="wp-block-image size-large zo-foto__img"><img alt=""/><figcaption class="wp-element-caption"><?php esc_html_e( 'fot. [autor zdjęcia]', 'zhr-okreg' ); ?></figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->
<!-- wp:column {"className":"zo-split__tekst"} -->
<div class="wp-block-column zo-split__tekst"><!-- wp:heading {"className":"zo-bar"} -->
<h2 class="wp-block-heading zo-bar"><?php esc_html_e( 'Jak dołączyć', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"zo-kroki","layout":{"type":"default"}} -->
<div class="wp-block-group zo-kroki"><!-- wp:group {"className":"zo-krok","layout":{"type":"default"}} -->
<div class="wp-block-group zo-krok"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Znajdź drużynę blisko domu', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'W tabeli „Gromady i drużyny” wybierz miejscowość. Przy każdej jednostce jest kontakt.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-krok","layout":{"type":"default"}} -->
<div class="wp-block-group zo-krok"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Napisz lub zadzwoń do drużynowej albo drużynowego', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Jeśli przy jednostce nie ma kontaktu, napisz do okręgu – wskażemy najbliższą gromadę albo drużynę.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-krok","layout":{"type":"default"}} -->
<div class="wp-block-group zo-krok"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Przyjdź na zbiórkę', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Pierwsza zbiórka jest otwarta. Dla osoby poniżej 16 lat rodzic podpisuje pisemną zgodę.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:buttons {"className":"zo-po-krokach"} -->
<div class="wp-block-buttons zo-po-krokach"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/dolacz/' ) ); ?>"><?php esc_html_e( 'Wszystko o dołączaniu', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/jednostki/' ) ); ?>"><?php esc_html_e( 'Gromady i drużyny', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
