<?php
/**
 * Dynamic blocks: table from a Google sheet, unit list from the ZHR unit registry (Spis jednostek), Google Calendar on click, subpage cards.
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
		foreach ( array( 'arkusz', 'jednostki', 'unit-map', 'kalendarz', 'podstrony', 'kontakty', 'na-tej-stronie', 'w-tej-sekcji' ) as $b ) {
			register_block_type( $dir . $b );
		}
	}
);

/**
 * CSV export URL from the sheet URL given in the settings.
 * Handles the edit URL (…/d/ID/edit) and „Opublikuj w internecie” (…/d/e/ID/pubhtml or /pub). docs.google.com only.
 *
 * @param string $address Sheet URL from the settings.
 * @return string CSV URL, or '' when the URL is not a Google sheet.
 */
function zhr_okreg_sheet_csv_url( $address ) {
	$p = wp_parse_url( (string) $address );
	if ( 'https' !== ( $p['scheme'] ?? '' ) || 'docs.google.com' !== ( $p['host'] ?? '' ) ) {
		return '';
	}
	parse_str( $p['query'] ?? '', $q );
	$gid = preg_replace( '/\D/', '', (string) ( $q['gid'] ?? '' ) );
	if ( '' === $gid && preg_match( '/gid=(\d+)/', $p['fragment'] ?? '', $m ) ) {
		$gid = $m[1];
	}
	$path = $p['path'] ?? '';
	if ( preg_match( '#^/spreadsheets/d/e/([\w-]+)#', $path, $m ) ) {
		return 'https://docs.google.com/spreadsheets/d/e/' . $m[1] . '/pub?output=csv' . ( '' === $gid ? '' : '&single=true&gid=' . $gid );
	}
	if ( preg_match( '#^/spreadsheets/d/([\w-]+)#', $path, $m ) ) {
		return 'https://docs.google.com/spreadsheets/d/' . $m[1] . '/export?format=csv' . ( '' === $gid ? '' : '&gid=' . $gid );
	}
	return '';
}

/**
 * Parses CSV (RFC 4180: quotes, commas and newlines in fields). Returns rows from the header row
 * (the first with the highest number of non-empty cells among the first five — sheets often have a note row above the table),
 * without empty rows and empty columns, each row as wide as the header.
 *
 * @param string $csv CSV content (UTF-8).
 * @return array<int, array<int, string>>
 */
function zhr_okreg_csv_rows( $csv ) {
	$csv    = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $csv );
	$rows   = array();
	$w      = array();
	$field  = '';
	$quoted = false;
	$n      = strlen( $csv );
	for ( $i = 0; $i < $n; $i++ ) {
		$c = $csv[ $i ];
		if ( $quoted ) {
			if ( '"' !== $c ) {
				$field .= $c;
			} elseif ( '"' === ( $csv[ $i + 1 ] ?? '' ) ) {
				$field .= '"';
				++$i;
			} else {
				$quoted = false;
			}
		} elseif ( '"' === $c ) {
			$quoted = true;
		} elseif ( ',' === $c ) {
			$w[]   = $field;
			$field = '';
		} elseif ( "\n" === $c ) {
			$w[]    = $field;
			$rows[] = $w;
			$w      = array();
			$field  = '';
		} elseif ( "\r" !== $c ) {
			$field .= $c;
		}
	}
	if ( '' !== $field || $w ) {
		$w[]    = $field;
		$rows[] = $w;
	}
	$rows = array_values( array_filter( array_map( static fn( $r ) => array_map( 'trim', $r ), $rows ), static fn( $r ) => '' !== implode( '', $r ) ) );
	if ( ! $rows ) {
		return array();
	}
	$start = 0;
	$max   = -1;
	foreach ( array_slice( $rows, 0, 5 ) as $i => $r ) {
		$how_many = count( array_filter( $r, 'strlen' ) );
		if ( $how_many > $max ) {
			$max   = $how_many;
			$start = $i;
		}
	}
	$rows    = array_slice( $rows, $start, 1000 ); // shortcut: limit of 1000 rows, if a district has a bigger sheet — pagination.
	$columns = array();
	foreach ( $rows as $r ) {
		foreach ( $r as $k => $v ) {
			if ( '' !== $v ) {
				$columns[ $k ] = true;
			}
		}
	}
	ksort( $columns );
	return array_map( static fn( $r ) => array_map( static fn( $k ) => (string) ( $r[ $k ] ?? '' ), array_keys( $columns ) ), $rows );
}

