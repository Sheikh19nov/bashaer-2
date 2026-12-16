<?php
/**
 * Plugin settings: every option has register_setting and a sanitize callback.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce submenu and Settings API registration.
 */
class Settings {

	/**
	 * Settings API option group.
	 */
	const GROUP = 'bashaer_settings';

	/**
	 * Menu slug / settings page.
	 */
	const PAGE = 'bashaer';

	const OPTION_PUBLIC_EMAIL        = 'bashaer_public_email';
	const OPTION_WHATSAPP_NUMBER     = 'bashaer_whatsapp_number';
	const OPTION_WHATSAPP_PREFILL    = 'bashaer_whatsapp_prefill';
	const OPTION_WHATSAPP_ENABLED    = 'bashaer_whatsapp_enabled';
	const OPTION_GTM_CONTAINER_ID    = 'bashaer_gtm_container_id';
	const OPTION_WHOLESALE_NOTIFY    = 'bashaer_wholesale_notify_email';
	const OPTION_WHOLESALE_PAGE      = 'bashaer_wholesale_page_id';
	const OPTION_WHOLESALE_REGISTER  = 'bashaer_wholesale_register_page_id';
	const OPTION_WHOLESALE_TERMS     = 'bashaer_wholesale_terms_page_id';
	const OPTION_LOT_EXPIRE_DAYS     = 'bashaer_lot_expire_days';

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	/**
	 * Register every plugin option.
	 */
	public function register_settings() {
		$settings = $this->settings();

		foreach ( $settings as $option => $args ) {
			register_setting(
				self::GROUP,
				$option,
				array(
					'type'              => $args['type'],
					'sanitize_callback' => $args['sanitize'],
					'default'           => $args['default'],
					'show_in_rest'      => false,
				)
			);
		}

		add_settings_section(
			'bashaer_contact',
			__( 'Contact', 'bashaer' ),
			'__return_false',
			self::PAGE
		);

		add_settings_section(
			'bashaer_wholesale',
			__( 'Wholesale', 'bashaer' ),
			'__return_false',
			self::PAGE
		);

		add_settings_section(
			'bashaer_tracking',
			__( 'Tracking', 'bashaer' ),
			'__return_false',
			self::PAGE
		);

		add_settings_field(
			self::OPTION_PUBLIC_EMAIL,
			__( 'Public email', 'bashaer' ),
			array( $this, 'render_public_email' ),
			self::PAGE,
			'bashaer_contact',
			array( 'label_for' => self::OPTION_PUBLIC_EMAIL )
		);

		add_settings_field(
			self::OPTION_WHATSAPP_NUMBER,
			__( 'WhatsApp number', 'bashaer' ),
			array( $this, 'render_whatsapp_number' ),
			self::PAGE,
			'bashaer_contact',
			array( 'label_for' => self::OPTION_WHATSAPP_NUMBER )
		);

		add_settings_field(
			self::OPTION_WHATSAPP_PREFILL,
			__( 'WhatsApp prefill', 'bashaer' ),
			array( $this, 'render_whatsapp_prefill' ),
			self::PAGE,
			'bashaer_contact',
			array( 'label_for' => self::OPTION_WHATSAPP_PREFILL )
		);

		add_settings_field(
			self::OPTION_WHATSAPP_ENABLED,
			__( 'WhatsApp widget', 'bashaer' ),
			array( $this, 'render_whatsapp_enabled' ),
			self::PAGE,
			'bashaer_contact',
			array( 'label_for' => self::OPTION_WHATSAPP_ENABLED )
		);

		add_settings_field(
			self::OPTION_WHOLESALE_PAGE,
			__( 'Wholesale portal page', 'bashaer' ),
			array( $this, 'render_wholesale_page' ),
			self::PAGE,
			'bashaer_wholesale',
			array( 'label_for' => self::OPTION_WHOLESALE_PAGE )
		);

		add_settings_field(
			self::OPTION_WHOLESALE_REGISTER,
			__( 'Wholesale registration page', 'bashaer' ),
			array( $this, 'render_wholesale_register_page' ),
			self::PAGE,
			'bashaer_wholesale',
			array( 'label_for' => self::OPTION_WHOLESALE_REGISTER )
		);

		add_settings_field(
			self::OPTION_WHOLESALE_TERMS,
			__( 'Wholesale Terms page', 'bashaer' ),
			array( $this, 'render_wholesale_terms_page' ),
			self::PAGE,
			'bashaer_wholesale',
			array( 'label_for' => self::OPTION_WHOLESALE_TERMS )
		);

		add_settings_field(
			self::OPTION_WHOLESALE_NOTIFY,
			__( 'Wholesale notification email', 'bashaer' ),
			array( $this, 'render_wholesale_notify' ),
			self::PAGE,
			'bashaer_wholesale',
			array( 'label_for' => self::OPTION_WHOLESALE_NOTIFY )
		);

		add_settings_field(
			self::OPTION_LOT_EXPIRE_DAYS,
			__( 'Lot expiry (days)', 'bashaer' ),
			array( $this, 'render_lot_expire_days' ),
			self::PAGE,
			'bashaer_wholesale',
			array( 'label_for' => self::OPTION_LOT_EXPIRE_DAYS )
		);

		add_settings_field(
			self::OPTION_GTM_CONTAINER_ID,
			__( 'GTM container ID', 'bashaer' ),
			array( $this, 'render_gtm_container_id' ),
			self::PAGE,
			'bashaer_tracking',
			array( 'label_for' => self::OPTION_GTM_CONTAINER_ID )
		);
	}

