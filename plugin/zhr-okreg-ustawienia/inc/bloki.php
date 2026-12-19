<?php
/**
 * Bloki dynamiczne: tabela z Arkusza Google, Kalendarz Google po kliknięciu, karty podstron.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		$dir = plugin_dir_path( __DIR__ ) . 'blocks/';
		wp_register_script(
			'zhr-okreg-bloki-edytor',
			plugins_url( 'blocks/edytor.js', __DIR__ ),
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			(string) filemtime( $dir . 'edytor.js' ),
			true
		);
		foreach ( array( 'arkusz', 'kalendarz', 'podstrony', 'kontakty' ) as $b ) {
			register_block_type( $dir . $b );
		}
	}
);

/**
 * Adres eksportu CSV z adresu arkusza podanego w ustawieniach.
 * Obsługuje adres edycji (…/d/ID/edit) i „Opublikuj w internecie” (…/d/e/ID/pubhtml albo /pub). Tylko docs.google.com.
 *
 * @param string $adres Adres arkusza z ustawień.
 * @return string Adres CSV albo '' gdy adres nie jest arkuszem Google.
 */
function zhr_okreg_arkusz_csv_url( $adres ) {
	$p = wp_parse_url( (string) $adres );
	if ( 'https' !== ( $p['scheme'] ?? '' ) || 'docs.google.com' !== ( $p['host'] ?? '' ) ) {
		return '';
	}
	parse_str( $p['query'] ?? '', $q );
	$gid = preg_replace( '/\D/', '', (string) ( $q['gid'] ?? '' ) );
	if ( '' === $gid && preg_match( '/gid=(\d+)/', $p['fragment'] ?? '', $m ) ) {
		$gid = $m[1];
	}
	$sciezka = $p['path'] ?? '';
	if ( preg_match( '#^/spreadsheets/d/e/([\w-]+)#', $sciezka, $m ) ) {
		return 'https://docs.google.com/spreadsheets/d/e/' . $m[1] . '/pub?output=csv' . ( '' === $gid ? '' : '&single=true&gid=' . $gid );
	}
	if ( preg_match( '#^/spreadsheets/d/([\w-]+)#', $sciezka, $m ) ) {
		return 'https://docs.google.com/spreadsheets/d/' . $m[1] . '/export?format=csv' . ( '' === $gid ? '' : '&gid=' . $gid );
	}
	return '';
}

/**
 * Parsuje CSV (RFC 4180: cudzysłowy, przecinki i nowe linie w polach). Zwraca wiersze od wiersza nagłówka
 * (pierwszy z najwyższą liczbą niepustych komórek wśród pięciu pierwszych — arkusze mają często wiersz z notatką nad tabelą),
 * bez pustych wierszy i pustych kolumn, każdy wiersz o szerokości nagłówka.
 *
 * @param string $csv Treść CSV (UTF-8).
 * @return array<int, array<int, string>>
 */
function zhr_okreg_csv_wiersze( $csv ) {
	$csv     = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $csv );
	$wiersze = array();
	$w       = array();
	$pole    = '';
	$cyt     = false;
	$n       = strlen( $csv );
	for ( $i = 0; $i < $n; $i++ ) {
		$c = $csv[ $i ];
		if ( $cyt ) {
			if ( '"' !== $c ) {
				$pole .= $c;
			} elseif ( '"' === ( $csv[ $i + 1 ] ?? '' ) ) {
				$pole .= '"';
				++$i;
			} else {
				$cyt = false;
			}
		} elseif ( '"' === $c ) {
			$cyt = true;
		} elseif ( ',' === $c ) {
			$w[]  = $pole;
			$pole = '';
		} elseif ( "\n" === $c ) {
			$w[]       = $pole;
			$wiersze[] = $w;
			$w         = array();
			$pole      = '';
		} elseif ( "\r" !== $c ) {
			$pole .= $c;
		}
	}
	if ( '' !== $pole || $w ) {
		$w[]       = $pole;
		$wiersze[] = $w;
	}
	$wiersze = array_values( array_filter( array_map( static fn( $r ) => array_map( 'trim', $r ), $wiersze ), static fn( $r ) => '' !== implode( '', $r ) ) );
	if ( ! $wiersze ) {
		return array();
	}
	$start = 0;
	$max   = -1;
	foreach ( array_slice( $wiersze, 0, 5 ) as $i => $r ) {
		$ile = count( array_filter( $r, 'strlen' ) );
		if ( $ile > $max ) {
			$max   = $ile;
			$start = $i;
		}
	}
	$wiersze = array_slice( $wiersze, $start, 1000 ); // shortcut: limit 1000 wierszy, jeśli okręg ma większy arkusz — stronicowanie.
	$kolumny = array();
	foreach ( $wiersze as $r ) {
		foreach ( $r as $k => $v ) {
			if ( '' !== $v ) {
				$kolumny[ $k ] = true;
			}
		}
	}
	ksort( $kolumny );
	return array_map( static fn( $r ) => array_map( static fn( $k ) => (string) ( $r[ $k ] ?? '' ), array_keys( $kolumny ) ), $wiersze );
}

