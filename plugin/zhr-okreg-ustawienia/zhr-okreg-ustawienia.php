<?php
/**
 * Plugin Name:       ZHR Okręg – ustawienia
 * Description:       Dane okręgu ZHR w jednym miejscu (Ustawienia → Ustawienia okręgu) i ich wstawianie w bloki motywu „ZHR Okręg” przez powiązania bloków.
 * Version:           0.15.1
 * Author:            ZHR Okręg
 * Update URI:        https://aktualizacje.zhr-okreg.invalid/
 * Requires at least: 7.2
 * Requires PHP:      8.3
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       zhr-okreg
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

const ZHR_OKREG_OPCJA   = 'zhr_okreg_ustawienia';
const ZHR_OKREG_OPTION  = ZHR_OKREG_OPCJA;
const ZHR_OKREG_KRS_ZHR = '0000057720';

require __DIR__ . '/inc/data.php';
require __DIR__ . '/inc/settings-screen.php';
require __DIR__ . '/inc/bindings.php';
require __DIR__ . '/inc/security.php';
require __DIR__ . '/inc/blocks.php';
require __DIR__ . '/inc/units.php';
require __DIR__ . '/inc/unit-map.php';
require __DIR__ . '/inc/calendar.php';
require __DIR__ . '/inc/pages.php';
require __DIR__ . '/inc/breadcrumbs.php';
require __DIR__ . '/inc/seo.php';
require __DIR__ . '/inc/updates.php';
require __DIR__ . '/inc/cloudflare.php';
require __DIR__ . '/inc/deprecated.php';

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( ZHR_OKREG_REGISTRY_CRON );
		wp_clear_scheduled_hook( ZHR_OKREG_PROFILES_CRON );
		wp_clear_scheduled_hook( ZHR_OKREG_CALENDAR_CRON );
	}
);
