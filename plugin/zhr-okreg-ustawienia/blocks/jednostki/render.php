<?php
/**
 * Blok „Lista jednostek (spis ZHR)”: jednostki z województw wybranych w ustawieniach, pogrupowane wg rodzaju.
 * Pokazuje tylko nazwy jednostek i odnośniki do ich stron w spisie ZHR (bez danych osób).
 *
 * @package zhr-okreg-ustawienia
 * @var array $attributes Atrybuty bloku.
 */

defined( 'ABSPATH' ) || exit;

$zhr_kody = zhr_okreg_wybrane_wojewodztwa();
if ( ! $zhr_kody ) {
	echo zhr_okreg_brak_danych( 'województwa okręgu (Spis jednostek ZHR)' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
$zhr_dane  = zhr_okreg_spis_dane();
$zhr_grupy = $zhr_dane ? zhr_okreg_jednostki_okregu( $zhr_dane, $zhr_kody ) : array();
$zhr_typy  = zhr_okreg_typy_jednostek();
$zhr_woj   = array_intersect_key( zhr_okreg_wojewodztwa(), array_flip( $zhr_kody ) );
$zhr_ile   = array_sum( array_map( 'count', $zhr_grupy ) );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'zo-jednostki' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<?php if ( ! $zhr_dane ) : ?>
		<p><?php echo esc_html( 'Lista jednostek jest chwilowo niedostępna. Zajrzyj do Spisu jednostek ZHR.' ); ?></p>
	<?php elseif ( ! $zhr_grupy ) : ?>
		<p><?php echo esc_html( 'W Spisie jednostek ZHR nie ma jeszcze jednostek z tego obszaru.' ); ?></p>
	<?php else : ?>
		<p class="zo-jednostki__razem">
			<?php
			echo esc_html(
				sprintf(
					'Razem: %d %s (%s: %s).',
					$zhr_ile,
					zhr_okreg_odmiana( $zhr_ile, 'jednostka', 'jednostki', 'jednostek' ),
					1 === count( $zhr_woj ) ? 'województwo' : 'województwa',
					implode( ', ', $zhr_woj )
				)
			);
			?>
		</p>
		<?php if ( count( $zhr_grupy ) > 1 ) : ?>
			<nav class="zo-jednostki__rodzaje" aria-label="Rodzaje jednostek">
				<ul>
					<?php foreach ( $zhr_grupy as $zhr_typ => $zhr_lista ) : ?>
						<li><a href="#jednostki-<?php echo esc_attr( $zhr_typ ); ?>"><?php echo esc_html( $zhr_typy[ $zhr_typ ] ); ?> <span class="zo-jednostki__liczba">(<?php echo (int) count( $zhr_lista ); ?>)</span></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
		<?php foreach ( $zhr_grupy as $zhr_typ => $zhr_lista ) : ?>
			<section class="zo-jednostki__grupa" aria-labelledby="jednostki-<?php echo esc_attr( $zhr_typ ); ?>">
				<h2 id="jednostki-<?php echo esc_attr( $zhr_typ ); ?>" class="wp-block-heading"><?php echo esc_html( $zhr_typy[ $zhr_typ ] ); ?> <span class="zo-jednostki__liczba">(<?php echo (int) count( $zhr_lista ); ?>)</span></h2>
				<ul class="zo-jednostki__lista">
					<?php foreach ( $zhr_lista as $zhr_j ) : ?>
						<li><?php echo '' !== $zhr_j['url'] ? '<a href="' . esc_url( $zhr_j['url'] ) . '">' . esc_html( $zhr_j['nazwa'] ) . '</a>' : esc_html( $zhr_j['nazwa'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
	<?php endif; ?>
	<?php echo zhr_okreg_podpowiedz( zhr_okreg_spis_blad() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
	<p class="zo-arkusz__stan">
		<?php if ( $zhr_dane ) : ?>
			Stan na: <time datetime="<?php echo esc_attr( wp_date( 'c', $zhr_dane['czas'] ) ); ?>"><?php echo esc_html( wp_date( 'j.m.Y, H:i', $zhr_dane['czas'] ) ); ?></time> ·
		<?php endif; ?>
		Źródło: <a href="https://spis-jednostek.zhr.pl/">Spis jednostek ZHR</a>. Brakuje jednostki albo jest w złym miejscu? Zmiany wprowadza się w spisie.
	</p>
</div>
