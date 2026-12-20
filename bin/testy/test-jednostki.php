<?php
/**
 * Test listy jednostek ze Spisu jednostek ZHR (wp eval-file): punkt w wielokącie, granice województw (PRG),
 * mapowanie i walidacja odpowiedzi, rodzaje jednostek, synchronizacja w tle (WP-Cron; wyświetlenie strony nigdy nie
 * pyta spisu), ostatnia dobra kopia, „Pobierz spis teraz”, ustawienia, render bloku. Bez sieci: odpowiedź spisu podstawiana filtrem z fikcyjnego nagrania (dane/spis-jednostek.json —
 * kształt pól jak w prawdziwej odpowiedzi z 20.12.2026, nazwy fikcyjne). Wynik: „OK n” albo wyjątek.
 *
 * @package zhr-okreg-ustawienia
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}
$poprzednie = get_option( ZHR_OKREG_OPCJA, null );
$n          = 0;
$ok         = static function ( $warunek, $opis ) use ( &$n ) {
	if ( ! $warunek ) {
		throw new RuntimeException( 'FAIL: ' . $opis ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- test w WP-CLI.
	}
	++$n;
};
$nagranie   = (string) file_get_contents( __DIR__ . '/dane/spis-jednostek.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik testu.
$json       = static fn( $body, $kod = 200 ) => array(
	'response' => array( 'code' => $kod ),
	'headers'  => array( 'content-type' => 'application/json' ),
	'body'     => $body,
);
$odpowiedz  = $json( $nagranie );
$zapytania  = 0;
$spawny     = 0;
$filtr_http = static function ( $pre, $args, $url ) use ( &$odpowiedz, &$zapytania, &$spawny ) {
	if ( str_contains( (string) $url, 'wp-cron.php' ) ) { // spawn_cron(): liczymy, nie uruchamiamy prawdziwego WP-Cron.
		++$spawny;
		return array(
			'response' => array( 'code' => 200 ),
			'headers'  => array(),
			'body'     => '',
		);
	}
	if ( ZHR_OKREG_SPIS_URL !== $url ) {
		return $pre;
	}
	++$zapytania;
	return $odpowiedz;
};
add_filter( 'pre_http_request', $filtr_http, 10, 3 );
$sprzatnij  = static function () {
	delete_option( 'zhr_okreg_spis' );
	delete_option( 'zhr_okreg_spis_stan' );
	wp_clear_scheduled_hook( ZHR_OKREG_SPIS_CRON );
};
$pojedyncze = static function () {
	// Pojedyncze zdarzenia synchronizacji: lista znaczników czasu.
	$t = array();
	foreach ( (array) _get_cron_array() as $czas => $haki ) {
		foreach ( (array) ( $haki[ ZHR_OKREG_SPIS_CRON ] ?? array() ) as $z ) {
			if ( false === $z['schedule'] ) {
				$t[] = (int) $czas;
			}
		}
	}
	return $t;
};
$cron       = static fn() => do_action( ZHR_OKREG_SPIS_CRON ); // Tak WP-Cron uruchamia synchronizację.
$admin      = (int) ( get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
)[0] ?? 0 );
$render     = static fn() => do_blocks( '<!-- wp:zhr-okreg/jednostki /-->' );
wp_set_current_user( 0 );
try {
	$zdarzenie = wp_get_scheduled_event( ZHR_OKREG_SPIS_CRON );
	$ok( $zdarzenie && 'twicedaily' === $zdarzenie->schedule, 'synchronizacja cykliczna zaplanowana (twicedaily)' );
	$sprzatnij();

	// Punkt w wielokącie: kwadrat z otworem (reguła parzystości), punkt poza.
	$kwadrat = array( array( array( 0, 0 ), array( 10, 0 ), array( 10, 10 ), array( 0, 10 ), array( 0, 0 ) ), array( array( 4, 4 ), array( 6, 4 ), array( 6, 6 ), array( 4, 6 ), array( 4, 4 ) ) );
	$ok( zhr_okreg_punkt_w_pierscieniach( 2, 2, $kwadrat ), 'punkt w wielokącie' );
	$ok( ! zhr_okreg_punkt_w_pierscieniach( 5, 5, $kwadrat ), 'punkt w otworze — poza' );
	$ok( ! zhr_okreg_punkt_w_pierscieniach( 11, 1, $kwadrat ) && ! zhr_okreg_punkt_w_pierscieniach( 5, -1, $kwadrat ), 'punkt poza wielokątem' );

	// Granice PRG (uproszczone): 16 województw, znane punkty, punkt za granicą.
	$ok( 16 === count( zhr_okreg_granice() ) && array_map( 'strval', array_keys( zhr_okreg_wojewodztwa() ) ) === array_map( static fn( $k ) => str_pad( (string) $k, 2, '0', STR_PAD_LEFT ), array_keys( zhr_okreg_granice() ) ), 'dane granic: te same 16 kodów TERYT co etykiety' );
	$ok( array( '14' ) === zhr_okreg_wojewodztwa_punktu( 52.2297, 21.0122 ), 'punkt 52,23/21,01 → 14' );
	$ok( array( '12' ) === zhr_okreg_wojewodztwa_punktu( 50.0614, 19.9372 ), 'punkt 50,06/19,94 → 12' );
	$ok( array( '22' ) === zhr_okreg_wojewodztwa_punktu( 54.352, 18.6466 ), 'punkt 54,35/18,65 → 22' );
	$ok( array( '02' ) === zhr_okreg_wojewodztwa_punktu( 51.1079, 17.0385 ), 'punkt 51,11/17,04 → 02 (kod z zerem)' );
	$ok( array() === zhr_okreg_wojewodztwa_punktu( 52.52, 13.405 ) && array() === zhr_okreg_wojewodztwa_punktu( 49.8397, 24.0297 ), 'punkty za granicą → brak województwa' );

	// Rodzaje jednostek z nazwy.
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
	) as $nazwa => $typ ) {
		$ok( zhr_okreg_typ_jednostki( $nazwa ) === $typ, "rodzaj: $nazwa → $typ" );
	}
	$ok( array( 'jednostka', 'jednostki', 'jednostek', 'jednostek', 'jednostki', 'jednostek' ) === array_map( static fn( $x ) => zhr_okreg_odmiana( $x, 'jednostka', 'jednostki', 'jednostek' ), array( 1, 2, 5, 12, 22, 112 ) ), 'odmiana po liczebniku' );

	// Mapowanie nagrania: nic nie ginie po cichu.
	$mapa = zhr_okreg_spis_mapuj( json_decode( $nagranie, true ) );
	$idki = static fn( array $l ) => array_column( $l, 'id' );
	$wg   = array_column( $mapa['jednostki'], null, 'id' );
	$ok( array( '901', '902', '903', '904', '907', '909' ) === $idki( $mapa['jednostki'] ), 'poprawne jednostki (6)' );
	$ok( 3 === count( $mapa['bledne'] ) && 'brak współrzędnych' === $mapa['bledne'][0]['powod'] && '905' === $mapa['bledne'][0]['id'] && 'brak identyfikatora albo nazwy' === $mapa['bledne'][1]['powod'], 'bez współrzędnych / bez id / zepsuty wpis → raport' );
	$ok( array( '906' ) === $idki( $mapa['poza'] ), 'jednostka za granicą → raport „poza Polską”' );
	$ok( 1 === $mapa['poprawione'] && array( '14' ) === $wg['902']['woj'], 'długość −338,99 poprawiona o 360° → 14' );
	$ok( 'https://spis-jednostek.zhr.pl/druzyna/2-przykladowa-druzyna-harcerek-zorza-2' === $wg['902']['url'] && 'https://spis-jednostek.zhr.pl/druzyna/1-przykladowa-gromada-zuchow-lesne-ludki' === $wg['901']['url'], 'adres strony w spisie (z licznikiem, gdy sg_url_qty > 1)' );
	$ok( '' === $wg['907']['url'] && ! str_contains( $wg['907']['nazwa'], '<' ) && str_contains( $wg['907']['nazwa'], '& Spółka' ), 'zły slug → bez linku; znaczniki usunięte z nazwy' );
	$ok( 'harcerzy' === $wg['909']['typ'] && 'gromady' === $wg['901']['typ'] && 'wedrownicze' === $wg['904']['typ'], 'rodzaje w nagraniu' );
	$ok( null === zhr_okreg_spis_mapuj( array( 'status' => 'ERR' ) ) && null === zhr_okreg_spis_mapuj( null ) && null === zhr_okreg_spis_mapuj( array( 'status' => 'OK' ) ), 'nieznany format → null' );
	$ok( ! isset( $wg['901']['lat'] ) && array( 'id', 'nazwa', 'url', 'typ', 'woj' ) === array_keys( $wg['901'] ), 'zapisujemy tylko id, nazwę, adres, rodzaj i województwa' );

	// Ustawienia: tylko znane kody województw.
	$o = zhr_okreg_oczysc( array( 'wojewodztwa' => array( '14', '99', '<b>', '02', array( 'x' ) ) ) );
	$ok( array( '02', '14' ) === $o['wojewodztwa'], 'wojewodztwa: tylko znane kody' );
	$ok( array() === zhr_okreg_oczysc( array() )['wojewodztwa'], 'wojewodztwa: brak = pusta lista' );

	// Blok bez województw: gość nic, administrator podpowiedź.
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array() ) );
	$ok( '' === trim( $render() ) && 0 === $zapytania, 'bez województw: gość nic nie widzi, bez zapytania do spisu' );
	wp_set_current_user( $admin );
	$ok( str_contains( $render(), 'Uzupełnij w Ustawieniach okręgu' ), 'bez województw: podpowiedź administratora' );
	wp_set_current_user( 0 );

	// Wyświetlenie strony nigdy nie pyta spisu: bez kopii planuje pobranie w tle; pobiera dopiero WP-Cron.
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'wojewodztwa' => array( '14' ) ) ) );
	$ok( 1 === count( $pojedyncze() ), 'zmiana województw → pobranie w tle zaplanowane od razu' );
	wp_clear_scheduled_hook( ZHR_OKREG_SPIS_CRON );
	$h0 = $render();
	$ok( 0 === $zapytania && str_contains( $h0, 'chwilowo niedostępna' ) && 1 === count( $pojedyncze() ), 'brak kopii: wyświetlenie bez zapytania, pobranie zaplanowane w tle' );
	$render();
	$ok( 0 === $zapytania && 1 === count( $pojedyncze() ), 'kolejne wyświetlenie: bez zapytania, bez dublowania zdarzenia' );
	$cron();
	$ok( 1 === $zapytania && is_array( get_option( 'zhr_okreg_spis' ) ) && '' === zhr_okreg_spis_blad(), 'WP-Cron pobiera i zapisuje kopię' );
	wp_clear_scheduled_hook( ZHR_OKREG_SPIS_CRON );
	$h = $render();
	$render();
	$ok( 1 === $zapytania && array() === $pojedyncze(), 'wyświetlenia z kopią: zero zapytań i zdarzeń' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'wojewodztwa' => array( '14' ) ) ) );
	$ok( array() === $pojedyncze(), 'zapis ustawień bez zmiany województw → bez pobrania' );
	$ok( str_contains( $h, 'Razem: 4 jednostki (województwo: mazowieckie).' ), 'podsumowanie z odmianą i województwem' );
	$ok( str_contains( $h, '<nav class="zo-jednostki__rodzaje" aria-label="Rodzaje jednostek">' ) && str_contains( $h, 'href="#jednostki-gromady"' ) && str_contains( $h, '<h2 id="jednostki-gromady"' ) && str_contains( $h, 'aria-labelledby="jednostki-harcerek"' ), 'nawigacja po rodzajach, nagłówki z kotwicami' );
	$ok( 4 === substr_count( $h, '<li>' ) - 3 && ! str_contains( $h, 'Wędrownicz' ) && ! str_contains( $h, 'jednostki-wedrownicze' ), 'tylko jednostki z wybranego województwa (4 + 3 pozycje nawigacji)' );
	$ok( strpos( $h, '1 Przykładowa Gromada' ) < strpos( $h, '8 Przykładowa Gromada' ), 'sortowanie naturalne' );
	$ok( ! str_contains( $h, '<script' ) && str_contains( $h, 'Zuchów &amp; Spółka</li>' ) && str_contains( $h, 'href="https://spis-jednostek.zhr.pl/druzyna/2-przykladowa-druzyna-harcerek-zorza-2"' ), 'escapowanie; jednostka bez linku jako tekst' );
	$ok( ! str_contains( $h, 'target=' ) && str_contains( $h, 'Stan na: <time datetime=' ) && ! str_contains( $h, 'zhr-okreg-brak' ), 'linki w tej samej karcie, „Stan na”, gość bez podpowiedzi' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'wojewodztwa' => array( '12' ) ) ) );
	$h12 = $render();
	$ok( ! str_contains( $h12, '<nav' ) && str_contains( $h12, 'Razem: 1 jednostka' ), 'jedna grupa → bez nawigacji' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'wojewodztwa' => array( '12', '14' ) ) ) );
	$ok( str_contains( $render(), 'Razem: 5 jednostek (województwa: małopolskie, mazowieckie).' ), 'kilka województw' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'wojewodztwa' => array( '20' ) ) ) );
	$ok( str_contains( $render(), 'nie ma jeszcze jednostek z tego obszaru' ), 'województwo bez jednostek' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'wojewodztwa' => array( '14' ) ) ) );

	// Błędy: ostatnia dobra kopia zostaje, przyczyna zapisana, kolejna próba dopiero po godzinie.
	$kopia = get_option( 'zhr_okreg_spis' );
	$bledy = array(
		'chwilowo nie odpowiada'      => new WP_Error( 'http_request_failed', 'timeout' ),
		'chwilowo nie odpowiada '     => $json( '', 503 ),
		'błędem HTTP 404'             => $json( 'nie ma', 404 ),
		'nieznanym formacie'          => $json( '{"status":"ERR"}' ),
		'nieznanym formacie '         => $json( substr( $nagranie, 0, 500 ) ),
		'podejrzanie mało jednostek'  => $json( '{"status":"OK","list":[{"id_scout_group":"1","sg_url":"a","sg_url_qty":"1","sg_name":"Przykładowa Drużyna Harcerzy","sg_lat":"52.23","sg_lng":"21.01"}]}' ),
		'podejrzanie mało jednostek ' => $json( '{"status":"OK","list":[]}' ),
	);
	foreach ( $bledy as $opis => $zla ) {
		wp_clear_scheduled_hook( ZHR_OKREG_SPIS_CRON );
		$odpowiedz = $zla;
		$przed     = $zapytania;
		$cron();
		$ponow = $pojedyncze();
		$ok( $przed + 1 === $zapytania && get_option( 'zhr_okreg_spis' ) === $kopia && zhr_okreg_spis_dane() === $kopia && str_contains( zhr_okreg_spis_blad(), trim( $opis ) ), "błąd ($opis) → poprzednia kopia, przyczyna zapisana" );
		$ok( 1 === count( $ponow ) && abs( $ponow[0] - time() - HOUR_IN_SECONDS ) < 60 && $przed + 1 === $zapytania, "błąd ($opis) → ponowienie za godzinę, wyświetlenie bez zapytania" );
	}
	wp_set_current_user( $admin );
	$ok( str_contains( $render(), 'zhr-okreg-brak' ) && str_contains( $render(), 'Razem: 4 jednostki' ), 'administrator: lista z kopii + przyczyna błędu' );
	wp_set_current_user( 0 );
	$ok( ! str_contains( $render(), 'zhr-okreg-brak' ), 'gość nie widzi przyczyny błędu' );

	// Kopia starsza niż 30 dni nie jest pokazywana.
	update_option( 'zhr_okreg_spis', array_merge( $kopia, array( 'czas' => time() - 31 * DAY_IN_SECONDS ) ), false );
	$ok( null === zhr_okreg_spis_dane() && str_contains( $render(), 'chwilowo niedostępna' ) && ! str_contains( $render(), 'Stan na' ), 'kopia starsza niż 30 dni → niedostępna' );
	update_option( 'zhr_okreg_spis', array_merge( $kopia, array( 'czas' => time() - 29 * DAY_IN_SECONDS ) ), false );
	$ok( is_array( zhr_okreg_spis_dane() ), 'kopia sprzed 29 dni → pokazywana' );

	// „Pobierz spis teraz”: ponowienie za godzinę zastąpione pobraniem od razu, WP-Cron uruchomiony zaraz.
	zhr_okreg_spis_zaplanuj( HOUR_IN_SECONDS );
	$odpowiedz = $json( $nagranie );
	$przed     = $zapytania;
	$przed_sp  = $spawny;
	delete_transient( 'doing_cron' );
	$wynik = zhr_okreg_spis_odswiez();
	$ponow = $pojedyncze();
	$ok( $przed === $zapytania && 1 === count( $ponow ) && $ponow[0] <= time() && $przed_sp + 1 === $spawny && str_contains( $wynik, 'zlecone' ), 'Pobierz spis teraz: zdarzenie od razu, WP-Cron uruchomiony, bez zapytania w żądaniu administratora' );
	$cron();
	$ok( $przed + 1 === $zapytania && '' === zhr_okreg_spis_blad() && time() - get_option( 'zhr_okreg_spis' )['czas'] < 5, 'po synchronizacji: nowe dane, błąd wyczyszczony' );
	$ok( false === has_action( 'admin_post_nopriv_zhr_okreg_odswiez_spis' ) && false !== has_action( 'admin_post_zhr_okreg_odswiez_spis' ), 'odświeżanie tylko dla zalogowanych (admin_post), bez nopriv' );

	// Ekran ustawień: sekcja spisu i pola województw.
	wp_set_current_user( $admin );
	ob_start();
	zhr_okreg_ekran();
	$e = (string) ob_get_clean();
	$ok( str_contains( $e, 'Następne pobranie:' ) && str_contains( $e, 'id="spis"' ) && str_contains( $e, 'value="zhr_okreg_odswiez_spis"' ) && str_contains( $e, 'Jednostki bez położenia albo z błędnym (3)' ) && str_contains( $e, 'Jednostki poza granicami Polski (1)' ), 'ekran: stan, przycisk, raport błędnych i poza Polską' );
	$ok( 16 === substr_count( $e, 'name="' . ZHR_OKREG_OPCJA . '[wojewodztwa][]"' ) && str_contains( $e, 'id="zhr-okreg-woj-14" name="' . ZHR_OKREG_OPCJA . '[wojewodztwa][]" value="14" checked' ) && str_contains( $e, '<label for="zhr-okreg-woj-02">dolnośląskie</label>' ), 'ekran: 16 pól z etykietami, zaznaczone wybrane' );
	wp_set_current_user( 0 );
} finally {
	remove_filter( 'pre_http_request', $filtr_http, 10 );
	$sprzatnij();
	wp_schedule_event( time(), 'twicedaily', ZHR_OKREG_SPIS_CRON ); // Jak po init wtyczki.
	if ( null === $poprzednie ) {
		delete_option( ZHR_OKREG_OPCJA );
	} else {
		update_option( ZHR_OKREG_OPCJA, $poprzednie );
	}
}
WP_CLI::success( "OK $n" );