/** Jak długo pokazujemy ostatnią dobrą kopię arkusza, gdy Google nie oddaje danych. Potem komunikat „niedostępna”. */
const ZHR_OKREG_ARKUSZ_KOPIA = 7 * DAY_IN_SECONDS;

/**
 * Opis ostatniego problemu z arkuszem w tym żądaniu (dla podpowiedzi administratora); z argumentem — zapisuje.
 *
 * @param string|null $nowy Nowy opis.
 * @return string
 */
function zhr_okreg_arkusz_blad( $nowy = null ) {
	static $blad = '';
	if ( null !== $nowy ) {
		$blad = $nowy;
	}
	return $blad;
}

/**
 * Dane arkusza: cache 1 h; gdy Google nie oddaje danych — ostatnia dobra kopia (opcja bez autoload), ale nie starsza
 * niż ZHR_OKREG_ARKUSZ_KOPIA. Przyczynę błędu zapisuje zhr_okreg_arkusz_blad().
 *
 * @param string $adres Adres arkusza z ustawień.
 * @return array{wiersze: array, czas: int}|null
 */
function zhr_okreg_arkusz_dane( $adres ) {
	zhr_okreg_arkusz_blad( '' );
	$csv_url = zhr_okreg_arkusz_csv_url( $adres );
	if ( '' === $csv_url ) {
		zhr_okreg_arkusz_blad( zhr_okreg_google_blad( 'arkusz_jednostki', $adres ) );
		return null;
	}
	$klucz = 'zhr_okreg_arkusz_' . md5( $csv_url );
	$dane  = get_transient( $klucz );
	if ( is_array( $dane ) ) {
		if ( isset( $dane['blad'] ) ) { // Zapamiętany błąd: nie pytamy Google przy każdym wyświetleniu.
			zhr_okreg_arkusz_blad( (string) $dane['blad'] );
			return null;
		}
		return $dane;
	}
	$odp   = wp_remote_get(
		$csv_url,
		array(
			'timeout'     => 5,
			'redirection' => 3,
		)
	);
	$kod   = (int) wp_remote_retrieve_response_code( $odp );
	$tresc = is_wp_error( $odp ) ? '' : (string) wp_remote_retrieve_body( $odp );
	// Arkusz nieopublikowany odsyła na stronę logowania (HTML) — to nie są dane.
	if ( 200 === $kod && '' !== $tresc && ! str_starts_with( ltrim( $tresc ), '<' ) ) {
		$wiersze = zhr_okreg_csv_wiersze( $tresc );
		if ( count( $wiersze ) > 1 ) {
			$dane = array(
				'wiersze' => $wiersze,
				'czas'    => time(),
			);
			update_option( $klucz, $dane, false );
			set_transient( $klucz, $dane, HOUR_IN_SECONDS );
			return $dane;
		}
	}
	$blad = ( is_wp_error( $odp ) || 0 === $kod || $kod >= 500 )
		? 'Google chwilowo nie odpowiada (albo serwer strony nie może się z nim połączyć). Tabela wróci sama, gdy Google odpowie; możesz też kliknąć „Odśwież teraz” w Ustawieniach okręgu.'
		: 'Google nie oddał danych CSV: arkusz nie jest opublikowany w internecie albo opublikowana karta jest pusta. W Arkuszu Google: Plik → Udostępnij → Opublikuj w internecie → jedna karta → CSV → Opublikuj.';
	zhr_okreg_arkusz_blad( $blad );
	$kopia = get_option( $klucz, null );
	$zosta = is_array( $kopia ) ? (int) ( $kopia['czas'] ?? 0 ) + ZHR_OKREG_ARKUSZ_KOPIA - time() : 0;
	if ( $zosta > 0 ) {
		set_transient( $klucz, $kopia, min( 15 * MINUTE_IN_SECONDS, $zosta ) ); // Nie pytamy Google przy każdym wyświetleniu, gdy nie odpowiada.
		return $kopia;
	}
	if ( is_array( $kopia ) ) {
		$blad .= ' Ostatnia pobrana kopia jest starsza niż ' . (int) ( ZHR_OKREG_ARKUSZ_KOPIA / DAY_IN_SECONDS ) . ' dni, więc nie jest pokazywana.';
		zhr_okreg_arkusz_blad( $blad );
	}
	set_transient( $klucz, array( 'blad' => $blad ), 15 * MINUTE_IN_SECONDS );
	return null;
}

