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
		// ?ver = wersja motywu + czas pliku: nowy adres po każdej aktualizacji (Cloudflare nie poda starego pliku), a wersję
		// widać w źródle strony. Strony nie ładują style.css (tylko nagłówek motywu), więc tam nie ma czego odświeżać.
		$wersja = static fn( $plik ) => wp_get_theme( 'zhr-okreg' )->get( 'Version' ) . '-' . filemtime( get_theme_file_path( $plik ) );
		$rel    = 'assets/css/theme.css';
		wp_enqueue_style( 'zhr-okreg', get_theme_file_uri( $rel ), array(), $wersja( $rel ) );
		foreach ( array( 'kopiuj', 'naglowek' ) as $nazwa ) {
			$js = 'assets/js/' . $nazwa . '.js';
			wp_enqueue_script(
				'zhr-okreg-' . $nazwa,
				get_theme_file_uri( $js ),
				array(),
				$wersja( $js ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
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
		if ( 'core/table' === $block['blockName'] ) { // Rdzeń przewija <figure> w poziomie (overflow-x: auto): fokus z klawiatury, nazwa.
			$p = new WP_HTML_Tag_Processor( (string) $html );
			if ( $p->next_tag( 'figure' ) && null === $p->get_attribute( 'tabindex' ) ) {
				$p->set_attribute( 'tabindex', '0' ); // Bez role: <figure> z <figcaption> nie może jej mieć (HTML), nazwę daje podpis.
				if ( ! str_contains( (string) $html, '<figcaption' ) ) {
					/* translators: %s: słowo „Tabela”. */
					$p->set_attribute( 'aria-label', sprintf( __( '%s (przewiń w poziomie, jeśli się nie mieści)', 'zhr-okreg' ), __( 'Tabela', 'zhr-okreg' ) ) );
				}
				// Tabela wieku z kitu: podpis tylko dla czytników ekranu (makieta bez widocznego podpisu, T4).
				if ( str_contains( (string) $html, '>' . __( 'Rodzaje jednostek według wieku', 'zhr-okreg' ) . '</figcaption>' ) && $p->next_tag( 'figcaption' ) ) {
					$p->add_class( 'screen-reader-text' );
				}
				return $p->get_updated_html();
			}
			return $html;
		}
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

// Linki otwierane w nowej karcie: opis dla czytników ekranu, gdy go nie ma (ikonę ↗ dodaje CSS). Też w menu i blokach wtyczki.
add_filter(
	'render_block',
	static function ( $html ) {
		if ( ! str_contains( (string) $html, '_blank' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'#(<a\s[^>]*target=(["\'])_blank\2[^>]*>)(.*?)</a>#is',
			static fn( $m ) => str_contains( $m[3], 'nowej karcie' ) ? $m[0] : $m[1] . $m[3] . '<span class="screen-reader-text"> (otwiera się w nowej karcie)</span></a>',
			(string) $html
		);
	}
);

// Kolumny linków w stopce jako obszary nawigacji z nazwą („Stopka: Na skróty”) — blok kolumny nie ma znacznika <nav>.
add_filter(
	'render_block_core/column',
	static function ( $html, $block ) {
		if ( ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'zo-footer__links' ) || ! preg_match( '#<h2[^>]*>(.*?)</h2>#s', $html, $h ) ) {
			return $html;
		}
		$html = preg_replace( '#^(\s*)<div\b#', '$1<nav aria-label="' . esc_attr( 'Stopka: ' . wp_strip_all_tags( $h[1] ) ) . '"', $html, 1 );
		return preg_replace( '#</div>(\s*)$#', '</nav>$1', $html, 1 );
	},
	10,
	2
);

// Kroki (styl listy „kroki”): tytuł kroku jako nagłówek H3 (makiety v3.1, czytniki ekranu), także na stronach sprzed 0.12.0
// — pogrubienie na początku punktu staje się nagłówkiem. Tylko punkty listy kroków, nie list zagnieżdżonych.
add_filter(
	'render_block_core/list',
	static function ( $html, $block ) {
		if ( ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'is-style-kroki' ) ) {
			return $html;
		}
		$poziom = 0;
		return preg_replace_callback(
			'#<(/?)(ol|ul)\b[^>]*>|(<li\b[^>]*>)\s*<strong>(.*?)</strong>#s',
			static function ( $m ) use ( &$poziom ) {
				if ( '' !== ( $m[2] ?? '' ) ) {
					$poziom += '/' === $m[1] ? -1 : 1;
					return $m[0];
				}
				return 1 === $poziom ? $m[3] . '<h3 class="zo-krok__t">' . $m[4] . '</h3>' : $m[0];
			},
			$html
		);
	},
	10,
	2
);

// Dane organizacji na stronie Kontakt: „NIP Okręgu”, „REGON Okręgu” (makiety v3.1), także na stronach sprzed 0.12.0.
add_filter(
	'render_block_core/paragraph',
	static function ( $html, $block ) {
		return str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'zo-dl__dt' )
			? preg_replace( '#>\s*(NIP|REGON)\s*</p>#', '>$1 Okręgu</p>', $html, 1 )
			: $html;
	},
	10,
	2
);

// Link do arkusza kodów (przycisk „zo-arkusz-link”): tytuł w osobnym elemencie, żeby podkreślenie nie obejmowało podtytułu.
add_filter(
	'render_block_core/button',
	static function ( $html, $block ) {
		return str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'zo-arkusz-link' ) && ! str_contains( $html, 'zo-arkusz-link__t' )
			? preg_replace( '#(<a\b[^>]*>)\s*([^<]*?)\s*<em>#', '$1<span class="zo-arkusz-link__t">$2</span> <em>', $html, 1 )
			: $html;
	},
	10,
	2
);

