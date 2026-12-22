<?php
/**
 * ZHR Okręg block theme. PHP only loads styles; look in theme.json and CSS, district data in the settings plugin.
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
		// ?ver = theme version + file time: a new URL after every update (Cloudflare will not serve the old file), and the version
		// is visible in the page source. Pages do not load style.css (only the theme header), so there is nothing to refresh there.
		$version = static fn( $file ) => wp_get_theme( 'zhr-okreg' )->get( 'Version' ) . '-' . filemtime( get_theme_file_path( $file ) );
		$rel     = 'assets/css/theme.css';
		wp_enqueue_style( 'zhr-okreg', get_theme_file_uri( $rel ), array(), $version( $rel ) );
		foreach ( array( 'kopiuj', 'naglowek' ) as $name_value ) {
			$js = 'assets/js/' . $name_value . '.js';
			wp_enqueue_script(
				'zhr-okreg-' . $name_value,
				get_theme_file_uri( $js ),
				array(),
				$version( $js ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}
);

// Pattern category, style variations (section bands, button on a dark background), page excerpt (lead in the header, card description).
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

// The lead in a subpage header is only a manually entered excerpt, no automatic excerpt from the content.
add_filter(
	'render_block_core/post-excerpt',
	function ( $html, $block ) {
		$class_name = (string) ( $block['attrs']['className'] ?? '' );
		return ( str_contains( $class_name, 'zo-lead' ) && ! has_excerpt() ) ? '' : $html;
	},
	10,
	2
);

// The theme takes district data from the „ZHR Okręg – ustawienia” plugin; without it the footer has empty spots.
add_action(
	'admin_notices',
	function () {
		if ( function_exists( 'zhr_okreg_wartosc' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Motyw „ZHR Okręg” wymaga wtyczki „ZHR Okręg – ustawienia” (dane okręgu: adres, kontakty, KRS). Zainstaluj ją i włącz.', 'zhr-okreg' ) . '</p></div>';
	}
);

// Performance: only the first content image (welcome photo) without lazy loading; the rest loads on scroll.
add_filter( 'wp_omit_loading_attr_threshold', fn() => 1 );

// Performance: above-the-fold fonts (headings 700, body 400; Latin and Polish characters) fetched immediately, no text shift.
add_action(
	'wp_head',
	function () {
		foreach ( array( 'poppins-latin-700-normal', 'poppins-latin-ext-700-normal', 'arimo-latin-400-normal', 'arimo-latin-ext-400-normal' ) as $f ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( "assets/fonts/$f.woff2" ) ) );
		}
	},
	1
);

// Wide tables from old content (classic editor, „Własny HTML”) do not widen the page on mobile: scrolling
// in a container with a name and keyboard focus (WCAG 1.4.10; axe scrollable-region-focusable). „Tabela” block tables have
// their own layout (theme CSS) and do not go here.
add_filter(
	'render_block',
	function ( $html, $block ) {
		if ( 'core/table' === $block['blockName'] ) { // Core scrolls the <figure> horizontally (overflow-x: auto): keyboard focus, name.
			$p = new WP_HTML_Tag_Processor( (string) $html );
			if ( $p->next_tag( 'figure' ) && null === $p->get_attribute( 'tabindex' ) ) {
				$p->set_attribute( 'tabindex', '0' ); // No role: a <figure> with a <figcaption> must not have one (HTML); the caption gives the name.
				if ( ! str_contains( (string) $html, '<figcaption' ) ) {
					/* translators: %s: słowo „Tabela”. */
					$p->set_attribute( 'aria-label', sprintf( __( '%s (przewiń w poziomie, jeśli się nie mieści)', 'zhr-okreg' ), __( 'Tabela', 'zhr-okreg' ) ) );
				}
				// Kit age table: caption for screen readers only (mockup without a visible caption, T4).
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
				$caption = preg_match( '#<caption[^>]*>(.*?)</caption>#is', $m[0], $c ) ? trim( wp_strip_all_tags( $c[1] ) ) : '';
				/* translators: %s: podpis tabeli albo słowo „Tabela”. */
				$label_text = sprintf( __( '%s (przewiń w poziomie, jeśli się nie mieści)', 'zhr-okreg' ), '' !== $caption ? $caption : __( 'Tabela', 'zhr-okreg' ) );
				return '<div class="zo-przewijana zo-scrollable" role="region" tabindex="0" aria-label="' . esc_attr( $label_text ) . '">' . $m[0] . '</div>';
			},
			$html
		);
	},
	10,
	2
);