/** How long we show the last good copy of the sheet when Google does not return data. Then the „niedostępna” message. */
const ZHR_OKREG_ARKUSZ_KOPIA       = 7 * DAY_IN_SECONDS;
const ZHR_OKREG_SHEET_COPY_MAX_AGE = ZHR_OKREG_ARKUSZ_KOPIA;

/** A sheet no longer in the settings → its saved copy is deleted. */
add_action(
	'update_option_' . ZHR_OKREG_OPTION,
	static function ( $old_value, $new_value ) {
		$sheets = static fn( $o ) => array_filter( array_map( static fn( $k ) => zhr_okreg_sheet_csv_url( (string) ( $o[ $k ] ?? '' ) ), array( 'arkusz_jednostki', 'arkusz_kody' ) ) );
		foreach ( array_diff( $sheets( $old_value ), $sheets( $new_value ) ) as $csv_url ) {
			delete_option( 'zhr_okreg_arkusz_' . md5( $csv_url ) );
			delete_transient( 'zhr_okreg_arkusz_' . md5( $csv_url ) );
		}
	},
	10,
	2
);

/**
 * Description of the last sheet problem in this request (for the administrator hint); with an argument — stores it.
 *
 * @param string|null $new_value New description.
 * @return string
 */
function zhr_okreg_sheet_error( $new_value = null ) {
	static $error_text = '';
	if ( null !== $new_value ) {
		$error_text = $new_value;
	}
	return $error_text;
}

/**
 * Sheet data: cache 1 h; when Google does not return data — the last good fallback copy (option without autoload), but not older
 * than ZHR_OKREG_SHEET_COPY_MAX_AGE. The error cause is stored by zhr_okreg_sheet_error().
 *
 * @param string $address Sheet URL from the settings.
 * @return array{wiersze: array, czas: int}|null
 */
function zhr_okreg_sheet_data( $address ) {
	zhr_okreg_sheet_error( '' );
	$csv_url = zhr_okreg_sheet_csv_url( $address );
	if ( '' === $csv_url ) {
		zhr_okreg_sheet_error( zhr_okreg_google_error( 'arkusz_jednostki', $address ) );
		return null;
	}
	$key  = 'zhr_okreg_arkusz_' . md5( $csv_url );
	$data = get_transient( $key );
	if ( is_array( $data ) ) {
		if ( isset( $data['blad'] ) ) { // Remembered error: we do not query Google on every view.
			zhr_okreg_sheet_error( (string) $data['blad'] );
			return null;
		}
		return $data;
	}
	$backup    = get_option( $key, null );
	$remaining = is_array( $backup ) ? (int) ( $backup['czas'] ?? 0 ) + ZHR_OKREG_SHEET_COPY_MAX_AGE - time() : 0;
	if ( $remaining > 0 ) {
		set_transient( $key, $backup, min( MINUTE_IN_SECONDS, $remaining ) ); // Other visitors get the copy while this request waits for Google.
	}
	$response     = wp_remote_get(
		$csv_url,
		array(
			'timeout'     => 5,
			'redirection' => 3,
		)
	);
	$code         = (int) wp_remote_retrieve_response_code( $response );
	$content_html = is_wp_error( $response ) ? '' : (string) wp_remote_retrieve_body( $response );
	// An unpublished sheet redirects to the login page (HTML) — that is not data.
	if ( 200 === $code && '' !== $content_html && ! str_starts_with( ltrim( $content_html ), '<' ) ) {
		$rows = zhr_okreg_csv_rows( $content_html );
		if ( count( $rows ) > 1 ) {
			$data = array(
				'wiersze' => $rows,
				'czas'    => time(),
			);
			update_option( $key, $data, false );
			set_transient( $key, $data, HOUR_IN_SECONDS );
			return $data;
		}
	}
	$error_text = ( is_wp_error( $response ) || 0 === $code || $code >= 500 )
		? 'Google chwilowo nie odpowiada (albo serwer strony nie może się z nim połączyć). Tabela wróci sama, gdy Google odpowie; możesz też kliknąć „Odśwież teraz” w Ustawieniach okręgu.'
		: 'Google nie oddał danych CSV: arkusz nie jest opublikowany w internecie albo opublikowana karta jest pusta. W Arkuszu Google: Plik → Udostępnij → Opublikuj w internecie → jedna karta → CSV → Opublikuj.';
	zhr_okreg_sheet_error( $error_text );
	if ( $remaining > 0 ) {
		set_transient( $key, $backup, min( 15 * MINUTE_IN_SECONDS, $remaining ) ); // We do not query Google on every view while it is not responding.
		return $backup;
	}
	if ( is_array( $backup ) ) {
		$error_text .= ' Ostatnia pobrana kopia jest starsza niż ' . (int) ( ZHR_OKREG_SHEET_COPY_MAX_AGE / DAY_IN_SECONDS ) . ' dni, więc nie jest pokazywana.';
		zhr_okreg_sheet_error( $error_text );
	}
	set_transient( $key, array( 'blad' => $error_text ), 15 * MINUTE_IN_SECONDS );
	return null;
}

