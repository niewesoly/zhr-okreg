<?php
/**
 * List of units from the ZHR unit registry (Spis jednostek, spis-jednostek.zhr.pl): fetched on the server in the background
 * (WP-Cron), assigned to voivodeships by coordinates (PRG boundaries, data/voivodeships.json), last good copy, „Pobierz spis teraz”.
 * Displaying a page never queries the registry; it only reads the saved copy.
 * From the list: name, registry page URL, coordinates. From the public profile of the district units (separate event, in
 * batches): parent unit, contact e-mail (when „Pokazuj kontakt e-mail” is enabled) and links. The public profile has no
 * first name, last name or phone of the troop leader; we do not fetch them (the edit form behind login is out of scope).
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

const ZHR_OKREG_SPIS_URL      = 'https://spis-jednostek.zhr.pl/api/index.php/scoutGroup';
const ZHR_OKREG_REGISTRY_URL  = ZHR_OKREG_SPIS_URL;
const ZHR_OKREG_SPIS_STRONA   = 'https://spis-jednostek.zhr.pl/druzyna/';
const ZHR_OKREG_REGISTRY_PAGE = ZHR_OKREG_SPIS_STRONA;
/** How long we show the last good copy when the registry does not respond (units change rarely). */
const ZHR_OKREG_SPIS_KOPIA            = 30 * DAY_IN_SECONDS;
const ZHR_OKREG_REGISTRY_COPY_MAX_AGE = ZHR_OKREG_SPIS_KOPIA;
/** WP-Cron sync event (recurring twicedaily + single immediate / retry after an error). */
const ZHR_OKREG_SPIS_CRON     = 'zhr_okreg_spis_sync';
const ZHR_OKREG_REGISTRY_CRON = ZHR_OKREG_SPIS_CRON;
/** WP-Cron event for fetching unit profiles (after every successful list fetch; further batches every minute). */
const ZHR_OKREG_KARTY_CRON    = 'zhr_okreg_karty_sync';
const ZHR_OKREG_PROFILES_CRON = ZHR_OKREG_KARTY_CRON;
/** A profile is fetched again when the last attempt is older than this (the list is fetched every ~12 h). */
const ZHR_OKREG_KARTY_WIEK       = 20 * HOUR_IN_SECONDS;
const ZHR_OKREG_PROFILES_MAX_AGE = ZHR_OKREG_KARTY_WIEK;
/** Maximum number of seconds one profile-fetching run takes (the PHP time limit on hosting is sometimes 30 s). */
const ZHR_OKREG_KARTY_PRZEBIEG       = 20;
const ZHR_OKREG_PROFILES_RUN_SECONDS = ZHR_OKREG_KARTY_PRZEBIEG;

add_action( ZHR_OKREG_REGISTRY_CRON, 'zhr_okreg_spis_pobierz' );
add_action( ZHR_OKREG_PROFILES_CRON, 'zhr_okreg_karty_pobierz' );
add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( ZHR_OKREG_REGISTRY_CRON ) ) {
			wp_schedule_event( time(), 'twicedaily', ZHR_OKREG_REGISTRY_CRON );
		}
	}
);

/**
 * Background sync shortly (single event; WordPress does not duplicate it within 10 minutes).
 *
 * @param int $delay Delay in seconds.
 */
function zhr_okreg_registry_schedule( $delay = 0 ) {
	wp_schedule_single_event( time() + $delay, ZHR_OKREG_REGISTRY_CRON );
}

