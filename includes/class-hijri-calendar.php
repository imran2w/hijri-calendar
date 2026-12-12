<?php
/**
 * Main plugin class: settings, formatting, shortcodes, calendar and REST routes.
 *
 * @package Hijri_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hijri Calendar plugin.
 */
final class Hijri_Calendar {

	/** Option name for all settings. */
	const OPTION = 'hijri_calendar';

	/** REST namespace. */
	const REST_NAMESPACE = 'hijri-calendar/v1';

	/** Lowest and highest day adjustment. */
	const ADJUST_MIN = -2;
	const ADJUST_MAX = 2;

	/** Year limits accepted from visitors (calendar navigation, REST). */
	const HIJRI_YEAR_MIN     = 1000;
	const HIJRI_YEAR_MAX     = 2000;
	const GREGORIAN_YEAR_MIN = 1600;
	const GREGORIAN_YEAR_MAX = 2600;

	/** Longest custom format string. */
	const FORMAT_MAX = 100;

	/**
	 * Singleton instance.
	 *
	 * @var Hijri_Calendar|null
	 */
	private static $instance = null;

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private $options = null;

	/**
	 * Cached merged languages.
	 *
	 * @var array|null
	 */
	private $languages = null;

	/**
	 * Get the plugin instance.
	 *
	 * @return Hijri_Calendar
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook everything up.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'maybe_upgrade' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'init', array( $this, 'register_blocks' ) );
		add_action( 'widgets_init', array( $this, 'register_widgets' ) );
		add_filter( 'widget_types_to_hide_from_legacy_widget_block', array( $this, 'hide_widget_from_block_inserter' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'update_option_' . self::OPTION, array( $this, 'flush_cache' ) );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'language'   => 'en',
			'format'     => 'j F Y E',
			'adjust'     => 0,
			'change_at'  => '00:00',
			'view'       => 'hijri',
			'week_start' => 'auto',
			'friday'     => '1',
			'secondary'  => '1',
			'months'     => array_fill( 0, 12, '' ),
			'digits'     => '',
			'era'        => '',
		);
	}

	/**
	 * Ready-made date formats offered on the settings page.
	 *
	 * @return string[]
	 */
	public static function format_presets() {
		return array( 'j F Y E', 'jS F, Y E', 'j F Y', 'F j, Y', 'l, j F Y E', 'd/m/Y', 'Y-m-d' );
	}

	/**
	 * Current settings merged over the defaults.
	 *
	 * @return array
	 */
	public function get_options() {
		if ( null === $this->options ) {
			$saved         = get_option( self::OPTION, array() );
			$this->options = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		}
		return $this->options;
	}

	/**
	 * Use these settings instead of the saved ones (settings page preview).
	 *
	 * @param array $options Sanitized settings.
	 */
	public function set_options_for_preview( array $options ) {
		$this->options   = array_merge( self::defaults(), $options );
		$this->languages = null;
	}

	/**
	 * Forget cached settings after they are saved.
	 */
	public function flush_cache() {
		$this->options   = null;
		$this->languages = null;
	}

	/**
	 * Clean settings coming from the settings form (or any other source).
	 *
	 * @param mixed $input Raw settings.
	 * @return array
	 */
	public static function sanitize_options( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$stored   = get_option( self::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$output   = array();

		$languages          = hijri_calendar_language_presets();
		$language           = isset( $input['language'] ) ? sanitize_key( $input['language'] ) : $defaults['language'];
		$output['language'] = isset( $languages[ $language ] ) ? $language : $defaults['language'];

		// The form sends a preset choice plus a custom text; other callers may send "format".
		if ( isset( $input['format_choice'] ) ) {
			$format = 'custom' === $input['format_choice'] ? ( $input['format_custom'] ?? '' ) : $input['format_choice'];
		} else {
			$format = $input['format'] ?? $defaults['format'];
		}
		$output['format'] = self::sanitize_format( $format );

		$output['adjust'] = self::sanitize_adjust( $input['adjust'] ?? 0 );

		$change_at           = isset( $input['change_at'] ) ? trim( (string) $input['change_at'] ) : '';
		$output['change_at'] = preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $change_at, $m ) ? sprintf( '%02d:%02d', $m[1], $m[2] ) : '00:00';

		$output['view'] = isset( $input['view'] ) && 'gregorian' === $input['view'] ? 'gregorian' : 'hijri';

		$week_start           = $input['week_start'] ?? 'auto';
		$output['week_start'] = is_numeric( $week_start ) && (int) $week_start >= 0 && (int) $week_start <= 6 ? (int) $week_start : 'auto';

		$output['friday']    = empty( $input['friday'] ) ? '0' : '1';
		$output['secondary'] = empty( $input['secondary'] ) ? '0' : '1';

		$months           = isset( $input['months'] ) && is_array( $input['months'] ) ? $input['months'] : array();
		$output['months'] = array();
		for ( $i = 0; $i < 12; $i++ ) {
			$name                   = isset( $months[ $i ] ) && is_scalar( $months[ $i ] ) ? sanitize_text_field( (string) $months[ $i ] ) : '';
			$output['months'][ $i ] = self::substr( $name, 50 );
		}

		// Digits: exactly ten characters (spaces ignored), otherwise use the language's own.
		$digits           = isset( $input['digits'] ) && is_scalar( $input['digits'] ) ? preg_replace( '/\s+/u', '', sanitize_text_field( (string) $input['digits'] ) ) : '';
		$output['digits'] = 10 === count( self::chars( (string) $digits ) ) ? $digits : '';

		$era           = isset( $input['era'] ) && is_scalar( $input['era'] ) ? sanitize_text_field( (string) $input['era'] ) : '';
		$output['era'] = self::substr( $era, 20 );

		// Kept from the stored settings: not part of the form.
		foreach ( array( 'legacy_widget_title', 'version' ) as $key ) {
			if ( isset( $input[ $key ] ) ) {
				$output[ $key ] = sanitize_text_field( (string) $input[ $key ] );
			} elseif ( isset( $stored[ $key ] ) ) {
				$output[ $key ] = $stored[ $key ];
			}
		}

		return $output;
	}

