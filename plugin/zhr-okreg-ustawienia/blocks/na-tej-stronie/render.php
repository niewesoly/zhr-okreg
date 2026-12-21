<?php
/**
 * Block „Na tej stronie”: links to the H2 headings of the current page (server-side render, no JS).
 *
 * @package zhr-okreg-ustawienia
 * @var WP_Block $block Block (postId context).
 */

defined( 'ABSPATH' ) || exit;

$zhr_naglowki = zhr_okreg_naglowki_h2( (int) ( $block->context['postId'] ?? get_the_ID() ) );
if ( count( $zhr_naglowki ) < 3 ) { // With 1–2 headings a table of contents adds nothing and narrows the content (mockups v3.1).
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { // Editor preview.
		echo '<p>' . esc_html( 'Na tej stronie: spis pojawi się, gdy strona będzie mieć co najmniej trzy nagłówki H2 (po zapisaniu).' ) . '</p>';
	}
	return;
}
?>
<nav <?php echo get_block_wrapper_attributes( array( 'class' => 'zo-toc' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?> aria-label="Na tej stronie">
	<p class="zo-toc__t">Na tej stronie</p>
	<ol>
		<?php foreach ( $zhr_naglowki as $zhr_id => $zhr_tekst ) : ?>
			<li><a href="#<?php echo esc_attr( $zhr_id ); ?>"><?php echo esc_html( $zhr_tekst ); ?></a></li>
		<?php endforeach; ?>
	</ol>
</nav>
