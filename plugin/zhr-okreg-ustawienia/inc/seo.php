<?php
/**
 * SEO without an SEO plugin: Organization structured data (front page), Open Graph, noindex for search results.
 * When Yoast SEO or Rank Math is active, the plugin does not duplicate their tags.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

/** Whether an SEO plugin that outputs JSON-LD and Open Graph itself is active. */
function zhr_okreg_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'RANK_MATH_VERSION' );
}

/**
 * Organization data (schema.org) from the district settings.
 *
 * @return array
 */
function zhr_okreg_organization() {
	$o    = zhr_okreg_settings();
	$get  = static fn( $k ) => trim( (string) ( $o[ $k ] ?? '' ) );
	$krs  = preg_replace( '/\D/', '', $get( 'krs_wlasny' ) );
	$d    = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Organization',
		'name'     => '' !== $get( 'nazwa_pelna' ) ? $get( 'nazwa_pelna' ) : get_bloginfo( 'name' ),
		'url'      => home_url( '/' ),
	);
	$logo = (int) get_theme_mod( 'custom_logo' );
	if ( $logo && wp_get_attachment_image_url( $logo, 'full' ) ) {
		$d['logo'] = wp_get_attachment_image_url( $logo, 'full' );
	}
	if ( '' !== $get( 'adres' ) ) {
		$d['address'] = array(
			'@type'          => 'PostalAddress',
			'streetAddress'  => $get( 'adres' ),
			'addressCountry' => 'PL',
		);
	}
	if ( '' !== $get( 'email' ) ) {
		$d['email'] = $get( 'email' );
	}
	if ( '' !== $get( 'telefon' ) ) {
		$d['telephone'] = $get( 'telefon' );
	}
	if ( '' !== $get( 'nip' ) ) {
		$d['taxID'] = $get( 'nip' );
	}
	$id = array();
	if ( '' !== $krs ) {
		$id[] = array(
			'@type'      => 'PropertyValue',
			'propertyID' => 'KRS',
			'value'      => $krs,
		);
	}
	if ( '' !== $get( 'regon' ) ) {
		$id[] = array(
			'@type'      => 'PropertyValue',
			'propertyID' => 'REGON',
			'value'      => $get( 'regon' ),
		);
	}
	if ( $id ) {
		$d['identifier'] = $id;
	}
	if ( '' === $krs ) { // District without its own registry entry: a local organisational unit of ZHR.
		$d['parentOrganization'] = array(
			'@type'      => 'Organization',
			'name'       => 'Związek Harcerstwa Rzeczypospolitej',
			'url'        => 'https://zhr.pl/',
			'identifier' => array(
				'@type'      => 'PropertyValue',
				'propertyID' => 'KRS',
				'value'      => ZHR_OKREG_KRS_ZHR,
			),
		);
	}
	$profile = array_values( array_filter( array_map( $get, array( 'facebook', 'instagram', 'youtube' ) ) ) );
	if ( $profile ) {
		$d['sameAs'] = $profile;
	}
	return $d;
}

add_action(
	'wp_head',
	static function () {
		if ( zhr_okreg_has_seo_plugin() ) {
			return;
		}
		if ( is_front_page() ) {
			echo '<script type="application/ld+json"' . ( zhr_okreg_skip_rocket_loader() ? ' data-cfasync="false"' : '' ) . '>' . wp_json_encode( zhr_okreg_organization(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n";
		}
		$title       = is_singular() && ! is_front_page() ? single_post_title( '', false ) : get_bloginfo( 'name' );
		$description = is_singular() && has_excerpt() ? get_the_excerpt() : get_bloginfo( 'description' );
		$image       = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : '';
		if ( ! $image && get_theme_mod( 'custom_logo' ) ) {
			$image = (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
		}
		$url  = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$meta = array(
			'og:type'      => is_front_page() ? 'website' : 'article',
			'og:locale'    => 'pl_PL',
			'og:site_name' => get_bloginfo( 'name' ),
			'og:title'     => $title,
			'og:url'       => $url,
		);
		if ( '' !== trim( (string) $description ) ) {
			$meta['og:description'] = wp_strip_all_tags( (string) $description );
		}
		if ( $image ) {
			$meta['og:image'] = $image;
		}
		foreach ( $meta as $k => $v ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $k ), esc_attr( $v ) );
		}
		if ( '' !== trim( (string) $description ) ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_strip_all_tags( (string) $description ) ) );
		}
	},
	5
);

// Search results are kept out of search engine indexes (like 404).
add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( is_search() && ! zhr_okreg_has_seo_plugin() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);
