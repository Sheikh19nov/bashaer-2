<?php
/**
 * Wholesale registration form, pages and application data.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode [bashaer_wholesale_register] and user creation.
 */
class Wholesale_Registration {

	const PAGE_OPTION          = 'bashaer_wholesale_page_id';
	const REGISTER_PAGE_OPTION = 'bashaer_wholesale_register_page_id';
	const TERMS_PAGE_OPTION    = 'bashaer_wholesale_terms_page_id';

	const STATUS_META = 'bashaer_wholesale_status';
	const APPLIED_META = 'bashaer_applied_at';

	const STATUS_PENDING  = 'pending';
	const STATUS_APPROVED = 'approved';
	const STATUS_REJECTED = 'rejected';

	const RATE_LIMIT       = 3;
	const RATE_WINDOW      = HOUR_IN_SECONDS;
	const MIN_SUBMIT_SECS  = 3;
	const MIN_PASSWORD     = 10;

	/**
	 * Submitted values kept for redisplay. Never logged in.
	 *
	 * @var array<string, string>
	 */
	private $values = array();

	/**
	 * Per-field error messages.
	 *
	 * @var array<string, string>
	 */
	private $errors = array();

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_filter( 'bashaer/wholesale_url', array( $this, 'filter_portal_url' ) );
		add_action( 'init', array( $this, 'maybe_handle_submit' ), 20 );
		add_shortcode( 'bashaer_wholesale_register', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Point the theme's wholesale URL at the stored page, when it exists.
	 *
	 * @param string $url Default URL.
	 * @return string
	 */
	public function filter_portal_url( $url ) {
		$page_id = (int) get_option( self::PAGE_OPTION, 0 );

		if ( $page_id <= 0 ) {
			return $url;
		}

		$permalink = get_permalink( $page_id );

		return $permalink ? $permalink : $url;
	}

	/**
	 * Process a registration POST.
	 */
	public function maybe_handle_submit() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		if ( 'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			return;
		}

		if ( ! isset( $_POST['bashaer_wholesale_register'] ) ) {
			return;
		}

		$this->values = $this->read_posted_values();

		if ( ! $this->verify_nonce() ) {
			$this->errors['_form'] = __( 'The form expired. Reload the page and try again.', 'bashaer' );
			return;
		}

		if ( $this->is_spam() ) {
			$this->errors['_form'] = __( 'Unable to submit your application. Please try again.', 'bashaer' );
			return;
		}

		if ( $this->is_rate_limited() ) {
			$this->errors['_form'] = __( 'Too many applications from this connection. Try again in an hour.', 'bashaer' );
			return;
		}

		$this->validate();

		if ( ! empty( $this->errors ) ) {
			return;
		}

		$user_id = $this->create_user();

		if ( ! $user_id ) {
			$this->errors['_form'] = __( 'Unable to create the account. Please try again.', 'bashaer' );
			return;
		}

		$this->bump_rate_limit();

		if ( function_exists( 'WC' ) && WC()->mailer() ) {
			do_action( 'bashaer/wholesale_application_created', $user_id );
		}

		$redirect = get_permalink( (int) get_option( self::REGISTER_PAGE_OPTION, 0 ) );

		if ( ! $redirect ) {
			$redirect = home_url( '/wholesale-register/' );
		}

		wp_safe_redirect( add_query_arg( 'bashaer_registered', '1', $redirect ) );
		exit;
	}