/** Voivodeship change in the settings (also the first save) → immediate background fetch. */
add_action(
	'update_option_' . ZHR_OKREG_OPTION,
	static function ( $old_value, $new_items ) {
		if ( ( (array) ( $old_value['wojewodztwa'] ?? array() ) ) !== ( (array) ( $new_items['wojewodztwa'] ?? array() ) ) ) {
			zhr_okreg_registry_schedule();
			$data = zhr_okreg_registry_data();
			if ( $data ) {
				zhr_okreg_map_html( zhr_okreg_district_units( $data, zhr_okreg_selected_voivodeships() ), zhr_okreg_selected_voivodeships() ); // Places the markers now, not during a visit.
			}
		}
		$was_on = ! array_key_exists( 'spis_email', (array) $old_value ) || ! empty( $old_value['spis_email'] );
		if ( $was_on && empty( $new_items['spis_email'] ) ) {
			zhr_okreg_profiles_clear( 'email' ); // Disabled: addresses are deleted from the database immediately, not only hidden.
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, ZHR_OKREG_PROFILES_CRON ); // A run in progress may still write them back.
		} elseif ( ! $was_on && ! empty( $new_items['spis_email'] ) ) {
			zhr_okreg_profiles_clear( 'proba' ); // Enabled: all profiles are fetched again (with addresses).
			wp_schedule_single_event( time(), ZHR_OKREG_PROFILES_CRON );
		}
	},
	10,
	2
);
add_action(
	'add_option_' . ZHR_OKREG_OPTION,
	static function ( $option, $new_items ) {
		if ( ! empty( $new_items['wojewodztwa'] ) ) {
			zhr_okreg_registry_schedule();
		}
	},
	10,
	2
);

/** Voivodeships: TERYT code => name (public data, shared by all districts). */
function zhr_okreg_voivodeships() {
	return array(
		'02' => 'dolnośląskie',
		'04' => 'kujawsko-pomorskie',
		'06' => 'lubelskie',
		'08' => 'lubuskie',
		'10' => 'łódzkie',
		'12' => 'małopolskie',
		'14' => 'mazowieckie',
		'16' => 'opolskie',
		'18' => 'podkarpackie',
		'20' => 'podlaskie',
		'22' => 'pomorskie',
		'24' => 'śląskie',
		'26' => 'świętokrzyskie',
		'28' => 'warmińsko-mazurskie',
		'30' => 'wielkopolskie',
		'32' => 'zachodniopomorskie',
	);
}

/** Unit types (groups in the list) in display order. */
function zhr_okreg_unit_types() {
	return array(
		'gromady'     => 'Gromady zuchowe',
		'harcerek'    => 'Drużyny harcerek',
		'harcerzy'    => 'Drużyny harcerzy',
		'wedrownicze' => 'Drużyny wędrownicze',
		'inne'        => 'Inne jednostki',
	);
}

/** Groups of the list in display order: unit types plus parent units, which are not something to join. */
function zhr_okreg_unit_groups() {
	$types = zhr_okreg_unit_types();
	$other = array_pop( $types );
	return $types + array(
		'hufce' => 'Hufce i związki drużyn',
		'inne'  => $other,
	);
}

/**
 * Unit type from its name: the registry list has no „typ” field. Parent units (hufce, szczepy, związki drużyn,
 * kręgi) first, because their names also contain „harcerek”, „zuchowych” etc.
 *
 * @param string $name_value Unit name.
 * @return string Key from zhr_okreg_unit_types().
 */
function zhr_okreg_unit_type( $name_value ) {
	$name_value = (string) $name_value;
	$n          = mb_strtolower( $name_value );
	// (*UCP): \b also at Polish letters („Okrągłego”, „Widnokrąg” are not krąg). Abbreviations: GZ, DH, DHek (case-sensitive).
	return match ( true ) {
		(bool) preg_match( '/(*UCP)\b(hufiec|szczep|związek (drużyn|gromad)|chorągiew|krąg harcerstwa)\b/u', $n ) => 'inne',
		(bool) preg_match( '/gromad|zuch/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*GZ(ek)?\b/u', $name_value ) => 'gromady',
		(bool) preg_match( '/wędrowni|wedrowni/u', $n ) => 'wedrownicze',
		(bool) preg_match( '/harcerek|harcerki|żeńsk/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*DHek\b/u', $name_value ) => 'harcerek',
		(bool) preg_match( '/harcerzy/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*DH\b/u', $name_value ) => 'harcerzy',
		default => 'inne',
	};
}

/** Voivodeship boundaries: code => {bbox: [minX, minY, maxX, maxY], pierscienie: [[[lng, lat], …], …]}. */
function zhr_okreg_boundaries() {
	static $boundaries = null;
	if ( null === $boundaries ) {
		$file       = plugin_dir_path( __DIR__ ) . 'data/voivodeships.json';
		$data       = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik lokalny wtyczki.
		$boundaries = is_array( $data['woj'] ?? null ) ? $data['woj'] : array();
	}
	return $boundaries;
}

