<?php
/**
 * Starter kit test (wp eval-file): the „Utwórz brakujące strony” button creates drafts and synced patterns,
 * creates nothing the second time, does not overwrite an existing page, sets the privacy policy page only when empty,
 * trashes only untouched WordPress sample content (ID 1–3).
 * After the test it removes what it created and restores the privacy setting and rows ID 1–3 with comments. Result: „OK n” or an exception.
 *
 * @package zhr-okreg-ustawienia
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}
$n        = 0;
$ok       = static function ( $condition, $description ) use ( &$n ) {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $description ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- test w WP-CLI.
	}
	++$n;
};
$ids      = static fn( $type_name ) => get_posts(
	array(
		'post_type'   => $type_name,
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
$pages_0  = $ids( 'page' );
$blocks_0 = $ids( 'wp_block' );
$nav_0    = $ids( 'wp_navigation' );
$privacy  = get_option( 'wp_page_for_privacy_policy' );
$own      = 0;
// WordPress sample content (ID 1–3): copy of rows to restore, then a state controlled by the test.
global $wpdb;
$rows         = array();
$comment_list = $wpdb->get_results( "SELECT * FROM {$wpdb->comments} WHERE comment_post_ID = 1", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- test: kopia wierszy.
$samples      = array(
	1 => array( 'post', 'publish', 'hello-world', 'Hello world!' ),
	2 => array( 'page', 'publish', 'przykladowa-strona', 'Przykładowa strona' ),
	3 => array( 'page', 'draft', 'privacy-policy', 'Privacy Policy' ),
);
$versions_0   = array_merge( ...array_map( static fn( $id ) => array_keys( wp_get_post_revisions( $id ) ), array( 1, 2, 3 ) ) );
$restore      = static function () use ( &$rows, $comment_list, $wpdb, $versions_0 ) {
	foreach ( $rows as $id => $w ) {
		// Trash saves a revision (wp_save_post_revision) — we delete revisions created in the test.
		foreach ( array_diff( array_keys( wp_get_post_revisions( $id ) ), $versions_0 ) as $r ) {
			wp_delete_post_revision( $r );
		}
		$wpdb->replace( $wpdb->posts, $w ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- test: przywrócenie wiersza.
		foreach ( array( '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug', '_wp_trash_meta_comments_status' ) as $k ) {
			delete_post_meta( $id, $k );
		}
		clean_post_cache( $id );
	}
	foreach ( $comment_list as $c ) {
		$wpdb->replace( $wpdb->comments, $c ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- test: przywrócenie komentarza.
		delete_comment_meta( (int) $c['comment_ID'], '_wp_trash_meta_status' );
		delete_comment_meta( (int) $c['comment_ID'], '_wp_trash_meta_time' );
		clean_comment_cache( (int) $c['comment_ID'] );
	}
};
try {
	foreach ( $samples as $pid => $d ) {
		$w = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $pid ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- test: kopia wiersza.
		if ( $w ) {
			$rows[ $pid ] = $w;
			// Untouched: modified date = created date; page ID 2 „modified” by the district (later modified date).
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- test: stan kontrolowany.
				$wpdb->posts,
				array(
					'post_type'         => $d[0],
					'post_status'       => $d[1],
					'post_name'         => $d[2],
					'post_title'        => $d[3],
					'post_modified'     => $w['post_date'],
					'post_modified_gmt' => 2 === $pid ? gmdate( 'Y-m-d H:i:s', strtotime( $w['post_date_gmt'] . ' +1 day' ) ) : $w['post_date_gmt'],
				),
				array( 'ID' => $pid )
			);
			clean_post_cache( $pid );
		}
	}
	// Existing „dolacz” moved to another slug for the test (directly in the DB, no revision) — the kit will create a new one.
	list( , $join_0 ) = zhr_okreg_page_state( 'dolacz' );
	if ( $join_0 ) {
		$wpdb->update( $wpdb->posts, array( 'post_name' => 'dolacz-test-kitu' ), array( 'ID' => $join_0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- test: przywracane w finally.
		clean_post_cache( $join_0 );
	}
	$samples_ok = 3 === count( $rows ) && ! array_filter( array( 1, 2, 3 ), static fn( $id ) => ( 2 !== $id && wp_get_post_revisions( $id ) ) || in_array( $id, array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ), true ) );
	// Fresh WordPress install: the setting points to the default „Privacy Policy” draft — the kit must replace it with its own page.
	$default_value = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'draft',
			'post_name'   => 'privacy-policy',
			'post_title'  => 'Privacy Policy',
		)
	);
	update_option( 'wp_page_for_privacy_policy', $default_value );
	// An existing page with a kit slug (content written by the district) must not be overwritten.
	list( $state, $existing ) = zhr_okreg_page_state( 'skladki' );
	if ( 'brak' === $state ) {
		$own      = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => 'skladki',
				'post_title'   => 'Składki okręgu',
				'post_content' => '<!-- wp:paragraph --><p>Treść okręgu</p><!-- /wp:paragraph -->',
			)
		);
		$existing = $own;
	}
	$before = get_post( $existing )->post_content;

	$w1     = zhr_okreg_create_pages();
	$broken = array_filter(
		get_posts(
			array(
				'post_type'   => array( 'page', 'wp_block', 'wp_navigation' ),
				'post_status' => 'any',
				'numberposts' => -1,
			)
		),
		static fn( $p ) => 1 === preg_match( '/(?<!\\\\)u002d/', $p->post_content )
	);
	$ok( array() === $broken, 'kit: attributes with „--” saved with a backslash (\\u002d), not „u002d”' );
	$ok( in_array( 'Składki', $w1['pominiete'], true ) || in_array( 'Składki okręgu', $w1['pominiete'], true ) || ! in_array( 'Składki', $w1['strony'], true ), 'existing page skipped' );
	$ok( get_post( $existing )->post_content === $before, 'existing page unchanged' );
	$ok( count( $w1['strony'] ) + count( $w1['pominiete'] ) === count( zhr_okreg_kit() ), 'every kit page: created or skipped' );
	if ( $samples_ok && (int) get_post( 1 )->comment_count <= 1 ) {
		$ok( array( 'Hello world!', 'Privacy Policy' ) === $w1['kosz'], 'trash: untouched „Hello world!” and privacy policy draft in the report' );
		$ok( 'trash' === get_post_status( 1 ) && 'trash' === get_post_status( 3 ), 'trash: untouched content in the trash' );
		$ok( 'publish' === get_post_status( 2 ), 'trash: modified „Przykładowa strona” stays' );
		$ok( ! in_array( 'Polityka prywatności', $w1['pominiete'], true ) || 'polityka-prywatnosci' !== $rows[3]['post_name'], 'trash: Polish policy draft does not block the kit page' );
	}
	$new_items = array_diff( $ids( 'page' ), $pages_0, array( $own, $default_value ) );
	$ok( count( $new_items ) === count( $w1['strony'] ), 'number of new pages = report' );
	foreach ( $new_items as $new_id ) {
		$p = get_post( $new_id );
		$ok( 'draft' === $p->post_status && '' !== trim( $p->post_content ), "draft with content: {$p->post_name}" );
		$ok( ! str_contains( $p->post_content, 'wp:pattern' ), "patterns expanded: {$p->post_name}" );
		$ok( '' === trim( $p->post_content ) || null !== parse_blocks( $p->post_content ), "blocks: {$p->post_name}" );
	}
	foreach ( array_keys( zhr_okreg_kit_synced_patterns() ) as $pattern ) {
		$ok( zhr_okreg_synced_pattern( $pattern, true ) > 0, "synced pattern: $pattern" );
	}
	$front_page = get_posts(
		array(
			'post_type'     => 'page',
			'post_name__in' => array( 'strona-glowna' ),
			'post_status'   => 'any',
			'numberposts'   => 1,
		)
	);
	if ( $front_page && in_array( $front_page[0]->ID, $new_items, true ) ) {
		$ok( str_contains( $front_page[0]->post_content, '<!-- wp:block {"ref":' . zhr_okreg_synced_pattern( 'pas-1-5-procent' ) . '} /-->' ), 'home page uses the synced pattern „Pas 1,5%”' );
	}
	$pp = get_posts(
		array(
			'post_type'     => 'page',
			'post_name__in' => array( 'polityka-prywatnosci' ),
			'post_status'   => 'any',
			'numberposts'   => 1,
		)
	);
	$ok( (int) get_option( 'wp_page_for_privacy_policy' ) === $pp[0]->ID, 'privacy policy page in the privacy settings' );
	$d = get_posts(
		array(
			'post_type'     => 'page',
			'post_name__in' => array( 'deklaracja-dostepnosci' ),
			'post_status'   => 'any',
			'numberposts'   => 1,
		)
	);
	if ( in_array( $d[0]->ID, $new_items, true ) ) {
		$h = do_blocks( $d[0]->post_content );
		foreach ( array( 'a11y-wstep', 'a11y-podmiot', 'a11y-zakres', 'a11y-url', 'a11y-status', 'a11y-data-publikacja', 'a11y-data-aktualizacja', 'a11y-data-sporzadzenie', 'a11y-data-przeglad', 'a11y-procedura', 'a11y-architektura', 'a11y-komunikacja' ) as $a ) {
			$ok( 1 === substr_count( $h, 'id="' . $a . '"' ), "accessibility statement: $a once" );
		}
	}

	$parents_found = get_posts(
		array(
			'post_type'     => 'page',
			'post_name__in' => array( 'dla-rodzicow', 'dolacz' ),
			'post_status'   => 'any',
			'orderby'       => 'name',
			'order'         => 'ASC',
		)
	);
	$ok( 2 === count( $parents_found ) && in_array( $parents_found[1]->ID, $new_items, true ), 'breadcrumbs: new „Jak dołączyć” and „Dla rodziców” exist' );
	if ( 2 === count( $parents_found ) ) {
		$ok( (int) get_post_meta( $parents_found[1]->ID, ZHR_OKREG_BREADCRUMB_PARENT_META, true ) === (int) $parents_found[0]->ID && 0 === (int) $parents_found[1]->post_parent, 'breadcrumbs: „Jak dołączyć” under „Dla rodziców”, URL without parent' );
	}
	$ok( count( array_diff( $ids( 'wp_navigation' ), $nav_0 ) ) <= 1, 'main menu: at most one new' );
	$ok( $w1['menu'] || array_filter( $nav_0, static fn( $m ) => ! in_array( trim( get_post( $m )->post_content ), array( '', '<!-- wp:page-list /-->' ), true ) ), 'main menu created when the site had only a fallback menu or none' );

	// Second click: nothing new.
	$pages_1  = $ids( 'page' );
	$blocks_1 = $ids( 'wp_block' );
	$w2       = zhr_okreg_create_pages();
	$ok( array() === $w2['strony'] && array() === $w2['wzorce'] && ! $w2['menu'] && array() === $w2['kosz'], 'idempotence: empty report' );
	$ok( $ids( 'page' ) === $pages_1 && $ids( 'wp_block' ) === $blocks_1, 'idempotence: no new posts' );
} finally {
	foreach ( array_merge( array_diff( $ids( 'page' ), $pages_0 ), array_diff( $ids( 'wp_block' ), $blocks_0 ), array_diff( $ids( 'wp_navigation' ), $nav_0 ) ) as $delete_id ) {
		wp_delete_post( $delete_id, true );
	}
	update_option( 'wp_page_for_privacy_policy', $privacy );
	$restore();
	if ( ! empty( $join_0 ) ) {
		$wpdb->update( $wpdb->posts, array( 'post_name' => 'dolacz' ), array( 'ID' => $join_0 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- test: przywrócenie.
		clean_post_cache( $join_0 );
	}
}
WP_CLI::success( "OK $n" );