/**
 * „Odśwież teraz”: usuwa cache arkuszy z ustawień i pobiera je od nowa (kopia zapasowa zostaje na wypadek awarii Google).
 *
 * @return array<string, string> Etykieta pola => wynik.
 */
function zhr_okreg_arkusz_odswiez() {
	$wynik = array();
	foreach ( array( 'arkusz_jednostki', 'arkusz_kody' ) as $k ) {
		$adres = (string) ( zhr_okreg_ustawienia()[ $k ] ?? '' );
		if ( '' === $adres ) {
			continue;
		}
		$csv_url = zhr_okreg_arkusz_csv_url( $adres );
		if ( '' !== $csv_url ) {
			delete_transient( 'zhr_okreg_arkusz_' . md5( $csv_url ) );
		}
		$dane = zhr_okreg_arkusz_dane( $adres );
		$blad = zhr_okreg_arkusz_blad();
		if ( $dane && '' === $blad ) {
			$wynik[ zhr_okreg_pola()[ $k ][0] ] = sprintf( 'pobrano, wierszy: %d.', count( $dane['wiersze'] ) - 1 );
		} else {
			$wynik[ zhr_okreg_pola()[ $k ][0] ] = ( $dane ? 'pokazujemy ostatnią kopię z ' . wp_date( 'j.m.Y, H:i', $dane['czas'] ) . '. ' : '' ) . $blad;
		}
	}
	return $wynik;
}

/**
 * Tabela HTML z wierszy arkusza (pierwszy wiersz = nagłówki). Wszystko escapowane; adresy e-mail i www jako linki.
 *
 * @param array  $wiersze Wiersze z zhr_okreg_csv_wiersze().
 * @param string $podpis  Podpis tabeli (caption).
 * @return string
 */
function zhr_okreg_arkusz_tabela( array $wiersze, $podpis ) {
	$naglowek = array_shift( $wiersze );
	$h        = '<table class="zo-tabela"><caption>' . esc_html( $podpis ) . '</caption><thead><tr>';
	foreach ( $naglowek as $k ) {
		$h .= '<th scope="col">' . esc_html( $k ) . '</th>';
	}
	$h .= '</tr></thead><tbody>';
	foreach ( $wiersze as $w ) {
		$h .= '<tr>';
		foreach ( $naglowek as $i => $k ) {
			$h .= '<td data-label="' . esc_attr( $k ) . '">' . make_clickable( esc_html( $w[ $i ] ?? '' ) ) . '</td>';
		}
		$h .= '</tr>';
	}
	return $h . '</tbody></table>';
}

/**
 * Adres osadzenia Kalendarza Google w trybie Harmonogram z adresu publicznego (embed?src=…, ?cid=…, …/ical/…/basic.ics).
 *
 * @param string $adres Adres kalendarza z ustawień.
 * @return string Adres do iframe albo ''.
 */
