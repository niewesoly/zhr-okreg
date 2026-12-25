<?php
/**
 * Test of the unit list from the ZHR unit registry (Spis jednostek) (wp eval-file): point in polygon, voivodeship borders (PRG),
 * response mapping and validation, unit types, background sync (WP-Cron; a page view never
 * queries the registry), last good copy, „Pobierz spis teraz”, settings, block render, unit profiles (parent
 * unit, e-mail, links; data/unit-profiles.json), the „Pokazuj kontakt e-mail” switch. No network: the registry response is substituted by a filter from a fictional recording (data/unit-registry.json —
 * field shape as in the real response of 20.12.2026, fictional names). Result: „OK n” or an exception.
 *
 * @package zhr-okreg-ustawienia
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}
$previous          = get_option( ZHR_OKREG_OPTION, null );
$n                 = 0;
$ok                = static function ( $condition, $description ) use ( &$n ) {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $description ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- test w WP-CLI.
	}
	++$n;
};
$recording         = (string) file_get_contents( __DIR__ . '/data/unit-registry.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik testu.
$json              = static fn( $body, $code = 200 ) => array(
	'response' => array( 'code' => $code ),
	'headers'  => array( 'content-type' => 'application/json' ),
	'body'     => $body,
);
$response_body     = $json( $recording );
$queries           = 0;
$spawned           = 0;
$profiles_response = json_decode( (string) file_get_contents( __DIR__ . '/data/unit-profiles.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik testu.
$profiles_url      = array();
$http_filter       = static function ( $pre, $args, $url ) use ( &$response_body, &$queries, &$spawned, &$profiles_response, &$profiles_url, $json ) {
	if ( str_starts_with( (string) $url, ZHR_OKREG_REGISTRY_URL . '/get/' ) ) {
		$slug           = substr( (string) $url, strlen( ZHR_OKREG_REGISTRY_URL . '/get/' ) );
		$profiles_url[] = $slug;
		return isset( $profiles_response[ $slug ] ) ? ( is_array( $profiles_response[ $slug ] ) ? $json( wp_json_encode( $profiles_response[ $slug ] ) ) : $profiles_response[ $slug ] ) : $json( 'Internal Server Error', 500 );
	}
	if ( str_contains( (string) $url, 'wp-cron.php' ) ) { // spawn_cron(): we count calls, we do not run the real WP-Cron.
		++$spawned;
		return array(
			'response' => array( 'code' => 200 ),
			'headers'  => array(),
			'body'     => '',
		);
	}
	if ( ZHR_OKREG_REGISTRY_URL !== $url ) {
		return $pre;
	}
	++$queries;
	return $response_body;
};
add_filter( 'pre_http_request', $http_filter, 10, 3 );
$cleanup = static function () {
	delete_option( 'zhr_okreg_spis' );
	delete_option( 'zhr_okreg_spis_stan' );
	delete_option( 'zhr_okreg_spis_karty' );
	delete_option( 'zhr_okreg_unit_map' );
	wp_clear_scheduled_hook( ZHR_OKREG_REGISTRY_CRON );
	wp_clear_scheduled_hook( ZHR_OKREG_PROFILES_CRON );
};
$singles = static function () {
	// Single sync events: list of timestamps.
	$t = array();
	foreach ( (array) _get_cron_array() as $time_value => $hooks ) {
		foreach ( (array) ( $hooks[ ZHR_OKREG_REGISTRY_CRON ] ?? array() ) as $z ) {
			if ( false === $z['schedule'] ) {
				$t[] = (int) $time_value;
			}
		}
	}
	return $t;
};
$cron    = static fn() => do_action( ZHR_OKREG_REGISTRY_CRON ); // This is how WP-Cron runs the sync.
$admin   = (int) ( get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
)[0] ?? 0 );
$render  = static fn() => do_blocks( '<!-- wp:zhr-okreg/jednostki /-->' );
wp_set_current_user( 0 );
try {
	$event = wp_get_scheduled_event( ZHR_OKREG_REGISTRY_CRON );
	$ok( $event && 'twicedaily' === $event->schedule, 'recurring sync scheduled (twicedaily)' );
	$cleanup();

	// Point in polygon: square with a hole (even-odd rule), point outside.
	$square = array( array( array( 0, 0 ), array( 10, 0 ), array( 10, 10 ), array( 0, 10 ), array( 0, 0 ) ), array( array( 4, 4 ), array( 6, 4 ), array( 6, 6 ), array( 4, 6 ), array( 4, 4 ) ) );
	$ok( zhr_okreg_point_in_rings( 2, 2, $square ), 'point in polygon' );
	$ok( ! zhr_okreg_point_in_rings( 5, 5, $square ), 'point in the hole — outside' );
	$ok( ! zhr_okreg_point_in_rings( 11, 1, $square ) && ! zhr_okreg_point_in_rings( 5, -1, $square ), 'point outside the polygon' );

	// PRG borders (simplified): 16 voivodeships, known points, point abroad.
	$ok( 16 === count( zhr_okreg_boundaries() ) && array_map( 'strval', array_keys( zhr_okreg_voivodeships() ) ) === array_map( static fn( $k ) => str_pad( (string) $k, 2, '0', STR_PAD_LEFT ), array_keys( zhr_okreg_boundaries() ) ), 'border data: the same 16 TERYT codes as the labels' );
	$ok( array( '14' ) === zhr_okreg_point_voivodeships( 52.2297, 21.0122 ), 'point 52,23/21,01 → 14' );
	$ok( array( '12' ) === zhr_okreg_point_voivodeships( 50.0614, 19.9372 ), 'point 50,06/19,94 → 12' );
	$ok( array( '22' ) === zhr_okreg_point_voivodeships( 54.352, 18.6466 ), 'point 54,35/18,65 → 22' );
	$ok( array( '02' ) === zhr_okreg_point_voivodeships( 51.1079, 17.0385 ), 'point 51,11/17,04 → 02 (code with a leading zero)' );
	$ok( array() === zhr_okreg_point_voivodeships( 52.52, 13.405 ) && array() === zhr_okreg_point_voivodeships( 49.8397, 24.0297 ), 'points abroad → no voivodeship' );

	// Unit types from the name.
	foreach ( array(
		'1 Przykładowa Gromada Zuchów Rycerze Okrągłego Stołu' => 'gromady',
		'3 PGZek Przykładowe'                      => 'gromady',
		'2 Przykładowa Drużyna Harcerek Widnokrąg' => 'harcerek',
		'145 PWDHek Przykładowa'                   => 'harcerek',
		'5 Przykładowa Żeńska Drużyna Harcerska'   => 'harcerek',
		'7 Przykładowa Drużyna Harcerzy imienia Tajnego Hufca' => 'harcerzy',
		'9 PWDH Przykładowa'                       => 'harcerzy',
		'4 Przykładowa Drużyna Wędrowników'        => 'wedrownicze',
		'Przykładowy Związek Drużyn Harcerek'      => 'inne',
		'Przykładowy Hufiec Harcerzy'              => 'inne',
		'Związek Gromad Zuchenek Przykładowy'      => 'inne',
		'Przykładowa Grupa Rekonstrukcyjna'        => 'inne',
	) as $name_value => $type_name ) {
		$ok( zhr_okreg_unit_type( $name_value ) === $type_name, "type: $name_value → $type_name" );
	}
	$ok( array( 'jednostka', 'jednostki', 'jednostek', 'jednostek', 'jednostki', 'jednostek' ) === array_map( static fn( $x ) => zhr_okreg_plural( $x, 'jednostka', 'jednostki', 'jednostek' ), array( 1, 2, 5, 12, 22, 112 ) ), 'declension after a numeral' );

	// Recording mapping: nothing is lost silently.
	$unit_map = zhr_okreg_registry_map( json_decode( $recording, true ) );
	$ids_of   = static fn( array $l ) => array_column( $l, 'id' );
	$by_id    = array_column( $unit_map['jednostki'], null, 'id' );
	$ok( array( '901', '902', '903', '904', '907', '909' ) === $ids_of( $unit_map['jednostki'] ), 'valid units (6)' );
	$ok( 3 === count( $unit_map['bledne'] ) && 'brak współrzędnych' === $unit_map['bledne'][0]['powod'] && '905' === $unit_map['bledne'][0]['id'] && 'brak identyfikatora albo nazwy' === $unit_map['bledne'][1]['powod'], 'no coordinates / no id / broken entry → report' );
	$ok( array( '906' ) === $ids_of( $unit_map['poza'] ), 'unit abroad → „poza Polską” report' );
	$ok( 1 === $unit_map['poprawione'] && array( '14' ) === $by_id['902']['woj'], 'longitude −338,99 corrected by 360° → 14' );
	$ok( 'https://spis-jednostek.zhr.pl/druzyna/2-przykladowa-druzyna-harcerek-zorza-2' === $by_id['902']['url'] && 'https://spis-jednostek.zhr.pl/druzyna/1-przykladowa-gromada-zuchow-lesne-ludki' === $by_id['901']['url'], 'page URL in the registry (with a counter when sg_url_qty > 1)' );
	$ok( '' === $by_id['907']['url'] && ! str_contains( $by_id['907']['nazwa'], '<' ) && str_contains( $by_id['907']['nazwa'], '& Spółka' ), 'bad slug → no link; tags stripped from the name' );
	$ok( 'harcerzy' === $by_id['909']['typ'] && 'gromady' === $by_id['901']['typ'] && 'wedrownicze' === $by_id['904']['typ'], 'types in the recording' );
	$ok( null === zhr_okreg_registry_map( array( 'status' => 'ERR' ) ) && null === zhr_okreg_registry_map( null ) && null === zhr_okreg_registry_map( array( 'status' => 'OK' ) ), 'unknown format → null' );
	$ok( array( 'id', 'nazwa', 'url', 'typ', 'woj', 'lat', 'lng', 'miasto', 'km' ) === array_keys( $by_id['901'] ), 'we store only id, name, URL, type, voivodeships, position and nearest town' );

	// Towns: the registry has only coordinates (T465 M2). Up to 5 km = in the town, further = with the distance.
	$ok( count( zhr_okreg_towns() ) > 950 && array() === array_filter( zhr_okreg_towns(), static fn( $t ) => ! isset( zhr_okreg_voivodeships()[ $t[3] ] ) || $t[1] < 49 || $t[1] > 55 || $t[2] < 14 || $t[2] > 24.2 ), 'towns: complete list, coordinates in Poland, known voivodeship codes' );
	$ok( abs( zhr_okreg_distance( 52.23, 21.012, 50.062, 19.937 ) - 252 ) < 3, 'distance Warszawa–Kraków ≈ 252 km' );
	$ok(
		array(
			'miasto' => 'Warszawa',
			'km'     => 0,
		) === zhr_okreg_nearest_town( 52.24, 21.02 ) && array(
			'miasto' => 'Zakopane',
			'km'     => 7,
		) === zhr_okreg_nearest_town( 49.236, 19.955 ),
		'nearest town: name, over 5 km also the distance'
	);
	$near = zhr_okreg_towns_without_units( $unit_map['jednostki'], array( '14' ) );
	$ok( ! isset( $near['Warszawa'] ) && ! isset( $near['Kraków'] ) && isset( $near['Radom'] ) && 3 === count( $near['Radom'] ) && $near['Radom'][0][1] <= $near['Radom'][1][1] && array() === zhr_okreg_towns_without_units( array( array( 'id' => '1' ) ), array( '14' ) ), 'towns without units: three nearest in order, only selected voivodeships, copy without coordinates → none' );
	$split = zhr_okreg_district_units(
		array(
			'jednostki' => array(
				array(
					'nazwa' => 'Przykładowy Hufiec Harcerzy',
					'typ'   => 'inne',
					'woj'   => array( '14' ),
				),
				array(
					'nazwa' => 'Przykładowa Grupa',
					'typ'   => 'inne',
					'woj'   => array( '14' ),
				),
			),
		),
		array( '14' )
	);
	$ok( array( 'hufce', 'inne' ) === array_keys( $split ), 'hufce and związki separate from other units' );

	// Settings: only known voivodeship codes.
	$o = zhr_okreg_sanitize( array( 'wojewodztwa' => array( '14', '99', '<b>', '02', array( 'x' ) ) ) );
	$ok( array( '02', '14' ) === $o['wojewodztwa'], 'wojewodztwa: only known codes' );
	$ok( array() === zhr_okreg_sanitize( array() )['wojewodztwa'], 'wojewodztwa: missing = empty list' );

	// Block without voivodeships: guest sees nothing, administrator sees a hint.
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array() ) );
	$ok( '' === trim( $render() ) && 0 === $queries, 'no voivodeships: guest sees nothing, no request to the registry' );
	wp_set_current_user( $admin );
	$ok( str_contains( $render(), 'Uzupełnij w Ustawieniach okręgu' ), 'no voivodeships: administrator hint' );
	wp_set_current_user( 0 );

	// A page view never queries the registry: without a copy it schedules a background fetch; only WP-Cron fetches.
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'wojewodztwa' => array( '14' ) ) ) );
	$ok( 1 === count( $singles() ), 'voivodeship change → background fetch scheduled immediately' );
	wp_clear_scheduled_hook( ZHR_OKREG_REGISTRY_CRON );
	$h0 = $render();
	$ok( 0 === $queries && str_contains( $h0, 'chwilowo niedostępna' ) && 1 === count( $singles() ), 'no copy: view without a request, fetch scheduled in the background' );
	$render();
	$ok( 0 === $queries && 1 === count( $singles() ), 'next view: no request, no duplicate event' );
	$layout_first = false;
	$watch        = static function () use ( &$layout_first ) {
		$layout_first = is_array( get_option( 'zhr_okreg_unit_map' ) );
	};
	add_action( 'add_option_zhr_okreg_spis', $watch );
	$cron();
	remove_action( 'add_option_zhr_okreg_spis', $watch );
	$ok( $layout_first, 'map: layout ready before visitors get the new units' );
	$ok( 1 === $queries && is_array( get_option( 'zhr_okreg_spis' ) ) && '' === zhr_okreg_registry_error(), 'WP-Cron fetches and stores the copy' );
	wp_clear_scheduled_hook( ZHR_OKREG_REGISTRY_CRON );
	$h = $render();
	// No result: the chorągiew addresses from the settings (T465 M2).
	$with_role = static fn( $o ) => array(
		'role' => array(
			array(
				'funkcja' => 'komendantka_harcerek',
				'email'   => 'harcerki@okreg-przykladowy.invalid',
			),
		),
	) + (array) $o;
	add_filter( 'option_' . ZHR_OKREG_OPTION, $with_role );
	$ok( 1 === preg_match( '#zo-units__empty" hidden>.*mailto:harcerki@okreg-przykladowy\.invalid.*zo-units__reset#s', html_entity_decode( $render() ) ), 'empty result: chorągiew address and the reset button' );
	remove_filter( 'option_' . ZHR_OKREG_OPTION, $with_role );
	$render();
	$ok( 1 === $queries && array() === $singles(), 'views with a copy: zero requests and events' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'wojewodztwa' => array( '14' ) ) ) );
	$ok( array() === $singles(), 'settings save without a voivodeship change → no fetch' );
	$ok( str_contains( $h, 'Razem: 4 jednostki (województwo: mazowieckie).' ), 'summary with declension and voivodeship' );
	$ok( str_contains( $h, '<nav class="zo-jednostki__rodzaje zo-units__type-nav" aria-label="Rodzaje jednostek">' ) && str_contains( $h, 'href="#jednostki-gromady"' ) && str_contains( $h, '<h2 id="jednostki-gromady"' ) && str_contains( $h, 'aria-labelledby="jednostki-harcerek"' ), 'navigation by type, headings with anchors' );
	$ok( 4 === substr_count( $h, '<li class="zo-jednostka zo-unit"' ) && ! str_contains( $h, 'Wędrownicz' ) && ! str_contains( $h, 'jednostki-wedrownicze' ), 'only units from the selected voivodeship (4 cards)' );
	$ok( str_contains( $h, 'zuchy zuchenki' ) && str_contains( $h, '<p class="zo-unit__town">' ) && str_contains( $h, 'data-nearest=' ) && str_contains( $h, 'zo-units__reset' ), 'cards: words people type, town; nearest units for towns without one' );
	// Map (0.15.0): towns with units to join, in the directory as buttons for the script, in the block as links; no request.
	$ok( str_contains( $h, '<details class="zo-units__map">' ) && str_contains( $h, '<button type="button" data-town="' ) && str_contains( $h, 'viewBox="-4 -4 1008 ' ), 'directory: map with town buttons' );
	$ok( 4 === substr_count( $h, ' data-town="' ) - substr_count( $h, '<button type="button" data-town="' ), 'cards carry their town for the exact filter' );
	$map_data = get_option( 'zhr_okreg_spis' );
	$towns    = zhr_okreg_map_towns( zhr_okreg_district_units( $map_data, array( '14' ) ) );
	$ok( 4 === array_sum( array_column( $towns, 'n' ) ), 'map: every group and troop counted once' );
	$parent                     = $map_data['jednostki'][0];
	$parent['nazwa']            = 'Przykładowy Hufiec Harcerek';
	$parent['typ']              = 'inne';
	$with_parent                = $map_data;
	$with_parent['jednostki'][] = $parent;
	$ok( zhr_okreg_map_towns( zhr_okreg_district_units( $with_parent, array( '14' ) ) ) === $towns, 'map: a hufiec is not counted' );
	$saved_layout = get_option( 'zhr_okreg_unit_map' );
	$render();
	$ok( is_array( $saved_layout ) && get_option( 'zhr_okreg_unit_map' ) === $saved_layout, 'map: layout saved with the fetch, not counted again on a view' );
	$map_page   = (int) wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Jednostki – test mapy',
		)
	);
	$with_pages = static fn( $o ) => array( 'strony' => array( 'jednostki' => $map_page ) ) + (array) $o;
	add_filter( 'option_' . ZHR_OKREG_OPTION, $with_pages );
	$block      = do_blocks( '<!-- wp:zhr-okreg/unit-map {"field":true,"dark":true} /-->' );
	$m_only     = do_blocks( '<!-- wp:zhr-okreg/unit-map {"field":true,"map":false} /-->' );
	remove_filter( 'option_' . ZHR_OKREG_OPTION, $with_pages );
	wp_delete_post( $map_page, true );
	$first = (string) array_key_first( $towns );
	$ok( str_contains( $block, 'miejscowosc=' . rawurlencode( $first ) ) && str_contains( $block, 'is-dark is-boxed' ) && str_contains( $block, '4 gromady i drużyny w ' ) && ! str_contains( $block, '<button type="button"' ), 'block: links to the directory, note with declension' );
	$ok( str_contains( $m_only, 'name="miejscowosc"' ) && ! str_contains( $m_only, '<svg' ) && ( get_option( 'permalink_structure' ) || str_contains( $m_only, 'name="page_id"' ) ), 'field only: GET form, keeps the query of a plain permalink' );
	$ok( 1 === $queries, 'map: no request to the registry' );
	// Marker rule: at least 44 px between centres and no label on another marker or label, on the narrowest phone.
	$check_layout = static function ( array $points, $height, $all_labels ) use ( $ok ) {
		$placed = zhr_okreg_map_place( $points, $height );
		$ok( zhr_okreg_map_place( $points, $height ) === $placed, 'placement: the same towns give the same map' );
		foreach ( $placed as $a => $p ) {
			$ok( ! $all_labels || $p[3], "placement: label of $a fits" );
			$box = zhr_okreg_map_label_box( $p, mb_strlen( zhr_okreg_map_label( $a ) ) * 7.4 + 2 );
			$ok( $box[0] >= -8.1 && $box[2] <= ZHR_OKREG_MAP_WIDTH + 8.1, "placement: label of $a does not widen the page, also when hidden" );
			foreach ( $placed as $b => $q ) {
				if ( $a === $b ) {
					continue;
				}
				$ok( hypot( $p[0] - $q[0], $p[1] - $q[1] ) >= 44, "placement: $a and $b at least 44 px apart" );
				$box = zhr_okreg_map_label_box( $p, mb_strlen( zhr_okreg_map_label( $a ) ) * 7.4 + 2 );
				$ok( ! $p[3] || zhr_okreg_map_overlap( $box, array( $q[0] - 16, $q[1] - 16, $q[0] + 16, $q[1] + 16 ) ) < 12, "placement: label of $a clear of $b" );
			}
		}
	};
	// A tight row (two towns 11 px apart, like neighbours on a phone) and a crowd of 25 towns.
	$check_layout(
		array(
			'Przykładów Małopolski' => array( 65, 135 ),
			'Przykładowice'         => array( 54, 138 ),
			'Przykładów'            => array( 97, 140 ),
			'Wzorów'                => array( 126, 136 ),
			'Wzorowice'             => array( 156, 137 ),
			'Próbna'                => array( 178, 144 ),
			'Próbno'                => array( 34, 96 ),
			'Testowo'               => array( 105, 43 ),
			'Testów'                => array( 148, 102 ),
		),
		326,
		true
	);
	$crowd = array();
	for ( $i = 0; $i < 25; $i++ ) {
		$crowd[ 'Przykładowice Wielkie ' . chr( 65 + $i ) ] = array( 60 + ( $i * 37 ) % 160, 60 + ( $i * 53 ) % 190 );
	}
	$check_layout( $crowd, 326, false );
	// Two wide voivodeships make a low map: with 30 towns it must grow, 30 markers do not fit in 175 px.
	$many = array();
	for ( $i = 0; $i < 30; $i++ ) {
		$many[] = array(
			'miasto' => 'Osada ' . ( $i + 1 ),
			'km'     => 0,
			'lat'    => 49.4 + ( $i * 7 % 30 ) / 25,
			'lng'    => 19.4 + $i * .11,
		);
	}
	zhr_okreg_map_html( array( 'gromady' => $many ), array( '12', '18' ) );
	$placed = array_values( get_option( 'zhr_okreg_unit_map' )['layout'] );
	$gap    = INF;
	foreach ( $placed as $a => $p ) {
		foreach ( array_slice( $placed, $a + 1 ) as $q ) {
			$gap = min( $gap, hypot( $p[0] - $q[0], $p[1] - $q[1] ) );
		}
	}
	update_option( 'zhr_okreg_unit_map', $saved_layout, false );
	$ok( 30 === count( $placed ) && $gap >= 44, 'map: 30 towns on a low map at least 44 px apart, not ' . round( $gap, 1 ) );
	$old_copy = get_option( 'zhr_okreg_spis' );
	update_option( 'zhr_okreg_spis', array_merge( $old_copy, array( 'jednostki' => array_map( static fn( $j ) => array_diff_key( $j, array_flip( array( 'lat', 'lng', 'miasto', 'km' ) ) ), $old_copy['jednostki'] ) ) ), false );
	$ok( str_contains( $render(), 'Razem: 4' ) && 1 === count( $singles() ) && 1 === $queries, 'copy from before 0.14.0: shown without towns, new fetch scheduled' );
	update_option( 'zhr_okreg_spis', $old_copy, false );
	wp_clear_scheduled_hook( ZHR_OKREG_REGISTRY_CRON );
	$ok( strpos( $h, '1 Przykładowa Gromada' ) < strpos( $h, '8 Przykładowa Gromada' ), 'natural sort' );
	$ok( ! str_contains( $h, '<script' ) && str_contains( $h, 'Zuchów &amp; Spółka</span>' ) && 3 === substr_count( $h, 'Profil w spisie ZHR' ) && str_contains( $h, 'href="https://spis-jednostek.zhr.pl/druzyna/2-przykladowa-druzyna-harcerek-zorza-2"' ), 'escaping; unit without a link as text' );
	$ok( ! str_contains( $h, 'target=' ) && str_contains( $h, 'Stan na: <time datetime=' ) && ! str_contains( $h, 'zhr-okreg-brak' ), 'links in the same tab, „Stan na”, guest without hints' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'wojewodztwa' => array( '12' ) ) ) );
	$saved_layout = get_option( 'zhr_okreg_unit_map' );
	$h12          = $render();
	$ok( get_option( 'zhr_okreg_unit_map' ) === $saved_layout, 'map: layout of other voivodeships counted when the settings are saved, not on a view' );
	$ok( ! str_contains( $h12, '<nav' ) && str_contains( $h12, 'Razem: 1 jednostka' ), 'one group → no navigation' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'wojewodztwa' => array( '12', '14' ) ) ) );
	$ok( str_contains( $render(), 'Razem: 5 jednostek (województwa: małopolskie, mazowieckie).' ), 'several voivodeships' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'wojewodztwa' => array( '20' ) ) ) );
	$ok( str_contains( $render(), 'nie ma jeszcze jednostek z tego obszaru' ), 'voivodeship without units' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'wojewodztwa' => array( '14' ) ) ) );

	// Errors: the last good copy stays, the reason is stored, the next attempt only after an hour.
	$backup      = get_option( 'zhr_okreg_spis' );
	$error_cases = array(
		'chwilowo nie odpowiada'      => new WP_Error( 'http_request_failed', 'timeout' ),
		'chwilowo nie odpowiada '     => $json( '', 503 ),
		'błędem HTTP 404'             => $json( 'nie ma', 404 ),
		'nieznanym formacie'          => $json( '{"status":"ERR"}' ),
		'nieznanym formacie '         => $json( substr( $recording, 0, 500 ) ),
		'podejrzanie mało jednostek'  => $json( '{"status":"OK","list":[{"id_scout_group":"1","sg_url":"a","sg_url_qty":"1","sg_name":"Przykładowa Drużyna Harcerzy","sg_lat":"52.23","sg_lng":"21.01"}]}' ),
		'podejrzanie mało jednostek ' => $json( '{"status":"OK","list":[]}' ),
	);
	foreach ( $error_cases as $description => $bad_value ) {
		wp_clear_scheduled_hook( ZHR_OKREG_REGISTRY_CRON );
		$response_body = $bad_value;
		$before        = $queries;
		$cron();
		$retry = $singles();
		$ok( $before + 1 === $queries && get_option( 'zhr_okreg_spis' ) === $backup && zhr_okreg_registry_data() === $backup && str_contains( zhr_okreg_registry_error(), trim( $description ) ), "error ($description) → previous copy, reason stored" );
		$ok( 1 === count( $retry ) && abs( $retry[0] - time() - HOUR_IN_SECONDS ) < 60 && $before + 1 === $queries, "error ($description) → retry in an hour, view without a request" );
	}
	delete_option( 'zhr_okreg_spis' );
	wp_clear_scheduled_hook( ZHR_OKREG_REGISTRY_CRON );
	$response_body = new WP_Error( 'http_request_failed', 'timeout' );
	$cron();
	$render();
	$ok( 1 === count( $singles() ) && $singles()[0] > time() + 50 * MINUTE_IN_SECONDS, 'no copy and an error: a view does not bring the retry forward' );
	update_option( 'zhr_okreg_spis', $backup, false );
	wp_set_current_user( $admin );
	$ok( str_contains( $render(), 'zhr-okreg-brak' ) && str_contains( $render(), 'Razem: 4 jednostki' ), 'administrator: list from the copy + error reason' );
	wp_set_current_user( 0 );
	$ok( ! str_contains( $render(), 'zhr-okreg-brak' ), 'guest does not see the error reason' );

	// A copy older than 30 days is not shown.
	update_option( 'zhr_okreg_spis', array_merge( $backup, array( 'czas' => time() - 31 * DAY_IN_SECONDS ) ), false );
	$ok( null === zhr_okreg_registry_data() && str_contains( $render(), 'chwilowo niedostępna' ) && ! str_contains( $render(), 'Stan na' ), 'copy older than 30 days → unavailable' );
	update_option( 'zhr_okreg_spis', array_merge( $backup, array( 'czas' => time() - 29 * DAY_IN_SECONDS ) ), false );
	$ok( is_array( zhr_okreg_registry_data() ), 'copy from 29 days ago → shown' );

	// „Pobierz spis teraz”: the retry in an hour is replaced by an immediate fetch, WP-Cron started right away.
	zhr_okreg_registry_schedule( HOUR_IN_SECONDS );
	$response_body  = $json( $recording );
	$before         = $queries;
	$before_spawned = $spawned;
	delete_transient( 'doing_cron' );
	$result = zhr_okreg_registry_refresh();
	$retry  = $singles();
	$ok( $before === $queries && 1 === count( $retry ) && $retry[0] <= time() && $before_spawned + 1 === $spawned && str_contains( $result, 'zlecone' ), '„Pobierz spis teraz”: event immediately, WP-Cron started, no request during the administrator request' );
	$cron();
	$ok( $before + 1 === $queries && '' === zhr_okreg_registry_error() && time() - get_option( 'zhr_okreg_spis' )['czas'] < 5, 'after sync: new data, error cleared' );
	$ok( false === has_action( 'admin_post_nopriv_zhr_okreg_odswiez_spis' ) && false !== has_action( 'admin_post_zhr_okreg_odswiez_spis' ), 'refresh only for logged-in users (admin_post), no nopriv' );

	// Profiles: a background event after a successful list fetch; only district units with a registry URL, no network at render time.
	$profiles_event = static fn() => array_filter( array_keys( (array) _get_cron_array() ), static fn( $t ) => isset( _get_cron_array()[ $t ][ ZHR_OKREG_PROFILES_CRON ] ) );
	$ok( (bool) $profiles_event(), 'profile fetch scheduled after the list fetch' );
	add_filter( 'zhr_okreg_karty_pauza', '__return_zero' );
	wp_clear_scheduled_hook( ZHR_OKREG_PROFILES_CRON );
	do_action( ZHR_OKREG_PROFILES_CRON );
	sort( $profiles_url );
	$ok( array( '1-przykladowa-gromada-zuchow-lesne-ludki', '2-przykladowa-druzyna-harcerek-zorza-2', '9-pwdh-ognik' ) === $profiles_url, 'profiles: 3 district units with a URL (URL with -2), without the unit lacking a URL and units outside the voivodeships' );
	$profiles = zhr_okreg_profiles();
	$ok( array( 901, 902 ) === array_keys( $profiles ) && 'Przykładowy Hufiec Harcerzy Bór' === $profiles['901']['hufiec'] && '' === $profiles['902']['email'], 'mapping: tags stripped, bad e-mail skipped, error 500 without a profile' );
	$ok( array( 'https://www.facebook.com/przykladowa.gromada', 'https://www.instagram.com/przykladowa', 'https://przykladowa-gromada.example.invalid/', 'https://tiktok.com/@przykladowa' ) === array_keys( $profiles['901']['linki'] ) && array( 'Facebook', 'Instagram', 'przykladowa-gromada.example.invalid', 'TikTok' ) === array_values( $profiles['901']['linki'] ), 'links: only http(s) with a domain, no duplicates, at most 4, service labels and site domain' );
	$ok( ! str_contains( wp_json_encode( zhr_okreg_profiles_saved() ), 'Przykładowy-Testowy' ) && ! str_contains( wp_json_encode( zhr_okreg_profiles_saved() ), '999' ), 'first name, last name and phone of the troop leader (if present in the response) are not stored' );
	$profiles_url = array();
	$before       = $queries;
	$hk           = $render();
	do_action( ZHR_OKREG_PROFILES_CRON );
	$ok( array() === $profiles_url && $before === $queries, 'view and repeated run within a day: zero requests' );
	$hd = html_entity_decode( $hk, ENT_QUOTES );
	$ok( str_contains( $hd, 'href="mailto:gromada.lesne@example.invalid">gromada.lesne@example.invalid</a>' ) && ! str_contains( $hk, 'gromada.lesne@example.invalid' ), 'e-mail shown as a mailto link, encoded with entities (protection against harvesting, readable for screen readers)' );
	$ok( 1 === substr_count( $hk, '<!--email_off--><p class="zo-jednostka__email zo-unit__email">' ) && 1 === substr_count( $hk, '</p><!--/email_off-->' ) && 1 === substr_count( $hk, 'email_off-->' ) - 1 && ! str_starts_with( trim( $hk ), '<!--email_off-->' ), 'e-mail in Cloudflare email_off markers only around the address (whole block without a second pair)' );
	$ok( str_contains( $hk, '<p class="zo-jednostka__nadrzedna zo-unit__parent">Przykładowy Hufiec Harcerzy Bór</p>' ) && str_contains( $hk, '>Facebook<span class="screen-reader-text"> – 1 Przykładowa Gromada Zuchów Leśne Ludki</span></a>' ) && str_contains( $hk, '>przykladowa-gromada.example.invalid<span' ) && ! str_contains( $hk, 'YouTube' ) && ! str_contains( $hk, 'javascript:' ), 'card: parent unit, links with the unit name for screen readers' );
	$ok( str_contains( $hk, '<span class="zo-jednostka__nr zo-unit__number">1</span>' ) && str_contains( $hk, '<p class="zo-jednostka__rodzaj zo-unit__type">Gromada zuchowa</p>' ) && ! str_contains( $hk, 'Przykładowy-Testowy' ), 'card: unit number, type; no troop leader data' );
	$ok( 1 === preg_match( '/<div class="zo-jednostki__pasek zo-units__bar" role="search" aria-label="Jednostki" hidden>/', $hk ) && str_contains( $hk, '<label for="zo-jednostki-' ) && str_contains( $hk, 'role="status"' ) && str_contains( $hk, 'aria-pressed="true">Wszystkie <span class="zo-jednostki__ile zo-units__count">4</span>' ) && wp_script_is( 'zhr-okreg-jednostki-view-script', 'enqueued' ), 'search: hidden without JS, label, live region, type buttons, script only with the block' );
	// Error on the next fetch: the previous profile stays.
	$saved                  = zhr_okreg_profiles_saved();
	$saved['901']['proba']  = time() - DAY_IN_SECONDS;
	$saved['901']['hufiec'] = 'Stary Hufiec';
	update_option( 'zhr_okreg_spis_karty', $saved, false );
	$profiles_response['1-przykladowa-gromada-zuchow-lesne-ludki'] = new WP_Error( 'http_request_failed', 'timeout' );
	do_action( ZHR_OKREG_PROFILES_CRON );
	$ok( array( '1-przykladowa-gromada-zuchow-lesne-ludki' ) === $profiles_url && 'Stary Hufiec' === zhr_okreg_profiles()['901']['hufiec'] && zhr_okreg_profiles_saved()['901']['proba'] > time() - 60, 'profile error: previous one stays, next attempt in a day' );
	$profiles_response    = json_decode( (string) file_get_contents( __DIR__ . '/data/unit-profiles.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik testu.
	$saved                = zhr_okreg_profiles_saved();
	$saved['901']['czas'] = time() - 31 * DAY_IN_SECONDS;
	update_option( 'zhr_okreg_spis_karty', $saved, false );
	$ok( ! isset( zhr_okreg_profiles()['901'] ), 'profile older than 30 days is not shown' );
	$saved['901']['proba'] = 0;
	update_option( 'zhr_okreg_spis_karty', $saved, false );
	do_action( ZHR_OKREG_PROFILES_CRON );
	// „Pokazuj kontakt e-mail” switch: on by default; turning it off removes addresses from the database, turning it on fetches them again.
	$ok( zhr_okreg_show_email() && 1 === zhr_okreg_sanitize( array( 'wojewodztwa' => array( '14' ) ) )['spis_email'], 'e-mail shown by default' );
	update_option(
		ZHR_OKREG_OPTION,
		zhr_okreg_sanitize(
			array(
				'wojewodztwa' => array( '14' ),
				'spis_email'  => '0',
			)
		)
	);
	$hk = $render();
	$ok( ! zhr_okreg_show_email() && ! str_contains( wp_json_encode( zhr_okreg_profiles_saved() ), 'gromada.lesne@' ) && '' === zhr_okreg_profiles_saved()['901']['email'] && ! str_contains( $hk, 'mailto:' ) && str_contains( $hk, 'nazwy i linki podały' ), 'off: addresses removed from the database, no mailto, links stay' );
	$ok( 1 === count( $profiles_event() ) && abs( current( $profiles_event() ) - time() - MINUTE_IN_SECONDS ) < 10, 'off: one more run in a minute' );
	$ok( 0 === zhr_okreg_sanitize( array( 'wojewodztwa' => array( '14' ) ) )['spis_email'], 'save without the field (e.g. from code) keeps it off' );
	do_action( ZHR_OKREG_PROFILES_CRON );
	$ok( '' === zhr_okreg_profiles_saved()['901']['email'], 'off: fetching does not store addresses' );
	$saved                 = zhr_okreg_profiles_saved();
	$saved['901']['email'] = 'gromada.lesne@example.invalid'; // Written by a run that began before the switch was turned off.
	update_option( 'zhr_okreg_spis_karty', $saved, false );
	do_action( ZHR_OKREG_PROFILES_CRON );
	$ok( '' === zhr_okreg_profiles_saved()['901']['email'], 'off: the next run removes addresses written back by an earlier one' );
	wp_clear_scheduled_hook( ZHR_OKREG_PROFILES_CRON );
	$profiles_url = array();
	update_option(
		ZHR_OKREG_OPTION,
		zhr_okreg_sanitize(
			array(
				'wojewodztwa' => array( '14' ),
				'spis_email'  => '1',
			)
		)
	);
	$ok( (bool) $profiles_event(), 'on again: profile fetch scheduled' );
	do_action( ZHR_OKREG_PROFILES_CRON );
	$ok( 3 === count( $profiles_url ) && 'gromada.lesne@example.invalid' === zhr_okreg_profiles()['901']['email'], 'on again: profiles fetched anew, with address' );
	// Voivodeship change: profiles of units outside the district removed on the next run.
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'wojewodztwa' => array( '12' ) ) ) );
	do_action( ZHR_OKREG_PROFILES_CRON );
	$ok( array( 903 ) === array_keys( zhr_okreg_profiles_saved() ), 'other voivodeships: profiles outside the district removed' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'wojewodztwa' => array( '14' ) ) ) );
	do_action( ZHR_OKREG_PROFILES_CRON );
	remove_filter( 'zhr_okreg_karty_pauza', '__return_zero' );

	// Settings screen: registry section and voivodeship fields.
	wp_set_current_user( $admin );
	ob_start();
	zhr_okreg_settings_screen();
	$e = (string) ob_get_clean();
	$ok( str_contains( $e, 'Następne pobranie:' ) && str_contains( $e, 'id="spis"' ) && str_contains( $e, 'value="zhr_okreg_odswiez_spis"' ) && str_contains( $e, 'Jednostki bez położenia albo z błędnym (3)' ) && str_contains( $e, 'Jednostki poza granicami Polski (1)' ), 'screen: status, button, report of invalid units and units outside Poland' );
	$ok( 16 === substr_count( $e, 'name="' . ZHR_OKREG_OPTION . '[wojewodztwa][]"' ) && str_contains( $e, 'id="zhr-okreg-woj-14" name="' . ZHR_OKREG_OPTION . '[wojewodztwa][]" value="14" checked' ) && str_contains( $e, '<label for="zhr-okreg-woj-02">dolnośląskie</label>' ), 'screen: 16 fields with labels, selected ones checked' );
	$ok( str_contains( $e, 'id="zhr-okreg-spis-email" name="' . ZHR_OKREG_OPTION . '[spis_email]" value="1" aria-describedby="zhr-okreg-spis-email-opis" checked' ) && str_contains( $e, 'Profile jednostek (jednostka nadrzędna, e-mail, linki): pobrane 2 z 4' ), 'screen: e-mail switch (on), profile status' );
	wp_set_current_user( 0 );

	// Plugin deletion: downloaded copies go, the district settings stay.
	$uninstall = WP_PLUGIN_DIR . '/zhr-okreg-ustawienia/uninstall.php';
	$ok( is_readable( $uninstall ), 'uninstall.php exists' );
	update_option( 'zhr_okreg_events', array( 'czas' => time() ), false );
	update_option( 'zhr_okreg_arkusz_test', array( 'czas' => time() ), false );
	set_transient( 'zhr_okreg_arkusz_test', array( 'czas' => time() ), HOUR_IN_SECONDS );
	define( 'WP_UNINSTALL_PLUGIN', 'zhr-okreg-ustawienia/zhr-okreg-ustawienia.php' );
	require $uninstall;
	foreach ( array( 'zhr_okreg_spis', 'zhr_okreg_spis_stan', 'zhr_okreg_spis_karty', 'zhr_okreg_unit_map', 'zhr_okreg_events', 'zhr_okreg_arkusz_test' ) as $copy ) {
		$ok( false === get_option( $copy ), "uninstall: $copy deleted" );
	}
	$ok( false === get_transient( 'zhr_okreg_arkusz_test' ) && array( '14' ) === zhr_okreg_selected_voivodeships(), 'uninstall: sheet cache deleted, settings stay' );
} finally {
	remove_filter( 'pre_http_request', $http_filter, 10 );
	$cleanup();
	wp_schedule_event( time(), 'twicedaily', ZHR_OKREG_REGISTRY_CRON ); // As after the plugin init.
	if ( null === $previous ) {
		delete_option( ZHR_OKREG_OPTION );
	} else {
		update_option( ZHR_OKREG_OPTION, $previous );
	}
}
WP_CLI::success( "OK $n" );
