<?php
/**
 * Aktualizacje motywu i wtyczki z manifestu JSON w GitHub Releases, przez nagłówek „Update URI”.
 * Adres manifestu: stała ZHR_OKREG_MANIFEST w wp-config.php (pierwszeństwo; pusta = bez sprawdzania) albo domyślny poniżej.
 *
 * Manifest: {"wersja":"0.9.1","wymaga_wp":"7.2","testowano_wp":"7.2","wymaga_php":"8.3","notka":"https://…",
 *            "motyw":{"paczka":"https://…/zhr-okreg-0.9.1.zip"},"wtyczka":{"paczka":"https://…/zhr-okreg-ustawienia-0.9.1.zip"}}
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

// Manifest najnowszego wydania: GitHub przekierowuje „latest/download” na plik z ostatniego wydania (wp_safe_remote_get
// idzie za przekierowaniami). Przed pierwszym wydaniem 404 = brak aktualizacji, bez komunikatów.
const ZHR_OKREG_MANIFEST_DOMYSLNY = 'https://github.com/niewesoly/zhr-okreg/releases/latest/download/manifest.json';

/**
 * Manifest wydania (cache 1 h — jak sprawdzanie rdzenia na ekranach Wtyczki/Aktualizacje; błąd sieci = brak aktualizacji, bez ostrzeżeń dla odwiedzających).
 *
 * @return array|null
 */
function zhr_okreg_manifest() {
	$url = defined( 'ZHR_OKREG_MANIFEST' ) ? (string) ZHR_OKREG_MANIFEST : ZHR_OKREG_MANIFEST_DOMYSLNY;
	if ( '' === $url ) {
		return null;
	}
	$m = get_site_transient( 'zhr_okreg_manifest' );
	if ( is_array( $m ) ) {
		return $m;
	}
	$odp = wp_safe_remote_get( $url, array( 'timeout' => 5 ) );
	$m   = json_decode( (string) wp_remote_retrieve_body( $odp ), true );
	if ( is_wp_error( $odp ) || 200 !== wp_remote_retrieve_response_code( $odp ) || ! is_array( $m ) || empty( $m['wersja'] ) ) {
		return null;
	}
	set_site_transient( 'zhr_okreg_manifest', $m, HOUR_IN_SECONDS );
	return $m;
}

/**
 * „Sprawdź ponownie” (Kokpit → Aktualizacje, update-core.php?force-check=1): usuwa cache manifestu przed sprawdzeniem
 * aktualizacji przez rdzeń (wp_update_plugins/themes na tej samej akcji z priorytetem 10), więc nowe wydanie widać od razu.
 */
function zhr_okreg_manifest_wymus() {
	if ( ! empty( $_GET['force-check'] ) && ( current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- rdzeń też nie sprawdza nonce dla force-check; tylko odświeżenie cache.
		delete_site_transient( 'zhr_okreg_manifest' );
	}
}
add_action( 'load-update-core.php', 'zhr_okreg_manifest_wymus', 9 );

/**
 * Dane aktualizacji dla WordPressa, gdy manifest ma nowszą wersję.
 *
 * @param string $rodzaj    'motyw' albo 'wtyczka'.
 * @param string $zainstal  Wersja zainstalowana.
 * @param string $slug      Slug (katalog) motywu albo plik wtyczki.
 * @return array|false
 */
function zhr_okreg_aktualizacja( $rodzaj, $zainstal, $slug ) {
	$m = zhr_okreg_manifest();
	if ( ! $m || empty( $m[ $rodzaj ]['paczka'] ) || ! version_compare( (string) $m['wersja'], (string) $zainstal, '>' ) ) {
		return false;
	}
	return array(
		'id'           => $slug,
		'slug'         => $slug,
		'theme'        => $slug,
		'version'      => (string) $m['wersja'],
		'new_version'  => (string) $m['wersja'],
		'url'          => (string) ( $m['notka'] ?? '' ),
		'package'      => (string) $m[ $rodzaj ]['paczka'],
		'requires'     => (string) ( $m['wymaga_wp'] ?? '' ),
		// Bez „tested” WordPress pokazuje „Zgodność z WordPressem: Nie sprawdzono” (starsze manifesty: wymaga_wp).
		'tested'       => (string) ( $m['testowano_wp'] ?? $m['wymaga_wp'] ?? '' ),
		'requires_php' => (string) ( $m['wymaga_php'] ?? '' ),
	);
}

add_action(
	'init',
	static function () {
		$host = wp_parse_url( (string) get_file_data( dirname( __DIR__ ) . '/zhr-okreg-ustawienia.php', array( 'u' => 'Update URI' ) )['u'], PHP_URL_HOST );
		if ( ! $host ) {
			return;
		}
		add_filter(
			"update_plugins_{$host}",
			static fn( $update, $dane, $plik ) => zhr_okreg_aktualizacja( 'wtyczka', (string) ( $dane['Version'] ?? '' ), $plik ),
			10,
			3
		);
		add_filter(
			"update_themes_{$host}",
			static fn( $update, $dane, $slug ) => zhr_okreg_aktualizacja( 'motyw', (string) ( $dane['Version'] ?? '' ), $slug ),
			10,
			3
		);
	}
);
