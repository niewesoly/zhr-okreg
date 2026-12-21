<?php
/**
 * District data model: fields, roles with female/male form, derived values (KRS, data controller, links).
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

/** Text settings fields: key => [label, type, hint]. */
function zhr_okreg_fields() {
	return array(
		'nazwa_pelna'      => array( 'Pełna nazwa jednostki', 'text', 'np. „Związek Harcerstwa Rzeczypospolitej – Okręg …”' ),
		'adres'            => array( 'Adres biura', 'text', 'ulica, kod, miejscowość' ),
		'telefon'          => array( 'Telefon (funkcyjny)', 'tel', 'numer biura albo telefon funkcyjny, nie prywatny' ),
		'email'            => array( 'E-mail (funkcyjny)', 'email', '' ),
		'nip'              => array( 'NIP okręgu', 'text', '' ),
		'regon'            => array( 'REGON okręgu', 'text', '' ),
		'krs_wlasny'       => array( 'KRS okręgu (jeśli okręg ma własny wpis)', 'text', 'Puste = okręg bez własnego wpisu; strona poda KRS ZHR.' ),
		'ozk_email'        => array( 'Okręgowy Zespół Kryzysowy – e-mail', 'email', 'Wymagane przez Standardy Ochrony Małoletnich ZHR.' ),
		'ozk_telefon'      => array( 'Okręgowy Zespół Kryzysowy – telefon (opcjonalnie)', 'tel', '' ),
		'kalendarz_url'    => array( 'Kalendarz Google – adres publiczny', 'url', 'Kalendarz Google → Ustawienia → wybierz kalendarz → Integrowanie kalendarza → „Publiczny adres URL kalendarza”. Nie wklejaj „Tajnego adresu w formacie iCal”.' ),
		'arkusz_jednostki' => array( 'Arkusz Google – gromady i drużyny', 'url', 'W Arkuszu Google: Plik → Udostępnij → Opublikuj w internecie → jedna karta → CSV → Opublikuj; wklej skopiowany link.' ),
		'arkusz_kody'      => array( 'Arkusz Google – kody jednostek do 1,5%', 'url', 'Jak wyżej: Plik → Udostępnij → Opublikuj w internecie → jedna karta → CSV.' ),
		'facebook'         => array( 'Facebook', 'url', '' ),
		'instagram'        => array( 'Instagram', 'url', '' ),
		'youtube'          => array( 'YouTube', 'url', '' ),
	);
}

/** Yes/no fields. */
function zhr_okreg_yes_no_fields() {
	return array(
		'osobowosc_prawna' => 'Okręg ma osobowość prawną (jest administratorem danych na swojej stronie)',
		'opp_wlasny'       => 'Okręg ma własny status organizacji pożytku publicznego (1,5% na KRS okręgu)',
		'bez_rocket'       => 'Wyłącz Rocket Loader Cloudflare dla skryptów strony (zalecane: poprawny HTML, skrypty działają od razu)',
	);
}

/** Image fields (attachment ID). */
function zhr_okreg_image_fields() {
	return array(
		'logo_ciemne' => 'Logo na ciemne tło (stopka)',
		'kontur'      => 'Kontur regionu (ozdoba, bez tekstu)',
	);
}

/** Common roles with male and female form. A district can add its own (rows „inna funkcja”). */
function zhr_okreg_role_titles() {
	return array(
		'przewodniczacy'       => array( 'Przewodniczący Zarządu Okręgu', 'Przewodnicząca Zarządu Okręgu' ),
		'wiceprzewodniczacy'   => array( 'Wiceprzewodniczący Zarządu Okręgu', 'Wiceprzewodnicząca Zarządu Okręgu' ),
		'skarbnik'             => array( 'Skarbnik Zarządu Okręgu', 'Skarbniczka Zarządu Okręgu' ),
		'sekretarz'            => array( 'Sekretarz Okręgu', 'Sekretarka Okręgu' ),
		'czlonek'              => array( 'Członek Zarządu Okręgu', 'Członkini Zarządu Okręgu' ),
		'komendant_harcerzy'   => array( 'Komendant Chorągwi Harcerzy', 'Komendant Chorągwi Harcerzy' ),
		'komendantka_harcerek' => array( 'Komendantka Chorągwi Harcerek', 'Komendantka Chorągwi Harcerek' ),
		'inna'                 => array( '', '' ),
	);
}

