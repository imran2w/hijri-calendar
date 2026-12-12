<?php
/**
 * Settings page (Settings > Hijri Calendar), dashboard widget and plugin links.
 *
 * @package Hijri_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the setting.
 */
function hijri_calendar_register_setting() {
	register_setting(
		'hijri_calendar',
		Hijri_Calendar::OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => array( 'Hijri_Calendar', 'sanitize_options' ),
		)
	);
}
add_action( 'admin_init', 'hijri_calendar_register_setting' );

/**
 * Add the settings page.
 */
function hijri_calendar_add_settings_page() {
	$GLOBALS['hijri_calendar_page_hook'] = add_options_page(
		__( 'Hijri Calendar', 'hijri-calendar' ),
		__( 'Hijri Calendar', 'hijri-calendar' ),
		'manage_options',
		'hijri-calendar',
		'hijri_calendar_render_settings_page'
	);
}
add_action( 'admin_menu', 'hijri_calendar_add_settings_page' );

/**
 * "Settings" link on the Plugins screen.
 *
 * @param string[] $links Links.
 * @return string[]
 */
function hijri_calendar_action_links( $links ) {
	array_unshift(
		$links,
		sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'options-general.php?page=hijri-calendar' ) ), esc_html__( 'Settings', 'hijri-calendar' ) )
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( HIJRI_CALENDAR_FILE ), 'hijri_calendar_action_links' );

/**
 * Styles and scripts for the settings page and the dashboard.
 *
 * @param string $hook Current admin page.
 */