// Breadcrumbs: first item in Polish even without the core translation pack (core then outputs „Home”).
add_filter(
	'block_core_breadcrumbs_items',
	function ( $items ) {
		if ( isset( $items[0]['label'] ) && 'Home' === $items[0]['label'] ) {
			$items[0]['label'] = __( 'Strona główna', 'zhr-okreg' );
		}
		return $items;
	}
);

// „Tabela” block tables with 3+ columns: on mobile rows as cards (like the plugin tables). Cells get the column label
// from the header (data-label), the table gets the zo-tabela class; without a table header it stays a plain table.
add_filter(
	'render_block_core/table',
	function ( $html ) {
		if ( ! preg_match( '#<thead>(.*?)</thead>#is', $html, $h ) || preg_match_all( '#<th\b[^>]*>(.*?)</th>#is', $h[1], $th ) < 3 ) {
			return $html;
		}
		$labels = array_map( fn( $x ) => trim( wp_strip_all_tags( $x ) ), $th[1] );
		$html   = preg_replace_callback(
			'#<tbody>(.*?)</tbody>#is',
			fn( $b ) => '<tbody>' . preg_replace_callback(
				'#<tr>(.*?)</tr>#is',
				function ( $r ) use ( $labels ) {
					$i = 0;
					return '<tr>' . preg_replace_callback(
						'#<(th|td)\b#i',
						function ( $c ) use ( &$i, $labels ) {
							$e = $labels[ $i++ ] ?? '';
							return ( 'td' === strtolower( $c[1] ) && '' !== $e ) ? '<td data-label="' . esc_attr( $e ) . '"' : $c[0];
						},
						$r[1]
					) . '</tr>';
				},
				$b[1]
			) . '</tbody>',
			$html
		);
		return preg_replace( '#<table\b(?: class="([^"]*)")?#', '<table class="$1 zo-tabela zo-table"', $html, 1 );
	}
);

/**
 * Content gaps („[DO UZUPEŁNIENIA…]”, „[DO POTWIERDZENIA…]”, „[DO WYBORU…]”) shown as in the mockups: <mark class="zo-luka zo-placeholder">.
 * Only in text (wp_html_split: tags and comments separately), so attributes and link URLs stay unchanged;
 * skips text in script/style/textarea/title/option/svg and inside an existing <mark>.
 *
 * @param string $html Content HTML.
 * @return string
 */
function zhr_okreg_placeholders( $html ) {
	if ( ! str_contains( (string) $html, '[DO ' ) ) {
		return $html;
	}
	$skip  = '';
	$parts = wp_html_split( $html );
	foreach ( $parts as $i => $c ) {
		if ( '<' === ( $c[0] ?? '' ) ) {
			if ( preg_match( '#^<(/?)(script|style|textarea|title|option|svg|mark)\b#i', $c, $m ) && ( '' === $skip || strtolower( $m[2] ) === $skip ) ) {
				$skip = '/' === $m[1] || str_ends_with( $c, '/>' ) ? '' : strtolower( $m[2] );
			}
			continue;
		}
		if ( '' === $skip && str_contains( $c, '[DO ' ) ) {
			$parts[ $i ] = preg_replace( '/\[DO (?:UZUPEŁNIENIA|POTWIERDZENIA|WYBORU)\b[^\[\]]*\]/u', '<mark class="zo-luka zo-placeholder">$0</mark>', $c );
		}
	}
	return implode( '', $parts );
}
add_filter( 'the_content', 'zhr_okreg_luki', 20 );

