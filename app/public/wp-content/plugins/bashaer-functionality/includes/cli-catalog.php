<?php
/**
 * Read-only catalog audits, plus an opt-in size attribute writer.
 *
 * wp bashaer audit-titles
 *     Lists product titles that look mistyped or that use a luxury spelling
 *     the shop does not sell as an original brand. Prints only. Writes nothing.
 *
 * wp bashaer parse-sizes
 *     Shows the pa_size term each footwear title would receive.
 *     Add --apply to create the Size attribute and save it on those products.
 *     Without --apply this command does not change the database.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Catalog maintenance commands.
 */
class Bashaer_Catalog_CLI {

	/**
	 * Flag title typos and brand-authenticity conflicts.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bashaer audit-titles
	 *
	 * @when after_wp_load
	 */
	public function audit_titles() {
		$rules = array(
			array(
				'kind'    => 'typo',
				'pattern' => '/\bAnmol\s+Mob\b/i',
				'note'    => 'Anmol Mob should be Anmol Mop',
			),
			array(
				'kind'    => 'typo',
				'pattern' => '/\b(recieve|seaker|addidas|nikke)\b/i',
				'note'    => 'Likely misspelling',
			),
			array(
				'kind'    => 'brand',
				'pattern' => '/\b(CRISTAIN|CHRISTAIN|CHRISTIAN\s+DIOR|DIOR|GUCCI|CHANEL|PRADA|BALENCIAGA)\b/i',
				'note'    => 'Brand-authenticity review before the title stays public',
			),
		);

		$ids   = get_posts(
			array(
				'post_type'              => 'product',
				'post_status'            => array( 'publish', 'draft', 'private' ),
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$rows  = array();
		$found = 0;

		foreach ( $ids as $product_id ) {
			$title = (string) get_post_field( 'post_title', $product_id );

			foreach ( $rules as $rule ) {
				if ( ! preg_match( $rule['pattern'], $title ) ) {
					continue;
				}

				++$found;
				$rows[] = array(
					'id'    => (int) $product_id,
					'kind'  => $rule['kind'],
					'note'  => $rule['note'],
					'title' => $title,
				);
			}
		}

		if ( ! $rows ) {
			WP_CLI::success( 'No flagged titles.' );
			return;
		}

		WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'kind', 'note', 'title' ) );
		WP_CLI::log( sprintf( '%d flag(s). Nothing was changed.', $found ) );
	}

	/**
	 * Preview, or with --apply save, shoe sizes parsed from footwear titles.
	 *
	 * ## OPTIONS
	 *
	 * [--apply]
	 * : Create the Size attribute and write pa_size onto the matching products.
	 *
	 * ## EXAMPLES
	 *
	 *     wp bashaer parse-sizes
	 *     wp bashaer parse-sizes --apply
	 *
	 * @when after_wp_load
	 * @param array $args       Positional args.
	 * @param array $assoc_args Flags.
	 */
	public function parse_sizes( $args, $assoc_args ) {
		unset( $args );

		$apply = ! empty( $assoc_args['apply'] );
		$rows  = $this->size_rows();

		if ( ! $rows ) {
			WP_CLI::success( 'No US, UK or EU sizes found in footwear titles.' );
			return;
		}

		WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'sizes', 'title' ) );

		if ( ! $apply ) {
			WP_CLI::log( sprintf( '%d product(s). Dry run only. Re-run with --apply to write pa_size.', count( $rows ) ) );
			return;
		}

		$this->apply_sizes( $rows );
		WP_CLI::success( sprintf( 'Saved pa_size on %d product(s).', count( $rows ) ) );
	}

	/**
	 * Footwear titles that contain a size.
	 *
	 * @return array<int, array{id: int, sizes: string, title: string, labels: string[]}>
	 */
	private function size_rows() {
		if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'bashaer_parse_shoe_size_labels' ) || ! function_exists( 'bashaer_product_is_footwear' ) ) {
			WP_CLI::error( 'WooCommerce and the Bashaer theme need to be active.' );
		}

		$ids  = wc_get_products(
			array(
				'limit'  => -1,
				'status' => array( 'publish', 'draft', 'private' ),
				'return' => 'ids',
			)
		);
		$rows = array();

		foreach ( array_map( 'intval', is_array( $ids ) ? $ids : array() ) as $product_id ) {
			$product = wc_get_product( $product_id );

			if ( ! $product instanceof WC_Product || ! bashaer_product_is_footwear( $product ) ) {
				continue;
			}

			$labels = bashaer_parse_shoe_size_labels( $product->get_name() );

			if ( ! $labels ) {
				continue;
			}

			$rows[] = array(
				'id'     => $product_id,
				'sizes'  => implode( ', ', $labels ),
				'title'  => $product->get_name(),
				'labels' => $labels,
			);
		}

		return $rows;
	}

	/**
	 * Write the previewed sizes onto products.
	 *
	 * @param array<int, array{id: int, labels: string[]}> $rows Preview rows.
	 */
	private function apply_sizes( $rows ) {
		if ( ! function_exists( 'wc_create_attribute' ) ) {
			WP_CLI::error( 'WooCommerce attribute API is not available.' );
		}

		$attribute_id = wc_attribute_taxonomy_id_by_name( 'size' );

		if ( ! $attribute_id ) {
			$created = wc_create_attribute(
				array(
					'name'         => 'Size',
					'slug'         => 'size',
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				)
			);

			if ( is_wp_error( $created ) ) {
				WP_CLI::error( $created->get_error_message() );
			}

			$attribute_id = (int) $created;
			delete_transient( 'wc_attribute_taxonomies' );
		}

		$taxonomy = wc_attribute_taxonomy_name( 'size' );

		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy(
				$taxonomy,
				array( 'product' ),
				array(
					'hierarchical' => false,
					'label'        => 'Size',
					'query_var'    => true,
					'rewrite'      => false,
				)
			);
		}

		foreach ( $rows as $row ) {
			$product = wc_get_product( $row['id'] );

			if ( ! $product instanceof WC_Product ) {
				continue;
			}

			$term_ids = array();

			foreach ( $row['labels'] as $label ) {
				$existing = term_exists( $label, $taxonomy );
				$term_id  = is_array( $existing ) ? (int) $existing['term_id'] : (int) $existing;

				if ( ! $term_id ) {
					$inserted = wp_insert_term( $label, $taxonomy );

					if ( is_wp_error( $inserted ) ) {
						WP_CLI::warning( $inserted->get_error_message() );
						continue;
					}

					$term_id = (int) $inserted['term_id'];
				}

				$term_ids[] = $term_id;
			}

			if ( ! $term_ids ) {
				continue;
			}

			wp_set_object_terms( $row['id'], $term_ids, $taxonomy, false );

			$attributes = $product->get_attributes();
			$attribute  = new WC_Product_Attribute();
			$attribute->set_id( (int) $attribute_id );
			$attribute->set_name( $taxonomy );
			$attribute->set_options( $term_ids );
			$attribute->set_visible( true );
			$attribute->set_variation( false );
			$attributes[ $taxonomy ] = $attribute;
			$product->set_attributes( $attributes );
			$product->save();
		}

		delete_transient( 'bashaer_size_index_v1' );
	}
}

WP_CLI::add_command( 'bashaer', 'Bashaer_Catalog_CLI' );

$bashaer_catalog_cli = new Bashaer_Catalog_CLI();
WP_CLI::add_command( 'bashaer audit-titles', array( $bashaer_catalog_cli, 'audit_titles' ) );
WP_CLI::add_command( 'bashaer parse-sizes', array( $bashaer_catalog_cli, 'parse_sizes' ) );
