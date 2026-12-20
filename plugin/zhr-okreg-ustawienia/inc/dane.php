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

/**
 * Numery telefonów w polu tekstowym. Pole bywa wypełnione kilkoma numerami z opisami („500 000 911 (Przewodniczący),
 * 500 000 913”, „… / …”, same spacje), więc każdy numer jest osobno: ciąg cyfr z odstępami, kreskami, kropkami
 * i nawiasami, co najmniej 9 cyfr (krótsze, np. „wew. 12”, zostają tekstem). Ciąg dłuższy niż jeden numer (dwa numery
 * rozdzielone tylko spacjami) dzielony jest po grupach cyfr na numery po 9 cyfr (11 z „+” na początku).
 *
 * @param string $tekst Zawartość pola.
 * @return array<int, array{0: string, 1: string}> Kawałki [tekst, tel] — tel '' dla zwykłego tekstu.
 */
function zhr_okreg_numery( $tekst ) {
	$tekst = (string) $tekst;
	$out   = array();
	$poz   = 0;
	preg_match_all( '/\+?\d(?:[\s.\-()]*\d)+/u', $tekst, $m, PREG_OFFSET_CAPTURE );
	foreach ( $m[0] as list( $ciag, $od ) ) {
		if ( $od > $poz ) {
			$out[] = array( substr( $tekst, $poz, $od - $poz ), '' );
		}
		$poz   = $od + strlen( $ciag );
		$cyfry = strlen( preg_replace( '/\D/', '', $ciag ) );
		if ( $cyfry < 9 ) {
			$out[] = array( $ciag, '' );
			continue;
		}
		// Grupy cyfr z separatorami; numer kończy się, gdy zbierze 9 cyfr (11 z „+”), chyba że cały ciąg to jeden numer.
		$cel    = $cyfry <= 12 ? $cyfry : ( str_starts_with( $ciag, '+' ) ? 11 : 9 );
		$czesci = preg_split( '/([\s.\-()]+)/u', $ciag, -1, PREG_SPLIT_DELIM_CAPTURE );
		$numer  = '';
		$ile    = 0;
		foreach ( $czesci as $n => $c ) {
			if ( 1 === $n % 2 ) { // Separator: zostaje w numerze, chyba że numer jest już pełny.
				if ( $ile >= $cel ) {
					$out[] = array( $numer, $numer );
					$out[] = array( $c, '' );
					$numer = '';
					$ile   = 0;
				} else {
					$numer .= $c;
				}
				continue;
			}
			$numer .= $c;
			$ile   += strlen( preg_replace( '/\D/', '', $c ) );
		}
		if ( '' !== $numer ) {
			$out[] = array( $numer, $ile >= 9 ? $numer : '' );
		}
	}
	if ( $poz < strlen( $tekst ) ) {
		$out[] = array( substr( $tekst, $poz ), '' );
	}
	foreach ( $out as &$k ) {
		$k[1] = '' === $k[1] ? '' : 'tel:' . preg_replace( '/[^0-9+]/', '', $k[1] );
	}
	unset( $k );
	return $out;
}

/**
 * Adres tel: pierwszego numeru z pola ('' gdy nie ma numeru) — do przycisków „Zadzwoń”.
 *
 * @param string $nr Zawartość pola.
 * @return string
 */
function zhr_okreg_tel( $nr ) {
	foreach ( zhr_okreg_numery( $nr ) as $k ) {
		if ( '' !== $k[1] ) {
			return $k[1];
		}
	}
	return '';
}

/**
 * Pole telefonu jako HTML: każdy numer osobnym odnośnikiem tel:, opisy i separatory jako tekst.
 *
 * @param string $tekst Zawartość pola.
 * @return string HTML (zabezpieczony).
 */
function zhr_okreg_tel_linki( $tekst ) {
	$html = '';
	foreach ( zhr_okreg_numery( trim( (string) $tekst ) ) as list( $t, $tel ) ) {
		$html .= '' === $tel ? esc_html( $t ) : '<a href="' . esc_attr( $tel ) . '">' . esc_html( trim( $t ) ) . '</a>';
	}
	return $html;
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
			return zhr_okreg_tel_linki( $get( 'telefon' ) );
		case 'telefon_przycisk': // Kontakt: „Zadzwoń: numer” (pierwszy numer z pola).
			foreach ( zhr_okreg_numery( $get( 'telefon' ) ) as $k ) {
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
				// Bez powtórzeń po numerach (pole biura bywa wypełnione kilkoma numerami, które mają też funkcje niżej).
				$nowe = array_diff( array_filter( array_column( zhr_okreg_numery( $r['telefon'] ), 1 ) ), array_keys( $numery ) );
				if ( ! $nowe ) {
					continue;
				}
				$numery += array_fill_keys( $nowe, true );
				$linie[] = 'tel. ' . zhr_okreg_tel_linki( $r['telefon'] ) . ( '' !== $r['tytul'] ? ' – ' . esc_html( $r['tytul'] ) : '' );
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
		case 'dane_formalne': // Stopka (makiety v3.1): „© rok nazwa · NIP Okręgu … · REGON Okręgu … · KRS … (ZHR)”.
			$czesci = array( '© ' . wp_date( 'Y' ) . ' ' . ( '' !== $get( 'nazwa_pelna' ) ? $get( 'nazwa_pelna' ) : 'Związek Harcerstwa Rzeczypospolitej – ' . get_bloginfo( 'name' ) ) );
			if ( '' !== $get( 'nip' ) ) {
				$czesci[] = 'NIP Okręgu ' . $get( 'nip' );
			}
			if ( '' !== $get( 'regon' ) ) {
				$czesci[] = 'REGON Okręgu ' . $get( 'regon' );
			}
			$czesci[] = '' !== $krs_wlasny ? 'KRS ' . $krs_wlasny : 'KRS ' . ZHR_OKREG_KRS_ZHR . ' (Związek Harcerstwa Rzeczypospolitej)';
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
				? '<span id="a11y-telefon">' . zhr_okreg_tel_linki( $t ) . '</span>'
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
			$html .= '' !== $t ? ( '' !== $e ? ', ' : ': ' ) . zhr_okreg_tel_linki( $t ) : '';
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
					'rola_telefon_link' => zhr_okreg_tel_linki( $r['telefon'] ),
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
	foreach ( zhr_okreg_pola() as $klucz => $p ) {
		$k[ $klucz ] = $k[ $klucz ] ?? $p[0];
	}
	return $k;
}
