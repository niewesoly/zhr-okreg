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
		// Script handles keep their old names (a site may dequeue them); only the files are in English.
		foreach ( array(
			'kopiuj'   => 'copy',
			'naglowek' => 'header',
		) as $handle => $file ) {
			$js = 'assets/js/' . $file . '.js';
			wp_enqueue_script(
				'zhr-okreg-' . $handle,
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
		if ( is_search() && '' === trim( get_search_query( false ) ) ) {
			$items[ array_key_last( $items ) ]['label'] = __( 'Szukaj w serwisie', 'zhr-okreg' );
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

/** Content gap: text the district still has to supply. */
const ZHR_OKREG_GAP = '/\[(?:DO (?:UZUPEŁNIENIA|POTWIERDZENIA|WYBORU)\b[^\[\]]*|liczba|data|autor zdjęcia)\]/u';

/**
 * Runs a callback on text nodes only (wp_html_split: tags and comments separately, so attributes and link URLs stay unchanged).
 *
 * @param string   $html      HTML.
 * @param callable $callback  fn( text ) => text.
 * @param string   $skip_tags Elements whose text stays unchanged, „a|b|c”.
 * @return string
 */
function zhr_okreg_map_text( $html, $callback, $skip_tags = 'script|style|textarea|title|option|svg|pre|code' ) {
	$skip  = '';
	$parts = wp_html_split( (string) $html );
	foreach ( $parts as $i => $c ) {
		if ( '<' === ( $c[0] ?? '' ) ) {
			if ( preg_match( "#^<(/?)($skip_tags)\\b#i", $c, $m ) && ( '' === $skip || strtolower( $m[2] ) === $skip ) ) {
				$skip = '/' === $m[1] || str_ends_with( $c, '/>' ) ? '' : strtolower( $m[2] );
			}
		} elseif ( '' === $skip ) {
			$parts[ $i ] = $callback( $c ) ?? $c;
		}
	}
	return implode( '', $parts );
}

/**
 * Content gaps are for editors only: a visitor does not see the smallest element with a gap (paragraph, heading, list item,
 * table row, photo caption), nor a list, details block or heading left without content. An element with an e-mail or phone
 * link stays (e.g. a child safety contact) and loses only the gap text. So does a complete sentence followed by a note for the
 * editors: on legal pages, hiding it would silently drop statements such as „częściowo zgodna”.
 *
 * @param string $html Content HTML.
 * @return string
 */
function zhr_okreg_hide_gaps( $html ) {
	if ( ! preg_match( ZHR_OKREG_GAP, (string) $html ) || current_user_can( 'edit_post', (int) get_the_ID() ) ) {
		return $html;
	}
	$gone = '<!--zo-gap-->';
	$html = zhr_okreg_map_text( $html, static fn( $c ) => preg_replace( '/(?<=[.!?])(?<!fot\.)\s*' . substr( ZHR_OKREG_GAP, 1 ), '', $c ) );
	foreach ( array( 'figcaption', 'p', 'h[1-6]', 'summary', 'li', 'dd', 'tr' ) as $tag ) {
		$html = preg_replace_callback(
			"#<($tag)\\b[^>]*+>(?:[^<]++|<(?!/?\\1\\b))*+</\\1>#u",
			static function ( $m ) use ( $gone ) {
				if ( ! preg_match( ZHR_OKREG_GAP, wp_strip_all_tags( $m[0] ) ) ) {
					return $m[0];
				}
				return preg_match( '#href="(?:mailto|tel):#', $m[0] ) ? preg_replace( '/:?\s*' . substr( ZHR_OKREG_GAP, 1 ), '', $m[0] ) : $gone;
			},
			$html
		) ?? $html;
	}
	$empty = "(?:\\s|$gone)*$gone(?:\\s|$gone)*";
	do {
		$before = $html;
		// Containers with nothing but gaps; a definition row or details block with only its label; a heading with nothing below it.
		$html = preg_replace( "#<(ul|ol|dl|tbody|table|figure|div|section|details)\\b[^>]*+>$empty</\\1>#", $gone, $html ) ?? $html;
		$html = preg_replace( "#<(details|div)\\b[^>]*+>\\s*(?:<summary\\b[^>]*+>(?:[^<]++|<(?!/summary))*+</summary>|<p class=\"[^\"]*zo-dl__dt[^\"]*\">[^<]*+</p>)$empty</\\1>#", $gone, $html ) ?? $html;
		$html = preg_replace_callback(
			"#<h([2-6])\\b[^>]*+>(?:[^<]++|<(?!/h\\1))*+</h\\1>$empty(?=</(?:div|section)>|<h([1-6])\\b|$)#",
			static fn( $m ) => isset( $m[2] ) && $m[2] > $m[1] ? $m[0] : $gone,
			$html
		) ?? $html;
	} while ( $before !== $html );
	$html = str_replace( $gone, '', $html );
	// Anything left (text outside the elements above).
	return zhr_okreg_map_text( $html, static fn( $c ) => preg_replace( ZHR_OKREG_GAP, '', $c ) );
}
add_filter( 'the_content', 'zhr_okreg_hide_gaps', 19 );

/**
 * Content gaps („[DO UZUPEŁNIENIA…]”, „[DO POTWIERDZENIA…]”, „[DO WYBORU…]”, „[liczba]”…) shown to editors as in the mockups:
 * <mark class="zo-luka zo-placeholder">. Only in text, not in code or inside an existing <mark>.
 *
 * @param string $html Content HTML.
 * @return string
 */
function zhr_okreg_placeholders( $html ) {
	if ( ! preg_match( ZHR_OKREG_GAP, (string) $html ) ) {
		return $html;
	}
	return zhr_okreg_map_text( $html, static fn( $c ) => preg_replace( ZHR_OKREG_GAP, '<mark class="zo-luka zo-placeholder">$0</mark>', $c ), 'script|style|textarea|title|option|svg|mark' );
}
add_filter( 'the_content', 'zhr_okreg_luki', 20 );

/**
 * Polish typography at render time: no line ends with a one-letter word (a, i, o, u, w, z), a postcode stays on one line and with its town,
 * „e-mail” stays on one line, an e-mail address may break after „@”. Text only, not in code, forms or attributes.
 *
 * @param string $html HTML.
 * @return string
 */
function zhr_okreg_typography( $html ) {
	$html = preg_replace( '#(<a\b[^>]*href="mailto:[^>]*>[^<@]*@)(?=[^<])#', '$1<wbr>', (string) $html ) ?? $html;
	return zhr_okreg_map_text(
		$html,
		static fn( $c ) => preg_replace(
			array( '/(?<![\p{L}\p{N}])([aiouwz])[ \t\r\n]+(?=\S|$)/iu', '/(?<!\d)(\d{2}-\d{3})[ \t\r\n]+(?=\p{Lu})/u', '/(?<![\d-])\d{2}-\d{3}(?![\d-])/', '/(?<![\p{L}\p{N}])e-mail\p{L}*/iu' ),
			array( "$1\u{A0}", "$1\u{A0}", '<span class="zo-nowrap">$0</span>', '<span class="zo-nowrap">$0</span>' ),
			$c
		)
	);
}
add_filter( 'the_content', 'zhr_okreg_typography', 30 );

// The „Znajdź drużynę” step in content saved before 0.14.0 spoke of a table; the directory is searched by town now.
add_filter( 'the_content', static fn( $html ) => preg_replace( '/W tabeli „Gromady i drużyny[^”<]*” wybierz miejscowość\. Przy każdej jednostce jest kontakt\./u', 'Na stronie „Gromady i drużyny” wpisz swoją miejscowość. Zobaczysz jednostki na miejscu albo najbliższe.', (string) $html ) ?? $html, 18 );
add_filter( 'render_block_core/template-part', 'zhr_okreg_typography' );
add_filter( 'render_block_core/post-title', 'zhr_okreg_typography' );

// Embedded documents without a title get one from their address (WCAG 4.1.2).
add_filter(
	'the_content',
	static function ( $html ) {
		if ( ! str_contains( (string) $html, '<iframe' ) ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		while ( $p->next_tag( 'iframe' ) ) {
			if ( '' === trim( (string) $p->get_attribute( 'title' ) ) ) {
				/* translators: %s: adres witryny, z której pochodzi dokument. */
				$p->set_attribute( 'title', sprintf( __( 'Osadzony dokument: %s', 'zhr-okreg' ), (string) wp_parse_url( (string) $p->get_attribute( 'src' ), PHP_URL_HOST ) ) );
			}
		}
		return $p->get_updated_html();
	},
	21
);

/**
 * Photo sizes for cropped frames: the browser picks a file by width, but a landscape photo in a portrait frame is scaled to the
 * frame height, so the needed width is height × photo ratio. Frames: hero, section photos 4:3 and 4:5 (theme.css).
 * WordPress puts „auto” before the sizes of lazy photos; Chrome would then use the frame width alone, so it is taken off again.
 */
add_filter( 'wp_content_img_tag', static fn( $img ) => preg_replace( '/ sizes="auto, (?=max\(100vw, |\(min-width: 1200px\) )/', ' sizes="', (string) $img ) );
add_filter(
	'render_block',
	static function ( $html, $block ) {
		$class_name = (string) ( $block['attrs']['className'] ?? '' );
		if ( ! preg_match( '/\bzo-(?:hero|foto--43|foto--45)(?![\w-])/', $class_name, $frame ) || ! preg_match( '/\bwp-image-(\d+)/', (string) $html, $id ) ) {
			return $html;
		}
		$meta = wp_get_attachment_metadata( (int) $id[1] );
		if ( empty( $meta['width'] ) || empty( $meta['height'] ) ) {
			return $html;
		}
		$ratio = $meta['width'] / $meta['height'];
		$sizes = array(
			'zo-hero'     => sprintf( 'max(100vw, %dpx)', ceil( 520 * $ratio ) ),
			'zo-foto--43' => sprintf( '(min-width: 1200px) %1$dpx, %2$dvw', ceil( 640 * max( 1, $ratio * 3 / 4 ) ), ceil( 100 * max( 1, $ratio * 3 / 4 ) ) ),
			'zo-foto--45' => sprintf( '(min-width: 1200px) %1$dpx, %2$dvw', ceil( 640 * max( 1, $ratio ) ), ceil( 100 * max( 1, $ratio * 9 / 16 ) ) ),
		)[ $frame[0] ];
		$p     = new WP_HTML_Tag_Processor( (string) $html );
		if ( $p->next_tag( 'img' ) ) {
			$p->set_attribute( 'sizes', $sizes );
		}
		return $p->get_updated_html();
	},
	10,
	2
);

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
 * The „Aktualizacja: …” line only where the date matters: documents (template „Dokument”, including the accessibility statement,
 * where it is required), fees and 1,5%. Elsewhere an old date only suggests an abandoned page.
 */
add_filter(
	'render_block_core/group',
	static function ( $html, $block_item ) {
		if ( ! str_contains( (string) ( $block_item['attrs']['className'] ?? '' ), 'zo-aktualizacja' ) || ! is_page() ) {
			return $html;
		}
		if ( ! str_contains( (string) $html, '<time' ) ) {
			return ''; // Not edited since publication: WordPress prints no date, so no bare label either.
		}
		$id = get_queried_object_id();
		if ( 'page-dokument' === get_page_template_slug( $id ) || preg_match( '/skladki|dokumenty/', (string) get_post_field( 'post_name', $id ) ) ) {
			return $html;
		}
		foreach ( array( 'skladki', 'dokumenty', '1-5procent', 'bezpieczenstwo-dzieci', 'polityka-prywatnosci', 'deklaracja-dostepnosci' ) as $slug ) {
			if ( function_exists( 'zhr_okreg_strona_okregu' ) && zhr_okreg_strona_okregu( $slug ) === $id ) {
				return $html;
			}
		}
		return '';
	},
	10,
	2
);

// ---------- Search results ----------

// An empty search lists nothing (WordPress would list the whole site).
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( ! is_admin() && $query->is_main_query() && $query->is_search() && '' === trim( (string) $query->get( 's' ) ) ) {
			$query->set( 'post__in', array( 0 ) );
		}
	}
);

/**
 * Result extract: the page intro, otherwise its first full sentence (no tables, menus or text for screen readers).
 *
 * @param WP_Post $post Result.
 * @return string Text.
 */
function zhr_okreg_search_extract( $post ) {
	if ( '' !== trim( $post->post_excerpt ) ) {
		return wp_strip_all_tags( $post->post_excerpt );
	}
	$text  = preg_replace( '#<(table|script|style|figure|h[1-6])\b.*?</\1>#is', '', strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) );
	$first = '';
	foreach ( preg_split( '#</p>|</li>|\n\s*\n#i', (string) $text ) as $part ) {
		$part = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $part ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( mb_strlen( preg_replace( '/[^\p{L}]/u', '', $part ) ) < 40 || preg_match( ZHR_OKREG_GAP, $part ) ) {
			continue; // Labels, numbers, gaps.
		}
		if ( preg_match( '/[.!?]/', $part ) ) {
			return wp_trim_words( $part, 40, '…' );
		}
		$first = '' === $first ? $part : $first;
	}
	return wp_trim_words( $first, 40, '…' );
}

add_filter(
	'render_block_core/post-excerpt',
	static function ( $html, $block, $instance ) {
		$post = is_search() ? get_post( (int) ( $instance->context['postId'] ?? 0 ) ) : null;
		if ( ! $post ) {
			return $html;
		}
		if ( post_password_required( $post ) || ( function_exists( 'zhr_okreg_page_restricted' ) && zhr_okreg_page_restricted( $post->ID ) ) ) {
			return ''; // Members only: nothing from the content.
		}
		$text = zhr_okreg_search_extract( $post );
		return '' === $text ? '' : '<div class="wp-block-post-excerpt"><p class="wp-block-post-excerpt__excerpt">' . zhr_okreg_typography( esc_html( $text ) ) . '</p></div>';
	},
	10,
	3
);

// Section path above the result title: two pages with the same name can be told apart.
add_filter(
	'render_block_core/post-title',
	static function ( $html, $block, $instance ) {
		$id = is_search() ? (int) ( $instance->context['postId'] ?? 0 ) : 0;
		if ( ! $id ) {
			return $html;
		}
		$parent = function_exists( 'zhr_okreg_breadcrumb_parent' ) ? zhr_okreg_breadcrumb_parent( $id ) : 0;
		$trail  = $parent ? array_merge( array( $parent ), get_post_ancestors( $parent ) ) : get_post_ancestors( $id );
		$path   = 'page' === get_post_type( $id ) ? array_map( 'get_the_title', array_reverse( $trail ) ) : array( __( 'Aktualności', 'zhr-okreg' ) );
		return '<p class="zo-results__path">' . esc_html( implode( ' › ', array_merge( array( __( 'Strona główna', 'zhr-okreg' ) ), array_map( 'wp_strip_all_tags', $path ) ) ) ) . '</p>' . $html;
	},
	10,
	3
);

// Title and number of results; without a search phrase only an invitation to type one.
add_filter(
	'render_block_core/query-title',
	static function ( $html, $block ) {
		if ( ! is_search() || 'search' !== ( $block['attrs']['type'] ?? '' ) ) {
			return $html;
		}
		$phrase = trim( get_search_query( false ) );
		/* translators: %s: szukane słowa. */
		$title = '' === $phrase ? __( 'Szukaj w serwisie', 'zhr-okreg' ) : sprintf( __( 'Wyniki wyszukiwania: „%s”', 'zhr-okreg' ), $phrase );
		return preg_replace_callback( '#(<h1\b[^>]*>).*?(</h1>)#s', static fn( $m ) => $m[1] . esc_html( $title ) . $m[2], (string) $html, 1 );
	},
	10,
	2
);
add_filter(
	'render_block_core/paragraph',
	static function ( $html, $block ) {
		$class_name = (string) ( $block['attrs']['className'] ?? '' );
		if ( ! is_search() || ! str_contains( $class_name, 'zo-results__' ) ) {
			return $html;
		}
		$phrase = trim( get_search_query( false ) );
		if ( str_contains( $class_name, 'zo-results__count' ) ) {
			$found = (int) $GLOBALS['wp_query']->found_posts;
			/* translators: %d: liczba wyników. */
			return $found ? '<p class="zo-results__count wp-block-paragraph">' . esc_html( sprintf( __( 'Liczba wyników: %d', 'zhr-okreg' ), $found ) ) . '</p>' : '';
		}
		return '' === $phrase && str_contains( $class_name, 'zo-results__none' ) ? '<p class="zo-results__none wp-block-paragraph">' . esc_html__( 'Wpisz, czego szukasz, albo skorzystaj z odnośników.', 'zhr-okreg' ) . '</p>' : $html;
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
