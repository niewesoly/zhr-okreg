<?php
/**
 * Blok „Kalendarz Google (po kliknięciu)”.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

$zhr_adres = (string) ( zhr_okreg_ustawienia()['kalendarz_url'] ?? '' );
$zhr_src   = zhr_okreg_kalendarz_embed( $zhr_adres );
if ( '' === $zhr_adres ) {
	echo zhr_okreg_brak_danych( zhr_okreg_pola()['kalendarz_url'][0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
if ( '' === $zhr_src ) { // Adres wpisany, ale nie da się go osadzić: gość — neutralny komunikat, administrator — co poprawić.
	echo '<p>' . esc_html( 'Kalendarz jest chwilowo niedostępny.' ) . '</p>' . zhr_okreg_podpowiedz( zhr_okreg_google_blad( 'kalendarz_url', $zhr_adres ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<section class="zo-kalendarz" aria-label="<?php echo esc_attr( 'Kalendarz Google na tej stronie' ); ?>">
		<button type="button" class="wp-element-button zo-kalendarz__pokaz" data-src="<?php echo esc_url( $zhr_src ); ?>" data-title="<?php echo esc_attr( 'Kalendarz – ' . get_bloginfo( 'name' ) . ' (Google)' ); ?>">Pokaż kalendarz z Google</button>
		<p>Kalendarz wczytuje się z Google dopiero po kliknięciu. Google może przy tym zapisać swoje pliki cookies.</p>
		<div class="zo-kalendarz__ramka" hidden></div>
	</section>
	<p class="zo-kalendarz__linki"><a href="<?php echo esc_url( $zhr_src ); ?>" target="_blank" rel="noopener">Otwórz w Kalendarzu Google<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a> · <a href="<?php echo esc_url( zhr_okreg_kalendarz_ical( $zhr_adres ) ); ?>">Dodaj do swojego kalendarza</a></p>
</div>
