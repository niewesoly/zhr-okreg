<?php
/**
 * Cloudflare Rocket Loader rewrites the script `type` (e.g. „…-text/javascript”, „…-module”) and loads them later:
 * the HTML stops being valid (validator) and scripts (menu, Kopiuj, calendar) run with a delay. The attribute
 * `data-cfasync="false"` disables Rocket Loader for that script. Works independently of the theme.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

/** Whether to add data-cfasync="false" (district setting; on by default, also before the settings are saved). */
function zhr_okreg_skip_rocket_loader() {
	$o = zhr_okreg_settings();
	return ! array_key_exists( 'bez_rocket', $o ) || ! empty( $o['bez_rocket'] );
}

/**
 * Adds the attribute to the script attribute array (classic scripts, modules, importmap, JSON data, inline scripts).
 *
 * @param array $script_attributes Script tag attributes.
 * @return array
 */
function zhr_okreg_cfasync( $script_attributes ) {
	if ( is_array( $script_attributes ) && zhr_okreg_skip_rocket_loader() ) {
		$script_attributes['data-cfasync'] = 'false';
	}
	return $script_attributes;
}
add_filter( 'wp_script_attributes', 'zhr_okreg_cfasync' );
add_filter( 'wp_inline_script_attributes', 'zhr_okreg_cfasync' );

// Fallback for tags built as text (older code paths and plugins that filter script_loader_tag).
add_filter(
	'script_loader_tag',
	static function ( $tag ) {
		if ( ! zhr_okreg_skip_rocket_loader() ) {
			return $tag;
		}
		return preg_replace( '/<script(?![^>]*\bdata-cfasync=)/i', '<script data-cfasync="false"', (string) $tag );
	}
);

/**
 * Cloudflare „Email Address Obfuscation” replaces e-mail addresses and mailto links with a Cloudflare page that works
 * only with JavaScript (without JS the link does not open mail, and the address shows as „[email protected]”). The markers
 * <!--email_off--> … <!--/email_off--> disable it for a fragment, without access to the Cloudflare dashboard. We wrap
 * every block with an address in them; a block that already has the markers (e.g. an inner one or the unit list) stays unchanged, so
 * the pairs never nest (a nested pair would end the exclusion too early).
 *
 * @param string $html Block HTML.
 * @return string
 */
function zhr_okreg_no_email_obfuscation( $html ) {
	$html = (string) $html;
	if ( str_contains( $html, '<!--email_off-->' ) || ! preg_match( '/mailto:|[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}/', $html ) ) {
		return $html;
	}
	return '<!--email_off-->' . $html . '<!--/email_off-->';
}
add_filter( 'render_block', 'zhr_okreg_bez_ukrywania_email', 100 );
