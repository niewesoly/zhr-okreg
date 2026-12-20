<?php
/**
 * Kit startowy: tworzenie brakujących stron (szkice) z wzorców motywu i wzorców synchronizowanych.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

/**
 * Strony startowe: slug => [tytuł, wzorzec motywu, slug rodzica, szablon, zajawka]. Rodzic zawsze przed dziećmi.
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

/** Wzorce synchronizowane (wp_block) tworzone przez kit: wzorzec motywu => tytuł. */
function zhr_okreg_kit_synchronizowane() {
	return array(
		'pas-1-5-procent' => 'Pas 1,5%',
		'partnerzy'       => 'Logotypy partnerów',
		'kontakt-skrot'   => 'Kontakt – skrót',
	);
}

/**
 * Identyfikator wzorca synchronizowanego utworzonego z danego wzorca motywu (0 = brak). Motyw wstawia wtedy odwołanie
 * zamiast własnej treści, więc zmiana w jednym miejscu działa na całej stronie.
 *
 * @param string $wzorzec  Slug wzorca motywu bez prefiksu.
 * @param bool   $odswiez Czy przeczytać mapę z bazy ponownie (po utworzeniu wzorców).
 * @return int
 */
function zhr_okreg_synchronizowany( $wzorzec, $odswiez = false ) {
	static $mapa = null;
	if ( null === $mapa || $odswiez ) {
		$mapa = array();
		$q    = get_posts(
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
			$k          = (string) get_post_meta( $p->ID, '_zhr_okreg_wzorzec', true );
			$mapa[ $k ] = $mapa[ $k ] ?? $p->ID;
		}
		// Wzorzec synchronizowany zrobiony poza kitem (np. przy migracji, bez znacznika): po tytule z kitu albo klasie bloku.
		$brak = array_diff_key( zhr_okreg_kit_synchronizowane(), $mapa );
		if ( $brak ) {
			$znaczniki = array( 'partnerzy' => 'zo-partnerzy' );
			foreach ( get_posts(
				array(
					'post_type'   => 'wp_block',
					'post_status' => 'publish',
					'numberposts' => 50,
					'orderby'     => 'ID',
					'order'       => 'ASC',
				)
			) as $p ) {
				foreach ( $brak as $k => $tytul ) {
					if ( ! isset( $mapa[ $k ] ) && ( $tytul === $p->post_title || ( isset( $znaczniki[ $k ] ) && str_contains( $p->post_content, $znaczniki[ $k ] ) ) ) ) {
						$mapa[ $k ] = $p->ID;
					}
				}
			}
		}
	}
	return (int) ( $mapa[ $wzorzec ] ?? 0 );
}

/** Strony, do których prowadzą odnośniki motywu (stopka, nagłówek, menu na telefonie): slug z kitu => tytuł. */
function zhr_okreg_strony_linkowane() {
	return array_map( static fn( $s ) => $s[0], array_diff_key( zhr_okreg_kit(), array_flip( array( 'strona-glowna', 'skladki', 'dokumenty' ) ) ) );
}

/**
 * Opublikowana strona okręgu dla sluga z kitu: wybrana w Ustawieniach okręgu („Strony okręgu”), inaczej strona o tym
 * slugu w dowolnym miejscu drzewa, a dla polityki prywatności — strona z Ustawienia → Prywatność. Strony z migracji mają
 * często inne adresy (np. /rodzice/ zamiast /dla-rodzicow/), więc motyw nie może zakładać slugów z kitu.
 *
 * @param string $slug Slug z kitu.
 * @return int ID strony albo 0.
 */
function zhr_okreg_strona_okregu( $slug ) {
	$id = absint( ( zhr_okreg_ustawienia()['strony'] ?? array() )[ $slug ] ?? 0 );
	if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
		return $id;
	}
	list( $stan, $id ) = zhr_okreg_stan_strony( $slug, false );
	if ( 'opublikowana' === $stan ) {
		return $id;
	}
	$id = 'polityka-prywatnosci' === $slug ? (int) get_option( 'wp_page_for_privacy_policy' ) : 0;
	return ( $id && 'publish' === get_post_status( $id ) ) ? $id : 0;
}