/**
 * Whether the point lies inside the rings (even-odd rule: holes and polygon parts are handled automatically).
 *
 * @param float $x           Longitude.
 * @param float $y           Latitude.
 * @param array $rings Rings [[x, y], …].
 * @return bool
 */
function zhr_okreg_point_in_rings( $x, $y, array $rings ) {
	$w = false;
	foreach ( $rings as $r ) {
		$n = count( $r );
		for ( $i = 0, $j = $n - 1; $i < $n; $j = $i++ ) {
			list( $xi, $yi ) = $r[ $i ];
			list( $xj, $yj ) = $r[ $j ];
			if ( ( $yi > $y ) !== ( $yj > $y ) && $x < ( $xj - $xi ) * ( $y - $yi ) / ( $yj - $yi ) + $xi ) {
				$w = ! $w;
			}
		}
	}
	return $w;
}

/**
 * Codes of the voivodeships containing the point (usually one; right at a boundary the simplification may give two or zero).
 *
 * @param float $lat Latitude.
 * @param float $lng Longitude.
 * @return string[]
 */
function zhr_okreg_point_voivodeships( $lat, $lng ) {
	$codes = array();
	foreach ( zhr_okreg_boundaries() as $code => $w ) {
		list( $x1, $y1, $x2, $y2 ) = $w['bbox'];
		if ( $lng >= $x1 && $lng <= $x2 && $lat >= $y1 && $lat <= $y2 && zhr_okreg_point_in_rings( $lng, $lat, $w['pierscienie'] ) ) {
			$codes[] = str_pad( (string) $code, 2, '0', STR_PAD_LEFT ); // PHP turns the JSON keys „10”… into numbers.
		}
	}
	return $codes;
}

