<?php
/**
 * Breadcrumb parent: a page can show a different parent in the breadcrumbs than in the page tree (URL unchanged),
 * e.g. „Strona główna › Dla rodziców › Jak dołączyć” for the URL /dolacz/. Page meta, a field in the editor document
 * panel; used by the „Okruszki” block (core) and, when Yoast SEO is active, by its breadcrumbs and JSON-LD.
 * No meta = the page of the menu group the page belongs to, so breadcrumbs and menu say the same; not in the menu = the real parent.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

const ZHR_OKREG_RODZIC_OKRUSZKOW       = '_zhr_okreg_rodzic_okruszkow';
const ZHR_OKREG_BREADCRUMB_PARENT_META = ZHR_OKREG_RODZIC_OKRUSZKOW;

add_action(
	'init',
	static function () {
		register_post_meta(
			'page',
			ZHR_OKREG_BREADCRUMB_PARENT_META,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
			)
		);
	}
);

/**
 * Breadcrumb parent of a page (meta, otherwise the menu group): a published page, not the page itself, not its descendant,
 * not the front page. 0 = none.
 *
 * @param int $post_id Page.
 * @return int
 */
function zhr_okreg_breadcrumb_parent( $post_id ) {
	$post_id = (int) $post_id;
	$r       = $post_id ? (int) get_post_meta( $post_id, ZHR_OKREG_BREADCRUMB_PARENT_META, true ) : 0;
	$r       = $r ? $r : (int) ( zhr_okreg_section( $post_id )['strona'] ?? 0 );
	$p       = $r ? get_post( $r ) : null;
	if ( ! $p || 'page' !== $p->post_type || 'publish' !== $p->post_status || $r === $post_id
		|| (int) get_option( 'page_on_front' ) === $r || in_array( $post_id, array_map( 'intval', get_post_ancestors( $p ) ), true ) ) {
		return 0;
	}
	return $r;
}

/**
 * Replaces the page ancestors in the breadcrumb list with the trail to the breadcrumb parent (its ancestors + itself).
 * New items take the place of the first ancestor, and without ancestors go before the current page (or at the end).
 *
 * @param array    $entries   Breadcrumbs (core or Yoast format).
 * @param int      $post_id   Current page.
 * @param callable $item_id fn( item ) => page ID or 0.
 * @param callable $item   fn( ID ) => new item.
 * @return array
 */
function zhr_okreg_breadcrumbs_replace( $entries, $post_id, $item_id, $item ) {
	$parent_page = zhr_okreg_breadcrumb_parent( $post_id );
	if ( ! $parent_page || ! is_array( $entries ) ) {
		return $entries;
	}
	$ancestors = array_map( 'intval', get_post_ancestors( $post_id ) );
	$result    = array();
	$insert    = null;
	foreach ( $entries as $p ) {
		$id = (int) $item_id( $p );
		if ( in_array( $id, $ancestors, true ) || $id === (int) $post_id ) {
			$insert ??= count( $result );
			if ( $id !== (int) $post_id ) {
				continue;
			}
		}
		$result[] = $p;
	}
	$trail = array_map( $item, array_merge( array_reverse( get_post_ancestors( $parent_page ) ), array( $parent_page ) ) );
	array_splice( $result, $insert ?? count( $result ), 0, $trail );
	return $result;
}

// „Okruszki” block (core): items are URLs; the current page is an item without a URL at the end.
add_filter(
	'block_core_breadcrumbs_items',
	static function ( $entries ) {
		$post_id = is_page() ? get_queried_object_id() : 0;
		if ( ! $post_id ) {
			return $entries;
		}
		$addresses = array();
		foreach ( get_post_ancestors( $post_id ) as $a ) {
			$addresses[ get_permalink( $a ) ] = (int) $a;
		}
		$last = array_key_last( (array) $entries );
		return zhr_okreg_breadcrumbs_replace(
			$entries,
			$post_id,
			static function ( $p ) use ( $addresses, $post_id, $entries, $last ) {
				if ( isset( $p['url'] ) ) {
					return $addresses[ $p['url'] ] ?? 0;
				}
				return $p === $entries[ $last ] ? $post_id : 0;
			},
			static fn( $id ) => array(
				'label'      => get_the_title( $id ),
				'url'        => get_permalink( $id ),
				'allow_html' => true,
			)
		);
	},
	20
);

// Yoast SEO: breadcrumbs and BreadcrumbList in JSON-LD come from the same filter; current page = last item with „id”.
add_filter(
	'wpseo_breadcrumb_links',
	static function ( $entries ) {
		$last    = is_array( $entries ) && $entries ? end( $entries ) : array();
		$post_id = (int) ( $last['id'] ?? 0 );
		if ( ! $post_id || 'page' !== get_post_type( $post_id ) ) {
			return $entries;
		}
		return zhr_okreg_breadcrumbs_replace(
			$entries,
			$post_id,
			static fn( $p ) => (int) ( $p['id'] ?? 0 ),
			static function ( $id ) {
				$title = (string) get_post_meta( $id, '_yoast_wpseo_bctitle', true ); // Breadcrumb title from Yoast, when set.
				return array(
					'url'  => get_permalink( $id ),
					'text' => '' !== $title ? $title : get_the_title( $id ),
					'id'   => $id,
				);
			}
		);
	}
);

// Editor: the „Rodzic w okruszkach” field in the page document panel.
add_action(
	'enqueue_block_editor_assets',
	static function () {
		$file = plugin_dir_path( __DIR__ ) . 'assets/breadcrumbs.js';
		wp_enqueue_script( 'zhr-okreg-okruszki', plugins_url( 'assets/breadcrumbs.js', __DIR__ ), array( 'wp-plugins', 'wp-editor', 'wp-components', 'wp-data', 'wp-core-data', 'wp-element', 'wp-html-entities' ), (string) filemtime( $file ), true );
	}
);
