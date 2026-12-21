<?php
/**
 * Data for the „żadna strona szersza niż okno” test (bin/testy/szerokosc.mjs), local only:
 *   wp eval-file szeroka-tabela.php        — starter kit + wide codes sheet (5 columns, no Google) + page
 *                                             /test-szeroka-tabela/ with wide tables in columns;
 *   wp eval-file szeroka-tabela.php usun   — cleanup (the starter kit stays: remove it separately before test-strony.php).
 * Fictional data.
 *
 * @package zhr-okreg
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- skrypt testowy.
$address   = 'https://docs.google.com/spreadsheets/d/e/2PACX-test-szerokosc/pubhtml';
$key       = 'zhr_okreg_arkusz_' . md5( zhr_okreg_sheet_csv_url( $address ) );
$page_item = get_page_by_path( 'test-szeroka-tabela' );
$o         = get_option( ZHR_OKREG_OPTION, array() );
$deleting  = in_array( 'usun', $args ?? array(), true );

if ( $deleting ) {
	if ( $page_item ) {
		wp_delete_post( $page_item->ID, true );
	}
	delete_transient( $key );
	delete_option( $key );
	if ( ( $o['arkusz_kody'] ?? '' ) === $address ) {
		unset( $o['arkusz_kody'] );
		update_option( ZHR_OKREG_OPTION, $o );
	}
	WP_CLI::success( 'removed' );
	return;
}

zhr_okreg_create_pages();
foreach ( get_posts(
	array(
		'post_type'   => 'page',
		'post_status' => 'draft',
		'numberposts' => -1,
	)
) as $p ) {
	if ( $p->ID > 3 ) {
		wp_publish_post( $p->ID );
	}
}
$o['arkusz_kody'] = $address;
update_option( ZHR_OKREG_OPTION, $o );
$rows = array( array( 'Hufiec', 'Jednostka', 'Kod do zeznania PIT', 'Miejscowość zbiórek', 'Uwagi dla darczyńców' ) );
for ( $i = 1; $i <= 6; $i++ ) {
	$rows[] = array( "Hufiec Przykładowy $i", "$i Przykładowa Drużyna Harcerzy „Przykładowych”", "PRZYKŁAD-000$i-KODJEDNOSTKI", 'Przykładowo Wielkie Przedmieście', 'Wpłaty przekazywane na obóz letni i sprzęt' );
}
$data = array(
	'wiersze' => $rows,
	'czas'    => time(),
);
update_option( $key, $data, false );
set_transient( $key, $data, DAY_IN_SECONDS );

$cell_html    = str_repeat( '<td>Przykładowa długa wartość</td>', 8 );
$content_html = '<!-- wp:columns {"className":"zo-kolumny-odwrocone"} --><div class="wp-block-columns zo-kolumny-odwrocone">'
	. '<!-- wp:column {"width":"34%"} --><div class="wp-block-column" style="flex-basis:34%"><!-- wp:pattern {"slug":"zhr-okreg/karta-pit"} /--></div><!-- /wp:column -->'
	. '<!-- wp:column {"width":"66%"} --><div class="wp-block-column" style="flex-basis:66%">'
	. '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->'
	. '<!-- wp:table --><figure class="wp-block-table"><table><thead><tr>' . str_repeat( '<th>Kolumna nagłówka</th>', 8 ) . '</tr></thead><tbody><tr>' . $cell_html . '</tr></tbody></table><figcaption class="wp-element-caption">Szeroka tabela</figcaption></figure><!-- /wp:table -->'
	. '</div><!-- /wp:column --></div><!-- /wp:columns -->'
	. '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'
	. '<!-- wp:html --><table><tr>' . $cell_html . '</tr></table><!-- /wp:html -->'
	. '</div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><p>Druga kolumna.</p></div><!-- /wp:column --></div><!-- /wp:columns -->';
$new_page     = wp_insert_post(
	array(
		'ID'           => $page_item ? $page_item->ID : 0,
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Test szerokiej tabeli',
		'post_name'    => 'test-szeroka-tabela',
		'post_content' => $content_html,
	)
);
WP_CLI::success( "page $new_page, codes sheet: 5 columns" );
