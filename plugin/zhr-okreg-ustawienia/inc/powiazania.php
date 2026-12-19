<?php
/**
 * Źródło powiązań bloków „zhr-okreg/ustawienia”, ukrywanie pustych powiązań, wartości w edytorze.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_block_bindings_source(
			'zhr-okreg/ustawienia',
			array(
				'label'              => 'Ustawienia okręgu',
				'get_value_callback' => static function ( array $args ) {
					return zhr_okreg_wartosc( (string) ( $args['key'] ?? '' ), $args );
				},
			)
		);
	}
);

// Link społecznościowy (blok dynamiczny) też może brać adres z ustawień.
add_filter(
	'block_bindings_supported_attributes_core/social-link',
	static function ( $attrs ) {
		$attrs[] = 'url';
		return $attrs;
	}
);

/**
 * Ukrywa blok, którego powiązanie z ustawieniami okręgu jest puste (zamiast pustego akapitu albo linku „tel:”).
 * Zalogowany administrator widzi w tym miejscu krótką podpowiedź.
 */
add_filter(
	'render_block',
	static function ( $html, $block ) {
		$bindings = $block['attrs']['metadata']['bindings'] ?? array();
		if ( ! $bindings ) {
			return $html;
		}
		foreach ( $bindings as $b ) {
			if ( 'zhr-okreg/ustawienia' !== ( $b['source'] ?? '' ) ) {
				continue;
			}
			if ( '' === zhr_okreg_wartosc( (string) ( $b['args']['key'] ?? '' ), (array) ( $b['args'] ?? array() ) ) ) {
				if ( current_user_can( 'manage_options' ) ) {
					return '<p class="zhr-okreg-brak"><a href="' . esc_url( admin_url( 'options-general.php?page=zhr-okreg' ) ) . '">Uzupełnij w Ustawieniach okręgu</a></p>';
				}
				return '';
			}
		}
		return $html;
	},
	10,
	2
);

// Edytor: prawdziwe wartości zamiast etykiety źródła + lista pól do powiązania.
add_action(
	'enqueue_block_editor_assets',
	static function () {
		$wartosci = array();
		foreach ( array_keys( zhr_okreg_klucze() ) as $k ) {
			$wartosci[ $k ] = wp_strip_all_tags( zhr_okreg_wartosc( $k ) );
		}
		foreach ( zhr_okreg_role() as $r ) {
			$wartosci[ 'rola_tytul:' . $r['klucz'] ] = $r['tytul'];
			$wartosci[ 'rola_email:' . $r['klucz'] ] = $r['email'];
		}
		$plik = plugin_dir_path( __DIR__ ) . 'assets/edytor.js';
		wp_enqueue_script( 'zhr-okreg-edytor', plugins_url( 'assets/edytor.js', __DIR__ ), array( 'wp-blocks' ), (string) filemtime( $plik ), true );
		wp_add_inline_script(
			'zhr-okreg-edytor',
			'window.zhrOkreg = ' . wp_json_encode(
				array(
					'wartosci' => $wartosci,
					'klucze'   => zhr_okreg_klucze(),
				)
			) . ';',
			'before'
		);
	}
);