	/**
	 * Clean a date format string.
	 *
	 * @param mixed $format Raw format.
	 * @return string
	 */
	public static function sanitize_format( $format ) {
		$format = is_scalar( $format ) ? sanitize_text_field( (string) $format ) : '';
		$format = self::substr( $format, self::FORMAT_MAX );
		return '' === $format ? self::defaults()['format'] : $format;
	}

	/**
	 * Clean a day adjustment.
	 *
	 * @param mixed $adjust Raw value.
	 * @return int
	 */
	public static function sanitize_adjust( $adjust ) {
		$adjust = is_numeric( $adjust ) ? (int) $adjust : 0;
		return max( self::ADJUST_MIN, min( self::ADJUST_MAX, $adjust ) );
	}

	/**
	 * Split a string into characters (multibyte safe).
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	private static function chars( $text ) {
		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $chars ) ? $chars : array();
	}

	/**
	 * Cut a string to a number of characters (multibyte safe).
	 *
	 * @param string $text   Text.
	 * @param int    $length Maximum characters.
	 * @return string
	 */
	private static function substr( $text, $length ) {
		return implode( '', array_slice( self::chars( $text ), 0, $length ) );
	}

	/* ---------------------------------------------------------------------
	 * Upgrade from 3.x
	 * ------------------------------------------------------------------ */

	/**
	 * Move 3.x settings to the new option once.
	 */
	public function maybe_upgrade() {
		$current = get_option( self::OPTION );
		if ( is_array( $current ) && isset( $current['version'] ) && HIJRI_CALENDAR_VERSION === $current['version'] ) {
			return;
		}

		if ( ! is_array( $current ) ) {
			$current = self::migrate_legacy_options();
		}
		$current['version'] = HIJRI_CALENDAR_VERSION;

		// Save without running the settings-form sanitizer (it may be registered already).
		remove_all_filters( 'sanitize_option_' . self::OPTION );
		update_option( self::OPTION, $current );
		$this->flush_cache();
	}

	/**
	 * Build new settings from the 3.x options and delete the old ones.
	 *
	 * @return array
	 */
	private static function migrate_legacy_options() {
		$options = self::defaults();
		$old     = get_option( 'hcal_options' );
		$rplc    = get_option( 'language_rplc' );

		// A 3.x site that never saved its settings used these defaults.
		if ( ! is_array( $old ) && self::legacy_widget_in_use() ) {
			$old = array(
				'adjust_hour' => '24',
				'language'    => 'en',
				'format'      => '1',
				'wgt_title'   => 'Hijri Calendar',
			);
		}

		if ( is_array( $old ) ) {
			// "Minus hours" becomes a day adjustment: 24 hours = 1 day earlier.
			if ( isset( $old['adjust_hour'] ) && is_numeric( $old['adjust_hour'] ) ) {
				$options['adjust'] = self::sanitize_adjust( -1 * (int) round( (float) $old['adjust_hour'] / 24 ) );
			}

			$custom  = isset( $old['language'] ) && 'custom' === $old['language'];
			$ord     = $custom ? '' : 'S';
			$formats = array(
				'1'  => "j{$ord} F, Y E",
				'2'  => "j{$ord} F, Y",
				'3'  => "F j{$ord}, Y",
				'4'  => "Y F j{$ord}",
				'5'  => 'j F Y',
				'6'  => 'd F Y',
				'7'  => 'Y F j',
				'8'  => 'Y F d',
				'9'  => 'd-m-Y',
				'10' => 'Y-m-d',
			);
			$old_format        = isset( $old['format'] ) ? (string) $old['format'] : '1';
			$options['format'] = $formats[ $old_format ] ?? $formats['1'];
			if ( 'j F, Y E' === $options['format'] || 'jS F, Y E' === $options['format'] ) {
				$options['era'] = 'A.H.'; // 3.x always wrote "A.H.".
			}

			if ( $custom && is_array( $rplc ) ) {
				$old_months = array( 'Muharram', 'Safar', 'Rabi I', 'Rabi II', 'Jumada I', 'Jumada II', 'Rajab', 'Shaaban', 'Ramadan', 'Shawwal', 'Dhu al-Qidah', 'Dhu al-Hijjah' );
				for ( $i = 0; $i < 12; $i++ ) {
					$name = isset( $rplc[ 'm' . ( $i + 1 ) ] ) ? sanitize_text_field( (string) $rplc[ 'm' . ( $i + 1 ) ] ) : '';
					// Keep the old English spelling unless the site changed it.
					$options['months'][ $i ] = '' !== $name ? $name : $old_months[ $i ];
				}
				$digits = '';
				for ( $i = 0; $i <= 9; $i++ ) {
					$digits .= isset( $rplc[ 'n' . $i ] ) ? trim( sanitize_text_field( (string) $rplc[ 'n' . $i ] ) ) : (string) $i;
				}
				if ( 10 === count( self::chars( $digits ) ) && '0123456789' !== $digits ) {
					$options['digits'] = $digits;
				}
			}

			$title = isset( $old['wgt_title'] ) ? sanitize_text_field( (string) $old['wgt_title'] ) : '';
			if ( self::legacy_widget_in_use() ) {
				$options['legacy_widget_title'] = '' !== $title ? $title : 'Hijri Calendar';
			}
		}

		delete_option( 'hcal_options' );
		delete_option( 'language_rplc' );

		return $options;
	}

