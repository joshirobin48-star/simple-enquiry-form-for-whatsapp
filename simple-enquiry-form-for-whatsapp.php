<?php
/**
 * Plugin Name:       Simple Enquiry Form for WhatsApp
 * Description:       A lightweight enquiry form that opens WhatsApp with the visitor's message ready to send. No tracking, no stored data.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Robin
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simple-enquiry-form-for-whatsapp
 *
 * @package SimpleEnquiryForm
 */

defined( 'ABSPATH' ) || exit;

define( 'SEFW_VERSION', '1.0.0' );
define( 'SEFW_OPTION', 'sefw_settings' );

/**
 * Settings merged with defaults.
 *
 * @return array
 */
function sefw_get_settings() {
	return wp_parse_args(
		(array) get_option( SEFW_OPTION, array() ),
		array(
			'number' => '',
			'button' => __( 'Send on WhatsApp', 'simple-enquiry-form-for-whatsapp' ),
			'intro'  => __( 'Hello, I have an enquiry.', 'simple-enquiry-form-for-whatsapp' ),
		)
	);
}

/**
 * Keep digits only: wa.me needs the country code without "+" or spaces.
 *
 * @param string $number Raw number.
 * @return string
 */
function sefw_clean_number( $number ) {
	return preg_replace( '/\D+/', '', (string) $number );
}

/**
 * Sanitize settings before saving.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function sefw_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	return array(
		'number' => sefw_clean_number( $input['number'] ?? '' ),
		'button' => sanitize_text_field( $input['button'] ?? '' ),
		'intro'  => sanitize_text_field( $input['intro'] ?? '' ),
	);
}

add_action(
	'admin_init',
	function () {
		register_setting( 'sefw', SEFW_OPTION, array( 'sanitize_callback' => 'sefw_sanitize_settings' ) );
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page(
			__( 'Enquiry Form for WhatsApp', 'simple-enquiry-form-for-whatsapp' ),
			__( 'Enquiry Form', 'simple-enquiry-form-for-whatsapp' ),
			'manage_options',
			'sefw',
			'sefw_render_settings_page'
		);
	}
);

/**
 * Settings screen.
 */
function sefw_render_settings_page() {
	$settings = sefw_get_settings();
	$fields   = array(
		'number' => __( 'WhatsApp number (with country code, e.g. 919876543210)', 'simple-enquiry-form-for-whatsapp' ),
		'button' => __( 'Button text', 'simple-enquiry-form-for-whatsapp' ),
		'intro'  => __( 'First line of the message', 'simple-enquiry-form-for-whatsapp' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Enquiry Form for WhatsApp', 'simple-enquiry-form-for-whatsapp' ); ?></h1>
		<p><?php esc_html_e( 'Add this shortcode to any page:', 'simple-enquiry-form-for-whatsapp' ); ?> <code>[sefw_form]</code></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'sefw' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( $fields as $key => $label ) : ?>
					<tr>
						<th scope="row"><label for="sefw-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td><input class="regular-text" type="text" id="sefw-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( SEFW_OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $settings[ $key ] ); ?>"></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * [sefw_form number="" button=""] shortcode.
 *
 * Without JavaScript the form still opens WhatsApp with the message field.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function sefw_render_form( $atts ) {
	$settings = sefw_get_settings();
	$atts     = shortcode_atts(
		array(
			'number' => $settings['number'],
			'button' => $settings['button'],
		),
		$atts,
		'sefw_form'
	);
	$number   = sefw_clean_number( $atts['number'] );

	if ( '' === $number ) {
		return current_user_can( 'manage_options' )
			? '<p>' . esc_html__( 'Enquiry form: please add your WhatsApp number under Settings > Enquiry Form.', 'simple-enquiry-form-for-whatsapp' ) . '</p>'
			: '';
	}

	wp_enqueue_style( 'sefw', plugins_url( 'assets/form.css', __FILE__ ), array(), SEFW_VERSION );
	wp_enqueue_script( 'sefw', plugins_url( 'assets/form.js', __FILE__ ), array(), SEFW_VERSION, true );

	ob_start();
	?>
	<form class="sefw-form" action="<?php echo esc_url( 'https://wa.me/' . $number ); ?>" method="get" target="_blank" rel="noopener" data-intro="<?php echo esc_attr( $settings['intro'] ); ?>">
		<label><span><?php esc_html_e( 'Name', 'simple-enquiry-form-for-whatsapp' ); ?></span>
			<input type="text" data-sefw="name" autocomplete="name" required></label>
		<label><span><?php esc_html_e( 'City (optional)', 'simple-enquiry-form-for-whatsapp' ); ?></span>
			<input type="text" data-sefw="city" autocomplete="address-level2"></label>
		<label><span><?php esc_html_e( 'Message', 'simple-enquiry-form-for-whatsapp' ); ?></span>
			<textarea name="text" data-sefw="message" rows="4" maxlength="1000" required></textarea></label>
		<button type="submit"><?php echo esc_html( $atts['button'] ); ?></button>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'sefw_form', 'sefw_render_form' );