function hijri_calendar_admin_assets( $hook ) {
	$settings_page = isset( $GLOBALS['hijri_calendar_page_hook'] ) && $hook === $GLOBALS['hijri_calendar_page_hook'];
	if ( ! $settings_page && 'index.php' !== $hook ) {
		return;
	}
	Hijri_Calendar::instance()->enqueue_front( true );
	wp_enqueue_style( 'hijri-calendar-admin', HIJRI_CALENDAR_URL . 'assets/css/admin.css', array( 'hijri-calendar' ), HIJRI_CALENDAR_VERSION );
	if ( $settings_page ) {
		wp_enqueue_script( 'hijri-calendar-admin', HIJRI_CALENDAR_URL . 'assets/js/admin.js', array( 'wp-api-fetch' ), HIJRI_CALENDAR_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'hijri_calendar_admin_assets' );

/**
 * Dashboard widget: today's Hijri date and this month's calendar.
 */
function hijri_calendar_add_dashboard_widget() {
	wp_add_dashboard_widget( 'hijri_calendar_dashboard', __( 'Hijri Calendar', 'hijri-calendar' ), 'hijri_calendar_render_dashboard_widget' );
}
add_action( 'wp_dashboard_setup', 'hijri_calendar_add_dashboard_widget' );

/**
 * Dashboard widget content.
 */
function hijri_calendar_render_dashboard_widget() {
	$plugin = Hijri_Calendar::instance();
	// Render methods return markup that is escaped while it is built.
	?>
	<div class="hcal-dash">
		<div class="hcal-dash-today">
			<span class="hcal-dash-weekday"><?php echo $plugin->render_date( array( 'format' => 'l' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span class="hcal-dash-date"><?php echo $plugin->render_date( array( 'format' => 'j F Y E' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span class="hcal-dash-gregorian"><?php echo esc_html( wp_date( get_option( 'date_format' ) ) ); ?></span>
		</div>
		<?php echo $plugin->render_calendar(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<p class="hcal-dash-footer">
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=hijri-calendar' ) ); ?>"><?php esc_html_e( 'Calendar settings', 'hijri-calendar' ); ?></a>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Settings page.
 */
function hijri_calendar_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	global $wp_locale;

	$plugin    = Hijri_Calendar::instance();
	$options   = $plugin->get_options();
	$presets   = hijri_calendar_language_presets();
	$preset    = $presets[ $options['language'] ] ?? $presets['en'];
	$formats   = Hijri_Calendar::format_presets();
	$is_preset = in_array( $options['format'], $formats, true );
	$name      = Hijri_Calendar::OPTION;
	?>
	<div class="wrap hcal-settings">
		<h1><?php esc_html_e( 'Hijri Calendar', 'hijri-calendar' ); ?></h1>

		<div class="hcal-layout">
			<div class="hcal-main">
				<form method="post" action="options.php" id="hcal-settings-form">
					<?php settings_fields( 'hijri_calendar' ); ?>

					<h2 class="title"><?php esc_html_e( 'Date', 'hijri-calendar' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="hcal-language"><?php esc_html_e( 'Language', 'hijri-calendar' ); ?></label></th>
							<td>
								<select id="hcal-language" name="<?php echo esc_attr( $name ); ?>[language]">
									<?php foreach ( $presets as $code => $language ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $options['language'], $code ); ?>><?php echo esc_html( $language['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Month and weekday names and digits. Shortcodes and blocks can choose another language.', 'hijri-calendar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Date format', 'hijri-calendar' ); ?></th>
							<td>
								<fieldset class="hcal-formats">
									<legend class="screen-reader-text"><?php esc_html_e( 'Date format', 'hijri-calendar' ); ?></legend>
									<?php foreach ( $formats as $format ) : ?>
										<label>
											<input type="radio" name="<?php echo esc_attr( $name ); ?>[format_choice]" value="<?php echo esc_attr( $format ); ?>" <?php checked( $options['format'], $format ); ?>>
											<span class="hcal-example" data-format="<?php echo esc_attr( $format ); ?>"><?php echo esc_html( $plugin->date_text( array( 'format' => $format ) ) ); ?></span>
											<code><?php echo esc_html( $format ); ?></code>
										</label>
									<?php endforeach; ?>
									<label class="hcal-format-custom">
										<input type="radio" name="<?php echo esc_attr( $name ); ?>[format_choice]" value="custom" id="hcal-format-custom-choice" <?php checked( ! $is_preset ); ?>>
										<span><?php esc_html_e( 'Custom:', 'hijri-calendar' ); ?></span>
										<input type="text" class="regular-text code" id="hcal-format-custom" name="<?php echo esc_attr( $name ); ?>[format_custom]" value="<?php echo esc_attr( $is_preset ? '' : $options['format'] ); ?>" maxlength="<?php echo (int) Hijri_Calendar::FORMAT_MAX; ?>" aria-label="<?php esc_attr_e( 'Custom date format', 'hijri-calendar' ); ?>">
									</label>
								</fieldset>
								<details class="hcal-tokens">
									<summary><?php esc_html_e( 'Format letters', 'hijri-calendar' ); ?></summary>
									<table class="widefat striped">
										<tbody>
											<tr><td><code>j</code> / <code>d</code></td><td><?php esc_html_e( 'Day: 1 to 30 / 01 to 30', 'hijri-calendar' ); ?></td></tr>
											<tr><td><code>S</code></td><td><?php esc_html_e( 'English ordinal ending: st, nd, rd, th', 'hijri-calendar' ); ?></td></tr>
											<tr><td><code>F</code></td><td><?php esc_html_e( 'Month name', 'hijri-calendar' ); ?></td></tr>
											<tr><td><code>n</code> / <code>m</code></td><td><?php esc_html_e( 'Month number: 1 to 12 / 01 to 12', 'hijri-calendar' ); ?></td></tr>
											<tr><td><code>Y</code></td><td><?php esc_html_e( 'Year, e.g. 1448', 'hijri-calendar' ); ?></td></tr>
											<tr><td><code>E</code></td><td><?php esc_html_e( 'Era, e.g. AH', 'hijri-calendar' ); ?></td></tr>
											<tr><td><code>l</code> / <code>D</code></td><td><?php esc_html_e( 'Weekday / short weekday', 'hijri-calendar' ); ?></td></tr>
											<tr><td><code>\</code></td><td><?php esc_html_e( 'Prints the next letter as it is, e.g. \\d', 'hijri-calendar' ); ?></td></tr>
										</tbody>
									</table>
								</details>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="hcal-adjust"><?php esc_html_e( 'Day adjustment', 'hijri-calendar' ); ?></label></th>
							<td>
								<select id="hcal-adjust" name="<?php echo esc_attr( $name ); ?>[adjust]">
									<?php for ( $i = Hijri_Calendar::ADJUST_MIN; $i <= Hijri_Calendar::ADJUST_MAX; $i++ ) : ?>
										<option value="<?php echo (int) $i; ?>" <?php selected( (int) $options['adjust'], $i ); ?>>
											<?php
											if ( 0 === $i ) {
												esc_html_e( 'None (Umm al-Qura)', 'hijri-calendar' );
											} else {
												/* translators: %s: number of days, e.g. -1 or +1 */
												echo esc_html( sprintf( _n( '%s day', '%s days', abs( $i ), 'hijri-calendar' ), ( $i > 0 ? '+' : '−' ) . abs( $i ) ) );
											}
											?>
										</option>
									<?php endfor; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Umm al-Qura is the official calendar of Saudi Arabia. Where months start after a local moon sighting, the date is often a day behind: choose −1 day.', 'hijri-calendar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="hcal-change-at"><?php esc_html_e( 'New date starts at', 'hijri-calendar' ); ?></label></th>
							<td>
								<input type="time" id="hcal-change-at" name="<?php echo esc_attr( $name ); ?>[change_at]" value="<?php echo esc_attr( $options['change_at'] ); ?>">
								<p class="description"><?php esc_html_e( '00:00 is midnight. An Islamic day begins at sunset (Maghrib): to follow that, enter your usual Maghrib time, such as 18:00.', 'hijri-calendar' ); ?></p>
							</td>
						</tr>
					</table>

					<h2 class="title"><?php esc_html_e( 'Calendar', 'hijri-calendar' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Months', 'hijri-calendar' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Months', 'hijri-calendar' ); ?></legend>
									<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[view]" value="hijri" <?php checked( $options['view'], 'hijri' ); ?>> <?php esc_html_e( 'Hijri months, with Gregorian dates', 'hijri-calendar' ); ?></label><br>
									<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[view]" value="gregorian" <?php checked( $options['view'], 'gregorian' ); ?>> <?php esc_html_e( 'Gregorian months, with Hijri dates', 'hijri-calendar' ); ?></label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="hcal-week-start"><?php esc_html_e( 'Week starts on', 'hijri-calendar' ); ?></label></th>
							<td>
								<select id="hcal-week-start" name="<?php echo esc_attr( $name ); ?>[week_start]">
									<option value="auto" <?php selected( $options['week_start'], 'auto' ); ?>>
										<?php
										/* translators: %s: weekday name */
										echo esc_html( sprintf( __( 'As in General Settings (%s)', 'hijri-calendar' ), $wp_locale->get_weekday( (int) get_option( 'start_of_week', 0 ) ) ) );
										?>
									</option>
									<?php for ( $i = 0; $i < 7; $i++ ) : ?>
										<option value="<?php echo (int) $i; ?>" <?php selected( $options['week_start'], $i ); ?>><?php echo esc_html( $wp_locale->get_weekday( $i ) ); ?></option>
									<?php endfor; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Show', 'hijri-calendar' ); ?></th>
							<td>
								<fieldset>
									<legend class="screen-reader-text"><?php esc_html_e( 'Show', 'hijri-calendar' ); ?></legend>
									<input type="hidden" name="<?php echo esc_attr( $name ); ?>[friday]" value="0">
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[friday]" value="1" <?php checked( $options['friday'], '1' ); ?>> <?php esc_html_e( 'Highlight Fridays', 'hijri-calendar' ); ?></label><br>
									<input type="hidden" name="<?php echo esc_attr( $name ); ?>[secondary]" value="0">
									<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[secondary]" value="1" <?php checked( $options['secondary'], '1' ); ?>> <?php esc_html_e( "The other calendar's date under each day", 'hijri-calendar' ); ?></label>
								</fieldset>
							</td>
						</tr>
					</table>

					<h2 class="title"><?php esc_html_e( 'Your own spelling', 'hijri-calendar' ); ?></h2>
					<p><?php esc_html_e( 'Change month names, digits or the era for the language chosen above. Leave a box empty to keep the name shown in it.', 'hijri-calendar' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Month names', 'hijri-calendar' ); ?></th>
							<td>
								<div class="hcal-month-grid">
									<?php for ( $i = 0; $i < 12; $i++ ) : ?>
										<label class="hcal-month-field">
											<span>
												<?php
												/* translators: %d: month number, 1-12 */
												echo esc_html( sprintf( __( 'Month %d', 'hijri-calendar' ), $i + 1 ) );
												?>
											</span>
											<input type="text" class="hcal-custom" data-default="months.<?php echo (int) $i; ?>" name="<?php echo esc_attr( $name ); ?>[months][<?php echo (int) $i; ?>]" value="<?php echo esc_attr( $options['months'][ $i ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $preset['months'][ $i ] ); ?>" maxlength="50" <?php echo ! empty( $preset['rtl'] ) ? 'dir="rtl"' : ''; ?>>
										</label>
									<?php endfor; ?>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="hcal-digits"><?php esc_html_e( 'Digits 0 to 9', 'hijri-calendar' ); ?></label></th>
							<td>
								<input type="text" id="hcal-digits" class="regular-text hcal-custom" data-default="digits" name="<?php echo esc_attr( $name ); ?>[digits]" value="<?php echo esc_attr( $options['digits'] ); ?>" placeholder="<?php echo esc_attr( $preset['digits'] ); ?>" maxlength="40">
								<p class="description"><?php esc_html_e( 'All ten digits in order, without spaces.', 'hijri-calendar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="hcal-era"><?php esc_html_e( 'Era', 'hijri-calendar' ); ?></label></th>
							<td>
								<input type="text" id="hcal-era" class="hcal-custom" data-default="era" name="<?php echo esc_attr( $name ); ?>[era]" value="<?php echo esc_attr( $options['era'] ); ?>" placeholder="<?php echo esc_attr( $preset['era'] ); ?>" maxlength="20" <?php echo ! empty( $preset['rtl'] ) ? 'dir="rtl"' : ''; ?>>
								<p class="description"><?php esc_html_e( 'Printed by the E letter in the date format.', 'hijri-calendar' ); ?></p>
							</td>
						</tr>
					</table>

					<?php submit_button(); ?>
				</form>

				<div class="postbox hcal-usage">
					<h2 class="hcal-box-title"><?php esc_html_e( 'How to use', 'hijri-calendar' ); ?></h2>
					<div class="inside">
						<p><strong><?php esc_html_e( 'Blocks', 'hijri-calendar' ); ?>:</strong> <?php esc_html_e( 'add the "Hijri Date" or "Hijri Calendar" block in the editor.', 'hijri-calendar' ); ?></p>
						<p><strong><?php esc_html_e( 'Widget', 'hijri-calendar' ); ?>:</strong> <?php esc_html_e( 'Appearance > Widgets, add "Hijri Calendar" (or the blocks above).', 'hijri-calendar' ); ?></p>
						<p><strong><?php esc_html_e( 'Shortcodes', 'hijri-calendar' ); ?>:</strong></p>
						<table class="widefat striped hcal-shortcodes">
							<tbody>
								<tr><td><code>[hijri_date]</code></td><td><?php esc_html_e( "Today's Hijri date", 'hijri-calendar' ); ?></td></tr>
								<tr><td><code>[hijri_date format="l, j F Y E" lang="ar"]</code></td><td><?php esc_html_e( 'Another format or language', 'hijri-calendar' ); ?></td></tr>
								<tr><td><code>[hijri_date date="2026-03-20"]</code></td><td><?php esc_html_e( 'The Hijri date of a Gregorian day', 'hijri-calendar' ); ?></td></tr>
								<tr><td><code>[hijri_date adjust="-1"]</code></td><td><?php esc_html_e( 'A different day adjustment', 'hijri-calendar' ); ?></td></tr>
								<tr><td><code>[hijri_calendar]</code></td><td><?php esc_html_e( 'Monthly calendar', 'hijri-calendar' ); ?></td></tr>
								<tr><td><code>[hijri_calendar view="gregorian" lang="bn" nav="no"]</code></td><td><?php esc_html_e( 'Gregorian months, in Bangla, without month buttons', 'hijri-calendar' ); ?></td></tr>
							</tbody>
						</table>
						<p class="description"><?php esc_html_e( 'Languages: en, ar, bn, ur, id, ms, tr. The old [en_hijri_date] and [en_hijri_calendar] shortcodes still work.', 'hijri-calendar' ); ?></p>
						<p><strong><?php esc_html_e( 'PHP', 'hijri-calendar' ); ?>:</strong> <code>&lt;?php echo esc_html( hijri_calendar_date() ); ?&gt;</code></p>
					</div>
				</div>
			</div>

			<div class="hcal-sidebar">
				<div class="postbox" id="hcal-preview">
					<h2 class="hcal-box-title"><?php esc_html_e( 'Live preview', 'hijri-calendar' ); ?></h2>
					<div class="inside">
						<p class="hcal-preview-date" id="hcal-preview-date"><?php echo esc_html( $plugin->date_text() ); ?></p>
						<div id="hcal-preview-calendar"><?php echo $plugin->render_calendar( array( 'nav' => false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built. ?></div>
						<p class="description"><?php esc_html_e( 'Updates as you change the settings. Click "Save Changes" to use them on your site.', 'hijri-calendar' ); ?></p>
					</div>
				</div>

				<div class="postbox">
					<h2 class="hcal-box-title"><?php esc_html_e( 'More plugins by the author', 'hijri-calendar' ); ?></h2>
					<div class="inside">
						<ul class="hcal-more-plugins">
							<?php
							// Static list: nothing is fetched from external sites.
							$hijri_calendar_plugins = array(
								array(
									'name'        => 'Bangla Date Display',
									'slug'        => 'bangla-date-display',
									'description' => __( 'Show Bangla, Gregorian and Hijri dates in Bangla.', 'hijri-calendar' ),
								),
								array(
									'name'        => 'Salat Times',
									'slug'        => 'salat-times',
									'description' => __( 'Salat (prayer) times for any location, with many calculation methods.', 'hijri-calendar' ),
								),
								array(
									'name'        => 'Bangla Web Fonts',
									'slug'        => 'bangla-web-fonts',
									'description' => __( 'Beautiful Bangla fonts for your site, with a live preview.', 'hijri-calendar' ),
								),
								array(
									'name'        => 'Interactive Divisional Maps Bangladesh',
									'slug'        => 'interactive-divisional-maps-bangladesh',
									'description' => __( 'An interactive map of Bangladesh with 8 clickable divisions.', 'hijri-calendar' ),
								),
							);
							foreach ( $hijri_calendar_plugins as $hijri_calendar_plugin ) :
								?>
								<li>
									<a href="<?php echo esc_url( 'https://wordpress.org/plugins/' . $hijri_calendar_plugin['slug'] . '/' ); ?>" target="_blank" rel="noopener noreferrer"><strong><?php echo esc_html( $hijri_calendar_plugin['name'] ); ?></strong></a><br>
									<span class="description"><?php echo esc_html( $hijri_calendar_plugin['description'] ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>

				<div class="postbox">
					<h2 class="hcal-box-title"><?php esc_html_e( 'Credits', 'hijri-calendar' ); ?></h2>
					<div class="inside">
						<div class="hcal-credits">
							<a class="hcal-credits-avatar" href="https://imran.link/" target="_blank" rel="noopener noreferrer" aria-hidden="true" tabindex="-1"><span class="dashicons dashicons-admin-users"></span></a>
							<div>
								<p><?php esc_html_e( 'Built by', 'hijri-calendar' ); ?> <a href="https://imran.link/" target="_blank" rel="noopener noreferrer">ALI IMRAN</a></p>
								<p class="hcal-credits-links">
									<a href="https://profiles.wordpress.org/imran2w/" target="_blank" rel="noopener noreferrer" title="WordPress.org"><span class="dashicons dashicons-wordpress" aria-hidden="true"></span><span class="screen-reader-text">WordPress.org</span></a>
									<a href="https://github.com/imran2w" target="_blank" rel="noopener noreferrer" title="GitHub"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span><span class="screen-reader-text">GitHub</span></a>
									<a href="https://www.linkedin.com/in/imran2w/" target="_blank" rel="noopener noreferrer" title="LinkedIn"><span class="dashicons dashicons-linkedin" aria-hidden="true"></span><span class="screen-reader-text">LinkedIn</span></a>
									<a href="mailto:imran4dev@gmail.com" title="<?php esc_attr_e( 'Email', 'hijri-calendar' ); ?>"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Email', 'hijri-calendar' ); ?></span></a>
								</p>
								<p><a href="https://wordpress.org/support/plugin/hijri-calendar/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support forum', 'hijri-calendar' ); ?></a> · <a href="https://wordpress.org/support/plugin/hijri-calendar/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'hijri-calendar' ); ?></a></p>
							</div>
						</div>
						<p class="description hcal-data-credit"><?php esc_html_e( 'Umm al-Qura data: hijridate (MIT) and uCal2 by Abdul-Aziz Al-Oraij (GPL).', 'hijri-calendar' ); ?></p>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
}
