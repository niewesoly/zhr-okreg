<?php
/**
 * Block „Tabela z Arkusza Google”.
 *
 * @package zhr-okreg-ustawienia
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$zhr_key     = 'arkusz_kody' === ( $attributes['zrodlo'] ?? '' ) ? 'arkusz_kody' : 'arkusz_jednostki';
$zhr_address = (string) ( zhr_okreg_settings()[ $zhr_key ] ?? '' );
if ( '' === $zhr_address ) {
	echo zhr_okreg_no_data_hint( zhr_okreg_fields()[ $zhr_key ][0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
$zhr_caption = trim( (string) ( $attributes['podpis'] ?? '' ) );
if ( '' === $zhr_caption ) {
	$zhr_caption = 'arkusz_kody' === $zhr_key ? 'Kody jednostek do celu szczegółowego 1,5%' : 'Gromady i drużyny – ' . get_bloginfo( 'name' );
}
$zhr_data = zhr_okreg_sheet_data( $zhr_address );
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<?php if ( 'arkusz_kody' === $zhr_key ) : // Mockups v3.1: highlighted link to the sheet above the codes table. ?>
		<div class="wp-block-button zo-arkusz-link zo-arkusz-link--nad zo-arkusz-link--above"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $zhr_address ); ?>" target="_blank" rel="noopener"><span class="zo-arkusz-link__t">Lista kodów jednostek</span> <em>Arkusz Google · otwiera się w nowej karcie</em></a></div>
	<?php endif; ?>
	<?php if ( $zhr_data ) : ?>
		<?php $zhr_codes = 'arkusz_kody' === $zhr_key ? zhr_okreg_codes_table( $zhr_data['wiersze'], $zhr_caption ) : ''; ?>
		<?php echo '' !== $zhr_codes ? $zhr_codes : zhr_okreg_sheet_table( $zhr_data['wiersze'], $zhr_caption ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tabela escapowana w funkcji. ?>
	<?php else : ?>
		<p><?php echo esc_html( 'Tabela jest chwilowo niedostępna. Otwórz ją bezpośrednio w Arkuszu Google.' ); ?></p>
		<?php echo zhr_okreg_admin_hint( zhr_okreg_sheet_error() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
	<?php endif; ?>
	<p class="zo-arkusz__stan zo-arkusz__status">
		<?php if ( $zhr_data ) : ?>
			Stan na: <time datetime="<?php echo esc_attr( wp_date( 'c', $zhr_data['czas'] ) ); ?>"><?php echo esc_html( wp_date( 'j.m.Y, H:i', $zhr_data['czas'] ) ); ?></time><?php echo 'arkusz_kody' === $zhr_key ? '' : ' ·'; ?>
		<?php endif; ?>
		<?php if ( 'arkusz_kody' !== $zhr_key ) : ?>
			<a href="<?php echo esc_url( $zhr_address ); ?>" target="_blank" rel="noopener">Otwórz w Arkuszu Google<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a>
		<?php endif; ?>
	</p>
</div>
