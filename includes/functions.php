<?php
/**
 * Template functions for themes and other plugins.
 *
 * @package Hijri_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get a Hijri date as plain text.
 *
 * Example: echo esc_html( hijri_calendar_date( array( 'format' => 'l, j F Y E' ) ) );
 *
 * @param array $args {
 *     Optional. Defaults come from Settings > Hijri Calendar.
 *
 *     @type string $format Date format (see the settings page for the letters).
 *     @type string $lang   Language code: en, ar, bn, ur, id, ms or tr.
 *     @type int    $adjust Days to add, -2 to 2.
 *     @type string $date   Gregorian date as YYYY-MM-DD. Default: today.
 * }
 * @return string
 */
function hijri_calendar_date( $args = array() ) {
	return Hijri_Calendar::instance()->date_text( (array) $args );
}

/**
 * Convert a Gregorian date to Hijri (Umm al-Qura), without any adjustment.
 *
 * @param int $year  Gregorian year.
 * @param int $month Gregorian month, 1-12.
 * @param int $day   Day of month.
 * @return array { year, month, day } of the Hijri date.
 */
function hijri_calendar_convert( $year, $month, $day ) {
	list( $h_year, $h_month, $h_day ) = Hijri_Calendar_Converter::jdn_to_hijri( Hijri_Calendar_Converter::gregorian_to_jdn( (int) $year, (int) $month, (int) $day ) );
	return array(
		'year'  => $h_year,
		'month' => $h_month,
		'day'   => $h_day,
	);
}

/**
 * Convert a Hijri (Umm al-Qura) date to Gregorian.
 *
 * @param int $year  Hijri year.
 * @param int $month Hijri month, 1-12.
 * @param int $day   Day of month.
 * @return array { year, month, day } of the Gregorian date.
 */
function hijri_calendar_to_gregorian( $year, $month, $day ) {
	list( $g_year, $g_month, $g_day ) = Hijri_Calendar_Converter::jdn_to_gregorian( Hijri_Calendar_Converter::hijri_to_jdn( (int) $year, (int) $month, (int) $day ) );
	return array(
		'year'  => $g_year,
		'month' => $g_month,
		'day'   => $g_day,
	);
}

if ( ! function_exists( 'en_hijri_date' ) ) {
	/**
	 * Version 3 template function: prints today's Hijri date.
	 *
	 * @deprecated 4.0.0 Use hijri_calendar_date() or the [hijri_date] shortcode.
	 */
	function en_hijri_date() {
		echo Hijri_Calendar::instance()->render_date(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}

if ( ! function_exists( 'en_hijri_calendar' ) ) {
	/**
	 * Version 3 template function: prints the monthly calendar.
	 *
	 * @deprecated 4.0.0 Use the [hijri_calendar] shortcode.
	 */
	function en_hijri_calendar() {
		echo Hijri_Calendar::instance()->shortcode_calendar( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}