/** Number of role rows on the screen (no JS). */
const ZHR_OKREG_ROLE_WIERSZE = 10;
const ZHR_OKREG_ROLE_ROWS    = ZHR_OKREG_ROLE_WIERSZE;

/** Raw settings (array). */
function zhr_okreg_settings() {
	$o = get_option( ZHR_OKREG_OPTION, array() );
	return is_array( $o ) ? $o : array();
}

/**
 * Roles from the settings: list [klucz, tytul, email, telefon]. Title in the form chosen for the person.
 *
 * @return array<int, array{klucz:string, tytul:string, email:string, telefon:string, sprawy:string}>
 */
function zhr_okreg_role() {
	$out = array();
	foreach ( (array) ( zhr_okreg_settings()['role'] ?? array() ) as $r ) {
		$role_titles = zhr_okreg_role_titles();
		$key         = (string) ( $r['funkcja'] ?? '' );
		if ( '' === $key || ! isset( $role_titles[ $key ] ) ) {
			continue;
		}
		$form  = ( 'z' === ( $r['forma'] ?? '' ) ) ? 1 : 0;
		$title = 'inna' === $key ? (string) ( $r['wlasna'] ?? '' ) : $role_titles[ $key ][ $form ];
		if ( '' === trim( $title ) ) {
			continue;
		}
		$out[] = array(
			'klucz'   => 'inna' === $key ? sanitize_title( $title ) : $key,
			'tytul'   => $title,
			'email'   => (string) ( $r['email'] ?? '' ),
			'telefon' => (string) ( $r['telefon'] ?? '' ),
			'sprawy'  => (string) ( $r['sprawy'] ?? '' ),
		);
	}
	return $out;
}

/**
 * Phone numbers in a text field. The field is sometimes filled with several numbers with descriptions („500 000 911 (Przewodniczący),
 * 500 000 913”, „… / …”, spaces only), so each number is separate: a digit string with spaces, dashes, dots
 * and parentheses, at least 9 digits (shorter ones, e.g. „wew. 12”, stay text). A string longer than one number (two numbers
 * separated only by spaces) is split by digit groups into numbers of 9 digits (11 with a leading „+”).
 *
 * @param string $text Field content.
 * @return array<int, array{0: string, 1: string}> Pieces [tekst, tel] — tel is '' for plain text.
 */
function zhr_okreg_phone_numbers( $text ) {
	$text = (string) $text;
	$out  = array();
	$pos  = 0;
	preg_match_all( '/\+?\d(?:[\s.\-()]*\d)+/u', $text, $m, PREG_OFFSET_CAPTURE );
	foreach ( $m[0] as list( $needle, $offset ) ) {
		if ( $offset > $pos ) {
			$out[] = array( substr( $text, $pos, $offset - $pos ), '' );
		}
		$pos    = $offset + strlen( $needle );
		$digits = strlen( preg_replace( '/\D/', '', $needle ) );
		if ( $digits < 9 ) {
			$out[] = array( $needle, '' );
			continue;
		}
		// Digit groups with separators; a number ends when it has 9 digits (11 with „+”), unless the whole string is one number.
		$target   = $digits <= 12 ? $digits : ( str_starts_with( $needle, '+' ) ? 11 : 9 );
		$parts    = preg_split( '/([\s.\-()]+)/u', $needle, -1, PREG_SPLIT_DELIM_CAPTURE );
		$number   = '';
		$how_many = 0;
		foreach ( $parts as $n => $c ) {
			if ( 1 === $n % 2 ) { // Separator: stays in the number unless the number is already complete.
				if ( $how_many >= $target ) {
					$out[]    = array( $number, $number );
					$out[]    = array( $c, '' );
					$number   = '';
					$how_many = 0;
				} else {
					$number .= $c;
				}
				continue;
			}
			$number   .= $c;
			$how_many += strlen( preg_replace( '/\D/', '', $c ) );
		}
		if ( '' !== $number ) {
			$out[] = array( $number, $how_many >= 9 ? $number : '' );
		}
	}
	if ( $pos < strlen( $text ) ) {
		$out[] = array( substr( $text, $pos ), '' );
	}
	foreach ( $out as &$k ) {
		$k[1] = '' === $k[1] ? '' : 'tel:' . preg_replace( '/[^0-9+]/', '', $k[1] );
	}
	unset( $k );
	return $out;
}