/**
 * „Odśwież teraz”: deletes the cache of the sheets from the settings and fetches them and the calendar again (the fallback copy stays in case Google fails).
 *
 * @return array<string, string> Field label => result.
 */
function zhr_okreg_sheet_refresh() {
	$result = array();
	foreach ( array( 'arkusz_jednostki', 'arkusz_kody' ) as $k ) {
		$address = (string) ( zhr_okreg_settings()[ $k ] ?? '' );
		if ( '' === $address ) {
			continue;
		}
		$csv_url = zhr_okreg_sheet_csv_url( $address );
		if ( '' !== $csv_url ) {
			delete_transient( 'zhr_okreg_arkusz_' . md5( $csv_url ) );
		}
		$data       = zhr_okreg_sheet_data( $address );
		$error_text = zhr_okreg_sheet_error();
		if ( $data && '' === $error_text ) {
			$result[ zhr_okreg_fields()[ $k ][0] ] = sprintf( 'pobrano, wierszy: %d.', count( $data['wiersze'] ) - 1 );
		} else {
			$result[ zhr_okreg_fields()[ $k ][0] ] = ( $data ? 'pokazujemy ostatnią kopię z ' . wp_date( 'j.m.Y, H:i', $data['czas'] ) . '. ' : '' ) . $error_text;
		}
	}
	if ( '' !== (string) ( zhr_okreg_settings()['kalendarz_url'] ?? '' ) ) {
		zhr_okreg_calendar_fetch();
		$saved = (array) get_option( 'zhr_okreg_events', array() );
		$result[ zhr_okreg_fields()['kalendarz_url'][0] ] = '' === ( $saved['blad'] ?? '' ) ? sprintf( 'pobrano, najbliższych wydarzeń: %d.', count( $saved['wydarzenia'] ?? array() ) ) : $saved['blad'];
	}
	return $result;
}

/**
 * HTML table from sheet rows (first row = headers). Everything escaped; e-mail addresses and web URLs as links.
 *
 * @param array  $rows Rows from zhr_okreg_csv_rows().
 * @param string $caption  Table caption.
 * @return string
 */
function zhr_okreg_sheet_table( array $rows, $caption ) {
	$heading = array_shift( $rows );
	$h       = '<table class="zo-tabela zo-table"><caption>' . esc_html( $caption ) . '</caption><thead><tr>';
	foreach ( $heading as $k ) {
		$h .= '<th scope="col">' . esc_html( $k ) . '</th>';
	}
	$h .= '</tr></thead><tbody>';
	foreach ( $rows as $w ) {
		$h .= '<tr>';
		foreach ( $heading as $i => $k ) {
			$h .= '<td data-label="' . esc_attr( $k ) . '">' . make_clickable( esc_html( $w[ $i ] ?? '' ) ) . '</td>';
		}
		$h .= '</tr>';
	}
	return zhr_okreg_scrollable( $h . '</tbody></table>', $caption );
}

/**
 * 1,5% codes: unit, code and a „Kopiuj” button in one row, sorted by name, with a search bar (view.js; without JS the full list).
 *
 * @param array  $rows    CSV rows (the first = headings).
 * @param string $caption Table caption.
 * @return string HTML; '' when the headings are not recognised (the plain table is used then).
 */