// Links opening in a new tab: a description for screen readers when missing (CSS adds the ↗ icon). Also in menus and plugin blocks.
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

// Footer link columns as named navigation regions („Stopka: Na skróty”): the column block has no <nav> tag.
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

// Steps („kroki” list style): step title as an H3 heading (mockups v3.1, screen readers), also on pages from before 0.12.0
// — bold text at the start of an item becomes the heading. Only items of the steps list, not of nested lists.
add_filter(
	'render_block_core/list',
	static function ( $html, $block ) {
		if ( ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'is-style-kroki' ) ) {
			return $html;
		}
		$level = 0;
		return preg_replace_callback(
			'#<(/?)(ol|ul)\b[^>]*>|(<li\b[^>]*>)\s*<strong>(.*?)</strong>#s',
			static function ( $m ) use ( &$level ) {
				if ( '' !== ( $m[2] ?? '' ) ) {
					$level += '/' === $m[1] ? -1 : 1;
					return $m[0];
				}
				return 1 === $level ? $m[3] . '<h3 class="zo-krok__t">' . $m[4] . '</h3>' : $m[0];
			},
			$html
		);
	},
	10,
	2
);

// Organisation data on the Kontakt page: „NIP Okręgu”, „REGON Okręgu” (mockups v3.1), also on pages from before 0.12.0.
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

// Link to the code sheet („zo-arkusz-link” button): title in a separate element so the underline does not cover the subtitle.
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
 * Content width from the mockups (variable --zo-szerokosc, 1152 / 1248 / 1344 px) also in page content from before 0.12.2: patterns
 * copied into pages had a fixed „75rem” in their layout (and in 0.12.2 a broken „var(u002du002dzo-szerokosc)”).
 */
add_filter(
	'render_block_data',
	static function ( $block_item ) {
		// „var(u002du002d…)”: pages from the 0.12.2 kit (saving without wp_slash lost the „\” from \u002d\u002d), fixed at render time.
		if ( in_array( $block_item['attrs']['layout']['contentSize'] ?? '', array( '75rem', 'var(u002du002dzo-szerokosc)' ), true ) ) {
			$block_item['attrs']['layout']['contentSize'] = 'var(--zo-szerokosc)';
		}
		return $block_item;
	}
);

/**
 * The „Aktualizacja: …” line is hidden on the Kontakt, Kalendarz and Dla instruktorów pages (as in the mockup, P3, P6). It stays on
 * other pages, including the accessibility statement, where the date is required.
 */
add_filter(
	'render_block_core/group',
	static function ( $html, $block_item ) {
		if ( ! str_contains( (string) ( $block_item['attrs']['className'] ?? '' ), 'zo-aktualizacja' ) || ! is_page() ) {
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

// Name in the mobile header with the „ZHR” suffix as in the mockup (.brand strong::after, N11), when the site title lacks it.
add_filter(
	'render_block_core/site-title',
	static function ( $html, $block_item ) {
		if ( ! str_contains( (string) ( $block_item['attrs']['className'] ?? '' ), 'zo-brand__title' ) || str_contains( get_bloginfo( 'name' ), 'ZHR' ) ) {
			return $html;
		}
		return preg_replace( '#</a>#', '<span class="zo-brand__zhr"> ZHR</span></a>', (string) $html, 1 );
	},
	10,
	2
);

// Old function names (T449, 0.13.0): silent aliases, kept for at least one release. Generated.

if ( ! function_exists( 'zhr_okreg_luki' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_placeholders().
	 * @param mixed ...$args Arguments of zhr_okreg_placeholders().
	 * @return mixed
	 */
	function zhr_okreg_luki( ...$args ) {
		return zhr_okreg_placeholders( ...$args );
	}
}
