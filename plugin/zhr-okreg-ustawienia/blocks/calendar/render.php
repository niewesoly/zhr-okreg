<?php
/**
 * Block „Kalendarz okręgu”: next events (saved copy) and the Google calendar after a click.
 *
 * @package zhr-okreg-ustawienia
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$zhr_address = (string) ( zhr_okreg_settings()['kalendarz_url'] ?? '' );
$zhr_src     = zhr_okreg_calendar_embed( $zhr_address );
if ( '' === $zhr_address ) {
	echo zhr_okreg_no_data_hint( zhr_okreg_fields()['kalendarz_url'][0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
if ( '' === $zhr_src ) { // URL entered but cannot be embedded: guest — a neutral message, administrator — what to fix.
	echo '<p>' . esc_html( 'Kalendarz jest chwilowo niedostępny.' ) . '</p>' . zhr_okreg_admin_hint( zhr_okreg_google_error( 'kalendarz_url', $zhr_address ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
$zhr_events = zhr_okreg_events_list( max( 1, min( 20, (int) ( $attributes['ile'] ?? 5 ) ) ) );
$zhr_hint   = zhr_okreg_admin_hint( (string) ( get_option( 'zhr_okreg_events', array() )['blad'] ?? '' ) );
if ( ! empty( $attributes['tylkoLista'] ) ) {
	if ( '' !== $zhr_events . $zhr_hint ) {
		echo '<div ' . get_block_wrapper_attributes() . '>' . $zhr_events . $zhr_hint . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	}
	return;
}
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<?php if ( '' !== $zhr_events ) : ?>
		<h2 class="wp-block-heading">Najbliższe wydarzenia</h2>
		<?php echo $zhr_events; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
	<?php endif; ?>
	<?php echo $zhr_hint; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
	<section class="zo-kalendarz zo-calendar" aria-label="<?php echo esc_attr( 'Kalendarz Google na tej stronie' ); ?>">
		<button type="button" class="wp-element-button zo-kalendarz__pokaz zo-calendar__show" data-src="<?php echo esc_url( $zhr_src ); ?>" data-title="<?php echo esc_attr( 'Kalendarz – ' . get_bloginfo( 'name' ) . ' (Google)' ); ?>">Pokaż kalendarz z Google</button>
		<p>Kalendarz wczytuje się z Google dopiero po kliknięciu. Google może przy tym zapisać swoje pliki cookies.</p>
		<div class="zo-kalendarz__ramka zo-calendar__frame" hidden></div>
	</section>
	<p class="zo-kalendarz__linki zo-calendar__links"><a href="<?php echo esc_url( $zhr_src ); ?>" target="_blank" rel="noopener">Otwórz w Kalendarzu Google<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a> · <a href="<?php echo esc_url( zhr_okreg_calendar_ical( $zhr_address ) ); ?>">Dodaj do swojego kalendarza</a></p>
</div>