function zhr_okreg_codes_table( array $rows, $caption ) {
	$name = null;
	$code = null;
	$alt  = null;
	foreach ( (array) array_shift( $rows ) as $i => $k ) {
		if ( preg_match( '/kod/iu', $k ) ) {
			if ( preg_match( '/altern/iu', $k ) ) {
				$alt ??= $i;
			} else {
				$code ??= $i;
			}
		} elseif ( preg_match( '/jednostk|nazwa/iu', $k ) && ! preg_match( '/^\s*(id|nr|numer)\b/iu', $k ) ) {
			$name ??= $i;
		}
	}
	if ( null === $name || null === $code ) {
		return '';
	}
	$rows     = array_filter( $rows, static fn( $w ) => '' !== trim( $w[ $name ] ?? '' ) && '' !== trim( $w[ $code ] ?? '' ) );
	$collator = class_exists( 'Collator' ) ? new Collator( 'pl_PL' ) : null;
	if ( $collator ) {
		$collator->setAttribute( Collator::NUMERIC_COLLATION, Collator::ON ); // 2 before 10.
	}
	usort( $rows, static fn( $a, $b ) => $collator ? $collator->compare( $a[ $name ], $b[ $name ] ) : strnatcasecmp( $a[ $name ], $b[ $name ] ) );
	$id = wp_unique_id( 'zo-kody-' );
	$h  = '<div class="zo-codes"><div class="zo-units__search zo-codes__bar" role="search" aria-label="Kody jednostek" hidden><label for="' . $id . '">Szukaj jednostki albo kodu</label><div class="zo-units__field"><input id="' . $id . '" type="search" autocomplete="off" placeholder="Nazwa jednostki albo kod" aria-describedby="' . $id . '-wynik"><button type="button" class="zo-units__clear" aria-label="Wyczyść wyszukiwanie" hidden>×</button></div></div>'
		. '<p class="zo-units__result zo-codes__result" id="' . $id . '-wynik" role="status"></p>'
		. '<table class="zo-codes__table"><caption>' . esc_html( $caption ) . '</caption><thead><tr><th scope="col">Jednostka</th><th scope="col">Kod</th></tr></thead><tbody>';
	foreach ( $rows as $w ) {
		$other = null === $alt ? '' : trim( $w[ $alt ] ?? '' );
		$h    .= '<tr><th scope="row">' . esc_html( $w[ $name ] ) . '</th><td><div class="zo-kopiuj zo-codes__copy"><span class="zo-kopiuj__wartosc">' . esc_html( trim( $w[ $code ] ) ) . '</span><button type="button" class="zo-codes__button">Kopiuj</button></div>'
			. ( '' === $other ? '' : '<span class="zo-codes__other">albo: ' . esc_html( $other ) . '</span>' ) . '</td></tr>';
	}
	return $h . '</tbody></table></div>';
}

/**
 * Table in a horizontally scrollable container (theme class `zo-przewijana`): a wide table in a narrow column does not
 * widen the page. A named region with keyboard focus (WCAG 1.4.10, 2.1.1; axe scrollable-region-focusable).
 *
 * @param string $table Table HTML (already escaped).
 * @param string $caption Table caption — the region name.
 * @return string
 */
function zhr_okreg_scrollable( $table, $caption ) {
	return '<div class="zo-przewijana zo-scrollable" role="region" tabindex="0" aria-label="' . esc_attr( $caption . ' (przewiń w poziomie, jeśli się nie mieści)' ) . '">' . $table . '</div>';
}

/**
 * Google Calendar embed URL in Agenda mode from the public URL (embed?src=…, ?cid=…, …/ical/…/basic.ics).
 *
 * @param string $address Calendar URL from the settings.
 * @return string iframe URL or ''.
 */
