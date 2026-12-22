<?php
/**
 * Block „Karty podstron”: children of the current page, menu_order order, description = excerpt.
 *
 * @package zhr-okreg-ustawienia
 * @var array    $attributes Block attributes.
 * @var WP_Block $block      Block (postId context).
 */

defined( 'ABSPATH' ) || exit;

$zhr_parent   = (int) ( $block->context['postId'] ?? get_the_ID() );
$zhr_children = $zhr_parent ? get_pages(
	array(
		'parent'       => $zhr_parent,
		'hierarchical' => false,
		'sort_column'  => 'menu_order,post_title',
	)
) : array();
// Visitors: no cards for pages they cannot read or that have no content yet.
$zhr_children = array_filter( $zhr_children, static fn( $p ) => ! zhr_okreg_page_restricted( $p->ID ) && ! zhr_okreg_hide_link( get_permalink( $p ) ) );
if ( ! $zhr_children ) {
	return;
}
$zhr_heading = trim( (string) ( $attributes['naglowek'] ?? '' ) );
$zhr_level   = '' !== $zhr_heading ? 'h3' : 'h2'; // Cards under a section heading (h2) or as h2 themselves — no jump h1 → h3.
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<?php if ( '' !== $zhr_heading ) : ?>
		<h2 class="wp-block-heading"><?php echo esc_html( $zhr_heading ); ?></h2>
	<?php endif; ?>
	<ul class="zo-karty zo-cards">
		<?php foreach ( $zhr_children as $zhr_p ) : ?>
			<li class="zo-karta zo-card">
				<<?php echo esc_attr( $zhr_level ); ?> class="zo-karta__t zo-card__t"><a href="<?php echo esc_url( get_permalink( $zhr_p ) ); ?>"><?php echo esc_html( get_the_title( $zhr_p ) ); ?></a></<?php echo esc_attr( $zhr_level ); ?>>
				<?php if ( has_excerpt( $zhr_p ) ) : ?>
					<p><?php echo esc_html( wp_strip_all_tags( get_the_excerpt( $zhr_p ) ) ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
