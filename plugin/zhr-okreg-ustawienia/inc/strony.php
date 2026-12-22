<?php
/**
 * Starter kit: creating missing pages (drafts) from theme patterns and synced patterns.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Starter pages: slug => [title, theme pattern, parent slug, template, excerpt]. Parent always before children.
 *
 * @return array<string, array{0:string,1:string,2:string,3:string,4:string}>
 */
function zhr_okreg_kit() {
	return array(
		'strona-glowna'          => array( 'Strona główna', 'strona-glowna', '', '', '' ),
		'dolacz'                 => array( 'Jak dołączyć do harcerstwa', 'strona-dolacz', '', '', 'Gromady i drużyny ZHR prowadzą wolontariusze. Poniżej: od ilu lat, jak znaleźć drużynę blisko domu i co trzeba załatwić.' ),
		'jednostki'              => array( 'Gromady i drużyny', 'strona-jednostki', '', '', 'Lista gromad i drużyn okręgu z kontaktami.' ),
		'kalendarz'              => array( 'Kalendarz', 'strona-kalendarz', '', '', 'Biwaki, obozy, kursy i zbiórki okręgu i chorągwi.' ),
		'dla-rodzicow'           => array( 'Dla rodziców', 'strona-dla-rodzicow', '', 'template-about', 'Jak dołączyć, jak działa harcerstwo, składki i bezpieczeństwo dzieci.' ),
		'skladki'                => array( 'Składki', 'strona-skladki', 'dla-rodzicow', '', 'Ile, na co i jak wpłacać.' ),
		'bezpieczenstwo-dzieci'  => array( 'Bezpieczeństwo dzieci', 'bezpieczenstwo-dzieci', 'dla-rodzicow', 'page-dokument', 'Standardy Ochrony Małoletnich ZHR i kontakt do Okręgowego Zespołu Kryzysowego.' ),
		'dla-instruktorow'       => array( 'Dla instruktorek i instruktorów', 'strona-dla-instruktorow', '', 'template-about', 'Składki, biwaki, zgłoszenia do okręgu i dokumenty.' ),
		'dokumenty'              => array( 'Dokumenty', 'strona-dokumenty', 'dla-instruktorow', '', 'Dokumenty ZHR i dokumenty okręgu.' ),
		'1-5procent'             => array( 'Przekaż 1,5% podatku', 'strona-1-5procent', '', '', '1,5% podatku przekazane ZHR z kodem jednostki z okręgu wspiera harcerki i harcerzy z regionu. Nic nie trzeba wpłacać – pieniądze przekazuje urząd skarbowy.' ),
		'kontakt'                => array( 'Kontakt', 'strona-kontakt', '', 'template-contact', 'Napisz lub zadzwoń. Niżej adresy do konkretnych spraw – wiadomość trafi od razu do właściwej osoby.' ),
		'polityka-prywatnosci'   => array( 'Polityka prywatności', 'strona-polityka-prywatnosci', '', 'page-dokument', '' ),
		'deklaracja-dostepnosci' => array( 'Deklaracja dostępności', 'strona-deklaracja-dostepnosci', '', 'page-dokument', '' ),
	);
}

/** Synced patterns (wp_block) created by the kit: theme pattern => title. */
function zhr_okreg_kit_synced_patterns() {
	return array(
		'pas-1-5-procent' => 'Pas 1,5%',
		'partnerzy'       => 'Logotypy partnerów',
		'kontakt-skrot'   => 'Kontakt – skrót',
	);
}

/**
 * ID of the synced pattern created from the given theme pattern (0 = none). The theme then inserts a reference
 * instead of its own content, so a change in one place applies to the whole site.
 *
 * @param string $pattern  Theme pattern slug without the prefix.
 * @param bool   $refresh Whether to read the map from the database again (after creating patterns).
 * @return int
 */