/**
 * tel: URL of the first number in the field ('' when there is no number) — for the „Zadzwoń” buttons.
 *
 * @param string $nr Field content.
 * @return string
 */
function zhr_okreg_tel( $nr ) {
	foreach ( zhr_okreg_phone_numbers( $nr ) as $k ) {
		if ( '' !== $k[1] ) {
			return $k[1];
		}
	}
	return '';
}

/**
 * Phone field as HTML: each number as a separate tel: link, descriptions and separators as text.
 *
 * @param string $text Field content.
 * @return string HTML (escaped).
 */
function zhr_okreg_tel_links( $text ) {
	$html = '';
	foreach ( zhr_okreg_phone_numbers( trim( (string) $text ) ) as list( $t, $tel ) ) {
		$html .= '' === $tel ? esc_html( $t ) : '<a href="' . esc_attr( $tel ) . '">' . esc_html( trim( $t ) ) . '</a>';
	}
	return $html;
}

/**
 * Value for a block binding. Returns '' when there is no data (the block will be hidden).
 *
 * @param string $key Field key or derived value key.
 * @param array  $args  Binding arguments (e.g. rola).
 * @return string Text or HTML (already escaped).
 */
function zhr_okreg_value( $key, $args = array() ) {
	$o       = zhr_okreg_settings();
	$get     = static fn( $k ) => trim( (string) ( $o[ $k ] ?? '' ) );
	$own_krs = preg_replace( '/\D/', '', $get( 'krs_wlasny' ) );

	switch ( $key ) {
		case 'nazwa':
			return esc_html( get_bloginfo( 'name' ) );
		case 'nazwa_zhr': // Overline: „Związek Harcerstwa Rzeczypospolitej · Okręg …”.
			return esc_html( 'Związek Harcerstwa Rzeczypospolitej · ' . get_bloginfo( 'name' ) );
		case 'telefon_url':
			return zhr_okreg_tel( $get( 'telefon' ) );
		case 'telefon_link':
			return zhr_okreg_tel_links( $get( 'telefon' ) );
		case 'telefon_przycisk': // Contact: „Zadzwoń: numer” (first number from the field).
			foreach ( zhr_okreg_phone_numbers( $get( 'telefon' ) ) as $k ) {
				if ( '' !== $k[1] ) {
					return esc_html( 'Zadzwoń: ' . trim( $k[0] ) );
				}
			}
			return '';
		case 'email_przycisk':
			return '' === $get( 'email' ) ? '' : esc_html( 'Napisz: ' . $get( 'email' ) );
		case 'email_url':
			return '' === $get( 'email' ) ? '' : 'mailto:' . sanitize_email( $get( 'email' ) );
		case 'email_link':
			return '' === $get( 'email' ) ? '' : '<a href="' . esc_attr( 'mailto:' . sanitize_email( $get( 'email' ) ) ) . '">' . esc_html( $get( 'email' ) ) . '</a>';
		case 'telefony_linki': // Footer: office phone and role phones (without duplicates), one below another.
			$lines   = array();
			$numbers = array();
			foreach ( array_merge(
				array(
					array(
						'telefon' => $get( 'telefon' ),
						'tytul'   => '',
					),
				),
				zhr_okreg_role()
			) as $r ) {
				// No duplicate numbers (the office field is sometimes filled with several numbers that also belong to roles below).
				$new_items = array_diff( array_filter( array_column( zhr_okreg_phone_numbers( $r['telefon'] ), 1 ) ), array_keys( $numbers ) );
				if ( ! $new_items ) {
					continue;
				}
				$numbers += array_fill_keys( $new_items, true );
				$lines[]  = 'tel. ' . zhr_okreg_tel_links( $r['telefon'] ) . ( '' !== $r['tytul'] ? ' – ' . esc_html( $r['tytul'] ) : '' );
			}
			return implode( '<br>', $lines );
		case 'profile_linki': // Footer: district social media profiles.
			$links = array();
			foreach ( array(
				'facebook'  => 'Facebook',
				'instagram' => 'Instagram',
				'youtube'   => 'YouTube',
			) as $k => $name_value ) {
				if ( '' !== $get( $k ) ) {
					$links[] = '<a href="' . esc_url( $get( $k ) ) . '">' . esc_html( $name_value ) . '</a>';
				}
			}
			return implode( ' · ', $links );
		case 'krs':
			return '' !== $own_krs ? $own_krs : ZHR_OKREG_KRS_ZHR;
		case 'krs_1procent': // The 1.5% tax donation goes to the KRS of an organisation with OPP status: usually ZHR.
			return ( '' !== $own_krs && ! empty( $o['opp_wlasny'] ) ) ? $own_krs : ZHR_OKREG_KRS_ZHR;
		case 'krs_1procent_etykieta':
			return ( '' !== $own_krs && ! empty( $o['opp_wlasny'] ) && '' !== $get( 'nazwa_pelna' ) )
				? esc_html( 'Numer KRS · ' . $get( 'nazwa_pelna' ) )
				: esc_html( 'Numer KRS · Związek Harcerstwa Rzeczypospolitej' );
		case 'krs_opis':
			return '' !== $own_krs
				? esc_html( sprintf( 'KRS %s', $own_krs ) )
				: esc_html( sprintf( 'Okręg jest terenową jednostką organizacyjną Związku Harcerstwa Rzeczypospolitej (KRS ZHR %s)', ZHR_OKREG_KRS_ZHR ) );
		case 'dane_formalne': // Footer (mockups v3.1): „© rok nazwa · NIP Okręgu … · REGON Okręgu … · KRS … (ZHR)”.
			$parts = array( '© ' . wp_date( 'Y' ) . ' ' . ( '' !== $get( 'nazwa_pelna' ) ? $get( 'nazwa_pelna' ) : 'Związek Harcerstwa Rzeczypospolitej – ' . get_bloginfo( 'name' ) ) );
			if ( '' !== $get( 'nip' ) ) {
				$parts[] = 'NIP Okręgu ' . $get( 'nip' );
			}
			if ( '' !== $get( 'regon' ) ) {
				$parts[] = 'REGON Okręgu ' . $get( 'regon' );
			}
			$parts[] = '' !== $own_krs ? 'KRS ' . $own_krs : 'KRS ' . ZHR_OKREG_KRS_ZHR . ' (Związek Harcerstwa Rzeczypospolitej)';
			return esc_html( implode( ' · ', $parts ) );
		case 'administrator': // Data controller on the site (privacy policy).
			if ( ! empty( $o['osobowosc_prawna'] ) && '' !== $get( 'nazwa_pelna' ) ) {
				return esc_html( $get( 'nazwa_pelna' ) . ( '' !== $get( 'adres' ) ? ', ' . $get( 'adres' ) : '' ) );
			}
			return esc_html( 'Związek Harcerstwa Rzeczypospolitej z siedzibą w Warszawie, ul. Litewska 11/13' );
		case 'deklaracja_wstep': // Accessibility statement: a11y-* identifiers following the statutory template.
			$entity = '' !== $get( 'nazwa_pelna' ) ? $get( 'nazwa_pelna' ) : 'Związek Harcerstwa Rzeczypospolitej – ' . get_bloginfo( 'name' );
			return '<span id="a11y-podmiot">' . esc_html( $entity ) . '</span> zobowiązuje się zapewnić dostępność swojej <span id="a11y-zakres">strony internetowej</span> zgodnie z ustawą z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych i aplikacji mobilnych podmiotów publicznych.';
		case 'deklaracja_url':
			return 'Deklaracja dostępności dotyczy strony <a href="' . esc_url( home_url( '/' ) ) . '" id="a11y-url">' . esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</a>.';
		case 'deklaracja_kontakt': // Contact person = role from the settings (female/male form), with the district office as fallback.
			$who = 'biuro okręgu';
			$e   = $get( 'email' );
			$t   = $get( 'telefon' );
			foreach ( zhr_okreg_role() as $r ) {
				if ( ( $args['rola'] ?? 'sekretarz' ) === $r['klucz'] && '' !== $r['email'] ) {
					$who = $r['tytul'];
					$e   = $r['email'];
					$t   = '' !== $r['telefon'] ? $r['telefon'] : $t;
				}
			}
			if ( '' === $e ) {
				return '';
			}
			$tel = '' !== $t
				? '<span id="a11y-telefon">' . zhr_okreg_tel_links( $t ) . '</span>'
				: '<span id="a11y-telefon">[DO UZUPEŁNIENIA: telefon funkcyjny w Ustawieniach okręgu]</span>';
			return 'Osoba do kontaktu w sprawie dostępności: <span id="a11y-kontakt">' . esc_html( $who ) . '</span>, e-mail: <a id="a11y-email" href="' . esc_attr( 'mailto:' . sanitize_email( $e ) ) . '">' . esc_html( $e ) . '</a>, telefon: ' . $tel . '.';
		case 'ozk':
			$e = $get( 'ozk_email' );
			$t = $get( 'ozk_telefon' );
			if ( '' === $e && '' === $t ) {
				return '';
			}
			$html  = 'Okręgowy Zespół Kryzysowy';
			$html .= '' !== $e ? ': <a href="' . esc_attr( 'mailto:' . sanitize_email( $e ) ) . '">' . esc_html( $e ) . '</a>' : '';
			$html .= '' !== $t ? ( '' !== $e ? ', ' : ': ' ) . zhr_okreg_tel_links( $t ) : '';
			return $html;
		case 'rola_tytul':
		case 'rola_email':
		case 'rola_email_url':
		case 'rola_email_link':
		case 'rola_telefon_url':
		case 'rola_telefon_link':
			foreach ( zhr_okreg_role() as $r ) {
				if ( ( $args['rola'] ?? '' ) !== $r['klucz'] ) {
					continue;
				}
				return match ( $key ) {
					'rola_tytul'       => esc_html( $r['tytul'] ),
					'rola_email'       => esc_html( $r['email'] ),
					'rola_email_url'   => '' === $r['email'] ? '' : 'mailto:' . sanitize_email( $r['email'] ),
					'rola_telefon_url' => zhr_okreg_tel( $r['telefon'] ),
					'rola_email_link'  => '' === $r['email'] ? '' : '<a href="' . esc_attr( 'mailto:' . sanitize_email( $r['email'] ) ) . '">' . esc_html( $r['email'] ) . '</a>',
					'rola_telefon_link' => zhr_okreg_tel_links( $r['telefon'] ),
				};
			}
			return '';
		case 'logo_ciemne_url':
		case 'kontur_url':
			$id = (int) ( $o[ str_replace( '_url', '', $key ) ] ?? 0 );
			return $id ? (string) wp_get_attachment_image_url( $id, 'logo_ciemne_url' === $key ? 'thumbnail' : 'full' ) : '';
		default:
			$fields = zhr_okreg_fields();
			if ( ! isset( $fields[ $key ] ) ) {
				return '';
			}
			return 'url' === $fields[ $key ][1] ? esc_url( $get( $key ) ) : esc_html( $get( $key ) );
	}
}

