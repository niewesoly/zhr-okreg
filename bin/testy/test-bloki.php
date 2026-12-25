<?php
/**
 * Test of the plugin dynamic blocks (wp eval-file): CSV from Google Sheets, Google URLs, escaping, fallback copy on network error,
 * calendar without iframe before click, subpage cards. Fictional data, no network (responses substituted by a filter).
 * Result: „OK n” or an exception with a description. After the test it restores the settings and removes the test pages.
 *
 * @package zhr-okreg-ustawienia
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}
$previous      = get_option( ZHR_OKREG_OPTION, null );
$n             = 0;
$ok            = static function ( $condition, $description ) use ( &$n ) {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $description ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- test w WP-CLI.
	}
	++$n;
};
$response_body = null; // Substituted HTTP response (array or WP_Error).
$queries       = 0;
$http_filter   = static function () use ( &$response_body, &$queries ) {
	++$queries;
	return $response_body;
};
add_filter( 'pre_http_request', $http_filter, 10, 3 );
$page_list = array();
wp_set_current_user( 0 );
// Pages without content get no links (0.13.2): test pages created without content get a line of text.
$fill_content = static function ( $data ) {
	$data['post_content'] = 'page' === $data['post_type'] && '' === $data['post_content'] ? '<p>Treść.</p>' : $data['post_content'];
	return $data;
};
add_filter( 'wp_insert_post_data', $fill_content );

try {
	// CSV: quotes, commas and newlines in fields, double quote, BOM, CRLF, Polish characters, note row above the header row, empty column.
	$csv = "\xEF\xBB\xBF,KRS,0000000000,,\r\nID,Jednostka,\"KOD 1,5%\",,Uwagi\r\n01,\"Szczep \"\"Sosnowy Gaj\"\"\",ŻÓŁW-1,,\"pierwsza linia\ndruga, z przecinkiem\"\r\n02,Gromada Źdźbło,,,\r\n,,,,\r\n";
	$w   = zhr_okreg_csv_rows( $csv );
	$ok( array( 'ID', 'Jednostka', 'KOD 1,5%', 'Uwagi' ) === $w[0], 'header row after the note row, no empty column' );
	$ok( 'Szczep "Sosnowy Gaj"' === $w[1][1], 'double quote and Polish characters' );
	$ok( "pierwsza linia\ndruga, z przecinkiem" === $w[1][3], 'newline and comma in a field' );
	$ok( 3 === count( $w ) && array( '02', 'Gromada Źdźbło', '', '' ) === $w[2], 'empty row skipped, short row padded' );
	$ok( array() === zhr_okreg_csv_rows( '' ), 'empty CSV' );

	// Sheet and calendar URLs.
	$ok( 'https://docs.google.com/spreadsheets/d/AbC_1-x/export?format=csv&gid=42' === zhr_okreg_sheet_csv_url( 'https://docs.google.com/spreadsheets/d/AbC_1-x/edit?usp=sharing#gid=42' ), 'edit URL → CSV export with gid' );
	$ok( 'https://docs.google.com/spreadsheets/d/e/2PACX-z/pub?output=csv' === zhr_okreg_sheet_csv_url( 'https://docs.google.com/spreadsheets/d/e/2PACX-z/pubhtml' ), 'publish to the web → pub CSV' );
	$ok( '' === zhr_okreg_sheet_csv_url( 'https://example.invalid/spreadsheets/d/x/edit' ) && '' === zhr_okreg_sheet_csv_url( 'http://docs.google.com/spreadsheets/d/x/edit' ), 'only https://docs.google.com' );
	$ok( str_contains( zhr_okreg_calendar_embed( 'https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com&ctz=Europe%2FWarsaw' ), 'src=abc%40group.calendar.google.com' ), 'calendar: src' );
	$ok( str_contains( zhr_okreg_calendar_embed( 'https://calendar.google.com/calendar/u/0?cid=' . base64_encode( 'abc@group.calendar.google.com' ) ), 'mode=AGENDA' ), 'calendar: cid and agenda (Harmonogram) mode' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- tak Google koduje cid.
	$ok( '' === zhr_okreg_calendar_embed( 'https://example.invalid/calendar?src=x' ) && '' === zhr_okreg_calendar_embed( 'https://calendar.google.com/calendar/embed?src=%22%3E%3Cscript%3E' ), 'calendar: foreign host and odd src rejected' );

	// Table escaping.
	$t = zhr_okreg_sheet_table( array( array( 'Nazwa<b>', 'Kontakt' ), array( '<script>alert(1)</script>', 'druzyna@okreg-przykladowy.invalid' ) ), 'Podpis & <i>' );
	$ok( ! str_contains( $t, '<script>' ) && str_contains( $t, '&lt;script&gt;' ), 'cell content escaped' );
	$ok( str_contains( $t, '<caption>Podpis &amp; &lt;i&gt;</caption>' ) && str_contains( $t, '<th scope="col">Nazwa&lt;b&gt;</th>' ), 'caption and th scope' );
	$ok( str_contains( $t, 'data-label="Nazwa&lt;b&gt;"' ) && str_contains( $t, 'href="mailto:druzyna@okreg-przykladowy.invalid"' ), 'card label and e-mail as a link' );

	// 1,5% codes (T465 M4): recognised headings → name, code, „Kopiuj”, sorted; unknown headings → plain table.
	$codes = zhr_okreg_codes_table( array( array( 'ID jednostki', 'Jednostka', 'KOD 1,5%', 'KOD 1,5% alternatywny' ), array( '01', 'Żuraw <b>', 'PRZ-ZURAW', '' ), array( '02', 'Dąb', 'PRZ-DAB', 'PRZ-002' ), array( '03', '', 'PRZ-X', '' ), array( '04', 'Bez kodu', '', '' ) ), 'Kody' );
	$ok( 2 === substr_count( $codes, 'zo-codes__button' ) && strpos( $codes, 'Dąb' ) < strpos( $codes, 'Żuraw &lt;b&gt;' ) && str_contains( $codes, 'albo: PRZ-002' ) && 1 === substr_count( $codes, 'albo:' ) && ! str_contains( $codes, 'Bez kodu' ), 'codes: sorted, escaped, copy button, alternative code, empty rows hidden' );
	$ok( '' === zhr_okreg_codes_table( array( array( 'A', 'B' ), array( '1', '2' ) ), 'Kody' ), 'codes: unknown headings → plain table' );
	$ok( str_contains( apply_filters( 'the_content', '<p>W tabeli „Gromady i drużyny Okręgu” wybierz miejscowość. Przy każdej jednostce jest kontakt.</p>' ), 'wpisz swoją miejscowość' ), 'old „W tabeli…” step corrected at render time' );

	// Fetching: data → cache; network error → last good copy; HTML (login) is not data.
	$address = 'https://docs.google.com/spreadsheets/d/TEST-bloki/edit';
	$key     = 'zhr_okreg_arkusz_' . md5( zhr_okreg_sheet_csv_url( $address ) );
	$cleanup = static function () use ( $key ) {
		delete_transient( $key );
		delete_option( $key );
	};
	$cleanup();
	$response_body = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array( 'content-type' => 'text/csv' ),
		'body'     => "Jednostka,Kod\nDrużyna A,X-1\n",
	);
	$d1            = zhr_okreg_sheet_data( $address );
	$ok( $d1 && 'X-1' === $d1['wiersze'][1][1] && 1 === $queries, 'fetch and parse' );
	zhr_okreg_sheet_data( $address );
	$ok( 1 === $queries, 'second view from cache (no request)' );
	delete_transient( $key );
	$response_body = new WP_Error( 'http_request_failed', 'timeout' );
	$d2            = zhr_okreg_sheet_data( $address );
	$ok( $d2 && $d2['czas'] === $d1['czas'] && 'X-1' === $d2['wiersze'][1][1], 'network error → last good copy with its date' );
	$cleanup();
	$response_body = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array(),
		'body'     => '<!DOCTYPE html><html>Zaloguj się</html>',
	);
	$ok( null === zhr_okreg_sheet_data( $address ), 'login page is not treated as data' );
	$ok( str_contains( zhr_okreg_sheet_error(), 'nie jest opublikowany' ), 'login page: reason „nieopublikowany”' );
	$cleanup();

	// Time-limited fallback copy: fresh fetch, outage within the window → copy with its date, after the deadline → none; „Odśwież teraz”.
	$csv_ok        = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array(),
		'body'     => "Jednostka,Kod\nDrużyna A,X-1\n",
	);
	$response_body = $csv_ok;
	$d1            = zhr_okreg_sheet_data( $address );
	$ok( $d1 && time() - $d1['czas'] < 5 && '' === zhr_okreg_sheet_error(), 'fresh fetch without error' );
	delete_transient( $key );
	update_option( $key, array_merge( $d1, array( 'czas' => time() - 6 * DAY_IN_SECONDS ) ), false );
	$response_body = array(
		'response' => array( 'code' => 503 ),
		'headers'  => array(),
		'body'     => '',
	);
	$d2            = zhr_okreg_sheet_data( $address );
	$ok( $d2 && time() - 6 * DAY_IN_SECONDS === $d2['czas'] && str_contains( zhr_okreg_sheet_error(), 'chwilowo nie odpowiada' ), 'Google not responding, 6-day-old copy → copy with its date' );
	delete_transient( $key );
	update_option( $key, array_merge( $d1, array( 'czas' => time() - 8 * DAY_IN_SECONDS ) ), false );
	$response_body = new WP_Error( 'http_request_failed', 'timeout' );
	$ok( null === zhr_okreg_sheet_data( $address ) && str_contains( zhr_okreg_sheet_error(), 'starsza niż 7 dni' ), 'copy older than 7 days → unavailable' );
	$before = $queries;
	$ok( null === zhr_okreg_sheet_data( $address ) && $before === $queries && str_contains( zhr_okreg_sheet_error(), 'chwilowo' ), 'error remembered for 15 min (no request)' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'arkusz_jednostki' => $address ) ) );
	$response_body = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array(),
		'body'     => "Jednostka,Kod\nDrużyna B,Y-2\nDrużyna C,Z-3\n",
	);
	$result        = zhr_okreg_sheet_refresh();
	$d3            = zhr_okreg_sheet_data( $address );
	$ok( $before + 1 === $queries && 'Y-2' === $d3['wiersze'][1][1] && str_contains( implode( ' ', $result ), 'wierszy: 2' ), '„Odśwież teraz”: cache cleared, new data' );
	delete_transient( $key );
	$second    = null;
	$meanwhile = static function ( $pre ) use ( &$meanwhile, &$second, $address ) {
		remove_filter( 'pre_http_request', $meanwhile, 9 );
		$second = zhr_okreg_sheet_data( $address );
		return $pre;
	};
	add_filter( 'pre_http_request', $meanwhile, 9 );
	$before = $queries;
	zhr_okreg_sheet_data( $address );
	$ok( $before + 1 === $queries && 'Y-2' === ( $second['wiersze'][1][1] ?? '' ), 'refresh in progress: another visitor gets the saved copy, no second request' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'arkusz_kody' => $address ) ) );
	$ok( is_array( get_option( $key ) ), 'the same sheet in the other field: copy stays' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array() ) );
	$ok( false === get_option( $key ) && false === get_transient( $key ), 'sheet no longer in the settings: its copy is deleted' );
	$cleanup();

	// A newer draft with the same slug does not hide the published page.
	foreach ( array( array( 'publish', '2026-01-01 10:00:00' ), array( 'draft', '2026-01-02 10:00:00' ) ) as list( $page_status, $page_date ) ) {
		$page_list[] = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => $page_status,
				'post_title'  => 'Okr ten sam adres',
				'post_name'   => 'okr-ten-sam-adres',
				'post_date'   => $page_date,
			)
		);
	}
	$ok( zhr_okreg_district_page( 'okr-ten-sam-adres' ) === $page_list[ count( $page_list ) - 2 ], 'district page: published one, not the newer draft' );

	// Google URL validation on save: a bad URL does not overwrite the previous one, secret iCal rejected.
	$ical_secret = 'https://calendar.google.com/calendar/ical/abc%40group.calendar.google.com/private-0123456789abcdef/basic.ics';
	$ok( str_contains( zhr_okreg_google_error( 'kalendarz_url', $ical_secret ), 'Tajny adres' ), 'secret iCal URL detected' );
	$ok( '' === zhr_okreg_google_error( 'kalendarz_url', 'https://calendar.google.com/calendar/ical/abc%40group.calendar.google.com/public/basic.ics' ) && '' === zhr_okreg_google_error( 'kalendarz_url', 'https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com' ), 'public iCal and embed accepted' );
	$ok( '' !== zhr_okreg_google_error( 'arkusz_kody', 'https://docs.google.com/document/d/x/edit' ) && '' === zhr_okreg_google_error( 'arkusz_kody', 'https://docs.google.com/spreadsheets/d/e/2PACX-z/pub?output=csv' ), 'sheet: document rejected, CSV accepted' );
	update_option(
		ZHR_OKREG_OPTION,
		zhr_okreg_sanitize(
			array(
				'kalendarz_url' => 'https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com',
				'arkusz_kody'   => $address,
			)
		)
	);
	$o = zhr_okreg_sanitize(
		array(
			'kalendarz_url' => $ical_secret,
			'arkusz_kody'   => 'https://example.invalid/arkusz',
		)
	);
	$ok( str_contains( $o['kalendarz_url'], 'embed?src=' ) && $address === $o['arkusz_kody'], 'bad URL → previous value kept, secret iCal not saved' );
	delete_option( ZHR_OKREG_OPTION );
	$ok( '' === zhr_okreg_sanitize( array( 'kalendarz_url' => $ical_secret ) )['kalendarz_url'], 'no previous value: field empty' );

	// Hints on the page: the administrator sees the reason, a guest sees a neutral message.
	update_option(
		ZHR_OKREG_OPTION,
		array(
			'kalendarz_url' => 'https://example.invalid/kalendarz',
			'arkusz_kody'   => $address,
		)
	);
	$response_body  = new WP_Error( 'http_request_failed', 'timeout' );
	$guest_calendar = do_blocks( '<!-- wp:zhr-okreg/kalendarz /-->' );
	$guest_sheet    = do_blocks( '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->' );
	$ok( str_contains( $guest_calendar, 'chwilowo niedostępny' ) && ! str_contains( $guest_calendar, 'Uzupełnij' ) && ! str_contains( $guest_calendar, 'zhr-okreg-brak' ) && ! str_contains( $guest_sheet, 'zhr-okreg-brak' ), 'guest: neutral messages' );
	$admin = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);
	wp_set_current_user( (int) ( $admin[0] ?? 0 ) );
	$adm_k = do_blocks( '<!-- wp:zhr-okreg/kalendarz /-->' );
	$adm_a = do_blocks( '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->' );
	wp_set_current_user( 0 );
	$ok( str_contains( $adm_k, 'To nie jest publiczny adres Kalendarza Google' ) && ! str_contains( $adm_k, 'Uzupełnij' ), 'administrator: calendar — bad URL, not „Uzupełnij”' );
	$ok( str_contains( $adm_a, 'Google chwilowo nie odpowiada' ), 'administrator: sheet — Google not responding' );
	$cleanup();

	// Block render.
	update_option(
		ZHR_OKREG_OPTION,
		zhr_okreg_sanitize(
			array(
				'arkusz_kody'   => $address,
				'kalendarz_url' => 'https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com',
			)
		)
	);
	$response_body = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array(),
		'body'     => "Jednostka,Kod\nDrużyna A,X-1\n",
	);
	$h             = do_blocks( '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->' );
	$ok( str_contains( $h, '<caption>Kody jednostek do celu szczegółowego 1,5%</caption>' ) && str_contains( $h, 'Stan na:' ), 'sheet: caption and „Stan na”' );
	$ok( str_contains( $h, 'zo-arkusz-link--nad' ) && strpos( $h, 'Lista kodów jednostek</span> <em>Arkusz Google · otwiera się w nowej karcie</em>' ) < strpos( $h, '<table' ) && str_contains( $h, 'target="_blank"' ) && ! str_contains( $h, 'Otwórz w Arkuszu Google' ), 'codes sheet: highlighted link to the Google Sheet above the table (in a new tab), no second one below it' );
	$cleanup();
	$response_body = new WP_Error( 'http_request_failed', 'timeout' );
	$h             = do_blocks( '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->' );
	$ok( str_contains( $h, 'chwilowo niedostępna' ) && str_contains( $h, 'Lista kodów jednostek' ), 'sheet without data and without a copy: message + link' );
	$ok( zhr_okreg_sheet_table( array( array( 'A' ), array( '1' ) ), 'Kody <x>' ) === '<div class="zo-przewijana zo-scrollable" role="region" tabindex="0" aria-label="Kody &lt;x&gt; (przewiń w poziomie, jeśli się nie mieści)"><table class="zo-tabela zo-table"><caption>Kody &lt;x&gt;</caption><thead><tr><th scope="col">A</th></tr></thead><tbody><tr><td data-label="A">1</td></tr></tbody></table></div>', 'sheet table in a scrollable region with a name (escaped)' );
	$ok( '' === trim( do_blocks( '<!-- wp:zhr-okreg/arkusz /-->' ) ), 'sheet without a URL in settings: guest sees nothing' );
	$k = do_blocks( '<!-- wp:zhr-okreg/kalendarz /-->' );
	$ok( ! str_contains( $k, '<iframe' ) && str_contains( $k, 'data-src="https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com' ) && str_contains( $k, 'Pokaż kalendarz z Google' ), 'calendar: no iframe before click' );
	$ok( str_contains( $k, '<a href="https://calendar.google.com/calendar/ical/abc%40group.calendar.google.com/public/basic.ics">Dodaj do swojego kalendarza</a>' ), 'calendar: „Dodaj do swojego kalendarza” — public iCal of this calendar' );
	$ok( '' === zhr_okreg_calendar_ical( 'https://example.invalid/x' ), 'calendar: no Google calendar, no iCal URL' );

	// Contacts per matter: real table from roles (female/male form), OZK and the office.
	update_option(
		ZHR_OKREG_OPTION,
		zhr_okreg_sanitize(
			array(
				'email'     => 'biuro@okreg-przykladowy.invalid',
				'ozk_email' => 'ozk@okreg-przykladowy.invalid',
				'role'      => array(
					array(
						'funkcja' => 'skarbnik',
						'forma'   => 'z',
						'email'   => 'skarb@okreg-przykladowy.invalid',
						'sprawy'  => 'Faktury <b>i</b> składki',
					),
					array( 'funkcja' => 'sekretarz' ),
				),
			)
		)
	);
	$h = do_blocks( '<!-- wp:zhr-okreg/kontakty /-->' );
	$ok( str_contains( $h, '<caption>Adresy do konkretnych spraw</caption>' ) && 3 === substr_count( $h, '<th scope="col">' ), 'contacts: caption and 3 column headers' );
	$ok( str_contains( $h, '<th scope="row">Faktury i składki</th>' ) && str_contains( $h, 'Skarbniczka Zarządu Okręgu' ), 'contacts: matter without HTML, female form' );
	$ok( str_contains( $h, 'mailto:ozk@okreg-przykladowy.invalid' ) && str_contains( $h, 'Wszystkie inne sprawy' ) && ! str_contains( $h, 'Sekretar' ), 'contacts: OZK, office, role without a contact skipped' );

	// SEO: Organization with its own KRS without parentOrganization; without KRS — a local ZHR unit.
	update_option(
		ZHR_OKREG_OPTION,
		zhr_okreg_sanitize(
			array(
				'krs_wlasny' => '0000999999',
				'nip'        => '000-000-00-00',
			)
		)
	);
	$org = zhr_okreg_organization();
	$ok( 'Organization' === $org['@type'] && '0000999999' === $org['identifier'][0]['value'] && ! isset( $org['parentOrganization'] ) && '000-000-00-00' === $org['taxID'], 'SEO: own KRS' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array() ) );
	$org = zhr_okreg_organization();
	$ok( '0000057720' === $org['parentOrganization']['identifier']['value'] && ! isset( $org['identifier'] ), 'SEO: district without KRS — parentOrganization ZHR' );

	// Subpage cards: menu_order ordering, teaser.
	$parent_page = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Test działu',
		)
	);
	$page_list[] = $parent_page;
	$page_list[] = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Druga',
			'post_parent' => $parent_page,
			'menu_order'  => 2,
		)
	);
	$page_list[] = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Pierwsza',
			'post_parent'  => $parent_page,
			'menu_order'   => 1,
			'post_excerpt' => 'Zajawka <b>pierwszej</b>',
		)
	);
	$block_item  = new WP_Block(
		array(
			'blockName'    => 'zhr-okreg/podstrony',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		),
		array( 'postId' => $parent_page )
	);
	$h           = $block_item->render();
	$ok( strpos( $h, 'Pierwsza' ) < strpos( $h, 'Druga' ) && str_contains( $h, '<h2 class="wp-block-heading">W tej sekcji</h2>' ), 'subpages: order and heading' );
	$ok( str_contains( $h, 'Zajawka pierwszej' ) && 1 === substr_count( $h, '<p>' ), 'subpages: teaser without HTML, only when filled in' );
	$block_item = new WP_Block(
		array(
			'blockName'    => 'zhr-okreg/podstrony',
			'attrs'        => array( 'naglowek' => '' ),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		),
		array( 'postId' => $parent_page )
	);
	$h          = $block_item->render();
	$ok( ! str_contains( $h, '<h3' ) && 2 === substr_count( $h, '<h2 class="zo-karta__t zo-card__t">' ), 'subpages without a section heading: cards as h2 (no h1 → h3 jump)' );

	// „Na tej stronie”: list of H2s (anchor from the attribute or from the text, unique), id added to headings without an id, h3 skipped.
	$toc_id      = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Test spisu',
			'post_content' => '<!-- wp:zhr-okreg/na-tej-stronie /--><!-- wp:heading {"anchor":"wiek"} --><h2 class="wp-block-heading" id="wiek">Dla kogo?</h2><!-- /wp:heading -->'
				. '<!-- wp:heading --><h2 class="wp-block-heading">Ile to kosztuje &amp; kiedy?</h2><!-- /wp:heading --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Pod-sekcja</h3><!-- /wp:heading -->'
				. '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2 class="wp-block-heading">Ile to kosztuje &amp; kiedy?</h2><!-- /wp:heading --></div><!-- /wp:group -->',
		)
	);
	$page_list[] = $toc_id;
	$ok(
		array(
			'wiek'                    => 'Dla kogo?',
			'ile-to-kosztuje-kiedy'   => 'Ile to kosztuje & kiedy?',
			'ile-to-kosztuje-kiedy-2' => 'Ile to kosztuje & kiedy?',
		) === zhr_okreg_h2_headings( $toc_id ),
		'toc: anchors from the attribute and from the text, no h3, unique'
	);
	query_posts( array( 'page_id' => $toc_id ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: główne zapytanie jak na stronie.
	the_post();
	$h = do_blocks( get_post_field( 'post_content', $toc_id ) );
	wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query -- para do query_posts.
	$ok( str_contains( $h, '<nav class="zo-toc wp-block-zhr-okreg-na-tej-stronie" aria-label="Na tej stronie">' ) && str_contains( $h, '<a href="#ile-to-kosztuje-kiedy">Ile to kosztuje &amp; kiedy?</a>' ), 'toc: nav with a label and links' );
	$ok( 1 === substr_count( $h, 'id="wiek"' ) && 1 === substr_count( $h, 'id="ile-to-kosztuje-kiedy"' ) && 1 === substr_count( $h, 'id="ile-to-kosztuje-kiedy-2"' ) && ! str_contains( $h, '<h3 class="wp-block-heading" id=' ), 'toc: id added once to each H2' );
	$one         = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Test spisu 2',
			'post_content' => '<!-- wp:zhr-okreg/na-tej-stronie /--><!-- wp:heading --><h2 class="wp-block-heading">Pierwsza</h2><!-- /wp:heading --><!-- wp:heading --><h2 class="wp-block-heading">Druga</h2><!-- /wp:heading -->',
		)
	);
	$page_list[] = $one;
	$block_item  = new WP_Block(
		array(
			'blockName'    => 'zhr-okreg/na-tej-stronie',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		),
		array( 'postId' => $one )
	);
	$ok( '' === trim( $block_item->render() ), 'toc: two H2 headings — shows nothing (toc from three)' );

	// Cloudflare Rocket Loader: every script with data-cfasync="false" (default), can be turned off in settings.
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'bez_rocket' => '1' ) ) );
	$ok( str_contains( wp_get_script_tag( array( 'src' => 'https://example.invalid/a.js' ) ), 'data-cfasync="false"' ) && str_contains( wp_get_inline_script_tag( '1;', array( 'type' => 'importmap' ) ), 'data-cfasync="false"' ), 'Rocket Loader: attribute in scripts and importmap' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'bez_rocket' => '0' ) ) );
	$ok( ! str_contains( wp_get_script_tag( array( 'src' => 'https://example.invalid/a.js' ) ), 'data-cfasync' ), 'Rocket Loader: turned off in settings' );
	delete_option( ZHR_OKREG_OPTION );
	$ok( zhr_okreg_skip_rocket_loader(), 'Rocket Loader: disabled by default, before settings are saved' );

	// Content width from mockups: fixed „75rem” in older page content → variable --zo-szerokosc; other widths unchanged.
	$width_old    = do_blocks( '<!-- wp:group {"layout":{"type":"constrained","contentSize":"75rem"}} --><div class="wp-block-group"><p>x</p></div><!-- /wp:group -->' );
	$width_other  = do_blocks( '<!-- wp:group {"layout":{"type":"constrained","contentSize":"40rem"}} --><div class="wp-block-group"><p>x</p></div><!-- /wp:group -->' );
	$width_styles = wp_style_engine_get_stylesheet_from_context( 'block-supports' );
	$ok( str_contains( $width_styles, 'max-width:var(--zo-szerokosc)' ) && ! str_contains( $width_styles, 'max-width:75rem' ) && str_contains( $width_styles, 'max-width:40rem' ) && str_contains( $width_old . $width_other, 'is-layout-constrained' ), 'layout: contentSize 75rem → var(--zo-szerokosc), others unchanged' );
	do_blocks( '<!-- wp:group {"layout":{"type":"constrained","contentSize":"var(u002du002dzo-szerokosc)"}} --><div class="wp-block-group"><p>x</p></div><!-- /wp:group -->' );
	$ok( ! str_contains( wp_style_engine_get_stylesheet_from_context( 'block-supports' ), 'u002d' ), 'layout: broken width from starter kit 0.12.2 fixed at render time' );

	// „Aktualizacja” line in the page header: only on fees and documents.
	$updated_block    = '<!-- wp:group {"className":"zo-aktualizacja"} --><div class="wp-block-group zo-aktualizacja"><p>Aktualizacja:</p><time datetime="2026-01-02">2.01.2026</time></div><!-- /wp:group -->';
	$contact          = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Kontakt test',
		)
	);
	$contact_calendar = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Kalendarz test',
		)
	);
	array_push( $page_list, $contact, $contact_calendar );
	$set_value           = zhr_okreg_settings();
	$set_value['strony'] = array(
		'kontakt'          => $contact,
		'kalendarz'        => $contact_calendar,
		'dla-instruktorow' => $one,
	);
	update_option( ZHR_OKREG_OPTION, $set_value );
	query_posts( array( 'page_id' => $contact ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: główne zapytanie jak na stronie.
	$updated_contact = do_blocks( $updated_block );
	query_posts( array( 'page_id' => $contact_calendar ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: strona „Kalendarz”.
	$updated_calendar = do_blocks( $updated_block );
	query_posts( array( 'page_id' => $one ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: strona „Dla instruktorów”.
	$updated_instr = do_blocks( $updated_block );
	query_posts( array( 'page_id' => $toc_id ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: inna strona.
	$updated_other = do_blocks( $updated_block );
	wp_update_post(
		array(
			'ID'        => $contact_calendar,
			'post_name' => 'skladki-test',
		)
	);
	query_posts( array( 'page_id' => $contact_calendar ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: strona składek.
	$updated_fees = do_blocks( $updated_block );
	update_post_meta( $toc_id, '_wp_page_template', 'page-dokument' );
	query_posts( array( 'page_id' => $toc_id ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: dokument.
	$updated_document = do_blocks( $updated_block );
	$updated_no_date  = do_blocks( preg_replace( '#<time.*?</time>#', '', $updated_block ) );
	delete_post_meta( $toc_id, '_wp_page_template' );
	wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query -- para do query_posts.
	$ok( ! str_contains( $updated_contact . $updated_calendar . $updated_instr . $updated_other, 'zo-aktualizacja' ) && str_contains( $updated_fees, 'zo-aktualizacja' ) && str_contains( $updated_document, 'zo-aktualizacja' ), 'header: update date only on fees and documents' );

	$ok( '' === trim( $updated_no_date ), 'header: no bare „Aktualizacja:” label without a date' );

	// Cropped photo frames: file width from frame height × photo ratio, without „auto” (M9); other photos unchanged.
	$photo_id    = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => 'Test',
		),
		'test-m9.jpg'
	);
	$page_list[] = $photo_id;
	wp_update_attachment_metadata(
		$photo_id,
		array(
			'width'  => 2400,
			'height' => 1600,
			'file'   => 'test-m9.jpg',
		)
	);
	$photo   = static fn( $frame ) => do_blocks( '<!-- wp:image {"id":' . $photo_id . ',"className":"' . $frame . '"} --><figure class="wp-block-image ' . $frame . '"><img src="x.jpg" alt="" class="wp-image-' . $photo_id . '"/></figure><!-- /wp:image -->' );
	$ok( str_contains( $photo( 'zo-foto zo-foto--45' ), 'sizes="(min-width: 1200px) 960px, 100vw"' ) && ! str_contains( $photo( 'inne' ), 'sizes=' ), 'cropped photo: sizes from the frame height' );
	$img_tag = static fn( $sizes ) => apply_filters( 'wp_content_img_tag', '<img src="x.jpg" sizes="' . $sizes . '">', 'the_content', 0 );
	$ok( str_contains( $img_tag( 'auto, (min-width: 1200px) 960px, 100vw' ), 'sizes="(min-width' ) && str_contains( $img_tag( 'auto, (max-width: 300px) 100vw, 300px' ), 'sizes="auto, ' ), 'cropped photo: no „auto”, other photos keep it' );

	// Age table from the starter kit: caption for screen readers only (T4); other captions visible.
	$age_table = static fn( $caption ) => do_blocks( '<!-- wp:table --><figure class="wp-block-table"><table><tbody><tr><td>a</td></tr></tbody></table><figcaption class="wp-element-caption">' . $caption . '</figcaption></figure><!-- /wp:table -->' );
	$ok( str_contains( $age_table( 'Rodzaje jednostek według wieku' ), 'wp-element-caption screen-reader-text' ) && ! str_contains( $age_table( 'Kody jednostek' ), 'screen-reader-text' ), 'age table: caption visually hidden, other captions unchanged' );

	// Name in the header: „ZHR” suffix on mobile when the site title lacks it (N11).
	$name_value = get_option( 'blogname' );
	update_option( 'blogname', 'Okręg Przykładowy' );
	$zhr_without = do_blocks( '<!-- wp:site-title {"className":"zo-brand__title"} /-->' );
	update_option( 'blogname', 'Okręg Przykładowy ZHR' );
	$zhr_z = do_blocks( '<!-- wp:site-title {"className":"zo-brand__title"} /-->' );
	update_option( 'blogname', $name_value );
	$ok( str_contains( $zhr_without, '<span class="zo-brand__zhr"> ZHR</span></a>' ) && ! str_contains( $zhr_z, 'zo-brand__zhr' ), 'header: ZHR suffix only when the title lacks it' );

	// Cloudflare Email Address Obfuscation: block with an e-mail address wrapped in <!--email_off--> markers, once (no nesting).
	$cf_paragraph = '<!-- wp:paragraph --><p>Napisz: <a href="mailto:biuro@example.invalid">biuro@example.invalid</a></p><!-- /wp:paragraph -->';
	$cf_text      = '<!-- wp:paragraph --><p>Adres: druzyna.test@example.invalid (bez odnośnika)</p><!-- /wp:paragraph -->';
	$cf_no_link   = '<!-- wp:paragraph --><p>Bez adresu: spotkanie @ harcówka, 10:00.</p><!-- /wp:paragraph -->';
	$cf_out       = do_blocks( $cf_paragraph );
	$ok( 1 === substr_count( $cf_out, '<!--email_off-->' ) && str_starts_with( trim( $cf_out ), '<!--email_off--><p' ) && str_ends_with( trim( $cf_out ), '</p><!--/email_off-->' ), 'e-mail: mailto link in email_off markers' );
	$ok( 1 === substr_count( do_blocks( $cf_text ), '<!--email_off-->' ) && ! str_contains( do_blocks( $cf_no_link ), 'email_off' ), 'e-mail: plain-text address too; „@” without an address — no markers' );
	$cf_group = do_blocks( '<!-- wp:group --><div class="wp-block-group">' . $cf_paragraph . $cf_no_link . $cf_text . '</div><!-- /wp:group -->' );
	$ok( 2 === substr_count( $cf_group, '<!--email_off-->' ) && 2 === substr_count( $cf_group, '<!--/email_off-->' ) && ! str_starts_with( trim( $cf_group ), '<!--email_off-->' ), 'e-mail: group — markers only around blocks with an address, no nesting' );
	$ok( zhr_okreg_no_email_obfuscation( '<!--email_off-->x@example.invalid<!--/email_off-->' ) === '<!--email_off-->x@example.invalid<!--/email_off-->', 'e-mail: block with its own markers unchanged' );

	// Old tables (classic content) in a scrollable container with a name and focus; block table unchanged.
	if ( function_exists( 'wp_get_theme' ) && 'zhr-okreg' === get_stylesheet() ) {
		$t = do_blocks( '<p>x</p><table><caption>Składki</caption><tr><td>1</td></tr></table>' );
		$ok( str_contains( $t, '<div class="zo-przewijana zo-scrollable" role="region" tabindex="0" aria-label="Składki (przewiń w poziomie, jeśli się nie mieści)"><table>' ), 'old table in a scrollable container' );
		$t = do_blocks( '<!-- wp:table --><figure class="wp-block-table"><table><tbody><tr><td>1</td></tr></tbody></table></figure><!-- /wp:table -->' );
		$ok( ! str_contains( $t, 'zo-przewijana' ), 'block table without a container' );
		$ok( 1 === preg_match( '#<figure (?=[^>]*class="wp-block-table")(?![^>]*role=)(?=[^>]*tabindex="0")(?=[^>]*aria-label="Tabela \(przewiń w poziomie, jeśli się nie mieści\)")[^>]*>#', $t ), 'block table: figure with focus and name, no role' );
		$t = do_blocks( '<!-- wp:table --><figure class="wp-block-table"><table><tbody><tr><td>1</td></tr></tbody></table><figcaption class="wp-element-caption">Wpłaty &amp; kody</figcaption></figure><!-- /wp:table -->' );
		$ok( str_contains( $t, 'tabindex="0"' ) && ! str_contains( $t, 'aria-label' ) && ! str_contains( $t, 'role=' ), 'block table with a caption: focus, name from the caption (no aria-label or role)' );
		// Table with 3 columns: column labels in cells (cards on mobile); row header without a label; 2 columns unchanged.
		$t = do_blocks( '<!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>A</th><th>B &amp; C</th><th>D</th></tr></thead><tbody><tr><th scope="row">x</th><td>1</td><td>2</td></tr></tbody></table></figure><!-- /wp:table -->' );
		$ok( str_contains( $t, 'zo-tabela' ) && str_contains( $t, '<td data-label="B &amp; C">1</td>' ) && str_contains( $t, '<td data-label="D">2</td>' ) && str_contains( $t, '<th scope="row">x</th>' ), 'table with 3 columns: data-label' );
		$t = do_blocks( '<!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>A</th><th>B</th></tr></thead><tbody><tr><td>1</td><td>2</td></tr></tbody></table></figure><!-- /wp:table -->' );
		$ok( ! str_contains( $t, 'data-label' ), 'table with 2 columns unchanged' );
		// „[DO …]” placeholders highlighted only in text: yes in a link, heading, cell and <time>; no in attributes, script, option, <mark>.
		$l  = '<h2 id="x">Termin [DO UZUPEŁNIENIA: termin]</h2>'
			. '<p><a href="mailto:[DO UZUPEŁNIENIA]" title="[DO POTWIERDZENIA]">[DO POTWIERDZENIA: e-mail OZK]</a> i [DO UZUPEŁNIENIA, jeśli brak] oraz [DO WYBORU: a / b] i [e-mail]</p>'
			. '<table><tr><td data-label="[DO UZUPEŁNIENIA]">[DO UZUPEŁNIENIA]</td></tr></table>'
			. '<time datetime="2027-01-01">[DO UZUPEŁNIENIA: data]</time><!-- [DO UZUPEŁNIENIA] -->'
			. '<script>var a="[DO UZUPEŁNIENIA]";</script><select><option>[DO UZUPEŁNIENIA]</option></select><mark>[DO POTWIERDZENIA]</mark>';
		$lm = zhr_okreg_placeholders( $l );
		$ok( 6 === substr_count( $lm, '<mark class="zo-luka zo-placeholder">' ) && str_contains( $lm, ' i [e-mail]' ), 'placeholders: 6 highlights (heading, link, 2 in a paragraph, cell, time; not [e-mail])' );
		$ok( str_contains( $lm, '<h2 id="x">Termin <mark class="zo-luka zo-placeholder">[DO UZUPEŁNIENIA: termin]</mark></h2>' ), 'placeholders: heading' );
		$ok( str_contains( $lm, '<a href="mailto:[DO UZUPEŁNIENIA]" title="[DO POTWIERDZENIA]"><mark class="zo-luka zo-placeholder">[DO POTWIERDZENIA: e-mail OZK]</mark></a>' ), 'placeholders: link — attributes unchanged, text highlighted' );
		$ok( str_contains( $lm, '<td data-label="[DO UZUPEŁNIENIA]"><mark class="zo-luka zo-placeholder">[DO UZUPEŁNIENIA]</mark></td>' ), 'placeholders: table cell, attribute unchanged' );
		$ok( str_contains( $lm, '<!-- [DO UZUPEŁNIENIA] -->' ) && str_contains( $lm, 'var a="[DO UZUPEŁNIENIA]";' ) && str_contains( $lm, '<option>[DO UZUPEŁNIENIA]</option>' ) && str_contains( $lm, '<mark>[DO POTWIERDZENIA]</mark>' ), 'placeholders: comment, script, option, existing mark unchanged' );
		$ok( zhr_okreg_placeholders( $lm ) === $lm && '<p>Bez luk</p>' === zhr_okreg_placeholders( '<p>Bez luk</p>' ), 'placeholders: second pass unchanged' );
		$ok( str_contains( zhr_okreg_placeholders( '<li><strong>[liczba]</strong> drużyn</li><p>Stan na: [data], tab[0]</p>' ), '[data]</mark>, tab[0]' ), 'placeholders: [liczba] and [data] too, not other brackets' );
		// Visitors: the smallest element with a gap disappears, with the list, details block or heading left empty; contact links stay.
		$as_editor       = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ids',
			)
		);
		$gap_page        = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Luki test',
			)
		);
		$page_list[]     = $gap_page;
		$post_before     = $GLOBALS['post'] ?? null;
		$GLOBALS['post'] = get_post( $gap_page ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- test: strona w pętli.
		wp_set_current_user( (int) $as_editor[0] );
		$ok( str_contains( apply_filters( 'the_content', '<p>[DO UZUPEŁNIENIA]</p>' ), '<mark class="zo-luka zo-placeholder">[DO UZUPEŁNIENIA]</mark>' ), 'gaps: an editor sees them highlighted' );
		$ok( '<p>[data]</p>' === zhr_okreg_hide_gaps( '<p>[data]</p>' ), 'gaps: nothing removed for an editor' );
		wp_set_current_user( 0 );
		foreach ( array(
			'<p>A</p><p>Termin: [DO UZUPEŁNIENIA: data].</p><p>B</p>' => '<p>A</p><p>B</p>',
			'<ul><li><strong>[liczba]</strong> drużyn</li><li>Stałe</li></ul>' => '<ul><li>Stałe</li></ul>',
			'<p>A</p><ul class="zo-liczby"><li><strong>[liczba]</strong> drużyn</li> <li>[liczba]</li></ul>' => '<p>A</p>',
			'<ul><li>Lista<ul><li>[data]</li><li>x</li></ul></li></ul>' => '<ul><li>Lista<ul><li>x</li></ul></li></ul>',
			'<figure><img src="a.jpg" alt=""/><figcaption>fot. [DO UZUPEŁNIENIA: autor zdjęcia]</figcaption></figure>' => '<figure><img src="a.jpg" alt=""/></figure>',
			'<h2>Koszty</h2><p>[DO UZUPEŁNIENIA]</p><h2>Dalej</h2><p>x</p>' => '<h2>Dalej</h2><p>x</p>',
			'<h2>Koszty</h2><p>[DO UZUPEŁNIENIA]</p><h3>Obóz</h3><p>x</p>' => '<h2>Koszty</h2><h3>Obóz</h3><p>x</p>',
			'<details><summary>Ile?</summary><p>[DO UZUPEŁNIENIA]</p></details><p>x</p>' => '<p>x</p>',
			'<details><summary>Ile?</summary><p>[DO UZUPEŁNIENIA]</p><p>x</p></details>' => '<details><summary>Ile?</summary><p>x</p></details>',
			'<table><tbody><tr><td>a</td><td>[DO UZUPEŁNIENIA]</td></tr><tr><td>b</td><td>1</td></tr></tbody></table>' => '<table><tbody><tr><td>b</td><td>1</td></tr></tbody></table>',
			'<p>Zgłoś do Zespołu Kryzysowego: [DO POTWIERDZENIA: e-mail] albo na <a href="mailto:a@example.invalid">a@example.invalid</a>.</p>' => '<p>Zgłoś do Zespołu Kryzysowego albo na <a href="mailto:a@example.invalid">a@example.invalid</a>.</p>',
			'<p>Strona jest częściowo zgodna. [DO POTWIERDZENIA: stan]</p>' => '<p>Strona jest częściowo zgodna.</p>',
			'<p>[DO WYBORU] Zapewniamy tłumacza.</p><p>x</p>' => '<p>x</p>',
			'<script>var a = b[data];</script><p>[data]</p>' => '<script>var a = b[data];</script>',
			'<pre>x[data]</pre><path d="M0"/><p title="[data]">Bez luki</p>' => '<pre>x[data]</pre><path d="M0"/><p title="[data]">Bez luki</p>',
		) as $gap_in => $gap_out ) {
			$ok( zhr_okreg_hide_gaps( $gap_in ) === $gap_out, 'gaps for a visitor: ' . $gap_in . ' → ' . zhr_okreg_hide_gaps( $gap_in ) );
		}
		$ok( ! str_contains( apply_filters( 'the_content', '<p>Zostaje</p><p>[DO WYBORU: a]</p>' ), 'WYBORU' ), 'gaps: the_content filter for a visitor' );
		$long = str_repeat( '<p>Długi tekst <a href="#x">z odnośnikiem</a> i dalszy ciąg.</p>', 4000 );
		$ok( zhr_okreg_hide_gaps( $long . '<p>[data]</p>' ) === $long, 'gaps: long page (no regex limit)' );
		$GLOBALS['post'] = $post_before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- test: przywrócenie.
		// Typography: no-break space after one-letter words and postcodes, text only.
		$nb = "\u{A0}";
		$ok( "<p title=\"a i b\">Zbiórka w{$nb}lesie i{$nb}<b>w{$nb}polu</b> o{$nb}8, <span class=\"zo-nowrap\">00-001</span>{$nb}Przykładowo</p><code>a i b 00-001</code>" === zhr_okreg_typography( '<p title="a i b">Zbiórka w lesie i <b>w polu</b> o 8, 00-001 Przykładowo</p><code>a i b 00-001</code>' ), 'typography: one-letter words and postcode; attributes and code unchanged' );
		$ok( '<a href="mailto:a@example.invalid">a@<wbr>example.invalid</a> <span class="zo-nowrap">e-mailem</span>' === zhr_okreg_typography( '<a href="mailto:a@example.invalid">a@example.invalid</a> e-mailem' ), 'typography: address may break after @, „e-mail” does not break' );
		$extract = static fn( $content, $intro = '' ) => zhr_okreg_search_extract(
			new WP_Post(
				(object) array(
					'post_content' => $content,
					'post_excerpt' => $intro,
				)
			)
		);
		$ok( 'Zajawka' === $extract( '<p>x</p>', '<b>Zajawka</b>' ) && 'Składki opłaca się co miesiąc u drużynowej albo drużynowego.' === $extract( '<h2>Składki członkowskie w naszym okręgu harcerskim. Nagłówek</h2><table><tr><td>Komórka tabeli z bardzo długim tekstem, który nie jest wstępem.</td></tr></table><p>Konto: 00 0000 0000 0000 0000 0000 0000 0000</p><p>Termin [DO UZUPEŁNIENIA: termin] i bardzo długie zdanie z luką w środku.</p><p>Składki opłaca się co miesiąc u drużynowej albo drużynowego.</p>' ) && '' === $extract( '<p>Krótko.</p>' ), 'search extract: intro, otherwise the first full sentence; no table, number or gap' );
		$ok( str_contains( apply_filters( 'the_content', '<iframe src="https://example.invalid/x"></iframe>' ), 'title="Osadzony dokument: example.invalid"' ) && str_contains( apply_filters( 'the_content', '<iframe title="Mapa" src="https://example.invalid/x"></iframe>' ), 'title="Mapa"' ), 'embedded document: title added only when missing' );
	}

	// Breadcrumb parent (page meta): the core „Okruszki” block and Yoast SEO show the same trail; page URL unchanged.
	$new_page          = static function ( $title, $parent_page = 0, $status = 'publish' ) use ( &$page_list ) {
		$page_list[] = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => $status,
				'post_title'  => $title,
				'post_parent' => $parent_page,
			)
		);
		return end( $page_list );
	};
	$crumb_grandparent = $new_page( 'Okr Organizacja' );
	$crumb_parent      = $new_page( 'Okr Dla rodziców', $crumb_grandparent );
	$crumb_real_parent = $new_page( 'Okr Prawdziwy rodzic' );
	$crumb_page        = $new_page( 'Okr Jak dołączyć', $crumb_real_parent );
	$crumb_top         = $new_page( 'Okr Górna' );
	$crumb_child       = $new_page( 'Okr Dziecko', $crumb_page );
	$crumb_draft       = $new_page( 'Okr Szkic', 0, 'draft' );
	$address_before    = get_permalink( $crumb_page );
	$breadcrumbs       = static function ( $id ) {
		$q                       = new WP_Query( array( 'page_id' => $id ) );
		$backup                  = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null );
		$GLOBALS['wp_query']     = $q; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- test: zapytanie o stronę jak na froncie.
		$GLOBALS['wp_the_query'] = $q; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- j.w.
		$GLOBALS['post']         = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- j.w.
		$h                       = render_block(
			array(
				'blockName'    => 'core/breadcrumbs',
				'attrs'        => array(),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $backup; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- przywrócenie.
		preg_match_all( '#<li[^>]*>(.*?)</li>#s', $h, $li );
		return array_map( static fn( $x ) => trim( wp_strip_all_tags( $x ) ), $li[1] );
	};
	$crumbs_without    = $breadcrumbs( $crumb_page );
	$ok( array( 'Okr Prawdziwy rodzic', 'Okr Jak dołączyć' ) === array_slice( $crumbs_without, -2 ), 'breadcrumbs: no meta — actual parent' );
	update_post_meta( $crumb_page, ZHR_OKREG_BREADCRUMB_PARENT_META, $crumb_parent );
	$crumbs_with = $breadcrumbs( $crumb_page );
	$ok( array_slice( $crumbs_without, 0, -2 ) === array_slice( $crumbs_with, 0, -3 ) && array( 'Okr Organizacja', 'Okr Dla rodziców', 'Okr Jak dołączyć' ) === array_slice( $crumbs_with, -3 ), 'core breadcrumbs: trail of the breadcrumb parent (with its ancestors) instead of the actual parent' );
	$ok( get_permalink( $crumb_page ) === $address_before, 'breadcrumbs: page URL unchanged' );
	update_post_meta( $crumb_top, ZHR_OKREG_BREADCRUMB_PARENT_META, $crumb_parent );
	$ok( array( 'Okr Organizacja', 'Okr Dla rodziców', 'Okr Górna' ) === array_slice( $breadcrumbs( $crumb_top ), -3 ), 'core breadcrumbs: page without a parent — trail before the current page' );
	$yoast = apply_filters(
		'wpseo_breadcrumb_links',
		array(
			array(
				'url'  => home_url( '/' ),
				'text' => 'Start',
			),
			array(
				'url'  => get_permalink( $crumb_real_parent ),
				'text' => 'Okr Prawdziwy rodzic',
				'id'   => $crumb_real_parent,
			),
			array(
				'url'  => get_permalink( $crumb_page ),
				'text' => 'Okr Jak dołączyć',
				'id'   => $crumb_page,
			),
		)
	);
	$ok( array( 'Start', 'Okr Organizacja', 'Okr Dla rodziców', 'Okr Jak dołączyć' ) === array_column( $yoast, 'text' ) && $crumb_parent === $yoast[2]['id'] && get_permalink( $crumb_parent ) === $yoast[2]['url'], 'Yoast: same trail (breadcrumbs and JSON-LD)' );
	foreach ( array( $crumb_page, $crumb_child, $crumb_draft, 999999999 ) as $bad_id ) {
		update_post_meta( $crumb_page, ZHR_OKREG_BREADCRUMB_PARENT_META, $bad_id );
		$ok( 0 === zhr_okreg_breadcrumb_parent( $crumb_page ) && $crumbs_without === $breadcrumbs( $crumb_page ), "breadcrumbs: invalid parent ($bad_id) = actual parent" );
	}
	$meta_rest = get_registered_meta_keys( 'post', 'page' )[ ZHR_OKREG_BREADCRUMB_PARENT_META ] ?? array();
	$ok( ! empty( $meta_rest['show_in_rest'] ) && 'integer' === $meta_rest['type'], 'breadcrumbs: meta registered in REST' );
	$ok( ! current_user_can( 'edit_post', $crumb_page ) && ! call_user_func( $meta_rest['auth_callback'], false, ZHR_OKREG_BREADCRUMB_PARENT_META, $crumb_page ), 'breadcrumbs: guest cannot change the meta' );

	// Section navigation (T434 S1): main menu group containing the current page, without a link to the group page itself; page tree when
	// the page is not in the menu; absent on the front page and when there is no other page in the section.
	$section_parent  = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Rodzice',
		)
	);
	$section_a       = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Jak dołączyć',
			'post_parent' => $section_parent,
		)
	);
	$section_b       = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Składki',
			'post_parent' => $section_parent,
			'menu_order'  => 2,
		)
	);
	$section_outside = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Samotna',
		)
	);
	$section_g       = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Instruktorzy',
		)
	);
	$section_g2      = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Biwaki',
		)
	);
	array_push( $page_list, $section_parent, $section_a, $section_b, $section_outside, $section_g, $section_g2 );
	$section_link = static fn( $id, $label ) => '<!-- wp:navigation-link {"label":"' . $label . '","type":"page","id":' . $id . ',"url":"' . get_permalink( $id ) . '","kind":"post-type"} /-->';
	$section_menu = wp_insert_post(
		array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => 'Menu testowe',
			'post_content' => '<!-- wp:navigation-submenu {"label":"Dla rodziców","type":"page","id":' . $section_parent . ',"url":"' . get_permalink( $section_parent ) . '","kind":"post-type"} -->'
				. $section_link( $section_parent, 'Dla rodziców' ) . $section_link( $section_a, 'Jak dołączyć' )
				. '<!-- wp:navigation-link {"label":"Dokumenty","type":"page","id":' . $section_parent . ',"url":"' . get_permalink( $section_parent ) . '#dokumenty","kind":"post-type"} /--><!-- wp:navigation-link {"label":"Zewnętrzny","url":"https://example.invalid/","kind":"custom"} /-->'
				. '<!-- /wp:navigation-submenu -->' . $section_link( $section_outside, 'Samotna' )
				. '<!-- wp:navigation-submenu {"label":"Dla instruktorów","type":"page","id":' . $section_g . ',"url":"' . get_permalink( $section_g ) . '","kind":"post-type"} -->'
				. '<!-- wp:navigation-submenu {"label":"Pieniądze","kind":"custom"} --><!-- wp:navigation-link {"label":"Składki","url":"https://example.invalid/skladki/","kind":"custom"} /--><!-- /wp:navigation-submenu -->'
				. '<!-- wp:navigation-submenu {"label":"Wyjazdy","kind":"custom"} -->' . $section_link( $section_g2, 'Biwaki' ) . '<!-- /wp:navigation-submenu -->'
				. '<!-- /wp:navigation-submenu -->',
		)
	);
	$page_list[]  = $section_menu;
	$section      = zhr_okreg_section( $section_a );
	$ok( 'Dla rodziców' === $section['tytul'] && array( 'Jak dołączyć', 'Dokumenty', 'Zewnętrzny' ) === array_column( $section['linki'], 'etykieta' ) && array( true, false, false ) === array_column( $section['linki'], 'biezaca' ), 'section from menu: group of the page, no link to the group page, current page marked' );
	$ok( 'Dla rodziców' === zhr_okreg_section( $section_parent )['tytul'] && ! in_array( true, array_column( zhr_okreg_section( $section_parent )['linki'], 'biezaca' ), true ), 'section from menu: the group page itself also has navigation' );
	$ok( in_array( 'Dokumenty', array_column( zhr_okreg_section( $section_parent )['linki'], 'etykieta' ), true ), 'section from menu: link with an anchor to the group page stays in the list and is not current (T434 R1)' );
	$section_groups = zhr_okreg_section( $section_g2 );
	$ok( 'Dla instruktorów' === $section_groups['tytul'] && array( 'Składki', 'Biwaki' ) === array_column( $section_groups['linki'], 'etykieta' ) && array( false, true ) === array_column( $section_groups['linki'], 'biezaca' ) && 'Dla instruktorów' === zhr_okreg_section( $section_g )['tytul'], 'section from menu: groups in a submenu (two columns) give a flat list of links' );
	$section_tree = zhr_okreg_section( $section_b );
	$ok( 'Sek Rodzice' === $section_tree['tytul'] && array( 'Sek Jak dołączyć', 'Sek Składki' ) === array_column( $section_tree['linki'], 'etykieta' ), 'section without the page in the menu: parent and siblings from the page tree' );
	$ok( null === zhr_okreg_section( $section_outside ) && null === zhr_okreg_section( 0 ), 'section: page without other pages in the section (menu item without a group, without children) — none' );
	$ok( zhr_okreg_breadcrumb_parent( $section_a ) === $section_parent && zhr_okreg_breadcrumb_parent( $section_g2 ) === $section_g && 0 === zhr_okreg_breadcrumb_parent( $section_parent ) && 0 === zhr_okreg_breadcrumb_parent( $section_outside ), 'breadcrumbs: parent from the menu group, none for the group page or outside the menu' );
	// Restricted and unfinished pages: visitors get no links to them.
	wp_update_post(
		array(
			'ID'            => $section_a,
			'post_password' => 'x',
		)
	);
	$ok( ! in_array( 'Jak dołączyć', array_column( zhr_okreg_section( $section_parent )['linki'], 'etykieta' ), true ), 'section: no link to a page the visitor cannot read' );
	wp_update_post(
		array(
			'ID'            => $section_a,
			'post_password' => '',
			'post_content'  => '<!-- wp:paragraph --><p>Lorem Ipsum is simply dummy text</p><!-- /wp:paragraph -->',
		)
	);
	$link_block   = static fn( $url ) => do_blocks( '<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link" href="' . $url . '">Strona</a></div><!-- /wp:button -->' );
	$link_menu    = static fn( $id ) => render_block( parse_blocks( $section_link( $id, 'Pozycja' ) )[0] );
	$link_in_text = '<!-- wp:paragraph --><p>Zobacz <a href="' . get_permalink( $section_a ) . '">stronę</a> później.</p><!-- /wp:paragraph -->';
	$ok( isset( zhr_okreg_unfinished_pages()[ $section_a ] ) && '' === $link_block( get_permalink( $section_a ) ) && '' === trim( $link_menu( $section_a ) ) && str_contains( do_blocks( $link_in_text ), 'stronę' ), 'page with sample text: no button or menu item for a visitor, a link in a sentence stays' );
	$ok( ! in_array( 'Jak dołączyć', array_column( zhr_okreg_section( $section_parent )['linki'], 'etykieta' ), true ) && array( 'brak treści (tekst przykładowy albo pusta strona)' ) === zhr_okreg_content_gaps( get_post( $section_a ) ), 'page with sample text: not in the section, listed for editors' );
	wp_update_post(
		array(
			'ID'           => $section_a,
			'post_content' => '<!-- wp:paragraph --><p>Prawdziwa treść.</p><!-- /wp:paragraph -->',
		)
	);
	$ok( ! isset( zhr_okreg_unfinished_pages()[ $section_a ] ) && str_contains( $link_block( get_permalink( $section_a ) ), 'Strona' ) && str_contains( $link_block( 'https://example.invalid/' ), 'Strona' ), 'page with content: the link is back at once; other sites unchanged' );
	$unfinished = static fn( $content ) => zhr_okreg_page_unfinished( new WP_Post( (object) array( 'post_content' => $content ) ) );
	$ok( $unfinished( '' ) && $unfinished( '<!-- wp:paragraph --><p>&nbsp;</p><!-- /wp:paragraph -->' ) && $unfinished( '<p>[DO UZUPEŁNIENIA: opis]</p>' ) && ! $unfinished( '<!-- wp:zhr-okreg/jednostki /-->' ) && ! $unfinished( '[formularz id="1"]' ) && ! $unfinished( '<img src="a.jpg">' ), 'unfinished: empty or only a gap; not a dynamic block, shortcode or image' );
	$ok(
		array( 'miejsca do uzupełnienia: 2', 'obrazy z odnośnikiem bez opisu (tekst alternatywny): 1' ) === zhr_okreg_content_gaps(
			new WP_Post(
				(object) array(
					'post_type'    => 'page',
					'post_content' => '<p>[liczba] [DO WYBORU: a]</p><a href="#"><img src="a.jpg" alt=""></a><a href="#"><img src="b.jpg" alt="Opis"></a>',
				)
			)
		),
		'content gaps for editors: counts'
	);
	$section_html = do_blocks( '<!-- wp:zhr-okreg/w-tej-sekcji {"metadata":{}} /-->' );
	$ok( '' === trim( $section_html ), 'section navigation block outside a page: nothing' );
	$section_block = new WP_Block(
		array(
			'blockName'    => 'zhr-okreg/w-tej-sekcji',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		),
		array( 'postId' => $section_a )
	);
	$section_html  = $section_block->render();
	$ok( str_contains( $section_html, '<summary>W tej sekcji: Jak dołączyć</summary>' ) && str_contains( $section_html, 'aria-label="W tej sekcji: Dla rodziców (telefon)"' ) && str_contains( $section_html, 'aria-label="W tej sekcji: Dla rodziców"' ) && 2 === substr_count( $section_html, 'aria-current="page"' ), 'section navigation block: collapsed list on mobile and list on desktop, different landmark names, current page' );

	// Content of pages from before 0.12.0 at render time (T434): Kontakt buttons with number and address, H3 in steps, „NIP Okręgu”,
	// description for links opening in a new tab, footer columns as <nav>.
	update_option(
		ZHR_OKREG_OPTION,
		zhr_okreg_sanitize(
			array(
				'telefon' => '500 000 911 (biuro), 500 000 913',
				'email'   => 'biuro@example.invalid',
			)
		)
	);
	$tr = do_blocks( '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"telefon_url"}}}}} --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Zadzwoń</a></div><!-- /wp:button --><!-- wp:button {"metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"email_url"}}}}} --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Napisz e-mail</a></div><!-- /wp:button --><!-- wp:button {"metadata":{"bindings":{"url":{"source":"zhr-okreg/ustawienia","args":{"key":"telefon_url"}}}}} --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Biuro</a></div><!-- /wp:button --></div><!-- /wp:buttons -->' );
	$ok( str_contains( $tr, 'href="tel:500000911">Zadzwoń: 500 000 911</a>' ) && str_contains( $tr, 'Napisz: biuro@example.invalid</a>' ) && str_contains( $tr, '>Biuro</a>' ), 'Kontakt: starter-kit buttons with number and address, button with custom text unchanged' );
	$tr = do_blocks( '<!-- wp:list {"ordered":true,"className":"is-style-kroki"} --><ol class="wp-block-list is-style-kroki"><!-- wp:list-item --><li><strong>Krok A</strong> opis <!-- wp:list {"ordered":false} --><ul class="wp-block-list"><!-- wp:list-item --><li><strong>Nie nagłówek</strong> x</li><!-- /wp:list-item --></ul><!-- /wp:list --></li><!-- /wp:list-item --></ol><!-- /wp:list -->' );
	$ok( str_contains( $tr, '<h3 class="zo-krok__t">Krok A</h3>' ) && str_contains( $tr, '<li><strong>Nie nagłówek</strong>' ), 'steps: step title as H3, nested list unchanged' );
	$tr = do_blocks( '<!-- wp:paragraph {"className":"zo-dl__dt"} --><p class="zo-dl__dt">NIP</p><!-- /wp:paragraph --><!-- wp:paragraph {"className":"zo-dl__dt"} --><p class="zo-dl__dt">KRS</p><!-- /wp:paragraph -->' );
	$ok( str_contains( $tr, '>NIP Okręgu</p>' ) && str_contains( $tr, '>KRS</p>' ), 'organization data: „NIP Okręgu”, KRS unchanged' );
	$tr = do_blocks( '<!-- wp:paragraph --><p><a href="https://example.invalid/" target="_blank" rel="noopener">Zewn</a> <a href="https://example.invalid/b" target="_blank">B<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a></p><!-- /wp:paragraph -->' );
	$ok( 2 === substr_count( $tr, 'nowej karcie' ) && str_contains( $tr, 'Zewn<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a>' ), 'link in a new tab: description for screen readers added once' );
	$tr = do_blocks( '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column {"className":"zo-footer__links"} --><div class="wp-block-column zo-footer__links"><!-- wp:heading --><h2 class="wp-block-heading">Na skróty</h2><!-- /wp:heading --><!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li><a href="https://example.invalid/">E</a></li><!-- /wp:list-item --></ul><!-- /wp:list --></div><!-- /wp:column --></div><!-- /wp:columns -->' );
	$ok( 1 === preg_match( '#^\s*<div class="wp-block-columns[^>]*>\s*<nav aria-label="Stopka: Na skróty" class="wp-block-column zo-footer__links[^>]*>.*</h2>.*</ul>\s*</nav>\s*</div>\s*$#s', $tr ), 'footer: link column as <nav> with a name' );

	// Footer links to district pages: page chosen in settings, page with the starter-kit slug, privacy policy from Settings → Privacy.
	$new_page_fn = static function ( $slug ) use ( &$page_list ) {
		$page_list[] = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Strona ' . $slug,
				'post_name'   => $slug,
			)
		);
		return end( $page_list );
	};
	$parents_id  = $new_page_fn( 'rodzice-test' );
	$contact_id  = $new_page_fn( 'kontakt-testowy' );
	$entry_id    = wp_insert_post(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'post_title'  => 'Wpis',
		)
	);
	$page_list[] = $entry_id;
	update_option(
		ZHR_OKREG_OPTION,
		zhr_okreg_sanitize(
			array(
				'strony' => array(
					'dla-rodzicow' => $parents_id,
					'kontakt'      => $contact_id,
					'dolacz'       => $entry_id,
					'nieznana'     => $parents_id,
				),
			)
		)
	);
	$ok(
		array(
			'dla-rodzicow' => $parents_id,
			'kontakt'      => $contact_id,
		) === zhr_okreg_settings()['strony'],
		'District pages: only pages and known slugs are saved'
	);
	$ok( array( 'opublikowana', $parents_id ) === zhr_okreg_page_state( 'dla-rodzicow' ), 'District pages: checklist and starter kit see the chosen page' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'email' => 'biuro@example.invalid' ) ) );
	$ok( ( zhr_okreg_settings()['strony']['dla-rodzicow'] ?? 0 ) === $parents_id, 'District pages: save without the key (from code) keeps the choice' );
	$calendar_id = 'brak' === zhr_okreg_page_state( 'kalendarz', false )[0] ? $new_page_fn( 'kalendarz' ) : zhr_okreg_page_state( 'kalendarz', false )[1];
	wp_publish_post( $calendar_id );
	$privacy_0  = get_option( 'wp_page_for_privacy_policy' );
	$privacy_id = $new_page_fn( 'prywatnosc-testowa' );
	update_option( 'wp_page_for_privacy_policy', $privacy_id );
	$footer = do_blocks( (string) file_get_contents( get_theme_file_path( 'parts/footer.html' ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik motywu.
	update_option( 'wp_page_for_privacy_policy', $privacy_0 );
	$ok( str_contains( $footer, 'href="' . esc_url( get_permalink( $parents_id ) ) . '">Dla rodziców' ), 'footer: page chosen in settings instead of /dla-rodzicow/' );
	$ok( str_contains( $footer, 'href="' . esc_url( get_permalink( $contact_id ) . '#dane' ) . '"' ), 'footer: #dane anchor kept on the chosen Kontakt page' );
	$ok( str_contains( $footer, 'href="' . esc_url( get_permalink( $calendar_id ) ) . '"' ), 'footer: page with the starter-kit slug' );
	$privacy_kit = zhr_okreg_page_state( 'polityka-prywatnosci', false );
	$ok( str_contains( $footer, 'href="' . esc_url( get_permalink( 'opublikowana' === $privacy_kit[0] ? $privacy_kit[1] : $privacy_id ) ) . '"' ), 'footer: privacy policy — starter-kit page, without it from Settings → Privacy' );
	if ( 'brak' === zhr_okreg_page_state( 'deklaracja-dostepnosci' )[0] ) {
		$ok( ! str_contains( $footer, 'Deklaracja dostępności' ) && ! preg_match( '~href="/(dla-|deklaracja|kalendarz|kontakt)~', $footer ), 'footer: item for a page that does not exist disappears (no 404)' );
	}
	$ok( str_contains( $footer, 'href="https://zhr.pl/"' ), 'footer: external link unchanged' );
	$tr = do_blocks( '<!-- wp:column {"className":"zo-footer__links"} --><div class="wp-block-column zo-footer__links"><!-- wp:heading --><h2 class="wp-block-heading">Pusta</h2><!-- /wp:heading --><!-- wp:list {"className":"zo-footer__list"} --><ul class="wp-block-list zo-footer__list"><!-- wp:list-item --><li><a href="/deklaracja-dostepnosci/">D</a></li><!-- /wp:list-item --></ul><!-- /wp:list --></div><!-- /wp:column -->' );
	if ( 'brak' === zhr_okreg_page_state( 'deklaracja-dostepnosci' )[0] ) {
		$ok( '' === trim( $tr ), 'footer: column without any page disappears together with its heading' );
	}
	$tr = do_blocks( '<!-- wp:paragraph --><p><a href="/deklaracja-dostepnosci-x/">x</a> <a href="/strona-bez-kitu/">y</a></p><!-- /wp:paragraph -->' );
	$ok( str_contains( $tr, 'href="/deklaracja-dostepnosci-x/"' ) && str_contains( $tr, 'href="/strona-bez-kitu/"' ), 'links outside the starter kit unchanged' );

	// Partner logos: a synced pattern made outside the starter kit (without a marker) is also used.
	if ( ! zhr_okreg_synced_pattern( 'partnerzy', true ) ) {
		$page_list[] = wp_insert_post(
			array(
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_title'   => 'Partnerzy z migracji',
				'post_content' => '<!-- wp:group {"className":"zo-partnerzy"} --><div class="wp-block-group zo-partnerzy"></div><!-- /wp:group -->',
			)
		);
		$ok( end( $page_list ) === zhr_okreg_synced_pattern( 'partnerzy', true ), 'partners: synced pattern without a marker (by class)' );
		$ok( str_contains( do_blocks( '<!-- wp:pattern {"slug":"zhr-okreg/partnerzy"} /-->' ), 'zo-partnerzy' ), 'partners: footer shows the district pattern' );
	}
} finally {
	remove_filter( 'pre_http_request', $http_filter, 10 );
	foreach ( $page_list as $page_id ) {
		wp_delete_post( $page_id, true );
	}
	zhr_okreg_synced_pattern( '', true );
	if ( null === $previous ) {
		delete_option( ZHR_OKREG_OPTION );
	} else {
		update_option( ZHR_OKREG_OPTION, $previous );
	}
}
WP_CLI::success( "OK $n" );
