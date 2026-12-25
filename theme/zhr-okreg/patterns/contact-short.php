<?php
/**
 * Title: Kontakt – skrót („Nie ma tu odpowiedzi?”)
 * Slug: zhr-okreg/kontakt-skrot
 * Categories: zhr-okreg
 * Keywords: kontakt, pomoc
 * Description: Pas pod treścią podstron: e-mail i telefon z Ustawień okręgu oraz przycisk do strony Kontakt.
 *
 * @package zhr-okreg
 */

$zhr_ref = function_exists( 'zhr_okreg_synchronizowany' ) ? zhr_okreg_synchronizowany( 'kontakt-skrot' ) : 0;
if ( $zhr_ref ) { // The District has a synced pattern created from this pattern: insert a reference to it.
	echo '<!-- wp:block {"ref":' . (int) $zhr_ref . '} /-->';
	return;
}
?>
<!-- wp:group {"className":"zo-pomoc","templateLock":"contentOnly","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
<div class="wp-block-group zo-pomoc"><!-- wp:group {"className":"zo-pomoc__tekst","layout":{"type":"default"}} -->
<div class="wp-block-group zo-pomoc__tekst"><!-- wp:heading {"className":"zo-pomoc__h"} -->
<h2 class="wp-block-heading zo-pomoc__h"><?php esc_html_e( 'Nie ma tu odpowiedzi?', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key":"email_link"}}}}} -->
<p>[e-mail]</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key":"telefon_link"}}}}} -->
<p>[telefon]</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/kontakt/"><?php esc_html_e( 'Kontakt', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
