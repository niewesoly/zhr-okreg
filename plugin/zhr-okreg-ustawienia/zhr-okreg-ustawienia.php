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

require __DIR__ . '/inc/dane.php';
require __DIR__ . '/inc/ekran.php';
require __DIR__ . '/inc/powiazania.php';
require __DIR__ . '/inc/bezpieczenstwo.php';
require __DIR__ . '/inc/bloki.php';
require __DIR__ . '/inc/jednostki.php';
require __DIR__ . '/inc/unit-map.php';
require __DIR__ . '/inc/kalendarz.php';
require __DIR__ . '/inc/strony.php';
require __DIR__ . '/inc/okruszki.php';
require __DIR__ . '/inc/seo.php';
require __DIR__ . '/inc/aktualizacje.php';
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
