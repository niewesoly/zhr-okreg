<?php
/**
 * Settings plugin test (wp eval-file). Fictional data; restores the previous settings after the test.
 * Result: „OK n” or an exception with a description.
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
wp_set_current_user( 0 );
try {
	// A: district with its own KRS, legal personality, no own OPP; roles in both forms; HTML in the data must be neutralised.
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'nazwa_pelna'      => 'Związek Harcerstwa Rzeczypospolitej – Okręg Przykładowy',
				'adres'            => 'ul. Przykładowa 1, 00-001 Przykładowo',
				'telefon'          => '+48 500 000 000',
				'email'            => 'biuro@okreg-przykladowy.invalid',
				'nip'              => '000-000-00-00',
				'regon'            => '000000000',
				'krs_wlasny'       => '0000 999 999',
				'osobowosc_prawna' => '1',
				'ozk_email'        => 'ozk@okreg-przykladowy.invalid',
				'facebook'         => 'javascript:alert(1)',
				'role'             => array(
					array(
						'funkcja' => 'przewodniczacy',
						'forma'   => 'z',
						'email'   => 'przewodniczaca@okreg-przykladowy.invalid',
					),
					array(
						'funkcja' => 'skarbnik',
						'forma'   => 'm',
						'telefon' => '500 000 001',
					),
					array(
						'funkcja' => 'inna',
						'wlasna'  => 'Pełnomocniczka ds. HAL',
						'forma'   => 'z',
					),
					array( 'funkcja' => 'nieznana' ),
				),
			)
		)
	);
	$ok( '0000999999' === zhr_okreg_wartosc( 'krs' ), 'own KRS without spaces' );
	$ok( '0000057720' === zhr_okreg_wartosc( 'krs_1procent' ), '1.5% tax donation to the ZHR KRS without own OPP' );
	$ok( str_ends_with( zhr_okreg_wartosc( 'dane_formalne' ), ' · NIP Okręgu 000-000-00-00 · REGON Okręgu 000000000 · KRS 0000999999' ) && str_starts_with( zhr_okreg_wartosc( 'dane_formalne' ), '© ' . wp_date( 'Y' ) . ' ' ), 'formal data with own KRS: ©, District NIP and REGON, KRS at the end' );
	$ok( str_starts_with( zhr_okreg_wartosc( 'administrator' ), 'Związek Harcerstwa Rzeczypospolitej – Okręg Przykładowy, ul. Przykładowa' ), 'administrator = district with legal personality' );
	$ok( 'tel:+48500000000' === zhr_okreg_wartosc( 'telefon_url' ), 'tel: without spaces' );
	// Field with several numbers: each number as a separate tel: link, descriptions as text (T434 M2: tel:500000911500000913).
	$tel_przypadki = array(
		'500 000 911'                     => '<a href="tel:500000911">500 000 911</a>',
		'500 000 911 (Przewodniczący), 500 000 913 (Skarbnik)' => '<a href="tel:500000911">500 000 911</a> (Przewodniczący), <a href="tel:500000913">500 000 913</a> (Skarbnik)',
		'500000911 500000913'             => '<a href="tel:500000911">500000911</a> <a href="tel:500000913">500000913</a>',
		'500 000 911 500 000 913'         => '<a href="tel:500000911">500 000 911</a> <a href="tel:500000913">500 000 913</a>',
		'500-000-911 / 500.000.913'       => '<a href="tel:500000911">500-000-911</a> / <a href="tel:500000913">500.000.913</a>',
		'+48 500 000 911 +48 500 000 913' => '<a href="tel:+48500000911">+48 500 000 911</a> <a href="tel:+48500000913">+48 500 000 913</a>',
		'+48 (00) 850 00 00 wew. 12'      => '<a href="tel:+48008500000">+48 (00) 850 00 00</a> wew. 12',
		'tel. 500 000 911; w godz. 16–18' => 'tel. <a href="tel:500000911">500 000 911</a>; w godz. 16–18',
		'brak <b>numeru</b> 2026'         => 'brak &lt;b&gt;numeru&lt;/b&gt; 2026',
		''                                => '',
	);
	foreach ( $tel_przypadki as $tel_we => $tel_wy ) {
		$ok( zhr_okreg_tel_linki( $tel_we ) === $tel_wy, 'phone numbers in field: ' . $tel_we . ' → ' . zhr_okreg_tel_linki( $tel_we ) );
	}
	$tel_zapis = get_option( ZHR_OKREG_OPCJA );
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'telefon' => '500 000 911 (Przewodniczący), 500 000 913',
				'email'   => 'biuro@example.invalid',
			)
		)
	);
	$ok( 'Zadzwoń: 500 000 911' === zhr_okreg_wartosc( 'telefon_przycisk' ) && 'Napisz: biuro@example.invalid' === zhr_okreg_wartosc( 'email_przycisk' ), 'Contact: buttons with the first number and the address' );
	update_option( ZHR_OKREG_OPCJA, $tel_zapis );
	$ok( 'tel:500000911' === zhr_okreg_tel( '500 000 911 (Przewodniczący), 500 000 913' ) && '' === zhr_okreg_tel( 'wew. 12' ), 'tel: first number from the field (button), empty without a number' );
	$ok( 'Przewodnicząca Zarządu Okręgu' === zhr_okreg_wartosc( 'rola_tytul', array( 'rola' => 'przewodniczacy' ) ), 'female form' );
	$ok( 'Skarbnik Zarządu Okręgu' === zhr_okreg_wartosc( 'rola_tytul', array( 'rola' => 'skarbnik' ) ), 'male form' );
	$ok( 'tel:500000001' === zhr_okreg_wartosc( 'rola_telefon_url', array( 'rola' => 'skarbnik' ) ), 'role phone' );
	$ok( 'Pełnomocniczka ds. HAL' === zhr_okreg_wartosc( 'rola_tytul', array( 'rola' => sanitize_title( 'Pełnomocniczka ds. HAL' ) ) ), 'custom role' );
	$ok( 3 === count( zhr_okreg_role() ), 'unknown role rejected' );
	$ok( '' === zhr_okreg_wartosc( 'facebook' ), 'javascript: URL rejected' );
	$ok( str_contains( zhr_okreg_wartosc( 'ozk' ), 'mailto:ozk@okreg-przykladowy.invalid' ), 'OZK contact' );

	// B: district without its own KRS and without legal personality; empty fields.
	update_option( ZHR_OKREG_OPCJA, zhr_okreg_oczysc( array( 'adres' => '<b>ul. Testowa 2</b>' ) ) );
	$ok( '0000057720' === zhr_okreg_wartosc( 'krs' ), 'ZHR KRS as fallback' );
	$ok( str_contains( zhr_okreg_wartosc( 'krs_opis' ), 'terenową jednostką organizacyjną' ), 'description without own KRS' );
	$ok( '© ' . wp_date( 'Y' ) . ' Związek Harcerstwa Rzeczypospolitej – ' . esc_html( get_bloginfo( 'name' ) ) . ' · KRS 0000057720 (Związek Harcerstwa Rzeczypospolitej)' === zhr_okreg_wartosc( 'dane_formalne' ), 'formal data without NIP/REGON' );
	$ok( str_starts_with( zhr_okreg_wartosc( 'administrator' ), 'Związek Harcerstwa Rzeczypospolitej z siedzibą w Warszawie' ), 'administrator = ZHR' );
	$ok( 'ul. Testowa 2' === zhr_okreg_wartosc( 'adres' ), 'HTML removed from field' );
	$ok( '' === zhr_okreg_wartosc( 'telefon_url' ) && '' === zhr_okreg_wartosc( 'ozk' ), 'empty fields give an empty value' );
	$pusty = '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key":"telefon_link"}}}}} --><p>[telefon]</p><!-- /wp:paragraph -->';
	$ok( '' === trim( do_blocks( $pusty ) ), 'block with an empty binding hidden from guests' );
	$pelny = '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"zhr-okreg/ustawienia","args":{"key":"adres"}}}}} --><p>[adres]</p><!-- /wp:paragraph -->';
	$ok( str_contains( do_blocks( $pelny ), 'ul. Testowa 2' ), 'block with a value renders the value' );
	$ok( ! str_contains( (string) wp_json_encode( zhr_okreg_ustawienia() ), '<b>' ), 'no HTML in saved data' );
	// C: own KRS + own OPP → 1.5% tax donation to the district KRS.
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'krs_wlasny' => '0000999999',
				'opp_wlasny' => '1',
			)
		)
	);
	$ok( '0000999999' === zhr_okreg_wartosc( 'krs_1procent' ), '1.5% tax donation to the district KRS with own OPP' );
	// A save from code without the bez_rocket key (like a migration) keeps the default „tak”; an explicit 0 from the form disables it.
	$o = zhr_okreg_oczysc( array( 'nazwa_pelna' => 'X' ) );
	$ok( 1 === $o['bez_rocket'] && 0 === $o['osobowosc_prawna'], 'missing key: bez_rocket defaults to 1, other toggles 0' );
	$ok( 0 === zhr_okreg_oczysc( array( 'bez_rocket' => '0' ) )['bez_rocket'], 'form: unchecked bez_rocket = 0' );

	// Footer: office and role phone numbers without duplicates, only profiles that were filled in.
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'telefon'   => '+48 500 000 000',
				'instagram' => 'https://example.invalid/ig',
				'role'      => array(
					array(
						'funkcja' => 'skarbnik',
						'forma'   => 'z',
						'telefon' => '+48 500 000 001',
					),
					array(
						'funkcja' => 'sekretarz',
						'telefon' => '+48 500 000 000',
					),
				),
			)
		)
	);
	$ok( 'tel. <a href="tel:+48500000000">+48 500 000 000</a><br>tel. <a href="tel:+48500000001">+48 500 000 001</a> – Skarbniczka Zarządu Okręgu' === zhr_okreg_wartosc( 'telefony_linki' ), 'footer: phone numbers without duplicates, with role' );
	$ok( '<a href="https://example.invalid/ig">Instagram</a>' === zhr_okreg_wartosc( 'profile_linki' ), 'footer: only filled-in profiles' );
	update_option(
		ZHR_OKREG_OPCJA,
		zhr_okreg_oczysc(
			array(
				'telefon' => '500 000 911 (Przewodniczący), 500 000 913',
				'role'    => array(
					array(
						'funkcja' => 'skarbnik',
						'telefon' => '500 000 913',
					),
					array(
						'funkcja' => 'sekretarz',
						'telefon' => '500 000 914',
					),
				),
			)
		)
	);
	$ok( 'tel. <a href="tel:500000911">500 000 911</a> (Przewodniczący), <a href="tel:500000913">500 000 913</a><br>tel. <a href="tel:500000914">500 000 914</a> – Sekretarz Okręgu' === zhr_okreg_wartosc( 'telefony_linki' ), 'footer: field with two numbers — separate links, a role number already listed is not repeated' );

	// Update manifest (GitHub Releases): 404 before the first release = silently no update; valid JSON = version.
	if ( ! defined( 'ZHR_OKREG_MANIFEST' ) ) {
		$ok( str_starts_with( ZHR_OKREG_MANIFEST_DOMYSLNY, 'https://github.com/' ) && str_ends_with( ZHR_OKREG_MANIFEST_DOMYSLNY, '/releases/latest/download/manifest.json' ), 'manifest defaults to GitHub Releases' );
		$manifest_odp = null;
		$manifest_url = '';
		$manifest_f   = static function ( $pre, $args, $url ) use ( &$manifest_odp, &$manifest_url ) {
			$manifest_url = $url;
			return $manifest_odp;
		};
		add_filter( 'pre_http_request', $manifest_f, 10, 3 );
		delete_site_transient( 'zhr_okreg_manifest' );
		$manifest_odp = array(
			'response' => array( 'code' => 404 ),
			'headers'  => array(),
			'body'     => 'Not Found',
		);
		$ok( null === zhr_okreg_manifest() && false === zhr_okreg_aktualizacja( 'wtyczka', '0.9.2', 'x/x.php' ) && ZHR_OKREG_MANIFEST_DOMYSLNY === $manifest_url, 'manifest 404: no update, no error' );
		$manifest_odp = array(
			'response' => array( 'code' => 200 ),
			'headers'  => array(),
			'body'     => '{"wersja":"99.0.0","wymaga_wp":"7.2","testowano_wp":"7.2","wtyczka":{"paczka":"https://example.invalid/w.zip"}}',
		);
		$manifest_akt = zhr_okreg_aktualizacja( 'wtyczka', '0.9.2', 'x/x.php' );
		$ok( '99.0.0' === $manifest_akt['new_version'] && '7.2' === $manifest_akt['tested'], 'manifest 200: update, „tested” (WordPress compatibility)' );
		$ok( abs( (int) get_site_option( '_site_transient_timeout_zhr_okreg_manifest' ) - time() - HOUR_IN_SECONDS ) < 60, 'manifest cached for 1 h' );

		// „Sprawdź ponownie” (update-core.php?force-check=1): manifest cache deleted before the core check (priority 9 < 10).
		$manifest_odp = array(
			'response' => array( 'code' => 200 ),
			'headers'  => array(),
			'body'     => '{"wersja":"99.0.1","wtyczka":{"paczka":"https://example.invalid/w2.zip"}}',
		);
		$ok( 9 === has_action( 'load-update-core.php', 'zhr_okreg_manifest_wymus' ) && 10 === has_action( 'load-update-core.php', 'wp_update_plugins' ), 'forced refresh hooked before the core check' );
		$admin_id = (int) ( get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		)[0] ?? 0 );
		wp_set_current_user( $admin_id );
		zhr_okreg_manifest_wymus();
		$ok( '99.0.0' === zhr_okreg_manifest()['wersja'], 'Aktualizacje screen without force-check: manifest from cache' );
		$_GET['force-check'] = '1';
		wp_set_current_user( 0 );
		zhr_okreg_manifest_wymus();
		$ok( '99.0.0' === zhr_okreg_manifest()['wersja'], 'force-check without permissions: cache stays' );
		wp_set_current_user( $admin_id );
		zhr_okreg_manifest_wymus();
		$ok( '99.0.1' === zhr_okreg_manifest()['wersja'] && '99.0.1' === zhr_okreg_aktualizacja( 'wtyczka', '0.9.2', 'x/x.php' )['new_version'], 'administrator force-check: new manifest immediately' );
		unset( $_GET['force-check'] );
		wp_set_current_user( 0 );
		remove_filter( 'pre_http_request', $manifest_f, 10 );
		delete_site_transient( 'zhr_okreg_manifest' );
	}
} finally {
	null === $poprzednie ? delete_option( ZHR_OKREG_OPCJA ) : update_option( ZHR_OKREG_OPCJA, $poprzednie );
}
WP_CLI::success( "OK $n" );
