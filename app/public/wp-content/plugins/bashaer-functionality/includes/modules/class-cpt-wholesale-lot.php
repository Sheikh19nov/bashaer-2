<?php
/**
 * Daily lot custom post type. Not a WooCommerce product.
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Registers wholesale_lot, its taxonomies, templates, admin list and REST lock.
 */
class Cpt_Wholesale_Lot {

	const POST_TYPE    = 'wholesale_lot';
	const TAX_CATEGORY = 'lot_category';
	const TAX_TAG      = 'lot_tag';
	const REWRITE_SLUG = 'lots';

	const META_REF        = 'bashaer_lot_ref';
	const META_VIDEO      = 'bashaer_lot_video';
	const META_IMAGE_1    = 'bashaer_lot_image_1';
	const META_IMAGE_2    = 'bashaer_lot_image_2';
	const META_IMAGE_3    = 'bashaer_lot_image_3';
	const META_IMAGE_4    = 'bashaer_lot_image_4';
	const META_PRICE      = 'bashaer_lot_price';
	const META_UNIT_PRICE = 'bashaer_lot_unit_price';
	const META_QUANTITY   = 'bashaer_lot_quantity';
	const META_SIZES      = 'bashaer_lot_sizes';
	const META_CONDITION  = 'bashaer_lot_condition';
	const META_STATUS     = 'bashaer_lot_status';
	const META_NOTES      = 'bashaer_lot_notes';

