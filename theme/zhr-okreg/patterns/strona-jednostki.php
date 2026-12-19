<?php
/**
 * Title: Strona: Gromady i drużyny
 * Slug: zhr-okreg/strona-jednostki
 * Categories: zhr-okreg-strony
 * Keywords: jednostki, drużyny, arkusz
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1440
 * Description: Tabela z Arkusza Google z Ustawień okręgu (odświeżana co godzinę) i podpowiedź, gdy w miejscowości nie ma drużyny.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Listę prowadzą komendy chorągwi w Arkuszu Google. Przy każdej jednostce jest kontakt.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:zhr-okreg/arkusz {"align":"wide"} /-->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'W miejscowości nie ma drużyny? Napisz do komendy chorągwi – wskaże najbliższą.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( '<a href="https://spis-jednostek.zhr.pl/" target="_blank" rel="noreferrer noopener">Spis jednostek ZHR (spis-jednostek.zhr.pl)<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a>', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