/**
 * Odnośniki motywu do stron z kitu („/dolacz/”, „/kontakt/#dane”) zamieniane przy wyświetlaniu na adres strony okręgu.
 * Pozycja listy w stopce prowadząca do strony, której okręg nie ma, znika (zamiast błędu 404).
 */
add_filter(
	'render_block',
	static function ( $html, $blok ) {
		if ( 'core/column' === ( $blok['blockName'] ?? '' ) && str_contains( (string) ( $blok['attrs']['className'] ?? '' ), 'zo-footer__links' ) && ! str_contains( $html, '<li' ) ) {
			return ''; // Kolumna stopki bez żadnego odnośnika: bez samego nagłówka.
		}
		if ( ! str_contains( $html, 'href="/' ) ) {
			return $html;
		}
		$strony = zhr_okreg_strony_linkowane();
		$html   = preg_replace_callback(
			'~href="/([a-z0-9-]+)/(#[^"]*)?"~',
			static function ( $m ) use ( $strony ) {
				$id = isset( $strony[ $m[1] ] ) ? zhr_okreg_strona_okregu( $m[1] ) : 0;
				return $id ? 'href="' . esc_url( get_permalink( $id ) . ( $m[2] ?? '' ) ) . '"' : $m[0];
			},
			$html
		);
		if ( 'core/list' === ( $blok['blockName'] ?? '' ) && str_contains( (string) ( $blok['attrs']['className'] ?? '' ), 'zo-footer__list' ) ) {
			$html = preg_replace_callback(
				'~<li\b[^>]*>.*?</li>~s',
				static fn( $m ) => preg_match( '~href="/([a-z0-9-]+)/~', $m[0], $s ) && isset( $strony[ $s[1] ] ) ? '' : $m[0],
				$html
			);
		}
		return $html;
	},
	20,
	2
);

/**
 * Treść zarejestrowanego wzorca motywu (z rozwiniętymi zagnieżdżonymi wzorcami).
 *
 * @param string $slug Slug bez prefiksu „zhr-okreg/”.
 * @return string '' gdy wzorca nie ma (inny motyw).
 */
function zhr_okreg_tresc_wzorca( $slug ) {
	$w = WP_Block_Patterns_Registry::get_instance()->get_registered( 'zhr-okreg/' . $slug );
	if ( ! $w ) {
		return '';
	}
	return preg_replace_callback(
		'#<!-- wp:pattern \{"slug":"zhr-okreg/([a-z0-9-]+)"\} /-->#',
		static function ( $m ) {
			$ref = zhr_okreg_synchronizowany( $m[1] );
			return $ref ? '<!-- wp:block {"ref":' . $ref . '} /-->' : zhr_okreg_tresc_wzorca( $m[1] );
		},
		(string) $w['content']
	);
}

/**
 * Nieruszona przykładowa treść z instalacji WordPressa (wp_install_defaults zakłada ją zawsze jako ID 1–3): „Witaj,
 * świecie!”, „Przykładowa strona” i szkic „Polityka prywatności”. Tylko gdy nikt jej nie zmienił: data zmiany = data
 * utworzenia, bez wersji, domyślny slug (angielski albo polski) i status, najwyżej jeden (domyślny) komentarz, strona
 * nie jest stroną główną ani stroną wpisów. Szkic polityki prywatności — tylko gdy motyw daje swoją stronę w zamian.
 *
 * @return WP_Post[]
 */