function zhr_okreg_synced_pattern( $pattern, $refresh = false ) {
	static $unit_map = null;
	if ( null === $unit_map || $refresh ) {
		$unit_map = array();
		$q        = get_posts(
			array(
				'post_type'   => 'wp_block',
				'post_status' => 'publish',
				'numberposts' => 20,
				'meta_key'    => '_zhr_okreg_wzorzec', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- kilka wpisów wp_block.
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
		foreach ( $q as $p ) {
			$k              = (string) get_post_meta( $p->ID, '_zhr_okreg_wzorzec', true );
			$unit_map[ $k ] = $unit_map[ $k ] ?? $p->ID;
		}
		// Synced pattern made outside the kit (e.g. during a migration, without the marker): by the kit title or the block class.
		$missing = array_diff_key( zhr_okreg_kit_synced_patterns(), $unit_map );
		if ( $missing ) {
			$tags = array( 'partnerzy' => 'zo-partnerzy' );
			foreach ( get_posts(
				array(
					'post_type'   => 'wp_block',
					'post_status' => 'publish',
					'numberposts' => 50,
					'orderby'     => 'ID',
					'order'       => 'ASC',
				)
			) as $p ) {
				foreach ( $missing as $k => $title ) {
					if ( ! isset( $unit_map[ $k ] ) && ( $title === $p->post_title || ( isset( $tags[ $k ] ) && str_contains( $p->post_content, $tags[ $k ] ) ) ) ) {
						$unit_map[ $k ] = $p->ID;
					}
				}
			}
		}
	}
	return (int) ( $unit_map[ $pattern ] ?? 0 );
}

/** Pages the theme links to (footer, header, mobile menu): kit slug => title. */
function zhr_okreg_linked_pages() {
	return array_map( static fn( $s ) => $s[0], array_diff_key( zhr_okreg_kit(), array_flip( array( 'strona-glowna', 'skladki', 'dokumenty' ) ) ) );
}

/**
 * Published district page for a kit slug: the one selected in the district settings („Strony okręgu”), otherwise the page
 * with that slug anywhere in the tree, and for the privacy policy the page from Ustawienia → Prywatność. Migrated pages
 * often have different URLs (e.g. /rodzice/ instead of /dla-rodzicow/), so the theme cannot assume the kit slugs.
 *
 * @param string $slug Kit slug.
 * @return int Page ID or 0.
 */
function zhr_okreg_district_page( $slug ) {
	$id = absint( ( zhr_okreg_settings()['strony'] ?? array() )[ $slug ] ?? 0 );
	if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
		return $id;
	}
	list( $state, $id ) = zhr_okreg_page_state( $slug, false );
	if ( 'opublikowana' === $state ) {
		return $id;
	}
	$id = 'polityka-prywatnosci' === $slug ? (int) get_option( 'wp_page_for_privacy_policy' ) : 0;
	return ( $id && 'publish' === get_post_status( $id ) ) ? $id : 0;
}

/**
 * Theme links to kit pages („/dolacz/”, „/kontakt/#dane”) replaced at render time with the URL of the district page.
 * An item of the footer list or of the „popular links” list (404, search) leading to a page the district does not have disappears (instead of a 404 error).
 */
add_filter(
	'render_block',
	static function ( $html, $block_item ) {
		if ( 'core/column' === ( $block_item['blockName'] ?? '' ) && str_contains( (string) ( $block_item['attrs']['className'] ?? '' ), 'zo-footer__links' ) && ! str_contains( $html, '<li' ) ) {
			return ''; // Footer column without any link: drop the lone heading too.
		}
		if ( ! str_contains( $html, 'href="/' ) ) {
			return $html;
		}
		$page_list = zhr_okreg_linked_pages();
		$html      = preg_replace_callback(
			'~href="/([a-z0-9-]+)/(#[^"]*)?"~',
			static function ( $m ) use ( $page_list ) {
				$id = isset( $page_list[ $m[1] ] ) ? zhr_okreg_district_page( $m[1] ) : 0;
				return $id ? 'href="' . esc_url( get_permalink( $id ) . ( $m[2] ?? '' ) ) . '"' : $m[0];
			},
			$html
		);
		if ( 'core/list' === ( $block_item['blockName'] ?? '' ) && preg_match( '/zo-footer__list|zo-popular/', (string) ( $block_item['attrs']['className'] ?? '' ) ) ) {
			$html = preg_replace_callback(
				'~<li\b[^>]*>.*?</li>~s',
				static fn( $m ) => preg_match( '~href="/([a-z0-9-]+)/~', $m[0], $s ) && isset( $page_list[ $s[1] ] ) ? '' : $m[0],
				$html
			);
		}
		return $html;
	},
	20,
	2
);

/**
 * Page the current visitor cannot read: with a password or for members only (Ultimate Member).
 *
 * @param int $post_id Page.
 * @return bool
 */
function zhr_okreg_page_restricted( $post_id ) {
	if ( current_user_can( 'edit_post', $post_id ) ) {
		return false;
	}
	$access = function_exists( 'UM' ) && is_callable( array( UM(), 'access' ) ) ? UM()->access() : null;
	return post_password_required( $post_id ) || ( is_object( $access ) && is_callable( array( $access, 'is_restricted' ) ) && $access->is_restricted( $post_id ) );
}

/**
 * Whether the page content is missing: empty, only content gaps, or sample text („Lorem ipsum”, Bootstrap demo).
 *
 * @param WP_Post $post Page.
 * @return bool
 */
function zhr_okreg_page_unfinished( $post ) {
	$content = (string) $post->post_content;
	if ( preg_match( '/lorem ipsum|collapsible group item/i', $content ) ) {
		return true;
	}
	// A page with its own template, media, a form, a shortcode or a dynamic block has something to show.
	if ( '' !== (string) get_page_template_slug( $post ) || preg_match( '#<(?:img|iframe|video|audio|form|table)\b|<!-- wp:(?!spacer|separator)[a-z0-9/-]+ (?:\{.*?\} )?/-->#s', $content ) ) {
		return false;
	}
	return '' === trim( str_replace( '&nbsp;', '', preg_replace( '/\[DO [^\[\]]*\]/u', '', wp_strip_all_tags( $content ) ) ) );
}

/**
 * Published pages without content: ID => URL path. Kept until any page changes.
 *
 * @return array<int, string>
 */
function zhr_okreg_unfinished_pages() {
	$found = get_transient( 'zhr_okreg_unfinished' );
	if ( ! is_array( $found ) ) {
		$found = array();
		$skip  = array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) );
		foreach ( get_pages() as $page ) {
			if ( ! in_array( $page->ID, $skip, true ) && zhr_okreg_page_unfinished( $page ) ) {
				$found[ $page->ID ] = zhr_okreg_url_path( get_permalink( $page ) );
			}
		}
		set_transient( 'zhr_okreg_unfinished', $found, DAY_IN_SECONDS );
	}
	return $found;
}
foreach ( array( 'save_post_page', 'deleted_post', 'trashed_post', 'permalink_structure_changed', 'update_option_page_on_front', 'update_option_page_for_posts' ) as $zhr_okreg_hook ) {
	add_action( $zhr_okreg_hook, static fn() => delete_transient( 'zhr_okreg_unfinished' ), 10, 0 );
}
unset( $zhr_okreg_hook );