	/**
	 * Add a WooCommerce submenu.
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Bashaer', 'bashaer' ),
			__( 'Bashaer', 'bashaer' ),
			'manage_woocommerce',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Settings page markup.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Bashaer', 'bashaer' ) . '</h1>';
		echo '<form action="options.php" method="post">';
		settings_fields( self::GROUP );
		do_settings_sections( self::PAGE );
		submit_button();
		echo '</form></div>';
	}

	/**
	 * Option name, type, default and sanitize callback.
	 *
	 * @return array<string, array{type: string, default: mixed, sanitize: callable}>
	 */
	private function settings() {
		return array(
			self::OPTION_PUBLIC_EMAIL       => array(
				'type'     => 'string',
				'default'  => '',
				'sanitize' => array( $this, 'sanitize_email' ),
			),
			self::OPTION_WHATSAPP_NUMBER    => array(
				'type'     => 'string',
				'default'  => '',
				'sanitize' => array( $this, 'sanitize_whatsapp_number' ),
			),
			self::OPTION_WHATSAPP_PREFILL   => array(
				'type'     => 'string',
				'default'  => '',
				'sanitize' => array( $this, 'sanitize_textarea' ),
			),
			self::OPTION_WHATSAPP_ENABLED   => array(
				'type'     => 'string',
				'default'  => 'yes',
				'sanitize' => array( $this, 'sanitize_yes_no' ),
			),
			self::OPTION_GTM_CONTAINER_ID   => array(
				'type'     => 'string',
				'default'  => '',
				'sanitize' => array( $this, 'sanitize_gtm_container_id' ),
			),
			self::OPTION_WHOLESALE_NOTIFY   => array(
				'type'     => 'string',
				'default'  => '',
				'sanitize' => array( $this, 'sanitize_email' ),
			),
			self::OPTION_WHOLESALE_PAGE     => array(
				'type'     => 'integer',
				'default'  => 0,
				'sanitize' => array( $this, 'sanitize_page_id' ),
			),
			self::OPTION_WHOLESALE_REGISTER => array(
				'type'     => 'integer',
				'default'  => 0,
				'sanitize' => array( $this, 'sanitize_page_id' ),
			),
			self::OPTION_WHOLESALE_TERMS    => array(
				'type'     => 'integer',
				'default'  => 0,
				'sanitize' => array( $this, 'sanitize_page_id' ),
			),
			self::OPTION_LOT_EXPIRE_DAYS    => array(
				'type'     => 'integer',
				'default'  => 14,
				'sanitize' => array( $this, 'sanitize_expire_days' ),
			),
		);
	}

	/**
	 * E.164 digits only (92XXXXXXXXXX).
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public function sanitize_whatsapp_number( $value ) {
		$digits = preg_replace( '/\D+/', '', (string) $value );

		return is_string( $digits ) ? $digits : '';
	}

	/**
	 * Plain textarea.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public function sanitize_textarea( $value ) {
		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * Store as yes/no.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public function sanitize_yes_no( $value ) {
		$yes = array( 'yes', '1', 'true', 'on', 1, true );

		return in_array( $value, $yes, true ) ? 'yes' : 'no';
	}

	/**
	 * GTM-XXXXXXX.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public function sanitize_gtm_container_id( $value ) {
		$value = strtoupper( sanitize_text_field( (string) $value ) );

		if ( '' === $value ) {
			return '';
		}

		if ( ! preg_match( '/^GTM-[A-Z0-9]+$/', $value ) ) {
			return '';
		}

		return $value;
	}

	/**
	 * Email or empty.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public function sanitize_email( $value ) {
		$email = sanitize_email( (string) $value );

		return is_email( $email ) ? $email : '';
	}

	/**
	 * Published page ID or 0.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public function sanitize_page_id( $value ) {
		$page_id = absint( $value );

		if ( $page_id <= 0 ) {
			return 0;
		}

		$page = get_post( $page_id );

		if ( ! $page instanceof \WP_Post || 'page' !== $page->post_type ) {
			return 0;
		}

		return $page_id;
	}

	/**
	 * Positive day count, 1–365, default 14.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	public function sanitize_expire_days( $value ) {
		$days = absint( $value );

		if ( $days < 1 ) {
			return 14;
		}

		return min( 365, $days );
	}

	/**
	 * Address shown on the contact page and in the footer.
	 */
	public function render_public_email() {
		$value = (string) get_option( self::OPTION_PUBLIC_EMAIL, '' );
		printf(
			'<input type="email" class="regular-text" id="%1$s" name="%1$s" value="%2$s" autocomplete="email" />',
			esc_attr( self::OPTION_PUBLIC_EMAIL ),
			esc_attr( $value )
		);
		echo '<p class="description">' . esc_html__( 'Shown on the site and used for contact-form mail. Leave blank to use the WordPress admin email.', 'bashaer' ) . '</p>';
	}

