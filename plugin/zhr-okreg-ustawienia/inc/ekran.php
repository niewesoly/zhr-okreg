<?php
/**
 * „Ustawienia okręgu” screen (Settings API, no JS) and the checklist of required pages.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_init',
	function () {
		register_setting(
			'zhr_okreg',
			ZHR_OKREG_OPCJA,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'zhr_okreg_oczysc',
				'default'           => array(),
				'show_in_rest'      => false,
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page( 'Ustawienia okręgu', 'Ustawienia okręgu', 'manage_options', 'zhr-okreg', 'zhr_okreg_ekran' );
	}
);

/**
 * Sanitizes the form data.
 *
 * @param mixed $in Form data.
 * @return array
 */
function zhr_okreg_oczysc( $in ) {
	$in    = is_array( $in ) ? $in : array();
	$out   = array();
	$stare = zhr_okreg_ustawienia();
	foreach ( zhr_okreg_pola() as $k => $p ) {
		$v         = trim( (string) ( $in[ $k ] ?? '' ) );
		$out[ $k ] = match ( $p[1] ) {
			'url'   => esc_url_raw( $v, array( 'https', 'http' ) ),
			'email' => sanitize_email( $v ),
			default => sanitize_text_field( $v ),
		};
		// Google URLs: an invalid URL does not overwrite the previous one (the secret iCal URL never reaches the database).
		$blad = in_array( $k, array( 'kalendarz_url', 'arkusz_jednostki', 'arkusz_kody' ), true ) ? zhr_okreg_google_blad( $k, $out[ $k ] ) : '';
		if ( '' !== $blad ) {
			$out[ $k ] = (string) ( $stare[ $k ] ?? '' );
			zhr_okreg_blad_zapisu( $k, $p[0] . ': ' . $blad . ( '' === $out[ $k ] ? ' Pole zostało puste.' : ' Zachowano poprzedni adres.' ) );
		}
	}
	foreach ( array_keys( zhr_okreg_pola_tak_nie() ) as $k ) {
		// Missing key (saved from code, e.g. a migration) = default value; the form always sends a hidden 0 before the field.
		$out[ $k ] = array_key_exists( $k, $in ) ? ( empty( $in[ $k ] ) ? 0 : 1 ) : ( 'bez_rocket' === $k ? 1 : 0 );
	}
	foreach ( array_keys( zhr_okreg_pola_obrazy() ) as $k ) {
		$id        = absint( $in[ $k ] ?? 0 );
		$out[ $k ] = ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
	}
	// Missing key (saved from code) = previous value, and without one enabled by default.
	$out['spis_email']  = array_key_exists( 'spis_email', $in ) ? ( empty( $in['spis_email'] ) ? 0 : 1 ) : ( array_key_exists( 'spis_email', $stare ) ? (int) ! empty( $stare['spis_email'] ) : 1 );
	$out['wojewodztwa'] = array_values( array_intersect( array_map( 'strval', array_keys( zhr_okreg_wojewodztwa() ) ), array_map( 'strval', array_filter( (array) ( $in['wojewodztwa'] ?? array() ), 'is_scalar' ) ) ) );
	// District pages: missing key (saved from code) = previous selection; pages only.
	$out['strony'] = array();
	foreach ( array_keys( zhr_okreg_strony_linkowane() ) as $k ) {
		$id = absint( array_key_exists( 'strony', $in ) ? ( (array) $in['strony'] )[ $k ] ?? 0 : ( $stare['strony'][ $k ] ?? 0 ) );
		if ( $id && 'page' === get_post_type( $id ) ) {
			$out['strony'][ $k ] = $id;
		}
	}
	$out['role'] = array();
	$funkcje     = zhr_okreg_funkcje();
	foreach ( (array) ( $in['role'] ?? array() ) as $r ) {
		$f = sanitize_key( (string) ( $r['funkcja'] ?? '' ) );
		if ( '' === $f || ! isset( $funkcje[ $f ] ) ) {
			continue;
		}
		$out['role'][] = array(
			'funkcja' => $f,
			'forma'   => ( 'z' === ( $r['forma'] ?? '' ) ) ? 'z' : 'm',
			'wlasna'  => sanitize_text_field( (string) ( $r['wlasna'] ?? '' ) ),
			'email'   => sanitize_email( (string) ( $r['email'] ?? '' ) ),
			'telefon' => sanitize_text_field( (string) ( $r['telefon'] ?? '' ) ),
			'sprawy'  => sanitize_text_field( (string) ( $r['sprawy'] ?? '' ) ),
		);
	}
	return $out;
}