/** URL path without the trailing slash (with „?page_id=5” for plain permalinks); '' for an address on another site or a part of a page („#…”). */
function zhr_okreg_url_path( $url ) {
	$url  = (string) $url;
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( str_contains( $url, '#' ) || ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) ) {
		return '';
	}
	preg_match( '/(?:^|&)page_id=\d+/', (string) wp_parse_url( $url, PHP_URL_QUERY ), $id );
	return untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ) . ( $id ? '?' . ltrim( $id[0], '&' ) : '' );
}

/**
 * Whether to leave a link out for this visitor: the page has no content yet. Editors see every link.
 *
 * @param string $url Link URL.
 * @return bool
 */
function zhr_okreg_hide_link( $url ) {
	$path = zhr_okreg_url_path( $url );
	return '' !== $path && ! current_user_can( 'edit_pages' ) && in_array( $path, zhr_okreg_unfinished_pages(), true );
}

/** Menu items, buttons, tiles and stand-alone links to a page without content are not shown to visitors. */
add_filter(
	'render_block',
	static function ( $html, $block_item ) {
		$name = (string) ( $block_item['blockName'] ?? '' );
		$tile = 'core/group' === $name && str_contains( (string) ( $block_item['attrs']['className'] ?? '' ), 'zo-kafel' ) && ! str_contains( (string) ( $block_item['attrs']['className'] ?? '' ), 'zo-kafle' );
		if ( ! $tile && ! in_array( $name, array( 'core/navigation-link', 'core/button', 'core/list-item', 'core/paragraph' ), true ) ) {
			return $html;
		}
		if ( ! preg_match( '#<a\b[^>]*\bhref="([^"]+)"[^>]*>(.*?)</a>#s', (string) $html, $m ) ) {
			return $html;
		}
		// A link inside a sentence stays: removing it would change the text.
		$alone = $tile || trim( wp_strip_all_tags( $html ) ) === trim( wp_strip_all_tags( $m[2] ) );
		return $alone && zhr_okreg_hide_link( html_entity_decode( $m[1] ) ) ? '' : $html;
	},
	30,
	2
);

/**
 * Content of a registered theme pattern (with nested patterns expanded).
 *
 * @param string $slug Slug without the „zhr-okreg/” prefix.
 * @return string '' when the pattern does not exist (another theme).
 */
