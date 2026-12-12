<?php
/**
 * Plugin Name:       Hijri Calendar
 * Plugin URI:        https://wordpress.org/plugins/hijri-calendar/
 * Description:       Show today's Hijri (Islamic) date and a monthly Hijri calendar, using the official Umm al-Qura calendar. Shortcodes, blocks and a widget, in seven languages.
 * Version:           4.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            ALI IMRAN
 * Author URI:        https://imran.link/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hijri-calendar
 *
 * @package Hijri_Calendar
 */

defined( 'ABSPATH' ) || exit;

define( 'HIJRI_CALENDAR_VERSION', '4.0.0' );
define( 'HIJRI_CALENDAR_FILE', __FILE__ );
define( 'HIJRI_CALENDAR_DIR', plugin_dir_path( __FILE__ ) );
define( 'HIJRI_CALENDAR_URL', plugin_dir_url( __FILE__ ) );

require_once HIJRI_CALENDAR_DIR . 'includes/languages.php';
require_once HIJRI_CALENDAR_DIR . 'includes/class-hijri-calendar-converter.php';
require_once HIJRI_CALENDAR_DIR . 'includes/class-hijri-calendar.php';
require_once HIJRI_CALENDAR_DIR . 'includes/class-hijri-calendar-widget.php';
require_once HIJRI_CALENDAR_DIR . 'includes/functions.php';

Hijri_Calendar::instance();

if ( is_admin() ) {
	require_once HIJRI_CALENDAR_DIR . 'includes/admin.php';
}
