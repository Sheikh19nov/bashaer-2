<?php
/**
 * Canonical URLs, robots, meta descriptions and sitemap exclusions.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brand tag copy, used only when a tag has no description of its own.
 *
 * @return array<string, string>
 */
function bashaer_brand_tag_descriptions() {
	return array(
		'nike'         => 'Nike sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'puma'         => 'Puma sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'new-balance'  => 'New Balance sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'vans'         => 'Vans sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'zara'         => 'Zara sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'reebok'       => 'Reebok sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'under-armour' => 'Under Armour sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'adidas'       => 'Adidas sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'converse'     => 'Converse sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'asics'        => 'ASICS sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'fila'         => 'Fila sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'skechers'     => 'Skechers sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'lacoste'      => 'Lacoste sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'timberland'   => 'Timberland sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'jordan'       => 'Jordan sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
		'kappa'        => 'Kappa sneakers at bashaer.pk. Original branded pairs, one of each size, with cash on delivery across Pakistan.',
	);
}

/**
 * Fill empty brand tag descriptions once those tags exist.
 */
function bashaer_seed_brand_descriptions() {
	if ( '1' === get_option( 'bashaer_brand_descriptions_v1' ) || ! taxonomy_exists( 'product_tag' ) ) {
		return;
	}

	$found = false;

	foreach ( bashaer_brand_tag_descriptions() as $slug => $copy ) {
		$term = get_term_by( 'slug', $slug, 'product_tag' );

		if ( ! $term instanceof WP_Term ) {
			continue;
		}

		$found = true;

		if ( '' !== trim( wp_strip_all_tags( $term->description ) ) ) {
			continue;
		}

		wp_update_term(
			$term->term_id,
			'product_tag',
			array( 'description' => $copy )
		);
	}

	if ( $found ) {
		update_option( 'bashaer_brand_descriptions_v1', '1', false );
	}
}
add_action( 'init', 'bashaer_seed_brand_descriptions' );

/**
 * Product tag with fewer than three products, excluding real brands.
 *
 * @return bool
 */
function bashaer_is_thin_product_tag() {
	if ( ! function_exists( 'is_product_tag' ) || ! is_product_tag() ) {
		return false;
	}

	$term = get_queried_object();

	if ( ! $term instanceof WP_Term ) {
		return false;
	}

	$brands = function_exists( 'bashaer_brand_tag_slugs' ) ? bashaer_brand_tag_slugs() : array_keys( bashaer_brand_tag_descriptions() );

	if ( in_array( $term->slug, $brands, true ) ) {
		return false;
	}

	return (int) $term->count < 3;
}

/**
 * Paths and query strings that must not be offered to search engines.
 *
 * @param string $url Absolute or root-relative URL.
 * @return bool
 */
function bashaer_url_is_junk( $url ) {
	$parts = wp_parse_url( (string) $url );
	$path  = isset( $parts['path'] ) ? trim( (string) $parts['path'], '/' ) : '';
	$query = isset( $parts['query'] ) ? (string) $parts['query'] : '';

	if ( '' !== $query && str_contains( $query, 'elementor_library=' ) ) {
		return true;
	}

	$exact = array(
		'form',
		'form/simple-contact-form',
		'form/newsletter-form',
		'category/uncategorized',
		'wholesale',
	);

	if ( in_array( $path, $exact, true ) ) {
		return true;
	}

	return str_starts_with( $path, 'author/' ) || 'author' === $path;
}

/**
 * Whether this front-end request is one of the junk URLs.
 *
 * @return bool
 */
function bashaer_request_is_junk() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';

	return bashaer_url_is_junk( $uri );
}

/**
 * Robots directives for 404s, thin tags and junk URLs.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function bashaer_robots( $robots ) {
	if ( ! is_array( $robots ) ) {
		$robots = array();
	}

	if ( is_404() || bashaer_is_thin_product_tag() || bashaer_request_is_junk() || is_author() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'] );
	}

	return $robots;
}
add_filter( 'wp_robots', 'bashaer_robots', 99 );

/**
 * Fallback description for a product or product taxonomy with none set.
 *
 * @return string Empty when this request should not receive one.
 */
