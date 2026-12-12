<?php
/**
 * Language presets: month and weekday names, digits and era.
 *
 * Filter `hijri_calendar_languages` to add or change languages.
 *
 * @package Hijri_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Built-in language presets.
 *
 * Each preset has:
 * - name:           Language name, in that language.
 * - months:         12 Hijri month names, Muharram first.
 * - gregorian:      12 Gregorian month names, January first.
 * - weekdays:       7 weekday names, Sunday first.
 * - weekdays_short: 7 short weekday names for calendar headings, Sunday first.
 * - digits:         Digits 0-9 as a 10-character string.
 * - era:            Text for the "E" format token (after the year).
 * - rtl:            True for right-to-left scripts.
 * - ordinal:        True if the "S" token (1st, 2nd...) applies.
 *
 * @return array<string, array>
 */
function hijri_calendar_language_presets() {
	$presets = array(
		'en' => array(
			'name'           => 'English',
			'months'         => array( 'Muharram', 'Safar', "Rabi' al-Awwal", "Rabi' al-Thani", 'Jumada al-Ula', 'Jumada al-Akhirah', 'Rajab', "Sha'ban", 'Ramadan', 'Shawwal', "Dhu al-Qa'dah", 'Dhu al-Hijjah' ),
			'gregorian'      => array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' ),
			'weekdays'       => array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ),
			'weekdays_short' => array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ),
			'digits'         => '0123456789',
			'era'            => 'AH',
			'rtl'            => false,
			'ordinal'        => true,
		),
		'ar' => array(
			'name'           => 'العربية',
			'months'         => array( 'محرم', 'صفر', 'ربيع الأول', 'ربيع الآخر', 'جمادى الأولى', 'جمادى الآخرة', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة' ),
			'gregorian'      => array( 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر' ),
			'weekdays'       => array( 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت' ),
			'weekdays_short' => array( 'أحد', 'إثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت' ),
			'digits'         => '٠١٢٣٤٥٦٧٨٩',
			'era'            => 'هـ',
			'rtl'            => true,
			'ordinal'        => false,
		),
		'bn' => array(
			'name'           => 'বাংলা',
			'months'         => array( 'মুহাররম', 'সফর', 'রবিউল আউয়াল', 'রবিউস সানি', 'জমাদিউল আউয়াল', 'জমাদিউস সানি', 'রজব', 'শাবান', 'রমজান', 'শাওয়াল', 'জিলকদ', 'জিলহজ' ),
			'gregorian'      => array( 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর' ),
			'weekdays'       => array( 'রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার' ),
			'weekdays_short' => array( 'রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি' ),
			'digits'         => '০১২৩৪৫৬৭৮৯',
			'era'            => 'হিজরি',
			'rtl'            => false,
			'ordinal'        => false,
		),
		'ur' => array(
			'name'           => 'اردو',
			'months'         => array( 'محرم', 'صفر', 'ربیع الاول', 'ربیع الثانی', 'جمادی الاول', 'جمادی الثانی', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذوالقعدہ', 'ذوالحجہ' ),
			'gregorian'      => array( 'جنوری', 'فروری', 'مارچ', 'اپریل', 'مئی', 'جون', 'جولائی', 'اگست', 'ستمبر', 'اکتوبر', 'نومبر', 'دسمبر' ),
			'weekdays'       => array( 'اتوار', 'پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ' ),
			'weekdays_short' => array( 'اتوار', 'پیر', 'منگل', 'بدھ', 'جمعرات', 'جمعہ', 'ہفتہ' ),
			'digits'         => '۰۱۲۳۴۵۶۷۸۹',
			'era'            => 'ہجری',
			'rtl'            => true,
			'ordinal'        => false,
		),
		'id' => array(
			'name'           => 'Bahasa Indonesia',
			'months'         => array( 'Muharam', 'Safar', 'Rabiulawal', 'Rabiulakhir', 'Jumadilawal', 'Jumadilakhir', 'Rajab', 'Syakban', 'Ramadan', 'Syawal', 'Zulkaidah', 'Zulhijah' ),
			'gregorian'      => array( 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' ),
			'weekdays'       => array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' ),
			'weekdays_short' => array( 'Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab' ),
			'digits'         => '0123456789',
			'era'            => 'H',
			'rtl'            => false,
			'ordinal'        => false,
		),
		'ms' => array(
			'name'           => 'Bahasa Melayu',
			'months'         => array( 'Muharam', 'Safar', 'Rabiulawal', 'Rabiulakhir', 'Jamadilawal', 'Jamadilakhir', 'Rejab', 'Syaaban', 'Ramadan', 'Syawal', 'Zulkaedah', 'Zulhijah' ),
			'gregorian'      => array( 'Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember' ),
			'weekdays'       => array( 'Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu' ),
			'weekdays_short' => array( 'Ahd', 'Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab' ),
			'digits'         => '0123456789',
			'era'            => 'H',
			'rtl'            => false,
			'ordinal'        => false,
		),
		'tr' => array(
			'name'           => 'Türkçe',
			'months'         => array( 'Muharrem', 'Safer', 'Rebiülevvel', 'Rebiülahir', 'Cemaziyelevvel', 'Cemaziyelahir', 'Recep', 'Şaban', 'Ramazan', 'Şevval', 'Zilkade', 'Zilhicce' ),
			'gregorian'      => array( 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık' ),
			'weekdays'       => array( 'Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi' ),
			'weekdays_short' => array( 'Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt' ),
			'digits'         => '0123456789',
			'era'            => 'H.',
			'rtl'            => false,
			'ordinal'        => false,
		),
	);

	/**
	 * Filters the language presets.
	 *
	 * @param array $presets Presets keyed by language code (see above for the keys).
	 */
	return apply_filters( 'hijri_calendar_languages', $presets );
}
