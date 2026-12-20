<?php
/**
 * Lista jednostek ze Spisu jednostek ZHR (spis-jednostek.zhr.pl): pobranie na serwerze w tle (WP-Cron), przypisanie
 * do województw po współrzędnych (granice PRG, dane/wojewodztwa.json), ostatnia dobra kopia, „Pobierz spis teraz”.
 * Wyświetlenie strony nigdy nie pyta spisu — czyta tylko zapisaną kopię.
 * Z listy: nazwa, adres strony w spisie, współrzędne. Z publicznej wizytówki jednostek okręgu (osobne zdarzenie, porcjami):
 * jednostka nadrzędna, e-mail kontaktowy (gdy włączone „Pokazuj kontakt e-mail”) i linki. Publiczna wizytówka nie ma
 * imienia, nazwiska ani telefonu drużynowego — nie pobieramy ich (formularz edycji po zalogowaniu jest poza zasięgiem).
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

const ZHR_OKREG_SPIS_URL    = 'https://spis-jednostek.zhr.pl/api/index.php/scoutGroup';
const ZHR_OKREG_SPIS_STRONA = 'https://spis-jednostek.zhr.pl/druzyna/';
/** Jak długo pokazujemy ostatnią dobrą kopię, gdy spis nie odpowiada (jednostki zmieniają się rzadko). */
const ZHR_OKREG_SPIS_KOPIA = 30 * DAY_IN_SECONDS;
/** Zdarzenie WP-Cron synchronizacji (cykliczne twicedaily + pojedyncze „od razu” / ponowienie po błędzie). */
const ZHR_OKREG_SPIS_CRON = 'zhr_okreg_spis_sync';
/** Zdarzenie WP-Cron pobierania wizytówek (po każdym udanym pobraniu listy; dalsze porcje co minutę). */
const ZHR_OKREG_KARTY_CRON = 'zhr_okreg_karty_sync';
/** Wizytówka jest pobierana ponownie, gdy ostatnia próba była dawniej niż tyle (lista pobiera się co ~12 h). */
const ZHR_OKREG_KARTY_WIEK = 20 * HOUR_IN_SECONDS;
/** Ile sekund najwyżej trwa jeden przebieg pobierania wizytówek (limit czasu PHP na hostingu bywa 30 s). */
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
 * Synchronizacja w tle za chwilę (pojedyncze zdarzenie; WordPress nie dubluje go w ciągu 10 minut).
 *
 * @param int $za Za ile sekund.
 */
function zhr_okreg_spis_zaplanuj( $za = 0 ) {
	wp_schedule_single_event( time() + $za, ZHR_OKREG_SPIS_CRON );
}