/** Polish towns: [[name, latitude, longitude, voivodeship code], …] (PRNG, see data/SOURCES.md). */
function zhr_okreg_towns() {
	static $towns = null;
	if ( null === $towns ) {
		$data  = json_decode( (string) file_get_contents( plugin_dir_path( __DIR__ ) . 'data/towns.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik lokalny wtyczki.
		$towns = is_array( $data['miasta'] ?? null ) ? $data['miasta'] : array();
	}
	return $towns;
}

/** Distance between two points in km (great circle). */
function zhr_okreg_distance( $lat1, $lng1, $lat2, $lng2 ) {
	$a = sin( deg2rad( $lat2 - $lat1 ) / 2 ) ** 2 + cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * sin( deg2rad( $lng2 - $lng1 ) / 2 ) ** 2;
	return 12742 * asin( min( 1, sqrt( $a ) ) );
}

/**
 * Nearest town of a unit: the registry has coordinates but no town.
 *
 * @param float $lat Latitude.
 * @param float $lng Longitude.
 * @return array{miasto: string, km: int} „km” 0 = in the town (up to 5 km from its centre).
 */
function zhr_okreg_nearest_town( $lat, $lng ) {
	$name = '';
	$best = INF;
	foreach ( zhr_okreg_towns() as $t ) {
		$km = zhr_okreg_distance( $lat, $lng, $t[1], $t[2] );
		if ( $km < $best ) {
			$best = $km;
			$name = $t[0];
		}
	}
	return array(
		'miasto' => $name,
		'km'     => $best <= 5 || INF === $best ? 0 : (int) round( $best ),
	);
}

/**
 * Towns of the voivodeships where no listed unit is: name => the three nearest units [[id, km], …].
 *
 * @param array    $units Listed units.
 * @param string[] $codes Voivodeship codes.
 * @return array<string, array<int, array{0: string, 1: int}>>
 */
function zhr_okreg_towns_without_units( array $units, array $codes ) {
	$units  = array_filter( $units, static fn( $j ) => isset( $j['lat'], $j['lng'] ) );
	$taken  = array_column( $units, 'miasto', 'miasto' );
	$result = array();
	foreach ( $units ? zhr_okreg_towns() : array() as $t ) {
		if ( isset( $taken[ $t[0] ] ) || ! in_array( (string) $t[3], $codes, true ) ) {
			continue;
		}
		$near = array();
		foreach ( $units as $j ) {
			$near[ $j['id'] ] = zhr_okreg_distance( $t[1], $t[2], $j['lat'], $j['lng'] );
		}
		asort( $near );
		foreach ( array_slice( $near, 0, 3, true ) as $id => $km ) {
			$result[ $t[0] ][] = array( (string) $id, max( 1, (int) round( $km ) ) );
		}
	}
	return $result;
}

/**
 * Registry response → units with voivodeships. External data: every field is checked, nothing is lost silently
 * (invalid ones and those outside Poland go to the admin report).
 *
 * @param mixed $data Decoded JSON.
 * @return array{jednostki: array, bledne: array, poza: array, poprawione: int}|null Null = unknown format.
 */
function zhr_okreg_registry_map( $data ) {
	if ( ! is_array( $data ) || 'OK' !== ( $data['status'] ?? '' ) || ! is_array( $data['list'] ?? null ) ) {
		return null;
	}
	$result = array(
		'jednostki'  => array(),
		'bledne'     => array(),
		'poza'       => array(),
		'poprawione' => 0,
	);
	foreach ( $data['list'] as $u ) {
		$u        = is_array( $u ) ? $u : array();
		$id       = (string) ( $u['id_scout_group'] ?? '' );
		$slug     = (string) ( $u['sg_url'] ?? '' );
		$how_many = (int) ( $u['sg_url_qty'] ?? 1 );
		$j        = array(
			'id'    => ctype_digit( $id ) ? $id : '',
			'nazwa' => mb_substr( sanitize_text_field( (string) ( $u['sg_name'] ?? '' ) ), 0, 200 ),
			'url'   => preg_match( '/^[a-z0-9-]+$/', $slug ) ? ZHR_OKREG_REGISTRY_PAGE . $slug . ( $how_many > 1 ? '-' . $how_many : '' ) : '',
		);
		$lat      = $u['sg_lat'] ?? '';
		$lng      = $u['sg_lng'] ?? '';
		if ( '' === $j['id'] || '' === $j['nazwa'] ) {
			$result['bledne'][] = $j + array( 'powod' => 'brak identyfikatora albo nazwy' );
			continue;
		}
		if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
			$result['bledne'][] = $j + array( 'powod' => 'brak współrzędnych' );
			continue;
		}
		$lat = (float) $lat;
		$lng = (float) $lng;
		if ( $lng < -180 || $lng > 180 ) { // The registry sometimes stores a longitude wrapped by 360° (map scrolled sideways).
			$lng = fmod( fmod( $lng + 180, 360 ) + 360, 360 ) - 180;
			++$result['poprawione'];
		}
		if ( abs( $lat ) > 90 ) {
			$result['bledne'][] = $j + array( 'powod' => 'błędne współrzędne' );
			continue;
		}
		$voivodeship = zhr_okreg_point_voivodeships( $lat, $lng );
		if ( ! $voivodeship ) {
			$result['poza'][] = $j;
			continue;
		}
		$result['jednostki'][] = $j + array(
			'typ' => zhr_okreg_unit_type( $j['nazwa'] ),
			'woj' => $voivodeship,
			'lat' => round( $lat, 3 ),
			'lng' => round( $lng, 3 ),
		) + zhr_okreg_nearest_town( $lat, $lng );
	}
	return $result;
}

/**
 * Fetches the registry and saves a copy (called by WP-Cron). On error keeps the previous copy, records the cause
 * and schedules a retry in an hour (stale-while-error).
 *
 * @return array|null Current copy (new or previous).
 */
function zhr_okreg_registry_fetch() {
	$backup    = get_option( 'zhr_okreg_spis', null );
	$response  = wp_safe_remote_get(
		ZHR_OKREG_REGISTRY_URL,
		array(
			'timeout'             => 10,
			'limit_response_size' => 2 * MB_IN_BYTES,
			'headers'             => array( 'Accept' => 'application/json' ),
		)
	);
	$code      = (int) wp_remote_retrieve_response_code( $response );
	$new_items = 200 === $code ? zhr_okreg_registry_map( json_decode( (string) wp_remote_retrieve_body( $response ), true ) ) : null;
	$before    = is_array( $backup ) ? count( $backup['jednostki'] ) : 0;
	$how_many  = $new_items ? count( $new_items['jednostki'] ) : 0;
	if ( $how_many > 0 && $how_many * 2 >= $before ) {
		zhr_okreg_map_html( zhr_okreg_district_units( $new_items, zhr_okreg_selected_voivodeships() ), zhr_okreg_selected_voivodeships() ); // Places the markers before visitors get the new units.
		$new_items['czas'] = time();
		update_option( 'zhr_okreg_spis', $new_items, false );
		update_option( 'zhr_okreg_spis_stan', array( 'blad' => '' ), false );
		wp_schedule_single_event( time(), ZHR_OKREG_PROFILES_CRON );
		return $new_items;
	}
	$error_text = match ( true ) {
		is_wp_error( $response ) || 0 === $code || $code >= 500 => 'Spis jednostek ZHR chwilowo nie odpowiada (albo serwer strony nie może się z nim połączyć).',
		200 !== $code => sprintf( 'Spis jednostek ZHR odpowiedział błędem HTTP %d.', $code ),
		null === $new_items => 'Spis jednostek ZHR oddał dane w nieznanym formacie.',
		default => sprintf( 'Spis jednostek ZHR oddał podejrzanie mało jednostek z położeniem w Polsce (%d, poprzednio %d).', $how_many, $before ),
	};
	update_option(
		'zhr_okreg_spis_stan',
		array(
			'blad' => $error_text,
			'czas' => time(),
		),
		false
	);
	zhr_okreg_registry_schedule( HOUR_IN_SECONDS );
	return is_array( $backup ) ? $backup : null;
}

/**
 * Registry data for display: only the saved copy, no queries to the registry. A copy older than ZHR_OKREG_REGISTRY_COPY_MAX_AGE
 * is not shown. No copy (e.g. first visit before WP-Cron) → fetch scheduled in the background; after an error the retry in an hour is enough.
 *
 * @return array|null
 */
function zhr_okreg_registry_data() {
	$data = get_option( 'zhr_okreg_spis', null );
	if ( '' === zhr_okreg_registry_error() && ! isset( $data['jednostki'][0]['miasto'] ) ) { // Also a copy from before 0.14.0, without towns.
		zhr_okreg_registry_schedule();
	}
	return ( is_array( $data ) && (int) ( $data['czas'] ?? 0 ) + ZHR_OKREG_REGISTRY_COPY_MAX_AGE > time() ) ? $data : null;
}

/**
 * Polish plural form after a numeral: 1 jednostka, 2–4 jednostki, 5 jednostek (12–14 jednostek, 22 jednostki).
 *
 * @param int    $n     Number.
 * @param string $one Form for 1.
 * @param string $few Form for 2–4.
 * @param string $many Form for 5+.
 * @return string
 */
function zhr_okreg_plural( $n, $one, $few, $many ) {
	if ( 1 === $n ) {
		return $one;
	}
	return ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 12 || $n % 100 > 14 ) ) ? $few : $many;
}

