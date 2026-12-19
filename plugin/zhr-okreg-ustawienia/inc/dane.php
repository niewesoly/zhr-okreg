<?php
/**
 * Model danych okręgu: pola, role z formą żeńską/męską, wartości pochodne (KRS, administrator danych, linki).
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

/** Pola tekstowe ustawień: klucz => [etykieta, typ, podpowiedź]. */
function zhr_okreg_pola() {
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

/** Pola tak/nie. */
function zhr_okreg_pola_tak_nie() {
	return array(
		'osobowosc_prawna' => 'Okręg ma osobowość prawną (jest administratorem danych na swojej stronie)',
		'opp_wlasny'       => 'Okręg ma własny status organizacji pożytku publicznego (1,5% na KRS okręgu)',
		'bez_rocket'       => 'Wyłącz Rocket Loader Cloudflare dla skryptów strony (zalecane: poprawny HTML, skrypty działają od razu)',
	);
}

/** Pola obrazów (identyfikator załącznika). */
function zhr_okreg_pola_obrazy() {
	return array(
		'logo_ciemne' => 'Logo na ciemne tło (stopka)',
		'kontur'      => 'Kontur regionu (ozdoba, bez tekstu)',
	);
}

/** Typowe funkcje z formą męską i żeńską. Okręg może dopisać własne (wiersze „inna funkcja”). */
function zhr_okreg_funkcje() {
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

/** Liczba wierszy ról na ekranie (bez JS). */
const ZHR_OKREG_ROLE_WIERSZE = 10;

/** Surowe ustawienia (tablica). */
function zhr_okreg_ustawienia() {
	$o = get_option( ZHR_OKREG_OPCJA, array() );
	return is_array( $o ) ? $o : array();
}

/**
 * Role z ustawień: lista [klucz, tytul, email, telefon]. Tytuł w formie wybranej dla osoby.
 *
 * @return array<int, array{klucz:string, tytul:string, email:string, telefon:string, sprawy:string}>
 */
function zhr_okreg_role() {
	$out = array();
	foreach ( (array) ( zhr_okreg_ustawienia()['role'] ?? array() ) as $r ) {
		$funkcje = zhr_okreg_funkcje();
		$klucz   = (string) ( $r['funkcja'] ?? '' );
		if ( '' === $klucz || ! isset( $funkcje[ $klucz ] ) ) {
			continue;
		}
		$forma = ( 'z' === ( $r['forma'] ?? '' ) ) ? 1 : 0;
		$tytul = 'inna' === $klucz ? (string) ( $r['wlasna'] ?? '' ) : $funkcje[ $klucz ][ $forma ];
		if ( '' === trim( $tytul ) ) {
			continue;
		}
		$out[] = array(
			'klucz'   => 'inna' === $klucz ? sanitize_title( $tytul ) : $klucz,
			'tytul'   => $tytul,
			'email'   => (string) ( $r['email'] ?? '' ),
			'telefon' => (string) ( $r['telefon'] ?? '' ),
			'sprawy'  => (string) ( $r['sprawy'] ?? '' ),
		);
	}
	return $out;
}

/** Numer telefonu do linku tel: (bez spacji). */
function zhr_okreg_tel( $nr ) {
	$nr = preg_replace( '/[^0-9+]/', '', (string) $nr );
	return '' === $nr ? '' : 'tel:' . $nr;
}

/**
 * Wartość dla powiązania bloku. Zwraca '' gdy brak danych (blok zostanie ukryty).
 *
 * @param string $klucz Klucz pola albo wartości pochodnej.
 * @param array  $args  Argumenty powiązania (np. rola).
 * @return string Tekst albo HTML (już zabezpieczony).
 */
function zhr_okreg_wartosc( $klucz, $args = array() ) {
	$o          = zhr_okreg_ustawienia();
	$get        = static fn( $k ) => trim( (string) ( $o[ $k ] ?? '' ) );
	$krs_wlasny = preg_replace( '/\D/', '', $get( 'krs_wlasny' ) );

	switch ( $klucz ) {
		case 'nazwa':
			return esc_html( get_bloginfo( 'name' ) );
		case 'nazwa_zhr': // Nadtytuł: „Związek Harcerstwa Rzeczypospolitej · Okręg …”.
			return esc_html( 'Związek Harcerstwa Rzeczypospolitej · ' . get_bloginfo( 'name' ) );
		case 'telefon_url':
			return zhr_okreg_tel( $get( 'telefon' ) );
		case 'telefon_link':
			return '' === $get( 'telefon' ) ? '' : '<a href="' . esc_attr( zhr_okreg_tel( $get( 'telefon' ) ) ) . '">' . esc_html( $get( 'telefon' ) ) . '</a>';
		case 'email_url':
			return '' === $get( 'email' ) ? '' : 'mailto:' . sanitize_email( $get( 'email' ) );
		case 'email_link':
			return '' === $get( 'email' ) ? '' : '<a href="' . esc_attr( 'mailto:' . sanitize_email( $get( 'email' ) ) ) . '">' . esc_html( $get( 'email' ) ) . '</a>';
		case 'telefony_linki': // Stopka: telefon biura i telefony funkcyjne (bez powtórzeń), jeden pod drugim.
			$linie  = array();
			$numery = array();
			foreach ( array_merge(
				array(
					array(
						'telefon' => $get( 'telefon' ),
						'tytul'   => '',
					),
				),
				zhr_okreg_role()
			) as $r ) {
				$nr = zhr_okreg_tel( $r['telefon'] );
				if ( '' === $nr || isset( $numery[ $nr ] ) ) {
					continue;
				}
				$numery[ $nr ] = true;
				$linie[]       = 'tel. <a href="' . esc_attr( $nr ) . '">' . esc_html( trim( $r['telefon'] ) ) . '</a>' . ( '' !== $r['tytul'] ? ' – ' . esc_html( $r['tytul'] ) : '' );
			}
			return implode( '<br>', $linie );
		case 'profile_linki': // Stopka: profile okręgu w serwisach społecznościowych.
			$linki = array();
			foreach ( array(
				'facebook'  => 'Facebook',
				'instagram' => 'Instagram',
				'youtube'   => 'YouTube',
			) as $k => $nazwa ) {
				if ( '' !== $get( $k ) ) {
					$linki[] = '<a href="' . esc_url( $get( $k ) ) . '">' . esc_html( $nazwa ) . '</a>';
				}
			}
			return implode( ' · ', $linki );
		case 'krs':
			return '' !== $krs_wlasny ? $krs_wlasny : ZHR_OKREG_KRS_ZHR;
		case 'krs_1procent': // 1,5% idzie na KRS organizacji z OPP: zwykle ZHR.
			return ( '' !== $krs_wlasny && ! empty( $o['opp_wlasny'] ) ) ? $krs_wlasny : ZHR_OKREG_KRS_ZHR;
		case 'krs_1procent_etykieta':
			return ( '' !== $krs_wlasny && ! empty( $o['opp_wlasny'] ) && '' !== $get( 'nazwa_pelna' ) )
				? esc_html( 'Numer KRS · ' . $get( 'nazwa_pelna' ) )
				: esc_html( 'Numer KRS · Związek Harcerstwa Rzeczypospolitej' );
		case 'krs_opis':
			return '' !== $krs_wlasny
				? esc_html( sprintf( 'KRS %s', $krs_wlasny ) )
				: esc_html( sprintf( 'Okręg jest terenową jednostką organizacyjną Związku Harcerstwa Rzeczypospolitej (KRS ZHR %s)', ZHR_OKREG_KRS_ZHR ) );
		case 'dane_formalne':
			$czesci   = array();
			$czesci[] = '' !== $krs_wlasny ? 'KRS ' . $krs_wlasny : 'KRS Związku Harcerstwa Rzeczypospolitej ' . ZHR_OKREG_KRS_ZHR;
			if ( '' !== $get( 'nip' ) ) {
				$czesci[] = 'NIP ' . $get( 'nip' );
			}
			if ( '' !== $get( 'regon' ) ) {
				$czesci[] = 'REGON ' . $get( 'regon' );
			}
			return esc_html( implode( ' · ', $czesci ) );
		case 'administrator': // Administrator danych na stronie (polityka prywatności).
			if ( ! empty( $o['osobowosc_prawna'] ) && '' !== $get( 'nazwa_pelna' ) ) {
				return esc_html( $get( 'nazwa_pelna' ) . ( '' !== $get( 'adres' ) ? ', ' . $get( 'adres' ) : '' ) );
			}
			return esc_html( 'Związek Harcerstwa Rzeczypospolitej z siedzibą w Warszawie, ul. Litewska 11/13' );
		case 'deklaracja_wstep': // Deklaracja dostępności: identyfikatory a11y-* wg wzoru ustawy.
			$podmiot = '' !== $get( 'nazwa_pelna' ) ? $get( 'nazwa_pelna' ) : 'Związek Harcerstwa Rzeczypospolitej – ' . get_bloginfo( 'name' );
			return '<span id="a11y-podmiot">' . esc_html( $podmiot ) . '</span> zobowiązuje się zapewnić dostępność swojej <span id="a11y-zakres">strony internetowej</span> zgodnie z ustawą z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych i aplikacji mobilnych podmiotów publicznych.';
		case 'deklaracja_url':
			return 'Deklaracja dostępności dotyczy strony <a href="' . esc_url( home_url( '/' ) ) . '" id="a11y-url">' . esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</a>.';
		case 'deklaracja_kontakt': // Osoba do kontaktu = funkcja z ustawień (forma ż/m), zapasowo biuro okręgu.
			$kto = 'biuro okręgu';
			$e   = $get( 'email' );
			$t   = $get( 'telefon' );
			foreach ( zhr_okreg_role() as $r ) {
				if ( ( $args['rola'] ?? 'sekretarz' ) === $r['klucz'] && '' !== $r['email'] ) {
					$kto = $r['tytul'];
					$e   = $r['email'];
					$t   = '' !== $r['telefon'] ? $r['telefon'] : $t;
				}
			}
			if ( '' === $e ) {
				return '';
			}
			$tel = '' !== $t
				? '<a id="a11y-telefon" href="' . esc_attr( zhr_okreg_tel( $t ) ) . '">' . esc_html( $t ) . '</a>'
				: '<span id="a11y-telefon">[DO UZUPEŁNIENIA: telefon funkcyjny w Ustawieniach okręgu]</span>';
			return 'Osoba do kontaktu w sprawie dostępności: <span id="a11y-kontakt">' . esc_html( $kto ) . '</span>, e-mail: <a id="a11y-email" href="' . esc_attr( 'mailto:' . sanitize_email( $e ) ) . '">' . esc_html( $e ) . '</a>, telefon: ' . $tel . '.';
		case 'ozk':
			$e = $get( 'ozk_email' );
			$t = $get( 'ozk_telefon' );
			if ( '' === $e && '' === $t ) {
				return '';
			}
			$html  = 'Okręgowy Zespół Kryzysowy';
			$html .= '' !== $e ? ': <a href="' . esc_attr( 'mailto:' . sanitize_email( $e ) ) . '">' . esc_html( $e ) . '</a>' : '';
			$html .= '' !== $t ? ( '' !== $e ? ', ' : ': ' ) . '<a href="' . esc_attr( zhr_okreg_tel( $t ) ) . '">' . esc_html( $t ) . '</a>' : '';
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
				return match ( $klucz ) {
					'rola_tytul'       => esc_html( $r['tytul'] ),
					'rola_email'       => esc_html( $r['email'] ),
					'rola_email_url'   => '' === $r['email'] ? '' : 'mailto:' . sanitize_email( $r['email'] ),
					'rola_telefon_url' => zhr_okreg_tel( $r['telefon'] ),
					'rola_email_link'  => '' === $r['email'] ? '' : '<a href="' . esc_attr( 'mailto:' . sanitize_email( $r['email'] ) ) . '">' . esc_html( $r['email'] ) . '</a>',
					'rola_telefon_link' => '' === $r['telefon'] ? '' : '<a href="' . esc_attr( zhr_okreg_tel( $r['telefon'] ) ) . '">' . esc_html( $r['telefon'] ) . '</a>',
				};
			}
			return '';
		case 'logo_ciemne_url':
		case 'kontur_url':
			$id = (int) ( $o[ str_replace( '_url', '', $klucz ) ] ?? 0 );
			return $id ? (string) wp_get_attachment_image_url( $id, 'logo_ciemne_url' === $klucz ? 'thumbnail' : 'full' ) : '';
		default:
			$pola = zhr_okreg_pola();
			if ( ! isset( $pola[ $klucz ] ) ) {
				return '';
			}
			return 'url' === $pola[ $klucz ][1] ? esc_url( $get( $klucz ) ) : esc_html( $get( $klucz ) );
	}
}

/** Klucze dostępne do powiązania (etykiety dla edytora). */
function zhr_okreg_klucze() {
	$k = array(
		'nazwa'                 => 'Nazwa okręgu (z ustawień WordPressa)',
		'nazwa_zhr'             => 'Związek Harcerstwa Rzeczypospolitej · nazwa okręgu',
		'telefon_link'          => 'Telefon (link)',
		'telefon_url'           => 'Telefon – adres tel:',
		'email_link'            => 'E-mail (link)',
		'email_url'             => 'E-mail – adres mailto:',
		'telefony_linki'        => 'Telefony: biuro i funkcje (stopka)',
		'profile_linki'         => 'Profile: Facebook · Instagram · YouTube (linki)',
		'krs'                   => 'KRS (okręgu albo ZHR)',
		'krs_1procent'          => 'KRS do 1,5%',
		'krs_1procent_etykieta' => 'KRS do 1,5% – etykieta („Numer KRS · …”)',
		'krs_opis'              => 'KRS – opis',
		'dane_formalne'         => 'KRS · NIP · REGON',
		'administrator'         => 'Administrator danych (polityka prywatności)',
		'ozk'                   => 'Okręgowy Zespół Kryzysowy – kontakt',
		'deklaracja_wstep'      => 'Deklaracja dostępności – wstęp (podmiot)',
		'deklaracja_url'        => 'Deklaracja dostępności – adres strony',
		'deklaracja_kontakt'    => 'Deklaracja dostępności – osoba do kontaktu',
		'logo_ciemne_url'       => 'Logo na ciemne tło – adres obrazu',
		'kontur_url'            => 'Kontur regionu – adres obrazu',
	);
	foreach ( zhr_okreg_pola() as $klucz => $p ) {
		$k[ $klucz ] = $k[ $klucz ] ?? $p[0];
	}
	return $k;
}
