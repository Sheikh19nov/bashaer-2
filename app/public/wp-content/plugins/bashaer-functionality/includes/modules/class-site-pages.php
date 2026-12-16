<?php
/**
 * Blog, newsletter and feedback pages.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Creates the three store pages and handles their forms.
 */
class Site_Pages {

	const BLOG_OPTION     = 'bashaer_blog_page_id';
	const NEWSLETTER_OPTION = 'bashaer_newsletter_page_id';
	const FEEDBACK_OPTION = 'bashaer_feedback_page_id';

	const RATE_LIMIT  = 5;
	const RATE_WINDOW = HOUR_IN_SECONDS;

	/**
	 * Register hooks.
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'init', array( __CLASS__, 'create_pages' ), 20 );
		add_action( 'template_redirect', array( $this, 'handle_newsletter' ), 5 );
		add_action( 'template_redirect', array( $this, 'handle_feedback' ), 5 );
		add_action( 'template_redirect', array( $this, 'handle_contact' ), 5 );
		add_action( 'template_redirect', array( $this, 'nocache_form_pages' ), 1 );
		add_filter( 'the_content', array( $this, 'replace_sureforms_contact' ), 12 );
		add_filter( 'wp_nav_menu_items', array( $this, 'footer_links' ), 20, 2 );
	}

	/**
	 * Create the pages when they are missing. Safe to call more than once.
	 */
	public static function create_pages() {
		foreach ( self::definitions() as $option => $page ) {
			self::release_old_slug( $page['slug'] );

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
					'post_title'     => $page['title'],
					'post_name'      => $page['slug'],
					'post_status'    => 'publish',
					'post_type'      => 'page',
					'post_content'   => $page['content'],
					'comment_status' => 'closed',
				),
				true
			);

