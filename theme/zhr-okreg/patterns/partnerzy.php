<?php
/**
 * Title: Logotypy partnerów (stopka)
 * Slug: zhr-okreg/partnerzy
 * Categories: zhr-okreg
 * Keywords: partnerzy, logotypy, finansowanie, NIW
 * Viewport Width: 1440
 * Description: Pas logotypów na białym tle w stopce: obraz wybiera okręg (logotypy w pełnym kolorze), pod nim zdanie o finansowaniu. Bez obrazu pas się nie pokazuje.
 *
 * @package zhr-okreg
 */

$zhr_ref = function_exists( 'zhr_okreg_synchronizowany' ) ? zhr_okreg_synchronizowany( 'partnerzy' ) : 0;
if ( $zhr_ref ) { // The District has a synced pattern created from this pattern: insert a reference to it.
	echo '<!-- wp:block {"ref":' . (int) $zhr_ref . '} /-->';
	return;
}
?>
<!-- wp:group {"align":"full","className":"zo-partnerzy","templateLock":"contentOnly","layout":{"type":"constrained","contentSize":"var(--zo-szerokosc)"}} -->
<div class="wp-block-group alignfull zo-partnerzy"><!-- wp:image {"sizeSlug":"full","className":"zo-partnerzy__logo"} -->
<figure class="wp-block-image size-full zo-partnerzy__logo"><img alt=""/></figure>
<!-- /wp:image -->
<!-- wp:paragraph {"className":"zo-partnerzy__podpis"} -->
<p class="zo-partnerzy__podpis"><?php esc_html_e( 'Sfinansowano ze środków Narodowego Instytutu Wolności – Centrum Rozwoju Społeczeństwa Obywatelskiego w ramach Rządowego Programu Wsparcia Rozwoju Organizacji Harcerskich i Skautowych na lata 2018–2030.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