/** Keys available for binding (labels for the editor). */
function zhr_okreg_keys() {
	$k = array(
		'nazwa'                 => 'Nazwa okręgu (z ustawień WordPressa)',
		'nazwa_zhr'             => 'Związek Harcerstwa Rzeczypospolitej · nazwa okręgu',
		'telefon_link'          => 'Telefon (link)',
		'telefon_url'           => 'Telefon – adres tel:',
		'email_link'            => 'E-mail (link)',
		'telefon_przycisk'      => 'Przycisk „Zadzwoń: numer”',
		'email_przycisk'        => 'Przycisk „Napisz: e-mail”',
		'email_url'             => 'E-mail – adres mailto:',
		'telefony_linki'        => 'Telefony: biuro i funkcje (stopka)',
		'profile_linki'         => 'Profile: Facebook · Instagram · YouTube (linki)',
		'krs'                   => 'KRS (okręgu albo ZHR)',
		'krs_1procent'          => 'KRS do 1,5%',
		'krs_1procent_etykieta' => 'KRS do 1,5% – etykieta („Numer KRS · …”)',
		'krs_opis'              => 'KRS – opis',
		'dane_formalne'         => '© · NIP · REGON · KRS',
		'administrator'         => 'Administrator danych (polityka prywatności)',
		'ozk'                   => 'Okręgowy Zespół Kryzysowy – kontakt',
		'deklaracja_wstep'      => 'Deklaracja dostępności – wstęp (podmiot)',
		'deklaracja_url'        => 'Deklaracja dostępności – adres strony',
		'deklaracja_kontakt'    => 'Deklaracja dostępności – osoba do kontaktu',
		'logo_ciemne_url'       => 'Logo na ciemne tło – adres obrazu',
		'kontur_url'            => 'Kontur regionu – adres obrazu',
	);
	foreach ( zhr_okreg_fields() as $key => $p ) {
		$k[ $key ] = $k[ $key ] ?? $p[0];
	}
	return $k;
}