			if ( ! is_wp_error( $inserted ) && $inserted ) {
				update_option( $option, (int) $inserted );
			}
		}
	}

	/**
	 * Drop a leftover slug redirect so the new page can use it.
	 *
	 * @param string $slug Page slug.
	 */
	private static function release_old_slug( $slug ) {
		if ( get_page_by_path( $slug ) instanceof \WP_Post ) {
			return;
		}

		$owners = get_posts(
			array(
				'post_type'              => 'any',
				'post_status'            => 'any',
				'posts_per_page'         => 5,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_key'               => '_wp_old_slug',
				'meta_value'             => $slug,
			)
		);

		foreach ( $owners as $owner ) {
			if ( $owner instanceof \WP_Post ) {
				delete_post_meta( $owner->ID, '_wp_old_slug', $slug );
			}
		}
	}

	/**
	 * Page definitions.
	 *
	 * @return array<string, array{title: string, slug: string, content: string}>
	 */
	private static function definitions() {
		return array(
			self::FEEDBACK_OPTION   => array(
				'title'   => 'Review and feedback',
				'slug'    => 'review-and-feedback',
				'content' => '[bashaer_feedback]',
			),
			self::BLOG_OPTION       => array(
				'title'   => 'Blog',
				'slug'    => 'blog',
				'content' => '<p>Notes on the pairs we find, how to look after them, and what just landed.</p>',
			),
			self::NEWSLETTER_OPTION => array(
				'title'   => 'Newsletter',
				'slug'    => 'newsletter',
				'content' => '[bashaer_newsletter]',
			),
		);
	}

	/**
	 * Register the form shortcodes.
	 */
	public function register_shortcodes() {
		add_shortcode( 'bashaer_newsletter', array( $this, 'render_newsletter' ) );
		add_shortcode( 'bashaer_feedback', array( $this, 'render_feedback' ) );
		add_shortcode( 'bashaer_contact', array( $this, 'render_contact' ) );
		add_shortcode( 'bashaer_store_email', array( $this, 'render_store_email' ) );
		add_shortcode( 'bashaer_email_clause', array( $this, 'render_email_clause' ) );
	}

	/**
	 * Keep the nonce and the thank-you note out of the page cache.
	 */
	public function nocache_form_pages() {
		if ( ! is_page( array( 'newsletter', 'review-and-feedback', 'contact', 'contact-us' ) ) ) {
			return;
		}

		nocache_headers();

		if ( function_exists( 'do_action' ) ) {
			do_action( 'litespeed_control_set_nocache', 'bashaer form page' );
		}
	}

	/**
	 * Add the three pages to the Help footer menu.
	 *
	 * @param string   $items Menu HTML.
	 * @param \stdClass $args Menu args.
	 * @return string
	 */
	public function footer_links( $items, $args ) {
		if ( ! isset( $args->theme_location ) || 'footer-help' !== $args->theme_location ) {
			return $items;
		}

		$links = $this->help_links();
		$faq   = get_page_by_path( 'faq' );

		if ( $faq instanceof \WP_Post ) {
			$faq_url = get_permalink( $faq );

			if ( is_string( $faq_url ) && '' !== $faq_url ) {
				array_unshift(
					$links,
					array(
						'url'   => $faq_url,
						'label' => __( 'FAQ', 'bashaer' ),
					)
				);
			}
		}

		foreach ( $links as $link ) {
			if ( str_contains( $items, $link['url'] ) ) {
				continue;
			}

			$items .= '<li class="menu-item menu-item-type-post_type menu-item-object-page"><a href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a></li>';
		}

		return $items;
	}

	/**
	 * Help-footer destinations.
	 *
	 * @return array<int, array{url: string, label: string}>
	 */
	private function help_links() {
		$links = array();

		foreach ( self::definitions() as $option => $page ) {
			$url = $this->page_url( $option, $page['slug'] );

			if ( '' === $url ) {
				continue;
			}

			$links[] = array(
				'url'   => $url,
				'label' => $page['title'],
			);
		}

		return $links;
	}

	/**
	 * Permalink for a stored page, then the slug.
	 *
	 * @param string $option Option name.
	 * @param string $slug   Fallback slug.
	 * @return string
	 */
	private function page_url( $option, $slug ) {
		$page_id = '' !== $option ? (int) get_option( $option, 0 ) : 0;
		$url     = $page_id > 0 ? get_permalink( $page_id ) : '';

		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}

		$page = get_page_by_path( $slug );

		if ( $page instanceof \WP_Post ) {
			$url = get_permalink( $page );

			return is_string( $url ) ? $url : '';
		}

		return '';
	}

	/**
	 * Newsletter form.
	 *
	 * @return string
	 */
	public function render_newsletter() {
		$joined = isset( $_GET['bashaer_joined'] ) && '1' === (string) wp_unslash( $_GET['bashaer_joined'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error  = isset( $_GET['bashaer_form_error'] ) ? sanitize_key( wp_unslash( $_GET['bashaer_form_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		ob_start();
		?>
		<p><?php esc_html_e( 'New pairs land and leave quickly. Leave your email and we will send a short note when the next drop is up.', 'bashaer' ); ?></p>
		<?php if ( $joined ) : ?>
			<p class="bsh-form-ok" role="status"><?php esc_html_e( 'You are on the list. Watch your inbox for the next drop.', 'bashaer' ); ?></p>
		<?php else : ?>
			<?php $this->form_error( $error ); ?>
			<form class="bsh-form" method="post" action="<?php echo esc_url( $this->page_url( self::NEWSLETTER_OPTION, 'newsletter' ) ); ?>">
				<p>
					<label for="bashaer_nl_email"><?php esc_html_e( 'Email', 'bashaer' ); ?></label>
					<input class="bsh-input" type="email" id="bashaer_nl_email" name="bashaer_nl_email" required autocomplete="email" inputmode="email" />
				</p>
				<?php $this->honeypot(); ?>
				<?php wp_nonce_field( 'bashaer_newsletter', 'bashaer_newsletter_nonce' ); ?>
				<input type="hidden" name="bashaer_newsletter" value="1" />
				<button type="submit" class="bsh-btn"><?php esc_html_e( 'Join the list', 'bashaer' ); ?></button>
			</form>
		<?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Recent product reviews and a feedback form.
	 *
	 * @return string
	 */
	public function render_feedback() {
		$sent  = isset( $_GET['bashaer_feedback'] ) && '1' === (string) wp_unslash( $_GET['bashaer_feedback'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['bashaer_form_error'] ) ? sanitize_key( wp_unslash( $_GET['bashaer_form_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		ob_start();
		$this->render_reviews();
		?>
		<h2 class="bsh-section-title"><?php esc_html_e( 'Send feedback', 'bashaer' ); ?></h2>
		<p><?php esc_html_e( 'Bought a pair, or still looking? Tell us how it went. We read every note.', 'bashaer' ); ?></p>
		<?php if ( $sent ) : ?>
			<p class="bsh-form-ok" role="status"><?php esc_html_e( 'Thank you. We have your note.', 'bashaer' ); ?></p>
		<?php else : ?>
			<?php $this->form_error( $error ); ?>
			<form class="bsh-form" method="post" action="<?php echo esc_url( $this->page_url( self::FEEDBACK_OPTION, 'review-and-feedback' ) ); ?>">
				<p>
					<label for="bashaer_fb_name"><?php esc_html_e( 'Name', 'bashaer' ); ?></label>
					<input class="bsh-input" type="text" id="bashaer_fb_name" name="bashaer_fb_name" required autocomplete="name" maxlength="80" />
				</p>
				<p>
					<label for="bashaer_fb_phone"><?php esc_html_e( 'Phone', 'bashaer' ); ?></label>
					<input class="bsh-input" type="tel" id="bashaer_fb_phone" name="bashaer_fb_phone" autocomplete="tel" inputmode="tel" placeholder="03XXXXXXXXX" />
				</p>
				<p>
					<label for="bashaer_fb_order"><?php esc_html_e( 'Order number', 'bashaer' ); ?></label>
					<input class="bsh-input" type="text" id="bashaer_fb_order" name="bashaer_fb_order" maxlength="40" />
				</p>
				<p>
					<label for="bashaer_fb_rating"><?php esc_html_e( 'Rating', 'bashaer' ); ?></label>
					<select class="bsh-input" id="bashaer_fb_rating" name="bashaer_fb_rating" required>
						<option value=""><?php esc_html_e( 'Select', 'bashaer' ); ?></option>
						<?php for ( $stars = 5; $stars >= 1; $stars-- ) : ?>
							<option value="<?php echo esc_attr( (string) $stars ); ?>">
								<?php
								printf(
									/* translators: %d: star rating from 1 to 5. */
									esc_html( _n( '%d star', '%d stars', $stars, 'bashaer' ) ),
									$stars
								);
								?>
							</option>
						<?php endfor; ?>
					</select>
				</p>
				<p>
					<label for="bashaer_fb_message"><?php esc_html_e( 'Feedback', 'bashaer' ); ?></label>
					<textarea class="bsh-input" id="bashaer_fb_message" name="bashaer_fb_message" rows="5" required maxlength="2000"></textarea>
				</p>
				<?php $this->honeypot(); ?>
				<?php wp_nonce_field( 'bashaer_feedback', 'bashaer_feedback_nonce' ); ?>
				<input type="hidden" name="bashaer_feedback" value="1" />
				<button type="submit" class="bsh-btn"><?php esc_html_e( 'Send feedback', 'bashaer' ); ?></button>
			</form>
		<?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Public shop email, for policy pages.
	 *
	 * @return string
	 */
	public function render_store_email() {
		$email = function_exists( 'bashaer_store_email' ) ? bashaer_store_email() : (string) get_option( 'admin_email' );

		if ( ! is_email( $email ) ) {
			return '';
		}

		return esc_html( $email );
	}

	/**
	 * ", or email you@shop" when a public address exists. Empty otherwise.
	 *
	 * @return string
	 */
	public function render_email_clause() {
		$email = $this->render_store_email();

		if ( '' === $email ) {
			return '';
		}

		return ', or email <a href="' . esc_url( 'mailto:' . $email ) . '">' . $email . '</a>';
	}

	/**
	 * Swap a broken SureForms block for the shop form on the contact page.
	 *
	 * @param string $content Page content.
	 * @return string
	 */
	public function replace_sureforms_contact( $content ) {
		if ( is_admin() || ! is_page( array( 'contact', 'contact-us' ) ) ) {
			return $content;
		}

		if ( ! is_string( $content ) || ! str_contains( $content, 'srfm-form' ) ) {
			return $content;
		}

		return $this->render_contact();
	}

	/**
	 * Contact form. A product name in ?item= prefills a price request.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_contact( $atts = array() ) {
		$atts  = shortcode_atts(
			array(
				'item' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'bashaer_contact'
		);
		$sent  = isset( $_GET['bashaer_contact'] ) && '1' === (string) wp_unslash( $_GET['bashaer_contact'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['bashaer_form_error'] ) ? sanitize_key( wp_unslash( $_GET['bashaer_form_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$item  = isset( $_GET['item'] ) ? sanitize_text_field( wp_unslash( $_GET['item'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $item ) {
			$item = sanitize_text_field( (string) $atts['item'] );
		}

		$item = mb_substr( $item, 0, 120 );
		$email = function_exists( 'bashaer_store_email' ) ? bashaer_store_email() : '';

		ob_start();

		if ( '' !== $email ) {
			echo '<p>' . esc_html__( 'You can also email us at', 'bashaer' ) . ' <a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>.</p>';
		}

		if ( $sent ) {
			echo '<p class="bsh-form-ok" role="status">' . esc_html__( 'We have your message and will reply by email.', 'bashaer' ) . '</p>';
			return (string) ob_get_clean();
		}

		$this->form_error( $error );

		$message = '';

		if ( '' !== $item ) {
			$message = sprintf(
				/* translators: %s: product name. */
				__( 'I would like a price for %s.', 'bashaer' ),
				$item
			);
		}

		$action = $this->page_url( '', 'contact-us' );

		if ( '' === $action ) {
			$action = home_url( '/contact-us/' );
		}
		?>
		<form class="bsh-form" method="post" action="<?php echo esc_url( $action ); ?>">
			<p>
				<label for="bashaer_ct_name"><?php esc_html_e( 'Name', 'bashaer' ); ?></label>
				<input class="bsh-input" type="text" id="bashaer_ct_name" name="bashaer_ct_name" required autocomplete="name" maxlength="80" />
			</p>
			<p>
				<label for="bashaer_ct_email"><?php esc_html_e( 'Email', 'bashaer' ); ?></label>
				<input class="bsh-input" type="email" id="bashaer_ct_email" name="bashaer_ct_email" required autocomplete="email" inputmode="email" />
			</p>
			<p>
				<label for="bashaer_ct_phone"><?php esc_html_e( 'Phone', 'bashaer' ); ?></label>
				<input class="bsh-input" type="tel" id="bashaer_ct_phone" name="bashaer_ct_phone" autocomplete="tel" inputmode="tel" placeholder="03XXXXXXXXX" />
			</p>
			<p>
				<label for="bashaer_ct_order"><?php esc_html_e( 'Order number', 'bashaer' ); ?></label>
				<input class="bsh-input" type="text" id="bashaer_ct_order" name="bashaer_ct_order" maxlength="40" />
			</p>
			<p>
				<label for="bashaer_ct_message"><?php esc_html_e( 'Message', 'bashaer' ); ?></label>
				<textarea class="bsh-input" id="bashaer_ct_message" name="bashaer_ct_message" rows="5" required maxlength="2000"><?php echo esc_textarea( $message ); ?></textarea>
			</p>
			<?php if ( '' !== $item ) : ?>
				<input type="hidden" name="bashaer_ct_item" value="<?php echo esc_attr( $item ); ?>" />
			<?php endif; ?>
			<?php $this->honeypot(); ?>
			<?php wp_nonce_field( 'bashaer_contact', 'bashaer_contact_nonce' ); ?>
			<input type="hidden" name="bashaer_contact" value="1" />
			<button type="submit" class="bsh-btn"><?php esc_html_e( 'Send message', 'bashaer' ); ?></button>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Email a contact note to the shop.
	 */
	public function handle_contact() {
		if ( ! $this->is_post( 'bashaer_contact' ) ) {
			return;
		}

		$url   = $this->page_url( '', 'contact-us' );
		$url   = '' !== $url ? $url : home_url( '/contact-us/' );
		$nonce = isset( $_POST['bashaer_contact_nonce'] ) ? (string) wp_unslash( $_POST['bashaer_contact_nonce'] ) : '';

		if ( ! wp_verify_nonce( $nonce, 'bashaer_contact' ) || $this->honeypot_filled() ) {
			$this->redirect_error( $url, 'expired' );
		}

		if ( $this->is_rate_limited( 'ct' ) ) {
			$this->redirect_error( $url, 'limit' );
		}

		$name    = isset( $_POST['bashaer_ct_name'] ) ? sanitize_text_field( wp_unslash( $_POST['bashaer_ct_name'] ) ) : '';
		$email   = isset( $_POST['bashaer_ct_email'] ) ? sanitize_email( wp_unslash( $_POST['bashaer_ct_email'] ) ) : '';
		$phone   = isset( $_POST['bashaer_ct_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['bashaer_ct_phone'] ) ) : '';
		$order   = isset( $_POST['bashaer_ct_order'] ) ? sanitize_text_field( wp_unslash( $_POST['bashaer_ct_order'] ) ) : '';
		$item    = isset( $_POST['bashaer_ct_item'] ) ? sanitize_text_field( wp_unslash( $_POST['bashaer_ct_item'] ) ) : '';
		$message = isset( $_POST['bashaer_ct_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bashaer_ct_message'] ) ) : '';

		$name    = mb_substr( $name, 0, 80 );
		$order   = mb_substr( $order, 0, 40 );
		$item    = mb_substr( $item, 0, 120 );
		$message = mb_substr( $message, 0, 2000 );

		if ( '' === $name || '' === $message || ! is_email( $email ) ) {
			$this->redirect_error( $url, 'note' );
		}

		if ( '' !== $phone ) {
			$phone = Wholesale_Registration::normalize_pk_mobile( $phone );

			if ( ! Wholesale_Registration::is_pk_mobile( $phone ) ) {
				$this->redirect_error( $url, 'phone' );
			}
		}

		$body = sprintf(
			"Name: %s\nEmail: %s\nPhone: %s\nOrder: %s\nItem: %s\n\n%s",
			$name,
			$email,
			'' !== $phone ? $phone : '-',
			'' !== $order ? $order : '-',
			'' !== $item ? $item : '-',
			$message
		);

		$shop = function_exists( 'bashaer_store_email' ) ? bashaer_store_email() : '';
		$to   = array();

		foreach ( array( $shop, (string) get_option( 'admin_email' ) ) as $address ) {
			if ( is_email( $address ) ) {
				$to[] = $address;
			}
		}

		$to = array_values( array_unique( $to ) );

		if ( $to ) {
			wp_mail(
				$to,
				sprintf(
					/* translators: %s: customer name. */
					'' !== $item ? __( 'Price request from %s', 'bashaer' ) : __( 'Message from %s', 'bashaer' ),
					$name
				),
				$body,
				array( 'Reply-To: ' . $email )
			);
		}

		$this->bump_rate_limit( 'ct' );
		wp_safe_redirect( add_query_arg( 'bashaer_contact', '1', $url ) );
		exit;
	}

	/**
	 * Approved WooCommerce product reviews.
	 */
	private function render_reviews() {
		$reviews = get_comments(
			array(
				'status'    => 'approve',
				'type'      => 'review',
				'post_type' => 'product',
				'number'    => 6,
			)
		);

		if ( ! is_array( $reviews ) || array() === $reviews ) {
			echo '<p>' . esc_html__( 'Customer reviews of a pair show up here after they are published.', 'bashaer' ) . '</p>';
			return;
		}

		echo '<h2 class="bsh-section-title">' . esc_html__( 'Recent reviews', 'bashaer' ) . '</h2>';
		echo '<ul class="bsh-review-list">';

		foreach ( $reviews as $review ) {
			if ( ! $review instanceof \WP_Comment ) {
				continue;
			}

			$product_id = (int) $review->comment_post_ID;
			$product    = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

			if ( ! $product ) {
				continue;
			}

			$rating = (int) get_comment_meta( $review->comment_ID, 'rating', true );
			echo '<li class="bsh-review">';
			echo '<p class="bsh-review-product"><a href="' . esc_url( get_permalink( $product_id ) ) . '">' . esc_html( $product->get_name() ) . '</a></p>';

			if ( $rating >= 1 && $rating <= 5 ) {
				echo '<p class="bsh-review-rating">' . esc_html(
					sprintf(
						/* translators: %d: star rating from 1 to 5. */
						_n( '%d star', '%d stars', $rating, 'bashaer' ),
						$rating
					)
				) . '</p>';
			}

			echo '<p>' . esc_html( wp_trim_words( $review->comment_content, 40 ) ) . '</p>';
			echo '</li>';
		}

		echo '</ul>';
	}

	/**
	 * Save a newsletter address.
	 */
	public function handle_newsletter() {
		if ( ! $this->is_post( 'bashaer_newsletter' ) ) {
			return;
		}

		$url   = $this->page_url( self::NEWSLETTER_OPTION, 'newsletter' );
		$nonce = isset( $_POST['bashaer_newsletter_nonce'] ) ? (string) wp_unslash( $_POST['bashaer_newsletter_nonce'] ) : '';

		if ( ! wp_verify_nonce( $nonce, 'bashaer_newsletter' ) || $this->honeypot_filled() ) {
			$this->redirect_error( $url, 'expired' );
		}

		if ( $this->is_rate_limited( 'nl' ) ) {
			$this->redirect_error( $url, 'limit' );
		}

		$email = isset( $_POST['bashaer_nl_email'] ) ? sanitize_email( wp_unslash( $_POST['bashaer_nl_email'] ) ) : '';

		if ( ! is_email( $email ) ) {
			$this->redirect_error( $url, 'email' );
		}

		if ( ! $this->add_to_mailpoet( $email ) ) {
			wp_mail(
				(string) get_option( 'admin_email' ),
				__( 'Newsletter signup', 'bashaer' ),
				sprintf(
					/* translators: %s: email address. */
					__( 'Add this address to the newsletter: %s', 'bashaer' ),
					$email
				)
			);
		}

		$this->bump_rate_limit( 'nl' );
		wp_safe_redirect( add_query_arg( 'bashaer_joined', '1', $url ) );
		exit;
	}

	/**
	 * Email a feedback note to the shop.
	 */
	public function handle_feedback() {
		if ( ! $this->is_post( 'bashaer_feedback' ) ) {
			return;
		}

		$url   = $this->page_url( self::FEEDBACK_OPTION, 'review-and-feedback' );
		$nonce = isset( $_POST['bashaer_feedback_nonce'] ) ? (string) wp_unslash( $_POST['bashaer_feedback_nonce'] ) : '';

		if ( ! wp_verify_nonce( $nonce, 'bashaer_feedback' ) || $this->honeypot_filled() ) {
			$this->redirect_error( $url, 'expired' );
		}

		if ( $this->is_rate_limited( 'fb' ) ) {
			$this->redirect_error( $url, 'limit' );
		}

		$name    = isset( $_POST['bashaer_fb_name'] ) ? sanitize_text_field( wp_unslash( $_POST['bashaer_fb_name'] ) ) : '';
		$phone   = isset( $_POST['bashaer_fb_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['bashaer_fb_phone'] ) ) : '';
		$order   = isset( $_POST['bashaer_fb_order'] ) ? sanitize_text_field( wp_unslash( $_POST['bashaer_fb_order'] ) ) : '';
		$message = isset( $_POST['bashaer_fb_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bashaer_fb_message'] ) ) : '';
		$rating  = isset( $_POST['bashaer_fb_rating'] ) ? absint( wp_unslash( $_POST['bashaer_fb_rating'] ) ) : 0;

		$name    = mb_substr( $name, 0, 80 );
		$order   = mb_substr( $order, 0, 40 );
		$message = mb_substr( $message, 0, 2000 );

		if ( '' === $name || '' === $message || $rating < 1 || $rating > 5 ) {
			$this->redirect_error( $url, 'fields' );
		}

		if ( '' !== $phone ) {
			$phone = Wholesale_Registration::normalize_pk_mobile( $phone );

			if ( ! Wholesale_Registration::is_pk_mobile( $phone ) ) {
				$this->redirect_error( $url, 'phone' );
			}
		}

		$body = sprintf(
			"Name: %s\nPhone: %s\nOrder: %s\nRating: %d\n\n%s",
			$name,
			'' !== $phone ? $phone : '-',
			'' !== $order ? $order : '-',
			$rating,
			$message
		);

		wp_mail(
			(string) get_option( 'admin_email' ),
			sprintf(
				/* translators: %s: customer name. */
				__( 'Feedback from %s', 'bashaer' ),
				$name
			),
			$body
		);

		$this->bump_rate_limit( 'fb' );
		wp_safe_redirect( add_query_arg( 'bashaer_feedback', '1', $url ) );
		exit;
	}

	/**
	 * Add the address to MailPoet when that plugin is ready.
	 *
	 * @param string $email Email address.
	 * @return bool
	 */
	private function add_to_mailpoet( $email ) {
		if ( ! class_exists( '\MailPoet\API\API' ) ) {
			return false;
		}

		try {
			$api = \MailPoet\API\API::MP( 'v1' );

			if ( method_exists( $api, 'isSetupComplete' ) && ! $api->isSetupComplete() ) {
				return false;
			}

			$lists = $api->getLists();
			$ids   = array();

			foreach ( $lists as $list ) {
				$list_id = 0;

				if ( is_array( $list ) && ! empty( $list['id'] ) ) {
					$list_id = (int) $list['id'];
				} elseif ( is_object( $list ) && isset( $list->id ) ) {
					$list_id = (int) $list->id;
				}

				if ( $list_id > 0 ) {
					$ids[] = $list_id;
					break;
				}
			}

			if ( array() === $ids ) {
				return false;
			}

			$api->addSubscriber(
				array( 'email' => $email ),
				$ids,
				array( 'send_confirmation_email' => true )
			);

			return true;
		} catch ( \Throwable $error ) {
			unset( $error );
			return false;
		}
	}

	/**
	 * Whether this request is the named form POST.
	 *
	 * @param string $field Hidden field name.
	 * @return bool
	 */
	private function is_post( $field ) {
		if ( 'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			return false;
		}

		return isset( $_POST[ $field ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Honeypot was filled.
	 *
	 * @return bool
	 */
	private function honeypot_filled() {
		$trap = isset( $_POST['bashaer_company'] ) ? (string) wp_unslash( $_POST['bashaer_company'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		return '' !== trim( $trap );
	}

	/**
	 * Hidden field bots fill in.
	 */
	private function honeypot() {
		echo '<p class="bsh-hp" hidden><label for="bashaer_company">' . esc_html__( 'Company', 'bashaer' ) . '</label>';
		echo '<input type="text" id="bashaer_company" name="bashaer_company" value="" tabindex="-1" autocomplete="off" /></p>';
	}

	/**
	 * @param string $code Error code.
	 */
	private function form_error( $code ) {
		$messages = array(
			'expired' => __( 'The form expired. Reload the page and try again.', 'bashaer' ),
			'limit'   => __( 'Too many tries from this connection. Try again in an hour.', 'bashaer' ),
			'email'   => __( 'Enter a valid email address.', 'bashaer' ),
			'fields'  => __( 'Add your name, a rating, and a note.', 'bashaer' ),
			'note'    => __( 'Add your name, a valid email, and a message.', 'bashaer' ),
			'phone'   => __( 'Enter a Pakistani mobile number, or leave the phone blank.', 'bashaer' ),
		);

		if ( ! isset( $messages[ $code ] ) ) {
			return;
		}

		echo '<p class="bsh-form-error" role="alert">' . esc_html( $messages[ $code ] ) . '</p>';
	}

	/**
	 * @param string $url  Page URL.
	 * @param string $code Error code.
	 */
	private function redirect_error( $url, $code ) {
		wp_safe_redirect( add_query_arg( 'bashaer_form_error', $code, $url ) );
		exit;
	}

	/**
	 * @param string $bucket Form bucket.
	 * @return bool
	 */
	private function is_rate_limited( $bucket ) {
		$hits = get_transient( $this->rate_key( $bucket ) );

		return is_array( $hits ) && count( $hits ) >= self::RATE_LIMIT;
	}

	/**
	 * @param string $bucket Form bucket.
	 */
	private function bump_rate_limit( $bucket ) {
		$key  = $this->rate_key( $bucket );
		$hits = get_transient( $key );
		$hits = is_array( $hits ) ? $hits : array();
		$hits[] = time();
		set_transient( $key, $hits, self::RATE_WINDOW );
	}

	/**
	 * @param string $bucket Form bucket.
	 * @return string
	 */
	private function rate_key( $bucket ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';

		return 'bashaer_' . $bucket . '_' . md5( $ip );
	}
}