/**
 * Notice about a rejected field on the settings screen (once, although WordPress sanitizes the data twice on the first save).
 *
 * @param string $k     Field key.
 * @param string $tekst Message.
 */
function zhr_okreg_blad_zapisu( $k, $tekst ) {
	if ( ! function_exists( 'add_settings_error' ) ) { // Saved from code (WP-CLI, migration): no screen.
		return;
	}
	foreach ( get_settings_errors( ZHR_OKREG_OPCJA ) as $e ) {
		if ( 'zhr-okreg-' . $k === $e['code'] ) {
			return;
		}
	}
	add_settings_error( ZHR_OKREG_OPCJA, 'zhr-okreg-' . $k, $tekst, 'error' );
}

add_action(
	'admin_post_zhr_okreg_odswiez_arkusze',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Brak uprawnień.' ), 403 );
		}
		check_admin_referer( 'zhr_okreg_odswiez_arkusze' );
		set_transient( 'zhr_okreg_odswiez_wynik_' . get_current_user_id(), zhr_okreg_arkusz_odswiez(), 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=zhr-okreg&odswiez=1#arkusze' ) );
		exit;
	}
);

/** Required pages: slug => name. */
function zhr_okreg_strony_obowiazkowe() {
	return array(
		'dolacz'                 => 'Jak dołączyć',
		'kontakt'                => 'Kontakt',
		'1-5procent'             => '1,5% podatku',
		'bezpieczenstwo-dzieci'  => 'Bezpieczeństwo dzieci (z kontaktem OZK)',
		'polityka-prywatnosci'   => 'Polityka prywatności',
		'deklaracja-dostepnosci' => 'Deklaracja dostępności',
	);
}

/**
 * State of the page with the given slug: the page selected in „Strony okręgu”, otherwise the page with that slug (anywhere in the tree).
 *
 * @param string $slug    Page slug.
 * @param bool   $wybrana Whether to use the page selected in the settings.
 * @return array{0:string,1:int} [state, ID]
 */
function zhr_okreg_stan_strony( $slug, $wybrana = true ) {
	$id = $wybrana ? absint( ( zhr_okreg_ustawienia()['strony'] ?? array() )[ $slug ] ?? 0 ) : 0;
	if ( $id && 'page' === get_post_type( $id ) && in_array( get_post_status( $id ), array( 'publish', 'draft', 'pending', 'private' ), true ) ) {
		return array( 'publish' === get_post_status( $id ) ? 'opublikowana' : 'nieopublikowana', $id );
	}
	$p = get_posts(
		array(
			'post_type'     => 'page',
			'post_name__in' => array( $slug ), // Not 'name': a single-page query hides drafts when nobody is logged in (WP-CLI).
			'post_status'   => array( 'publish', 'draft', 'pending', 'private' ),
			'numberposts'   => 1,
		)
	);
	if ( ! $p ) {
		return array( 'brak', 0 );
	}
	return array( 'publish' === $p[0]->post_status ? 'opublikowana' : 'nieopublikowana', $p[0]->ID );
}

/** Form field: label + control + hint (linked via aria-describedby). */
function zhr_okreg_pole( $k, $p, $v ) {
	$id   = 'zhr-okreg-' . $k;
	$name = ZHR_OKREG_OPCJA . '[' . $k . ']';
	$help = '' !== $p[2] ? ' aria-describedby="' . esc_attr( $id . '-pomoc' ) . '"' : '';
	echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $p[0] ) . '</label></th><td>';
	echo '<input class="regular-text" type="' . esc_attr( $p[1] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $v ) . '"' . $help . ( 'tel' === $p[1] ? ' autocomplete="tel"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $help zbudowany z esc_attr.
	if ( '' !== $p[2] ) {
		echo '<p class="description" id="' . esc_attr( $id . '-pomoc' ) . '">' . esc_html( $p[2] ) . '</p>';
	}
	echo '</td></tr>';
}

