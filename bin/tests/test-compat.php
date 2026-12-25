<?php
/**
 * Compatibility test for the T449 renames (wp eval-file). Independent of the rename maps: the old public
 * names, values and hook priorities below come from the 0.12.9 release zips, and the expected results in
 * data/compat-0.12.9.json were recorded on 0.12.9. Old names are used only as strings on purpose.
 * Result: „OK n” or an exception with a description.
 *
 * @package zhr-okreg-ustawienia
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}
$n  = 0;
$ok = static function ( $condition, $label ) use ( &$n ) {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $label ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- WP-CLI test.
	}
	++$n;
};

// Every public function of 0.12.9 still exists under its old name.
foreach (
	array(
		'zhr_okreg_aktualizacja',
		'zhr_okreg_arkusz_blad',
		'zhr_okreg_arkusz_csv_url',
		'zhr_okreg_arkusz_dane',
		'zhr_okreg_arkusz_odswiez',
		'zhr_okreg_arkusz_tabela',
		'zhr_okreg_bez_rocket_loadera',
		'zhr_okreg_bez_ukrywania_email',
		'zhr_okreg_blad_zapisu',
		'zhr_okreg_brak_danych',
		'zhr_okreg_cfasync',
		'zhr_okreg_csv_wiersze',
		'zhr_okreg_ekran',
		'zhr_okreg_funkcje',
		'zhr_okreg_google_blad',
		'zhr_okreg_granice',
		'zhr_okreg_jednostki_lista',
		'zhr_okreg_jednostki_okregu',
		'zhr_okreg_jest_wtyczka_seo',
		'zhr_okreg_kalendarz_embed',
		'zhr_okreg_kalendarz_ical',
		'zhr_okreg_karta_mapuj',
		'zhr_okreg_karty',
		'zhr_okreg_karty_pobierz',
		'zhr_okreg_karty_wyczysc',
		'zhr_okreg_karty_zapisane',
		'zhr_okreg_kit',
		'zhr_okreg_kit_synchronizowane',
		'zhr_okreg_klucze',
		'zhr_okreg_linki_jednostki',
		'zhr_okreg_luki',
		'zhr_okreg_manifest',
		'zhr_okreg_manifest_wymus',
		'zhr_okreg_naglowki_h2',
		'zhr_okreg_numery',
		'zhr_okreg_oczysc',
		'zhr_okreg_odmiana',
		'zhr_okreg_okruszki_podmien',
		'zhr_okreg_organizacja',
		'zhr_okreg_podpowiedz',
		'zhr_okreg_pokaz_email',
		'zhr_okreg_pola',
		'zhr_okreg_pola_obrazy',
		'zhr_okreg_pola_tak_nie',
		'zhr_okreg_pole',
		'zhr_okreg_przewijana',
		'zhr_okreg_przykladowa_tresc',
		'zhr_okreg_punkt_w_pierscieniach',
		'zhr_okreg_rodzic_okruszkow',
		'zhr_okreg_role',
		'zhr_okreg_sekcja',
		'zhr_okreg_spis_blad',
		'zhr_okreg_spis_dane',
		'zhr_okreg_spis_mapuj',
		'zhr_okreg_spis_odswiez',
		'zhr_okreg_spis_pobierz',
		'zhr_okreg_spis_sekcja',
		'zhr_okreg_spis_zaplanuj',
		'zhr_okreg_stan_strony',
		'zhr_okreg_strona_okregu',
		'zhr_okreg_strony_linkowane',
		'zhr_okreg_strony_obowiazkowe',
		'zhr_okreg_synchronizowany',
		'zhr_okreg_tel',
		'zhr_okreg_tel_linki',
		'zhr_okreg_tresc_wzorca',
		'zhr_okreg_typ_jednostki',
		'zhr_okreg_typy_jednostek',
		'zhr_okreg_ustawienia',
		'zhr_okreg_utworz_strony',
		'zhr_okreg_wartosc',
		'zhr_okreg_wojewodztwa',
		'zhr_okreg_wojewodztwa_punktu',
		'zhr_okreg_wybrane_wojewodztwa',
	) as $old_function
) {
	$ok( function_exists( $old_function ), "old function exists: $old_function" );
}

// Old constants keep their 0.12.9 values.
$old_constants = array(
	'ZHR_OKREG_OPCJA'             => 'zhr_okreg_ustawienia',
	'ZHR_OKREG_KRS_ZHR'           => '0000057720',
	'ZHR_OKREG_MANIFEST_DOMYSLNY' => 'https://github.com/niewesoly/zhr-okreg/releases/latest/download/manifest.json',
	'ZHR_OKREG_ARKUSZ_KOPIA'      => 7 * DAY_IN_SECONDS,
	'ZHR_OKREG_ROLE_WIERSZE'      => 10,
	'ZHR_OKREG_SPIS_URL'          => 'https://spis-jednostek.zhr.pl/api/index.php/scoutGroup',
	'ZHR_OKREG_SPIS_STRONA'       => 'https://spis-jednostek.zhr.pl/druzyna/',
	'ZHR_OKREG_SPIS_KOPIA'        => 30 * DAY_IN_SECONDS,
	'ZHR_OKREG_SPIS_CRON'         => 'zhr_okreg_spis_sync',
	'ZHR_OKREG_KARTY_CRON'        => 'zhr_okreg_karty_sync',
	'ZHR_OKREG_KARTY_WIEK'        => 20 * HOUR_IN_SECONDS,
	'ZHR_OKREG_KARTY_PRZEBIEG'    => 20,
	'ZHR_OKREG_RODZIC_OKRUSZKOW'  => '_zhr_okreg_rodzic_okruszkow',
);
foreach ( $old_constants as $old_constant => $value ) {
	$ok( defined( $old_constant ) && constant( $old_constant ) === $value, "old constant keeps its value: $old_constant" );
}

// Hooks stay registered under the old callback names, with the 0.12.9 priorities (sites may remove_action them).
foreach (
	array(
		array( 'load-update-core.php', 'zhr_okreg_manifest_wymus', 9 ),
		array( 'wp_script_attributes', 'zhr_okreg_cfasync', 10 ),
		array( 'wp_inline_script_attributes', 'zhr_okreg_cfasync', 10 ),
		array( 'render_block', 'zhr_okreg_bez_ukrywania_email', 100 ),
		array( 'zhr_okreg_spis_sync', 'zhr_okreg_spis_pobierz', 10 ),
		array( 'zhr_okreg_karty_sync', 'zhr_okreg_karty_pobierz', 10 ),
		array( 'the_content', 'zhr_okreg_luki', 20 ),
	) as [ $hook, $callback, $priority ]
) {
	$ok( has_filter( $hook, $callback ) === $priority, "hook $hook keeps callback $callback at $priority" );
}
// register_setting runs on admin_init; call only the plugin's own admin_init closure from inc/settings-screen.php.
foreach ( $GLOBALS['wp_filter']['admin_init']->callbacks as $callbacks ) {
	foreach ( $callbacks as $callback ) {
		if ( $callback['function'] instanceof Closure && str_ends_with( ( new ReflectionFunction( $callback['function'] ) )->getFileName(), '/inc/settings-screen.php' ) ) {
			( $callback['function'] )();
		}
	}
}
$ok( 'zhr_okreg_oczysc' === ( get_registered_settings()['zhr_okreg_ustawienia']['sanitize_callback'] ?? null ), 'setting keeps the old sanitize callback name' );

// Old names return what 0.12.9 returned (golden results recorded on 0.12.9). Since 0.13.1 (T449 phase C) the markup
// carries an English class right after each old one; only those additions are removed before comparing.
$added_classes = array(
	'zo-przewijana zo-scrollable' => 'zo-przewijana',
	'zo-tabela zo-table'          => 'zo-tabela',
	'zo-luka zo-placeholder'      => 'zo-luka',
);
wp_set_current_user( 0 );
foreach ( json_decode( (string) file_get_contents( __DIR__ . '/data/compat-0.12.9.json' ), true ) as [ $old_function, $args, $expected ] ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local test file.
	$result = call_user_func_array( $old_function, $args );
	if ( is_string( $result ) ) {
		$result = strtr( $result, $added_classes );
	}
	$ok( $result === $expected, "same result as 0.12.9: $old_function" );
}

// The theme's script handles are public names (a site may dequeue them), so they do not follow the file names.
do_action( 'wp_enqueue_scripts' );
foreach ( array( 'zhr-okreg-kopiuj', 'zhr-okreg-naglowek' ) as $handle ) {
	$script = wp_scripts()->query( $handle, 'enqueued' ) ? wp_scripts()->registered[ $handle ] : null;
	$ok( $script && is_file( get_theme_file_path( strstr( (string) $script->src, 'assets/js/' ) ) ), "script handle $handle kept, its file exists" );
}

WP_CLI::success( "OK $n" );
