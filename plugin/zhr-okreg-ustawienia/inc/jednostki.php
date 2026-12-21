<?php
/**
 * List of units from the ZHR unit registry (Spis jednostek, spis-jednostek.zhr.pl): fetched on the server in the background
 * (WP-Cron), assigned to voivodeships by coordinates (PRG boundaries, dane/wojewodztwa.json), last good copy, „Pobierz spis teraz”.
 * Displaying a page never queries the registry; it only reads the saved copy.
 * From the list: name, registry page URL, coordinates. From the public profile of the district units (separate event, in
 * batches): parent unit, contact e-mail (when „Pokazuj kontakt e-mail” is enabled) and links. The public profile has no
 * first name, last name or phone of the troop leader; we do not fetch them (the edit form behind login is out of scope).
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

const ZHR_OKREG_SPIS_URL    = 'https://spis-jednostek.zhr.pl/api/index.php/scoutGroup';
const ZHR_OKREG_SPIS_STRONA = 'https://spis-jednostek.zhr.pl/druzyna/';
/** How long we show the last good copy when the registry does not respond (units change rarely). */
const ZHR_OKREG_SPIS_KOPIA = 30 * DAY_IN_SECONDS;
/** WP-Cron sync event (recurring twicedaily + single immediate / retry after an error). */
const ZHR_OKREG_SPIS_CRON = 'zhr_okreg_spis_sync';
/** WP-Cron event for fetching unit profiles (after every successful list fetch; further batches every minute). */
const ZHR_OKREG_KARTY_CRON = 'zhr_okreg_karty_sync';
/** A profile is fetched again when the last attempt is older than this (the list is fetched every ~12 h). */
const ZHR_OKREG_KARTY_WIEK = 20 * HOUR_IN_SECONDS;
/** Maximum number of seconds one profile-fetching run takes (the PHP time limit on hosting is sometimes 30 s). */
const ZHR_OKREG_KARTY_PRZEBIEG = 20;

add_action( ZHR_OKREG_SPIS_CRON, 'zhr_okreg_spis_pobierz' );
add_action( ZHR_OKREG_KARTY_CRON, 'zhr_okreg_karty_pobierz' );
add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( ZHR_OKREG_SPIS_CRON ) ) {
			wp_schedule_event( time(), 'twicedaily', ZHR_OKREG_SPIS_CRON );
		}
	}
);

/**
 * Background sync shortly (single event; WordPress does not duplicate it within 10 minutes).
 *
 * @param int $za Delay in seconds.
 */
function zhr_okreg_spis_zaplanuj( $za = 0 ) {
	wp_schedule_single_event( time() + $za, ZHR_OKREG_SPIS_CRON );
}

/** Voivodeship change in the settings (also the first save) → immediate background fetch. */
add_action(
	'update_option_' . ZHR_OKREG_OPCJA,
	static function ( $stare, $nowe ) {
		if ( ( (array) ( $stare['wojewodztwa'] ?? array() ) ) !== ( (array) ( $nowe['wojewodztwa'] ?? array() ) ) ) {
			zhr_okreg_spis_zaplanuj();
		}
		$byl = ! array_key_exists( 'spis_email', (array) $stare ) || ! empty( $stare['spis_email'] );
		if ( $byl && empty( $nowe['spis_email'] ) ) {
			zhr_okreg_karty_wyczysc( 'email' ); // Disabled: addresses are deleted from the database immediately, not only hidden.
		} elseif ( ! $byl && ! empty( $nowe['spis_email'] ) ) {
			zhr_okreg_karty_wyczysc( 'proba' ); // Enabled: all profiles are fetched again (with addresses).
			wp_schedule_single_event( time(), ZHR_OKREG_KARTY_CRON );
		}
	},
	10,
	2
);
add_action(
	'add_option_' . ZHR_OKREG_OPCJA,
	static function ( $opcja, $nowe ) {
		if ( ! empty( $nowe['wojewodztwa'] ) ) {
			zhr_okreg_spis_zaplanuj();
		}
	},
	10,
	2
);

