<?php
/**
 * Block „Tabela z Arkusza Google”.
 *
 * @package zhr-okreg-ustawienia
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$zhr_klucz = 'arkusz_kody' === ( $attributes['zrodlo'] ?? '' ) ? 'arkusz_kody' : 'arkusz_jednostki';
$zhr_adres = (string) ( zhr_okreg_ustawienia()[ $zhr_klucz ] ?? '' );
if ( '' === $zhr_adres ) {
	echo zhr_okreg_brak_danych( zhr_okreg_pola()[ $zhr_klucz ][0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
$zhr_podpis = trim( (string) ( $attributes['podpis'] ?? '' ) );
if ( '' === $zhr_podpis ) {
	$zhr_podpis = 'arkusz_kody' === $zhr_klucz ? 'Kody jednostek do celu szczegółowego 1,5%' : 'Gromady i drużyny – ' . get_bloginfo( 'name' );
}
$zhr_dane = zhr_okreg_arkusz_dane( $zhr_adres );
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<?php if ( 'arkusz_kody' === $zhr_klucz ) : // Mockups v3.1: highlighted link to the sheet above the codes table. ?>
		<div class="wp-block-button zo-arkusz-link zo-arkusz-link--nad"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $zhr_adres ); ?>" target="_blank" rel="noopener"><span class="zo-arkusz-link__t">Lista kodów jednostek</span> <em>Arkusz Google · otwiera się w nowej karcie</em></a></div>
	<?php endif; ?>
	<?php if ( $zhr_dane ) : ?>
		<?php echo zhr_okreg_arkusz_tabela( $zhr_dane['wiersze'], $zhr_podpis ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tabela escapowana w funkcji. ?>
	<?php else : ?>
		<p><?php echo esc_html( 'Tabela jest chwilowo niedostępna. Otwórz ją bezpośrednio w Arkuszu Google.' ); ?></p>
		<?php echo zhr_okreg_podpowiedz( zhr_okreg_arkusz_blad() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
	<?php endif; ?>
	<p class="zo-arkusz__stan">
		<?php if ( $zhr_dane ) : ?>
			Stan na: <time datetime="<?php echo esc_attr( wp_date( 'c', $zhr_dane['czas'] ) ); ?>"><?php echo esc_html( wp_date( 'j.m.Y, H:i', $zhr_dane['czas'] ) ); ?></time><?php echo 'arkusz_kody' === $zhr_klucz ? '' : ' ·'; ?>
		<?php endif; ?>
		<?php if ( 'arkusz_kody' !== $zhr_klucz ) : ?>
			<a href="<?php echo esc_url( $zhr_adres ); ?>" target="_blank" rel="noopener">Otwórz w Arkuszu Google<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a>
		<?php endif; ?>
	</p>
</div>
