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
<!-- wp:group {"tagName":"section","align":"full","className":"zo-sekcja","templateLock":"contentOnly","layout":{"type":"constrained","contentSize":"var(--zo-szerokosc)"}} -->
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
<!-- wp:list {"ordered":true,"className":"is-style-kroki"} -->
<ol class="wp-block-list is-style-kroki"><!-- wp:list-item -->
<li><strong><?php esc_html_e( 'Znajdź drużynę blisko domu', 'zhr-okreg' ); ?></strong> <?php esc_html_e( 'Na stronie „Gromady i drużyny” wpisz swoją miejscowość. Zobaczysz jednostki na miejscu albo najbliższe.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><strong><?php esc_html_e( 'Napisz lub zadzwoń do drużynowej albo drużynowego', 'zhr-okreg' ); ?></strong> <?php esc_html_e( 'Jeśli przy jednostce nie ma kontaktu, napisz do okręgu – wskażemy najbliższą gromadę albo drużynę.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><strong><?php esc_html_e( 'Przyjdź na zbiórkę', 'zhr-okreg' ); ?></strong> <?php esc_html_e( 'Pierwsza zbiórka jest otwarta. Dla osoby poniżej 16 lat rodzic podpisuje pisemną zgodę.', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ol>
<!-- /wp:list -->
<!-- wp:zhr-okreg/unit-map {"map":false,"field":true} /-->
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