/** Last sync error ('' when the last attempt succeeded). */
function zhr_okreg_registry_error() {
	return (string) ( get_option( 'zhr_okreg_spis_stan', array() )['blad'] ?? '' );
}

/** Voivodeships selected in the settings (codes). */
function zhr_okreg_selected_voivodeships() {
	return array_values( array_map( 'strval', (array) ( zhr_okreg_settings()['wojewodztwa'] ?? array() ) ) );
}

/**
 * Units from the selected voivodeships, grouped by type and sorted in Polish order.
 *
 * @param array    $data Data from zhr_okreg_registry_data().
 * @param string[] $codes Voivodeship codes.
 * @return array<string, array> Group => units (non-empty groups only).
 */
function zhr_okreg_district_units( array $data, array $codes ) {
	$groups = array_fill_keys( array_keys( zhr_okreg_unit_groups() ), array() );
	foreach ( $data['jednostki'] as $j ) {
		if ( array_intersect( $j['woj'], $codes ) ) {
			// Parent units have their own group; the stored type stays „inne”.
			$parent                                    = 'inne' === $j['typ'] && preg_match( '/(*UCP)\b(hufiec|szczep|związek (drużyn|gromad))\b/iu', $j['nazwa'] );
			$groups[ $parent ? 'hufce' : $j['typ'] ][] = $j;
		}
	}
	$collator = class_exists( 'Collator' ) ? new Collator( 'pl_PL' ) : null;
	if ( $collator ) {
		$collator->setAttribute( Collator::NUMERIC_COLLATION, Collator::ON );
	}
	foreach ( $groups as &$g ) {
		usort( $g, static fn( $a, $b ) => $collator ? $collator->compare( $a['nazwa'], $b['nazwa'] ) : strnatcasecmp( $a['nazwa'], $b['nazwa'] ) );
	}
	unset( $g );
	return array_filter( $groups );
}

