<?php
/**
 * Block binding source „zhr-okreg/ustawienia”, hiding empty bindings, values in the editor.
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

// The social link (dynamic block) can also take its URL from the settings.
add_filter(
	'block_bindings_supported_attributes_core/social-link',
	static function ( $attrs ) {
		$attrs[] = 'url';
		return $attrs;
	}
);

// „Zadzwoń” and „Napisz e-mail” buttons on starter-kit pages from before 0.12.0: text with the number and address (mockups v3.1), as
// in the pattern, without changing the page content. A button with its own text or its own text binding stays unchanged.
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
 * Hides a block whose binding to the district settings is empty (instead of an empty paragraph or a „tel:” link).
 * A logged-in administrator sees a short hint in its place.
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

// Editor: real values instead of the source label + list of fields available for binding.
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
 * Region outline for the theme: a CSS variable with the image URL (decoration mask) and a body class, when the outline is set.
 * Without an outline the theme does not draw this decoration.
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
		// esc_url_raw removes quotes, backslashes and line breaks, so the URL cannot escape url("…").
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

// Editor (content iframe): the same outline variable, so the editor looks like the site.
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
