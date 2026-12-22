<?php
/**
 * Block „Kalendarz Google (po kliknięciu)”.
 *
 * @package zhr-okreg-ustawienia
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
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<section class="zo-kalendarz zo-calendar" aria-label="<?php echo esc_attr( 'Kalendarz Google na tej stronie' ); ?>">
		<button type="button" class="wp-element-button zo-kalendarz__pokaz zo-calendar__show" data-src="<?php echo esc_url( $zhr_src ); ?>" data-title="<?php echo esc_attr( 'Kalendarz – ' . get_bloginfo( 'name' ) . ' (Google)' ); ?>">Pokaż kalendarz z Google</button>
		<p>Kalendarz wczytuje się z Google dopiero po kliknięciu. Google może przy tym zapisać swoje pliki cookies.</p>
		<div class="zo-kalendarz__ramka zo-calendar__frame" hidden></div>
	</section>
	<p class="zo-kalendarz__linki zo-calendar__links"><a href="<?php echo esc_url( $zhr_src ); ?>" target="_blank" rel="noopener">Otwórz w Kalendarzu Google<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a> · <a href="<?php echo esc_url( zhr_okreg_calendar_ical( $zhr_address ) ); ?>">Dodaj do swojego kalendarza</a></p>
</div>
