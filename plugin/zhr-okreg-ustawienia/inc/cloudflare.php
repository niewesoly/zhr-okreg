<?php
/**
 * Cloudflare Rocket Loader przepisuje `type` skryptów (np. „…-text/javascript”, „…-module”) i ładuje je później:
 * HTML przestaje być poprawny (walidator) i skrypty (menu, Kopiuj, kalendarz) działają z opóźnieniem. Atrybut
 * `data-cfasync="false"` wyłącza Rocket Loader dla danego skryptu. Działa niezależnie od motywu.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

/** Czy dopisywać data-cfasync="false" (ustawienie okręgu; domyślnie tak, także zanim ustawienia zostaną zapisane). */
function zhr_okreg_bez_rocket_loadera() {
	$o = zhr_okreg_ustawienia();
	return ! array_key_exists( 'bez_rocket', $o ) || ! empty( $o['bez_rocket'] );
}

/**
 * Dopisuje atrybut do tablicy atrybutów skryptu (skrypty klasyczne, moduły, importmap, dane JSON, skrypty wstawione).
 *
 * @param array $atrybuty Atrybuty znacznika script.
 * @return array
 */
function zhr_okreg_cfasync( $atrybuty ) {
	if ( is_array( $atrybuty ) && zhr_okreg_bez_rocket_loadera() ) {
		$atrybuty['data-cfasync'] = 'false';
	}
	return $atrybuty;
}
add_filter( 'wp_script_attributes', 'zhr_okreg_cfasync' );
add_filter( 'wp_inline_script_attributes', 'zhr_okreg_cfasync' );

// Zapas dla znaczników składanych tekstowo (starsze ścieżki i wtyczki, które filtrują script_loader_tag).
add_filter(
	'script_loader_tag',
	static function ( $tag ) {
		if ( ! zhr_okreg_bez_rocket_loadera() ) {
			return $tag;
		}
		return preg_replace( '/<script(?![^>]*\bdata-cfasync=)/i', '<script data-cfasync="false"', (string) $tag );
	}
);

/**
 * Cloudflare „Email Address Obfuscation” podmienia adresy e-mail i odnośniki mailto na stronę Cloudflare, która działa
 * tylko z JavaScriptem (bez JS odnośnik nie otwiera poczty, a adres pokazuje się jako „[email protected]”). Znaczniki
 * <!--email_off--> … <!--/email_off--> wyłączają to dla fragmentu, bez dostępu do panelu Cloudflare. Otaczamy nimi
 * każdy blok z adresem; blok, który ma już znaczniki (np. wewnętrzny albo lista jednostek), zostaje bez zmian, więc
 * pary nigdy się nie zagnieżdżają (zagnieżdżona para kończyłaby wyłączenie za wcześnie).
 *
 * @param string $html HTML bloku.
 * @return string
 */
function zhr_okreg_bez_ukrywania_email( $html ) {
	$html = (string) $html;
	if ( str_contains( $html, '<!--email_off-->' ) || ! preg_match( '/mailto:|[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}/', $html ) ) {
		return $html;
	}
	return '<!--email_off-->' . $html . '<!--/email_off-->';
}
add_filter( 'render_block', 'zhr_okreg_bez_ukrywania_email', 100 );
