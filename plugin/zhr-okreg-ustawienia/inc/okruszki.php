<?php
/**
 * Rodzic w okruszkach: strona może pokazywać w okruszkach innego rodzica niż w drzewie stron (adres bez zmian),
 * np. „Strona główna › Dla rodziców › Jak dołączyć” przy adresie /dolacz/. Meta strony, pole w panelu dokumentu
 * edytora; używane przez blok „Okruszki” (rdzeń) i — gdy działa Yoast SEO — przez jego okruszki i JSON-LD.
 * Brak meta albo nieprawidłowa strona = prawdziwy rodzic (jak dotąd).
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

const ZHR_OKREG_RODZIC_OKRUSZKOW = '_zhr_okreg_rodzic_okruszkow';

add_action(
	'init',
	static function () {
		register_post_meta(
			'page',
			ZHR_OKREG_RODZIC_OKRUSZKOW,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static fn( $dozwolone, $klucz, $post_id ) => current_user_can( 'edit_post', $post_id ),
			)
		);
	}
);

/**
 * Rodzic w okruszkach strony: opublikowana strona, nie ona sama, nie jej potomek, nie strona główna. 0 = brak.
 *
 * @param int $post_id Strona.
 * @return int
 */
function zhr_okreg_rodzic_okruszkow( $post_id ) {
	$post_id = (int) $post_id;
	$r       = $post_id ? (int) get_post_meta( $post_id, ZHR_OKREG_RODZIC_OKRUSZKOW, true ) : 0;
	$p       = $r ? get_post( $r ) : null;
	if ( ! $p || 'page' !== $p->post_type || 'publish' !== $p->post_status || $r === $post_id
		|| (int) get_option( 'page_on_front' ) === $r || in_array( $post_id, array_map( 'intval', get_post_ancestors( $p ) ), true ) ) {
		return 0;
	}
	return $r;
}

/**
 * Podmienia przodków strony w liście okruszków na ślad do rodzica okruszków (jego przodkowie + on). Nowe pozycje
 * wchodzą w miejsce pierwszego przodka, a bez przodków — przed bieżącą stroną (albo na koniec).
 *
 * @param array    $pozycje   Okruszki (format rdzenia albo Yoasta).
 * @param int      $post_id   Bieżąca strona.
 * @param callable $id_pozycji fn( pozycja ) => ID strony albo 0.
 * @param callable $pozycja   fn( ID ) => nowa pozycja.
 * @return array
 */
function zhr_okreg_okruszki_podmien( $pozycje, $post_id, $id_pozycji, $pozycja ) {
	$rodzic = zhr_okreg_rodzic_okruszkow( $post_id );
	if ( ! $rodzic || ! is_array( $pozycje ) ) {
		return $pozycje;
	}
	$przodkowie = array_map( 'intval', get_post_ancestors( $post_id ) );
	$wynik      = array();
	$wstaw      = null;
	foreach ( $pozycje as $p ) {
		$id = (int) $id_pozycji( $p );
		if ( in_array( $id, $przodkowie, true ) || $id === (int) $post_id ) {
			$wstaw ??= count( $wynik );
			if ( $id !== (int) $post_id ) {
				continue;
			}
		}
		$wynik[] = $p;
	}
	$slad = array_map( $pozycja, array_merge( array_reverse( get_post_ancestors( $rodzic ) ), array( $rodzic ) ) );
	array_splice( $wynik, $wstaw ?? count( $wynik ), 0, $slad );
	return $wynik;
}

// Blok „Okruszki” (rdzeń): pozycje to adresy; bieżąca strona — pozycja bez adresu na końcu.
add_filter(
	'block_core_breadcrumbs_items',
	static function ( $pozycje ) {
		$post_id = is_page() ? get_queried_object_id() : 0;
		if ( ! $post_id ) {
			return $pozycje;
		}
		$adresy = array();
		foreach ( get_post_ancestors( $post_id ) as $a ) {
			$adresy[ get_permalink( $a ) ] = (int) $a;
		}
		$ostatnia = array_key_last( (array) $pozycje );
		return zhr_okreg_okruszki_podmien(
			$pozycje,
			$post_id,
			static function ( $p ) use ( $adresy, $post_id, $pozycje, $ostatnia ) {
				if ( isset( $p['url'] ) ) {
					return $adresy[ $p['url'] ] ?? 0;
				}
				return $p === $pozycje[ $ostatnia ] ? $post_id : 0;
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

// Yoast SEO: okruszki i BreadcrumbList w JSON-LD z tego samego filtra; bieżąca strona = ostatnia pozycja z „id”.
add_filter(
	'wpseo_breadcrumb_links',
	static function ( $pozycje ) {
		$ostatnia = is_array( $pozycje ) && $pozycje ? end( $pozycje ) : array();
		$post_id  = (int) ( $ostatnia['id'] ?? 0 );
		if ( ! $post_id || 'page' !== get_post_type( $post_id ) ) {
			return $pozycje;
		}
		return zhr_okreg_okruszki_podmien(
			$pozycje,
			$post_id,
			static fn( $p ) => (int) ( $p['id'] ?? 0 ),
			static function ( $id ) {
				$tytul = (string) get_post_meta( $id, '_yoast_wpseo_bctitle', true ); // Tytuł w okruszkach z Yoasta, gdy ustawiony.
				return array(
					'url'  => get_permalink( $id ),
					'text' => '' !== $tytul ? $tytul : get_the_title( $id ),
					'id'   => $id,
				);
			}
		);
	}
);

// Edytor: pole „Rodzic w okruszkach” w panelu dokumentu strony.
add_action(
	'enqueue_block_editor_assets',
	static function () {
		$plik = plugin_dir_path( __DIR__ ) . 'assets/okruszki.js';
		wp_enqueue_script( 'zhr-okreg-okruszki', plugins_url( 'assets/okruszki.js', __DIR__ ), array( 'wp-plugins', 'wp-editor', 'wp-components', 'wp-data', 'wp-core-data', 'wp-element', 'wp-html-entities' ), (string) filemtime( $plik ), true );
	}
);
