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
		$js = 'assets/js/kopiuj.js';
		wp_enqueue_script(
			'zhr-okreg-kopiuj',
			get_theme_file_uri( $js ),
			array(),
			(string) filemtime( get_theme_file_path( $js ) ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);

// Kategoria wzorców, warianty stylu (pasy sekcji, przycisk na ciemnym tle), zajawka stron (lead w nagłówku, opis karty).
add_action(
	'init',
	function () {
		register_block_pattern_category( 'zhr-okreg', array( 'label' => __( 'ZHR Okręg', 'zhr-okreg' ) ) );
		register_block_pattern_category( 'zhr-okreg-strony', array( 'label' => __( 'ZHR Okręg – strony startowe', 'zhr-okreg' ) ) );
		register_block_style(
			'core/group',
			array(
				'name'  => 'pas-oliwka',
				'label' => __( 'Pas oliwkowy', 'zhr-okreg' ),
			)
		);
		register_block_style(
			'core/group',
			array(
				'name'  => 'pas-jasny',
				'label' => __( 'Pas jasny', 'zhr-okreg' ),
			)
		);
		register_block_style(
			'core/button',
			array(
				'name'  => 'na-ciemnym',
				'label' => __( 'Na ciemnym tle', 'zhr-okreg' ),
			)
		);
		register_block_style(
			'core/list',
			array(
				'name'  => 'kroki',
				'label' => __( 'Kroki (numerowane)', 'zhr-okreg' ),
			)
		);
		add_post_type_support( 'page', 'excerpt' );
	}
);

// Lead w nagłówku podstrony to tylko zajawka wpisana ręcznie — bez automatycznego wycinka z treści.
add_filter(
	'render_block_core/post-excerpt',
	function ( $html, $block ) {
		$klasa = (string) ( $block['attrs']['className'] ?? '' );
		return ( str_contains( $klasa, 'zo-lead' ) && ! has_excerpt() ) ? '' : $html;
	},
	10,
	2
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

// Wydajność: tylko pierwszy obraz treści (zdjęcie powitania) bez leniwego ładowania; reszta ładuje się przy przewinięciu.
add_filter( 'wp_omit_loading_attr_threshold', fn() => 1 );

// Wydajność: czcionki nad zgięciem (nagłówki 700, treść 400; łacińskie i polskie znaki) pobierane od razu — bez przeskoku tekstu.
add_action(
	'wp_head',
	function () {
		foreach ( array( 'poppins-latin-700-normal', 'poppins-latin-ext-700-normal', 'arimo-latin-400-normal', 'arimo-latin-ext-400-normal' ) as $f ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( "assets/fonts/$f.woff2" ) ) );
		}
	},
	1
);

// Szerokie tabele ze starej treści (klasyczny edytor, „Własny HTML”) nie poszerzają strony na telefonie: przewijanie
// w kontenerze z nazwą i fokusem z klawiatury (WCAG 1.4.10; axe scrollable-region-focusable). Tabele bloku „Tabela” mają
// własny układ (CSS motywu) i tu nie trafiają.
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( ! in_array( $block['blockName'], array( null, 'core/freeform', 'core/html' ), true ) || ! str_contains( (string) $html, '<table' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'#<table\b.*?</table>#is',
			function ( $m ) {
				$podpis = preg_match( '#<caption[^>]*>(.*?)</caption>#is', $m[0], $c ) ? trim( wp_strip_all_tags( $c[1] ) ) : '';
				/* translators: %s: podpis tabeli albo słowo „Tabela”. */
				$etykieta = sprintf( __( '%s (przewiń w poziomie, jeśli się nie mieści)', 'zhr-okreg' ), '' !== $podpis ? $podpis : __( 'Tabela', 'zhr-okreg' ) );
				return '<div class="zo-przewijana" role="region" tabindex="0" aria-label="' . esc_attr( $etykieta ) . '">' . $m[0] . '</div>';
			},
			$html
		);
	},
	10,
	2
);

// Okruszki: pierwsza pozycja po polsku także bez paczki tłumaczeń rdzenia (rdzeń daje wtedy „Home”).
add_filter(
	'block_core_breadcrumbs_items',
	function ( $items ) {
		if ( isset( $items[0]['label'] ) && 'Home' === $items[0]['label'] ) {
			$items[0]['label'] = __( 'Strona główna', 'zhr-okreg' );
		}
		return $items;
	}
);

// Tabele bloku „Tabela” z 3+ kolumnami: na telefonie wiersze jako karty (jak tabele wtyczki). Komórki dostają etykietę
// kolumny z nagłówka (data-label), tabela — klasę zo-tabela; bez nagłówka tabeli zostaje zwykła tabela.
add_filter(
	'render_block_core/table',
	function ( $html ) {
		if ( ! preg_match( '#<thead>(.*?)</thead>#is', $html, $h ) || preg_match_all( '#<th\b[^>]*>(.*?)</th>#is', $h[1], $th ) < 3 ) {
			return $html;
		}
		$etykiety = array_map( fn( $x ) => trim( wp_strip_all_tags( $x ) ), $th[1] );
		$html     = preg_replace_callback(
			'#<tbody>(.*?)</tbody>#is',
			fn( $b ) => '<tbody>' . preg_replace_callback(
				'#<tr>(.*?)</tr>#is',
				function ( $r ) use ( $etykiety ) {
					$i = 0;
					return '<tr>' . preg_replace_callback(
						'#<(th|td)\b#i',
						function ( $c ) use ( &$i, $etykiety ) {
							$e = $etykiety[ $i++ ] ?? '';
							return ( 'td' === strtolower( $c[1] ) && '' !== $e ) ? '<td data-label="' . esc_attr( $e ) . '"' : $c[0];
						},
						$r[1]
					) . '</tr>';
				},
				$b[1]
			) . '</tbody>',
			$html
		);
		return preg_replace( '#<table\b(?: class="([^"]*)")?#', '<table class="$1 zo-tabela"', $html, 1 );
	}
);

/**
 * Luki w treści — „[DO UZUPEŁNIENIA…]”, „[DO POTWIERDZENIA…]”, „[DO WYBORU…]” — widoczne jak w makietach: <mark class="zo-luka">.
 * Tylko w tekście (wp_html_split: znaczniki i komentarze osobno), więc atrybuty i adresy linków zostają bez zmian;
 * pomija tekst w script/style/textarea/title/option/svg i w istniejącym <mark>.
 *
 * @param string $html HTML treści.
 * @return string
 */
function zhr_okreg_luki( $html ) {
	if ( ! str_contains( (string) $html, '[DO ' ) ) {
		return $html;
	}
	$pomin  = '';
	$czesci = wp_html_split( $html );
	foreach ( $czesci as $i => $c ) {
		if ( '<' === ( $c[0] ?? '' ) ) {
			if ( preg_match( '#^<(/?)(script|style|textarea|title|option|svg|mark)\b#i', $c, $m ) && ( '' === $pomin || strtolower( $m[2] ) === $pomin ) ) {
				$pomin = '/' === $m[1] || str_ends_with( $c, '/>' ) ? '' : strtolower( $m[2] );
			}
			continue;
		}
		if ( '' === $pomin && str_contains( $c, '[DO ' ) ) {
			$czesci[ $i ] = preg_replace( '/\[DO (?:UZUPEŁNIENIA|POTWIERDZENIA|WYBORU)\b[^\[\]]*\]/u', '<mark class="zo-luka">$0</mark>', $c );
		}
	}
	return implode( '', $czesci );
}
add_filter( 'the_content', 'zhr_okreg_luki', 20 );
