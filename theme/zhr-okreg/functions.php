<?php
/**
 * ZHR Okręg — motyw blokowy. PHP tylko ładuje style; wygląd w theme.json i CSS, dane okręgu we wtyczce ustawień.
 *
 * @package zhr-okreg
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		add_editor_style( 'assets/css/theme.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$rel = 'assets/css/theme.css';
		wp_enqueue_style( 'zhr-okreg', get_theme_file_uri( $rel ), array(), (string) filemtime( get_theme_file_path( $rel ) ) );
	}
);

// Motyw bierze dane okręgu z wtyczki „ZHR Okręg – ustawienia”; bez niej w stopce zostaną puste miejsca.
add_action(
	'admin_notices',
	function () {
		if ( function_exists( 'zhr_okreg_wartosc' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Motyw „ZHR Okręg” wymaga wtyczki „ZHR Okręg – ustawienia” (dane okręgu: adres, kontakty, KRS). Zainstaluj ją i włącz.', 'zhr-okreg' ) . '</p></div>';
	}
);