/** Zmiana województw w ustawieniach (także pierwszy zapis) → pobranie w tle od razu. */
add_action(
	'update_option_' . ZHR_OKREG_OPCJA,
	static function ( $stare, $nowe ) {
		if ( ( (array) ( $stare['wojewodztwa'] ?? array() ) ) !== ( (array) ( $nowe['wojewodztwa'] ?? array() ) ) ) {
			zhr_okreg_spis_zaplanuj();
		}
		$byl = ! array_key_exists( 'spis_email', (array) $stare ) || ! empty( $stare['spis_email'] );
		if ( $byl && empty( $nowe['spis_email'] ) ) {
			zhr_okreg_karty_wyczysc( 'email' ); // Wyłączone: adresy usuwane z bazy od razu, nie tylko ukrywane.
		} elseif ( ! $byl && ! empty( $nowe['spis_email'] ) ) {
			zhr_okreg_karty_wyczysc( 'proba' ); // Włączone: wszystkie wizytówki pobierane ponownie (z adresami).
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

/** Województwa: kod TERYT => nazwa (dane publiczne, wspólne dla wszystkich okręgów). */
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

/** Rodzaje jednostek (grupy na liście) w kolejności wyświetlania. */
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
 * Rodzaj jednostki z nazwy — lista spisu nie ma pola „typ”. Jednostki nadrzędne (hufce, szczepy, związki drużyn,
 * kręgi) najpierw, bo ich nazwy zawierają też „harcerek”, „zuchowych” itd.
 *
 * @param string $nazwa Nazwa jednostki.
 * @return string Klucz z zhr_okreg_typy_jednostek().
 */
function zhr_okreg_typ_jednostki( $nazwa ) {
	$nazwa = (string) $nazwa;
	$n     = mb_strtolower( $nazwa );
	// (*UCP): \b także przy polskich literach („Okrągłego”, „Widnokrąg” to nie krąg). Skróty: GZ, DH, DHek (wielkość liter ma znaczenie).
	return match ( true ) {
		(bool) preg_match( '/(*UCP)\b(hufiec|szczep|związek (drużyn|gromad)|chorągiew|krąg harcerstwa)\b/u', $n ) => 'inne',
		(bool) preg_match( '/gromad|zuch/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*GZ(ek)?\b/u', $nazwa ) => 'gromady',
		(bool) preg_match( '/wędrowni|wedrowni/u', $n ) => 'wedrownicze',
		(bool) preg_match( '/harcerek|harcerki|żeńsk/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*DHek\b/u', $nazwa ) => 'harcerek',
		(bool) preg_match( '/harcerzy/u', $n ) || (bool) preg_match( '/(*UCP)\b\w*DH\b/u', $nazwa ) => 'harcerzy',
		default => 'inne',
	};
}

/** Granice województw: kod => {bbox: [minX, minY, maxX, maxY], pierscienie: [[[lng, lat], …], …]}. */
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
 * Czy punkt leży wewnątrz pierścieni (reguła parzystości: otwory i części wielokąta liczą się same).
 *
 * @param float $x           Długość geograficzna.
 * @param float $y           Szerokość geograficzna.
 * @param array $pierscienie Pierścienie [[x, y], …].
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
 * Kody województw, w których leży punkt (zwykle jeden; przy samej granicy uproszczenie może dać dwa albo zero).
 *
 * @param float $lat Szerokość.
 * @param float $lng Długość.
 * @return string[]
 */
function zhr_okreg_wojewodztwa_punktu( $lat, $lng ) {
	$kody = array();
	foreach ( zhr_okreg_granice() as $kod => $w ) {
		list( $x1, $y1, $x2, $y2 ) = $w['bbox'];
		if ( $lng >= $x1 && $lng <= $x2 && $lat >= $y1 && $lat <= $y2 && zhr_okreg_punkt_w_pierscieniach( $lng, $lat, $w['pierscienie'] ) ) {
			$kody[] = str_pad( (string) $kod, 2, '0', STR_PAD_LEFT ); // Klucze JSON „10”… PHP zamienia na liczby.
		}
	}
	return $kody;
}

/**
 * Odpowiedź spisu → jednostki z województwami. Dane z zewnątrz: każde pole sprawdzane, nic nie ginie po cichu
 * (błędne i poza Polską trafiają do raportu administratora).
 *
 * @param mixed $dane Zdekodowany JSON.
 * @return array{jednostki: array, bledne: array, poza: array, poprawione: int}|null Null = nieznany format.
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
		if ( $lng < -180 || $lng > 180 ) { // Spis zapisuje czasem długość „przekręconą” o 360° (mapa przewinięta w bok).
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
 * Pobiera spis i zapisuje kopię (wywołuje WP-Cron). Przy błędzie zostawia poprzednią kopię, zapisuje przyczynę
 * i planuje ponowną próbę za godzinę (stale-while-error).
 *
 * @return array|null Aktualna kopia (nowa albo poprzednia).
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
 * Dane spisu do wyświetlenia — tylko zapisana kopia, bez zapytań do spisu. Kopia starsza niż ZHR_OKREG_SPIS_KOPIA
 * nie jest pokazywana. Brak kopii (np. pierwsza wizyta przed WP-Cron) → pobranie zaplanowane w tle.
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
 * Polska odmiana po liczebniku: 1 jednostka, 2–4 jednostki, 5 jednostek (12–14 jednostek, 22 jednostki).
 *
 * @param int    $n     Liczba.
 * @param string $jeden Forma dla 1.
 * @param string $kilka Forma dla 2–4.
 * @param string $wiele Forma dla 5+.
 * @return string
 */
function zhr_okreg_odmiana( $n, $jeden, $kilka, $wiele ) {
	if ( 1 === $n ) {
		return $jeden;
	}
	return ( $n % 10 >= 2 && $n % 10 <= 4 && ( $n % 100 < 12 || $n % 100 > 14 ) ) ? $kilka : $wiele;
}

/** Ostatni błąd synchronizacji ('' gdy ostatnia próba się udała). */
function zhr_okreg_spis_blad() {
	return (string) ( get_option( 'zhr_okreg_spis_stan', array() )['blad'] ?? '' );
}

/** Województwa wybrane w ustawieniach (kody). */
function zhr_okreg_wybrane_wojewodztwa() {
	return array_values( array_map( 'strval', (array) ( zhr_okreg_ustawienia()['wojewodztwa'] ?? array() ) ) );
}

/**
 * Jednostki z wybranych województw, pogrupowane wg rodzaju i posortowane po polsku.
 *
 * @param array    $dane Dane z zhr_okreg_spis_dane().
 * @param string[] $kody Kody województw.
 * @return array<string, array> Rodzaj => jednostki (tylko niepuste grupy).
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
 * „Pobierz spis teraz”: pobranie w tle od razu (WP-Cron uruchomiony zaraz, bez czekania na następną wizytę).
 *
 * @return string Komunikat dla administratora.
 */
function zhr_okreg_spis_odswiez() {
	wp_clear_scheduled_hook( ZHR_OKREG_SPIS_CRON ); // Także oczekujące ponowienie po błędzie; cykliczne wraca przy następnym init.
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

/** Czy pokazywać (i przechowywać) e-maile jednostek. Domyślnie tak; każdy okręg decyduje w ustawieniach. */
function zhr_okreg_pokaz_email() {
	$o = zhr_okreg_ustawienia();
	return ! array_key_exists( 'spis_email', $o ) || ! empty( $o['spis_email'] );
}

/**
 * Linki z wizytówki (jeden w wierszu): tylko http(s) z prawdziwą domeną, bez powtórzeń, najwyżej 4.
 *
 * @param string $tekst Pole sg_links.
 * @return array<string, string> Adres => etykieta (nazwa serwisu albo domena strony).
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
 * Publiczna wizytówka jednostki (scoutGroup/get/…) → dane na kartę. Tylko te pola; reszta odpowiedzi jest pomijana.
 *
 * @param mixed $dane Zdekodowany JSON.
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

/** Jednostki okręgu (z wybranych województw) jako jedna lista. */
function zhr_okreg_jednostki_lista() {
	$dane = zhr_okreg_spis_dane();
	$kody = zhr_okreg_wybrane_wojewodztwa();
	return ( $dane && $kody ) ? array_merge( ...array_values( zhr_okreg_jednostki_okregu( $dane, $kody ) ) ) : array();
}

/**
 * Pobiera wizytówki jednostek okręgu (WP-Cron): po jednej, z przerwą, przez najwyżej ZHR_OKREG_KARTY_PRZEBIEG s;
 * resztę zostawia na kolejny przebieg za minutę. Błąd = zostaje poprzednia wizytówka. Wizytówki jednostek spoza
 * okręgu są usuwane.
 */
function zhr_okreg_karty_pobierz() {
	$start = time();
	$lista = zhr_okreg_jednostki_lista();
	$karty = array_intersect_key( zhr_okreg_karty_zapisane(), array_flip( array_column( $lista, 'id' ) ) );
	$pauza = (int) apply_filters( 'zhr_okreg_karty_pauza', 1 ); // Grzecznie wobec serwera spisu; testy ustawiają 0.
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
		update_option( 'zhr_okreg_spis_karty', $karty, false ); // Po każdej: przerwany przebieg nie traci pobranych.
	}
	update_option( 'zhr_okreg_spis_karty', $karty, false );
}

/** Zapisane wizytówki: id jednostki => {hufiec, email, linki, czas, proba}. */
function zhr_okreg_karty_zapisane() {
	$k = get_option( 'zhr_okreg_spis_karty', array() );
	return is_array( $k ) ? $k : array();
}

/**
 * Wizytówki do wyświetlenia: nie starsze niż ZHR_OKREG_SPIS_KOPIA, e-mail tylko przy włączonym przełączniku.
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
 * Czyści jedno pole we wszystkich wizytówkach ('email' po wyłączeniu przełącznika, 'proba' = pobierz wszystkie ponownie).
 *
 * @param string $pole Nazwa pola.
 */
function zhr_okreg_karty_wyczysc( $pole ) {
	$karty = zhr_okreg_karty_zapisane();
	foreach ( $karty as &$k ) {
		$k[ $pole ] = 'email' === $pole ? '' : 0;
	}
	unset( $k );
	update_option( 'zhr_okreg_spis_karty', $karty, false );
}
