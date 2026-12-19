<?php
/**
 * Blok „Karty podstron”: dzieci bieżącej strony, kolejność menu_order, opis = zajawka.
 *
 * @package zhr-okreg-ustawienia
 * @var array    $attributes Atrybuty bloku.
 * @var WP_Block $block      Blok (kontekst postId).
 */

defined( 'ABSPATH' ) || exit;

$zhr_rodzic = (int) ( $block->context['postId'] ?? get_the_ID() );
$zhr_dzieci = $zhr_rodzic ? get_pages(
	array(
		'parent'       => $zhr_rodzic,
		'hierarchical' => false,
		'sort_column'  => 'menu_order,post_title',
	)
) : array();
if ( ! $zhr_dzieci ) {
	return;
}
$zhr_naglowek = trim( (string) ( $attributes['naglowek'] ?? '' ) );
$zhr_poziom   = '' !== $zhr_naglowek ? 'h3' : 'h2'; // Karty pod nagłówkiem sekcji (h2) albo same jako h2 — bez skoku h1 → h3.
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<?php if ( '' !== $zhr_naglowek ) : ?>
		<h2 class="wp-block-heading"><?php echo esc_html( $zhr_naglowek ); ?></h2>
	<?php endif; ?>
	<ul class="zo-karty">
		<?php foreach ( $zhr_dzieci as $zhr_p ) : ?>
			<li class="zo-karta">
				<<?php echo esc_attr( $zhr_poziom ); ?> class="zo-karta__t"><a href="<?php echo esc_url( get_permalink( $zhr_p ) ); ?>"><?php echo esc_html( get_the_title( $zhr_p ) ); ?></a></<?php echo esc_attr( $zhr_poziom ); ?>>
				<?php if ( has_excerpt( $zhr_p ) ) : ?>
					<p><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $zhr_p ) ) ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
