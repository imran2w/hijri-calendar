<?php
/**
 * Classic widget: today's Hijri date, the monthly calendar, or both.
 *
 * @package Hijri_Calendar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hijri Calendar widget.
 */
class Hijri_Calendar_Widget extends WP_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'hijri_calendar_widget',
			__( 'Hijri Calendar', 'hijri-calendar' ),
			array(
				'description'                 => __( "Today's Hijri date and a monthly Hijri calendar.", 'hijri-calendar' ),
				'customize_selective_refresh' => true,
				'show_instance_in_rest'       => true,
			)
		);
	}

	/**
	 * Widget defaults.
	 *
	 * @return array
	 */
	private static function defaults() {
		return array(
			'title' => __( 'Hijri Calendar', 'hijri-calendar' ),
			'show'  => 'both',
			'view'  => '',
			'lang'  => '',
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Sidebar arguments.
	 * @param array $instance Widget settings.
	 */
	public function widget( $args, $instance ) {
		$instance = array_merge( self::defaults(), (array) $instance );
		$plugin   = Hijri_Calendar::instance();
		$title    = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		if ( '' !== (string) $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
		}
		echo '<div class="hijri-calendar-widget">';
		if ( 'calendar' !== $instance['show'] ) {
			echo '<p class="hijri-calendar-widget__date">';
			echo $plugin->render_date( array( 'lang' => $instance['lang'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
			echo '</p>';
		}
		if ( 'date' !== $instance['show'] ) {
			echo $plugin->shortcode_calendar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
				array(
					'view' => $instance['view'],
					'lang' => $instance['lang'],
				)
			);
		}
		echo '</div>';
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme markup.
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Widget settings.
	 * @return string
	 */
	public function form( $instance ) {
		$instance  = array_merge( self::defaults(), (array) $instance );
		$languages = Hijri_Calendar::instance()->languages();
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title:', 'hijri-calendar' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $instance['title'] ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show' ) ); ?>"><?php esc_html_e( 'Show:', 'hijri-calendar' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'show' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'show' ) ); ?>">
				<option value="both" <?php selected( $instance['show'], 'both' ); ?>><?php esc_html_e( "Today's date and calendar", 'hijri-calendar' ); ?></option>
				<option value="date" <?php selected( $instance['show'], 'date' ); ?>><?php esc_html_e( "Today's date only", 'hijri-calendar' ); ?></option>
				<option value="calendar" <?php selected( $instance['show'], 'calendar' ); ?>><?php esc_html_e( 'Calendar only', 'hijri-calendar' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'view' ) ); ?>"><?php esc_html_e( 'Calendar months:', 'hijri-calendar' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'view' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'view' ) ); ?>">
				<option value="" <?php selected( $instance['view'], '' ); ?>><?php esc_html_e( 'As in settings', 'hijri-calendar' ); ?></option>
				<option value="hijri" <?php selected( $instance['view'], 'hijri' ); ?>><?php esc_html_e( 'Hijri months', 'hijri-calendar' ); ?></option>
				<option value="gregorian" <?php selected( $instance['view'], 'gregorian' ); ?>><?php esc_html_e( 'Gregorian months', 'hijri-calendar' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'lang' ) ); ?>"><?php esc_html_e( 'Language:', 'hijri-calendar' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'lang' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'lang' ) ); ?>">
				<option value="" <?php selected( $instance['lang'], '' ); ?>><?php esc_html_e( 'As in settings', 'hijri-calendar' ); ?></option>
				<?php foreach ( $languages as $code => $language ) : ?>
					<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $instance['lang'], $code ); ?>><?php echo esc_html( $language['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
		return '';
	}

	/**
	 * Save settings.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		$languages = Hijri_Calendar::instance()->languages();
		$lang      = isset( $new_instance['lang'] ) ? sanitize_key( $new_instance['lang'] ) : '';
		return array(
			'title' => isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '',
			'show'  => isset( $new_instance['show'] ) && in_array( $new_instance['show'], array( 'both', 'date', 'calendar' ), true ) ? $new_instance['show'] : 'both',
			'view'  => isset( $new_instance['view'] ) && in_array( $new_instance['view'], array( 'hijri', 'gregorian' ), true ) ? $new_instance['view'] : '',
			'lang'  => isset( $languages[ $lang ] ) ? $lang : '',
		);
	}
}