/** Settings screen. */
function zhr_okreg_ekran() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o       = zhr_okreg_ustawienia();
	$funkcje = zhr_okreg_funkcje();
	$obrazy  = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'numberposts'    => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_numberposts -- lista wyboru obrazu; okręg ma zwykle kilkadziesiąt obrazów.
		)
	);
	echo '<div class="wrap"><h1>Ustawienia okręgu</h1>';
	echo '<p>Dane z tego ekranu pojawiają się w nagłówku, stopce i na stronach (np. Kontakt, 1,5%, polityka prywatności). Nazwę okręgu i logo ustawiasz w <a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">Ustawienia → Ogólne</a> i w edytorze witryny. Wpisuj tylko adresy i telefony funkcyjne — bez prywatnych danych.</p>';

	// Checklist.
	echo '<h2>Lista kontrolna</h2><ul>';
	foreach ( zhr_okreg_strony_obowiazkowe() as $slug => $nazwa ) {
		list( $stan, $id ) = zhr_okreg_stan_strony( $slug );
		$ok                = 'opublikowana' === $stan;
		echo '<li>' . ( $ok ? '✔ ' : '✘ ' ) . esc_html( $nazwa ) . ' — ' . esc_html( $stan );
		if ( $id ) {
			echo ' (<a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">edytuj</a>)';
		}
		echo '</li>';
	}
	foreach ( array(
		'email'     => 'E-mail okręgu',
		'adres'     => 'Adres biura',
		'ozk_email' => 'Kontakt OZK',
	) as $k => $nazwa ) {
		$ok = '' !== trim( (string) ( $o[ $k ] ?? '' ) );
		echo '<li>' . ( $ok ? '✔ ' : '✘ ' ) . esc_html( $nazwa ) . ' — ' . ( $ok ? 'uzupełnione' : 'do uzupełnienia' ) . '</li>';
	}
	echo '</ul>';

	// Starter kit: missing pages as drafts (existing ones are left untouched).
	$kit = isset( $_GET['kit'] ) ? get_transient( 'zhr_okreg_kit_wynik_' . get_current_user_id() ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tylko wyświetlenie wyniku.
	echo '<h2>Strony startowe</h2>';
	if ( is_array( $kit ) ) {
		delete_transient( 'zhr_okreg_kit_wynik_' . get_current_user_id() );
		echo '<div class="notice notice-success" role="status"><p>' . esc_html( sprintf( 'Utworzone szkice stron: %d. Utworzone wzorce synchronizowane: %d. Pominięte (już są): %d.', count( $kit['strony'] ), count( $kit['wzorce'] ), count( $kit['pominiete'] ) ) ) . ( $kit['prywatnosc'] ? ' ' . esc_html( 'Strona polityki prywatności ustawiona w Ustawienia → Prywatność.' ) : '' ) . ( ! empty( $kit['menu'] ) ? ' ' . esc_html( 'Utworzono menu główne (Wygląd → Edytor → Nawigacja).' ) : '' ) . '</p>';
		if ( ! empty( $kit['kosz'] ) ) {
			echo '<p>' . esc_html( 'Przeniesione do kosza (nieruszona przykładowa treść WordPressa): ' . implode( ', ', $kit['kosz'] ) . '. Przywrócisz je w Kokpicie → Strony / Wpisy → Kosz.' ) . '</p>';
		}
		if ( $kit['strony'] ) {
			echo '<p>' . esc_html( 'Nowe szkice: ' . implode( ', ', $kit['strony'] ) . '. Uzupełnij miejsca oznaczone [DO UZUPEŁNIENIA] i opublikuj.' ) . '</p>';
		}
		echo '</div>';
	}
	echo '<p>Przycisk tworzy szkice brakujących stron (m.in. Jak dołączyć, Kontakt, 1,5%, Bezpieczeństwo dzieci, Polityka prywatności, Deklaracja dostępności) z gotową treścią do uzupełnienia oraz wzorce synchronizowane „Pas 1,5%”, „Logotypy partnerów” i „Kontakt – skrót”. Istniejących stron nie zmienia. Nieruszoną przykładową treść WordPressa („Witaj, świecie!”, „Przykładowa strona”, szkic „Polityka prywatności”) przenosi do kosza; zmienionej nie rusza.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="zhr_okreg_utworz_strony">';
	wp_nonce_field( 'zhr_okreg_utworz_strony' );
	submit_button( 'Utwórz brakujące strony (szkice)', 'secondary', 'zhr-okreg-kit', false );
	echo '</form>';

	// Google sheets: 1 h cache, „Odśwież teraz” fetches immediately.
	echo '<h2 id="arkusze">Arkusze Google</h2>';
	$odsw = isset( $_GET['odswiez'] ) ? get_transient( 'zhr_okreg_odswiez_wynik_' . get_current_user_id() ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tylko wyświetlenie wyniku.
	if ( is_array( $odsw ) ) {
		delete_transient( 'zhr_okreg_odswiez_wynik_' . get_current_user_id() );
		echo '<div class="notice notice-info" role="status">' . ( $odsw ? '' : '<p>Brak adresów arkuszy w ustawieniach.</p>' );
		foreach ( $odsw as $nazwa => $wynik ) {
			echo '<p><strong>' . esc_html( $nazwa ) . '</strong>: ' . esc_html( $wynik ) . '</p>';
		}
		echo '</div>';
	}
	echo '<p>Tabele z Arkuszy Google odświeżają się same co godzinę. Gdy Google nie odpowiada, strona pokazuje ostatnią pobraną tabelę (z datą „Stan na”) najwyżej przez 7 dni. Po zmianie w arkuszu możesz pobrać go od razu.</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="zhr_okreg_odswiez_arkusze">';
	wp_nonce_field( 'zhr_okreg_odswiez_arkusze' );
	submit_button( 'Odśwież teraz', 'secondary', 'zhr-okreg-odswiez', false );
	echo '</form>';

	zhr_okreg_spis_sekcja();

	echo '<form method="post" action="options.php">';
	settings_fields( 'zhr_okreg' );
	echo '<h2>Dane okręgu</h2><table class="form-table" role="presentation">';
	foreach ( zhr_okreg_pola() as $k => $p ) {
		zhr_okreg_pole( $k, $p, $o[ $k ] ?? '' );
	}
	foreach ( zhr_okreg_pola_tak_nie() as $k => $etykieta ) {
		$id = 'zhr-okreg-' . $k;
		echo '<tr><th scope="row">' . esc_html(
			array(
				'osobowosc_prawna' => 'Osobowość prawna',
				'opp_wlasny'       => 'Status OPP',
				'bez_rocket'       => 'Cloudflare',
			)[ $k ] ?? $k
		) . '</th><td><input type="hidden" name="' . esc_attr( ZHR_OKREG_OPCJA . '[' . $k . ']' ) . '" value="0"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( ZHR_OKREG_OPCJA . '[' . $k . ']' ) . '" value="1"' . checked( 'bez_rocket' === $k ? zhr_okreg_bez_rocket_loadera() : ! empty( $o[ $k ] ), true, false ) . '> <label for="' . esc_attr( $id ) . '">' . esc_html( $etykieta ) . '</label></td></tr>';
	}
	foreach ( zhr_okreg_pola_obrazy() as $k => $etykieta ) {
		$id = 'zhr-okreg-' . $k;
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $etykieta ) . '</label></th><td><select id="' . esc_attr( $id ) . '" name="' . esc_attr( ZHR_OKREG_OPCJA . '[' . $k . ']' ) . '"><option value="0">— brak —</option>';
		foreach ( $obrazy as $img ) {
			echo '<option value="' . esc_attr( (string) $img->ID ) . '"' . selected( (int) ( $o[ $k ] ?? 0 ), $img->ID, false ) . '>' . esc_html( $img->post_title ) . '</option>';
		}
		echo '</select><p class="description">Najpierw wgraj obraz w <a href="' . esc_url( admin_url( 'upload.php' ) ) . '">Media</a>.</p></td></tr>';
	}
	echo '</table>';

	echo '<h2 id="strony">Strony okręgu</h2><p>Stopka, przycisk „Dołącz” i menu na telefonie prowadzą do tych stron. „Automatycznie” = strona utworzona przyciskiem „Utwórz brakujące strony” (a polityka prywatności — strona z Ustawienia → Prywatność). Wybierz stronę, gdy ma inny adres (np. po przeniesieniu starej strony). Odnośnika w stopce do strony, której okręg nie ma, odwiedzający nie zobaczą.</p><table class="form-table" role="presentation">';
	$wybrane_strony = (array) ( zhr_okreg_ustawienia()['strony'] ?? array() );
	foreach ( zhr_okreg_strony_linkowane() as $k => $tytul ) {
		$id   = 'zhr-okreg-strona-' . $k;
		$auto = zhr_okreg_stan_strony( $k, false );
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $tytul ) . '</label></th><td>';
		wp_dropdown_pages(
			array(
				'name'              => esc_attr( ZHR_OKREG_OPCJA . '[strony][' . $k . ']' ),
				'id'                => esc_attr( $id ),
				'selected'          => (int) ( $wybrane_strony[ $k ] ?? 0 ),
				'show_option_none'  => esc_html( 'opublikowana' === $auto[0] ? '— automatycznie: /' . $k . '/ —' : '— automatycznie (brak strony /' . $k . '/) —' ), // wp_dropdown_pages does not escape this label.
				'option_none_value' => '0',
				'post_status'       => array( 'publish', 'draft', 'private' ),
			)
		);
		echo '</td></tr>';
	}
	echo '</table>';

	echo '<h2>Spis jednostek ZHR — województwa okręgu</h2><fieldset><legend>Blok „Lista jednostek (spis ZHR)” pokaże jednostki, których położenie w spisie leży w zaznaczonych województwach.</legend><ul class="zhr-okreg-wojewodztwa" style="columns: 14rem;">';
	$wybrane = zhr_okreg_wybrane_wojewodztwa();
	foreach ( zhr_okreg_wojewodztwa() as $kod => $nazwa ) {
		$kod = (string) $kod;
		$id  = 'zhr-okreg-woj-' . $kod;
		echo '<li><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( ZHR_OKREG_OPCJA . '[wojewodztwa][]' ) . '" value="' . esc_attr( $kod ) . '"' . checked( in_array( $kod, $wybrane, true ), true, false ) . '> <label for="' . esc_attr( $id ) . '">' . esc_html( $nazwa ) . '</label></li>';
	}
	echo '</ul></fieldset>';
	echo '<p><input type="hidden" name="' . esc_attr( ZHR_OKREG_OPCJA . '[spis_email]' ) . '" value="0"><input type="checkbox" id="zhr-okreg-spis-email" name="' . esc_attr( ZHR_OKREG_OPCJA . '[spis_email]' ) . '" value="1" aria-describedby="zhr-okreg-spis-email-opis"' . checked( zhr_okreg_pokaz_email(), true, false ) . '> <label for="zhr-okreg-spis-email">Pokazuj kontakt e-mail jednostek</label></p>';
	echo '<p class="description" id="zhr-okreg-spis-email-opis">E-mail kontaktowy, który jednostka podała w spisie jako publiczny. Okręg jest administratorem tej kopii danych: przy włączonej opcji polityka prywatności strony powinna mieć akapit o liście jednostek (gotowy tekst: instrukcja administratora, rozdział 9). Po wyłączeniu adresy są od razu usuwane z bazy strony.</p>';

	echo '<h2>Funkcje i kontakty</h2><p>Tytuł funkcji wybierz w formie odpowiedniej dla osoby (np. Przewodnicząca / Przewodniczący). Podawaj adresy funkcyjne. Funkcje z adresem trafiają do tabeli „W jakiej sprawie piszesz?” na stronie Kontakt (kolumna „W jakich sprawach” — puste = sama nazwa funkcji).</p>';
	echo '<table class="widefat striped"><thead><tr><th scope="col">Funkcja</th><th scope="col">Forma tytułu</th><th scope="col">Inna funkcja (nazwa)</th><th scope="col">E-mail funkcyjny</th><th scope="col">Telefon funkcyjny</th><th scope="col">W jakich sprawach (tabela na stronie Kontakt)</th></tr></thead><tbody>';
	$role = array_values( (array) ( $o['role'] ?? array() ) );
	for ( $i = 0; $i < ZHR_OKREG_ROLE_WIERSZE; $i++ ) {
		$r    = $role[ $i ] ?? array();
		$base = ZHR_OKREG_OPCJA . '[role][' . $i . ']';
		$n    = $i + 1;
		echo '<tr><td><select name="' . esc_attr( $base . '[funkcja]' ) . '" aria-label="' . esc_attr( "Funkcja, wiersz $n" ) . '"><option value="">—</option>';
		foreach ( $funkcje as $fk => $formy ) {
			$label = 'inna' === $fk ? 'Inna funkcja…' : ( $formy[0] === $formy[1] ? $formy[0] : $formy[0] . ' / ' . $formy[1] );
			echo '<option value="' . esc_attr( $fk ) . '"' . selected( $r['funkcja'] ?? '', $fk, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td><td><select name="' . esc_attr( $base . '[forma]' ) . '" aria-label="' . esc_attr( "Forma tytułu, wiersz $n" ) . '">';
		echo '<option value="m"' . selected( $r['forma'] ?? 'm', 'm', false ) . '>męska</option><option value="z"' . selected( $r['forma'] ?? '', 'z', false ) . '>żeńska</option></select></td>';
		echo '<td><input type="text" name="' . esc_attr( $base . '[wlasna]' ) . '" value="' . esc_attr( $r['wlasna'] ?? '' ) . '" aria-label="' . esc_attr( "Inna funkcja, nazwa, wiersz $n" ) . '"></td>';
		echo '<td><input type="email" name="' . esc_attr( $base . '[email]' ) . '" value="' . esc_attr( $r['email'] ?? '' ) . '" aria-label="' . esc_attr( "E-mail funkcyjny, wiersz $n" ) . '"></td>';
		echo '<td><input type="tel" name="' . esc_attr( $base . '[telefon]' ) . '" value="' . esc_attr( $r['telefon'] ?? '' ) . '" aria-label="' . esc_attr( "Telefon funkcyjny, wiersz $n" ) . '"></td>';
		echo '<td><input type="text" name="' . esc_attr( $base . '[sprawy]' ) . '" value="' . esc_attr( $r['sprawy'] ?? '' ) . '" aria-label="' . esc_attr( "W jakich sprawach, wiersz $n" ) . '" placeholder="np. faktury, składki"></td></tr>';
	}
	echo '</tbody></table>';
	submit_button( 'Zapisz ustawienia okręgu' );
	echo '</form></div>';
}

/** „Spis jednostek ZHR” section: sync state, „Odśwież teraz”, units without a location and outside Poland. */
function zhr_okreg_spis_sekcja() {
	echo '<h2 id="spis">Spis jednostek ZHR</h2>';
	$wynik = isset( $_GET['spis'] ) ? get_transient( 'zhr_okreg_spis_wynik_' . get_current_user_id() ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tylko wyświetlenie wyniku.
	if ( is_string( $wynik ) ) {
		delete_transient( 'zhr_okreg_spis_wynik_' . get_current_user_id() );
		echo '<div class="notice notice-info" role="status"><p>' . esc_html( $wynik ) . '</p></div>';
	}
	$dane = get_option( 'zhr_okreg_spis', null );
	$stan = get_option( 'zhr_okreg_spis_stan', array() );
	$kody = zhr_okreg_wybrane_wojewodztwa();
	echo '<p>Lista gromad i drużyn pobiera się sama ze <a href="https://spis-jednostek.zhr.pl/">Spisu jednostek ZHR</a> w tle, dwa razy na dobę (i od razu po zmianie województw). Z listy strona bierze nazwę jednostki, adres jej profilu w spisie i położenie na mapie (do przypisania województwa). Potem, raz na dobę, z publicznego profilu każdej jednostki okręgu: jednostkę nadrzędną, e-mail kontaktowy (gdy włączony niżej) i linki do strony i profili społecznościowych. Imienia, nazwiska i telefonu drużynowego publiczny profil nie zawiera, więc ich nie pokazujemy. Gdy spis nie odpowiada, strona pokazuje ostatnie pobrane dane (z datą „Stan na”) najwyżej przez 30 dni.</p><ul>';
	if ( ! $kody ) {
		echo '<li>✘ Nie wybrano województw (niżej, w formularzu ustawień) — blok nic nie pokazuje.</li>';
	}
	if ( is_array( $dane ) ) {
		$ile = array_sum( array_map( 'count', zhr_okreg_jednostki_okregu( $dane, $kody ) ) );
		echo '<li>Ostatnie pobranie: ' . esc_html( wp_date( 'j.m.Y, H:i', $dane['czas'] ) ) . ' — w Polsce ' . (int) count( $dane['jednostki'] ) . ', w wybranych województwach: ' . (int) $ile . '.</li>';
		if ( $ile ) {
			echo '<li>Profile jednostek (jednostka nadrzędna, e-mail, linki): pobrane ' . (int) count( zhr_okreg_karty() ) . ' z ' . (int) $ile . ( wp_next_scheduled( ZHR_OKREG_KARTY_CRON ) ? ' — pobieranie trwa, porcjami co minutę' : '' ) . '.</li>';
		}
	} else {
		echo '<li>Spis nie był jeszcze pobrany.</li>';
	}
	$nastepne = wp_next_scheduled( ZHR_OKREG_SPIS_CRON );
	if ( $nastepne ) {
		echo '<li>Następne pobranie: ' . esc_html( wp_date( 'j.m.Y, H:i', $nastepne ) ) . ' (lub wcześniej, gdy klikniesz „Pobierz spis teraz”).</li>';
	}
	if ( '' !== (string) ( $stan['blad'] ?? '' ) ) {
		echo '<li>✘ Ostatnia próba (' . esc_html( wp_date( 'j.m.Y, H:i', (int) ( $stan['czas'] ?? 0 ) ) ) . '): ' . esc_html( $stan['blad'] ) . '</li>';
	}
	echo '</ul>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="zhr_okreg_odswiez_spis">';
	wp_nonce_field( 'zhr_okreg_odswiez_spis' );
	submit_button( 'Pobierz spis teraz', 'secondary', 'zhr-okreg-spis', false );
	echo '</form>';
	if ( ! is_array( $dane ) ) {
		return;
	}
	$lista = static function ( $tytul, $opis, array $jednostki ) {
		echo '<details><summary>' . esc_html( sprintf( '%s (%d)', $tytul, count( $jednostki ) ) ) . '</summary><p>' . esc_html( $opis ) . '</p><ul>';
		foreach ( $jednostki as $j ) {
			$tekst = $j['nazwa'] . ( isset( $j['powod'] ) ? ' — ' . $j['powod'] : '' );
			echo '<li>' . ( '' !== $j['url'] ? '<a href="' . esc_url( $j['url'] ) . '">' . esc_html( $tekst ) . '</a>' : esc_html( $tekst ) ) . '</li>';
		}
		echo '</ul></details>';
	};
	echo '<p>Jednostek bez położenia nie da się przypisać do województwa, więc nie ma ich na liście żadnego okręgu. Jeśli to jednostka Twojego okręgu, poproś jej drużynowego (albo komendę) o ustawienie położenia w spisie. Lista obejmuje całą Polskę.</p>';
	$lista( 'Jednostki bez położenia albo z błędnym', 'Te jednostki nie trafiają na listę na stronie.', $dane['bledne'] );
	$lista( 'Jednostki poza granicami Polski', 'Położenie w spisie wskazuje miejsce za granicą — zwykle błąd na mapie albo jednostka poza krajem.', $dane['poza'] );
	if ( $dane['poprawione'] ) {
		echo '<p>' . esc_html( sprintf( 'Poprawione automatycznie (długość geograficzna przesunięta o 360°): %d.', $dane['poprawione'] ) ) . '</p>';
	}
}