/**
 * „Pobierz spis teraz”: immediate background fetch (WP-Cron triggered right away, without waiting for the next visit).
 *
 * @return string Message for the administrator.
 */
function zhr_okreg_registry_refresh() {
	wp_clear_scheduled_hook( ZHR_OKREG_REGISTRY_CRON ); // Also a pending retry after an error; the recurring event comes back on the next init.
	zhr_okreg_registry_schedule();
	spawn_cron();
	return 'Pobieranie spisu zlecone — trwa zwykle kilka sekund. Odśwież tę stronę, żeby zobaczyć wynik.';
}

add_action(
	'admin_post_zhr_okreg_odswiez_spis',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Brak uprawnień.' ), 403 );
		}
		check_admin_referer( 'zhr_okreg_odswiez_spis' );
		set_transient( 'zhr_okreg_spis_wynik_' . get_current_user_id(), zhr_okreg_registry_refresh(), 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=zhr-okreg&spis=1#spis' ) );
		exit;
	}
);

/** Whether to show (and store) unit e-mails. Yes by default; each district decides in the settings. */
function zhr_okreg_show_email() {
	$o = zhr_okreg_settings();
	return ! array_key_exists( 'spis_email', $o ) || ! empty( $o['spis_email'] );
}

/**
 * Links from the profile (one per line): only http(s) with a real domain, no duplicates, at most 4.
 *
 * @param string $text The sg_links field.
 * @return array<string, string> URL => label (service name or site domain).
 */
function zhr_okreg_unit_links( $text ) {
	$out = array();
	foreach ( preg_split( '/\s+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY ) as $l ) {
		$url  = esc_url_raw( preg_match( '#^https?://#i', $l ) ? $l : 'https://' . $l, array( 'http', 'https' ) );
		$host = preg_replace( '/^(www|m)\./', '', strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) );
		if ( '' === $url || ! preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $host ) || isset( $out[ $url ] ) ) {
			continue;
		}
		$out[ $url ] = match ( $host ) {
			'facebook.com', 'fb.com', 'fb.me' => 'Facebook',
			'instagram.com' => 'Instagram',
			'tiktok.com' => 'TikTok',
			'youtube.com', 'youtu.be' => 'YouTube',
			default => $host,
		};
		if ( count( $out ) >= 4 ) {
			break;
		}
	}
	return $out;
}

/**
 * Public unit profile (scoutGroup/get/…) → card data. Only these fields; the rest of the response is ignored.
 *
 * @param mixed $data Decoded JSON.
 * @return array{hufiec: string, email: string, linki: array}|null
 */
function zhr_okreg_profile_map( $data ) {
	$g = is_array( $data ) && is_array( $data['scout_group'] ?? null ) ? $data['scout_group'] : null;
	if ( ! $g ) {
		return null;
	}
	$email = sanitize_email( (string) ( $g['sg_email_main'] ?? '' ) );
	return array(
		'hufiec' => mb_substr( sanitize_text_field( (string) ( $g['parent_name'] ?? '' ) ), 0, 200 ),
		'email'  => ( zhr_okreg_show_email() && is_email( $email ) ) ? $email : '',
		'linki'  => zhr_okreg_unit_links( is_string( $g['sg_links'] ?? null ) ? $g['sg_links'] : '' ),
	);
}

/** District units (from the selected voivodeships) as a single list. */
function zhr_okreg_unit_list() {
	$data  = zhr_okreg_registry_data();
	$codes = zhr_okreg_selected_voivodeships();
	return ( $data && $codes ) ? array_merge( ...array_values( zhr_okreg_district_units( $data, $codes ) ) ) : array();
}

