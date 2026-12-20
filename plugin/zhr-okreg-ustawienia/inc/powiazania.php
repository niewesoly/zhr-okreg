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

// Przyciski „Zadzwoń” i „Napisz e-mail” na stronach z kitu sprzed 0.12.0: tekst z numerem i adresem (makiety v3.1), jak
// we wzorcu — bez zmiany treści strony. Przycisk z własnym tekstem albo własnym powiązaniem tekstu zostaje bez zmian.
add_filter(
	'render_block_data',
	static function ( $blok ) {
		$b     = $blok['attrs']['metadata']['bindings'] ?? array();
		$tekst = array(
			'telefon_url' => array( 'Zadzwoń', 'telefon_przycisk' ),
			'email_url'   => array( 'Napisz e-mail', 'email_przycisk' ),
		)[ $b['url']['args']['key'] ?? '' ] ?? null;
		if ( 'core/button' === $blok['blockName'] && $tekst && 'zhr-okreg/ustawienia' === ( $b['url']['source'] ?? '' ) && ! isset( $b['text'] )
			&& wp_strip_all_tags( (string) ( $blok['innerHTML'] ?? '' ) ) === $tekst[0] ) {
			$blok['attrs']['metadata']['bindings']['text'] = array(
				'source' => 'zhr-okreg/ustawienia',
				'args'   => array( 'key' => $tekst[1] ),
			);
		}
		return $blok;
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
			$wartosci[ 'rola_tytul:' . $r['klucz'] ]   = $r['tytul'];
			$wartosci[ 'rola_email:' . $r['klucz'] ]   = $r['email'];
			$wartosci[ 'rola_telefon:' . $r['klucz'] ] = $r['telefon'];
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

/**
 * Kontur regionu dla motywu: zmienna CSS z adresem obrazu (maska ozdoby) i klasa body, gdy kontur jest ustawiony.
 * Bez konturu motyw nie rysuje tej ozdoby.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		$url = zhr_okreg_wartosc( 'kontur_url' );
		if ( '' === $url ) {
			return;
		}
		wp_register_style( 'zhr-okreg-kontur', false, array(), '1' );
		wp_enqueue_style( 'zhr-okreg-kontur' );
		// esc_url_raw usuwa cudzysłów, ukośnik wsteczny i znaki końca linii — adres nie wyjdzie z url("…").
		wp_add_inline_style( 'zhr-okreg-kontur', ':root{--zhr-okreg-kontur:url("' . esc_url_raw( $url ) . '")}' );
	}
);
add_filter(
	'body_class',
	static function ( $klasy ) {
		if ( '' !== zhr_okreg_wartosc( 'kontur_url' ) ) {
			$klasy[] = 'ma-kontur';
		}
		return $klasy;
	}
);

// Edytor (ramka treści): ta sama zmienna z konturem, żeby edytor wyglądał jak strona.
add_action(
	'enqueue_block_assets',
	static function () {
		$url = zhr_okreg_wartosc( 'kontur_url' );
		if ( ! is_admin() || '' === $url ) {
			return;
		}
		wp_register_style( 'zhr-okreg-kontur-edytor', false, array(), '1' );
		wp_enqueue_style( 'zhr-okreg-kontur-edytor' );
		wp_add_inline_style( 'zhr-okreg-kontur-edytor', ':root{--zhr-okreg-kontur:url("' . esc_url_raw( $url ) . '")}' );
	}
);
