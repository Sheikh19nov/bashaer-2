<?php
/**
 * wp-admin screens for wholesale applicants.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Users column, filters, row actions, applications table and admin-bar bubble.
 */
class Wholesale_Admin {

	const PAGE_SLUG = 'bashaer-wholesale-applications';

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_status_action' ) );
		add_filter( 'manage_users_columns', array( $this, 'users_column' ) );
		add_filter( 'manage_users_custom_column', array( $this, 'users_column_content' ), 10, 3 );
		add_action( 'restrict_manage_users', array( $this, 'users_status_filter' ) );
		add_action( 'pre_get_users', array( $this, 'filter_users_query' ) );
		add_filter( 'user_row_actions', array( $this, 'user_row_actions' ), 10, 2 );
		add_action( 'admin_bar_menu', array( $this, 'admin_bar_bubble' ), 80 );
		add_action( 'admin_notices', array( $this, 'status_notice' ) );
	}

	/**
	 * WooCommerce > Wholesale Applications.
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Wholesale applications', 'bashaer' ),
			__( 'Wholesale applications', 'bashaer' ),
			'edit_users',
			self::PAGE_SLUG,
			array( $this, 'render_applications_page' )
		);
	}

	/**
	 * Applications list table.
	 */
	public function render_applications_page() {
		if ( ! current_user_can( 'edit_users' ) ) {
			wp_die( esc_html__( 'You do not have permission to review wholesale applications.', 'bashaer' ) );
		}

		if ( ! class_exists( '\WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}

		require_once BASHAER_FUNCTIONALITY_PATH . 'includes/admin/class-wholesale-applications-table.php';

		$table = new \Bashaer\Admin\Wholesale_Applications_Table();
		$table->prepare_items();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Wholesale applications', 'bashaer' ); ?></h1>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ); ?>">
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Approve / reject from row actions, bulk, or the admin email link.
	 */
	public function handle_status_action() {
		if ( ! is_admin() ) {
			return;
		}

		$action  = '';
		$user_id = 0;

		if ( isset( $_GET['bashaer_wholesale_action'], $_GET['user_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$action  = sanitize_key( wp_unslash( $_GET['bashaer_wholesale_action'] ) );
			$user_id = absint( wp_unslash( $_GET['user_id'] ) );

			if ( $user_id > 0 && in_array( $action, array( 'approve', 'reject' ), true ) ) {
				check_admin_referer( 'bashaer_wholesale_' . $action . '_' . $user_id );

				if ( ! current_user_can( 'edit_users' ) ) {
					wp_die( esc_html__( 'You do not have permission to review wholesale applications.', 'bashaer' ) );
				}

				self::set_status( $user_id, $action );
				self::redirect_after_status( $action, 1 );
			}
		}
	}

	/**
	 * Change status, email the applicant, log the admin.
	 *
	 * @param int    $user_id User ID.
	 * @param string $action  approve|reject.
	 * @return bool
	 */
	public static function set_status( $user_id, $action ) {
		if ( ! current_user_can( 'edit_users' ) ) {
			return false;
		}

		$user = get_userdata( $user_id );

		if ( ! $user instanceof \WP_User ) {
			return false;
		}

		$status = 'approve' === $action
			? Wholesale_Registration::STATUS_APPROVED
			: Wholesale_Registration::STATUS_REJECTED;

		update_user_meta( $user_id, Wholesale_Registration::STATUS_META, $status );

		if ( Wholesale_Registration::STATUS_APPROVED === $status ) {
			update_user_meta( $user_id, Wholesale_Access::APPROVED_AT_META, time() );
		}

		delete_transient( 'bashaer_wholesale_pending_count' );
		delete_transient( 'bashaer_wholesale_approved_count' );

		if ( function_exists( 'WC' ) && WC()->mailer() ) {
			$hook = 'approve' === $action
				? 'bashaer/wholesale_application_approved'
				: 'bashaer/wholesale_application_rejected';
			do_action( $hook, $user_id );
		}

		$admin = wp_get_current_user();
		$who   = $admin instanceof \WP_User ? $admin->user_login : 'unknown';

		if ( function_exists( 'bashaer_log' ) ) {
			bashaer_log(
				sprintf(
					'Wholesale %s for user %d (%s) by %s',
					$status,
					$user_id,
					$user->user_email,
					$who
				),
				'info'
			);
		}

		return true;
	}

	/**
	 * Nonce-protected approve URL for emails and row actions.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function approve_url( $user_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'page'                      => self::PAGE_SLUG,
					'bashaer_wholesale_action'  => 'approve',
					'user_id'                   => (int) $user_id,
				),
				admin_url( 'admin.php' )
			),
			'bashaer_wholesale_approve_' . (int) $user_id
		);
	}

	/**
	 * Nonce-protected reject URL.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function reject_url( $user_id ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'page'                      => self::PAGE_SLUG,
					'bashaer_wholesale_action'  => 'reject',
					'user_id'                   => (int) $user_id,
				),
				admin_url( 'admin.php' )
			),
			'bashaer_wholesale_reject_' . (int) $user_id
		);
	}

	/**
	 * @param array $columns Columns.
	 * @return array
	 */
	public function users_column( $columns ) {
		$columns['bashaer_wholesale'] = __( 'Wholesale', 'bashaer' );

		return $columns;
	}

	/**
	 * @param string $output      Column output.
	 * @param string $column_name Column key.
	 * @param int    $user_id     User ID.
	 * @return string
	 */
	public function users_column_content( $output, $column_name, $user_id ) {
		if ( 'bashaer_wholesale' !== $column_name ) {
			return $output;
		}

		$status = (string) get_user_meta( $user_id, Wholesale_Registration::STATUS_META, true );

		if ( '' === $status ) {
			return '—';
		}

		return self::status_pill( $status );
	}

	/**
	 * Coloured status pill markup.
	 *
	 * @param string $status Status slug.
	 * @return string
	 */
	public static function status_pill( $status ) {
		$labels = array(
			Wholesale_Registration::STATUS_PENDING  => __( 'Pending', 'bashaer' ),
			Wholesale_Registration::STATUS_APPROVED => __( 'Approved', 'bashaer' ),
			Wholesale_Registration::STATUS_REJECTED => __( 'Rejected', 'bashaer' ),
		);

		if ( ! isset( $labels[ $status ] ) ) {
			return esc_html( $status );
		}

		return '<span class="bsh-status-pill bsh-status-pill--' . esc_attr( $status ) . '">' . esc_html( $labels[ $status ] ) . '</span>';
	}

	/**
	 * Status filter above the users list.
	 *
	 * @param string $which top|bottom.
	 */
	public function users_status_filter( $which ) {

		$current = isset( $_GET['bashaer_wholesale_status'] ) ? sanitize_key( wp_unslash( $_GET['bashaer_wholesale_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$options = array(
			''                                          => __( 'All wholesale statuses', 'bashaer' ),
			Wholesale_Registration::STATUS_PENDING      => __( 'Pending', 'bashaer' ),
			Wholesale_Registration::STATUS_APPROVED     => __( 'Approved', 'bashaer' ),
			Wholesale_Registration::STATUS_REJECTED     => __( 'Rejected', 'bashaer' ),
		);
		?>
		<select name="bashaer_wholesale_status" id="bashaer_wholesale_status-<?php echo esc_attr( $which ); ?>">
			<?php foreach ( $options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Apply the wholesale status filter to the users query.
	 *
	 * @param \WP_User_Query $query Query.
	 */
	public function filter_users_query( $query ) {
		if ( ! is_admin() ) {
			return;
		}

		global $pagenow;

		if ( 'users.php' !== $pagenow ) {
			return;
		}

		$status = isset( $_GET['bashaer_wholesale_status'] ) ? sanitize_key( wp_unslash( $_GET['bashaer_wholesale_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! in_array( $status, array( 'pending', 'approved', 'rejected' ), true ) ) {
			return;
		}

		$query->set(
			'meta_query',
			array(
				array(
					'key'   => Wholesale_Registration::STATUS_META,
					'value' => $status,
				),
			)
		);
	}

	/**
	 * Approve / Reject row actions.
	 *
	 * @param array    $actions Actions.
	 * @param \WP_User $user    User.
	 * @return array
	 */
	public function user_row_actions( $actions, $user ) {
		if ( ! current_user_can( 'edit_users' ) || ! $user instanceof \WP_User ) {
			return $actions;
		}

		$status = (string) get_user_meta( $user->ID, Wholesale_Registration::STATUS_META, true );

		if ( '' === $status ) {
			return $actions;
		}

		if ( Wholesale_Registration::STATUS_APPROVED !== $status ) {
			$actions['bashaer_approve'] = '<a href="' . esc_url( self::approve_url( $user->ID ) ) . '">' . esc_html__( 'Approve', 'bashaer' ) . '</a>';
		}

		if ( Wholesale_Registration::STATUS_REJECTED !== $status ) {
			$actions['bashaer_reject'] = '<a href="' . esc_url( self::reject_url( $user->ID ) ) . '">' . esc_html__( 'Reject', 'bashaer' ) . '</a>';
		}

		return $actions;
	}

	/**
	 * Admin-bar bubble with pending count.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
	 */
	public function admin_bar_bubble( $wp_admin_bar ) {
		if ( ! current_user_can( 'edit_users' ) ) {
			return;
		}

		$count = self::pending_count();

		if ( $count < 1 ) {
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => 'bashaer-wholesale-pending',
				'title' => sprintf(
					/* translators: %s: pending count markup. */
					__( 'Wholesale %s', 'bashaer' ),
					'<span class="awaiting-mod">' . esc_html( (string) $count ) . '</span>'
				),
				'href'  => admin_url( 'admin.php?page=' . self::PAGE_SLUG ),
			)
		);
	}

	/**
	 * Cached pending applicant count.
	 *
	 * @return int
	 */
	public static function pending_count() {
		$cached = get_transient( 'bashaer_wholesale_pending_count' );

		if ( false !== $cached ) {
			return (int) $cached;
		}

		$query = new \WP_User_Query(
			array(
				'role'       => Roles::role_slug(),
				'meta_key'   => Wholesale_Registration::STATUS_META,
				'meta_value' => Wholesale_Registration::STATUS_PENDING,
				'fields'     => 'ID',
				'number'     => 1,
				'count_total'=> true,
			)
		);

		$count = (int) $query->get_total();
		set_transient( 'bashaer_wholesale_pending_count', $count, 5 * MINUTE_IN_SECONDS );

		return $count;
	}

	/**
	 * Cached approved wholesale customer count.
	 *
	 * @return int
	 */
	public static function approved_count() {
		$cached = get_transient( 'bashaer_wholesale_approved_count' );

		if ( false !== $cached ) {
			return (int) $cached;
		}

		$query = new \WP_User_Query(
			array(
				'role'        => Roles::role_slug(),
				'meta_key'    => Wholesale_Registration::STATUS_META,
				'meta_value'  => Wholesale_Registration::STATUS_APPROVED,
				'fields'      => 'ID',
				'number'      => 1,
				'count_total' => true,
			)
		);

		$count = (int) $query->get_total();
		set_transient( 'bashaer_wholesale_approved_count', $count, 5 * MINUTE_IN_SECONDS );

		return $count;
	}

	/**
	 * Notice after approve/reject.
	 */
	public function status_notice() {
		if ( ! current_user_can( 'edit_users' ) ) {
			return;
		}

		if ( empty( $_GET['bashaer_wholesale_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$done  = sanitize_key( wp_unslash( $_GET['bashaer_wholesale_done'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$count = isset( $_GET['bashaer_wholesale_n'] ) ? absint( $_GET['bashaer_wholesale_n'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'approved' === $done ) {
			$message = sprintf(
				/* translators: %d: number of accounts. */
				_n( 'Approved %d wholesale application.', 'Approved %d wholesale applications.', $count, 'bashaer' ),
				$count
			);
		} elseif ( 'rejected' === $done ) {
			$message = sprintf(
				/* translators: %d: number of accounts. */
				_n( 'Rejected %d wholesale application.', 'Rejected %d wholesale applications.', $count, 'bashaer' ),
				$count
			);
		} else {
			return;
		}

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * Redirect after a status change.
	 *
	 * @param string $action approve|reject.
	 * @param int    $count  How many users.
	 */
	public static function redirect_after_status( $action, $count ) {
		$done = 'approve' === $action ? 'approved' : 'rejected';
		$url  = wp_get_referer();

		if ( ! $url ) {
			$url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		}

		$url = remove_query_arg(
			array( 'bashaer_wholesale_action', 'user_id', '_wpnonce', 'action', 'action2' ),
			$url
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'bashaer_wholesale_done' => $done,
					'bashaer_wholesale_n'    => (int) $count,
				),
				$url
			)
		);
		exit;
	}
}