function bashaer_fallback_meta_description() {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );

		if ( ! $product instanceof WC_Product ) {
			return '';
		}

		return sprintf(
			/* translators: %s: product name. */
			__( '%s — original branded sneakers at bashaer.pk. COD nationwide.', 'bashaer' ),
			$product->get_name()
		);
	}

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$term = get_queried_object();

		if ( ! $term instanceof WP_Term ) {
			return '';
		}

		$manual = trim( wp_strip_all_tags( $term->description ) );

		if ( '' !== $manual ) {
			return $manual;
		}

		return sprintf(
			/* translators: 1: category or tag name, 2: number of products. */
			__( '%1$s — %2$s pairs of original branded sneakers at bashaer.pk. COD nationwide.', 'bashaer' ),
			$term->name,
			number_format_i18n( max( 0, (int) $term->count ) )
		);
	}

	return '';
}

/**
 * Hand the fallback to SEO plugins when they ask and have nothing of their own.
 *
 * @param string $description Description the plugin was about to print.
 * @return string
 */
function bashaer_filter_meta_description( $description ) {
	if ( is_string( $description ) && '' !== trim( $description ) ) {
		return $description;
	}

	$fallback = bashaer_fallback_meta_description();

	return '' !== $fallback ? $fallback : $description;
}
add_filter( 'surerank_meta_description', 'bashaer_filter_meta_description' );
add_filter( 'surerank_description', 'bashaer_filter_meta_description' );
add_filter( 'wpseo_metadesc', 'bashaer_filter_meta_description' );
add_filter( 'rank_math/frontend/description', 'bashaer_filter_meta_description' );

/**
 * Self URL for a paginated archive.
 *
 * @param string $url Canonical the SEO plugin was about to print.
 * @return string
 */
function bashaer_paged_canonical( $url ) {
	if ( ! is_paged() ) {
		return $url;
	}

	$paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

	if ( $paged < 2 ) {
		return $url;
	}

	$self = get_pagenum_link( $paged );

	return is_string( $self ) && '' !== $self ? $self : $url;
}
add_filter( 'surerank_canonical', 'bashaer_paged_canonical', 99 );
add_filter( 'surerank_canonical_url', 'bashaer_paged_canonical', 99 );
add_filter( 'wpseo_canonical', 'bashaer_paged_canonical', 99 );
add_filter( 'rank_math/frontend/canonical', 'bashaer_paged_canonical', 99 );
add_filter( 'get_canonical_url', 'bashaer_paged_canonical', 99 );
add_filter( 'aioseo_canonical_url', 'bashaer_paged_canonical', 99 );

/**
 * Adjust the finished HTML for canonicals, descriptions, robots and sitemaps.
 */
function bashaer_start_html_adjustments() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	$uri    = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$adjust = is_404()
		|| is_paged()
		|| is_author()
		|| bashaer_request_is_junk()
		|| ( function_exists( 'is_product' ) && ( is_product() || is_product_taxonomy() ) )
		|| str_contains( $uri, 'sitemap' );

	if ( ! $adjust ) {
		return;
	}

	ob_start( 'bashaer_adjust_html' );
}
add_action( 'template_redirect', 'bashaer_start_html_adjustments', 0 );

/**
 * Rewrite canonical, robots, description and sitemap XML.
 *
 * @param string $html Full response.
 * @return string
 */
function bashaer_adjust_html( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}

	if ( str_contains( $html, '<urlset' ) || str_contains( $html, '<sitemapindex' ) ) {
		return bashaer_filter_sitemap_xml( $html );
	}

	if ( is_paged() ) {
		$html = bashaer_replace_canonical( $html );
	}

	$robots = is_404() || bashaer_is_thin_product_tag() || bashaer_request_is_junk() || is_author();

	if ( $robots ) {
		$html = bashaer_force_noindex( $html );
	}

	$description = bashaer_fallback_meta_description();

	if ( '' !== $description ) {
		$html = bashaer_insert_meta_description( $html, $description );
	}

	return $html;
}

