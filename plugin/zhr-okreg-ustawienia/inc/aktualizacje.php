<?php
/**
 * Theme and plugin updates from a JSON manifest in GitHub Releases, via the „Update URI” header.
 * Manifest URL: the ZHR_OKREG_MANIFEST constant in wp-config.php (takes precedence; empty = no checking) or the default below.
 *
 * Manifest: {"wersja":"0.9.1","wymaga_wp":"7.2","testowano_wp":"7.2","wymaga_php":"8.3","notka":"https://…",
 *            "motyw":{"paczka":"https://…/zhr-okreg-0.9.1.zip"},"wtyczka":{"paczka":"https://…/zhr-okreg-ustawienia-0.9.1.zip"}}
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

// Latest release manifest: GitHub redirects „latest/download” to the file from the latest release (wp_safe_remote_get
// follows redirects). Before the first release 404 = no update, no messages.
const ZHR_OKREG_MANIFEST_DOMYSLNY = 'https://github.com/niewesoly/zhr-okreg/releases/latest/download/manifest.json';
const ZHR_OKREG_MANIFEST_DEFAULT  = ZHR_OKREG_MANIFEST_DOMYSLNY;

/**
 * Release manifest (cache 1 h — like the core check on the Wtyczki/Aktualizacje screens; network error = no update, no warnings for visitors).
 *
 * @return array|null
 */
function zhr_okreg_manifest() {
	$url = defined( 'ZHR_OKREG_MANIFEST' ) ? (string) ZHR_OKREG_MANIFEST : ZHR_OKREG_MANIFEST_DEFAULT;
	if ( '' === $url ) {
		return null;
	}
	$m = get_site_transient( 'zhr_okreg_manifest' );
	if ( is_array( $m ) ) {
		return $m;
	}
	$response = wp_safe_remote_get( $url, array( 'timeout' => 5 ) );
	$m        = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) || ! is_array( $m ) || empty( $m['wersja'] ) ) {
		return null;
	}
	set_site_transient( 'zhr_okreg_manifest', $m, HOUR_IN_SECONDS );
	return $m;
}

/**
 * „Sprawdź ponownie” (Kokpit → Aktualizacje, update-core.php?force-check=1): deletes the manifest cache before the core
 * checks for updates (wp_update_plugins/themes on the same action with priority 10), so a new release shows up immediately.
 */
function zhr_okreg_manifest_force_check() {
	if ( ! empty( $_GET['force-check'] ) && ( current_user_can( 'update_plugins' ) || current_user_can( 'update_themes' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- rdzeń też nie sprawdza nonce dla force-check; tylko odświeżenie cache.
		delete_site_transient( 'zhr_okreg_manifest' );
	}
}
add_action( 'load-update-core.php', 'zhr_okreg_manifest_wymus', 9 );

/**
 * Update data for WordPress when the manifest has a newer version.
 *
 * @param string $kind    'motyw' or 'wtyczka'.
 * @param string $installed  Installed version.
 * @param string $slug      Theme slug (directory) or plugin file.
 * @return array|false
 */
function zhr_okreg_update_data( $kind, $installed, $slug ) {
	$m = zhr_okreg_manifest();
	if ( ! $m || empty( $m[ $kind ]['paczka'] ) || ! version_compare( (string) $m['wersja'], (string) $installed, '>' ) ) {
		return false;
	}
	return array(
		'id'           => $slug,
		'slug'         => $slug,
		'theme'        => $slug,
		'version'      => (string) $m['wersja'],
		'new_version'  => (string) $m['wersja'],
		'url'          => (string) ( $m['notka'] ?? '' ),
		'package'      => (string) $m[ $kind ]['paczka'],
		'requires'     => (string) ( $m['wymaga_wp'] ?? '' ),
		// Without „tested” WordPress shows „Zgodność z WordPressem: Nie sprawdzono” (older manifests: wymaga_wp).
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
			static fn( $update, $data, $file ) => zhr_okreg_update_data( 'wtyczka', (string) ( $data['Version'] ?? '' ), $file ),
			10,
			3
		);
		add_filter(
			"update_themes_{$host}",
			static fn( $update, $data, $slug ) => zhr_okreg_update_data( 'motyw', (string) ( $data['Version'] ?? '' ), $slug ),
			10,
			3
		);
	}
);