function zhr_okreg_przykladowa_tresc() {
	$domyslne = array(
		1 => array( 'post', 'publish', array( 'hello-world', 'witaj-swiecie' ) ),
		2 => array( 'page', 'publish', array( 'sample-page', 'przykladowa-strona' ) ),
		3 => array( 'page', 'draft', array( 'privacy-policy', 'polityka-prywatnosci' ) ),
	);
	if ( '' === zhr_okreg_tresc_wzorca( 'strona-polityka-prywatnosci' ) ) {
		unset( $domyslne[3] );
	}
	$wynik = array();
	foreach ( $domyslne as $id => $d ) {
		$p = get_post( $id );
		if ( $p && $d[0] === $p->post_type && $d[1] === $p->post_status && in_array( $p->post_name, $d[2], true )
			&& $p->post_modified_gmt === $p->post_date_gmt && ! wp_get_post_revisions( $id ) && (int) $p->comment_count <= 1
			&& ! in_array( $id, array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ), true ) ) {
			$wynik[] = $p;
		}
	}
	return $wynik;
}

/**
 * Tworzy brakujące wzorce synchronizowane i brakujące strony startowe (szkice). Niczego nie nadpisuje: strona o danym
 * slugu (w dowolnym miejscu drzewa, dowolny status poza koszem) zostaje bez zmian. Nieruszoną przykładową treść
 * WordPressa przenosi do kosza (zhr_okreg_przykladowa_tresc()) — przed tworzeniem stron, bo polski szkic polityki
 * prywatności ma slug strony z kitu.
 *
 * @return array{strony: string[], wzorce: string[], pominiete: string[], prywatnosc: bool, menu: bool, kosz: string[]}
 */