/**
 * Point the canonical link at this paginated URL.
 *
 * @param string $html Document HTML.
 * @return string
 */
function bashaer_replace_canonical( $html ) {
	$paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

	if ( $paged < 2 ) {
		return $html;
	}

	$link    = '<link rel="canonical" href="' . esc_url( get_pagenum_link( $paged ) ) . '" />';
	$count   = 0;
	$updated = preg_replace( '#<link\s+[^>]*rel=["\']canonical["\'][^>]*>#i', $link, $html, 1, $count );

	if ( ! is_string( $updated ) ) {
		return $html;
	}

	if ( $count > 0 ) {
		return $updated;
	}

	$inserted = preg_replace( '/<head[^>]*>/i', '$0' . "\n" . $link, $updated, 1 );

	return is_string( $inserted ) ? $inserted : $updated;
}

/**
 * Replace or insert a noindex robots meta tag.
 *
 * @param string $html Document HTML.
 * @return string
 */
function bashaer_force_noindex( $html ) {
	$tag   = '<meta name="robots" content="noindex, follow" />';
	$count = 0;
	$updated = preg_replace( '#<meta\s+[^>]*name=["\']robots["\'][^>]*>#i', $tag, $html, 1, $count );

	if ( ! is_string( $updated ) ) {
		return $html;
	}

	if ( $count > 0 ) {
		return $updated;
	}

	$inserted = preg_replace( '/<head[^>]*>/i', '$0' . "\n" . $tag, $updated, 1 );

	return is_string( $inserted ) ? $inserted : $updated;
}

/**
 * Print a description only when the page does not already have a non-empty one.
 *
 * @param string $html        Document HTML.
 * @param string $description Plain-text description.
 * @return string
 */
function bashaer_insert_meta_description( $html, $description ) {
	if ( preg_match( '/<meta\s+[^>]*name=["\']description["\'][^>]*content=["\']\s*[^"\']+[^>]*>/i', $html ) ) {
		return $html;
	}

	if ( preg_match( '/<meta\s+[^>]*content=["\']\s*[^"\']+[^>]*name=["\']description["\']/i', $html ) ) {
		return $html;
	}

	$tag     = '<meta name="description" content="' . esc_attr( $description ) . '" />';
	$count   = 0;
	$updated = preg_replace( '/<meta\s+[^>]*name=["\']description["\'][^>]*>/i', $tag, $html, 1, $count );

	if ( is_string( $updated ) && $count > 0 ) {
		return $updated;
	}

	$inserted = preg_replace( '/<head[^>]*>/i', '$0' . "\n" . $tag, $html, 1 );

	return is_string( $inserted ) ? $inserted : $html;
}

/**
 * Drop junk URLs from an XML sitemap body.
 *
 * @param string $xml Sitemap XML.
 * @return string
 */
function bashaer_filter_sitemap_xml( $xml ) {
	if ( str_contains( $xml, '<sitemapindex' ) ) {
		$index = preg_replace(
			'#<sitemap>\s*<loc>[^<]*(elementor_library|sureforms_form)[^<]*</loc>.*?</sitemap>#s',
			'',
			$xml
		);

		return is_string( $index ) ? $index : $xml;
	}

	$filtered = preg_replace_callback(
		'#<url>\s*.*?</url>#s',
		static function ( $matches ) {
			$block = isset( $matches[0] ) ? (string) $matches[0] : '';

			if ( preg_match( '#<loc>\s*(.*?)\s*</loc>#s', $block, $loc ) ) {
				$raw = html_entity_decode( $loc[1], ENT_QUOTES );
				$raw = preg_replace( '/<!\[CDATA\[(.*)]]>/s', '$1', $raw );

				if ( is_string( $raw ) && bashaer_url_is_junk( trim( $raw ) ) ) {
					return '';
				}
			}

			return $block;
		},
		$xml
	);

	return is_string( $filtered ) ? $filtered : $xml;
}

