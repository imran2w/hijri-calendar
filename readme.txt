=== Hijri Calendar ===
Contributors: imran2w
Tags: hijri, islamic calendar, hijri date, umm al-qura, muslim
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 4.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show today's Hijri (Islamic) date and a monthly Hijri calendar, using the official Umm al-Qura calendar. Blocks, shortcodes and a widget, in seven languages.

== Description ==

Hijri Calendar shows the Hijri date anywhere on your site: in a post, a page, a sidebar or your theme. It uses the official Umm al-Qura calendar of Saudi Arabia, and you can move the date a day or two to match the moon sighting in your country.

= Features =

* **Today's Hijri date**, in the format you choose: "2 Rajab 1448 AH", "Friday, 2nd Rajab 1448 AH", "02/07/1448" or your own.
* **Monthly calendar**: Hijri months with the Gregorian date under each day, or Gregorian months with Hijri dates. Today and Fridays are highlighted, and visitors can move to the previous or next month.
* **Seven languages**: English, Arabic, Bangla, Urdu, Indonesian, Malay and Turkish, each with its own month names, weekday names and digits. Arabic and Urdu are shown right to left.
* **Your own spelling**: change any month name, the digits or the era text.
* **Day adjustment**: show the date one or two days earlier or later, to follow local moon sighting.
* **New date at sunset**: an Islamic day begins at Maghrib. Set the time the date should change, or keep midnight.
* **Blocks**: "Hijri Date" and "Hijri Calendar" blocks for the block editor, with colour, font size and spacing options.
* **Widget** for classic sidebars, and a **dashboard widget** with today's date and calendar.
* **Works with page caching**: if a cached page shows an old date, it updates itself in the visitor's browser.
* **Accurate**: Umm al-Qura data from 1300 to 1500 AH (1882 to 2077 CE). Outside that range the arithmetic Islamic calendar is used.
* **Private and light**: nothing is loaded from other sites, and no PHP extensions are needed.

= Shortcodes =

* `[hijri_date]`: today's Hijri date.
* `[hijri_date format="l, j F Y E" lang="ar"]`: another format or language.
* `[hijri_date date="2026-03-20"]`: the Hijri date of a Gregorian day.
* `[hijri_date adjust="-1"]`: a different day adjustment (-2 to 2).
* `[hijri_calendar]`: the monthly calendar.
* `[hijri_calendar view="gregorian" lang="bn" nav="no"]`: Gregorian months, in Bangla, without the month buttons.

Languages: `en`, `ar`, `bn`, `ur`, `id`, `ms`, `tr`. The shortcodes from version 3, `[en_hijri_date]` and `[en_hijri_calendar]`, still work.

= Date format letters =

* `j` day (1 to 30), `d` day with a leading zero (01 to 30), `S` English ordinal ending (st, nd, rd, th)
* `F` month name, `n` month number (1 to 12), `m` month number with a leading zero
* `Y` year, `E` era (AH)
* `l` weekday, `D` short weekday
* A backslash prints the next letter as it is. Inside a shortcode, type two backslashes: `format="\\Y\\e\\a\\r Y"`.

= For developers =

* `hijri_calendar_date( $args )` returns a Hijri date as text. `$args`: `format`, `lang`, `adjust`, `date` (YYYY-MM-DD).
* `hijri_calendar_convert( $year, $month, $day )` converts a Gregorian date to Hijri.
* `hijri_calendar_to_gregorian( $year, $month, $day )` converts a Hijri date to Gregorian.
* Filters: `hijri_calendar_languages` (add or change languages), `hijri_calendar_date_html`, `hijri_calendar_calendar_html`.
* Change the calendar's colours with CSS variables on `.hijri-cal`: `--hijri-cal-accent`, `--hijri-cal-accent-text`, `--hijri-cal-friday`, `--hijri-cal-line`.

= Credits =

