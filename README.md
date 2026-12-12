<p align="center">
  <img src=".wordpress-org/banner-1544x500.png" alt="Hijri Calendar for WordPress" width="772">
</p>

# Hijri Calendar

[![WordPress plugin version](https://img.shields.io/wordpress/plugin/v/hijri-calendar?label=WordPress.org)](https://wordpress.org/plugins/hijri-calendar/)
[![WordPress tested](https://img.shields.io/wordpress/plugin/tested/hijri-calendar)](https://wordpress.org/plugins/hijri-calendar/)
[![PHP](https://img.shields.io/wordpress/plugin/required-php/hijri-calendar)](https://wordpress.org/plugins/hijri-calendar/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/hijri-calendar)](https://wordpress.org/plugins/hijri-calendar/advanced/)
[![License: GPL v2+](https://img.shields.io/badge/license-GPLv2%2B-blue)](https://www.gnu.org/licenses/gpl-2.0.html)

A WordPress plugin that shows today's Hijri (Islamic) date and a monthly Hijri calendar, using the official **Umm al-Qura** calendar of Saudi Arabia. It includes blocks, shortcodes and a widget, in seven languages.

**[Download from WordPress.org →](https://wordpress.org/plugins/hijri-calendar/)**

![Monthly calendars in English, Arabic, Bangla and a dark theme](.wordpress-org/screenshot-1.png)

## Features

- **Today's Hijri date** in any format: `2 Rajab 1448 AH`, `Friday, 2nd Rajab 1448 AH`, `02/07/1448` or your own.
- **Monthly calendar**: Hijri months with the Gregorian date under each day, or Gregorian months with Hijri dates. Today and Fridays are highlighted, and visitors can move to the previous or next month.
- **Seven languages**: English, Arabic, Bangla, Urdu, Indonesian, Malay and Turkish, each with its own month names, weekday names and digits. Arabic and Urdu are shown right to left.
- **Custom spelling**: change any month name, the digits or the era text.
- **Day adjustment**: show the date one or two days earlier or later, to follow local moon sighting.
- **New date at sunset**: set the time the date changes (for example Maghrib), or keep midnight.
- **Blocks**: "Hijri Date" and "Hijri Calendar", with colour, font size and spacing options.
- **Widgets**: a classic sidebar widget and a dashboard widget.
- **Works with page caching**: if a cached page shows an old date, it updates itself in the visitor's browser.
- **Accurate**: Umm al-Qura data from 1300 to 1500 AH (1882 to 2077 CE). Outside that range the arithmetic Islamic calendar is used.
- **Private and light**: nothing is loaded from other sites, and no PHP extensions are needed.

## Requirements

- WordPress 6.3 or later
- PHP 7.4 or later

## Installation

**From WordPress.org (recommended):** in your dashboard, go to **Plugins → Add New**, search for "Hijri Calendar", then install and activate it.

**From this repository:**

```bash
cd wp-content/plugins
git clone https://github.com/imran2w/hijri-calendar.git
```

Then activate it under **Plugins**. There is no build step.

After activating, go to **Settings → Hijri Calendar** to choose the language, date format and day adjustment. The settings page shows a live preview.

## Usage

### Blocks

In the block editor, add **Hijri Date** (`hijri-calendar/date`) or **Hijri Calendar** (`hijri-calendar/calendar`).

### Shortcodes

| Shortcode | Shows |
|---|---|
| `[hijri_date]` | Today's Hijri date |
| `[hijri_date format="l, j F Y E" lang="ar"]` | Another format or language |
| `[hijri_date date="2026-03-20"]` | The Hijri date of a Gregorian day |
| `[hijri_date adjust="-1"]` | A different day adjustment (-2 to 2) |
| `[hijri_calendar]` | The monthly calendar |
| `[hijri_calendar view="gregorian" lang="bn" nav="no"]` | Gregorian months, in Bangla, without month buttons |

Language codes: `en`, `ar`, `bn`, `ur`, `id`, `ms`, `tr`.

The version 3 shortcodes, `[en_hijri_date]` and `[en_hijri_calendar]`, still work.

### Date format letters

| Letter | Meaning | Example |
|---|---|---|
| `j` | Day | `2` |
| `d` | Day with leading zero | `02` |
| `S` | English ordinal ending | `nd` |
| `F` | Month name | `Rajab` |
| `n` | Month number | `7` |
| `m` | Month number with leading zero | `07` |
| `Y` | Year | `1448` |
| `E` | Era | `AH` |
| `l` | Weekday | `Friday` |
| `D` | Short weekday | `Fri` |

A backslash prints the next letter as it is. Inside a shortcode, use two backslashes: `format="\\Y\\e\\a\\r Y"`.

## For developers

### Functions

```php
// Today's date as text, using the plugin settings.
echo esc_html( hijri_calendar_date() );

// Any format, language, adjustment or Gregorian date.
echo esc_html( hijri_calendar_date( array(
	'format' => 'l, j F Y E',
	'lang'   => 'ar',
	'adjust' => -1,
	'date'   => '2026-12-11',
) ) );

// Gregorian → Hijri (Umm al-Qura, no adjustment).
$h = hijri_calendar_convert( 2026, 12, 11 );     // [ 'year' => 1448, 'month' => 7, 'day' => 2 ]

// Hijri → Gregorian.
$g = hijri_calendar_to_gregorian( 1448, 9, 1 );  // [ 'year' => 2027, 'month' => 2, 'day' => 8 ]
```

### Filters

| Filter | Use |
|---|---|
| `hijri_calendar_languages` | Add a language or change an existing one |
| `hijri_calendar_date_html` | Change the HTML of a rendered date |
| `hijri_calendar_calendar_html` | Change the HTML of a rendered calendar |

Example: add a language. Copy the shape of an existing entry in [includes/languages.php](includes/languages.php).

```php
add_filter( 'hijri_calendar_languages', function ( $languages ) {
	// Start from English and replace what differs.
	$languages['fr'] = array_merge( $languages['en'], array(
		'name'           => 'Français',
		'gregorian'      => array( 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' ),
		'weekdays'       => array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' ),
		'weekdays_short' => array( 'dim', 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam' ),
		'era'            => 'H',
		'ordinal'        => false,
	) );
	return $languages;
} );
```

### Styling

Change the calendar's colours with CSS variables on `.hijri-cal`:

```css
.hijri-cal {
	--hijri-cal-accent: #0f766e;      /* today */
	--hijri-cal-accent-text: #fff;
	--hijri-cal-friday: #f0fdfa;      /* Friday column */
	--hijri-cal-line: #e2e8f0;
}
```

## Project structure

```
hijri-calendar.php        Plugin bootstrap
uninstall.php             Removes options on uninstall
includes/
  class-hijri-calendar.php            Settings, formatting, rendering, shortcodes, blocks
  class-hijri-calendar-converter.php  Umm al-Qura data and date conversion
  class-hijri-calendar-widget.php     Sidebar widget
  admin.php                           Settings page and dashboard widget
  functions.php                       Public template functions
  languages.php                       Language presets
blocks/                   Block metadata (hijri-date, hijri-calendar)
assets/                   CSS and JavaScript (no build step)
.wordpress-org/           Banner, icon and screenshots for the plugin directory
```

## Releasing

Releases go to WordPress.org through GitHub Actions:

- **Publishing a GitHub release** runs [deploy.yml](.github/workflows/deploy.yml), which pushes the plugin and the `.wordpress-org/` assets to WordPress.org SVN. Bump the version in `hijri-calendar.php` (header and `HIJRI_CALENDAR_VERSION`) and the `Stable tag` in `readme.txt` first.
- **Pushing a change to `readme.txt`** on `main` runs [update-readme.yml](.github/workflows/update-readme.yml), which updates the readme in trunk and in the current stable tag, without a new release.

Both need the `SVN_USERNAME` and `SVN_PASSWORD` repository secrets.

## Contributing

Bug reports and pull requests are welcome. Please open an [issue](https://github.com/imran2w/hijri-calendar/issues) first for larger changes. Code follows the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/).

## Credits

- Umm al-Qura data for 1343 to 1500 AH from [hijridate](https://github.com/dralshehri/hijridate) by Mohammed Alshehri (MIT license).
- Umm al-Qura data for 1300 to 1342 AH from the uCal2 class by Abdul-Aziz Al-Oraij (GPL), based on the tables of Robert van Gent.
- Special thanks to Zikrun Badri.

## License

[GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html). Created by [Ali Imran](https://imran.link/).
