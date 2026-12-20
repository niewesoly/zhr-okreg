<?php
/**
 * Bloki dynamiczne: tabela z Arkusza Google, lista jednostek ze spisu ZHR, Kalendarz Google po kliknięciu, karty podstron.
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
		foreach ( array( 'arkusz', 'jednostki', 'kalendarz', 'podstrony', 'kontakty', 'na-tej-stronie', 'w-tej-sekcji' ) as $b ) {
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
	return zhr_okreg_przewijana( $h . '</tbody></table>', $podpis );
}

/**
 * Tabela w kontenerze przewijanym w poziomie (klasa motywu `zo-przewijana`): szeroka tabela w wąskiej kolumnie nie
 * poszerza strony. Region z nazwą i fokusem z klawiatury (WCAG 1.4.10, 2.1.1; axe scrollable-region-focusable).
 *
 * @param string $tabela HTML tabeli (już escapowany).
 * @param string $podpis Podpis tabeli — nazwa regionu.
 * @return string
 */
function zhr_okreg_przewijana( $tabela, $podpis ) {
	return '<div class="zo-przewijana" role="region" tabindex="0" aria-label="' . esc_attr( $podpis . ' (przewiń w poziomie, jeśli się nie mieści)' ) . '">' . $tabela . '</div>';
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
 * Publiczny adres iCal kalendarza (link „Dodaj do swojego kalendarza”): ten sam kalendarz co w osadzeniu, plik .ics
 * do subskrypcji w Google, Apple i Outlooku. Działa dla kalendarza publicznego, a tylko taki da się osadzić.
 *
 * @param string $adres Adres kalendarza z ustawień.
 * @return string Adres albo ''.
 */
function zhr_okreg_kalendarz_ical( $adres ) {
	parse_str( (string) wp_parse_url( zhr_okreg_kalendarz_embed( $adres ), PHP_URL_QUERY ), $q );
	return '' === (string) ( $q['src'] ?? '' ) ? '' : 'https://calendar.google.com/calendar/ical/' . rawurlencode( (string) $q['src'] ) . '/public/basic.ics';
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
 * Nagłówki H2 treści strony dla bloku „Na tej stronie”: kotwica => tekst. Kotwica z atrybutu nagłówka albo z tekstu
 * (bez polskich znaków, unikalna). Wzorce (`core/pattern`) i wzorce synchronizowane (`core/block`) są rozwijane.
 * shortcut: tylko bloki Nagłówek; <h2> w klasycznej treści albo „Własnym HTML” pomijane — gdy redakcja zgłosi potrzebę.
 *
 * @param int $post_id Strona.
 * @return array<string, string>
 */
function zhr_okreg_naglowki_h2( $post_id ) {
	static $cache = array();
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$wynik  = array();
	$zbierz = static function ( array $bloki, $glebokosc ) use ( &$zbierz, &$wynik ) {
		foreach ( $bloki as $b ) {
			$nazwa = (string) $b['blockName'];
			if ( 'core/heading' === $nazwa && 2 === (int) ( $b['attrs']['level'] ?? 2 ) ) {
				$tekst = trim( html_entity_decode( wp_strip_all_tags( (string) $b['innerHTML'] ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' === $tekst ) {
					continue;
				}
				$id = (string) ( $b['attrs']['anchor'] ?? '' );
				if ( '' === $id && preg_match( '/<h2[^>]*\sid="([^"]+)"/', (string) $b['innerHTML'], $m ) ) {
					$id = $m[1];
				}
				if ( '' === $id ) {
					$baza = sanitize_title( $tekst );
					$baza = '' === $baza ? 'sekcja' : $baza;
					$id   = $baza;
					for ( $i = 2; isset( $wynik[ $id ] ); $i++ ) {
						$id = $baza . '-' . $i;
					}
				}
				$wynik[ $id ] = $tekst;
			} elseif ( $glebokosc < 5 && 'core/pattern' === $nazwa && ! empty( $b['attrs']['slug'] ) ) {
				$w = WP_Block_Patterns_Registry::get_instance()->get_registered( (string) $b['attrs']['slug'] );
				$zbierz( $w ? parse_blocks( (string) $w['content'] ) : array(), $glebokosc + 1 );
			} elseif ( $glebokosc < 5 && 'core/block' === $nazwa && ! empty( $b['attrs']['ref'] ) ) {
				$zbierz( parse_blocks( (string) get_post_field( 'post_content', (int) $b['attrs']['ref'] ) ), $glebokosc + 1 );
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				$zbierz( $b['innerBlocks'], $glebokosc );
			}
		}
	};
	$tresc  = $post_id ? (string) get_post_field( 'post_content', $post_id ) : '';
	if ( has_block( 'zhr-okreg/na-tej-stronie', $tresc ) ) {
		$zbierz( parse_blocks( $tresc ), 0 );
	}
	$cache[ $post_id ] = $wynik;
	return $wynik;
}

/**
 * Kotwice dla nagłówków H2 bez id na stronie z blokiem „Na tej stronie” — te same, które pokazuje spis. Każda kotwica
 * trafia do jednego nagłówka (np. „Kontakt” w stopce nie dostanie id drugi raz).
 */
add_filter(
	'render_block_core/heading',
	static function ( $html ) {
		static $uzyte = array();
		if ( ! is_singular() || ! preg_match( '/^\s*<h2\b([^>]*)>/', $html, $m ) ) {
			return $html;
		}
		if ( preg_match( '/\sid="([^"]+)"/', $m[1], $jest ) ) {
			$uzyte[ $jest[1] ] = true;
			return $html;
		}
		$tekst = trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
		foreach ( zhr_okreg_naglowki_h2( (int) get_queried_object_id() ) as $id => $t ) {
			if ( $t === $tekst && ! isset( $uzyte[ $id ] ) ) {
				$uzyte[ $id ] = true;
				return (string) preg_replace( '/^(\s*<h2\b)/', '$1 id="' . esc_attr( $id ) . '"', $html, 1 );
			}
		}
		return $html;
	}
);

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
			'zhr-okreg/jednostki',
			'zhr-okreg/kalendarz',
			'zhr-okreg/podstrony',
			'zhr-okreg/kontakty',
			'zhr-okreg/na-tej-stronie',
			'zhr-okreg/w-tej-sekcji',
		);
	}
);

/**
 * Sekcja strony dla nawigacji sekcji. Najpierw menu główne (najnowsze opublikowane menu nawigacji — to samo, którego
 * używa nagłówek bez wskazanego menu): grupa (podmenu), w której jest link do strony albo która sama do niej prowadzi;
 * linki grupy bez linku do strony samej grupy (jej nazwa jest tytułem). Gdy strony nie ma w menu — drzewo stron:
 * rodzic i rodzeństwo, a strona bez rodzica — jej dzieci. Bez linku do innej strony = brak nawigacji.
 *
 * @param int $post_id Strona.
 * @return array{tytul: string, linki: array<int, array{etykieta: string, url: string, biezaca: bool}>}|null
 */
function zhr_okreg_sekcja( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id || 'page' !== get_post_type( $post_id ) || (int) get_option( 'page_on_front' ) === $post_id ) {
		return null;
	}
	$tu = untrailingslashit( (string) wp_parse_url( (string) get_permalink( $post_id ), PHP_URL_PATH ) );
	// Link z kotwicą (np. „/dla-instruktorow/#dokumenty”) prowadzi do części strony, więc nie jest bieżącą stroną.
	$jest   = static fn( $a ) => ! str_contains( (string) ( $a['url'] ?? '' ), '#' ) && ( ( (int) ( $a['id'] ?? 0 ) === $post_id && 'post-type' === ( $a['kind'] ?? 'post-type' ) )
		|| ( '' !== (string) ( $a['url'] ?? '' ) && untrailingslashit( (string) wp_parse_url( (string) $a['url'], PHP_URL_PATH ) ) === $tu ) );
	$menu   = get_posts(
		array(
			'post_type'   => 'wp_navigation',
			'post_status' => 'publish',
			'numberposts' => 1,
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);
	$szukaj = static function ( $bloki ) use ( &$szukaj, $jest ) {
		foreach ( $bloki as $b ) {
			if ( 'core/navigation-submenu' === $b['blockName'] ) {
				$linki = array();
				$tak   = $jest( $b['attrs'] );
				// Grupy w podmenu (podmenu w podmenu, np. „Dla instruktorów” w dwóch kolumnach): ich linki płasko, jak w makiecie.
				$dzieci = array();
				foreach ( $b['innerBlocks'] as $d ) {
					$dzieci = array_merge( $dzieci, 'core/navigation-submenu' === $d['blockName'] ? $d['innerBlocks'] : array( $d ) );
				}
				foreach ( $dzieci as $d ) {
					if ( 'core/navigation-link' !== $d['blockName'] || '' === trim( wp_strip_all_tags( (string) ( $d['attrs']['label'] ?? '' ) ) ) ) {
						continue;
					}
					$wlasna = ! str_contains( (string) ( $d['attrs']['url'] ?? '' ), '#' ) && ( ( (int) ( $d['attrs']['id'] ?? 0 ) && (int) ( $d['attrs']['id'] ?? 0 ) === (int) ( $b['attrs']['id'] ?? -1 ) )
						|| ( '' !== (string) ( $d['attrs']['url'] ?? '' ) && ( $d['attrs']['url'] ?? '' ) === ( $b['attrs']['url'] ?? '' ) ) );
					$tak    = $tak || $jest( $d['attrs'] );
					if ( ! $wlasna ) {
						$linki[] = array(
							'etykieta' => wp_strip_all_tags( (string) $d['attrs']['label'] ),
							'url'      => (string) ( $d['attrs']['url'] ?? '' ),
							'biezaca'  => $jest( $d['attrs'] ),
						);
					}
				}
				if ( $tak ) {
					return array(
						'tytul' => wp_strip_all_tags( (string) ( $b['attrs']['label'] ?? '' ) ),
						'linki' => $linki,
					);
				}
			}
			$w = $szukaj( $b['innerBlocks'] ?? array() );
			if ( $w ) {
				return $w;
			}
		}
		return null;
	};
	$s      = $menu ? $szukaj( parse_blocks( $menu[0]->post_content ) ) : null;
	if ( ! $s ) {
		$rodzic = (int) wp_get_post_parent_id( $post_id );
		$glowna = $rodzic ? $rodzic : $post_id;
		$strony = get_pages(
			array(
				'parent'       => $glowna,
				'hierarchical' => false,
				'sort_column'  => 'menu_order,post_title',
			)
		);
		$s      = array(
			'tytul' => get_the_title( $glowna ),
			'linki' => array_map(
				static fn( $p ) => array(
					'etykieta' => get_the_title( $p ),
					'url'      => get_permalink( $p ),
					'biezaca'  => $p->ID === $post_id,
				),
				$strony
			),
		);
	}
	return '' !== $s['tytul'] && array_filter( $s['linki'], static fn( $l ) => ! $l['biezaca'] ) ? $s : null;
}
