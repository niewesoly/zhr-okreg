<?php
/**
 * Old function names (T449, 0.13.0): silent aliases of the English names, kept for at least one release
 * because the theme, the plugin and the sites' own code update separately. Generated; do not edit by hand.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'zhr_okreg_manifest_wymus' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_manifest_force_check().
	 * @param mixed ...$args Arguments of zhr_okreg_manifest_force_check().
	 * @return mixed
	 */
	function zhr_okreg_manifest_wymus( ...$args ) {
		return zhr_okreg_manifest_force_check( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_aktualizacja' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_update_data().
	 * @param mixed ...$args Arguments of zhr_okreg_update_data().
	 * @return mixed
	 */
	function zhr_okreg_aktualizacja( ...$args ) {
		return zhr_okreg_update_data( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_arkusz_csv_url' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_sheet_csv_url().
	 * @param mixed ...$args Arguments of zhr_okreg_sheet_csv_url().
	 * @return mixed
	 */
	function zhr_okreg_arkusz_csv_url( ...$args ) {
		return zhr_okreg_sheet_csv_url( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_csv_wiersze' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_csv_rows().
	 * @param mixed ...$args Arguments of zhr_okreg_csv_rows().
	 * @return mixed
	 */
	function zhr_okreg_csv_wiersze( ...$args ) {
		return zhr_okreg_csv_rows( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_arkusz_blad' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_sheet_error().
	 * @param mixed ...$args Arguments of zhr_okreg_sheet_error().
	 * @return mixed
	 */
	function zhr_okreg_arkusz_blad( ...$args ) {
		return zhr_okreg_sheet_error( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_arkusz_dane' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_sheet_data().
	 * @param mixed ...$args Arguments of zhr_okreg_sheet_data().
	 * @return mixed
	 */
	function zhr_okreg_arkusz_dane( ...$args ) {
		return zhr_okreg_sheet_data( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_arkusz_odswiez' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_sheet_refresh().
	 * @param mixed ...$args Arguments of zhr_okreg_sheet_refresh().
	 * @return mixed
	 */
	function zhr_okreg_arkusz_odswiez( ...$args ) {
		return zhr_okreg_sheet_refresh( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_arkusz_tabela' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_sheet_table().
	 * @param mixed ...$args Arguments of zhr_okreg_sheet_table().
	 * @return mixed
	 */
	function zhr_okreg_arkusz_tabela( ...$args ) {
		return zhr_okreg_sheet_table( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_przewijana' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_scrollable().
	 * @param mixed ...$args Arguments of zhr_okreg_scrollable().
	 * @return mixed
	 */
	function zhr_okreg_przewijana( ...$args ) {
		return zhr_okreg_scrollable( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_kalendarz_embed' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_calendar_embed().
	 * @param mixed ...$args Arguments of zhr_okreg_calendar_embed().
	 * @return mixed
	 */
	function zhr_okreg_kalendarz_embed( ...$args ) {
		return zhr_okreg_calendar_embed( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_kalendarz_ical' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_calendar_ical().
	 * @param mixed ...$args Arguments of zhr_okreg_calendar_ical().
	 * @return mixed
	 */
	function zhr_okreg_kalendarz_ical( ...$args ) {
		return zhr_okreg_calendar_ical( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_google_blad' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_google_error().
	 * @param mixed ...$args Arguments of zhr_okreg_google_error().
	 * @return mixed
	 */
	function zhr_okreg_google_blad( ...$args ) {
		return zhr_okreg_google_error( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_podpowiedz' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_admin_hint().
	 * @param mixed ...$args Arguments of zhr_okreg_admin_hint().
	 * @return mixed
	 */
	function zhr_okreg_podpowiedz( ...$args ) {
		return zhr_okreg_admin_hint( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_brak_danych' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_no_data_hint().
	 * @param mixed ...$args Arguments of zhr_okreg_no_data_hint().
	 * @return mixed
	 */
	function zhr_okreg_brak_danych( ...$args ) {
		return zhr_okreg_no_data_hint( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_naglowki_h2' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_h2_headings().
	 * @param mixed ...$args Arguments of zhr_okreg_h2_headings().
	 * @return mixed
	 */
	function zhr_okreg_naglowki_h2( ...$args ) {
		return zhr_okreg_h2_headings( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_sekcja' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_section().
	 * @param mixed ...$args Arguments of zhr_okreg_section().
	 * @return mixed
	 */
	function zhr_okreg_sekcja( ...$args ) {
		return zhr_okreg_section( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_bez_rocket_loadera' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_skip_rocket_loader().
	 * @param mixed ...$args Arguments of zhr_okreg_skip_rocket_loader().
	 * @return mixed
	 */
	function zhr_okreg_bez_rocket_loadera( ...$args ) {
		return zhr_okreg_skip_rocket_loader( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_bez_ukrywania_email' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_no_email_obfuscation().
	 * @param mixed ...$args Arguments of zhr_okreg_no_email_obfuscation().
	 * @return mixed
	 */
	function zhr_okreg_bez_ukrywania_email( ...$args ) {
		return zhr_okreg_no_email_obfuscation( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_pola' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_fields().
	 * @param mixed ...$args Arguments of zhr_okreg_fields().
	 * @return mixed
	 */
	function zhr_okreg_pola( ...$args ) {
		return zhr_okreg_fields( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_pola_tak_nie' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_yes_no_fields().
	 * @param mixed ...$args Arguments of zhr_okreg_yes_no_fields().
	 * @return mixed
	 */
	function zhr_okreg_pola_tak_nie( ...$args ) {
		return zhr_okreg_yes_no_fields( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_pola_obrazy' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_image_fields().
	 * @param mixed ...$args Arguments of zhr_okreg_image_fields().
	 * @return mixed
	 */
	function zhr_okreg_pola_obrazy( ...$args ) {
		return zhr_okreg_image_fields( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_funkcje' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_role_titles().
	 * @param mixed ...$args Arguments of zhr_okreg_role_titles().
	 * @return mixed
	 */
	function zhr_okreg_funkcje( ...$args ) {
		return zhr_okreg_role_titles( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_ustawienia' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_settings().
	 * @param mixed ...$args Arguments of zhr_okreg_settings().
	 * @return mixed
	 */
	function zhr_okreg_ustawienia( ...$args ) {
		return zhr_okreg_settings( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_numery' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_phone_numbers().
	 * @param mixed ...$args Arguments of zhr_okreg_phone_numbers().
	 * @return mixed
	 */
	function zhr_okreg_numery( ...$args ) {
		return zhr_okreg_phone_numbers( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_tel_linki' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_tel_links().
	 * @param mixed ...$args Arguments of zhr_okreg_tel_links().
	 * @return mixed
	 */
	function zhr_okreg_tel_linki( ...$args ) {
		return zhr_okreg_tel_links( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_wartosc' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_value().
	 * @param mixed ...$args Arguments of zhr_okreg_value().
	 * @return mixed
	 */
	function zhr_okreg_wartosc( ...$args ) {
		return zhr_okreg_value( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_klucze' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_keys().
	 * @param mixed ...$args Arguments of zhr_okreg_keys().
	 * @return mixed
	 */
	function zhr_okreg_klucze( ...$args ) {
		return zhr_okreg_keys( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_oczysc' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_sanitize().
	 * @param mixed ...$args Arguments of zhr_okreg_sanitize().
	 * @return mixed
	 */
	function zhr_okreg_oczysc( ...$args ) {
		return zhr_okreg_sanitize( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_blad_zapisu' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_save_error().
	 * @param mixed ...$args Arguments of zhr_okreg_save_error().
	 * @return mixed
	 */
	function zhr_okreg_blad_zapisu( ...$args ) {
		return zhr_okreg_save_error( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_strony_obowiazkowe' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_required_pages().
	 * @param mixed ...$args Arguments of zhr_okreg_required_pages().
	 * @return mixed
	 */
	function zhr_okreg_strony_obowiazkowe( ...$args ) {
		return zhr_okreg_required_pages( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_stan_strony' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_page_state().
	 * @param mixed ...$args Arguments of zhr_okreg_page_state().
	 * @return mixed
	 */
	function zhr_okreg_stan_strony( ...$args ) {
		return zhr_okreg_page_state( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_pole' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_field().
	 * @param mixed ...$args Arguments of zhr_okreg_field().
	 * @return mixed
	 */
	function zhr_okreg_pole( ...$args ) {
		return zhr_okreg_field( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_ekran' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_settings_screen().
	 * @param mixed ...$args Arguments of zhr_okreg_settings_screen().
	 * @return mixed
	 */
	function zhr_okreg_ekran( ...$args ) {
		return zhr_okreg_settings_screen( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_spis_sekcja' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_registry_section().
	 * @param mixed ...$args Arguments of zhr_okreg_registry_section().
	 * @return mixed
	 */
	function zhr_okreg_spis_sekcja( ...$args ) {
		return zhr_okreg_registry_section( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_spis_zaplanuj' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_registry_schedule().
	 * @param mixed ...$args Arguments of zhr_okreg_registry_schedule().
	 * @return mixed
	 */
	function zhr_okreg_spis_zaplanuj( ...$args ) {
		return zhr_okreg_registry_schedule( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_wojewodztwa' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_voivodeships().
	 * @param mixed ...$args Arguments of zhr_okreg_voivodeships().
	 * @return mixed
	 */
	function zhr_okreg_wojewodztwa( ...$args ) {
		return zhr_okreg_voivodeships( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_typy_jednostek' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_unit_types().
	 * @param mixed ...$args Arguments of zhr_okreg_unit_types().
	 * @return mixed
	 */
	function zhr_okreg_typy_jednostek( ...$args ) {
		return zhr_okreg_unit_types( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_typ_jednostki' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_unit_type().
	 * @param mixed ...$args Arguments of zhr_okreg_unit_type().
	 * @return mixed
	 */
	function zhr_okreg_typ_jednostki( ...$args ) {
		return zhr_okreg_unit_type( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_granice' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_boundaries().
	 * @param mixed ...$args Arguments of zhr_okreg_boundaries().
	 * @return mixed
	 */
	function zhr_okreg_granice( ...$args ) {
		return zhr_okreg_boundaries( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_punkt_w_pierscieniach' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_point_in_rings().
	 * @param mixed ...$args Arguments of zhr_okreg_point_in_rings().
	 * @return mixed
	 */
	function zhr_okreg_punkt_w_pierscieniach( ...$args ) {
		return zhr_okreg_point_in_rings( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_wojewodztwa_punktu' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_point_voivodeships().
	 * @param mixed ...$args Arguments of zhr_okreg_point_voivodeships().
	 * @return mixed
	 */
	function zhr_okreg_wojewodztwa_punktu( ...$args ) {
		return zhr_okreg_point_voivodeships( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_spis_mapuj' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_registry_map().
	 * @param mixed ...$args Arguments of zhr_okreg_registry_map().
	 * @return mixed
	 */
	function zhr_okreg_spis_mapuj( ...$args ) {
		return zhr_okreg_registry_map( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_spis_pobierz' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_registry_fetch().
	 * @param mixed ...$args Arguments of zhr_okreg_registry_fetch().
	 * @return mixed
	 */
	function zhr_okreg_spis_pobierz( ...$args ) {
		return zhr_okreg_registry_fetch( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_spis_dane' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_registry_data().
	 * @param mixed ...$args Arguments of zhr_okreg_registry_data().
	 * @return mixed
	 */
	function zhr_okreg_spis_dane( ...$args ) {
		return zhr_okreg_registry_data( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_odmiana' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_plural().
	 * @param mixed ...$args Arguments of zhr_okreg_plural().
	 * @return mixed
	 */
	function zhr_okreg_odmiana( ...$args ) {
		return zhr_okreg_plural( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_spis_blad' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_registry_error().
	 * @param mixed ...$args Arguments of zhr_okreg_registry_error().
	 * @return mixed
	 */
	function zhr_okreg_spis_blad( ...$args ) {
		return zhr_okreg_registry_error( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_wybrane_wojewodztwa' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_selected_voivodeships().
	 * @param mixed ...$args Arguments of zhr_okreg_selected_voivodeships().
	 * @return mixed
	 */
	function zhr_okreg_wybrane_wojewodztwa( ...$args ) {
		return zhr_okreg_selected_voivodeships( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_jednostki_okregu' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_district_units().
	 * @param mixed ...$args Arguments of zhr_okreg_district_units().
	 * @return mixed
	 */
	function zhr_okreg_jednostki_okregu( ...$args ) {
		return zhr_okreg_district_units( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_spis_odswiez' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_registry_refresh().
	 * @param mixed ...$args Arguments of zhr_okreg_registry_refresh().
	 * @return mixed
	 */
	function zhr_okreg_spis_odswiez( ...$args ) {
		return zhr_okreg_registry_refresh( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_pokaz_email' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_show_email().
	 * @param mixed ...$args Arguments of zhr_okreg_show_email().
	 * @return mixed
	 */
	function zhr_okreg_pokaz_email( ...$args ) {
		return zhr_okreg_show_email( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_linki_jednostki' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_unit_links().
	 * @param mixed ...$args Arguments of zhr_okreg_unit_links().
	 * @return mixed
	 */
	function zhr_okreg_linki_jednostki( ...$args ) {
		return zhr_okreg_unit_links( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_karta_mapuj' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_profile_map().
	 * @param mixed ...$args Arguments of zhr_okreg_profile_map().
	 * @return mixed
	 */
	function zhr_okreg_karta_mapuj( ...$args ) {
		return zhr_okreg_profile_map( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_jednostki_lista' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_unit_list().
	 * @param mixed ...$args Arguments of zhr_okreg_unit_list().
	 * @return mixed
	 */
	function zhr_okreg_jednostki_lista( ...$args ) {
		return zhr_okreg_unit_list( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_karty_pobierz' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_profiles_fetch().
	 * @param mixed ...$args Arguments of zhr_okreg_profiles_fetch().
	 * @return mixed
	 */
	function zhr_okreg_karty_pobierz( ...$args ) {
		return zhr_okreg_profiles_fetch( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_karty_zapisane' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_profiles_saved().
	 * @param mixed ...$args Arguments of zhr_okreg_profiles_saved().
	 * @return mixed
	 */
	function zhr_okreg_karty_zapisane( ...$args ) {
		return zhr_okreg_profiles_saved( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_karty' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_profiles().
	 * @param mixed ...$args Arguments of zhr_okreg_profiles().
	 * @return mixed
	 */
	function zhr_okreg_karty( ...$args ) {
		return zhr_okreg_profiles( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_karty_wyczysc' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_profiles_clear().
	 * @param mixed ...$args Arguments of zhr_okreg_profiles_clear().
	 * @return mixed
	 */
	function zhr_okreg_karty_wyczysc( ...$args ) {
		return zhr_okreg_profiles_clear( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_rodzic_okruszkow' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_breadcrumb_parent().
	 * @param mixed ...$args Arguments of zhr_okreg_breadcrumb_parent().
	 * @return mixed
	 */
	function zhr_okreg_rodzic_okruszkow( ...$args ) {
		return zhr_okreg_breadcrumb_parent( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_okruszki_podmien' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_breadcrumbs_replace().
	 * @param mixed ...$args Arguments of zhr_okreg_breadcrumbs_replace().
	 * @return mixed
	 */
	function zhr_okreg_okruszki_podmien( ...$args ) {
		return zhr_okreg_breadcrumbs_replace( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_jest_wtyczka_seo' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_has_seo_plugin().
	 * @param mixed ...$args Arguments of zhr_okreg_has_seo_plugin().
	 * @return mixed
	 */
	function zhr_okreg_jest_wtyczka_seo( ...$args ) {
		return zhr_okreg_has_seo_plugin( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_organizacja' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_organization().
	 * @param mixed ...$args Arguments of zhr_okreg_organization().
	 * @return mixed
	 */
	function zhr_okreg_organizacja( ...$args ) {
		return zhr_okreg_organization( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_kit_synchronizowane' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_kit_synced_patterns().
	 * @param mixed ...$args Arguments of zhr_okreg_kit_synced_patterns().
	 * @return mixed
	 */
	function zhr_okreg_kit_synchronizowane( ...$args ) {
		return zhr_okreg_kit_synced_patterns( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_synchronizowany' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_synced_pattern().
	 * @param mixed ...$args Arguments of zhr_okreg_synced_pattern().
	 * @return mixed
	 */
	function zhr_okreg_synchronizowany( ...$args ) {
		return zhr_okreg_synced_pattern( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_strony_linkowane' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_linked_pages().
	 * @param mixed ...$args Arguments of zhr_okreg_linked_pages().
	 * @return mixed
	 */
	function zhr_okreg_strony_linkowane( ...$args ) {
		return zhr_okreg_linked_pages( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_strona_okregu' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_district_page().
	 * @param mixed ...$args Arguments of zhr_okreg_district_page().
	 * @return mixed
	 */
	function zhr_okreg_strona_okregu( ...$args ) {
		return zhr_okreg_district_page( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_tresc_wzorca' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_pattern_content().
	 * @param mixed ...$args Arguments of zhr_okreg_pattern_content().
	 * @return mixed
	 */
	function zhr_okreg_tresc_wzorca( ...$args ) {
		return zhr_okreg_pattern_content( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_przykladowa_tresc' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_sample_content().
	 * @param mixed ...$args Arguments of zhr_okreg_sample_content().
	 * @return mixed
	 */
	function zhr_okreg_przykladowa_tresc( ...$args ) {
		return zhr_okreg_sample_content( ...$args );
	}
}

if ( ! function_exists( 'zhr_okreg_utworz_strony' ) ) {
	/**
	 * Old name, kept for sites that call it.
	 *
	 * @deprecated 0.13.0 Use zhr_okreg_create_pages().
	 * @param mixed ...$args Arguments of zhr_okreg_create_pages().
	 * @return mixed
	 */
	function zhr_okreg_utworz_strony( ...$args ) {
		return zhr_okreg_create_pages( ...$args );
	}
}
