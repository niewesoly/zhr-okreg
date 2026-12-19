<?php
/**
 * Title: Strona: Przekaż 1,5% podatku
 * Slug: zhr-okreg/strona-1-5procent
 * Categories: zhr-okreg-strony
 * Keywords: 1,5%, PIT, KRS, kody
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1440
 * Description: Karta „Do wpisania w PIT” (KRS z Ustawień okręgu) obok instrukcji w 3 krokach i tabeli kodów jednostek z Arkusza.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:columns {"align":"wide","className":"zo-kolumny-odwrocone"} -->
<div class="wp-block-columns alignwide zo-kolumny-odwrocone"><!-- wp:column {"width":"34%"} -->
<div class="wp-block-column" style="flex-basis:34%"><!-- wp:pattern {"slug":"zhr-okreg/karta-pit"} /--></div>
<!-- /wp:column -->
<!-- wp:column {"width":"66%"} -->
<div class="wp-block-column" style="flex-basis:66%"><!-- wp:paragraph -->
<p><?php esc_html_e( '[DO UZUPEŁNIENIA: 1–2 przykłady, na co okręg wydał środki z 1,5%]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"anchor":"kroki"} -->
<h2 class="wp-block-heading" id="kroki"><?php esc_html_e( 'Jak to zrobić – 3 kroki', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"zo-kroki","layout":{"type":"default"}} -->
<div class="wp-block-group zo-kroki"><!-- wp:group {"className":"zo-krok","layout":{"type":"default"}} -->
<div class="wp-block-group zo-krok"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Znajdź w PIT wniosek o przekazanie 1,5%', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'To pozycja „Wniosek o przekazanie 1,5% podatku należnego na rzecz organizacji pożytku publicznego”.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-krok","layout":{"type":"default"}} -->
<div class="wp-block-group zo-krok"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Wpisz numer KRS i kwotę', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Numer KRS jest w karcie „Do wpisania w PIT”. Kwotę zaokrąglij w dół do pełnych dziesiątek groszy, np. 64,27 zł → 64,20 zł.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- wp:group {"className":"zo-krok","layout":{"type":"default"}} -->
<div class="wp-block-group zo-krok"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading"><?php esc_html_e( 'Wpisz cel szczegółowy i zaznacz zgodę', 'zhr-okreg' ); ?></h3>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'W polu „cel szczegółowy 1,5%” wpisz kod jednostki. Zaznacz „Wyrażam zgodę” – wtedy urząd skarbowy przekaże dane darczyńcy i będziemy mogli podziękować.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( '<strong>1,5% to nie darowizna.</strong> Wyliczonej kwoty nie przelewa się na konto – wystarczy wpisać ją w zeznaniu.', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"anchor":"kody"} -->
<h2 class="wp-block-heading" id="kody"><?php esc_html_e( 'Kody jednostek', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Nie ma kodu? Zapytaj drużynową lub drużynowego albo napisz do skarbnika okręgu.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"anchor":"pytania"} -->
<h2 class="wp-block-heading" id="pytania"><?php esc_html_e( 'Twój e-PIT, PIT-OP i inne pytania', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Instrukcję dla Twojego e-PIT, oświadczenie PIT-OP dla emerytów i rencistów oraz odpowiedzi na inne pytania podaje ZHR.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( '<a href="https://zhr.pl/procentdlazhr/" target="_blank" rel="noreferrer noopener">1,5% dla ZHR – pytania i odpowiedzi (zhr.pl)<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a>', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"anchor":"darowizna"} -->
<h2 class="wp-block-heading" id="darowizna"><?php esc_html_e( 'Darowizna', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Można też przekazać darowiznę na konto okręgu (w tytule: nazwa jednostki) i odliczyć ją od dochodu (do 6%). [DO UZUPEŁNIENIA: numer konta do darowizn]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->