* Umm al-Qura data for 1343 to 1500 AH from [hijridate](https://github.com/dralshehri/hijridate) by Mohammed Alshehri (MIT license).
* Umm al-Qura data for 1300 to 1342 AH from the uCal2 class by Abdul-Aziz Al-Oraij (GPL), based on the tables of Robert van Gent.
* Special thanks to Zikrun Badri.

== Installation ==

1. In your dashboard, go to Plugins > Add New, search for "Hijri Calendar", then install and activate it.
2. Go to Settings > Hijri Calendar to choose the language, date format and adjustment.
3. Add the "Hijri Date" or "Hijri Calendar" block, the widget, or a shortcode where you want the date.

== Frequently Asked Questions ==

= The date is one day off. How do I fix it? =

Umm al-Qura is the official calendar of Saudi Arabia. In countries that start months after a local moon sighting, such as Bangladesh, India and Pakistan, the date is often a day behind. Go to Settings > Hijri Calendar and set "Day adjustment" to -1 day.

= When does the date change? =

At midnight in your site's timezone (Settings > General). To change it at sunset, as an Islamic day begins at Maghrib, enter your usual Maghrib time in "New date starts at".

= My site uses page caching. Will the date be out of date? =

No. The date and calendar check the day in the visitor's browser and update themselves if the cached page is from an earlier day.

= Can I add another language? =

Yes, with the `hijri_calendar_languages` filter. Or choose the closest language and type your own month names under "Your own spelling".

= I am updating from version 3. What changes? =

Your format, language, adjustment and widget title are moved to the new settings, and the old shortcodes keep working. Please check:

* "Minus hours" is now "Day adjustment": 24 hours became -1 day.
* The date now uses your site's timezone from Settings > General instead of a separate timezone setting.
* The monthly calendar now uses the same accurate Umm al-Qura data as the date, so a few dates may differ by a day from version 3.
* The old sidebar widget still works and is listed as "Hijri Calendar (old)". The new "Hijri Calendar" widget has more options.
* The menu has moved to Settings > Hijri Calendar.

== Screenshots ==

1. Monthly calendars in English, Arabic (Gregorian months), Bangla, and on a dark theme.
2. Settings page with live preview.
3. Dashboard widget.

== Changelog ==

= 4.0.0 =
* Rebuilt for current WordPress and PHP 8. Version 3 stopped with an error on PHP 8.
* New: monthly calendar with month navigation, today and Fridays highlighted, Hijri or Gregorian months, and the other calendar's dates.
* New: Hijri Date and Hijri Calendar blocks.
* New: languages: English, Arabic, Bangla, Urdu, Indonesian, Malay and Turkish, with right-to-left support.
* New: date format letters and presets, custom month names, digits and era.
* New: day adjustment in days, and a time for the date to change (for example at Maghrib).
* New: widget options and a dashboard widget.
* New: dates update themselves on cached pages.
* New: settings page under Settings, with a live preview.
* Improved: Umm al-Qura data updated to the official calendar (1343 to 1500 AH); the calendar and the date now always agree.
* Improved: uses the site's timezone and no longer changes PHP's timezone for other plugins.
* Improved: shortcodes can be used more than once on a page and appear where they are placed.
* Improved: settings are checked and output is escaped.
* Removed: the Server Information page and the Facebook box. Nothing is loaded from other sites.

= 3.0 =
* Settings changed.
* Language customization option added.
* Widget customization option added.
* Date formatting option added.
* Invalid ordinal suffix problem solved.

= 2.2 =
* Bug fix: invalid ordinal suffix for days 11, 12 and 13.
* Added time zone adjustment option.

= 2.1 =
* Hijri date adjustment option added.
* New settings page added.

= 2.0 =
* Widget support and monthly Hijri calendar.

= 1.0 =
* First release.

== Upgrade Notice ==

= 4.0.0 =
Rebuilt for PHP 8 with blocks, a new calendar and seven languages. Check Settings > Hijri Calendar after updating: "minus hours" is now a day adjustment.
