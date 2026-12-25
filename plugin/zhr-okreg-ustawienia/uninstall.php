<?php
/**
 * Plugin deletion: removes the downloaded copies (unit registry with contact e-mails, calendar, sheets).
 * The district settings stay, so installing the plugin again brings the site back.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$zhr_sheets = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'zhr_okreg_arkusz_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one name per sheet address, there is no function that lists them.
foreach ( array( 'zhr_okreg_spis', 'zhr_okreg_spis_stan', 'zhr_okreg_spis_karty', 'zhr_okreg_unit_map', 'zhr_okreg_events', ...$zhr_sheets ) as $zhr_name ) {
	delete_option( $zhr_name );
	delete_transient( $zhr_name );
}
