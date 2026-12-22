<?php
/**
 * Block „Nawigacja sekcji” (page templates): left column from 992 px, „W tej sekcji ▾” below that (mockups v3.1).
 *
 * @package zhr-okreg-ustawienia
 * @var WP_Block $block Block (postId context).
 */

defined( 'ABSPATH' ) || exit;

$zhr_s = zhr_okreg_section( (int) ( $block->context['postId'] ?? get_the_ID() ) );
if ( ! $zhr_s ) {
	return;
}
$zhr_current = $zhr_s['tytul'];
foreach ( $zhr_s['linki'] as $zhr_l ) {
	$zhr_current = $zhr_l['biezaca'] ? $zhr_l['etykieta'] : $zhr_current;
}
$zhr_list = static function ( $links ) {
	$html = '<ul>';
	foreach ( $links as $l ) {
		$html .= '<li><a href="' . esc_url( $l['url'] ) . '"' . ( $l['biezaca'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $l['etykieta'] ) . '</a></li>';
	}
	return $html . '</ul>';
};
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'zo-sekcja-nav zo-section-nav' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<details class="zo-sekcja-nav__m zo-section-nav__m">
		<summary>W tej sekcji: <?php echo esc_html( $zhr_current ); ?></summary>
		<nav aria-label="<?php echo esc_attr( 'W tej sekcji: ' . $zhr_s['tytul'] . ' (telefon)' ); ?>"><?php echo $zhr_list( $zhr_s['linki'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- zbudowane z esc_*. ?></nav>
	</details>
	<nav class="zo-sekcja-nav__d zo-section-nav__d" aria-label="<?php echo esc_attr( 'W tej sekcji: ' . $zhr_s['tytul'] ); ?>">
		<p class="zo-sekcja-nav__t zo-section-nav__t"><?php echo esc_html( $zhr_s['tytul'] ); ?></p>
		<?php echo $zhr_list( $zhr_s['linki'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- zbudowane z esc_*. ?>
	</nav>
</div>