	/**
	 * Shortcode output.
	 *
	 * @param array  $atts    Attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function render_shortcode( $atts = array(), $content = '' ) {
		unset( $atts, $content );

		if ( ! headers_sent() ) {
			nocache_headers();
		}

		if ( isset( $_GET['bashaer_registered'] ) && '1' === (string) wp_unslash( $_GET['bashaer_registered'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return $this->render_confirmation();
		}

		return $this->render_form();
	}

	/**
	 * Create the wholesale pages when they are missing.
	 */
	public static function create_pages() {
		$pages = self::page_definitions();

		foreach ( $pages as $option => $page ) {
			$stored_id = (int) get_option( $option, 0 );

			if ( $stored_id > 0 && get_post( $stored_id ) instanceof \WP_Post ) {
				continue;
			}

			$existing = get_page_by_path( $page['slug'] );

			if ( $existing instanceof \WP_Post ) {
				update_option( $option, (int) $existing->ID );
				continue;
			}

			$inserted = wp_insert_post(
				array(
					'post_title'   => $page['title'],
					'post_name'    => $page['slug'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => $page['content'],
				),
				true
			);

			if ( ! is_wp_error( $inserted ) && $inserted ) {
				update_option( $option, (int) $inserted );
			}
		}
	}

	/**
	 * Pages created on activation / upgrade.
	 *
	 * @return array<string, array{title: string, slug: string, content: string}>
	 */
	public static function page_definitions() {
		$pages = array(
			self::PAGE_OPTION          => array(
				'title'   => 'Wholesale',
				'slug'    => 'wholesale',
				'content' => '[bashaer_wholesale_dashboard]',
			),
			self::REGISTER_PAGE_OPTION => array(
				'title'   => 'Wholesale registration',
				'slug'    => 'wholesale-register',
				'content' => '[bashaer_wholesale_register]',
			),
			self::TERMS_PAGE_OPTION    => array(
				'title'   => 'Wholesale Terms',
				'slug'    => 'wholesale-terms',
				'content' => "Wholesale terms will be published here.\n",
			),
		);

		/**
		 * Filter the wholesale pages created on activation.
		 *
		 * @param array $pages Option key => page args.
		 */
		return (array) apply_filters( 'bashaer/wholesale_pages', $pages );
	}

	/**
	 * Business type choices.
	 *
	 * @return array<string, string>
	 */
	public static function business_types() {
		return array(
			'retailer'      => __( 'Retailer', 'bashaer' ),
			'reseller'      => __( 'Reseller', 'bashaer' ),
			'boutique'      => __( 'Boutique', 'bashaer' ),
			'online_seller' => __( 'Online seller', 'bashaer' ),
			'other'         => __( 'Other', 'bashaer' ),
		);
	}

	/**
	 * Monthly volume choices.
	 *
	 * @return array<string, string>
	 */
	public static function volume_choices() {
		return array(
			'under_50' => __( 'Under 50 pairs', 'bashaer' ),
			'50_200'   => __( '50–200 pairs', 'bashaer' ),
			'200_plus' => __( '200+ pairs', 'bashaer' ),
		);
	}

	/**
	 * Business field meta keys stored on the user.
	 *
	 * @return string[]
	 */
	public static function business_meta_keys() {
		return array(
			'bashaer_business_name',
			'bashaer_contact_person',
			'bashaer_phone',
			'bashaer_city',
			'bashaer_business_type',
			'bashaer_ntn_cnic',
			'bashaer_monthly_volume',
			'bashaer_heard_about',
		);
	}

	/**
	 * Labels for business fields (admin + emails).
	 *
	 * @return array<string, string>
	 */
	public static function business_field_labels() {
		return array(
			'bashaer_business_name'    => __( 'Business name', 'bashaer' ),
			'bashaer_contact_person'   => __( 'Contact person', 'bashaer' ),
			'user_email'               => __( 'Email', 'bashaer' ),
			'bashaer_phone'            => __( 'Phone', 'bashaer' ),
			'bashaer_city'             => __( 'City', 'bashaer' ),
			'bashaer_business_type'    => __( 'Business type', 'bashaer' ),
			'bashaer_ntn_cnic'         => __( 'NTN or CNIC', 'bashaer' ),
			'bashaer_monthly_volume'   => __( 'Monthly volume', 'bashaer' ),
			'bashaer_heard_about'      => __( 'How they heard', 'bashaer' ),
		);
	}

	/**
	 * Application payload for a user.
	 *
	 * @param int $user_id User ID.
	 * @return array<string, string>
	 */
	public static function get_application( $user_id ) {
		$user = get_userdata( $user_id );
		$data = array(
			'user_email' => $user instanceof \WP_User ? $user->user_email : '',
			'status'     => (string) get_user_meta( $user_id, self::STATUS_META, true ),
		);

		foreach ( self::business_meta_keys() as $key ) {
			$data[ $key ] = (string) get_user_meta( $user_id, $key, true );
		}

		$types   = self::business_types();
		$volumes = self::volume_choices();

		if ( isset( $types[ $data['bashaer_business_type'] ] ) ) {
			$data['bashaer_business_type_label'] = $types[ $data['bashaer_business_type'] ];
		} else {
			$data['bashaer_business_type_label'] = $data['bashaer_business_type'];
		}

		if ( isset( $volumes[ $data['bashaer_monthly_volume'] ] ) ) {
			$data['bashaer_monthly_volume_label'] = $volumes[ $data['bashaer_monthly_volume'] ];
		} else {
			$data['bashaer_monthly_volume_label'] = $data['bashaer_monthly_volume'];
		}

		return $data;
	}

	/**
	 * Normalize a Pakistani mobile number to 923XXXXXXXXX.
	 *
	 * @param string $raw Raw input.
	 * @return string
	 */
	public static function normalize_pk_mobile( $raw ) {
		$digits = preg_replace( '/\D+/', '', (string) $raw );

		if ( ! is_string( $digits ) ) {
			return '';
		}

		if ( str_starts_with( $digits, '0092' ) ) {
			$digits = substr( $digits, 2 );
		}

		if ( str_starts_with( $digits, '92' ) && 12 === strlen( $digits ) ) {
			return $digits;
		}

		if ( str_starts_with( $digits, '0' ) && 11 === strlen( $digits ) ) {
			return '92' . substr( $digits, 1 );
		}

		if ( str_starts_with( $digits, '3' ) && 10 === strlen( $digits ) ) {
			return '92' . $digits;
		}

		return $digits;
	}

	/**
	 * Whether a normalised number is a Pakistani mobile.
	 *
	 * @param string $number E.164 digits without plus.
	 * @return bool
	 */
	public static function is_pk_mobile( $number ) {
		return (bool) preg_match( '/^923[0-9]{9}$/', $number );
	}

	/**
	 * WhatsApp click-to-chat URL.
	 *
	 * @param string $text Optional prefill.
	 * @return string
	 */
	public static function contact_url( $text = '' ) {
		$number = preg_replace( '/\D+/', '', (string) apply_filters( 'bashaer/whatsapp_number', '923001234567' ) );
		$url    = 'https://wa.me/' . $number;

		if ( '' !== $text ) {
			$url .= '?text=' . rawurlencode( $text );
		}

		return $url;
	}

	/**
	 * URL of the current lots / wholesale portal.
	 *
	 * @return string
	 */
	public static function lots_url() {
		if ( post_type_exists( Cpt_Wholesale_Lot::POST_TYPE ) ) {
			$link = get_post_type_archive_link( Cpt_Wholesale_Lot::POST_TYPE );

			if ( $link ) {
				return $link;
			}
		}

		return home_url( '/lots/' );
	}

	/**
	 * Wholesale registration page URL.
	 *
	 * @return string
	 */
	public static function register_url() {
		$page_id = (int) get_option( self::REGISTER_PAGE_OPTION, 0 );

		if ( $page_id > 0 ) {
			$link = get_permalink( $page_id );

			if ( $link ) {
				return $link;
			}
		}

		$by_slug = get_page_by_path( 'wholesale-register' );

		return $by_slug instanceof \WP_Post ? get_permalink( $by_slug ) : home_url( '/wholesale-register/' );
	}

	/**
	 * Terms page URL.
	 *
	 * @return string
	 */
	public static function terms_url() {
		$page_id = (int) get_option( self::TERMS_PAGE_OPTION, 0 );

		if ( $page_id > 0 ) {
			$link = get_permalink( $page_id );

			if ( $link ) {
				return $link;
			}
		}

		$by_slug = get_page_by_path( 'wholesale-terms' );

		return $by_slug instanceof \WP_Post ? get_permalink( $by_slug ) : home_url( '/wholesale-terms/' );
	}

	/**
	 * Read posted fields, preserving typed values.
	 *
	 * @return array<string, string>
	 */
	private function read_posted_values() {
		$keys = array(
			'bashaer_business_name',
			'bashaer_contact_person',
			'bashaer_email',
			'bashaer_phone',
			'bashaer_city',
			'bashaer_business_type',
			'bashaer_ntn_cnic',
			'bashaer_monthly_volume',
			'bashaer_heard_about',
			'bashaer_password',
			'bashaer_password_confirm',
			'bashaer_terms',
			'bashaer_website',
			'bashaer_form_ts',
		);

		$values = array();

		foreach ( $keys as $key ) {
			$values[ $key ] = isset( $_POST[ $key ] ) ? (string) wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		return $values;
	}

	/**
	 * @return bool
	 */
	private function verify_nonce() {
		$token = isset( $_POST['bashaer_wholesale_nonce'] ) ? (string) wp_unslash( $_POST['bashaer_wholesale_nonce'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		return (bool) wp_verify_nonce( $token, 'bashaer_wholesale_register' );
	}

	/**
	 * Honeypot filled or submitted too quickly.
	 *
	 * @return bool
	 */
	private function is_spam() {
		if ( '' !== trim( $this->values['bashaer_website'] ) ) {
			return true;
		}

		$started = absint( $this->values['bashaer_form_ts'] );

		if ( $started <= 0 ) {
			return true;
		}

		return ( time() - $started ) < self::MIN_SUBMIT_SECS;
	}

	/**
	 * @return bool
	 */
	private function is_rate_limited() {
		$hits = $this->rate_hits();

		return count( $hits ) >= self::RATE_LIMIT;
	}

	/**
	 * Record this IP against the hourly cap.
	 */
	private function bump_rate_limit() {
		$hits   = $this->rate_hits();
		$hits[] = time();
		set_transient( $this->rate_key(), $hits, self::RATE_WINDOW );
	}

	/**
	 * @return int[]
	 */
	private function rate_hits() {
		$stored = get_transient( $this->rate_key() );

		if ( ! is_array( $stored ) ) {
			return array();
		}

		$cutoff = time() - self::RATE_WINDOW;
		$hits   = array();

		foreach ( $stored as $stamp ) {
			if ( (int) $stamp > $cutoff ) {
				$hits[] = (int) $stamp;
			}
		}

		return $hits;
	}

	/**
	 * @return string
	 */
	private function rate_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';

		return 'bashaer_wh_reg_' . md5( $ip );
	}

	/**
	 * Fill $this->errors. Values stay in $this->values.
	 */
	private function validate() {
		$name = sanitize_text_field( $this->values['bashaer_business_name'] );

		if ( '' === $name ) {
			$this->errors['bashaer_business_name'] = __( 'Enter the business name.', 'bashaer' );
		}

		$person = sanitize_text_field( $this->values['bashaer_contact_person'] );

		if ( '' === $person ) {
			$this->errors['bashaer_contact_person'] = __( 'Enter the contact person’s name.', 'bashaer' );
		}

		$email = sanitize_email( $this->values['bashaer_email'] );

		if ( '' === $email || ! is_email( $email ) ) {
			$this->errors['bashaer_email'] = __( 'Enter a valid email address.', 'bashaer' );
		} elseif ( email_exists( $email ) ) {
			$this->errors['bashaer_email'] = __( 'An account with this email already exists.', 'bashaer' );
		}

		$phone = self::normalize_pk_mobile( $this->values['bashaer_phone'] );

		if ( ! self::is_pk_mobile( $phone ) ) {
			$this->errors['bashaer_phone'] = __( 'Enter a Pakistani mobile number, e.g. 03XXXXXXXXX.', 'bashaer' );
		} else {
			$this->values['bashaer_phone'] = $phone;
		}

		$city = sanitize_text_field( $this->values['bashaer_city'] );

		if ( '' === $city ) {
			$this->errors['bashaer_city'] = __( 'Enter the city.', 'bashaer' );
		}

		$types = self::business_types();

		if ( ! isset( $types[ $this->values['bashaer_business_type'] ] ) ) {
			$this->errors['bashaer_business_type'] = __( 'Select a business type.', 'bashaer' );
		}

		$volumes = self::volume_choices();

		if ( ! isset( $volumes[ $this->values['bashaer_monthly_volume'] ] ) ) {
			$this->errors['bashaer_monthly_volume'] = __( 'Select a monthly volume.', 'bashaer' );
		}

		if ( '1' !== $this->values['bashaer_terms'] ) {
			$this->errors['bashaer_terms'] = __( 'You must agree to the Wholesale Terms.', 'bashaer' );
		}
	}

	/**
	 * Create the pending wholesale user. Does not log them in.
	 *
	 * @return int User ID or 0.
	 */
	private function create_user() {
		$email  = sanitize_email( $this->values['bashaer_email'] );
		$person = sanitize_text_field( $this->values['bashaer_contact_person'] );
		$phone  = self::normalize_pk_mobile( $this->values['bashaer_phone'] );

		$user_id = wp_insert_user(
			array(
				'user_login'   => $email,
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 24, true, true ),
				'display_name' => $person,
				'first_name'   => $person,
				'role'         => Roles::role_slug(),
			)
		);

		if ( is_wp_error( $user_id ) || $user_id < 1 ) {
			if ( function_exists( 'bashaer_log' ) ) {
				bashaer_log( 'Wholesale registration failed: ' . ( is_wp_error( $user_id ) ? $user_id->get_error_message() : 'unknown' ), 'error' );
			}

			return 0;
		}

		update_user_meta( $user_id, self::STATUS_META, self::STATUS_PENDING );
		update_user_meta( $user_id, self::APPLIED_META, time() );
		update_user_meta( $user_id, 'bashaer_business_name', sanitize_text_field( $this->values['bashaer_business_name'] ) );
		update_user_meta( $user_id, 'bashaer_contact_person', $person );
		update_user_meta( $user_id, 'bashaer_phone', $phone );
		update_user_meta( $user_id, 'bashaer_city', sanitize_text_field( $this->values['bashaer_city'] ) );
		update_user_meta( $user_id, 'bashaer_business_type', sanitize_key( $this->values['bashaer_business_type'] ) );
		update_user_meta( $user_id, 'bashaer_ntn_cnic', sanitize_text_field( $this->values['bashaer_ntn_cnic'] ) );
		update_user_meta( $user_id, 'bashaer_monthly_volume', sanitize_key( $this->values['bashaer_monthly_volume'] ) );
		update_user_meta( $user_id, 'bashaer_heard_about', sanitize_text_field( $this->values['bashaer_heard_about'] ) );

		delete_transient( 'bashaer_wholesale_pending_count' );

		return (int) $user_id;
	}

	/**
	 * Confirmation panel after a successful application.
	 *
	 * @return string
	 */
	private function render_confirmation() {
		ob_start();
		?>
		<div class="bsh-wh-confirm" role="status">
			<p><?php esc_html_e( 'Application received. We review applications within one business day and will email you.', 'bashaer' ); ?></p>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Registration form markup.
	 *
	 * @return string
	 */
	private function render_form() {
		$values  = wp_parse_args( $this->values, $this->empty_values() );
		$errors  = $this->errors;
		$types   = self::business_types();
		$volumes = self::volume_choices();
		$terms   = self::terms_url();
		$action  = get_permalink();

		if ( ! $action ) {
			$action = '';
		}

		ob_start();
		?>
		<form class="bsh-wh-form" method="post" action="<?php echo esc_url( $action ); ?>">
			<?php if ( ! empty( $errors['_form'] ) ) : ?>
				<p class="bsh-wh-form-error" role="alert"><?php echo esc_html( $errors['_form'] ); ?></p>
			<?php endif; ?>

			<?php
			$this->field_text( 'bashaer_business_name', __( 'Business name', 'bashaer' ), $values, $errors, true );
			$this->field_text( 'bashaer_contact_person', __( 'Contact person', 'bashaer' ), $values, $errors, true );
			$this->field_text( 'bashaer_email', __( 'Email', 'bashaer' ), $values, $errors, true, 'email' );
			$this->field_text( 'bashaer_phone', __( 'Phone', 'bashaer' ), $values, $errors, true, 'tel' );
			$this->field_text( 'bashaer_city', __( 'City', 'bashaer' ), $values, $errors, true );
			$this->field_select( 'bashaer_business_type', __( 'Business type', 'bashaer' ), $types, $values, $errors, true );
			$this->field_text( 'bashaer_ntn_cnic', __( 'NTN or CNIC', 'bashaer' ), $values, $errors, false );
			$this->field_select( 'bashaer_monthly_volume', __( 'Monthly volume', 'bashaer' ), $volumes, $values, $errors, true );
			$this->field_text( 'bashaer_heard_about', __( 'How did you hear about us?', 'bashaer' ), $values, $errors, false );
			?>

			<p class="mt-2 text-sm text-muted"><?php esc_html_e( 'We email a password link after the application is approved.', 'bashaer' ); ?></p>

			<p class="bsh-wh-field bsh-wh-field--check<?php echo isset( $errors['bashaer_terms'] ) ? ' is-invalid' : ''; ?>">
				<label for="bashaer_terms">
					<input type="checkbox" id="bashaer_terms" name="bashaer_terms" value="1" required aria-required="true" <?php checked( '1', $values['bashaer_terms'] ); ?> />
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: Wholesale Terms URL. */
							__( 'I agree to the <a href="%s">Wholesale Terms</a>', 'bashaer' ),
							esc_url( $terms )
						),
						array( 'a' => array( 'href' => true ) )
					);
					?>
				</label>
				<?php $this->field_error( 'bashaer_terms', $errors ); ?>
			</p>

			<div class="bsh-hp" aria-hidden="true">
				<label for="bashaer_website"><?php esc_html_e( 'Website', 'bashaer' ); ?></label>
				<input type="text" id="bashaer_website" name="bashaer_website" value="" tabindex="-1" autocomplete="off" />
			</div>

			<input type="hidden" name="bashaer_form_ts" value="<?php echo esc_attr( (string) time() ); ?>" />
			<input type="hidden" name="bashaer_wholesale_register" value="1" />
			<?php wp_nonce_field( 'bashaer_wholesale_register', 'bashaer_wholesale_nonce' ); ?>

			<button type="submit" class="bsh-btn bsh-wh-submit"><?php esc_html_e( 'Submit application', 'bashaer' ); ?></button>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * @return array<string, string>
	 */
	private function empty_values() {
		return array(
			'bashaer_business_name'      => '',
			'bashaer_contact_person'     => '',
			'bashaer_email'              => '',
			'bashaer_phone'              => '',
			'bashaer_city'               => '',
			'bashaer_business_type'      => '',
			'bashaer_ntn_cnic'           => '',
			'bashaer_monthly_volume'     => '',
			'bashaer_heard_about'        => '',
			'bashaer_password'           => '',
			'bashaer_password_confirm'   => '',
			'bashaer_terms'              => '',
			'bashaer_website'            => '',
			'bashaer_form_ts'            => '',
		);
	}

	/**
	 * Text / email / tel / password field.
	 *
	 * @param string               $name     Input name.
	 * @param string               $label    Label.
	 * @param array<string,string> $values   Current values.
	 * @param array<string,string> $errors   Errors.
	 * @param bool                 $required Required.
	 * @param string               $type     Input type.
	 */
	private function field_text( $name, $label, $values, $errors, $required, $type = 'text' ) {
		$invalid = isset( $errors[ $name ] );
		$id      = $name;
		$err_id  = $name . '-error';
		?>
		<p class="bsh-wh-field<?php echo $invalid ? ' is-invalid' : ''; ?>">
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $label ); ?>
				<?php if ( $required ) : ?>
					<span class="bsh-wh-req" aria-hidden="true">*</span>
				<?php endif; ?>
			</label>
			<input
				class="bsh-input"
				type="<?php echo esc_attr( $type ); ?>"
				id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( $name ); ?>"
				value="<?php echo esc_attr( $values[ $name ] ); ?>"
				<?php echo $required ? 'required' : ''; ?>
				<?php echo $invalid ? 'aria-invalid="true" aria-describedby="' . esc_attr( $err_id ) . '"' : ''; ?>
				<?php echo 'password' === $type ? 'autocomplete="new-password"' : ''; ?>
				<?php echo 'email' === $type ? 'autocomplete="email"' : ''; ?>
				<?php echo 'tel' === $type ? 'autocomplete="tel" inputmode="tel"' : ''; ?>
			/>
			<?php $this->field_error( $name, $errors ); ?>
		</p>
		<?php
	}

	/**
	 * Select field.
	 *
	 * @param string                $name     Input name.
	 * @param string                $label    Label.
	 * @param array<string,string>  $choices  Value => label.
	 * @param array<string,string>  $values   Current values.
	 * @param array<string,string>  $errors   Errors.
	 * @param bool                  $required Required.
	 */
	private function field_select( $name, $label, $choices, $values, $errors, $required ) {
		$invalid = isset( $errors[ $name ] );
		$id      = $name;
		$err_id  = $name . '-error';
		?>
		<p class="bsh-wh-field<?php echo $invalid ? ' is-invalid' : ''; ?>">
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $label ); ?>
				<?php if ( $required ) : ?>
					<span class="bsh-wh-req" aria-hidden="true">*</span>
				<?php endif; ?>
			</label>
			<select
				class="bsh-input"
				id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( $name ); ?>"
				<?php echo $required ? 'required' : ''; ?>
				<?php echo $invalid ? 'aria-invalid="true" aria-describedby="' . esc_attr( $err_id ) . '"' : ''; ?>
			>
				<option value=""><?php esc_html_e( 'Select', 'bashaer' ); ?></option>
				<?php foreach ( $choices as $value => $choice_label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $values[ $name ], $value ); ?>>
						<?php echo esc_html( $choice_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php $this->field_error( $name, $errors ); ?>
		</p>
		<?php
	}

	/**
	 * Inline field error.
	 *
	 * @param string               $name   Field name.
	 * @param array<string,string> $errors Errors.
	 */
	private function field_error( $name, $errors ) {
		if ( empty( $errors[ $name ] ) ) {
			return;
		}
		?>
		<span class="bsh-wh-error" id="<?php echo esc_attr( $name . '-error' ); ?>" role="alert">
			<?php echo esc_html( $errors[ $name ] ); ?>
		</span>
		<?php
	}
}