	/**
	 * Is the 3.x widget placed in a sidebar or a widget block?
	 *
	 * @return bool
	 */
	private static function legacy_widget_in_use() {
		$sidebars = get_option( 'sidebars_widgets', array() );
		if ( is_array( $sidebars ) ) {
			foreach ( $sidebars as $widgets ) {
				if ( is_array( $widgets ) && in_array( 'hijri-calendar', $widgets, true ) ) {
					return true;
				}
			}
		}
		$blocks = get_option( 'widget_block', array() );
		if ( is_array( $blocks ) ) {
			foreach ( $blocks as $block ) {
				if ( isset( $block['content'] ) && is_string( $block['content'] ) && false !== strpos( $block['content'], '"id":"hijri-calendar"' ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/* ---------------------------------------------------------------------
	 * Languages and formatting
	 * ------------------------------------------------------------------ */

	/**
	 * All languages. The site language also gets the custom names from the settings.
	 *
	 * @return array<string, array>
	 */
	public function languages() {
		if ( null === $this->languages ) {
			$languages = hijri_calendar_language_presets();
			$options   = $this->get_options();
			$site      = isset( $languages[ $options['language'] ] ) ? $options['language'] : 'en';

			foreach ( (array) $options['months'] as $i => $name ) {
				if ( '' !== $name && isset( $languages[ $site ]['months'][ $i ] ) ) {
					$languages[ $site ]['months'][ $i ] = $name;
				}
			}
			if ( '' !== $options['digits'] ) {
				$languages[ $site ]['digits'] = $options['digits'];
			}
			if ( '' !== $options['era'] ) {
				$languages[ $site ]['era'] = $options['era'];
			}
			$this->languages = $languages;
		}
		return $this->languages;
	}

	/**
	 * One language, falling back to the site language.
	 *
	 * @param string $code Language code, or '' for the site language.
	 * @return array Language data plus a "code" key.
	 */
	public function language( $code = '' ) {
		$languages = $this->languages();
		if ( '' === $code || ! isset( $languages[ $code ] ) ) {
			$code = $this->get_options()['language'];
		}
		if ( ! isset( $languages[ $code ] ) ) {
			$code = isset( $languages['en'] ) ? 'en' : (string) array_key_first( $languages );
		}
		return array( 'code' => $code ) + $languages[ $code ];
	}

	/**
	 * Write a number with the language's digits.
	 *
	 * @param int|string $number Number.
	 * @param array      $lang   Language data.
	 * @return string
	 */
	public static function digits( $number, array $lang ) {
		$digits = self::chars( (string) $lang['digits'] );
		if ( 10 !== count( $digits ) ) {
			return (string) $number;
		}
		return strtr( (string) $number, array_combine( str_split( '0123456789' ), $digits ) );
	}

	/**
	 * English ordinal suffix.
	 *
	 * @param int $day Day of month.
	 * @return string
	 */
	private static function ordinal_suffix( $day ) {
		if ( in_array( $day % 100, array( 11, 12, 13 ), true ) ) {
			return 'th';
		}
		$suffixes = array( 1 => 'st', 2 => 'nd', 3 => 'rd' );
		return $suffixes[ $day % 10 ] ?? 'th';
	}

	/**
	 * Format a Hijri date.
	 *
	 * Tokens: d (day, 2 digits), j (day), S (English ordinal suffix), F (month name),
	 * m (month, 2 digits), n (month), Y (year), E (era, e.g. AH), l (weekday),
	 * D (short weekday). A backslash prints the next character as it is.
	 * Commas become Arabic commas in right-to-left languages.
	 *
	 * @param int[]  $hijri   [ year, month, day ].
	 * @param int    $weekday 0 = Sunday ... 6 = Saturday.
	 * @param string $format  Format string.
	 * @param array  $lang    Language data.
	 * @return string Plain text (not escaped).
	 */
	public static function format_hijri( array $hijri, $weekday, $format, array $lang ) {
		return self::format_parts( $hijri, $weekday, $format, $lang, $lang['months'], $lang['era'] );
	}

	/**
	 * Format a Gregorian date with the same tokens (E prints nothing).
	 *
	 * @param int[]  $date    [ year, month, day ].
	 * @param int    $weekday 0 = Sunday ... 6 = Saturday.
	 * @param string $format  Format string.
	 * @param array  $lang    Language data.
	 * @return string Plain text (not escaped).
	 */
	public static function format_gregorian( array $date, $weekday, $format, array $lang ) {
		return self::format_parts( $date, $weekday, $format, $lang, $lang['gregorian'], '' );
	}

	/**
	 * Shared formatter.
	 *
	 * @param int[]    $date    [ year, month, day ].
	 * @param int      $weekday Weekday.
	 * @param string   $format  Format.
	 * @param array    $lang    Language.
	 * @param string[] $months  Month names.
	 * @param string   $era     Era text.
	 * @return string
	 */
	private static function format_parts( array $date, $weekday, $format, array $lang, array $months, $era ) {
		list( $year, $month, $day ) = $date;

		$out    = '';
		$chars  = self::chars( (string) $format );
		$count  = count( $chars );
		for ( $i = 0; $i < $count; $i++ ) {
			$char = $chars[ $i ];
			switch ( $char ) {
				case '\\':
					$i++;
					$out .= $chars[ $i ] ?? '';
					break;
				case 'd':
					$out .= self::digits( sprintf( '%02d', $day ), $lang );
					break;
				case 'j':
					$out .= self::digits( $day, $lang );
					break;
				case 'S':
					$out .= empty( $lang['ordinal'] ) ? '' : self::ordinal_suffix( $day );
					break;
				case 'F':
					$out .= $months[ $month - 1 ] ?? '';
					break;
				case 'm':
					$out .= self::digits( sprintf( '%02d', $month ), $lang );
					break;
				case 'n':
					$out .= self::digits( $month, $lang );
					break;
				case 'Y':
					$out .= self::digits( $year, $lang );
					break;
				case 'E':
					$out .= $era;
					break;
				case 'l':
					$out .= $lang['weekdays'][ $weekday ] ?? '';
					break;
				case 'D':
					$out .= $lang['weekdays_short'][ $weekday ] ?? '';
					break;
				case ',':
					// Arabic-script languages use the Arabic comma.
					$out .= empty( $lang['rtl'] ) ? ',' : '،';
					break;
				default:
					$out .= $char;
			}
		}
		// Tokens that print nothing (E, S) can leave stray spaces.
		return trim( preg_replace( '/ {2,}/', ' ', $out ) );
	}

	/* ---------------------------------------------------------------------
	 * Today
	 * ------------------------------------------------------------------ */

	/**
	 * Today in the site's timezone.
	 *
	 * @return array {
	 *     @type int $gregorian JDN of today's Gregorian date.
	 *     @type int $hijri     JDN whose Hijri date is "today", after the change time
	 *                          (before the day adjustment).
	 * }
	 */
	public function today() {
		$now       = current_datetime();
		$gregorian = Hijri_Calendar_Converter::gregorian_to_jdn( (int) $now->format( 'Y' ), (int) $now->format( 'n' ), (int) $now->format( 'j' ) );
		$change_at = $this->get_options()['change_at'];
		$hijri     = $gregorian;
		if ( '00:00' !== $change_at && $now->format( 'H:i' ) >= $change_at ) {
			++$hijri;
		}
		return array(
			'gregorian' => $gregorian,
			'hijri'     => $hijri,
		);
	}

	/**
	 * Hijri date of a day, with an adjustment.
	 *
	 * @param int $jdn    Day.
	 * @param int $adjust Days to add.
	 * @return int[] [ year, month, day ]
	 */
	public static function hijri_of( $jdn, $adjust ) {
		return Hijri_Calendar_Converter::jdn_to_hijri( $jdn + $adjust );
	}

	/* ---------------------------------------------------------------------
	 * Date output
	 * ------------------------------------------------------------------ */

	/**
	 * Clean date arguments (shortcode, block, REST, PHP).
	 *
	 * @param array $args Raw arguments: format, lang, adjust, date.
	 * @return array
	 */
	public function date_args( array $args ) {
		$options = $this->get_options();
		$format  = isset( $args['format'] ) && '' !== $args['format'] ? self::sanitize_format( $args['format'] ) : $options['format'];
		$lang    = isset( $args['lang'] ) ? sanitize_key( (string) $args['lang'] ) : '';
		$adjust  = isset( $args['adjust'] ) && '' !== $args['adjust'] && null !== $args['adjust'] ? self::sanitize_adjust( $args['adjust'] ) : (int) $options['adjust'];
		$date    = '';
		if ( isset( $args['date'] ) && preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', trim( (string) $args['date'] ), $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			$date = sprintf( '%04d-%02d-%02d', $m[1], $m[2], $m[3] );
		}
		return array(
			'format' => $format,
			'lang'   => $this->language( $lang )['code'],
			'adjust' => $adjust,
			'date'   => $date,
		);
	}

	/**
	 * The Hijri date as plain text.
	 *
	 * @param array $args format, lang, adjust, date (Y-m-d Gregorian; default today).
	 * @return string
	 */
	public function date_text( array $args = array() ) {
		$args = $this->date_args( $args );
		$jdn  = $this->date_jdn( $args );
		return self::format_hijri( self::hijri_of( $jdn, $args['adjust'] ), Hijri_Calendar_Converter::weekday( $jdn ), $args['format'], $this->language( $args['lang'] ) );
	}

	/**
	 * The day to show for cleaned date arguments.
	 *
	 * @param array $args Cleaned arguments.
	 * @return int JDN.
	 */
	private function date_jdn( array $args ) {
		if ( '' !== $args['date'] ) {
			list( $y, $m, $d ) = array_map( 'intval', explode( '-', $args['date'] ) );
			return Hijri_Calendar_Converter::gregorian_to_jdn( $y, $m, $d );
		}
		return $this->today()['hijri'];
	}

	/**
	 * The Hijri date as HTML. Today's date updates itself in the browser.
	 *
	 * @param array  $args       format, lang, adjust, date.
	 * @param string $wrapper_attributes Extra attributes for the element (already escaped).
	 * @return string
	 */
	public function render_date( array $args = array(), $wrapper_attributes = '' ) {
		$args = $this->date_args( $args );
		$lang = $this->language( $args['lang'] );
		$text = $this->date_text( $args );

		$attrs = sprintf( ' lang="%s"', esc_attr( $lang['code'] ) );
		if ( ! empty( $lang['rtl'] ) ) {
			$attrs .= ' dir="rtl"';
		}
		$class = 'hijri-date';
		if ( '' === $args['date'] ) {
			// Live: the script refreshes it if the page was cached on an earlier day.
			$attrs .= sprintf(
				' data-hcal="%s" data-hcal-day="%d"',
				esc_attr( wp_json_encode( array( 'format' => $args['format'], 'lang' => $args['lang'], 'adjust' => $args['adjust'] ) ) ),
				$this->today()['hijri']
			);
			$this->enqueue_front( true );
		}

		$html = sprintf( '<span class="%s"%s%s>%s</span>', esc_attr( $class ), $attrs, $wrapper_attributes, esc_html( $text ) );

		/**
		 * Filters the Hijri date HTML.
		 *
		 * @param string $html Date HTML.
		 * @param array  $args Cleaned arguments.
		 */
		return apply_filters( 'hijri_calendar_date_html', $html, $args );
	}

	/* ---------------------------------------------------------------------
	 * Calendar output
	 * ------------------------------------------------------------------ */

	/**
	 * Clean calendar arguments.
	 *
	 * @param array $args view, lang, year, month, nav.
	 * @return array
	 */
	public function calendar_args( array $args ) {
		$options = $this->get_options();
		$view    = isset( $args['view'] ) && in_array( $args['view'], array( 'hijri', 'gregorian' ), true ) ? $args['view'] : $options['view'];
		$lang    = isset( $args['lang'] ) ? sanitize_key( (string) $args['lang'] ) : '';
		$adjust  = isset( $args['adjust'] ) && '' !== $args['adjust'] && null !== $args['adjust'] ? self::sanitize_adjust( $args['adjust'] ) : (int) $options['adjust'];

		$year  = isset( $args['year'] ) ? (int) $args['year'] : 0;
		$month = isset( $args['month'] ) ? (int) $args['month'] : 0;
		$min   = 'hijri' === $view ? self::HIJRI_YEAR_MIN : self::GREGORIAN_YEAR_MIN;
		$max   = 'hijri' === $view ? self::HIJRI_YEAR_MAX : self::GREGORIAN_YEAR_MAX;
		if ( $year < $min || $year > $max || $month < 1 || $month > 12 ) {
			$year  = 0;
			$month = 0;
		}

		return array(
			'view'   => $view,
			'lang'   => $this->language( $lang )['code'],
			'adjust' => $adjust,
			'year'   => $year,
			'month'  => $month,
			'nav'    => ! isset( $args['nav'] ) || ! in_array( $args['nav'], array( false, 0, '0', 'no', 'false' ), true ),
		);
	}

	/**
	 * Monthly calendar HTML.
	 *
	 * @param array  $args               view, lang, adjust, year, month, nav.
	 * @param string $wrapper_attributes Extra attributes for the wrapper (already escaped).
	 * @return string
	 */
	public function render_calendar( array $args = array(), $wrapper_attributes = '' ) {
		$args    = $this->calendar_args( $args );
		$options = $this->get_options();
		$lang    = $this->language( $args['lang'] );
		$today   = $this->today();
		$adjust  = $args['adjust'];
		$hijri   = 'hijri' === $args['view'];
		$rtl     = ! empty( $lang['rtl'] );

		// Which month to show.
		$current = false;
		if ( ! $args['year'] ) {
			$current = true;
			if ( $hijri ) {
				list( $args['year'], $args['month'] ) = self::hijri_of( $today['hijri'], $adjust );
			} else {
				list( $args['year'], $args['month'] ) = Hijri_Calendar_Converter::jdn_to_gregorian( $today['gregorian'] );
			}
		}
		$year  = $args['year'];
		$month = $args['month'];

		if ( $hijri ) {
			// Day 1 of the (adjusted) Hijri month falls on this day.
			$first  = Hijri_Calendar_Converter::hijri_to_jdn( $year, $month, 1 ) - $adjust;
			$length = Hijri_Calendar_Converter::month_length( $year, $month );
			$today_jdn = $today['hijri'];
		} else {
			$first     = Hijri_Calendar_Converter::gregorian_to_jdn( $year, $month, 1 );
			$next      = 12 === $month ? array( $year + 1, 1 ) : array( $year, $month + 1 );
			$length    = Hijri_Calendar_Converter::gregorian_to_jdn( $next[0], $next[1], 1 ) - $first;
			$today_jdn = $today['gregorian'];
		}
		$last = $first + $length - 1;

		// Titles: the main month, then the other calendar's months it spans.
		if ( $hijri ) {
			$title = self::format_hijri( array( $year, $month, 1 ), 0, 'F Y E', $lang );
			$sub   = self::span_title( Hijri_Calendar_Converter::jdn_to_gregorian( $first ), Hijri_Calendar_Converter::jdn_to_gregorian( $last ), $lang, false );
		} else {
			$title = self::format_gregorian( array( $year, $month, 1 ), 0, 'F Y', $lang );
			$sub   = self::span_title( self::hijri_of( $first, $adjust ), self::hijri_of( $last, $adjust ), $lang, true );
		}

		// Previous / next month.
		$prev = 1 === $month ? array( $year - 1, 12 ) : array( $year, $month - 1 );
		$next = 12 === $month ? array( $year + 1, 1 ) : array( $year, $month + 1 );

		$week_start = 'auto' === $options['week_start'] ? (int) get_option( 'start_of_week', 0 ) : (int) $options['week_start'];
		$friday     = '1' === $options['friday'];
		$secondary  = '1' === $options['secondary'];

		static $counter = 0;
		++$counter;
		$title_id = 'hijri-cal-title-' . $counter;

		$data = array(
			'view'   => $args['view'],
			'lang'   => $args['lang'],
			'adjust' => $adjust,
			'nav'    => $args['nav'],
			'year'   => $current ? 0 : $year,
			'month'  => $current ? 0 : $month,
		);

		// data-hcal-day / -gday: the day this was built for, so the script can tell
		// when a cached copy is out of date.
		$html  = sprintf(
			'<div class="hijri-cal hijri-cal--%1$s" lang="%2$s"%3$s data-hcal="%4$s" data-hcal-day="%5$d" data-hcal-gday="%6$d"%7$s>',
			esc_attr( $args['view'] ),
			esc_attr( $lang['code'] ),
			$rtl ? ' dir="rtl"' : '',
			esc_attr( wp_json_encode( $data ) ),
			(int) $today['hijri'],
			(int) $today['gregorian'],
			$wrapper_attributes
		);
		$html .= '<div class="hijri-cal__head">';
		if ( $args['nav'] ) {
			$html .= $this->nav_link( $prev, $hijri, $lang, 'prev' );
		}
		$html .= sprintf(
			'<div class="hijri-cal__title" id="%s" aria-live="polite"><span class="hijri-cal__month">%s</span>%s</div>',
			esc_attr( $title_id ),
			esc_html( $title ),
			'' !== $sub ? '<span class="hijri-cal__sub">' . esc_html( $sub ) . '</span>' : ''
		);
		if ( $args['nav'] ) {
			$html .= $this->nav_link( $next, $hijri, $lang, 'next' );
		}
		$html .= '</div>';

		$html .= sprintf( '<table class="hijri-cal__grid" aria-labelledby="%s"><thead><tr>', esc_attr( $title_id ) );
		for ( $i = 0; $i < 7; $i++ ) {
			$weekday = ( $week_start + $i ) % 7;
			$html   .= sprintf(
				'<th scope="col"%s><abbr title="%s">%s</abbr></th>',
				5 === $weekday && $friday ? ' class="is-friday"' : '',
				esc_attr( $lang['weekdays'][ $weekday ] ),
				esc_html( $lang['weekdays_short'][ $weekday ] )
			);
		}
		$html .= '</tr></thead><tbody><tr>';

		$lead = ( Hijri_Calendar_Converter::weekday( $first ) - $week_start + 7 ) % 7;
		for ( $i = 0; $i < $lead; $i++ ) {
			$html .= '<td class="is-empty"></td>';
		}

		$column = $lead;
		for ( $jdn = $first; $jdn <= $last; $jdn++ ) {
			if ( 7 === $column ) {
				$html  .= '</tr><tr>';
				$column = 0;
			}
			$gregorian = Hijri_Calendar_Converter::jdn_to_gregorian( $jdn );
			$h_date    = self::hijri_of( $jdn, $adjust );
			$weekday   = Hijri_Calendar_Converter::weekday( $jdn );

			if ( $hijri ) {
				$main     = $h_date[2];
				$alt      = $gregorian[2];
				$alt_new  = 1 === $gregorian[2];
				$alt_full = self::format_gregorian( $gregorian, $weekday, 'j F Y', $lang );
			} else {
				$main     = $gregorian[2];
				$alt      = $h_date[2];
				$alt_new  = 1 === $h_date[2];
				$alt_full = self::format_hijri( $h_date, $weekday, 'j F Y E', $lang );
			}
			$main_full = $hijri ? self::format_hijri( $h_date, $weekday, 'l, j F Y E', $lang ) : self::format_gregorian( $gregorian, $weekday, 'l, j F Y', $lang );

			$classes = array();
			if ( $friday && 5 === $weekday ) {
				$classes[] = 'is-friday';
			}
			if ( $jdn === $today_jdn ) {
				$classes[] = 'is-today';
			}
			if ( $alt_new ) {
				$classes[] = 'is-new-month';
			}

			$html .= sprintf(
				'<td%s%s><span class="hijri-cal__day" title="%s">%s</span>%s</td>',
				$classes ? ' class="' . esc_attr( implode( ' ', $classes ) ) . '"' : '',
				$jdn === $today_jdn ? ' aria-current="date"' : '',
				esc_attr( $main_full . ( $secondary ? ' / ' . $alt_full : '' ) ),
				esc_html( self::digits( $main, $lang ) ),
				$secondary ? '<span class="hijri-cal__alt" aria-hidden="true">' . esc_html( self::digits( $alt, $lang ) ) . '</span>' : ''
			);
			++$column;
		}
		for ( ; $column < 7; $column++ ) {
			$html .= '<td class="is-empty"></td>';
		}
		$html .= '</tr></tbody></table></div>';

		$this->enqueue_front( $args['nav'] || $current );

		/**
		 * Filters the calendar HTML.
		 *
		 * @param string $html Calendar HTML.
		 * @param array  $args Cleaned arguments, with the year and month shown.
		 */
		return apply_filters( 'hijri_calendar_calendar_html', $html, $args );
	}

	/**
	 * "November – December 2026" style title for the months a calendar spans.
	 *
	 * @param int[] $from  First day [ y, m, d ].
	 * @param int[] $to    Last day [ y, m, d ].
	 * @param array $lang  Language.
	 * @param bool  $hijri True for Hijri months.
	 * @return string
	 */
	private static function span_title( array $from, array $to, array $lang, $hijri ) {
		$names = $hijri ? $lang['months'] : $lang['gregorian'];
		$era   = $hijri && '' !== $lang['era'] ? ' ' . $lang['era'] : '';
		$first = $names[ $from[1] - 1 ];
		$last  = $names[ $to[1] - 1 ];
		if ( $from[0] === $to[0] && $from[1] === $to[1] ) {
			return $first . ' ' . self::digits( $from[0], $lang ) . $era;
		}
		if ( $from[0] === $to[0] ) {
			return $first . ' – ' . $last . ' ' . self::digits( $to[0], $lang ) . $era;
		}
		return $first . ' ' . self::digits( $from[0], $lang ) . ' – ' . $last . ' ' . self::digits( $to[0], $lang ) . $era;
	}

	/**
	 * Previous/next month link. Works without JavaScript; the script loads the month in place.
	 *
	 * @param int[]  $target [ year, month ].
	 * @param bool   $hijri  Hijri view.
	 * @param array  $lang   Language.
	 * @param string $dir    prev or next.
	 * @return string
	 */
	private function nav_link( array $target, $hijri, array $lang, $dir ) {
		$value = ( $hijri ? 'h' : 'g' ) . sprintf( '%04d-%02d', $target[0], $target[1] );
		$name  = $hijri
			? self::format_hijri( array( $target[0], $target[1], 1 ), 0, 'F Y', $lang )
			: self::format_gregorian( array( $target[0], $target[1], 1 ), 0, 'F Y', $lang );
		// The browser mirrors these in right-to-left text, so they always point outwards.
		$arrow = 'prev' === $dir ? '‹' : '›';
		$label = 'prev' === $dir
			/* translators: %s: month and year */
			? sprintf( __( 'Previous month: %s', 'hijri-calendar' ), $name )
			/* translators: %s: month and year */
			: sprintf( __( 'Next month: %s', 'hijri-calendar' ), $name );

		return sprintf(
			'<a class="hijri-cal__nav hijri-cal__%1$s" href="?hcal=%2$s" data-hcal-go="%2$s" rel="nofollow" aria-label="%3$s" title="%4$s">%5$s</a>',
			esc_attr( $dir ),
			esc_attr( $value ),
			esc_attr( $label ),
			esc_attr( $name ),
			esc_html( $arrow )
		);
	}

	/**
	 * Read the month requested with ?hcal=h1447-09 / g2026-03 (navigation without JavaScript).
	 *
	 * @param string $view hijri or gregorian.
	 * @return int[] [ year, month ] or [ 0, 0 ].
	 */
	private static function requested_month( $view ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation.
		$value = isset( $_GET['hcal'] ) ? sanitize_text_field( wp_unslash( $_GET['hcal'] ) ) : '';
		$want  = 'hijri' === $view ? 'h' : 'g';
		if ( preg_match( '/^([hg])(\d{4})-(\d{2})$/', $value, $m ) && $m[1] === $want ) {
			return array( (int) $m[2], (int) $m[3] );
		}
		return array( 0, 0 );
	}

	/* ---------------------------------------------------------------------
	 * Shortcodes
	 * ------------------------------------------------------------------ */

	/**
	 * Register shortcodes, including the 3.x names.
	 */
	public function register_shortcodes() {
		add_shortcode( 'hijri_date', array( $this, 'shortcode_date' ) );
		add_shortcode( 'hijri_calendar', array( $this, 'shortcode_calendar' ) );
		add_shortcode( 'en_hijri_date', array( $this, 'shortcode_date' ) );
		add_shortcode( 'en_hijri_calendar', array( $this, 'shortcode_calendar' ) );
	}

	/**
	 * [hijri_date format="" lang="" adjust="" date="YYYY-MM-DD"]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function shortcode_date( $atts ) {
		$atts = shortcode_atts(
			array(
				'format' => '',
				'lang'   => '',
				'adjust' => '',
				'date'   => '',
			),
			$atts,
			'hijri_date'
		);
		return $this->render_date( $atts );
	}

	/**
	 * [hijri_calendar view="hijri|gregorian" lang="" adjust="" nav="yes|no"]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public function shortcode_calendar( $atts ) {
		$atts = shortcode_atts(
			array(
				'view'   => '',
				'lang'   => '',
				'adjust' => '',
				'nav'    => 'yes',
			),
			$atts,
			'hijri_calendar'
		);
		$args                  = $atts;
		$view                  = $this->calendar_args( $args )['view'];
		list( $year, $month )  = self::requested_month( $view );
		$args['year']          = $year;
		$args['month']         = $month;
		return $this->render_calendar( $args );
	}

	/* ---------------------------------------------------------------------
	 * Assets
	 * ------------------------------------------------------------------ */

	/**
	 * Register front-end style and script.
	 */
	public function register_assets() {
		wp_register_style( 'hijri-calendar', HIJRI_CALENDAR_URL . 'assets/css/hijri-calendar.css', array(), HIJRI_CALENDAR_VERSION );
		wp_register_script(
			'hijri-calendar',
			HIJRI_CALENDAR_URL . 'assets/js/hijri-calendar.js',
			array(),
			HIJRI_CALENDAR_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$timezone = wp_timezone_string();
		$data     = array(
			'rest'     => esc_url_raw( rest_url( self::REST_NAMESPACE . '/' ) ),
			// IANA names work in the browser; fixed offsets like "+06:00" are sent in minutes.
			'timezone' => preg_match( '/^[+-]\d{2}:\d{2}$/', $timezone ) ? '' : $timezone,
			'offset'   => (int) round( (float) get_option( 'gmt_offset', 0 ) * 60 ),
			'changeAt' => $this->get_options()['change_at'],
		);
		wp_add_inline_script( 'hijri-calendar', 'var hijriCalendarData = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Load the style (and the script when the output needs it).
	 *
	 * @param bool $script Also load the script.
	 */
	public function enqueue_front( $script = true ) {
		if ( ! wp_style_is( 'hijri-calendar', 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( 'hijri-calendar' );
		if ( $script ) {
			wp_enqueue_script( 'hijri-calendar' );
		}
	}

	/* ---------------------------------------------------------------------
	 * Blocks and widgets
	 * ------------------------------------------------------------------ */

	/**
	 * Register the Hijri Date and Hijri Calendar blocks.
	 */
	public function register_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'hijri-calendar-blocks',
			HIJRI_CALENDAR_URL . 'assets/js/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			HIJRI_CALENDAR_VERSION,
			true
		);
		$languages = array();
		foreach ( $this->languages() as $code => $language ) {
			$languages[ $code ] = $language['name'];
		}
		wp_add_inline_script( 'hijri-calendar-blocks', 'var hijriCalendarBlocks = ' . wp_json_encode( array( 'languages' => $languages ) ) . ';', 'before' );
		wp_set_script_translations( 'hijri-calendar-blocks', 'hijri-calendar' );

		register_block_type(
			HIJRI_CALENDAR_DIR . 'blocks/hijri-date',
			array( 'render_callback' => array( $this, 'render_date_block' ) )
		);
		register_block_type(
			HIJRI_CALENDAR_DIR . 'blocks/hijri-calendar',
			array( 'render_callback' => array( $this, 'render_calendar_block' ) )
		);
	}

	/**
	 * Server render for the Hijri Date block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_date_block( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		return sprintf(
			'<p %s>%s</p>',
			get_block_wrapper_attributes(),
			$this->render_date(
				array(
					'format' => $attributes['format'] ?? '',
					'lang'   => $attributes['lang'] ?? '',
					'adjust' => $attributes['adjust'] ?? '',
					'date'   => $attributes['date'] ?? '',
				)
			)
		);
	}

	/**
	 * Server render for the Hijri Calendar block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_calendar_block( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$view       = $this->calendar_args( array( 'view' => $attributes['view'] ?? '' ) )['view'];
		list( $year, $month ) = self::requested_month( $view );
		return sprintf(
			'<div %s>%s</div>',
			get_block_wrapper_attributes(),
			$this->render_calendar(
				array(
					'view'  => $attributes['view'] ?? '',
					'lang'  => $attributes['lang'] ?? '',
					'nav'   => $attributes['nav'] ?? true,
					'year'  => $year,
					'month' => $month,
				)
			)
		);
	}

	/**
	 * Register the widget, and the 3.x widget if a sidebar still uses it.
	 */
	public function register_widgets() {
		register_widget( 'Hijri_Calendar_Widget' );

		$options = $this->get_options();
		if ( isset( $options['legacy_widget_title'] ) ) {
			wp_register_sidebar_widget(
				'hijri-calendar',
				__( 'Hijri Calendar (old)', 'hijri-calendar' ),
				array( $this, 'render_legacy_widget' ),
				array( 'description' => __( 'The widget from version 3. Replace it with the new Hijri Calendar widget.', 'hijri-calendar' ) )
			);
		}
	}

	/**
	 * In the block widget editor, offer only the blocks: the classic widget would
	 * appear as a second "Hijri Calendar". Widgets already placed keep working.
	 *
	 * @param string[] $widget_types Widget IDs hidden from the inserter.
	 * @return string[]
	 */
	public function hide_widget_from_block_inserter( $widget_types ) {
		$widget_types[] = 'hijri_calendar_widget';
		return $widget_types;
	}

	/**
	 * Output of the 3.x widget: title and calendar, as before.
	 *
	 * @param array $args Sidebar arguments.
	 */
	public function render_legacy_widget( $args ) {
		$options = $this->get_options();
		$title   = (string) ( $options['legacy_widget_title'] ?? '' );
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		}
		echo $this->shortcode_calendar( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
	}

	/* ---------------------------------------------------------------------
	 * REST API
	 * ------------------------------------------------------------------ */

	/**
	 * Routes: today's date and a calendar month (public, read-only), and the settings preview.
	 */
	public function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/date',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'format' => array( 'type' => 'string' ),
					'lang'   => array( 'type' => 'string' ),
					'adjust' => array( 'type' => 'integer' ),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					$args = array(
						'format' => (string) $request->get_param( 'format' ),
						'lang'   => (string) $request->get_param( 'lang' ),
						'adjust' => $request->get_param( 'adjust' ),
					);
					return rest_ensure_response(
						array(
							'text' => $this->date_text( $args ),
							'day'  => $this->today()['hijri'],
						)
					);
				},
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/calendar',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'view'   => array( 'type' => 'string' ),
					'lang'   => array( 'type' => 'string' ),
					'adjust' => array( 'type' => 'integer' ),
					'year'   => array( 'type' => 'integer' ),
					'month'  => array( 'type' => 'integer' ),
					'nav'    => array( 'type' => 'boolean' ),
				),
				'callback'            => function ( WP_REST_Request $request ) {
					$args = array(
						'view'   => (string) $request->get_param( 'view' ),
						'lang'   => (string) $request->get_param( 'lang' ),
						'adjust' => $request->get_param( 'adjust' ),
						'year'   => (int) $request->get_param( 'year' ),
						'month'  => (int) $request->get_param( 'month' ),
						'nav'    => false !== $request->get_param( 'nav' ),
					);
					return rest_ensure_response( array( 'html' => $this->render_calendar( $args ) ) );
				},
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/preview',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'manage_options' );
				},
				'callback'            => function ( WP_REST_Request $request ) {
					$options = self::sanitize_options( (array) $request->get_param( 'options' ) );
					$this->set_options_for_preview( $options );
					$lang     = $this->language();
					$preset   = hijri_calendar_language_presets()[ $lang['code'] ];
					$examples = array();
					foreach ( self::format_presets() as $format ) {
						$examples[ $format ] = $this->date_text( array( 'format' => $format ) );
					}
					$response = array(
						'date'     => $this->date_text(),
						'calendar' => $this->render_calendar( array( 'nav' => false ) ),
						'examples' => $examples,
						'defaults' => array(
							'months' => $preset['months'],
							'digits' => $preset['digits'],
							'era'    => $preset['era'],
						),
						'rtl'      => ! empty( $lang['rtl'] ),
					);
					$this->flush_cache();
					return rest_ensure_response( $response );
				},
			)
		);
	}
}
