<?php
/**
 * Block „Lista jednostek (spis ZHR)”: unit cards from the voivodeships selected in the settings, grouped by type.
 * On a card: name, town, parent unit, contact e-mail (when enabled), unit links and the profile in the registry.
 * Without JS: a plain list with links to groups; view.js adds search and a type filter.
 *
 * @package zhr-okreg-ustawienia
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$zhr_codes = zhr_okreg_selected_voivodeships();
if ( ! $zhr_codes ) {
	echo zhr_okreg_no_data_hint( 'województwa okręgu (Spis jednostek ZHR)' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*.
	return;
}
$zhr_data        = zhr_okreg_registry_data();
$zhr_groups      = $zhr_data ? zhr_okreg_district_units( $zhr_data, $zhr_codes ) : array();
$zhr_profiles    = $zhr_groups ? zhr_okreg_profiles() : array();
$zhr_types       = zhr_okreg_unit_groups();
$zhr_short       = array(
	// Type on a card; words people type that are not in unit names.
	'gromady'     => array( 'Gromada zuchowa', 'zuchy zuchenki gromada zuchowa' ),
	'harcerek'    => array( 'Drużyna harcerek', 'harcerki dziewczęta drużyna harcerek' ),
	'harcerzy'    => array( 'Drużyna harcerzy', 'harcerze chłopcy drużyna harcerzy' ),
	'wedrownicze' => array( 'Drużyna wędrownicza', 'wędrownicy wędrowniczki wędrownicza' ),
	'hufce'       => array( '', 'hufiec hufce szczep związek drużyn' ),
	'inne'        => array( '', '' ),
);
$zhr_nearest     = $zhr_groups ? zhr_okreg_towns_without_units( array_merge( ...array_values( $zhr_groups ) ), $zhr_codes ) : array();
$zhr_emails      = array_column( array_filter( zhr_okreg_role(), static fn( $r ) => in_array( $r['klucz'], array( 'komendantka_harcerek', 'komendant_harcerzy' ), true ) && '' !== $r['email'] ), 'email', 'tytul' );
$zhr_voivodeship = array_intersect_key( zhr_okreg_voivodeships(), array_flip( $zhr_codes ) );
$zhr_count       = array_sum( array_map( 'count', $zhr_groups ) );
$zhr_id          = wp_unique_id( 'zo-jednostki-' );
$zhr_map         = zhr_okreg_map_html( $zhr_groups, $zhr_codes );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'zo-jednostki zo-units' ) + ( $zhr_nearest ? array( 'data-nearest' => wp_json_encode( $zhr_nearest ) ) : array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<?php if ( ! $zhr_data ) : ?>
		<p><?php echo esc_html( 'Lista jednostek jest chwilowo niedostępna. Zajrzyj do Spisu jednostek ZHR.' ); ?></p>
	<?php elseif ( ! $zhr_groups ) : ?>
		<p><?php echo esc_html( 'W Spisie jednostek ZHR nie ma jeszcze jednostek z tego obszaru.' ); ?></p>
	<?php else : ?>
		<p class="zo-jednostki__razem zo-units__total">
			<?php
			echo esc_html(
				sprintf(
					'Razem: %d %s (%s: %s).',
					$zhr_count,
					zhr_okreg_plural( $zhr_count, 'jednostka', 'jednostki', 'jednostek' ),
					1 === count( $zhr_voivodeship ) ? 'województwo' : 'województwa',
					implode( ', ', $zhr_voivodeship )
				)
			);
			?>
		</p>
		<div class="zo-jednostki__pasek zo-units__bar" role="search" aria-label="Jednostki" hidden>
			<div class="zo-jednostki__szukaj zo-units__search">
				<label for="<?php echo esc_attr( $zhr_id . '-q' ); ?>">Szukaj jednostki</label>
				<div class="zo-jednostki__pole zo-units__field">
					<input id="<?php echo esc_attr( $zhr_id . '-q' ); ?>" type="search" autocomplete="off" placeholder="Miejscowość, nazwa, numer…" aria-describedby="<?php echo esc_attr( $zhr_id . '-wynik' ); ?>">
					<button type="button" class="zo-jednostki__czysc zo-units__clear" aria-label="Wyczyść wyszukiwanie" hidden>×</button>
				</div>
			</div>
			<?php if ( count( $zhr_groups ) > 1 ) : ?>
				<div class="zo-jednostki__typy zo-units__filters" role="group" aria-label="Rodzaj jednostki">
					<button type="button" data-typ="" aria-pressed="true">Wszystkie <span class="zo-jednostki__ile zo-units__count"><?php echo (int) $zhr_count; ?></span></button>
					<?php foreach ( $zhr_groups as $zhr_type => $zhr_list ) : ?>
						<button type="button" data-typ="<?php echo esc_attr( $zhr_type ); ?>" aria-pressed="false"><?php echo esc_html( $zhr_types[ $zhr_type ] ); ?> <span class="zo-jednostki__ile zo-units__count"><?php echo (int) count( $zhr_list ); ?></span></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $zhr_map ) : ?>
				<details class="zo-units__map">
					<summary>Wybierz na mapie</summary>
					<?php echo $zhr_map; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
				</details>
			<?php endif; ?>
		</div>
		<p class="zo-jednostki__wynik zo-units__result" id="<?php echo esc_attr( $zhr_id . '-wynik' ); ?>" role="status"></p>
		<?php if ( count( $zhr_groups ) > 1 ) : ?>
			<nav class="zo-jednostki__rodzaje zo-units__type-nav" aria-label="Rodzaje jednostek">
				<ul>
					<?php foreach ( $zhr_groups as $zhr_type => $zhr_list ) : ?>
						<li><a href="#jednostki-<?php echo esc_attr( $zhr_type ); ?>"><?php echo esc_html( $zhr_types[ $zhr_type ] ); ?> <span class="zo-jednostki__liczba zo-units__tally">(<?php echo (int) count( $zhr_list ); ?>)</span></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
		<?php foreach ( $zhr_groups as $zhr_type => $zhr_list ) : ?>
			<section class="zo-jednostki__grupa zo-units__group zo-jednostki--<?php echo esc_attr( $zhr_type ); ?> zo-units--<?php echo esc_attr( $zhr_type ); ?>" data-typ="<?php echo esc_attr( $zhr_type ); ?>" aria-labelledby="jednostki-<?php echo esc_attr( $zhr_type ); ?>">
				<h2 id="jednostki-<?php echo esc_attr( $zhr_type ); ?>" class="wp-block-heading"><?php echo esc_html( $zhr_types[ $zhr_type ] ); ?> <span class="zo-jednostki__liczba zo-units__tally">(<span class="zo-jednostki__ile zo-units__count"><?php echo (int) count( $zhr_list ); ?></span>)</span></h2>
				<ul class="zo-jednostki__karty zo-units__cards">
					<?php
					foreach ( $zhr_list as $zhr_j ) :
						$zhr_k      = $zhr_profiles[ $zhr_j['id'] ] ?? array(
							'hufiec' => '',
							'email'  => '',
							'linki'  => array(),
						);
						$zhr_number = preg_match( '/^(\d{1,3})\.?\s+(.+)$/u', $zhr_j['nazwa'], $zhr_m ) ? $zhr_m : array( '', '', $zhr_j['nazwa'] );
						?>
						<li class="zo-jednostka zo-unit" data-id="<?php echo esc_attr( $zhr_j['id'] ); ?>" data-town="<?php echo esc_attr( $zhr_j['miasto'] ?? '' ); ?>" data-szukaj="<?php echo esc_attr( implode( ' ', array( $zhr_j['nazwa'], $zhr_k['hufiec'], $zhr_j['miasto'] ?? '', $zhr_short[ $zhr_type ][1] ) ) ); ?>">
							<?php if ( '' !== $zhr_short[ $zhr_type ][0] ) : ?>
								<p class="zo-jednostka__rodzaj zo-unit__type"><?php echo esc_html( $zhr_short[ $zhr_type ][0] ); ?></p>
							<?php endif; ?>
							<h3 class="zo-jednostka__nazwa zo-unit__name">
								<?php if ( '' !== $zhr_number[1] ) : ?>
									<span class="zo-jednostka__nr zo-unit__number"><?php echo esc_html( $zhr_number[1] ); ?></span>
								<?php endif; ?>
								<span><?php echo esc_html( $zhr_number[2] ); ?></span>
							</h3>
							<?php if ( '' !== ( $zhr_j['miasto'] ?? '' ) ) : ?>
								<p class="zo-unit__town"><?php echo esc_html( $zhr_j['miasto'] . ( $zhr_j['km'] ? sprintf( ' – ok. %d km', $zhr_j['km'] ) : '' ) ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $zhr_k['hufiec'] ) : ?>
								<p class="zo-jednostka__nadrzedna zo-unit__parent"><?php echo esc_html( $zhr_k['hufiec'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $zhr_k['email'] ) : ?>
								<!--email_off--><p class="zo-jednostka__email zo-unit__email">E-mail: <a href="<?php echo esc_attr( 'mailto:' . antispambot( $zhr_k['email'] ) ); ?>"><?php echo esc_html( antispambot( $zhr_k['email'] ) ); ?></a></p><!--/email_off-->
							<?php endif; ?>
							<?php if ( $zhr_k['linki'] ) : ?>
								<ul class="zo-jednostka__linki zo-unit__links">
									<?php foreach ( $zhr_k['linki'] as $zhr_url => $zhr_label ) : ?>
										<li><a href="<?php echo esc_url( $zhr_url ); ?>"><?php echo esc_html( $zhr_label ); ?><span class="screen-reader-text"> – <?php echo esc_html( $zhr_j['nazwa'] ); ?></span></a></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
							<?php if ( '' !== $zhr_j['url'] ) : ?>
								<p class="zo-jednostka__profil zo-unit__profile"><a href="<?php echo esc_url( $zhr_j['url'] ); ?>">Profil w spisie ZHR<span class="screen-reader-text"> – <?php echo esc_html( $zhr_j['nazwa'] ); ?></span></a></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endforeach; ?>
		<div class="zo-jednostki__pusto zo-units__empty" hidden>
			<p>Nie ma jednostki pasującej do wyszukiwania. Sprawdź pisownię albo wpisz najbliższe miasto.</p>
			<?php if ( $zhr_emails ) : ?>
				<!--email_off--><p>Możesz też zapytać o drużynę w okolicy:
				<?php
				$zhr_first = true;
				foreach ( $zhr_emails as $zhr_title => $zhr_email ) {
					echo ( $zhr_first ? '' : ', ' ) . esc_html( $zhr_title ) . ' – <a href="' . esc_attr( 'mailto:' . antispambot( $zhr_email ) ) . '">' . esc_html( antispambot( $zhr_email ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- stałe i esc_*.
					$zhr_first = false;
				}
				?>
				.</p><!--/email_off-->
			<?php endif; ?>
			<p class="wp-block-button is-style-outline"><button type="button" class="wp-block-button__link wp-element-button zo-units__reset">Pokaż wszystkie jednostki</button></p>
		</div>
	<?php endif; ?>
	<?php echo zhr_okreg_admin_hint( zhr_okreg_registry_error() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML zbudowany z esc_*. ?>
	<p class="zo-arkusz__stan zo-arkusz__status">
		<?php if ( $zhr_data ) : ?>
			Stan na: <time datetime="<?php echo esc_attr( wp_date( 'c', $zhr_data['czas'] ) ); ?>"><?php echo esc_html( wp_date( 'j.m.Y, H:i', $zhr_data['czas'] ) ); ?></time> ·
		<?php endif; ?>
		Źródło: <a href="https://spis-jednostek.zhr.pl/">Spis jednostek ZHR</a> — <?php echo esc_html( zhr_okreg_show_email() ? 'nazwy, e-maile i linki podały jednostki w spisie.' : 'nazwy i linki podały jednostki w spisie.' ); ?> Brakuje jednostki albo dane są nieaktualne? Zmiany wprowadza się w spisie.
	</p>
</div>