	const STATUS_AVAILABLE = 'available';
	const STATUS_RESERVED  = 'reserved';
	const STATUS_SOLD_OUT  = 'sold_out';

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		require_once BASHAER_FUNCTIONALITY_PATH . 'includes/lot-template-tags.php';

		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'map_meta_cap', array( $this, 'map_read_to_view_wholesale' ), 10, 4 );
		add_filter( 'template_include', array( $this, 'template_include' ), 20 );
		add_action( 'pre_get_posts', array( $this, 'exclude_from_search' ) );
		add_action( 'pre_get_posts', array( $this, 'archive_query' ) );
		add_filter( 'posts_clauses', array( $this, 'archive_order_clauses' ), 10, 2 );
		add_filter( 'rest_pre_dispatch', array( $this, 'restrict_public_rest' ), 10, 3 );
		add_filter( 'rest_post_search_query', array( $this, 'exclude_from_rest_search' ), 10, 2 );
		add_filter( 'wp_sitemaps_post_types', array( $this, 'exclude_from_sitemaps' ) );
		add_filter( 'wp_sitemaps_taxonomies', array( $this, 'exclude_tax_from_sitemaps' ) );
		add_filter( 'wp_robots', array( $this, 'sold_out_noindex' ) );
		add_filter( 'get_canonical_url', array( $this, 'canonical_url' ), 10, 2 );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'sync_thumbnail' ), 20, 2 );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_quick_edit_status' ), 10, 2 );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', array( $this, 'sortable_columns' ) );
		add_action( 'restrict_manage_posts', array( $this, 'status_filter' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'admin_query' ) );
		add_action( 'quick_edit_custom_box', array( $this, 'quick_edit_box' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );
		add_action( 'admin_action_bashaer_duplicate_lot', array( $this, 'duplicate_lot' ) );
		add_filter( 'bulk_actions-edit-' . self::POST_TYPE, array( $this, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . self::POST_TYPE, array( $this, 'handle_bulk_actions' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'bulk_notice' ) );
	}

	/**
	 * Register post type and taxonomies. Safe to call from activation.
	 *
	 * Does not flush rewrite rules. Flush lives on activation only.
	 */
	public static function register() {
		if ( ! taxonomy_exists( self::TAX_CATEGORY ) ) {
			register_taxonomy( self::TAX_CATEGORY, self::POST_TYPE, self::category_args() );
		}

		if ( ! taxonomy_exists( self::TAX_TAG ) ) {
			register_taxonomy( self::TAX_TAG, self::POST_TYPE, self::tag_args() );
		}

		if ( ! post_type_exists( self::POST_TYPE ) ) {
			register_post_type( self::POST_TYPE, self::post_type_args() );
		}
	}

	/**
	 * Primitive caps granted to administrator and shop_manager.
	 *
	 * @return string[]
	 */
	public static function capabilities() {
		return array(
			'edit_wholesale_lot',
			'read_wholesale_lot',
			'delete_wholesale_lot',
			'edit_wholesale_lots',
			'edit_others_wholesale_lots',
			'publish_wholesale_lots',
			'read_private_wholesale_lots',
			'delete_wholesale_lots',
			'delete_private_wholesale_lots',
			'delete_published_wholesale_lots',
			'delete_others_wholesale_lots',
			'edit_private_wholesale_lots',
			'edit_published_wholesale_lots',
			'create_wholesale_lots',
		);
	}

	/**
	 * Map a public read of a lot to view_wholesale.
	 *
	 * @param string[] $caps    Primitive caps.
	 * @param string   $cap     Meta cap.
	 * @param int      $user_id User ID.
	 * @param array    $args    Extra args (post ID).
	 * @return string[]
	 */
	public function map_read_to_view_wholesale( $caps, $cap, $user_id, $args ) {
		unset( $user_id );

		if ( 'read_post' !== $cap || empty( $args[0] ) ) {
			return $caps;
		}

		$post = get_post( (int) $args[0] );

		if ( ! $post instanceof \WP_Post || self::POST_TYPE !== $post->post_type ) {
			return $caps;
		}

		if ( in_array( 'read', $caps, true ) ) {
			$caps = array_values( array_diff( $caps, array( 'read' ) ) );
			$caps[] = Roles::CAP_VIEW_PORTAL;
		}

		return $caps;
	}

	/**
	 * Theme template if present, otherwise the plugin copy.
	 *
	 * @param string $template Located template.
	 * @return string
	 */
	public function template_include( $template ) {
		$file = '';

		if ( is_singular( self::POST_TYPE ) ) {
			$file = 'single-wholesale_lot.php';
		} elseif ( is_post_type_archive( self::POST_TYPE ) || is_tax( self::TAX_CATEGORY ) || is_tax( self::TAX_TAG ) ) {
			$file = 'archive-wholesale_lot.php';
		}

		if ( '' === $file ) {
			return $template;
		}

		$theme = locate_template( array( $file ) );

		if ( $theme ) {
			return $theme;
		}

		$plugin = BASHAER_FUNCTIONALITY_PATH . 'templates/' . $file;

		return is_readable( $plugin ) ? $plugin : $template;
	}

	/**
	 * Keep lots out of the public site search.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function exclude_from_search( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}

		$types = $query->get( 'post_type' );

		if ( empty( $types ) ) {
			return;
		}

		if ( ! is_array( $types ) ) {
			$types = array( $types );
		}

		$query->set( 'post_type', array_values( array_diff( $types, array( self::POST_TYPE ) ) ) );
	}

	/**
	 * Front-end archive defaults. Sold-out ordering is posts_clauses.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function archive_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( ! $query->is_post_type_archive( self::POST_TYPE ) && ! $query->is_tax( self::TAX_CATEGORY ) && ! $query->is_tax( self::TAX_TAG ) ) {
			return;
		}

		$query->set( 'post_type', self::POST_TYPE );
		$query->set( 'posts_per_page', 24 );
	}

	/**
	 * Newest first, sold-out lots last.
	 *
	 * @param array     $clauses SQL clauses.
	 * @param \WP_Query $query   Query.
	 * @return array
	 */
	public function archive_order_clauses( $clauses, $query ) {
		if ( is_admin() || ! $query instanceof \WP_Query || ! $query->is_main_query() ) {
			return $clauses;
		}

		if ( ! $query->is_post_type_archive( self::POST_TYPE ) && ! $query->is_tax( self::TAX_CATEGORY ) && ! $query->is_tax( self::TAX_TAG ) ) {
			return $clauses;
		}

		global $wpdb;

		$clauses['join'] .= $wpdb->prepare(
			" LEFT JOIN {$wpdb->postmeta} AS bsh_lot_status ON ({$wpdb->posts}.ID = bsh_lot_status.post_id AND bsh_lot_status.meta_key = %s) ",
			self::META_STATUS
		);

		$clauses['orderby'] = $wpdb->prepare(
			'CASE WHEN bsh_lot_status.meta_value = %s THEN 1 ELSE 0 END ASC, ' . $wpdb->posts . '.post_date DESC',
			self::STATUS_SOLD_OUT
		);

		return $clauses;
	}

	/**
	 * Block unauthenticated REST reads of lots and lot taxonomies.
	 *
	 * @param mixed            $result  Dispatch result.
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function restrict_public_rest( $result, $server, $request ) {
		unset( $server );

		if ( $result ) {
			return $result;
		}

		$denied = Wholesale_Access::rest_forbidden();

		if ( ! $denied ) {
			return $result;
		}

		$route = (string) $request->get_route();

		$is_lot_route = (bool) preg_match(
			'#^/wp/v2/(wholesale_lot|lot_category|lot_tag|types/wholesale_lot|taxonomies/lot_category|taxonomies/lot_tag)(/|$)#',
			$route
		);

		$is_search = (bool) preg_match( '#^/wp/v2/search(/|$)#', $route );
		$subtype   = $request->get_param( 'subtype' );
		$search_lots = $is_search && (
			self::POST_TYPE === $subtype
			|| ( is_array( $subtype ) && in_array( self::POST_TYPE, $subtype, true ) )
		);

		if ( ! $is_lot_route && ! $search_lots ) {
			return $result;
		}

		return $denied;
	}

	/**
	 * Keep lots out of the public REST search handler.
	 *
	 * @param array            $query   Query args.
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	public function exclude_from_rest_search( $query, $request ) {
		unset( $request );

		if ( empty( $query['post_type'] ) ) {
			return $query;
		}

		$types              = (array) $query['post_type'];
		$query['post_type'] = array_values( array_diff( $types, array( self::POST_TYPE ) ) );

		return $query;
	}

	/**
	 * @param array $types Post types in the sitemap.
	 * @return array
	 */
	public function exclude_from_sitemaps( $types ) {
		unset( $types[ self::POST_TYPE ] );

		return $types;
	}

	/**
	 * @param array $taxes Taxonomies in the sitemap.
	 * @return array
	 */
	public function exclude_tax_from_sitemaps( $taxes ) {
		unset( $taxes[ self::TAX_CATEGORY ], $taxes[ self::TAX_TAG ] );

		return $taxes;
	}

	/**
	 * Sold-out singles must not be indexed.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public function sold_out_noindex( $robots ) {
		if ( ! is_singular( self::POST_TYPE ) ) {
			return $robots;
		}

		if ( self::STATUS_SOLD_OUT !== bashaer_lot_status() ) {
			return $robots;
		}

		$robots['noindex'] = true;

		return $robots;
	}

	/**
	 * Canonical URL for every lot.
	 *
	 * @param string   $canonical Current canonical.
	 * @param \WP_Post $post      Post.
	 * @return string
	 */
	public function canonical_url( $canonical, $post ) {
		if ( $post instanceof \WP_Post && self::POST_TYPE === $post->post_type ) {
			$link = get_permalink( $post );

			return $link ? $link : $canonical;
		}

		return $canonical;
	}

	/**
	 * Keep the featured image in sync with image 1 for the list thumbnail.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public function sync_thumbnail( $post_id, $post ) {
		unset( $post );

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$image_id = (int) bashaer_lot_meta( self::META_IMAGE_1, $post_id );

		if ( $image_id > 0 ) {
			set_post_thumbnail( $post_id, $image_id );
		}
	}

	/**
	 * Persist Quick Edit status.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public function save_quick_edit_status( $post_id, $post ) {
		unset( $post );

		if ( ! isset( $_POST['_inline_edit'] ) ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		check_admin_referer( 'inlineeditnonce', '_inline_edit' );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::META_STATUS ] ) ) {
			return;
		}

		$status = sanitize_key( wp_unslash( $_POST[ self::META_STATUS ] ) );

		if ( ! isset( self::statuses()[ $status ] ) ) {
			return;
		}

		update_post_meta( $post_id, self::META_STATUS, $status );

		if ( function_exists( 'update_field' ) ) {
			update_field( self::META_STATUS, $status, $post_id );
		}
	}

	/**
	 * Admin list columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		return array(
			'cb'         => $columns['cb'] ?? '<input type="checkbox" />',
			'thumb'      => __( 'Image', 'bashaer' ),
			'title'      => __( 'Title', 'bashaer' ),
			'reference'  => __( 'Reference', 'bashaer' ),
			'price'      => __( 'Price', 'bashaer' ),
			'unit_price' => __( 'Unit price', 'bashaer' ),
			'quantity'   => __( 'Quantity', 'bashaer' ),
			'status'     => __( 'Status', 'bashaer' ),
			'date'       => __( 'Date', 'bashaer' ),
		);
	}

	/**
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function column_content( $column, $post_id ) {
		switch ( $column ) {
			case 'thumb':
				$thumb = get_the_post_thumbnail( $post_id, array( 48, 48 ) );

				if ( ! $thumb ) {
					$image_id = (int) bashaer_lot_meta( self::META_IMAGE_1, $post_id );
					$thumb    = $image_id ? wp_get_attachment_image( $image_id, array( 48, 48 ) ) : '';
				}

				echo $thumb ? wp_kses_post( $thumb ) : '—';
				break;

			case 'reference':
				$ref = (string) bashaer_lot_meta( self::META_REF, $post_id );
				echo $ref ? esc_html( $ref ) : '—';
				break;

			case 'price':
				$price = bashaer_lot_meta( self::META_PRICE, $post_id );
				echo '' === $price || null === $price ? '—' : esc_html( bashaer_lot_format_price( $price ) );
				break;

			case 'unit_price':
				$unit = bashaer_lot_meta( self::META_UNIT_PRICE, $post_id );
				echo '' === $unit || null === $unit ? '—' : esc_html( bashaer_lot_format_price( $unit ) );
				break;

			case 'quantity':
				$qty = bashaer_lot_meta( self::META_QUANTITY, $post_id );
				echo '' === $qty || null === $qty ? '—' : esc_html( (string) (int) $qty );
				break;

			case 'status':
				$status = bashaer_lot_status( $post_id );
				echo wp_kses_post( bashaer_lot_status_pill( $status ) );
				echo '<div class="hidden" id="bashaer_lot_status_' . esc_attr( (string) $post_id ) . '">' . esc_html( $status ) . '</div>';
				break;
		}
	}

	/**
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public function sortable_columns( $columns ) {
		$columns['price']    = 'bashaer_lot_price';
		$columns['quantity'] = 'bashaer_lot_quantity';
		$columns['date']     = 'date';

		return $columns;
	}

	/**
	 * Status dropdown on the lots list.
	 *
	 * @param string $post_type Post type.
	 * @param string $which     top|bottom.
	 */
	public function status_filter( $post_type, $which ) {
		unset( $which );

		if ( self::POST_TYPE !== $post_type ) {
			return;
		}

		$current = isset( $_GET['bashaer_lot_status'] ) ? sanitize_key( wp_unslash( $_GET['bashaer_lot_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<select name="bashaer_lot_status">';
		echo '<option value="">' . esc_html__( 'All statuses', 'bashaer' ) . '</option>';

		foreach ( self::statuses() as $value => $label ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $value ),
				selected( $current, $value, false ),
				esc_html( $label )
			);
		}

		echo '</select>';
	}

	/**
	 * Admin list sorting and status filter.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function admin_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		$status = isset( $_GET['bashaer_lot_status'] ) ? sanitize_key( wp_unslash( $_GET['bashaer_lot_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( isset( self::statuses()[ $status ] ) ) {
			$meta_query = $query->get( 'meta_query' );
			$meta_query = is_array( $meta_query ) ? $meta_query : array();
			$meta_query[] = array(
				'key'   => self::META_STATUS,
				'value' => $status,
			);
			$query->set( 'meta_query', $meta_query );
		}

		if ( ! empty( $_GET['bashaer_lot_expiring'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$args = Lot_Ops::expiring_query_args();
			$query->set( 'date_query', $args['date_query'] );
			$query->set( 'meta_query', $args['meta_query'] );
			$query->set( 'post_status', 'publish' );
		}

		$orderby = $query->get( 'orderby' );

		if ( 'bashaer_lot_price' === $orderby ) {
			$query->set( 'meta_key', self::META_PRICE );
			$query->set( 'orderby', 'meta_value_num' );
		}

		if ( 'bashaer_lot_quantity' === $orderby ) {
			$query->set( 'meta_key', self::META_QUANTITY );
			$query->set( 'orderby', 'meta_value_num' );
		}
	}

	/**
	 * Quick Edit field for status.
	 *
	 * @param string $column    Column name.
	 * @param string $post_type Post type.
	 */
	public function quick_edit_box( $column, $post_type ) {
		if ( self::POST_TYPE !== $post_type || 'status' !== $column ) {
			return;
		}
		?>
		<fieldset class="inline-edit-col-right">
			<div class="inline-edit-col">
				<label class="inline-edit-status">
					<span class="title"><?php esc_html_e( 'Status', 'bashaer' ); ?></span>
					<select name="<?php echo esc_attr( self::META_STATUS ); ?>">
						<?php foreach ( self::statuses() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
		</fieldset>
		<?php
	}

	/**
	 * Duplicate lot row action.
	 *
	 * @param array    $actions Actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public function row_actions( $actions, $post ) {
		if ( self::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'bashaer_duplicate_lot',
					'post'   => $post->ID,
				),
				admin_url( 'admin.php' )
			),
			'bashaer_duplicate_lot_' . $post->ID
		);

		$actions['bashaer_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate lot', 'bashaer' ) . '</a>';

		return $actions;
	}

	/**
	 * Copy a lot to a new draft, including meta and taxonomies.
	 */
	public function duplicate_lot() {
		if ( ! isset( $_GET['post'] ) ) {
			return;
		}

		$post_id = absint( wp_unslash( $_GET['post'] ) );
		check_admin_referer( 'bashaer_duplicate_lot_' . $post_id );

		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || self::POST_TYPE !== $post->post_type ) {
			wp_die( esc_html__( 'Lot not found.', 'bashaer' ) );
		}

		$pto = get_post_type_object( self::POST_TYPE );

		if ( ! current_user_can( 'edit_post', $post_id ) || ! $pto || ! current_user_can( $pto->cap->create_posts ) ) {
			wp_die( esc_html__( 'You cannot duplicate this lot.', 'bashaer' ) );
		}

		$new_id = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_title'   => $post->post_title,
				'post_content' => $post->post_content,
				'post_excerpt' => $post->post_excerpt,
				'post_status'  => 'draft',
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $new_id ) || ! $new_id ) {
			wp_die( esc_html__( 'Could not duplicate the lot.', 'bashaer' ) );
		}

		foreach ( array( self::TAX_CATEGORY, self::TAX_TAG ) as $taxonomy ) {
			$terms = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );

			if ( ! is_wp_error( $terms ) && $terms ) {
				wp_set_object_terms( $new_id, $terms, $taxonomy );
			}
		}

		$meta = get_post_meta( $post_id );

		foreach ( $meta as $key => $values ) {
			if ( in_array(
				$key,
				array(
					'_edit_lock',
					'_edit_last',
					'_wp_old_slug',
					self::META_REF,
					'_' . self::META_REF,
					'field_bsh_lot_ref',
					Lot_Ops::META_NOTIFY,
				),
				true
			) ) {
				continue;
			}

			foreach ( $values as $value ) {
				add_post_meta( $new_id, $key, maybe_unserialize( $value ) );
			}
		}

		wp_safe_redirect( get_edit_post_link( $new_id, 'raw' ) );
		exit;
	}

	/**
	 * Persist a lot status to post meta and ACF.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $status  Status slug.
	 * @return bool
	 */
	public static function set_status( $post_id, $status ) {
		$post_id = (int) $post_id;

		if ( $post_id <= 0 || self::POST_TYPE !== get_post_type( $post_id ) || ! isset( self::statuses()[ $status ] ) ) {
			return false;
		}

		update_post_meta( $post_id, self::META_STATUS, $status );

		if ( function_exists( 'update_field' ) ) {
			update_field( self::META_STATUS, $status, $post_id );
		}

		return true;
	}

	/**
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public function bulk_actions( $actions ) {
		$actions['bashaer_mark_sold_out'] = __( 'Mark as sold out', 'bashaer' );

		return $actions;
	}

	/**
	 * @param string $redirect Redirect URL.
	 * @param string $action   Bulk action.
	 * @param int[]  $post_ids IDs.
	 * @return string
	 */
	public function handle_bulk_actions( $redirect, $action, $post_ids ) {
		if ( 'bashaer_mark_sold_out' !== $action ) {
			return $redirect;
		}

		$n = 0;

		foreach ( $post_ids as $post_id ) {
			$post_id = (int) $post_id;

			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				continue;
			}

			if ( self::set_status( $post_id, self::STATUS_SOLD_OUT ) ) {
				++$n;
			}
		}

		return add_query_arg( 'bashaer_sold_out', $n, $redirect );
	}

	/**
	 * Notice after bulk sold-out.
	 */
	public function bulk_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}

		if ( ! isset( $_GET['bashaer_sold_out'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$n = absint( wp_unslash( $_GET['bashaer_sold_out'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $n <= 0 ) {
			return;
		}

		echo '<div class="notice notice-success is-dismissible"><p>'
			. esc_html(
				sprintf(
					/* translators: %d: number of lots. */
					_n( '%d lot marked sold out.', '%d lots marked sold out.', $n, 'bashaer' ),
					$n
				)
			)
			. '</p></div>';
	}

	/**
	 * Status labels.
	 *
	 * @return array<string, string>
	 */
	public static function statuses() {
		return array(
			self::STATUS_AVAILABLE => __( 'Available', 'bashaer' ),
			self::STATUS_RESERVED  => __( 'Reserved', 'bashaer' ),
			self::STATUS_SOLD_OUT  => __( 'Sold out', 'bashaer' ),
		);
	}

	/**
	 * Condition labels.
	 *
	 * @return array<string, string>
	 */
	public static function conditions() {
		return array(
			'new'            => __( 'New', 'bashaer' ),
			'factory_second' => __( 'Factory second', 'bashaer' ),
			'mixed'          => __( 'Mixed', 'bashaer' ),
		);
	}

	/**
	 * Whether the main query is a lot archive or single.
	 *
	 * @return bool
	 */
	public static function is_lot_view() {
		return is_singular( self::POST_TYPE )
			|| is_post_type_archive( self::POST_TYPE )
			|| is_tax( self::TAX_CATEGORY )
			|| is_tax( self::TAX_TAG );
	}

	/**
	 * @return array
	 */
	private static function post_type_args() {
		return array(
			'labels'              => self::labels(),
			'description'         => 'Daily wholesale lots. Not WooCommerce products.',
			'public'              => true,
			'has_archive'         => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => true,
			'exclude_from_search' => true,
			'publicly_queryable'  => true,
			'menu_icon'           => 'dashicons-archive',
			'menu_position'       => 26,
			'capability_type'     => array( 'wholesale_lot', 'wholesale_lots' ),
			'map_meta_cap'        => true,
			'capabilities'        => array(
				'read' => Roles::CAP_VIEW_PORTAL,
			),
			'hierarchical'        => false,
			'supports'            => array( 'title', 'editor', 'thumbnail', 'revisions' ),
			'taxonomies'          => array( self::TAX_CATEGORY, self::TAX_TAG ),
			'rewrite'             => array(
				'slug'       => self::REWRITE_SLUG,
				'with_front' => false,
			),
		);
	}

	/**
	 * @return array
	 */
	private static function category_args() {
		return array(
			'labels'            => array(
				'name'          => __( 'Lot categories', 'bashaer' ),
				'singular_name' => __( 'Lot category', 'bashaer' ),
				'menu_name'     => __( 'Categories', 'bashaer' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'lot-category',
				'with_front' => false,
			),
		);
	}

	/**
	 * @return array
	 */
	private static function tag_args() {
		return array(
			'labels'            => array(
				'name'          => __( 'Lot tags', 'bashaer' ),
				'singular_name' => __( 'Lot tag', 'bashaer' ),
				'menu_name'     => __( 'Tags', 'bashaer' ),
			),
			'public'            => true,
			'hierarchical'      => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array(
				'slug'       => 'lot-tag',
				'with_front' => false,
			),
		);
	}

	/**
	 * @return array<string, string>
	 */
	private static function labels() {
		return array(
			'name'               => 'Daily Lots',
			'singular_name'      => 'Daily Lot',
			'add_new'            => 'Add New',
			'add_new_item'       => 'Add New Daily Lot',
			'edit_item'          => 'Edit Daily Lot',
			'new_item'           => 'New Daily Lot',
			'view_item'          => 'View Daily Lot',
			'view_items'         => 'View Daily Lots',
			'search_items'       => 'Search Daily Lots',
			'not_found'          => 'No daily lots found.',
			'not_found_in_trash' => 'No daily lots found in Trash.',
			'all_items'          => 'All Daily Lots',
			'menu_name'          => 'Daily Lots',
			'archives'           => 'Daily Lots',
		);
	}
}
