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
$adres    = 'https://docs.google.com/spreadsheets/d/e/2PACX-test-szerokosc/pubhtml';
$klucz    = 'zhr_okreg_arkusz_' . md5( zhr_okreg_arkusz_csv_url( $adres ) );
$strona   = get_page_by_path( 'test-szeroka-tabela' );
$o        = get_option( ZHR_OKREG_OPCJA, array() );
$usuwanie = in_array( 'usun', $args ?? array(), true );

if ( $usuwanie ) {
	if ( $strona ) {
		wp_delete_post( $strona->ID, true );
	}
	delete_transient( $klucz );
	delete_option( $klucz );
	if ( ( $o['arkusz_kody'] ?? '' ) === $adres ) {
		unset( $o['arkusz_kody'] );
		update_option( ZHR_OKREG_OPCJA, $o );
	}
	WP_CLI::success( 'usunięto' );
	return;
}

zhr_okreg_utworz_strony();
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
$o['arkusz_kody'] = $adres;
update_option( ZHR_OKREG_OPCJA, $o );
$wiersze = array( array( 'Hufiec', 'Jednostka', 'Kod do zeznania PIT', 'Miejscowość zbiórek', 'Uwagi dla darczyńców' ) );
for ( $i = 1; $i <= 6; $i++ ) {
	$wiersze[] = array( "Hufiec Przykładowy $i", "$i Przykładowa Drużyna Harcerzy „Przykładowych”", "PRZYKŁAD-000$i-KODJEDNOSTKI", 'Przykładowo Wielkie Przedmieście', 'Wpłaty przekazywane na obóz letni i sprzęt' );
}
$dane = array(
	'wiersze' => $wiersze,
	'czas'    => time(),
);
update_option( $klucz, $dane, false );
set_transient( $klucz, $dane, DAY_IN_SECONDS );

$kom   = str_repeat( '<td>Przykładowa długa wartość</td>', 8 );
$tresc = '<!-- wp:columns {"className":"zo-kolumny-odwrocone"} --><div class="wp-block-columns zo-kolumny-odwrocone">'
	. '<!-- wp:column {"width":"34%"} --><div class="wp-block-column" style="flex-basis:34%"><!-- wp:pattern {"slug":"zhr-okreg/karta-pit"} /--></div><!-- /wp:column -->'
	. '<!-- wp:column {"width":"66%"} --><div class="wp-block-column" style="flex-basis:66%">'
	. '<!-- wp:zhr-okreg/arkusz {"zrodlo":"arkusz_kody"} /-->'
	. '<!-- wp:table --><figure class="wp-block-table"><table><thead><tr>' . str_repeat( '<th>Kolumna nagłówka</th>', 8 ) . '</tr></thead><tbody><tr>' . $kom . '</tr></tbody></table><figcaption class="wp-element-caption">Szeroka tabela</figcaption></figure><!-- /wp:table -->'
	. '</div><!-- /wp:column --></div><!-- /wp:columns -->'
	. '<!-- wp:columns --><div class="wp-block-columns"><!-- wp:column --><div class="wp-block-column">'
	. '<!-- wp:html --><table><tr>' . $kom . '</tr></table><!-- /wp:html -->'
	. '</div><!-- /wp:column --><!-- wp:column --><div class="wp-block-column"><p>Druga kolumna.</p></div><!-- /wp:column --></div><!-- /wp:columns -->';
$nowa  = wp_insert_post(
	array(
		'ID'           => $strona ? $strona->ID : 0,
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Test szerokiej tabeli',
		'post_name'    => 'test-szeroka-tabela',
		'post_content' => $tresc,
	)
);
WP_CLI::success( "strona $nowa, arkusz kodów: 5 kolumn" );