/** Voivodeships: TERYT code => name (public data, shared by all districts). */
function zhr_okreg_wojewodztwa() {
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
function zhr_okreg_typy_jednostek() {
	return array(
		'gromady'     => 'Gromady zuchowe',
		'harcerek'    => 'Drużyny harcerek',
		'harcerzy'    => 'Drużyny harcerzy',
		'wedrownicze' => 'Drużyny wędrownicze',
		'inne'        => 'Inne jednostki',
	);
}

/**
 * Unit type from its name: the registry list has no „typ” field. Parent units (hufce, szczepy, związki drużyn,
 * kręgi) first, because their names also contain „harcerek”, „zuchowych” etc.
 *
 * @param string $nazwa Unit name.
 * @return string Key from zhr_okreg_typy_jednostek().
 */
function zhr_okreg_typ_jednostki( $nazwa ) {
	$nazwa = (string) $nazwa;
	$n     = mb_strtolower( $nazwa );
	// (*UCP): \b also at Polish letters („Okrągłego”, „Widnokrąg” are not krąg). Abbreviations: GZ, DH, DHek (case-sensitive).
	return match ( true ) {
		(bool) preg_match( '/(*UCP)\b(hufiec|szczep|związek (drużyn|gromad)|chorągiew|krąg harcerstwa)\b/u', $n ) => 'inne',
		(bool) preg_match( '/gromad|zuch/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*GZ(ek)?\b/u', $nazwa ) => 'gromady',
		(bool) preg_match( '/wędrowni|wedrowni/u', $n ) => 'wedrownicze',
		(bool) preg_match( '/harcerek|harcerki|żeńsk/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*DHek\b/u', $nazwa ) => 'harcerek',
		(bool) preg_match( '/harcerzy/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*DH\b/u', $nazwa ) => 'harcerzy',
		default => 'inne',
	};
}

/** Voivodeship boundaries: code => {bbox: [minX, minY, maxX, maxY], pierscienie: [[[lng, lat], …], …]}. */
function zhr_okreg_granice() {
	static $granice = null;
	if ( null === $granice ) {
		$plik    = plugin_dir_path( __DIR__ ) . 'dane/wojewodztwa.json';
		$dane    = json_decode( (string) file_get_contents( $plik ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik lokalny wtyczki.
		$granice = is_array( $dane['woj'] ?? null ) ? $dane['woj'] : array();
	}
	return $granice;
}

/**
 * Whether the point lies inside the rings (even-odd rule: holes and polygon parts are handled automatically).
 *
 * @param float $x           Longitude.
 * @param float $y           Latitude.
 * @param array $pierscienie Rings [[x, y], …].
 * @return bool
 */
function zhr_okreg_punkt_w_pierscieniach( $x, $y, array $pierscienie ) {
	$w = false;
	foreach ( $pierscienie as $r ) {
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
function zhr_okreg_wojewodztwa_punktu( $lat, $lng ) {
	$kody = array();
	foreach ( zhr_okreg_granice() as $kod => $w ) {
		list( $x1, $y1, $x2, $y2 ) = $w['bbox'];
		if ( $lng >= $x1 && $lng <= $x2 && $lat >= $y1 && $lat <= $y2 && zhr_okreg_punkt_w_pierscieniach( $lng, $lat, $w['pierscienie'] ) ) {
			$kody[] = str_pad( (string) $kod, 2, '0', STR_PAD_LEFT ); // PHP turns the JSON keys „10”… into numbers.
		}
	}
	return $kody;
}

/**
 * Registry response → units with voivodeships. External data: every field is checked, nothing is lost silently
 * (invalid ones and those outside Poland go to the admin report).
 *
 * @param mixed $dane Decoded JSON.
 * @return array{jednostki: array, bledne: array, poza: array, poprawione: int}|null Null = unknown format.
 */
function zhr_okreg_spis_mapuj( $dane ) {
	if ( ! is_array( $dane ) || 'OK' !== ( $dane['status'] ?? '' ) || ! is_array( $dane['list'] ?? null ) ) {
		return null;
	}
	$wynik = array(
		'jednostki'  => array(),
		'bledne'     => array(),
		'poza'       => array(),
		'poprawione' => 0,
	);
	foreach ( $dane['list'] as $u ) {
		$u    = is_array( $u ) ? $u : array();
		$id   = (string) ( $u['id_scout_group'] ?? '' );
		$slug = (string) ( $u['sg_url'] ?? '' );
		$ile  = (int) ( $u['sg_url_qty'] ?? 1 );
		$j    = array(
			'id'    => ctype_digit( $id ) ? $id : '',
			'nazwa' => mb_substr( sanitize_text_field( (string) ( $u['sg_name'] ?? '' ) ), 0, 200 ),
			'url'   => preg_match( '/^[a-z0-9-]+$/', $slug ) ? ZHR_OKREG_SPIS_STRONA . $slug . ( $ile > 1 ? '-' . $ile : '' ) : '',
		);
		$lat  = $u['sg_lat'] ?? '';
		$lng  = $u['sg_lng'] ?? '';
		if ( '' === $j['id'] || '' === $j['nazwa'] ) {
			$wynik['bledne'][] = $j + array( 'powod' => 'brak identyfikatora albo nazwy' );
			continue;
		}
		if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
			$wynik['bledne'][] = $j + array( 'powod' => 'brak współrzędnych' );
			continue;
		}
		$lat = (float) $lat;
		$lng = (float) $lng;
		if ( $lng < -180 || $lng > 180 ) { // The registry sometimes stores a longitude wrapped by 360° (map scrolled sideways).
			$lng = fmod( fmod( $lng + 180, 360 ) + 360, 360 ) - 180;
			++$wynik['poprawione'];
		}
		if ( abs( $lat ) > 90 ) {
			$wynik['bledne'][] = $j + array( 'powod' => 'błędne współrzędne' );
			continue;
		}
		$woj = zhr_okreg_wojewodztwa_punktu( $lat, $lng );
		if ( ! $woj ) {
			$wynik['poza'][] = $j;
			continue;
		}
		$wynik['jednostki'][] = $j + array(
			'typ' => zhr_okreg_typ_jednostki( $j['nazwa'] ),
			'woj' => $woj,
		);
	}
	return $wynik;
}

/**
 * Fetches the registry and saves a copy (called by WP-Cron). On error keeps the previous copy, records the cause
 * and schedules a retry in an hour (stale-while-error).
 *
 * @return array|null Current copy (new or previous).
 */
function zhr_okreg_spis_pobierz() {
	$kopia = get_option( 'zhr_okreg_spis', null );
	$odp   = wp_safe_remote_get(
		ZHR_OKREG_SPIS_URL,
		array(
			'timeout'             => 10,
			'limit_response_size' => 2 * MB_IN_BYTES,
			'headers'             => array( 'Accept' => 'application/json' ),
		)
	);
	$kod   = (int) wp_remote_retrieve_response_code( $odp );
	$nowe  = 200 === $kod ? zhr_okreg_spis_mapuj( json_decode( (string) wp_remote_retrieve_body( $odp ), true ) ) : null;
	$przed = is_array( $kopia ) ? count( $kopia['jednostki'] ) : 0;
	$ile   = $nowe ? count( $nowe['jednostki'] ) : 0;
	if ( $ile > 0 && $ile * 2 >= $przed ) {
		$nowe['czas'] = time();
		update_option( 'zhr_okreg_spis', $nowe, false );
		update_option( 'zhr_okreg_spis_stan', array( 'blad' => '' ), false );
		wp_schedule_single_event( time(), ZHR_OKREG_KARTY_CRON );
		return $nowe;
	}
	$blad = match ( true ) {
		is_wp_error( $odp ) || 0 === $kod || $kod >= 500 => 'Spis jednostek ZHR chwilowo nie odpowiada (albo serwer strony nie może się z nim połączyć).',
		200 !== $kod => sprintf( 'Spis jednostek ZHR odpowiedział błędem HTTP %d.', $kod ),
		null === $nowe => 'Spis jednostek ZHR oddał dane w nieznanym formacie.',
		default => sprintf( 'Spis jednostek ZHR oddał podejrzanie mało jednostek z położeniem w Polsce (%d, poprzednio %d).', $ile, $przed ),
	};
	update_option(
		'zhr_okreg_spis_stan',
		array(
			'blad' => $blad,
			'czas' => time(),
		),
		false
	);
	zhr_okreg_spis_zaplanuj( HOUR_IN_SECONDS );
	return is_array( $kopia ) ? $kopia : null;
}

/**
 * Registry data for display: only the saved copy, no queries to the registry. A copy older than ZHR_OKREG_SPIS_KOPIA
 * is not shown. No copy (e.g. first visit before WP-Cron) → fetch scheduled in the background.
 *
 * @return array|null
 */
function zhr_okreg_spis_dane() {
	$dane = get_option( 'zhr_okreg_spis', null );
	if ( ! is_array( $dane ) ) {
		zhr_okreg_spis_zaplanuj();
	}
	return ( is_array( $dane ) && (int) ( $dane['czas'] ?? 0 ) + ZHR_OKREG_SPIS_KOPIA > time() ) ? $dane : null;
}

/**
 * Polish plural form after a numeral: 1 jednostka, 2–4 jednostki, 5 jednostek (12–14 jednostek, 22 jednostki).
 *
 * @param int    $n     Number.
 * @param string $jeden Form for 1.
 * @param string $kilka Form for 2–4.
 * @param string $wiele Form for 5+.
 * @return string
 */
function zhr_okreg_odmiana( $n, $jeden, $kilka, $wiele ) {
	if ( 1 === $n ) {
		return $jeden;
	}
	return ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 12 || $n % 100 > 14 ) ) ? $kilka : $wiele;
}

/** Last sync error ('' when the last attempt succeeded). */
function zhr_okreg_spis_blad() {
	return (string) ( get_option( 'zhr_okreg_spis_stan', array() )['blad'] ?? '' );
}

/** Voivodeships selected in the settings (codes). */
function zhr_okreg_wybrane_wojewodztwa() {
	return array_values( array_map( 'strval', (array) ( zhr_okreg_ustawienia()['wojewodztwa'] ?? array() ) ) );
}

/**
 * Units from the selected voivodeships, grouped by type and sorted in Polish order.
 *
 * @param array    $dane Data from zhr_okreg_spis_dane().
 * @param string[] $kody Voivodeship codes.
 * @return array<string, array> Type => units (non-empty groups only).
 */
function zhr_okreg_jednostki_okregu( array $dane, array $kody ) {
	$grupy = array_fill_keys( array_keys( zhr_okreg_typy_jednostek() ), array() );
	foreach ( $dane['jednostki'] as $j ) {
		if ( array_intersect( $j['woj'], $kody ) ) {
			$grupy[ $j['typ'] ][] = $j;
		}
	}
	$kolator = class_exists( 'Collator' ) ? new Collator( 'pl_PL' ) : null;
	if ( $kolator ) {
		$kolator->setAttribute( Collator::NUMERIC_COLLATION, Collator::ON );
	}
	foreach ( $grupy as &$g ) {
		usort( $g, static fn( $a, $b ) => $kolator ? $kolator->compare( $a['nazwa'], $b['nazwa'] ) : strnatcasecmp( $a['nazwa'], $b['nazwa'] ) );
	}
	unset( $g );
	return array_filter( $grupy );
}

/**
 * „Pobierz spis teraz”: immediate background fetch (WP-Cron triggered right away, without waiting for the next visit).
 *
 * @return string Message for the administrator.
 */
function zhr_okreg_spis_odswiez() {
	wp_clear_scheduled_hook( ZHR_OKREG_SPIS_CRON ); // Also a pending retry after an error; the recurring event comes back on the next init.
	zhr_okreg_spis_zaplanuj();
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
		set_transient( 'zhr_okreg_spis_wynik_' . get_current_user_id(), zhr_okreg_spis_odswiez(), 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=zhr-okreg&spis=1#spis' ) );
		exit;
	}
);

/** Whether to show (and store) unit e-mails. Yes by default; each district decides in the settings. */
function zhr_okreg_pokaz_email() {
	$o = zhr_okreg_ustawienia();
	return ! array_key_exists( 'spis_email', $o ) || ! empty( $o['spis_email'] );
}

/**
 * Links from the profile (one per line): only http(s) with a real domain, no duplicates, at most 4.
 *
 * @param string $tekst The sg_links field.
 * @return array<string, string> URL => label (service name or site domain).
 */
function zhr_okreg_linki_jednostki( $tekst ) {
	$out = array();
	foreach ( preg_split( '/\s+/', (string) $tekst, -1, PREG_SPLIT_NO_EMPTY ) as $l ) {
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
 * @param mixed $dane Decoded JSON.
 * @return array{hufiec: string, email: string, linki: array}|null
 */
function zhr_okreg_karta_mapuj( $dane ) {
	$g = is_array( $dane ) && is_array( $dane['scout_group'] ?? null ) ? $dane['scout_group'] : null;
	if ( ! $g ) {
		return null;
	}
	$email = sanitize_email( (string) ( $g['sg_email_main'] ?? '' ) );
	return array(
		'hufiec' => mb_substr( sanitize_text_field( (string) ( $g['parent_name'] ?? '' ) ), 0, 200 ),
		'email'  => ( zhr_okreg_pokaz_email() && is_email( $email ) ) ? $email : '',
		'linki'  => zhr_okreg_linki_jednostki( is_string( $g['sg_links'] ?? null ) ? $g['sg_links'] : '' ),
	);
}

/** District units (from the selected voivodeships) as a single list. */
function zhr_okreg_jednostki_lista() {
	$dane = zhr_okreg_spis_dane();
	$kody = zhr_okreg_wybrane_wojewodztwa();
	return ( $dane && $kody ) ? array_merge( ...array_values( zhr_okreg_jednostki_okregu( $dane, $kody ) ) ) : array();
}

/**
 * Fetches the profiles of the district units (WP-Cron): one at a time, with a pause, for at most ZHR_OKREG_KARTY_PRZEBIEG s;
 * leaves the rest for the next run a minute later. Error = the previous profile stays. Profiles of units outside
 * the district are deleted.
 */
function zhr_okreg_karty_pobierz() {
	$start = time();
	$lista = zhr_okreg_jednostki_lista();
	$karty = array_intersect_key( zhr_okreg_karty_zapisane(), array_flip( array_column( $lista, 'id' ) ) );
	$pauza = (int) apply_filters( 'zhr_okreg_karty_pauza', 1 ); // Be polite to the registry server; tests set 0.
	$n     = 0;
	foreach ( $lista as $j ) {
		if ( '' === $j['url'] || (int) ( $karty[ $j['id'] ]['proba'] ?? 0 ) + ZHR_OKREG_KARTY_WIEK > time() ) {
			continue;
		}
		if ( time() - $start >= ZHR_OKREG_KARTY_PRZEBIEG ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, ZHR_OKREG_KARTY_CRON );
			break;
		}
		if ( $n++ && $pauza > 0 ) {
			sleep( $pauza );
		}
		$odp                        = wp_safe_remote_get(
			ZHR_OKREG_SPIS_URL . '/get/' . rawurlencode( substr( $j['url'], strlen( ZHR_OKREG_SPIS_STRONA ) ) ),
			array(
				'timeout'             => 5,
				'limit_response_size' => 64 * KB_IN_BYTES,
				'headers'             => array( 'Accept' => 'application/json' ),
			)
		);
		$nowa                       = 200 === (int) wp_remote_retrieve_response_code( $odp ) ? zhr_okreg_karta_mapuj( json_decode( (string) wp_remote_retrieve_body( $odp ), true ) ) : null;
		$karty[ $j['id'] ]          = ( $nowa ? $nowa + array( 'czas' => time() ) : ( $karty[ $j['id'] ] ?? array() ) ) + array( 'proba' => 0 );
		$karty[ $j['id'] ]['proba'] = time();
		update_option( 'zhr_okreg_spis_karty', $karty, false ); // After each one: an interrupted run does not lose what was fetched.
	}
	update_option( 'zhr_okreg_spis_karty', $karty, false );
}

/** Saved profiles: unit id => {hufiec, email, linki, czas, proba}. */
function zhr_okreg_karty_zapisane() {
	$k = get_option( 'zhr_okreg_spis_karty', array() );
	return is_array( $k ) ? $k : array();
}

/**
 * Profiles for display: not older than ZHR_OKREG_SPIS_KOPIA, e-mail only when the toggle is on.
 *
 * @return array<string, array>
 */
function zhr_okreg_karty() {
	$email = zhr_okreg_pokaz_email();
	$out   = array();
	foreach ( zhr_okreg_karty_zapisane() as $id => $k ) {
		if ( (int) ( $k['czas'] ?? 0 ) + ZHR_OKREG_SPIS_KOPIA > time() ) {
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
 * @param string $pole Field name.
 */
function zhr_okreg_karty_wyczysc( $pole ) {
	$karty = zhr_okreg_karty_zapisane();
	foreach ( $karty as &$k ) {
		$k[ $pole ] = 'email' === $pole ? '' : 0;
	}
	unset( $k );
	update_option( 'zhr_okreg_spis_karty', $karty, false );
}
