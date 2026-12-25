<?php
/**
 * Title: Kalendarz (tekst + zdjęcie)
 * Slug: zhr-okreg/kalendarz-sekcja
 * Categories: zhr-okreg
 * Keywords: kalendarz, wydarzenia
 * Viewport Width: 1440
 * Description: Pas jasny, dwie kolumny na szerokim ekranie: tekst z przyciskiem i zdjęcie (na telefonie bez zdjęcia).
 *
 * @package zhr-okreg
 */

?>
<!-- wp:group {"tagName":"section","align":"full","className":"is-style-pas-jasny zo-sekcja","templateLock":"contentOnly","layout":{"type":"constrained","contentSize":"var(--zo-szerokosc)"}} -->
<section class="wp-block-group alignfull is-style-pas-jasny zo-sekcja"><!-- wp:columns {"className":"zo-split"} -->
<div class="wp-block-columns zo-split"><!-- wp:column {"className":"zo-split__tekst"} -->
<div class="wp-block-column zo-split__tekst"><!-- wp:heading {"className":"zo-bar"} -->
<h2 class="wp-block-heading zo-bar"><?php esc_html_e( 'Kalendarz', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Biwaki, obozy, kursy i zbiórki okręgu i chorągwi są w jednym Kalendarzu Google.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:zhr-okreg/kalendarz {"ile":3,"tylkoLista":true} /-->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/kalendarz/' ) ); ?>"><?php esc_html_e( 'Kalendarz okręgu', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Wiadomości i zdjęcia publikujemy na profilach okręgu i chorągwi w mediach społecznościowych.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->
<!-- wp:column {"className":"zo-foto zo-foto--43 zo-tylko-szeroki"} -->
<div class="wp-block-column zo-foto zo-foto--43 zo-tylko-szeroki"><!-- wp:image {"sizeSlug":"large","className":"zo-foto__img"} -->
<figure class="wp-block-image size-large zo-foto__img"><img alt=""/><figcaption class="wp-element-caption"><?php esc_html_e( 'fot. [autor zdjęcia]', 'zhr-okreg' ); ?></figcaption></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