	/**
	 * WhatsApp number field.
	 */
	public function render_whatsapp_number() {
		$value = (string) get_option( self::OPTION_WHATSAPP_NUMBER, '' );
		printf(
			'<input type="text" class="regular-text" id="%1$s" name="%1$s" value="%2$s" inputmode="numeric" autocomplete="tel" />',
			esc_attr( self::OPTION_WHATSAPP_NUMBER ),
			esc_attr( $value )
		);
		echo '<p class="description">' . esc_html__( 'E.164 digits without a plus, e.g. 92XXXXXXXXXX.', 'bashaer' ) . '</p>';
	}

	/**
	 * WhatsApp prefill field.
	 */
	public function render_whatsapp_prefill() {
		$value = (string) get_option( self::OPTION_WHATSAPP_PREFILL, '' );
		printf(
			'<textarea class="large-text" rows="3" id="%1$s" name="%1$s">%2$s</textarea>',
			esc_attr( self::OPTION_WHATSAPP_PREFILL ),
			esc_textarea( $value )
		);
	}

	/**
	 * WhatsApp widget checkbox. Unchecked posts as "no".
	 */
	public function render_whatsapp_enabled() {
		$value = (string) get_option( self::OPTION_WHATSAPP_ENABLED, 'yes' );
		echo '<input type="hidden" name="' . esc_attr( self::OPTION_WHATSAPP_ENABLED ) . '" value="no" />';
		printf(
			'<label><input type="checkbox" id="%1$s" name="%1$s" value="yes" %2$s /> %3$s</label>',
			esc_attr( self::OPTION_WHATSAPP_ENABLED ),
			checked( 'yes', $value, false ),
			esc_html__( 'Show the floating WhatsApp button', 'bashaer' )
		);
	}

	/**
	 * Portal page dropdown.
	 */
	public function render_wholesale_page() {
		$this->render_page_dropdown( self::OPTION_WHOLESALE_PAGE );
	}

	/**
	 * Registration page dropdown.
	 */
	public function render_wholesale_register_page() {
		$this->render_page_dropdown( self::OPTION_WHOLESALE_REGISTER );
	}

	/**
	 * Terms page dropdown.
	 */
	public function render_wholesale_terms_page() {
		$this->render_page_dropdown( self::OPTION_WHOLESALE_TERMS );
	}

	/**
	 * Notification email field.
	 */
	public function render_wholesale_notify() {
		$value = (string) get_option( self::OPTION_WHOLESALE_NOTIFY, '' );
		printf(
			'<input type="email" class="regular-text" id="%1$s" name="%1$s" value="%2$s" />',
			esc_attr( self::OPTION_WHOLESALE_NOTIFY ),
			esc_attr( $value )
		);
	}

	/**
	 * How long an available lot stays listed.
	 */
	public function render_lot_expire_days() {
		$value = (int) get_option( self::OPTION_LOT_EXPIRE_DAYS, 14 );
		printf(
			'<input type="number" class="small-text" id="%1$s" name="%1$s" value="%2$d" min="1" max="365" step="1" />',
			esc_attr( self::OPTION_LOT_EXPIRE_DAYS ),
			$value
		);
		echo '<p class="description">' . esc_html__( 'Available lots older than this are marked sold out each night. Default 14.', 'bashaer' ) . '</p>';
	}

	/**
	 * GTM container field.
	 */
	public function render_gtm_container_id() {
		$value = (string) get_option( self::OPTION_GTM_CONTAINER_ID, '' );
		printf(
			'<input type="text" class="regular-text" id="%1$s" name="%1$s" value="%2$s" placeholder="GTM-XXXXXXX" />',
			esc_attr( self::OPTION_GTM_CONTAINER_ID ),
			esc_attr( $value )
		);
	}

	/**
	 * Page selector for an option.
	 *
	 * @param string $option Option name.
	 */
	private function render_page_dropdown( $option ) {
		wp_dropdown_pages(
			array(
				'name'              => $option,
				'id'                => $option,
				'selected'          => (int) get_option( $option, 0 ),
				'show_option_none'  => __( '— Select —', 'bashaer' ),
				'option_none_value' => '0',
			)
		);
	}
}