function zhr_okreg_pattern_content( $slug ) {
	$w = WP_Block_Patterns_Registry::get_instance()->get_registered( 'zhr-okreg/' . $slug );
	if ( ! $w ) {
		return '';
	}
	return preg_replace_callback(
		'#<!-- wp:pattern \{"slug":"zhr-okreg/([a-z0-9-]+)"\} /-->#',
		static function ( $m ) {
			$ref = zhr_okreg_synced_pattern( $m[1] );
			return $ref ? '<!-- wp:block {"ref":' . $ref . '} /-->' : zhr_okreg_pattern_content( $m[1] );
		},
		(string) $w['content']
	);
}

/**
 * Untouched sample content from the WordPress install (wp_install_defaults always creates it as ID 1–3): „Witaj,
 * świecie!”, „Przykładowa strona” and the „Polityka prywatności” draft. Only when nobody changed it: modified date = created
 * date, no revisions, default slug (English or Polish) and status, at most one (default) comment, the page is not
 * the front page or the posts page. The privacy policy draft only when the theme provides its own page instead.
 *
 * @return WP_Post[]
 */
function zhr_okreg_sample_content() {
	$defaults = array(
		1 => array( 'post', 'publish', array( 'hello-world', 'witaj-swiecie' ) ),
		2 => array( 'page', 'publish', array( 'sample-page', 'przykladowa-strona' ) ),
		3 => array( 'page', 'draft', array( 'privacy-policy', 'polityka-prywatnosci' ) ),
	);
	if ( '' === zhr_okreg_pattern_content( 'strona-polityka-prywatnosci' ) ) {
		unset( $defaults[3] );
	}
	$result = array();
	foreach ( $defaults as $id => $d ) {
		$p = get_post( $id );
		if ( $p && $d[0] === $p->post_type && $d[1] === $p->post_status && in_array( $p->post_name, $d[2], true )
			&& $p->post_modified_gmt === $p->post_date_gmt && ! wp_get_post_revisions( $id ) && (int) $p->comment_count <= 1
			&& ! in_array( $id, array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ), true ) ) {
			$result[] = $p;
		}
	}
	return $result;
}

/**
 * Creates missing synced patterns and missing starter pages (drafts). Overwrites nothing: a page with the given
 * slug (anywhere in the tree, any status except trash) stays unchanged. Moves untouched WordPress sample content
 * to the trash (zhr_okreg_sample_content()) before creating pages, because the Polish privacy policy draft
 * has the slug of a kit page.
 *
 * @return array{strony: string[], wzorce: string[], pominiete: string[], prywatnosc: bool, menu: bool, kosz: string[]}
 */