/**
 * Keep Elementor kits and SureForms out of core and SureRank sitemaps.
 *
 * @param array $post_types Post types.
 * @return array
 */
function bashaer_sitemap_post_types( $post_types ) {
	if ( ! is_array( $post_types ) ) {
		return $post_types;
	}

	$drop = array( 'elementor_library', 'sureforms_form' );

	if ( array_is_list( $post_types ) ) {
		return array_values( array_diff( $post_types, $drop ) );
	}

	foreach ( $drop as $name ) {
		unset( $post_types[ $name ] );
	}

	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'bashaer_sitemap_post_types' );
add_filter( 'surerank_sitemap_post_types', 'bashaer_sitemap_post_types' );

/**
 * Authors have no archive worth crawling.
 *
 * @param WP_Sitemaps_Provider|false $provider Provider instance.
 * @param string                     $name     Provider name.
 * @return WP_Sitemaps_Provider|false
 */
function bashaer_sitemap_providers( $provider, $name ) {
	if ( 'users' === $name ) {
		return false;
	}

	return $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'bashaer_sitemap_providers', 10, 2 );

/**
 * Page IDs for slugs that should leave the core page sitemap.
 *
 * @return int[]
 */
function bashaer_excluded_page_ids() {
	$ids   = array();
	$slugs = array( 'wholesale', 'form' );

	foreach ( $slugs as $slug ) {
		$page = get_page_by_path( $slug );

		if ( $page instanceof WP_Post ) {
			$ids[] = (int) $page->ID;
		}
	}

	return $ids;
}

/**
 * Exclude junk pages from the core page sitemap.
 *
 * @param array  $args      Query args.
 * @param string $post_type Post type.
 * @return array
 */
function bashaer_sitemap_posts_args( $args, $post_type ) {
	if ( 'page' !== $post_type || ! is_array( $args ) ) {
		return $args;
	}

	$ids = bashaer_excluded_page_ids();

	if ( $ids ) {
		$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), $ids );
	}

	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'bashaer_sitemap_posts_args', 10, 2 );

/**
 * Drop Uncategorized from the core category sitemap.
 *
 * @param array  $args     Query args.
 * @param string $taxonomy Taxonomy name.
 * @return array
 */
function bashaer_sitemap_taxonomy_args( $args, $taxonomy ) {
	if ( 'category' !== $taxonomy || ! is_array( $args ) ) {
		return $args;
	}

	$term = get_term_by( 'slug', 'uncategorized', 'category' );

	if ( $term instanceof WP_Term ) {
		$args['exclude'] = array_merge( (array) ( $args['exclude'] ?? array() ), array( (int) $term->term_id ) );
	}

	return $args;
}
add_filter( 'wp_sitemaps_taxonomies_query_args', 'bashaer_sitemap_taxonomy_args', 10, 2 );

/**
 * Store identity for search engines: name, phone, email and Tariq Road address.
 */
function bashaer_organization_schema() {
	if ( is_admin() ) {
		return;
	}

	$phone = function_exists( 'bashaer_phone_tel' ) ? bashaer_phone_tel() : '';
	$email = function_exists( 'bashaer_store_email' ) ? bashaer_store_email() : '';
	$data  = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Store',
		'name'     => 'Bashaer',
		'url'      => home_url( '/' ),
		'address'  => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'Tariq Road',
			'addressLocality' => 'Karachi',
			'addressRegion'   => 'Sindh',
			'addressCountry'  => 'PK',
		),
	);

	if ( '' !== $phone ) {
		$data['telephone'] = $phone;
	}

	if ( '' !== $email ) {
		$data['email'] = $email;
	}

	if ( function_exists( 'bashaer_social_links' ) ) {
		$same = array();

		foreach ( bashaer_social_links() as $link ) {
			if ( is_array( $link ) && ! empty( $link['url'] ) ) {
				$same[] = (string) $link['url'];
			}
		}

		if ( $same ) {
			$data['sameAs'] = $same;
		}
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_footer', 'bashaer_organization_schema', 5 );
