<?php
/**
 * Blok „Lista jednostek (spis ZHR)”: karty jednostek z województw wybranych w ustawieniach, pogrupowane wg rodzaju.
 * Na karcie: nazwa, jednostka nadrzędna, e-mail kontaktowy (gdy włączony), linki jednostki i profil w spisie.
 * Bez JS: zwykła lista z odnośnikami do grup; view.js dodaje wyszukiwanie i filtr rodzaju.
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
$zhr_karty = $zhr_grupy ? zhr_okreg_karty() : array();
$zhr_typy  = zhr_okreg_typy_jednostek();
$zhr_krot  = array(
	'gromady'     => array( 'Gromady', 'Gromada zuchowa' ),
	'harcerek'    => array( 'Harcerek', 'Drużyna harcerek' ),
	'harcerzy'    => array( 'Harcerzy', 'Drużyna harcerzy' ),
	'wedrownicze' => array( 'Wędrownicze', 'Drużyna wędrownicza' ),
	'inne'        => array( 'Inne', '' ),
);
$zhr_woj   = array_intersect_key( zhr_okreg_wojewodztwa(), array_flip( $zhr_kody ) );
$zhr_ile   = array_sum( array_map( 'count', $zhr_grupy ) );
$zhr_id    = wp_unique_id( 'zo-jednostki-' );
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
		<div class="zo-jednostki__pasek" role="search" aria-label="Jednostki" hidden>
			<div class="zo-jednostki__szukaj">
				<label for="<?php echo esc_attr( $zhr_id . '-q' ); ?>">Szukaj jednostki</label>
				<div class="zo-jednostki__pole">
					<input id="<?php echo esc_attr( $zhr_id . '-q' ); ?>" type="search" autocomplete="off" placeholder="Nazwa, numer, hufiec…" aria-describedby="<?php echo esc_attr( $zhr_id . '-wynik' ); ?>">
					<button type="button" class="zo-jednostki__czysc" aria-label="Wyczyść wyszukiwanie" hidden>×</button>
				</div>
			</div>
			<?php if ( count( $zhr_grupy ) > 1 ) : ?>
				<div class="zo-jednostki__typy" role="group" aria-label="Rodzaj jednostki">
					<button type="button" data-typ="" aria-pressed="true">Wszystkie <span class="zo-jednostki__ile"><?php echo (int) $zhr_ile; ?></span></button>
					<?php foreach ( $zhr_grupy as $zhr_typ => $zhr_lista ) : ?>
						<button type="button" data-typ="<?php echo esc_attr( $zhr_typ ); ?>" aria-pressed="false"><?php echo esc_html( $zhr_krot[ $zhr_typ ][0] ); ?> <span class="zo-jednostki__ile"><?php echo (int) count( $zhr_lista ); ?></span></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<p class="zo-jednostki__wynik" id="<?php echo esc_attr( $zhr_id . '-wynik' ); ?>" role="status"></p>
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
			<section class="zo-jednostki__grupa zo-jednostki--<?php echo esc_attr( $zhr_typ ); ?>" data-typ="<?php echo esc_attr( $zhr_typ ); ?>" aria-labelledby="jednostki-<?php echo esc_attr( $zhr_typ ); ?>">
				<h2 id="jednostki-<?php echo esc_attr( $zhr_typ ); ?>" class="wp-block-heading"><?php echo esc_html( $zhr_typy[ $zhr_typ ] ); ?> <span class="zo-jednostki__liczba">(<span class="zo-jednostki__ile"><?php echo (int) count( $zhr_lista ); ?></span>)</span></h2>
				<ul class="zo-jednostki__karty">
					<?php
					foreach ( $zhr_lista as $zhr_j ) :
						$zhr_k  = $zhr_karty[ $zhr_j['id'] ] ?? array(
							'hufiec' => '',
							'email'  => '',
							'linki'  => array(),
						);
						$zhr_nr = preg_match( '/^(\d{1,3})\.?\s+(.+)$/u', $zhr_j['nazwa'], $zhr_m ) ? $zhr_m : array( '', '', $zhr_j['nazwa'] );
						?>
						<li class="zo-jednostka" data-szukaj="<?php echo esc_attr( $zhr_j['nazwa'] . ' ' . $zhr_k['hufiec'] ); ?>">
							<?php if ( '' !== $zhr_krot[ $zhr_typ ][1] ) : ?>
								<p class="zo-jednostka__rodzaj"><?php echo esc_html( $zhr_krot[ $zhr_typ ][1] ); ?></p>
							<?php endif; ?>
							<h3 class="zo-jednostka__nazwa">
								<?php if ( '' !== $zhr_nr[1] ) : ?>
									<span class="zo-jednostka__nr"><?php echo esc_html( $zhr_nr[1] ); ?></span>
								<?php endif; ?>
								<span><?php echo esc_html( $zhr_nr[2] ); ?></span>
							</h3>
							<?php if ( '' !== $zhr_k['hufiec'] ) : ?>
								<p class="zo-jednostka__nadrzedna"><?php echo esc_html( $zhr_k['hufiec'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $zhr_k['email'] ) : ?>
								<!--email_off--><p class="zo-jednostka__email">E-mail: <a href="<?php echo esc_attr( 'mailto:' . antispambot( $zhr_k['email'] ) ); ?>"><?php echo esc_html( antispambot( $zhr_k['email'] ) ); ?></a></p><!--/email_off-->
							<?php endif; ?>
							<?php if ( $zhr_k['linki'] ) : ?>
								<ul class="zo-jednostka__linki">
									<?php foreach ( $zhr_k['linki'] as $zhr_url => $zhr_etykieta ) : ?>
										<li><a href="<?php echo esc_url( $zhr_url ); ?>"><?php echo esc_html( $zhr_etykieta ); ?><span class="screen-reader-text"> – <?php echo esc_html( $zhr_j['nazwa'] ); ?></span></a></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
							<?php if ( '' !== $zhr_j['url'] ) : ?>
								<p class="zo-jednostka__profil"><a href="<?php echo esc_url( $zhr_j['url'] ); ?>">Profil w spisie ZHR<span class="screen-reader-text"> – <?php echo esc_html( $zhr_j['nazwa'] ); ?></span></a></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
		<p class="zo-jednostki__pusto" hidden>Nie ma jednostki pasującej do wyszukiwania. Sprawdź pisownię albo wybierz „Wszystkie”.</p>
	<?php endif; ?>
	<?php echo zhr_okreg_podpowiedz( zhr_okreg_spis_blad() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
	<p class="zo-arkusz__stan">
		<?php if ( $zhr_dane ) : ?>
			Stan na: <time datetime="<?php echo esc_attr( wp_date( 'c', $zhr_dane['czas'] ) ); ?>"><?php echo esc_html( wp_date( 'j.m.Y, H:i', $zhr_dane['czas'] ) ); ?></time> ·
		<?php endif; ?>
		Źródło: <a href="https://spis-jednostek.zhr.pl/">Spis jednostek ZHR</a> — <?php echo esc_html( zhr_okreg_pokaz_email() ? 'nazwy, e-maile i linki podały jednostki w spisie.' : 'nazwy i linki podały jednostki w spisie.' ); ?> Brakuje jednostki albo dane są nieaktualne? Zmiany wprowadza się w spisie.
	</p>
</div>