/**
 * Fetches the profiles of the district units (WP-Cron): one at a time, with a pause, for at most ZHR_OKREG_PROFILES_RUN_SECONDS s;
 * leaves the rest for the next run a minute later. Error = the previous profile stays. Profiles of units outside
 * the district are deleted.
 */
function zhr_okreg_profiles_fetch() {
	if ( ! zhr_okreg_show_email() ) {
		zhr_okreg_profiles_clear( 'email' ); // Addresses written back by a run that began before the switch was turned off.
	}
	$start    = time();
	$list     = zhr_okreg_unit_list();
	$profiles = array_intersect_key( zhr_okreg_profiles_saved(), array_flip( array_column( $list, 'id' ) ) );
	$pause    = (int) apply_filters( 'zhr_okreg_karty_pauza', 1 ); // Be polite to the registry server; tests set 0.
	$n        = 0;
	foreach ( $list as $j ) {
		if ( '' === $j['url'] || (int) ( $profiles[ $j['id'] ]['proba'] ?? 0 ) + ZHR_OKREG_PROFILES_MAX_AGE > time() ) {
			continue;
		}
		if ( time() - $start >= ZHR_OKREG_PROFILES_RUN_SECONDS ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, ZHR_OKREG_PROFILES_CRON );
			break;
		}
		if ( $n++ && $pause > 0 ) {
			sleep( $pause );
		}
		$response                      = wp_safe_remote_get(
			ZHR_OKREG_REGISTRY_URL . '/get/' . rawurlencode( substr( $j['url'], strlen( ZHR_OKREG_REGISTRY_PAGE ) ) ),
			array(
				'timeout'             => 5,
				'limit_response_size' => 64 * KB_IN_BYTES,
				'headers'             => array( 'Accept' => 'application/json' ),
			)
		);
		$new_page                      = 200 === (int) wp_remote_retrieve_response_code( $response ) ? zhr_okreg_profile_map( json_decode( (string) wp_remote_retrieve_body( $response ), true ) ) : null;
		$profiles[ $j['id'] ]          = ( $new_page ? $new_page + array( 'czas' => time() ) : ( $profiles[ $j['id'] ] ?? array() ) ) + array( 'proba' => 0 );
		$profiles[ $j['id'] ]['proba'] = time();
		update_option( 'zhr_okreg_spis_karty', $profiles, false ); // After each one: an interrupted run does not lose what was fetched.
	}
	update_option( 'zhr_okreg_spis_karty', $profiles, false );
}

/** Saved profiles: unit id => {hufiec, email, linki, czas, proba}. */
function zhr_okreg_profiles_saved() {
	$k = get_option( 'zhr_okreg_spis_karty', array() );
	return is_array( $k ) ? $k : array();
}

/**
 * Profiles for display: not older than ZHR_OKREG_REGISTRY_COPY_MAX_AGE, e-mail only when the toggle is on.
 *
 * @return array<string, array>
 */
function zhr_okreg_profiles() {
	$email = zhr_okreg_show_email();
	$out   = array();
	foreach ( zhr_okreg_profiles_saved() as $id => $k ) {
		if ( (int) ( $k['czas'] ?? 0 ) + ZHR_OKREG_REGISTRY_COPY_MAX_AGE > time() ) {
			$out[ (string) $id ] = array(
				'hufiec' => (string) ( $k['hufiec'] ?? '' ),
				'email'  => $email ? (string) ( $k['email'] ?? '' ) : '',
				'linki'  => (array) ( $k['linki'] ?? array() ),
			);
		}
	}
	return $out;
}

/**
 * Clears one field in all profiles ('email' after the toggle is turned off, 'proba' = fetch all again).
 *
 * @param string $field Field name.
 */
function zhr_okreg_profiles_clear( $field ) {
	$profiles = zhr_okreg_profiles_saved();
	foreach ( $profiles as &$k ) {
		$k[ $field ] = 'email' === $field ? '' : 0;
	}
	unset( $k );
	update_option( 'zhr_okreg_spis_karty', $profiles, false );
}