function zhr_okreg_create_pages() {
	$result = array(
		'strony'     => array(),
		'wzorce'     => array(),
		'pominiete'  => array(),
		'prywatnosc' => false,
		'menu'       => false,
		'kosz'       => array(),
	);
	foreach ( zhr_okreg_sample_content() as $p ) {
		if ( wp_trash_post( $p->ID ) ) {
			$result['kosz'][] = $p->post_title;
		}
	}
	foreach ( zhr_okreg_kit_synced_patterns() as $slug => $title ) {
		$content_html = zhr_okreg_pattern_content( $slug );
		if ( zhr_okreg_synced_pattern( $slug ) || '' === $content_html ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_content' => wp_slash( $content_html ), // wp_insert_post() strips slashes: without this \u002d\u002d (--) in block attributes loses „\”.
				'meta_input'   => array( '_zhr_okreg_wzorzec' => $slug ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$result['wzorce'][] = $title;
		}
	}
	zhr_okreg_synced_pattern( '', true ); // New synced patterns visible in the same request.
	$parents   = array();
	$new_items = array();
	foreach ( zhr_okreg_kit() as $slug => $s ) {
		list( $state, $existing ) = zhr_okreg_page_state( $slug );
		if ( 'brak' !== $state ) {
			$parents[ $slug ]      = $existing;
			$result['pominiete'][] = $s[0];
			continue;
		}
		$content_html = zhr_okreg_pattern_content( $s[1] );
		if ( '' === $content_html ) {
			$result['pominiete'][] = $s[0];
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $s[0],
				'post_name'    => $slug,
				'post_parent'  => '' !== $s[2] ? (int) ( $parents[ $s[2] ] ?? 0 ) : 0,
				'post_excerpt' => $s[4],
				'post_content' => wp_slash( $content_html ), // wp_insert_post() strips slashes: without this \u002d\u002d (--) in block attributes loses „\”.
				'menu_order'   => count( $result['strony'] ) + 1,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$result['pominiete'][] = $s[0];
			continue;
		}
		if ( '' !== $s[3] ) {
			update_post_meta( $id, '_wp_page_template', $s[3] );
		}
		$parents[ $slug ]   = $id;
		$result['strony'][] = $s[0];
		$new_items[]        = $slug;
	}
	// Breadcrumbs as in the menu: „Jak dołączyć” and „Gromady i drużyny” under „Dla rodziców”; URLs /dolacz/ and /jednostki/ unchanged.
	foreach ( array_intersect( array( 'dolacz', 'jednostki' ), $new_items ) as $slug ) {
		if ( ! empty( $parents['dla-rodzicow'] ) ) {
			update_post_meta( $parents[ $slug ], ZHR_OKREG_BREADCRUMB_PARENT_META, (int) $parents['dla-rodzicow'] );
		}
	}
	// Main menu, when the site has no block menu of its own: without it the header shows a list of all pages.
	// WordPress itself creates a fallback menu with just the „Lista stron” block; we fill that menu instead of adding a second one.
	$menus     = get_posts(
		array(
			'post_type'   => 'wp_navigation',
			'post_status' => array( 'publish', 'draft' ),
			'numberposts' => -1,
			'orderby'     => 'ID',
			'order'       => 'DESC',
		)
	);
	$fallbacks = array_filter( $menus, static fn( $m ) => in_array( trim( $m->post_content ), array( '', '<!-- wp:page-list /-->' ), true ) );
	if ( count( $fallbacks ) === count( $menus ) ) {
		$link = static function ( $slug, $label_text, $submenu = '' ) use ( $parents ) {
			if ( empty( $parents[ $slug ] ) ) {
				return '';
			}
			$a = wp_json_encode(
				array(
					'label' => $label_text,
					'type'  => 'page',
					'id'    => (int) $parents[ $slug ],
					'url'   => home_url( '/' . get_page_uri( (int) $parents[ $slug ] ) . '/' ),
					'kind'  => 'post-type',
				),
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);
			return '' === $submenu ? "<!-- wp:navigation-link $a /-->" : "<!-- wp:navigation-submenu $a -->$submenu<!-- /wp:navigation-submenu -->";
		};
		$menu = $link( 'dla-rodzicow', 'Dla rodziców', $link( 'dla-rodzicow', 'Dla rodziców' ) . $link( 'dolacz', 'Jak dołączyć' ) . $link( 'skladki', 'Składki' ) . $link( 'bezpieczenstwo-dzieci', 'Bezpieczeństwo dzieci' ) . $link( 'jednostki', 'Gromady i drużyny' ) )
			. $link( 'kalendarz', 'Kalendarz' )
			. $link( 'dla-instruktorow', 'Dla instruktorów', $link( 'dla-instruktorow', 'Dla instruktorów' ) . $link( 'dokumenty', 'Dokumenty' ) )
			. $link( '1-5procent', '1,5% podatku' ) . $link( 'kontakt', 'Kontakt' );
		if ( '' !== $menu ) {
			$result['menu'] = (bool) wp_insert_post(
				array(
					'ID'           => $menus ? $menus[0]->ID : 0,
					'post_type'    => 'wp_navigation',
					'post_status'  => 'publish',
					'post_title'   => 'Menu główne',
					'post_content' => wp_slash( $menu ),
				)
			);
		}
	}
	// Ustawienia → Prywatność: only when it points to no existing page.
	$current = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	// Empty or the default WordPress draft („Privacy Policy”, never published): we point it to the kit page.
	$default_value = $current && 'draft' === $current->post_status && 'privacy-policy' === $current->post_name;
	if ( ! empty( $parents['polityka-prywatnosci'] ) && ( ! $current || 'trash' === $current->post_status || $default_value ) && (int) ( $current->ID ?? 0 ) !== (int) $parents['polityka-prywatnosci'] ) {
		update_option( 'wp_page_for_privacy_policy', (int) $parents['polityka-prywatnosci'] );
		$result['prywatnosc'] = true;
	}
	return $result;
}

// The „Utwórz brakujące strony (szkice)” form on the settings screen.
add_action(
	'admin_post_zhr_okreg_utworz_strony',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Brak uprawnień.' ), 403 );
		}
		check_admin_referer( 'zhr_okreg_utworz_strony' );
		$w = zhr_okreg_create_pages();
		set_transient( 'zhr_okreg_kit_wynik_' . get_current_user_id(), $w, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=zhr-okreg&kit=1' ) );
		exit;
	}
);
