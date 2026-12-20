<?php
/**
 * Title: Strona główna – powitanie ze zdjęciem
 * Slug: zhr-okreg/hero
 * Categories: zhr-okreg
 * Keywords: hero, powitanie, okładka
 * Viewport Width: 1440
 * Description: Zdjęcie wybiera redakcja (bez rozpoznawalnych osób). Bez zdjęcia: oliwkowe tło z poziomicami. Nakładka zapewnia kontrast tekstu.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:cover {"dimRatio":80,"templateLock":"contentOnly","overlayColor":"olive","isUserOverlayColor":true,"contentPosition":"bottom left","align":"full","className":"zo-hero","layout":{"type":"constrained","contentSize":"var(--zo-szerokosc)"}} -->
<div class="wp-block-cover alignfull has-custom-content-position is-position-bottom-left zo-hero"><span aria-hidden="true" class="wp-block-cover__background has-olive-background-color has-background-dim-80 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"className":"zo-eyebrow","metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key":"nazwa_zhr"}}}}} -->
<p class="zo-eyebrow">Związek Harcerstwa Rzeczypospolitej · nazwa okręgu</p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1,"className":"zo-hero__h1"} -->
<h1 class="wp-block-heading zo-hero__h1"><?php esc_html_e( 'Harcerstwo ZHR w Twojej okolicy', 'zhr-okreg' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"zo-lead"} -->
<p class="zo-lead"><?php esc_html_e( 'Gromady i drużyny dla dziewcząt i chłopców od 7 lat. Zbiórki zwykle raz w tygodniu, w wakacje obozy.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-na-ciemnym"} -->
<div class="wp-block-button is-style-na-ciemnym"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/dolacz/' ) ); ?>"><?php esc_html_e( 'Jak dołączyć', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/kalendarz/' ) ); ?>"><?php esc_html_e( 'Kalendarz okręgu', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- wp:paragraph {"className":"zo-credit"} -->
<p class="zo-credit"><?php esc_html_e( 'fot. [autor zdjęcia]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover -->
