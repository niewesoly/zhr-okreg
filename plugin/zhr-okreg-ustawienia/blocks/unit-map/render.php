<?php
/**
 * Block „Mapa gromad i drużyn”: district map and/or the „Twoja miejscowość” field. Plain links and a GET form, no script:
 * the unit directory reads the town from its address (?miejscowosc=…).
 *
 * @package zhr-okreg-ustawienia
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$zhr_page  = zhr_okreg_district_page( 'jednostki' );
$zhr_codes = zhr_okreg_selected_voivodeships();
if ( ! $zhr_page || ! $zhr_codes ) {
	echo zhr_okreg_no_data_hint( $zhr_page ? 'województwa okręgu (Spis jednostek ZHR)' : 'strona „Gromady i drużyny”' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
$zhr_url    = get_permalink( $zhr_page );
$zhr_data   = zhr_okreg_registry_data();
$zhr_groups = $zhr_data ? zhr_okreg_district_units( $zhr_data, $zhr_codes ) : array();
$zhr_map    = $attributes['map'] ? zhr_okreg_map_html( $zhr_groups, $zhr_codes, $zhr_url ) : '';
if ( '' === $zhr_map && ! $attributes['field'] ) {
	return;
}
$zhr_id    = wp_unique_id( 'zo-near-' );
$zhr_towns = zhr_okreg_map_towns( $zhr_groups );
$zhr_sum   = array_sum( array_column( $zhr_towns, 'n' ) );
wp_parse_str( (string) wp_parse_url( $zhr_url, PHP_URL_QUERY ), $zhr_query ); // Plain permalinks: a GET form drops the query of its address.
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'zo-unit-map' . ( $attributes['dark'] ? ' is-dark' : '' ) . ( $zhr_map && $attributes['field'] ? ' is-boxed' : '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<?php if ( $attributes['field'] ) : ?>
		<form class="zo-near" action="<?php echo esc_url( $zhr_url ); ?>" method="get">
			<label for="<?php echo esc_attr( $zhr_id ); ?>">Twoja miejscowość</label>
			<div class="zo-near__row">
				<?php foreach ( $zhr_query as $zhr_name => $zhr_value ) : ?>
					<input type="hidden" name="<?php echo esc_attr( $zhr_name ); ?>" value="<?php echo esc_attr( $zhr_value ); ?>">
				<?php endforeach; ?>
				<input id="<?php echo esc_attr( $zhr_id ); ?>" type="search" name="miejscowosc" autocomplete="off" required<?php echo $zhr_towns ? ' placeholder="' . esc_attr( 'np. ' . array_search( max( $zhr_towns ), $zhr_towns, true ) ) . '"' : ''; ?>>
				<button type="submit" class="wp-element-button">Pokaż jednostki</button>
			</div>
		</form>
	<?php endif; ?>
	<?php if ( $zhr_map ) : ?>
		<?php echo $zhr_map; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
		<p class="zo-unit-map__note"><?php echo esc_html( sprintf( '%d %s w %d %s i okolicy. Wybierz miejscowość, aby zobaczyć kontakt.', $zhr_sum, zhr_okreg_plural( $zhr_sum, 'gromada albo drużyna', 'gromady i drużyny', 'gromad i drużyn' ), count( $zhr_towns ), 1 === count( $zhr_towns ) ? 'miejscowości' : 'miejscowościach' ) ); ?></p>
	<?php endif; ?>
</div>
