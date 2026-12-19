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