function zhr_okreg_calendar_embed( $address ) {
	$p = wp_parse_url( (string) $address );
	if ( 'https' !== ( $p['scheme'] ?? '' ) || 'calendar.google.com' !== ( $p['host'] ?? '' ) ) {
		return '';
	}
	parse_str( $p['query'] ?? '', $q ); // shortcut: one calendar (the last src=); several calendars at once — when a district asks.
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
 * Public iCal URL of the calendar (the „Dodaj do swojego kalendarza” link): the same calendar as in the embed, an .ics file
 * to subscribe to in Google, Apple and Outlook. Works for a public calendar, and only a public one can be embedded.
 *
 * @param string $address Calendar URL from the settings.
 * @return string URL or ''.
 */
function zhr_okreg_calendar_ical( $address ) {
	parse_str( (string) wp_parse_url( zhr_okreg_calendar_embed( $address ), PHP_URL_QUERY ), $q );
	return '' === (string) ( $q['src'] ?? '' ) ? '' : 'https://calendar.google.com/calendar/ical/' . rawurlencode( (string) $q['src'] ) . '/public/basic.ics';
}

/**
 * Checks a Google URL from the settings. Returns '' (URL is fine or empty) or an error description saying where in Google
 * to find the right URL.
 *
 * @param string $key 'kalendarz_url', 'arkusz_jednostki' or 'arkusz_kody'.
 * @param string $address URL.
 * @return string
 */
function zhr_okreg_google_error( $key, $address ) {
	$address = (string) $address;
	if ( '' === $address ) {
		return '';
	}
	if ( 'kalendarz_url' === $key ) {
		if ( preg_match( '#/calendar/ical/[^/]+/private#i', (string) wp_parse_url( $address, PHP_URL_PATH ) ) ) {
			return 'To „Tajny adres w formacie iCal” — kto go zobaczy, odczyta cały kalendarz, także wydarzenia prywatne. Wklej „Publiczny adres URL kalendarza” (Kalendarz Google → Ustawienia → wybierz kalendarz → Integrowanie kalendarza). Jeśli tajny adres mógł trafić do innych osób, zresetuj go tam w Google.';
		}
		return '' === zhr_okreg_calendar_embed( $address )
			? 'To nie jest publiczny adres Kalendarza Google. W Kalendarzu Google: Ustawienia → wybierz kalendarz → Integrowanie kalendarza → skopiuj „Publiczny adres URL kalendarza” (kalendarz musi być udostępniony publicznie).'
			: '';
	}
	return '' === zhr_okreg_sheet_csv_url( $address )
		? 'To nie jest adres Arkusza Google. W Arkuszu Google: Plik → Udostępnij → Opublikuj w internecie → wybierz jedną kartę i format CSV → Opublikuj → skopiuj link.'
		: '';
}

/**
 * Hint for the administrator only (e.g. a wrong URL in the settings); a guest sees nothing.
 *
 * @param string $text Problem description.
 * @return string
 */
function zhr_okreg_admin_hint( $text ) {
	if ( '' === $text || ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	return '<p class="zhr-okreg-brak">' . esc_html( $text ) . ' <a href="' . esc_url( admin_url( 'options-general.php?page=zhr-okreg' ) ) . '">' . esc_html( 'Ustawienia okręgu' ) . '</a><span class="screen-reader-text"> ' . esc_html( '(widzi tylko administrator)' ) . '</span></p>';
}

/** Administrator hint in place of a block without data (a guest sees nothing). */
function zhr_okreg_no_data_hint( $what ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}
	return '<p class="zhr-okreg-brak"><a href="' . esc_url( admin_url( 'options-general.php?page=zhr-okreg' ) ) . '">' . esc_html( 'Uzupełnij w Ustawieniach okręgu: ' . $what ) . '</a></p>';
}

/**
 * H2 headings of the page content for the „Na tej stronie” block: anchor => text. Anchor from the heading attribute or from the text
 * (without Polish characters, unique). Patterns (`core/pattern`) and synced patterns (`core/block`) are expanded.
 * shortcut: Heading blocks only; <h2> in classic content or „Własnym HTML” is skipped — until editors report a need.
 *
 * @param int $post_id Page.
 * @return array<string, string>
 */
function zhr_okreg_h2_headings( $post_id ) {
	static $cache = array();
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$result       = array();
	$collect      = static function ( array $blocks, $depth ) use ( &$collect, &$result ) {
		foreach ( $blocks as $b ) {
			$name_value = (string) $b['blockName'];
			if ( 'core/heading' === $name_value && 2 === (int) ( $b['attrs']['level'] ?? 2 ) ) {
				$text = trim( html_entity_decode( wp_strip_all_tags( (string) $b['innerHTML'] ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' === $text ) {
					continue;
				}
				$id = (string) ( $b['attrs']['anchor'] ?? '' );
				if ( '' === $id && preg_match( '/<h2[^>]*\sid="([^"]+)"/', (string) $b['innerHTML'], $m ) ) {
					$id = $m[1];
				}
				if ( '' === $id ) {
					$source_kind = sanitize_title( $text );
					$source_kind = '' === $source_kind ? 'sekcja' : $source_kind;
					$id          = $source_kind;
					for ( $i = 2; isset( $result[ $id ] ); $i++ ) {
						$id = $source_kind . '-' . $i;
					}
				}
				$result[ $id ] = $text;
			} elseif ( $depth < 5 && 'core/pattern' === $name_value && ! empty( $b['attrs']['slug'] ) ) {
				$w = WP_Block_Patterns_Registry::get_instance()->get_registered( (string) $b['attrs']['slug'] );
				$collect( $w ? parse_blocks( (string) $w['content'] ) : array(), $depth + 1 );
			} elseif ( $depth < 5 && 'core/block' === $name_value && ! empty( $b['attrs']['ref'] ) ) {
				$collect( parse_blocks( (string) get_post_field( 'post_content', (int) $b['attrs']['ref'] ) ), $depth + 1 );
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				$collect( $b['innerBlocks'], $depth );
			}
		}
	};
	$content_html = $post_id ? (string) get_post_field( 'post_content', $post_id ) : '';
	if ( has_block( 'zhr-okreg/na-tej-stronie', $content_html ) ) {
		$collect( parse_blocks( $content_html ), 0 );
	}
	$cache[ $post_id ] = $result;
	return $result;
}

/**
 * Anchors for H2 headings without an id on a page with the „Na tej stronie” block — the same ones the table of contents shows. Each anchor
 * goes to one heading (e.g. „Kontakt” in the footer does not get the id a second time).
 */
add_filter(
	'render_block_core/heading',
	static function ( $html ) {
		static $used = array();
		if ( ! is_singular() || ! preg_match( '/^\s*<h2\b([^>]*)>/', $html, $m ) ) {
			return $html;
		}
		if ( preg_match( '/\sid="([^"]+)"/', $m[1], $has_id ) ) {
			$used[ $has_id[1] ] = true;
			return $html;
		}
		$text = trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
		foreach ( zhr_okreg_h2_headings( (int) get_queried_object_id() ) as $id => $t ) {
			if ( $t === $text && ! isset( $used[ $id ] ) ) {
				$used[ $id ] = true;
				return (string) preg_replace( '/^(\s*<h2\b)/', '$1 id="' . esc_attr( $id ) . '"', $html, 1 );
			}
		}
		return $html;
	}
);

/**
 * Editors (without administrator rights) insert only blocks from this list; the administrator has no limits.
 * Blocks already in the content stay; the list applies to inserting new ones.
 */
add_filter(
	'allowed_block_types_all',
	static function ( $allowed ) {
		if ( current_user_can( 'manage_options' ) ) {
			return $allowed;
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
			'zhr-okreg/unit-map',
			'zhr-okreg/kalendarz',
			'zhr-okreg/podstrony',
			'zhr-okreg/kontakty',
			'zhr-okreg/na-tej-stronie',
			'zhr-okreg/w-tej-sekcji',
		);
	}
);

/**
 * Page section for the section navigation. First the main menu (the newest published navigation menu — the same one
 * the header uses without a selected menu): the group (submenu) that contains a link to the page or itself leads to it;
 * group links without the link to the page of the group itself (its name is the title). When the page is not in the menu — the page tree:
 * parent and siblings, and for a page without a parent — its children. No link to another page = no navigation.
 *
 * @param int $post_id Page.
 * @return array{tytul: string, strona: int, linki: array<int, array{etykieta: string, url: string, id: int, biezaca: bool}>}|null „strona”: page of the menu group, 0 = none or a section from the page tree.
 */
function zhr_okreg_section( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id || 'page' !== get_post_type( $post_id ) || (int) get_option( 'page_on_front' ) === $post_id ) {
		return null;
	}
	$here = untrailingslashit( (string) wp_parse_url( (string) get_permalink( $post_id ), PHP_URL_PATH ) );
	// Plain permalinks („?page_id=5”) have no path: match by ID only.
	// A link with an anchor (e.g. „/dla-instruktorow/#dokumenty”) leads to a part of a page, so it is not the current page.
	$has_id = static fn( $a ) => ! str_contains( (string) ( $a['url'] ?? '' ), '#' ) && ( ( (int) ( $a['id'] ?? 0 ) === $post_id && 'post-type' === ( $a['kind'] ?? 'post-type' ) )
		|| ( '' !== $here && '' !== (string) ( $a['url'] ?? '' ) && untrailingslashit( (string) wp_parse_url( (string) $a['url'], PHP_URL_PATH ) ) === $here ) );
	$menu   = get_posts(
		array(
			'post_type'   => 'wp_navigation',
			'post_status' => 'publish',
			'numberposts' => 1,
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);
	$search = static function ( $blocks ) use ( &$search, $has_id ) {
		foreach ( $blocks as $b ) {
			if ( 'core/navigation-submenu' === $b['blockName'] ) {
				$links = array();
				$yes   = $has_id( $b['attrs'] );
				// Groups in a submenu (submenu in a submenu, e.g. „Dla instruktorów” in two columns): their links flattened, as in the mockup.
				$children = array();
				foreach ( $b['innerBlocks'] as $d ) {
					$children = array_merge( $children, 'core/navigation-submenu' === $d['blockName'] ? $d['innerBlocks'] : array( $d ) );
				}
				foreach ( $children as $d ) {
					if ( 'core/navigation-link' !== $d['blockName'] || '' === trim( wp_strip_all_tags( (string) ( $d['attrs']['label'] ?? '' ) ) ) ) {
						continue;
					}
					$own = ! str_contains( (string) ( $d['attrs']['url'] ?? '' ), '#' ) && ( ( (int) ( $d['attrs']['id'] ?? 0 ) && (int) ( $d['attrs']['id'] ?? 0 ) === (int) ( $b['attrs']['id'] ?? -1 ) )
						|| ( '' !== (string) ( $d['attrs']['url'] ?? '' ) && ( $d['attrs']['url'] ?? '' ) === ( $b['attrs']['url'] ?? '' ) ) );
					$yes = $yes || $has_id( $d['attrs'] );
					if ( ! $own ) {
						$links[] = array(
							'etykieta' => wp_strip_all_tags( (string) $d['attrs']['label'] ),
							'url'      => (string) ( $d['attrs']['url'] ?? '' ),
							'id'       => 'post-type' === ( $d['attrs']['kind'] ?? '' ) ? (int) ( $d['attrs']['id'] ?? 0 ) : 0,
							'biezaca'  => $has_id( $d['attrs'] ),
						);
					}
				}
				if ( $yes ) {
					$own_url = (string) ( $b['attrs']['url'] ?? '' );
					return array(
						'tytul'  => wp_strip_all_tags( (string) ( $b['attrs']['label'] ?? '' ) ),
						'linki'  => $links,
						'strona' => 'post-type' === ( $b['attrs']['kind'] ?? '' ) ? (int) ( $b['attrs']['id'] ?? 0 ) : ( str_contains( $own_url, '#' ) ? 0 : url_to_postid( $own_url ) ),
					);
				}
			}
			$w = $search( $b['innerBlocks'] ?? array() );
			if ( $w ) {
				return $w;
			}
		}
		return null;
	};
	$s      = $menu ? $search( parse_blocks( $menu[0]->post_content ) ) : null;
	if ( ! $s ) {
		$parent_page = (int) wp_get_post_parent_id( $post_id );
		$front_page  = $parent_page ? $parent_page : $post_id;
		$page_list   = get_pages(
			array(
				'parent'       => $front_page,
				'hierarchical' => false,
				'sort_column'  => 'menu_order,post_title',
			)
		);
		$s           = array(
			'tytul'  => get_the_title( $front_page ),
			'strona' => 0,
			'linki'  => array_map(
				static fn( $p ) => array(
					'etykieta' => get_the_title( $p ),
					'url'      => get_permalink( $p ),
					'id'       => $p->ID,
					'biezaca'  => $p->ID === $post_id,
				),
				$page_list
			),
		);
	}
	// Visitors do not get links to pages they cannot read or that have no content yet.
	$s['linki'] = array_values( array_filter( $s['linki'], static fn( $l ) => $l['biezaca'] || ! ( ( $l['id'] && zhr_okreg_page_restricted( $l['id'] ) ) || zhr_okreg_hide_link( $l['url'] ) ) ) );
	return '' !== $s['tytul'] && array_filter( $s['linki'], static fn( $l ) => ! $l['biezaca'] ) ? $s : null;
}
