<?php
/**
 * Remove the plugin's settings when it is deleted.
 *
 * @package Hijri_Calendar
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'hijri_calendar' );
delete_option( 'widget_hijri_calendar_widget' );
// Version 3 settings, in case the plugin is deleted before it was ever loaded.
delete_option( 'hcal_options' );
delete_option( 'language_rplc' );
