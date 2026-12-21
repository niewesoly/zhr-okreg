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
$stage    = $args[0] ?? '';
$n        = 0;
$ok       = static function ( $condition, $description ) use ( &$n ) {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $description ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- test w WP-CLI.
	}
	++$n;
};
$versions = static fn() => array(
	'motyw'   => wp_get_theme( 'zhr-okreg' )->get( 'Version' ),
	'wtyczka' => get_file_data( WP_PLUGIN_DIR . '/zhr-okreg-ustawienia/zhr-okreg-ustawienia.php', array( 'v' => 'Version' ) )['v'],
);
$state    = static function () {
	$template   = get_block_template( 'zhr-okreg//page' );
	$block_item = get_post( zhr_okreg_synced_pattern( 'kontakt-skrot', true ) );
	return array(
		'szablon'    => $template ? md5( $template->content ) . ':' . $template->source : '',
		'ustawienia' => md5( wp_json_encode( get_option( ZHR_OKREG_OPTION ) ) ),
		'wzorzec'    => $block_item ? md5( $block_item->post_content ) : '',
	);
};

if ( 'przygotuj' === $stage ) {
	if ( ! zhr_okreg_synced_pattern( 'kontakt-skrot', true ) ) {
		zhr_okreg_create_pages();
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
	$file = get_block_template( 'zhr-okreg//page' );
	$tpl  = wp_insert_post(
		array(
			'post_type'    => 'wp_template',
			'post_status'  => 'publish',
			'post_name'    => 'page',
			'post_title'   => 'Strony',
			'post_content' => str_replace( '<!-- wp:template-part {"slug":"footer"', "<!-- wp:paragraph -->\n<p>Dostosowanie okręgu w szablonie</p>\n<!-- /wp:paragraph -->\n<!-- wp:template-part {\"slug\":\"footer\"", $file->content ),
		)
	);
	wp_set_object_terms( $tpl, 'zhr-okreg', 'wp_theme' );
	$b = get_post( zhr_okreg_synced_pattern( 'kontakt-skrot', true ) );
	wp_update_post(
		array(
			'ID'           => $b->ID,
			'post_content' => str_replace( 'Nie ma tu odpowiedzi?', 'Masz pytanie do okręgu?', $b->post_content ),
		)
	);
	update_option(
		'zhr_okreg_test_aktualizacji',
		array(
			'wersje' => $versions(),
			'stan'   => $state(),
		),
		false
	);
	$ok( 'custom' === get_block_template( 'zhr-okreg//page' )->source && str_contains( get_block_template( 'zhr-okreg//page' )->content, 'Dostosowanie okręgu w szablonie' ), 'customized template (source: database)' );
	WP_CLI::success( "Customizations prepared (versions: {$versions()['motyw']} / {$versions()['wtyczka']}). OK $n" );
	return;
}
if ( 'sprawdz' !== $stage ) {
	WP_CLI::error( 'Stage: przygotuj | sprawdz' );
}
$before = get_option( 'zhr_okreg_test_aktualizacji' );
$ok( is_array( $before ), 'run the „przygotuj” stage first' );
$now = $versions();
$ok( version_compare( $now['motyw'], $before['wersje']['motyw'], '>' ), 'theme updated' );
$ok( version_compare( $now['wtyczka'], $before['wersje']['wtyczka'], '>' ), 'plugin updated' );
foreach ( $state() as $k => $v ) {
	$ok( $v === $before['stan'][ $k ], "customization preserved: $k" );
}
$ok( str_contains( (string) get_block_template( 'zhr-okreg//page' )->content, 'Dostosowanie okręgu w szablonie' ), 'template from the editor still used' );
$ok( str_contains( do_blocks( '<!-- wp:pattern {"slug":"zhr-okreg/kontakt-skrot"} /-->' ), 'Masz pytanie do okręgu?' ), 'synced pattern still used' );
$ok( '' !== zhr_okreg_value( 'email' ), 'district settings still read' );
delete_option( 'zhr_okreg_test_aktualizacji' );
WP_CLI::success( "Update {$before['wersje']['motyw']} → {$now['motyw']} preserved the customizations. OK $n" );
