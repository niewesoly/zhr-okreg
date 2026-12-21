<?php
/**
 * Update test N−1 → N (wp eval-file, on an install from packages, not on a working copy):
 *   1. wp eval-file test-aktualizacji.php przygotuj   — customizations: template „page” changed in the site editor,
 *      district settings, synced pattern „Kontakt – skrót”; stores their checksums and versions.
 *   2. wp plugin update zhr-okreg-ustawienia && wp theme update zhr-okreg   (from the manifest: ZHR_OKREG_MANIFEST)
 *   3. wp eval-file test-aktualizacji.php sprawdz     — versions went up, customizations unchanged and still working.
 * Result: „OK n” or an exception.
 *
 * @package zhr-okreg-ustawienia
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}
$etap   = $args[0] ?? '';
$n      = 0;
$ok     = static function ( $warunek, $opis ) use ( &$n ) {
	if ( ! $warunek ) {
		throw new RuntimeException( 'FAIL: ' . $opis ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- test w WP-CLI.
	}
	++$n;
};
$wersje = static fn() => array(
	'motyw'   => wp_get_theme( 'zhr-okreg' )->get( 'Version' ),
	'wtyczka' => get_file_data( WP_PLUGIN_DIR . '/zhr-okreg-ustawienia/zhr-okreg-ustawienia.php', array( 'v' => 'Version' ) )['v'],
);
$stan   = static function () {
	$szablon = get_block_template( 'zhr-okreg//page' );
	$blok    = get_post( zhr_okreg_synchronizowany( 'kontakt-skrot', true ) );
	return array(
		'szablon'    => $szablon ? md5( $szablon->content ) . ':' . $szablon->source : '',
		'ustawienia' => md5( wp_json_encode( get_option( ZHR_OKREG_OPCJA ) ) ),
		'wzorzec'    => $blok ? md5( $blok->post_content ) : '',
	);
};

if ( 'przygotuj' === $etap ) {
	if ( ! zhr_okreg_synchronizowany( 'kontakt-skrot', true ) ) {
		zhr_okreg_utworz_strony();
	}
	// Template customization as the site editor saves it (wp_template post assigned to the theme).
	foreach ( get_posts(
		array(
			'post_type'   => 'wp_template',
			'post_status' => 'any',
			'name'        => 'page',
			'numberposts' => -1,
		)
	) as $stary ) {
		wp_delete_post( $stary->ID, true );
	}
	$plik = get_block_template( 'zhr-okreg//page' );
	$tpl  = wp_insert_post(
		array(
			'post_type'    => 'wp_template',
			'post_status'  => 'publish',
			'post_name'    => 'page',
			'post_title'   => 'Strony',
			'post_content' => str_replace( '<!-- wp:template-part {"slug":"footer"', "<!-- wp:paragraph -->\n<p>Dostosowanie okręgu w szablonie</p>\n<!-- /wp:paragraph -->\n<!-- wp:template-part {\"slug\":\"footer\"", $plik->content ),
		)
	);
	wp_set_object_terms( $tpl, 'zhr-okreg', 'wp_theme' );
	$b = get_post( zhr_okreg_synchronizowany( 'kontakt-skrot', true ) );
	wp_update_post(
		array(
			'ID'           => $b->ID,
			'post_content' => str_replace( 'Nie ma tu odpowiedzi?', 'Masz pytanie do okręgu?', $b->post_content ),
		)
	);
	update_option(
		'zhr_okreg_test_aktualizacji',
		array(
			'wersje' => $wersje(),
			'stan'   => $stan(),
		),
		false
	);
	$ok( 'custom' === get_block_template( 'zhr-okreg//page' )->source && str_contains( get_block_template( 'zhr-okreg//page' )->content, 'Dostosowanie okręgu w szablonie' ), 'customized template (source: database)' );
	WP_CLI::success( "Customizations prepared (versions: {$wersje()['motyw']} / {$wersje()['wtyczka']}). OK $n" );
	return;
}
if ( 'sprawdz' !== $etap ) {
	WP_CLI::error( 'Stage: przygotuj | sprawdz' );
}
$przed = get_option( 'zhr_okreg_test_aktualizacji' );
$ok( is_array( $przed ), 'run the „przygotuj” stage first' );
$teraz = $wersje();
$ok( version_compare( $teraz['motyw'], $przed['wersje']['motyw'], '>' ), 'theme updated' );
$ok( version_compare( $teraz['wtyczka'], $przed['wersje']['wtyczka'], '>' ), 'plugin updated' );
foreach ( $stan() as $k => $v ) {
	$ok( $v === $przed['stan'][ $k ], "customization preserved: $k" );
}
$ok( str_contains( (string) get_block_template( 'zhr-okreg//page' )->content, 'Dostosowanie okręgu w szablonie' ), 'template from the editor still used' );
$ok( str_contains( do_blocks( '<!-- wp:pattern {"slug":"zhr-okreg/kontakt-skrot"} /-->' ), 'Masz pytanie do okręgu?' ), 'synced pattern still used' );
$ok( '' !== zhr_okreg_wartosc( 'email' ), 'district settings still read' );
delete_option( 'zhr_okreg_test_aktualizacji' );
WP_CLI::success( "Update {$przed['wersje']['motyw']} → {$teraz['motyw']} preserved the customizations. OK $n" );