/**
 * Szerokość treści z makiet (zmienna --zo-szerokosc, 1152 / 1248 / 1344 px) także w treści stron sprzed 0.12.2: wzorce
 * kopiowane do stron miały w układzie stałe „75rem” (a w 0.12.2 zepsute „var(u002du002dzo-szerokosc)”).
 */
add_filter(
	'render_block_data',
	static function ( $blok ) {
		// „var(u002du002d…)”: strony z kitu 0.12.2 (zapis bez wp_slash zgubił „\” z \u002d\u002d) — naprawa przy wyświetlaniu.
		if ( in_array( $blok['attrs']['layout']['contentSize'] ?? '', array( '75rem', 'var(u002du002dzo-szerokosc)' ), true ) ) {
			$blok['attrs']['layout']['contentSize'] = 'var(--zo-szerokosc)';
		}
		return $blok;
	}
);

/**
 * Linia „Aktualizacja: …” nie na stronach Kontakt, Kalendarz i Dla instruktorów (jak w makiecie, P3, P6). Zostaje na
 * innych stronach, także w deklaracji dostępności, gdzie data jest wymagana.
 */
add_filter(
	'render_block_core/group',
	static function ( $html, $blok ) {
		if ( ! str_contains( (string) ( $blok['attrs']['className'] ?? '' ), 'zo-aktualizacja' ) || ! is_page() ) {
			return $html;
		}
		$id = get_queried_object_id();
		if ( 'template-contact' === get_page_template_slug( $id ) ) {
			return '';
		}
		foreach ( array( 'kontakt', 'kalendarz', 'dla-instruktorow' ) as $slug ) {
			if ( function_exists( 'zhr_okreg_strona_okregu' ) && zhr_okreg_strona_okregu( $slug ) === $id ) {
				return '';
			}
		}
		return $html;
	},
	10,
	2
);

// Nazwa w nagłówku na telefonie z dopiskiem „ZHR” jak w makiecie (.brand strong::after, N11), gdy tytułu strony go nie ma.
add_filter(
	'render_block_core/site-title',
	static function ( $html, $blok ) {
		if ( ! str_contains( (string) ( $blok['attrs']['className'] ?? '' ), 'zo-brand__title' ) || str_contains( get_bloginfo( 'name' ), 'ZHR' ) ) {
			return $html;
		}
		return preg_replace( '#</a>#', '<span class="zo-brand__zhr"> ZHR</span></a>', (string) $html, 1 );
	},
	10,
	2
);