function zhr_okreg_utworz_strony() {
	$wynik = array(
		'strony'     => array(),
		'wzorce'     => array(),
		'pominiete'  => array(),
		'prywatnosc' => false,
		'menu'       => false,
		'kosz'       => array(),
	);
	foreach ( zhr_okreg_przykladowa_tresc() as $p ) {
		if ( wp_trash_post( $p->ID ) ) {
			$wynik['kosz'][] = $p->post_title;
		}
	}
	foreach ( zhr_okreg_kit_synchronizowane() as $slug => $tytul ) {
		$tresc = zhr_okreg_tresc_wzorca( $slug );
		if ( zhr_okreg_synchronizowany( $slug ) || '' === $tresc ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'wp_block',
				'post_status'  => 'publish',
				'post_title'   => $tytul,
				'post_content' => wp_slash( $tresc ), // wp_insert_post() zdejmuje ukośniki: bez tego \u002d\u002d (--) z atrybutów bloków traci „\”.
				'meta_input'   => array( '_zhr_okreg_wzorzec' => $slug ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$wynik['wzorce'][] = $tytul;
		}
	}
	zhr_okreg_synchronizowany( '', true ); // Nowe wzorce synchronizowane widoczne w tym samym żądaniu.
	$rodzice = array();
	$nowe    = array();
	foreach ( zhr_okreg_kit() as $slug => $s ) {
		list( $stan, $istniejaca ) = zhr_okreg_stan_strony( $slug );
		if ( 'brak' !== $stan ) {
			$rodzice[ $slug ]     = $istniejaca;
			$wynik['pominiete'][] = $s[0];
			continue;
		}
		$tresc = zhr_okreg_tresc_wzorca( $s[1] );
		if ( '' === $tresc ) {
			$wynik['pominiete'][] = $s[0];
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => $s[0],
				'post_name'    => $slug,
				'post_parent'  => '' !== $s[2] ? (int) ( $rodzice[ $s[2] ] ?? 0 ) : 0,
				'post_excerpt' => $s[4],
				'post_content' => wp_slash( $tresc ), // wp_insert_post() zdejmuje ukośniki: bez tego \u002d\u002d (--) z atrybutów bloków traci „\”.
				'menu_order'   => count( $wynik['strony'] ) + 1,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$wynik['pominiete'][] = $s[0];
			continue;
		}
		if ( '' !== $s[3] ) {
			update_post_meta( $id, '_wp_page_template', $s[3] );
		}
		$rodzice[ $slug ]  = $id;
		$wynik['strony'][] = $s[0];
		$nowe[]            = $slug;
	}
	// Okruszki jak w menu: „Jak dołączyć” i „Gromady i drużyny” pod „Dla rodziców” — adresy /dolacz/ i /jednostki/ bez zmian.
	foreach ( array_intersect( array( 'dolacz', 'jednostki' ), $nowe ) as $slug ) {
		if ( ! empty( $rodzice['dla-rodzicow'] ) ) {
			update_post_meta( $rodzice[ $slug ], ZHR_OKREG_RODZIC_OKRUSZKOW, (int) $rodzice['dla-rodzicow'] );
		}
	}
	// Menu główne, gdy strona nie ma własnego menu blokowego: bez niego nagłówek pokazuje listę wszystkich stron.
	// WordPress sam zakłada menu zastępcze z samym blokiem „Lista stron” — takie menu uzupełniamy zamiast dokładać drugie.
	$menus     = get_posts(
		array(
			'post_type'   => 'wp_navigation',
			'post_status' => array( 'publish', 'draft' ),
			'numberposts' => -1,
			'orderby'     => 'ID',
			'order'       => 'DESC',
		)
	);
	$zastepcze = array_filter( $menus, static fn( $m ) => in_array( trim( $m->post_content ), array( '', '<!-- wp:page-list /-->' ), true ) );
	if ( count( $zastepcze ) === count( $menus ) ) {
		$link = static function ( $slug, $etykieta, $podmenu = '' ) use ( $rodzice ) {
			if ( empty( $rodzice[ $slug ] ) ) {
				return '';
			}
			$a = wp_json_encode(
				array(
					'label' => $etykieta,
					'type'  => 'page',
					'id'    => (int) $rodzice[ $slug ],
					'url'   => home_url( '/' . get_page_uri( (int) $rodzice[ $slug ] ) . '/' ),
					'kind'  => 'post-type',
				),
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);
			return '' === $podmenu ? "<!-- wp:navigation-link $a /-->" : "<!-- wp:navigation-submenu $a -->$podmenu<!-- /wp:navigation-submenu -->";
		};
		$menu = $link( 'dla-rodzicow', 'Dla rodziców', $link( 'dla-rodzicow', 'Dla rodziców' ) . $link( 'dolacz', 'Jak dołączyć' ) . $link( 'skladki', 'Składki' ) . $link( 'bezpieczenstwo-dzieci', 'Bezpieczeństwo dzieci' ) . $link( 'jednostki', 'Gromady i drużyny' ) )
			. $link( 'kalendarz', 'Kalendarz' )
			. $link( 'dla-instruktorow', 'Dla instruktorów', $link( 'dla-instruktorow', 'Dla instruktorów' ) . $link( 'dokumenty', 'Dokumenty' ) )
			. $link( '1-5procent', '1,5% podatku' ) . $link( 'kontakt', 'Kontakt' );
		if ( '' !== $menu ) {
			$wynik['menu'] = (bool) wp_insert_post(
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
	// Ustawienia → Prywatność: tylko gdy nie wskazują żadnej istniejącej strony.
	$obecna = get_post( (int) get_option( 'wp_page_for_privacy_policy' ) );
	// Pusta albo domyślny szkic WordPressa („Privacy Policy”, nigdy nieopublikowany) — wskazujemy stronę z kitu.
	$domyslna = $obecna && 'draft' === $obecna->post_status && 'privacy-policy' === $obecna->post_name;
	if ( ! empty( $rodzice['polityka-prywatnosci'] ) && ( ! $obecna || 'trash' === $obecna->post_status || $domyslna ) && (int) ( $obecna->ID ?? 0 ) !== (int) $rodzice['polityka-prywatnosci'] ) {
		update_option( 'wp_page_for_privacy_policy', (int) $rodzice['polityka-prywatnosci'] );
		$wynik['prywatnosc'] = true;
	}
	return $wynik;
}

// Formularz „Utwórz brakujące strony (szkice)” na ekranie ustawień.
add_action(
	'admin_post_zhr_okreg_utworz_strony',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Brak uprawnień.' ), 403 );
		}
		check_admin_referer( 'zhr_okreg_utworz_strony' );
		$w = zhr_okreg_utworz_strony();
		set_transient( 'zhr_okreg_kit_wynik_' . get_current_user_id(), $w, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=zhr-okreg&kit=1' ) );
		exit;
	}
);
