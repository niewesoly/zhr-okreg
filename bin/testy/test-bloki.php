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
$poprzednie = get_option( ZHR_OKREG_OPCJA, null );
$n          = 0;
$ok         = static function ( $warunek, $opis ) use ( &$n ) {
	if ( ! $warunek ) {
		throw new RuntimeException( 'FAIL: ' . $opis ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- test w WP-CLI.
	}
	++$n;
};
$odpowiedz  = null; // Substituted HTTP response (array or WP_Error).
$zapytania  = 0;
$filtr_http = static function () use ( &$odpowiedz, &$zapytania ) {
	++$zapytania;
	return $odpowiedz;
};
add_filter( 'pre_http_request', $filtr_http, 10, 3 );
$strony = array();
wp_set_current_user( 0 );
try {
	// CSV: quotes, commas and newlines in fields, double quote, BOM, CRLF, Polish characters, note row above the header row, empty column.
	$csv = "\xEF\xBB\xBF,KRS,0000000000,,\r\nID,Jednostka,\"KOD 1,5%\",,Uwagi\r\n01,\"Szczep \"\"Sosnowy Gaj\"\"\",ŻÓŁW-1,,\"pierwsza linia\ndruga, z przecinkiem\"\r\n02,Gromada Źdźbło,,,\r\n,,,,\r\n";
	$w   = zhr_okreg_csv_wiersze( $csv );
	$ok( array( 'ID', 'Jednostka', 'KOD 1,5%', 'Uwagi' ) === $w[0], 'header row after the note row, no empty column' );
	$ok( 'Szczep "Sosnowy Gaj"' === $w[1][1], 'double quote and Polish characters' );
	$ok( "pierwsza linia\ndruga, z przecinkiem" === $w[1][3], 'newline and comma in a field' );
	$ok( 3 === count( $w ) && array( '02', 'Gromada Źdźbło', '', '' ) === $w[2], 'empty row skipped, short row padded' );
	$ok( array() === zhr_okreg_csv_wiersze( '' ), 'empty CSV' );

	// Sheet and calendar URLs.
	$ok( 'https://docs.google.com/spreadsheets/d/AbC_1-x/export?format=csv&gid=42' === zhr_okreg_arkusz_csv_url( 'https://docs.google.com/spreadsheets/d/AbC_1-x/edit?usp=sharing#gid=42' ), 'edit URL → CSV export with gid' );
	$ok( 'https://docs.google.com/spreadsheets/d/e/2PACX-z/pub?output=csv' === zhr_okreg_arkusz_csv_url( 'https://docs.google.com/spreadsheets/d/e/2PACX-z/pubhtml' ), 'publish to the web → pub CSV' );
	$ok( '' === zhr_okreg_arkusz_csv_url( 'https://example.invalid/spreadsheets/d/x/edit' ) && '' === zhr_okreg_arkusz_csv_url( 'http://docs.google.com/spreadsheets/d/x/edit' ), 'only https://docs.google.com' );
	$ok( str_contains( zhr_okreg_kalendarz_embed( 'https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com&ctz=Europe%2FWarsaw' ), 'src=abc%40group.calendar.google.com' ), 'calendar: src' );
	$ok( str_contains( zhr_okreg_kalendarz_embed( 'https://calendar.google.com/calendar/u/0?cid=' . base64_encode( 'abc@group.calendar.google.com' ) ), 'mode=AGENDA' ), 'calendar: cid and agenda (Harmonogram) mode' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- tak Google koduje cid.
	$ok( '' === zhr_okreg_kalendarz_embed( 'https://example.invalid/calendar?src=x' ) && '' === zhr_okreg_kalendarz_embed( 'https://calendar.google.com/calendar/embed?src=%22%3E%3Cscript%3E' ), 'calendar: foreign host and odd src rejected' );

	// Table escaping.
	$t = zhr_okreg_arkusz_tabela( array( array( 'Nazwa<b>', 'Kontakt' ), array( '<script>alert(1)</script>', 'druzyna@okreg-przykladowy.invalid' ) ), 'Podpis & <i>' );
	$ok( ! str_contains( $t, '<script>' ) && str_contains( $t, '&lt;script&gt;' ), 'cell content escaped' );
	$ok( str_contains( $t, '<caption>Podpis &amp; &lt;i&gt;</caption>' ) && str_contains( $t, '<th scope="col">Nazwa&lt;b&gt;</th>' ), 'caption and th scope' );
	$ok( str_contains( $t, 'data-label="Nazwa&lt;b&gt;"' ) && str_contains( $t, 'href="mailto:druzyna@okreg-przykladowy.invalid"' ), 'card label and e-mail as a link' );

	// Fetching: data → cache; network error → last good copy; HTML (login) is not data.
	$adres     = 'https://docs.google.com/spreadsheets/d/TEST-bloki/edit';
	$klucz     = 'zhr_okreg_arkusz_' . md5( zhr_okreg_arkusz_csv_url( $adres ) );
	$sprzatnij = static function () use ( $klucz ) {
		delete_transient( $klucz );
		delete_option( $klucz );
	};
	$sprzatnij();
	$odpowiedz = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array( 'content-type' => 'text/csv' ),
		'body'     => "Jednostka,Kod\nDrużyna A,X-1\n",
	);
	$d1        = zhr_okreg_arkusz_dane( $adres );
	$ok( $d1 && 'X-1' === $d1['wiersze'][1][1] && 1 === $zapytania, 'fetch and parse' );
	zhr_okreg_arkusz_dane( $adres );
	$ok( 1 === $zapytania, 'second view from cache (no request)' );
	delete_transient( $klucz );
	$odpowiedz = new WP_Error( 'http_request_failed', 'timeout' );
	$d2        = zhr_okreg_arkusz_dane( $adres );
	$ok( $d2 && $d2['czas'] === $d1['czas'] && 'X-1' === $d2['wiersze'][1][1], 'network error → last good copy with its date' );
	$sprzatnij();
	$odpowiedz = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array(),
		'body'     => '<!DOCTYPE html><html>Zaloguj się</html>',
	);
	$ok( null === zhr_okreg_arkusz_dane( $adres ), 'login page is not treated as data' );
	$ok( str_contains( zhr_okreg_arkusz_blad(), 'nie jest opublikowany' ), 'login page: reason „nieopublikowany”' );
	$sprzatnij();

	// Time-limited fallback copy: fresh fetch, outage within the window → copy with its date, after the deadline → none; „Odśwież teraz”.
	$csv_ok    = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array(),
		'body'     => "Jednostka,Kod\nDrużyna A,X-1\n",
	);
	$odpowiedz = $csv_ok;
	$d1        = zhr_okreg_arkusz_dane( $adres );
	$ok( $d1 && time() - $d1['czas'] < 5 && '' === zhr_okreg_arkusz_blad(), 'fresh fetch without error' );
	delete_transient( $klucz );
	update_option( $klucz, array_merge( $d1, array( 'czas' => time() - 6 * DAY_IN_SECONDS ) ), false );
	$odpowiedz = array(
		'response' => array( 'code' => 503 ),
		'headers'  => array(),
		'body'     => '',
	);
	$d2        = zhr_okreg_arkusz_dane( $adres );
	$ok( $d2 && time() - 6 * DAY_IN_SECONDS === $d2['czas'] && str_contains( zhr_okreg_arkusz_blad(), 'chwilowo nie odpowiada' ), 'Google not responding, 6-day-old copy → copy with its date' );
	delete_transient( $klucz );
	update_option( $klucz, array_merge( $d1, array( 'czas' => time() - 8 * DAY_IN_SECONDS ) ), false );
	$odpowiedz = new WP_Error( 'http_request_failed', 'timeout' );
	$ok( null === zhr_okreg_arkusz_dane( $adres ) && str_contains( zhr_okreg_arkusz_blad(), 'starsza niż 7 dni' ), 'copy older than 7 days → unavailable' );
	$przed = $zapytania;
	$ok( null === zhr_okreg_arkusz_dane( $adres ) && $przed === $zapytania && str_contains( zhr_okreg_arkusz_blad(), 'chwilowo' ), 'error remembered for 15 min (no request)' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'arkusz_jednostki' => $adres ) ) );
	$odpowiedz = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array(),
		'body'     => "Jednostka,Kod\nDrużyna B,Y-2\nDrużyna C,Z-3\n",
	);
	$wynik     = zhr_okreg_arkusz_odswiez();
	$d3        = zhr_okreg_arkusz_dane( $adres );
	$ok( $przed + 1 === $zapytania && 'Y-2' === $d3['wiersze'][1][1] && str_contains( implode( ' ', $wynik ), 'wierszy: 2' ), '„Odśwież teraz”: cache cleared, new data' );
	$sprzatnij();

	// Google URL validation on save: a bad URL does not overwrite the previous one, secret iCal rejected.
	$ical_tajny = 'https://calendar.google.com/calendar/ical/abc%40group.calendar.google.com/private-0123456789abcdef/basic.ics';
	$ok( str_contains( zhr_okreg_google_blad( 'kalendarz_url', $ical_tajny ), 'Tajny adres' ), 'secret iCal URL detected' );
	$ok( '' === zhr_okreg_google_blad( 'kalendarz_url', 'https://calendar.google.com/calendar/ical/abc%40group.calendar.google.com/public/basic.ics' ) && '' === zhr_okreg_google_blad( 'kalendarz_url', 'https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com' ), 'public iCal and embed accepted' );
	$ok( '' !== zhr_okreg_google_blad( 'arkusz_kody', 'https://docs.google.com/document/d/x/edit' ) && '' === zhr_okreg_google_blad( 'arkusz_kody', 'https://docs.google.com/spreadsheets/d/e/2PACX-z/pub?output=csv' ), 'sheet: document rejected, CSV accepted' );
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'kalendarz_url' => 'https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com',
				'arkusz_kody'   => $adres,
			)
		)
	);
	$o = zhr_okreg_oczysc(
		array(
			'kalendarz_url' => $ical_tajny,
			'arkusz_kody'   => 'https://example.invalid/arkusz',
		)
	);
	$ok( str_contains( $o['kalendarz_url'], 'embed?src=' ) && $adres === $o['arkusz_kody'], 'bad URL → previous value kept, secret iCal not saved' );
	delete_option( ZHR_OKREG_OPCJA );
	$ok( '' === zhr_okreg_oczysc( array( 'kalendarz_url' => $ical_tajny ) )['kalendarz_url'], 'no previous value: field empty' );

	// Hints on the page: the administrator sees the reason, a guest sees a neutral message.
	update_option(
		ZHR_OKREG_OPCJA,
		array(
			'kalendarz_url' => 'https://example.invalid/kalendarz',
			'arkusz_kody'   => $adres,
		)
	);
	$odpowiedz = new WP_Error( 'http_request_failed', 'timeout' );
	$gosc_k    = do_blocks( '<!-- wp:zhr-okreg/kalendarz /-->' );
	$gosc_a    = do_blocks( '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->' );
	$ok( str_contains( $gosc_k, 'chwilowo niedostępny' ) && ! str_contains( $gosc_k, 'Uzupełnij' ) && ! str_contains( $gosc_k, 'zhr-okreg-brak' ) && ! str_contains( $gosc_a, 'zhr-okreg-brak' ), 'guest: neutral messages' );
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
	$sprzatnij();

	// Block render.
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'arkusz_kody'   => $adres,
				'kalendarz_url' => 'https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com',
			)
		)
	);
	$odpowiedz = array(
		'response' => array( 'code' => 200 ),
		'headers'  => array(),
		'body'     => "Jednostka,Kod\nDrużyna A,X-1\n",
	);
	$h         = do_blocks( '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->' );
	$ok( str_contains( $h, '<caption>Kody jednostek do celu szczegółowego 1,5%</caption>' ) && str_contains( $h, 'Stan na:' ), 'sheet: caption and „Stan na”' );
	$ok( str_contains( $h, 'zo-arkusz-link--nad' ) && strpos( $h, 'Lista kodów jednostek</span> <em>Arkusz Google · otwiera się w nowej karcie</em>' ) < strpos( $h, '<table' ) && str_contains( $h, 'target="_blank"' ) && ! str_contains( $h, 'Otwórz w Arkuszu Google' ), 'codes sheet: highlighted link to the Google Sheet above the table (in a new tab), no second one below it' );
	$sprzatnij();
	$odpowiedz = new WP_Error( 'http_request_failed', 'timeout' );
	$h         = do_blocks( '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->' );
	$ok( str_contains( $h, 'chwilowo niedostępna' ) && str_contains( $h, 'Lista kodów jednostek' ), 'sheet without data and without a copy: message + link' );
	$ok( zhr_okreg_arkusz_tabela( array( array( 'A' ), array( '1' ) ), 'Kody <x>' ) === '<div class="zo-przewijana" role="region" tabindex="0" aria-label="Kody &lt;x&gt; (przewiń w poziomie, jeśli się nie mieści)"><table class="zo-tabela"><caption>Kody &lt;x&gt;</caption><thead><tr><th scope="col">A</th></tr></thead><tbody><tr><td data-label="A">1</td></tr></tbody></table></div>', 'sheet table in a scrollable region with a name (escaped)' );
	$ok( '' === trim( do_blocks( '<!-- wp:zhr-okreg/arkusz /-->' ) ), 'sheet without a URL in settings: guest sees nothing' );
	$k = do_blocks( '<!-- wp:zhr-okreg/kalendarz /-->' );
	$ok( ! str_contains( $k, '<iframe' ) && str_contains( $k, 'data-src="https://calendar.google.com/calendar/embed?src=abc%40group.calendar.google.com' ) && str_contains( $k, 'Pokaż kalendarz z Google' ), 'calendar: no iframe before click' );
	$ok( str_contains( $k, '<a href="https://calendar.google.com/calendar/ical/abc%40group.calendar.google.com/public/basic.ics">Dodaj do swojego kalendarza</a>' ), 'calendar: „Dodaj do swojego kalendarza” — public iCal of this calendar' );
	$ok( '' === zhr_okreg_kalendarz_ical( 'https://example.invalid/x' ), 'calendar: no Google calendar, no iCal URL' );

	// Contacts per matter: real table from roles (female/male form), OZK and the office.
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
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
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'krs_wlasny' => '0000999999',
				'nip'        => '000-000-00-00',
			)
		)
	);
	$org = zhr_okreg_organizacja();
	$ok( 'Organization' === $org['@type'] && '0000999999' === $org['identifier'][0]['value'] && ! isset( $org['parentOrganization'] ) && '000-000-00-00' === $org['taxID'], 'SEO: own KRS' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array() ) );
	$org = zhr_okreg_organizacja();
	$ok( '0000057720' === $org['parentOrganization']['identifier']['value'] && ! isset( $org['identifier'] ), 'SEO: district without KRS — parentOrganization ZHR' );

	// Subpage cards: menu_order ordering, teaser.
	$rodzic   = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Test działu',
		)
	);
	$strony[] = $rodzic;
	$strony[] = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Druga',
			'post_parent' => $rodzic,
			'menu_order'  => 2,
		)
	);
	$strony[] = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Pierwsza',
			'post_parent'  => $rodzic,
			'menu_order'   => 1,
			'post_excerpt' => 'Zajawka <b>pierwszej</b>',
		)
	);
	$blok     = new WP_Block(
		array(
			'blockName'    => 'zhr-okreg/podstrony',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		),
		array( 'postId' => $rodzic )
	);
	$h        = $blok->render();
	$ok( strpos( $h, 'Pierwsza' ) < strpos( $h, 'Druga' ) && str_contains( $h, '<h2 class="wp-block-heading">W tej sekcji</h2>' ), 'subpages: order and heading' );
	$ok( str_contains( $h, 'Zajawka pierwszej' ) && 1 === substr_count( $h, '<p>' ), 'subpages: teaser without HTML, only when filled in' );
	$blok = new WP_Block(
		array(
			'blockName'    => 'zhr-okreg/podstrony',
			'attrs'        => array( 'naglowek' => '' ),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		),
		array( 'postId' => $rodzic )
	);
	$h    = $blok->render();
	$ok( ! str_contains( $h, '<h3' ) && 2 === substr_count( $h, '<h2 class="zo-karta__t">' ), 'subpages without a section heading: cards as h2 (no h1 → h3 jump)' );

	// „Na tej stronie”: list of H2s (anchor from the attribute or from the text, unique), id added to headings without an id, h3 skipped.
	$toc_id   = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Test spisu',
			'post_content' => '<!-- wp:zhr-okreg/na-tej-stronie /--><!-- wp:heading {"anchor":"wiek"} --><h2 class="wp-block-heading" id="wiek">Dla kogo?</h2><!-- /wp:heading -->'
				. '<!-- wp:heading --><h2 class="wp-block-heading">Ile to kosztuje &amp; kiedy?</h2><!-- /wp:heading --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Pod-sekcja</h3><!-- /wp:heading -->'
				. '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2 class="wp-block-heading">Ile to kosztuje &amp; kiedy?</h2><!-- /wp:heading --></div><!-- /wp:group -->',
		)
	);
	$strony[] = $toc_id;
	$ok(
		array(
			'wiek'                    => 'Dla kogo?',
			'ile-to-kosztuje-kiedy'   => 'Ile to kosztuje & kiedy?',
			'ile-to-kosztuje-kiedy-2' => 'Ile to kosztuje & kiedy?',
		) === zhr_okreg_naglowki_h2( $toc_id ),
		'toc: anchors from the attribute and from the text, no h3, unique'
	);
	query_posts( array( 'page_id' => $toc_id ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: główne zapytanie jak na stronie.
	the_post();
	$h = do_blocks( get_post_field( 'post_content', $toc_id ) );
	wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query -- para do query_posts.
	$ok( str_contains( $h, '<nav class="zo-toc wp-block-zhr-okreg-na-tej-stronie" aria-label="Na tej stronie">' ) && str_contains( $h, '<a href="#ile-to-kosztuje-kiedy">Ile to kosztuje &amp; kiedy?</a>' ), 'toc: nav with a label and links' );
	$ok( 1 === substr_count( $h, 'id="wiek"' ) && 1 === substr_count( $h, 'id="ile-to-kosztuje-kiedy"' ) && 1 === substr_count( $h, 'id="ile-to-kosztuje-kiedy-2"' ) && ! str_contains( $h, '<h3 class="wp-block-heading" id=' ), 'toc: id added once to each H2' );
	$jeden    = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Test spisu 2',
			'post_content' => '<!-- wp:zhr-okreg/na-tej-stronie /--><!-- wp:heading --><h2 class="wp-block-heading">Pierwsza</h2><!-- /wp:heading --><!-- wp:heading --><h2 class="wp-block-heading">Druga</h2><!-- /wp:heading -->',
		)
	);
	$strony[] = $jeden;
	$blok     = new WP_Block(
		array(
			'blockName'    => 'zhr-okreg/na-tej-stronie',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		),
		array( 'postId' => $jeden )
	);
	$ok( '' === trim( $blok->render() ), 'toc: two H2 headings — shows nothing (toc from three)' );

	// Cloudflare Rocket Loader: every script with data-cfasync="false" (default), can be turned off in settings.
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'bez_rocket' => '1' ) ) );
	$ok( str_contains( wp_get_script_tag( array( 'src' => 'https://example.invalid/a.js' ) ), 'data-cfasync="false"' ) && str_contains( wp_get_inline_script_tag( '1;', array( 'type' => 'importmap' ) ), 'data-cfasync="false"' ), 'Rocket Loader: attribute in scripts and importmap' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'bez_rocket' => '0' ) ) );
	$ok( ! str_contains( wp_get_script_tag( array( 'src' => 'https://example.invalid/a.js' ) ), 'data-cfasync' ), 'Rocket Loader: turned off in settings' );
	delete_option( ZHR_OKREG_OPCJA );
	$ok( zhr_okreg_bez_rocket_loadera(), 'Rocket Loader: disabled by default, before settings are saved' );

	// Content width from mockups: fixed „75rem” in older page content → variable --zo-szerokosc; other widths unchanged.
	$sz_stara = do_blocks( '<!-- wp:group {"layout":{"type":"constrained","contentSize":"75rem"}} --><div class="wp-block-group"><p>x</p></div><!-- /wp:group -->' );
	$sz_inna  = do_blocks( '<!-- wp:group {"layout":{"type":"constrained","contentSize":"40rem"}} --><div class="wp-block-group"><p>x</p></div><!-- /wp:group -->' );
	$sz_style = wp_style_engine_get_stylesheet_from_context( 'block-supports' );
	$ok( str_contains( $sz_style, 'max-width:var(--zo-szerokosc)' ) && ! str_contains( $sz_style, 'max-width:75rem' ) && str_contains( $sz_style, 'max-width:40rem' ) && str_contains( $sz_stara . $sz_inna, 'is-layout-constrained' ), 'layout: contentSize 75rem → var(--zo-szerokosc), others unchanged' );
	do_blocks( '<!-- wp:group {"layout":{"type":"constrained","contentSize":"var(u002du002dzo-szerokosc)"}} --><div class="wp-block-group"><p>x</p></div><!-- /wp:group -->' );
	$ok( ! str_contains( wp_style_engine_get_stylesheet_from_context( 'block-supports' ), 'u002d' ), 'layout: broken width from starter kit 0.12.2 fixed at render time' );

	// „Aktualizacja” line in the page header: absent on the Kontakt page (P3), present on other pages.
	$akt         = '<!-- wp:group {"className":"zo-aktualizacja"} --><div class="wp-block-group zo-aktualizacja"><p>Aktualizacja:</p></div><!-- /wp:group -->';
	$kontakt     = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Kontakt test',
		)
	);
	$kontakt_kal = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Kalendarz test',
		)
	);
	array_push( $strony, $kontakt, $kontakt_kal );
	$ustaw           = zhr_okreg_ustawienia();
	$ustaw['strony'] = array(
		'kontakt'          => $kontakt,
		'kalendarz'        => $kontakt_kal,
		'dla-instruktorow' => $jeden,
	);
	update_option( ZHR_OKREG_OPCJA, $ustaw );
	query_posts( array( 'page_id' => $kontakt ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: główne zapytanie jak na stronie.
	$akt_kontakt = do_blocks( $akt );
	query_posts( array( 'page_id' => $kontakt_kal ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: strona „Kalendarz”.
	$akt_kalendarz = do_blocks( $akt );
	query_posts( array( 'page_id' => $jeden ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: strona „Dla instruktorów”.
	$akt_instr = do_blocks( $akt );
	query_posts( array( 'page_id' => $toc_id ) ); // phpcs:ignore WordPress.WP.DiscouragedFunctions.query_posts_query_posts -- test: inna strona.
	$akt_inna = do_blocks( $akt );
	wp_reset_query(); // phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query -- para do query_posts.
	$ok( ! str_contains( $akt_kontakt . $akt_kalendarz . $akt_instr, 'zo-aktualizacja' ) && str_contains( $akt_inna, 'zo-aktualizacja' ), 'header: update date hidden on the „Kontakt”, „Kalendarz” and „Dla instruktorów” pages, shown on others' );

	// Age table from the starter kit: caption for screen readers only (T4); other captions visible.
	$tabela_wieku = static fn( $podpis ) => do_blocks( '<!-- wp:table --><figure class="wp-block-table"><table><tbody><tr><td>a</td></tr></tbody></table><figcaption class="wp-element-caption">' . $podpis . '</figcaption></figure><!-- /wp:table -->' );
	$ok( str_contains( $tabela_wieku( 'Rodzaje jednostek według wieku' ), 'wp-element-caption screen-reader-text' ) && ! str_contains( $tabela_wieku( 'Kody jednostek' ), 'screen-reader-text' ), 'age table: caption visually hidden, other captions unchanged' );

	// Name in the header: „ZHR” suffix on mobile when the site title lacks it (N11).
	$nazwa = get_option( 'blogname' );
	update_option( 'blogname', 'Okręg Przykładowy' );
	$zhr_bez = do_blocks( '<!-- wp:site-title {"className":"zo-brand__title"} /-->' );
	update_option( 'blogname', 'Okręg Przykładowy ZHR' );
	$zhr_z = do_blocks( '<!-- wp:site-title {"className":"zo-brand__title"} /-->' );
	update_option( 'blogname', $nazwa );
	$ok( str_contains( $zhr_bez, '<span class="zo-brand__zhr"> ZHR</span></a>' ) && ! str_contains( $zhr_z, 'zo-brand__zhr' ), 'header: ZHR suffix only when the title lacks it' );

	// Cloudflare Email Address Obfuscation: block with an e-mail address wrapped in <!--email_off--> markers, once (no nesting).
	$cf_p   = '<!-- wp:paragraph --><p>Napisz: <a href="mailto:biuro@example.invalid">biuro@example.invalid</a></p><!-- /wp:paragraph -->';
	$cf_txt = '<!-- wp:paragraph --><p>Adres: druzyna.test@example.invalid (bez odnośnika)</p><!-- /wp:paragraph -->';
	$cf_bez = '<!-- wp:paragraph --><p>Bez adresu: spotkanie @ harcówka, 10:00.</p><!-- /wp:paragraph -->';
	$cf_1   = do_blocks( $cf_p );
	$ok( 1 === substr_count( $cf_1, '<!--email_off-->' ) && str_starts_with( trim( $cf_1 ), '<!--email_off--><p' ) && str_ends_with( trim( $cf_1 ), '</p><!--/email_off-->' ), 'e-mail: mailto link in email_off markers' );
	$ok( 1 === substr_count( do_blocks( $cf_txt ), '<!--email_off-->' ) && ! str_contains( do_blocks( $cf_bez ), 'email_off' ), 'e-mail: plain-text address too; „@” without an address — no markers' );
	$cf_g = do_blocks( '<!-- wp:group --><div class="wp-block-group">' . $cf_p . $cf_bez . $cf_txt . '</div><!-- /wp:group -->' );
	$ok( 2 === substr_count( $cf_g, '<!--email_off-->' ) && 2 === substr_count( $cf_g, '<!--/email_off-->' ) && ! str_starts_with( trim( $cf_g ), '<!--email_off-->' ), 'e-mail: group — markers only around blocks with an address, no nesting' );
	$ok( zhr_okreg_bez_ukrywania_email( '<!--email_off-->x@example.invalid<!--/email_off-->' ) === '<!--email_off-->x@example.invalid<!--/email_off-->', 'e-mail: block with its own markers unchanged' );

	// Old tables (classic content) in a scrollable container with a name and focus; block table unchanged.
	if ( function_exists( 'wp_get_theme' ) && 'zhr-okreg' === get_stylesheet() ) {
		$t = do_blocks( '<p>x</p><table><caption>Składki</caption><tr><td>1</td></tr></table>' );
		$ok( str_contains( $t, '<div class="zo-przewijana" role="region" tabindex="0" aria-label="Składki (przewiń w poziomie, jeśli się nie mieści)"><table>' ), 'old table in a scrollable container' );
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
		$lm = zhr_okreg_luki( $l );
		$ok( 6 === substr_count( $lm, '<mark class="zo-luka">' ) && str_contains( $lm, ' i [e-mail]' ), 'placeholders: 6 highlights (heading, link, 2 in a paragraph, cell, time; not [e-mail])' );
		$ok( str_contains( $lm, '<h2 id="x">Termin <mark class="zo-luka">[DO UZUPEŁNIENIA: termin]</mark></h2>' ), 'placeholders: heading' );
		$ok( str_contains( $lm, '<a href="mailto:[DO UZUPEŁNIENIA]" title="[DO POTWIERDZENIA]"><mark class="zo-luka">[DO POTWIERDZENIA: e-mail OZK]</mark></a>' ), 'placeholders: link — attributes unchanged, text highlighted' );
		$ok( str_contains( $lm, '<td data-label="[DO UZUPEŁNIENIA]"><mark class="zo-luka">[DO UZUPEŁNIENIA]</mark></td>' ), 'placeholders: table cell, attribute unchanged' );
		$ok( str_contains( $lm, '<!-- [DO UZUPEŁNIENIA] -->' ) && str_contains( $lm, 'var a="[DO UZUPEŁNIENIA]";' ) && str_contains( $lm, '<option>[DO UZUPEŁNIENIA]</option>' ) && str_contains( $lm, '<mark>[DO POTWIERDZENIA]</mark>' ), 'placeholders: comment, script, option, existing mark unchanged' );
		$ok( zhr_okreg_luki( $lm ) === $lm && '<p>Bez luk</p>' === zhr_okreg_luki( '<p>Bez luk</p>' ), 'placeholders: second pass unchanged' );
		$ok( str_contains( apply_filters( 'the_content', '<p>[DO UZUPEŁNIENIA]</p>' ), '<mark class="zo-luka">[DO UZUPEŁNIENIA]</mark>' ), 'placeholders: the_content filter' );
	}

	// Breadcrumb parent (page meta): the core „Okruszki” block and Yoast SEO show the same trail; page URL unchanged.
	$nowa         = static function ( $tytul, $rodzic = 0, $status = 'publish' ) use ( &$strony ) {
		$strony[] = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => $status,
				'post_title'  => $tytul,
				'post_parent' => $rodzic,
			)
		);
		return end( $strony );
	};
	$okr_dziadek  = $nowa( 'Okr Organizacja' );
	$okr_rodzic   = $nowa( 'Okr Dla rodziców', $okr_dziadek );
	$okr_prawdziw = $nowa( 'Okr Prawdziwy rodzic' );
	$okr_strona   = $nowa( 'Okr Jak dołączyć', $okr_prawdziw );
	$okr_gorna    = $nowa( 'Okr Górna' );
	$okr_dziecko  = $nowa( 'Okr Dziecko', $okr_strona );
	$okr_szkic    = $nowa( 'Okr Szkic', 0, 'draft' );
	$adres_przed  = get_permalink( $okr_strona );
	$okruszki     = static function ( $id ) {
		$q                       = new WP_Query( array( 'page_id' => $id ) );
		$kopia                   = array( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ?? null );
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
		list( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] ) = $kopia; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- przywrócenie.
		preg_match_all( '#<li[^>]*>(.*?)</li>#s', $h, $li );
		return array_map( static fn( $x ) => trim( wp_strip_all_tags( $x ) ), $li[1] );
	};
	$okr_bez      = $okruszki( $okr_strona );
	$ok( array( 'Okr Prawdziwy rodzic', 'Okr Jak dołączyć' ) === array_slice( $okr_bez, -2 ), 'breadcrumbs: no meta — actual parent' );
	update_post_meta( $okr_strona, ZHR_OKREG_RODZIC_OKRUSZKOW, $okr_rodzic );
	$okr_z = $okruszki( $okr_strona );
	$ok( array_slice( $okr_bez, 0, -2 ) === array_slice( $okr_z, 0, -3 ) && array( 'Okr Organizacja', 'Okr Dla rodziców', 'Okr Jak dołączyć' ) === array_slice( $okr_z, -3 ), 'core breadcrumbs: trail of the breadcrumb parent (with its ancestors) instead of the actual parent' );
	$ok( get_permalink( $okr_strona ) === $adres_przed, 'breadcrumbs: page URL unchanged' );
	update_post_meta( $okr_gorna, ZHR_OKREG_RODZIC_OKRUSZKOW, $okr_rodzic );
	$ok( array( 'Okr Organizacja', 'Okr Dla rodziców', 'Okr Górna' ) === array_slice( $okruszki( $okr_gorna ), -3 ), 'core breadcrumbs: page without a parent — trail before the current page' );
	$yoast = apply_filters(
		'wpseo_breadcrumb_links',
		array(
			array(
				'url'  => home_url( '/' ),
				'text' => 'Start',
			),
			array(
				'url'  => get_permalink( $okr_prawdziw ),
				'text' => 'Okr Prawdziwy rodzic',
				'id'   => $okr_prawdziw,
			),
			array(
				'url'  => get_permalink( $okr_strona ),
				'text' => 'Okr Jak dołączyć',
				'id'   => $okr_strona,
			),
		)
	);
	$ok( array( 'Start', 'Okr Organizacja', 'Okr Dla rodziców', 'Okr Jak dołączyć' ) === array_column( $yoast, 'text' ) && $okr_rodzic === $yoast[2]['id'] && get_permalink( $okr_rodzic ) === $yoast[2]['url'], 'Yoast: same trail (breadcrumbs and JSON-LD)' );
	foreach ( array( $okr_strona, $okr_dziecko, $okr_szkic, 999999999 ) as $zly ) {
		update_post_meta( $okr_strona, ZHR_OKREG_RODZIC_OKRUSZKOW, $zly );
		$ok( 0 === zhr_okreg_rodzic_okruszkow( $okr_strona ) && $okr_bez === $okruszki( $okr_strona ), "breadcrumbs: invalid parent ($zly) = actual parent" );
	}
	$meta_rest = get_registered_meta_keys( 'post', 'page' )[ ZHR_OKREG_RODZIC_OKRUSZKOW ] ?? array();
	$ok( ! empty( $meta_rest['show_in_rest'] ) && 'integer' === $meta_rest['type'], 'breadcrumbs: meta registered in REST' );
	$ok( ! current_user_can( 'edit_post', $okr_strona ) && ! call_user_func( $meta_rest['auth_callback'], false, ZHR_OKREG_RODZIC_OKRUSZKOW, $okr_strona ), 'breadcrumbs: guest cannot change the meta' );

	// Section navigation (T434 S1): main menu group containing the current page, without a link to the group page itself; page tree when
	// the page is not in the menu; absent on the front page and when there is no other page in the section.
	$sek_rodzic = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Rodzice',
		)
	);
	$sek_a      = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Jak dołączyć',
			'post_parent' => $sek_rodzic,
		)
	);
	$sek_b      = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Składki',
			'post_parent' => $sek_rodzic,
			'menu_order'  => 2,
		)
	);
	$sek_poza   = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Samotna',
		)
	);
	$sek_g      = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Instruktorzy',
		)
	);
	$sek_g2     = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Sek Biwaki',
		)
	);
	array_push( $strony, $sek_rodzic, $sek_a, $sek_b, $sek_poza, $sek_g, $sek_g2 );
	$sek_link = static fn( $id, $label ) => '<!-- wp:navigation-link {"label":"' . $label . '","type":"page","id":' . $id . ',"url":"' . get_permalink( $id ) . '","kind":"post-type"} /-->';
	$sek_menu = wp_insert_post(
		array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => 'Menu testowe',
			'post_content' => '<!-- wp:navigation-submenu {"label":"Dla rodziców","type":"page","id":' . $sek_rodzic . ',"url":"' . get_permalink( $sek_rodzic ) . '","kind":"post-type"} -->'
				. $sek_link( $sek_rodzic, 'Dla rodziców' ) . $sek_link( $sek_a, 'Jak dołączyć' )
				. '<!-- wp:navigation-link {"label":"Dokumenty","type":"page","id":' . $sek_rodzic . ',"url":"' . get_permalink( $sek_rodzic ) . '#dokumenty","kind":"post-type"} /--><!-- wp:navigation-link {"label":"Zewnętrzny","url":"https://example.invalid/","kind":"custom"} /-->'
				. '<!-- /wp:navigation-submenu -->' . $sek_link( $sek_poza, 'Samotna' )
				. '<!-- wp:navigation-submenu {"label":"Dla instruktorów","type":"page","id":' . $sek_g . ',"url":"' . get_permalink( $sek_g ) . '","kind":"post-type"} -->'
				. '<!-- wp:navigation-submenu {"label":"Pieniądze","kind":"custom"} --><!-- wp:navigation-link {"label":"Składki","url":"https://example.invalid/skladki/","kind":"custom"} /--><!-- /wp:navigation-submenu -->'
				. '<!-- wp:navigation-submenu {"label":"Wyjazdy","kind":"custom"} -->' . $sek_link( $sek_g2, 'Biwaki' ) . '<!-- /wp:navigation-submenu -->'
				. '<!-- /wp:navigation-submenu -->',
		)
	);
	$strony[] = $sek_menu;
	$sek      = zhr_okreg_sekcja( $sek_a );
	$ok( 'Dla rodziców' === $sek['tytul'] && array( 'Jak dołączyć', 'Dokumenty', 'Zewnętrzny' ) === array_column( $sek['linki'], 'etykieta' ) && array( true, false, false ) === array_column( $sek['linki'], 'biezaca' ), 'section from menu: group of the page, no link to the group page, current page marked' );
	$ok( 'Dla rodziców' === zhr_okreg_sekcja( $sek_rodzic )['tytul'] && ! in_array( true, array_column( zhr_okreg_sekcja( $sek_rodzic )['linki'], 'biezaca' ), true ), 'section from menu: the group page itself also has navigation' );
	$ok( in_array( 'Dokumenty', array_column( zhr_okreg_sekcja( $sek_rodzic )['linki'], 'etykieta' ), true ), 'section from menu: link with an anchor to the group page stays in the list and is not current (T434 R1)' );
	$sek_grupy = zhr_okreg_sekcja( $sek_g2 );
	$ok( 'Dla instruktorów' === $sek_grupy['tytul'] && array( 'Składki', 'Biwaki' ) === array_column( $sek_grupy['linki'], 'etykieta' ) && array( false, true ) === array_column( $sek_grupy['linki'], 'biezaca' ) && 'Dla instruktorów' === zhr_okreg_sekcja( $sek_g )['tytul'], 'section from menu: groups in a submenu (two columns) give a flat list of links' );
	$sek_drzewo = zhr_okreg_sekcja( $sek_b );
	$ok( 'Sek Rodzice' === $sek_drzewo['tytul'] && array( 'Sek Jak dołączyć', 'Sek Składki' ) === array_column( $sek_drzewo['linki'], 'etykieta' ), 'section without the page in the menu: parent and siblings from the page tree' );
	$ok( null === zhr_okreg_sekcja( $sek_poza ) && null === zhr_okreg_sekcja( 0 ), 'section: page without other pages in the section (menu item without a group, without children) — none' );
	$sek_html = do_blocks( '<!-- wp:zhr-okreg/w-tej-sekcji {"metadata":{}} /-->' );
	$ok( '' === trim( $sek_html ), 'section navigation block outside a page: nothing' );
	$sek_blok = new WP_Block(
		array(
			'blockName'    => 'zhr-okreg/w-tej-sekcji',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		),
		array( 'postId' => $sek_a )
	);
	$sek_html = $sek_blok->render();
	$ok( str_contains( $sek_html, '<summary>W tej sekcji: Jak dołączyć</summary>' ) && str_contains( $sek_html, 'aria-label="W tej sekcji: Dla rodziców (telefon)"' ) && str_contains( $sek_html, 'aria-label="W tej sekcji: Dla rodziców"' ) && 2 === substr_count( $sek_html, 'aria-current="page"' ), 'section navigation block: collapsed list on mobile and list on desktop, different landmark names, current page' );

	// Content of pages from before 0.12.0 at render time (T434): Kontakt buttons with number and address, H3 in steps, „NIP Okręgu”,
	// description for links opening in a new tab, footer columns as <nav>.
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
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
	$nowa_strona = static function ( $slug ) use ( &$strony ) {
		$strony[] = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Strona ' . $slug,
				'post_name'   => $slug,
			)
		);
		return end( $strony );
	};
	$rodzice_id  = $nowa_strona( 'rodzice-test' );
	$kontakt_id  = $nowa_strona( 'kontakt-testowy' );
	$wpis_id     = wp_insert_post(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'post_title'  => 'Wpis',
		)
	);
	$strony[]    = $wpis_id;
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'strony' => array(
					'dla-rodzicow' => $rodzice_id,
					'kontakt'      => $kontakt_id,
					'dolacz'       => $wpis_id,
					'nieznana'     => $rodzice_id,
				),
			)
		)
	);
	$ok(
		array(
			'dla-rodzicow' => $rodzice_id,
			'kontakt'      => $kontakt_id,
		) === zhr_okreg_ustawienia()['strony'],
		'District pages: only pages and known slugs are saved'
	);
	$ok( array( 'opublikowana', $rodzice_id ) === zhr_okreg_stan_strony( 'dla-rodzicow' ), 'District pages: checklist and starter kit see the chosen page' );
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'email' => 'biuro@example.invalid' ) ) );
	$ok( ( zhr_okreg_ustawienia()['strony']['dla-rodzicow'] ?? 0 ) === $rodzice_id, 'District pages: save without the key (from code) keeps the choice' );
	$kal_id = 'brak' === zhr_okreg_stan_strony( 'kalendarz', false )[0] ? $nowa_strona( 'kalendarz' ) : zhr_okreg_stan_strony( 'kalendarz', false )[1];
	wp_publish_post( $kal_id );
	$prywatnosc_0 = get_option( 'wp_page_for_privacy_policy' );
	$pryw_id      = $nowa_strona( 'prywatnosc-testowa' );
	update_option( 'wp_page_for_privacy_policy', $pryw_id );
	$stopka = do_blocks( (string) file_get_contents( get_theme_file_path( 'parts/footer.html' ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik motywu.
	update_option( 'wp_page_for_privacy_policy', $prywatnosc_0 );
	$ok( str_contains( $stopka, 'href="' . esc_url( get_permalink( $rodzice_id ) ) . '">Dla rodziców' ), 'footer: page chosen in settings instead of /dla-rodzicow/' );
	$ok( str_contains( $stopka, 'href="' . esc_url( get_permalink( $kontakt_id ) . '#dane' ) . '"' ), 'footer: #dane anchor kept on the chosen Kontakt page' );
	$ok( str_contains( $stopka, 'href="' . esc_url( get_permalink( $kal_id ) ) . '"' ), 'footer: page with the starter-kit slug' );
	$pryw_kit = zhr_okreg_stan_strony( 'polityka-prywatnosci', false );
	$ok( str_contains( $stopka, 'href="' . esc_url( get_permalink( 'opublikowana' === $pryw_kit[0] ? $pryw_kit[1] : $pryw_id ) ) . '"' ), 'footer: privacy policy — starter-kit page, without it from Settings → Privacy' );
	if ( 'brak' === zhr_okreg_stan_strony( 'deklaracja-dostepnosci' )[0] ) {
		$ok( ! str_contains( $stopka, 'Deklaracja dostępności' ) && ! preg_match( '~href="/(dla-|deklaracja|kalendarz|kontakt)~', $stopka ), 'footer: item for a page that does not exist disappears (no 404)' );
	}
	$ok( str_contains( $stopka, 'href="https://zhr.pl/"' ), 'footer: external link unchanged' );
	$tr = do_blocks( '<!-- wp:column {"className":"zo-footer__links"} --><div class="wp-block-column zo-footer__links"><!-- wp:heading --><h2 class="wp-block-heading">Pusta</h2><!-- /wp:heading --><!-- wp:list {"className":"zo-footer__list"} --><ul class="wp-block-list zo-footer__list"><!-- wp:list-item --><li><a href="/deklaracja-dostepnosci/">D</a></li><!-- /wp:list-item --></ul><!-- /wp:list --></div><!-- /wp:column -->' );
	if ( 'brak' === zhr_okreg_stan_strony( 'deklaracja-dostepnosci' )[0] ) {
		$ok( '' === trim( $tr ), 'footer: column without any page disappears together with its heading' );
	}
	$tr = do_blocks( '<!-- wp:paragraph --><p><a href="/deklaracja-dostepnosci-x/">x</a> <a href="/strona-bez-kitu/">y</a></p><!-- /wp:paragraph -->' );
	$ok( str_contains( $tr, 'href="/deklaracja-dostepnosci-x/"' ) && str_contains( $tr, 'href="/strona-bez-kitu/"' ), 'links outside the starter kit unchanged' );

	// Partner logos: a synced pattern made outside the starter kit (without a marker) is also used.
	if ( ! zhr_okreg_synchronizowany( 'partnerzy', true ) ) {
		$strony[] = wp_insert_post(
			array(
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_title'   => 'Partnerzy z migracji',
				'post_content' => '<!-- wp:group {"className":"zo-partnerzy"} --><div class="wp-block-group zo-partnerzy"></div><!-- /wp:group -->',
			)
		);
		$ok( end( $strony ) === zhr_okreg_synchronizowany( 'partnerzy', true ), 'partners: synced pattern without a marker (by class)' );
		$ok( str_contains( do_blocks( '<!-- wp:pattern {"slug":"zhr-okreg/partnerzy"} /-->' ), 'zo-partnerzy' ), 'partners: footer shows the district pattern' );
	}
} finally {
	remove_filter( 'pre_http_request', $filtr_http, 10 );
	foreach ( $strony as $strona_id ) {
		wp_delete_post( $strona_id, true );
	}
	zhr_okreg_synchronizowany( '', true );
	if ( null === $poprzednie ) {
		delete_option( ZHR_OKREG_OPCJA );
	} else {
		update_option( ZHR_OKREG_OPCJA, $poprzednie );
	}
}
WP_CLI::success( "OK $n" );
