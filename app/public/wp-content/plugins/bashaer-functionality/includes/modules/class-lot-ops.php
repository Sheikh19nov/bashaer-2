<?php
/**
 * Daily lot operations: auto-ref, expiry, bulk helpers, notices, dashboard.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Makes posting lots every day bearable.
 */
class Lot_Ops {

	const META_NOTIFY     = 'bashaer_lot_notify';
	const META_UNSUB      = 'bashaer_lot_email_unsubscribed';
	const OPTION_QUEUE    = 'bashaer_lot_notify_queue';
	const CRON_EXPIRE     = 'bashaer/expire_lots';
	const CRON_NOTIFY     = 'bashaer/send_lot_notices';
	const BATCH           = 50;
	const DEFAULT_EXPIRE  = 14;

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'schedule_cron' ) );
		add_action( self::CRON_EXPIRE, array( $this, 'expire_lots' ) );
		add_action( self::CRON_NOTIFY, array( $this, 'send_lot_notices' ) );
		add_action( 'acf/save_post', array( $this, 'maybe_assign_ref' ), 20 );
		add_action( 'save_post_' . Cpt_Wholesale_Lot::POST_TYPE, array( $this, 'maybe_assign_ref' ), 30 );
		add_action( 'post_submitbox_misc_actions', array( $this, 'notify_checkbox' ) );
		add_action( 'save_post_' . Cpt_Wholesale_Lot::POST_TYPE, array( $this, 'save_notify_checkbox' ), 10, 2 );
		add_action( 'transition_post_status', array( $this, 'queue_on_publish' ), 10, 3 );
		add_action( 'template_redirect', array( $this, 'handle_unsubscribe' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_filter( 'use_block_editor_for_post_type', array( $this, 'disable_block_editor' ), 10, 2 );
	}

	/**
	 * Daily expiry. Notify cron is single-event, scheduled when a lot is queued.
	 */
	public function schedule_cron() {
		if ( ! wp_next_scheduled( self::CRON_EXPIRE ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_EXPIRE );
		}
	}

	/**
	 * Clear scheduled events. Called from deactivation.
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON_EXPIRE );
		wp_clear_scheduled_hook( self::CRON_NOTIFY );
	}

	/**
	 * Classic editor on lots — ACF + the publish box on a phone.
	 *
	 * @param bool   $use  Whether to use the block editor.
	 * @param string $type Post type.
	 * @return bool
	 */
	public function disable_block_editor( $use, $type ) {
		if ( Cpt_Wholesale_Lot::POST_TYPE === $type ) {
			return false;
		}

		return $use;
	}

	/**
	 * LOT-{YEAR}-{counter} when the reference is empty.
	 *
	 * @param int $post_id Post ID.
	 */
	public function maybe_assign_ref( $post_id ) {
		$post_id = (int) $post_id;

		if ( $post_id <= 0 || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || Cpt_Wholesale_Lot::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( 'auto-draft' === $post->post_status ) {
			return;
		}

		$current = (string) get_post_meta( $post_id, Cpt_Wholesale_Lot::META_REF, true );

		if ( function_exists( 'get_field' ) ) {
			$acf = get_field( Cpt_Wholesale_Lot::META_REF, $post_id );

			if ( is_string( $acf ) && '' !== trim( $acf ) ) {
				$current = $acf;
			}
		}

		if ( '' !== trim( $current ) ) {
			return;
		}

		$ref = self::next_reference();

		update_post_meta( $post_id, Cpt_Wholesale_Lot::META_REF, $ref );

		if ( function_exists( 'update_field' ) ) {
			update_field( Cpt_Wholesale_Lot::META_REF, $ref, $post_id );
		}
	}

	/**
	 * Atomically increment this year's counter and return the next ref.
	 *
	 * @return string
	 */
	public static function next_reference() {
		global $wpdb;

		$year = gmdate( 'Y' );
		$name = 'bashaer_lot_ref_counter_' . $year;

		add_option( $name, '0', '', false );

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = LAST_INSERT_ID(CAST(option_value AS UNSIGNED) + 1) WHERE option_name = %s",
				$name
			)
		);

		$n = (int) $wpdb->get_var( 'SELECT LAST_INSERT_ID()' );

		if ( $n < 1 ) {
			$n = 1;
			update_option( $name, '1', false );
		}

		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'alloptions', 'options' );

		return sprintf( 'LOT-%s-%03d', $year, $n );
	}

	/**
	 * Mark available lots older than N days as sold out.
	 */
	public function expire_lots() {
		$days = self::expire_days();
		$ids  = get_posts(
			array(
				'post_type'      => Cpt_Wholesale_Lot::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'date_query'     => array(
					array(
						'before' => $days . ' days ago',
					),
				),
				'meta_query'     => array(
					array(
						'key'   => Cpt_Wholesale_Lot::META_STATUS,
						'value' => Cpt_Wholesale_Lot::STATUS_AVAILABLE,
					),
				),
			)
		);

		foreach ( $ids as $id ) {
			$id = (int) $id;

			if ( Cpt_Wholesale_Lot::set_status( $id, Cpt_Wholesale_Lot::STATUS_SOLD_OUT ) && function_exists( 'bashaer_log' ) ) {
				$ref = (string) get_post_meta( $id, Cpt_Wholesale_Lot::META_REF, true );
				bashaer_log(
					sprintf(
						'Expired lot %d (%s) available -> sold_out after %d days',
						$id,
						$ref,
						$days
					)
				);
			}
		}
	}

	/**
	 * Days a lot stays available. Default 14.
	 *
	 * @return int
	 */
	public static function expire_days() {
		$days = (int) get_option( Settings::OPTION_LOT_EXPIRE_DAYS, self::DEFAULT_EXPIRE );

		return $days > 0 ? $days : self::DEFAULT_EXPIRE;
	}

	/**
	 * Checkbox in the publish box. Opt-in per lot.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function notify_checkbox( $post ) {
		if ( ! $post instanceof \WP_Post || Cpt_Wholesale_Lot::POST_TYPE !== $post->post_type ) {
			return;
		}

		$checked = 'yes' === (string) get_post_meta( $post->ID, self::META_NOTIFY, true );

		wp_nonce_field( 'bashaer_lot_notify_' . $post->ID, 'bashaer_lot_notify_nonce' );
		?>
		<div class="misc-pub-section bsh-lot-notify">
			<label>
				<input type="checkbox" name="<?php echo esc_attr( self::META_NOTIFY ); ?>" value="1" <?php checked( $checked ); ?> />
				<?php esc_html_e( 'Email approved buyers', 'bashaer' ); ?>
			</label>
		</div>
		<?php
	}

	/**
	 * Persist the notify checkbox.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public function save_notify_checkbox( $post_id, $post ) {
		unset( $post );

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['bashaer_lot_notify_nonce'] ) ) {
			return;
		}

		check_admin_referer( 'bashaer_lot_notify_' . $post_id, 'bashaer_lot_notify_nonce' );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$value = isset( $_POST[ self::META_NOTIFY ] ) ? 'yes' : 'no';
		update_post_meta( $post_id, self::META_NOTIFY, $value );
	}

	/**
	 * Queue approved-buyer emails when a notified lot is first published.
	 *
	 * @param string   $new  New status.
	 * @param string   $old  Old status.
	 * @param \WP_Post $post Post.
	 */
	public function queue_on_publish( $new, $old, $post ) {
		if ( ! $post instanceof \WP_Post || Cpt_Wholesale_Lot::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( 'publish' !== $new || 'publish' === $old ) {
			return;
		}

		$notify = isset( $_POST[ self::META_NOTIFY ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- post save already verified.

		if ( ! $notify ) {
			$notify = 'yes' === (string) get_post_meta( $post->ID, self::META_NOTIFY, true );
		}

		if ( ! $notify ) {
			return;
		}

		$users = self::notifiable_user_ids();

		if ( ! $users ) {
			return;
		}

		$queue = get_option( self::OPTION_QUEUE, array() );
		$queue = is_array( $queue ) ? $queue : array();
		$queue[ (int) $post->ID ] = $users;
		update_option( self::OPTION_QUEUE, $queue, false );

		if ( ! wp_next_scheduled( self::CRON_NOTIFY ) ) {
			wp_schedule_single_event( time() + 30, self::CRON_NOTIFY );
		}

		if ( function_exists( 'bashaer_log' ) ) {
			bashaer_log(
				sprintf(
					'Queued new-lot email for lot %d to %d buyers',
					(int) $post->ID,
					count( $users )
				)
			);
		}
	}

	/**
	 * Send up to 50 new-lot emails, then reschedule if the queue remains.
	 */
	public function send_lot_notices() {
		$queue = get_option( self::OPTION_QUEUE, array() );

		if ( ! is_array( $queue ) || ! $queue ) {
			return;
		}

		if ( ! function_exists( 'WC' ) || ! WC()->mailer() ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON_NOTIFY );
			return;
		}

		$emails = WC()->mailer()->get_emails();
		$mailer = $emails['bashaer_wholesale_new_lot'] ?? null;

		if ( ! $mailer || ! is_object( $mailer ) || ! $mailer->is_enabled() ) {
			delete_option( self::OPTION_QUEUE );
			return;
		}

		$sent = 0;

		foreach ( $queue as $lot_id => $user_ids ) {
			$lot_id   = (int) $lot_id;
			$user_ids = array_map( 'absint', (array) $user_ids );

			if ( 'publish' !== get_post_status( $lot_id ) ) {
				unset( $queue[ $lot_id ] );
				continue;
			}

			while ( $user_ids && $sent < self::BATCH ) {
				$user_id = (int) array_shift( $user_ids );

				if ( $user_id <= 0 || ! bashaer_can_view_wholesale( $user_id ) ) {
					continue;
				}

				if ( 'yes' === (string) get_user_meta( $user_id, self::META_UNSUB, true ) ) {
					continue;
				}

				$mailer->trigger( $user_id, $lot_id );
				++$sent;
			}

			if ( $user_ids ) {
				$queue[ $lot_id ] = $user_ids;
				break;
			}

			unset( $queue[ $lot_id ] );
		}

		if ( $queue ) {
			update_option( self::OPTION_QUEUE, $queue, false );
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON_NOTIFY );
		} else {
			delete_option( self::OPTION_QUEUE );
		}
	}

	/**
	 * HMAC unsubscribe from the email link. Does not require a login.
	 */
	public function handle_unsubscribe() {
		if ( ! isset( $_GET['bashaer_unsub_lots'], $_GET['uid'], $_GET['token'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$user_id = absint( wp_unslash( $_GET['uid'] ) );
		$token   = sanitize_text_field( wp_unslash( $_GET['token'] ) );

		if ( $user_id <= 0 || ! hash_equals( self::unsub_token( $user_id ), $token ) ) {
			wp_die( esc_html__( 'That unsubscribe link is not valid.', 'bashaer' ), '', array( 'response' => 400 ) );
		}

		update_user_meta( $user_id, self::META_UNSUB, 'yes' );

		wp_die(
			esc_html__( 'You will no longer receive new-lot emails.', 'bashaer' ),
			esc_html__( 'Unsubscribed', 'bashaer' ),
			array(
				'response'  => 200,
				'back_link' => true,
			)
		);
	}

	/**
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function unsub_token( $user_id ) {
		return hash_hmac( 'sha256', 'bashaer_lot_unsub|' . (int) $user_id, wp_salt( 'auth' ) );
	}

	/**
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function unsub_url( $user_id ) {
		return add_query_arg(
			array(
				'bashaer_unsub_lots' => '1',
				'uid'                => (int) $user_id,
				'token'              => self::unsub_token( $user_id ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Dashboard widget.
	 */
	public function register_dashboard_widget() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'edit_wholesale_lots' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'bashaer_wholesale_glance',
			__( 'Wholesale at a glance', 'bashaer' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	/**
	 * Widget markup.
	 */
	public function render_dashboard_widget() {
		$pending   = Wholesale_Admin::pending_count();
		$approved  = Wholesale_Admin::approved_count();
		$available = self::count_lots_by_status( Cpt_Wholesale_Lot::STATUS_AVAILABLE );
		$expiring  = self::count_expiring_lots();

		$links = array(
			array(
				'n'     => $pending,
				'label' => _n( 'pending application', 'pending applications', $pending, 'bashaer' ),
				'url'   => admin_url( 'users.php?bashaer_wholesale_status=pending' ),
			),
			array(
				'n'     => $approved,
				'label' => _n( 'approved customer', 'approved customers', $approved, 'bashaer' ),
				'url'   => admin_url( 'users.php?bashaer_wholesale_status=approved' ),
			),
			array(
				'n'     => $available,
				'label' => _n( 'available lot', 'available lots', $available, 'bashaer' ),
				'url'   => admin_url( 'edit.php?post_type=' . Cpt_Wholesale_Lot::POST_TYPE . '&bashaer_lot_status=available' ),
			),
			array(
				'n'     => $expiring,
				'label' => __( 'lots expiring in the next 3 days', 'bashaer' ),
				'url'   => admin_url( 'edit.php?post_type=' . Cpt_Wholesale_Lot::POST_TYPE . '&bashaer_lot_expiring=1' ),
			),
		);
		?>
		<ul class="bsh-glance">
			<?php foreach ( $links as $row ) : ?>
				<li>
					<a href="<?php echo esc_url( $row['url'] ); ?>">
						<span class="bsh-glance-n"><?php echo esc_html( (string) (int) $row['n'] ); ?></span>
						<?php echo esc_html( $row['label'] ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/**
	 * Published lots with a given status.
	 *
	 * @param string $status Status slug.
	 * @return int
	 */
	public static function count_lots_by_status( $status ) {
		$q = new \WP_Query(
			array(
				'post_type'      => Cpt_Wholesale_Lot::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => Cpt_Wholesale_Lot::META_STATUS,
				'meta_value'     => $status,
			)
		);

		return (int) $q->found_posts;
	}

	/**
	 * Available lots that will hit the expiry window within 3 days.
	 *
	 * @return int
	 */
	public static function count_expiring_lots() {
		$q = new \WP_Query( self::expiring_query_args() );

		return (int) $q->found_posts;
	}

	/**
	 * Query args for lots expiring in the next 3 days.
	 *
	 * @return array
	 */
	public static function expiring_query_args() {
		$days = self::expire_days();
		$from = max( 0, $days - 3 );

		return array(
			'post_type'      => Cpt_Wholesale_Lot::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'date_query'     => array(
				array(
					'after'     => $days . ' days ago',
					'before'    => $from . ' days ago',
					'inclusive' => true,
				),
			),
			'meta_query'     => array(
				array(
					'key'   => Cpt_Wholesale_Lot::META_STATUS,
					'value' => Cpt_Wholesale_Lot::STATUS_AVAILABLE,
				),
			),
		);
	}

	/**
	 * Approved wholesale customers who have not unsubscribed.
	 *
	 * @return int[]
	 */
	public static function notifiable_user_ids() {
		$query = new \WP_User_Query(
			array(
				'role'       => Roles::role_slug(),
				'fields'     => 'ID',
				'number'     => -1,
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key'   => Wholesale_Registration::STATUS_META,
						'value' => Wholesale_Registration::STATUS_APPROVED,
					),
					array(
						'relation' => 'OR',
						array(
							'key'     => self::META_UNSUB,
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => self::META_UNSUB,
							'value'   => 'yes',
							'compare' => '!=',
						),
					),
				),
			)
		);

		return array_map( 'absint', $query->get_results() );
	}
}