function zhr_okreg_kalendarz_embed( $adres ) {
	$p = wp_parse_url( (string) $adres );
	if ( 'https' !== ( $p['scheme'] ?? '' ) || 'calendar.google.com' !== ( $p['host'] ?? '' ) ) {
		return '';
	}
	parse_str( $p['query'] ?? '', $q ); // shortcut: jeden kalendarz (ostatni src=); kilka kalendarzy naraz — gdy okręg poprosi.
	$src = (string) ( $q['src'] ?? '' );
	if ( '' === $src && isset( $q['cid'] ) ) {
		$src = (string) base64_decode( (string) $q['cid'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Google koduje identyfikator kalendarza w cid base64.
	}
	if ( '' === $src && preg_match( '#/calendar/ical/([^/]+)/#', $p['path'] ?? '', $m ) ) {
		$src = rawurldecode( $m[1] );
	}
	if ( '' === $src || ! preg_match( '/^[\w.@+%#-]+$/', $src ) ) {
		return '';
	}
	return 'https://calendar.google.com/calendar/embed?src=' . rawurlencode( $src ) . '&ctz=Europe%2FWarsaw&mode=AGENDA&hl=pl';
}

/**
 * Sprawdza adres Google z ustawień. Zwraca '' (adres w porządku albo pusty) albo opis błędu z tym, gdzie w Google
 * znaleźć właściwy adres.
 *
 * @param string $klucz 'kalendarz_url', 'arkusz_jednostki' albo 'arkusz_kody'.
 * @param string $adres Adres.
 * @return string
 */
function zhr_okreg_google_blad( $klucz, $adres ) {
	$adres = (string) $adres;
	if ( '' === $adres ) {
		return '';
	}
	if ( 'kalendarz_url' === $klucz ) {
		if ( preg_match( '#/calendar/ical/[^/]+/private#i', (string) wp_parse_url( $adres, PHP_URL_PATH ) ) ) {
			return 'To „Tajny adres w formacie iCal” — kto go zobaczy, odczyta cały kalendarz, także wydarzenia prywatne. Wklej „Publiczny adres URL kalendarza” (Kalendarz Google → Ustawienia → wybierz kalendarz → Integrowanie kalendarza). Jeśli tajny adres mógł trafić do innych osób, zresetuj go tam w Google.';
		}
		return '' === zhr_okreg_kalendarz_embed( $adres )
			? 'To nie jest publiczny adres Kalendarza Google. W Kalendarzu Google: Ustawienia → wybierz kalendarz → Integrowanie kalendarza → skopiuj „Publiczny adres URL kalendarza” (kalendarz musi być udostępniony publicznie).'
			: '';
	}
	return '' === zhr_okreg_arkusz_csv_url( $adres )
		? 'To nie jest adres Arkusza Google. W Arkuszu Google: Plik → Udostępnij → Opublikuj w internecie → wybierz jedną kartę i format CSV → Opublikuj → skopiuj link.'
		: '';
}

/**
 * Podpowiedź tylko dla administratora (np. zły adres w ustawieniach); gość nie widzi nic.
 *
 * @param string $tekst Opis problemu.
 * @return string
 */
function zhr_okreg_podpowiedz( $tekst ) {
	if ( '' === $tekst || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	return '<p class="zhr-okreg-brak">' . esc_html( $tekst ) . ' <a href="' . esc_url( admin_url( 'options-general.php?page=zhr-okreg' ) ) . '">' . esc_html( 'Ustawienia okręgu' ) . '</a><span class="screen-reader-text"> ' . esc_html( '(widzi tylko administrator)' ) . '</span></p>';
}

/** Podpowiedź dla administratora w miejscu bloku bez danych (gość nie widzi nic). */
function zhr_okreg_brak_danych( $co ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	return '<p class="zhr-okreg-brak"><a href="' . esc_url( admin_url( 'options-general.php?page=zhr-okreg' ) ) . '">' . esc_html( 'Uzupełnij w Ustawieniach okręgu: ' . $co ) . '</a></p>';
}

/**
 * Redakcja (bez uprawnień administratora) wstawia tylko bloki z tej listy; administrator bez ograniczeń.
 * Bloki już obecne w treści zostają, lista dotyczy wstawiania nowych.
 */
add_filter(
	'allowed_block_types_all',
	static function ( $dozwolone ) {
		if ( current_user_can( 'manage_options' ) ) {
			return $dozwolone;
		}
		return array(
			'core/paragraph',
			'core/heading',
			'core/list',
			'core/list-item',
			'core/image',
			'core/gallery',
			'core/quote',
			'core/table',
			'core/details',
			'core/buttons',
			'core/button',
			'core/separator',
			'core/group',
			'core/columns',
			'core/column',
			'core/cover',
			'core/file',
			'core/embed',
			'core/html',
			'core/block',
			'core/pattern',
			'zhr-okreg/arkusz',
			'zhr-okreg/kalendarz',
			'zhr-okreg/podstrony',
			'zhr-okreg/kontakty',
		);
	}
);
