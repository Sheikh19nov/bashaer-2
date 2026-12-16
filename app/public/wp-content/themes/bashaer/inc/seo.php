<?php
/**
 * Search fields the templates can fill without a second language site.
 *
 * The store is one English catalogue for Pakistan. hreflang points at that
 * same URL. There is no Urdu catalogue to alternate with.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

$bashaer_fatal_note = WP_CONTENT_DIR . '/bsh-fatal.txt';

if ( is_readable( $bashaer_fatal_note ) ) {
	unlink( $bashaer_fatal_note );
}

/**
 * A product title that is not shared with another listing.
 *
 * Size, then SKU, then the slug's trailing number. The name alone stays when
 * none of those add anything.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_product_title_label( $product ) {
	$name = $product->get_name();
	$size = function_exists( 'bashaer_product_fact' )
		? bashaer_product_fact( $product, array( 'Size', 'Sizes', 'Shoe size' ) )
		: '';

	if ( '' !== $size && false === stripos( $name, $size ) ) {
		return $name . ', ' . $size;
	}

	$sku = $product->get_sku();

	if ( '' !== $sku && false === stripos( $name, $sku ) ) {
		return $name . ', ' . $sku;
	}

	if ( preg_match( '/-(\d+)$/', $product->get_slug(), $match ) && false === strpos( $name, $match[1] ) ) {
		return $name . ' ' . $match[1];
	}

	return $name;
}

/**
 * Keep a meta description inside the length search snippets show.
 *
 * @param string $text Description.
 * @return string
 */
function bashaer_meta_fit( $text ) {
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) );

	if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 155 ) {
		return rtrim( mb_substr( $text, 0, 152 ), " \t,.;" ) . '.';
	}

	if ( strlen( $text ) > 155 ) {
		return rtrim( substr( $text, 0, 152 ), " \t,.;" ) . '.';
	}

	return $text;
}

/**
 * Description used when the stored one is missing or only a few words.
 *
 * @return string
 */
function bashaer_meta_description() {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );

		if ( $product instanceof WC_Product ) {
			return bashaer_meta_fit(
				sprintf(
					/* translators: %s: product name, with size or SKU when needed. */
					__( '%s from Bashaer. An original piece, sold once, with cash on delivery across Pakistan.', 'bashaer' ),
					bashaer_product_title_label( $product )
				)
			);
		}
	}

	if ( function_exists( 'is_product_category' ) && ( is_product_category() || is_product_tag() ) ) {
		$term = get_queried_object();

		if ( $term instanceof WP_Term ) {
			return bashaer_meta_fit(
				sprintf(
					/* translators: %s: category name. */
					__( 'Shop %s at Bashaer in Pakistan. Original branded stock, one of each style, with cash on delivery.', 'bashaer' ),
					$term->name
				)
			);
		}
	}

	if ( is_front_page() ) {
		return __( 'Original branded shoes, bags and furniture from Bashaer. One of each style, with cash on delivery across Pakistan.', 'bashaer' );
	}

	if ( bashaer_is_html_sitemap_request() ) {
		return __( 'Every product category at Bashaer, with the pages that explain shipping, sizes and returns.', 'bashaer' );
	}

	if ( is_singular() ) {
		return bashaer_meta_fit(
			sprintf(
				/* translators: %s: page title. */
				__( '%s. Bashaer sells original branded shoes and home goods, with cash on delivery across Pakistan.', 'bashaer' ),
				get_the_title()
			)
		);
	}

	return '';
}

/**
 * Replace a short stored description. A written one of 70 characters or more stays.
 *
 * @param string $description Current description.
 * @return string
 */
function bashaer_lengthen_meta_description( $description ) {
	if ( ! is_string( $description ) ) {
		return $description;
	}

	$description = trim( $description );
	$length      = function_exists( 'mb_strlen' ) ? mb_strlen( $description ) : strlen( $description );

	if ( $length >= 70 ) {
		return $description;
	}

	$fallback = bashaer_meta_description();

	return '' !== $fallback ? $fallback : $description;
}
add_filter( 'aioseo_description', 'bashaer_lengthen_meta_description' );

/**
 * Print our own description when All in One SEO is not running.
 */
function bashaer_print_meta_description() {
	if ( is_admin() ) {
		return;
	}

	if ( function_exists( 'aioseo' ) && ! bashaer_is_html_sitemap_request() ) {
		return;
	}

	$description = bashaer_meta_description();

	if ( '' === $description ) {
		return;
	}

	echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
}
add_action( 'wp_head', 'bashaer_print_meta_description', 1 );

/**
 * Give duplicate product titles a size, SKU or listing number.
 *
 * @param string $title Current title.
 * @return string
 */
function bashaer_filter_product_title( $title ) {
	if ( ! is_string( $title ) ) {
		return $title;
	}

	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		if ( bashaer_is_html_sitemap_request() ) {
			return __( 'All categories', 'bashaer' ) . ' - ' . get_bloginfo( 'name' );
		}

		return $title;
	}

	$product = wc_get_product( get_queried_object_id() );

	if ( ! $product instanceof WC_Product ) {
		return $title;
	}

	$label = bashaer_product_title_label( $product );

	if ( $label === $product->get_name() || false === strpos( (string) $title, $product->get_name() ) ) {
		return $title;
	}

	return str_replace( $product->get_name(), $label, (string) $title );
}
add_filter( 'aioseo_title', 'bashaer_filter_product_title' );

/**
 * Same title rule when All in One SEO is off.
 *
 * @param array<string, string> $parts Title parts.
 * @return array<string, string>
 */
function bashaer_seo_document_title_parts( $parts ) {
	if ( ! is_array( $parts ) ) {
		return $parts;
	}

	if ( bashaer_is_html_sitemap_request() ) {
		$parts['title'] = __( 'All categories', 'bashaer' );
		return $parts;
	}

	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return $parts;
	}

	$product = wc_get_product( get_queried_object_id() );

	if ( $product instanceof WC_Product ) {
		$parts['title'] = bashaer_product_title_label( $product );
	}

	return $parts;
}
add_filter( 'document_title_parts', 'bashaer_seo_document_title_parts', 20 );

/**
 * One English catalogue. The alternate is this page, not a translation.
 */
function bashaer_hreflang() {
	if ( is_admin() || is_feed() || is_trackback() ) {
		return;
	}

	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return;
	}

	if ( is_search() || is_404() ) {
		return;
	}

	$url = bashaer_public_url();

	echo '<link rel="alternate" hreflang="en" href="' . esc_url( $url ) . '" />' . "\n";
	echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $url ) . '" />' . "\n";
}
add_action( 'wp_head', 'bashaer_hreflang', 2 );

/**
 * Canonical for the category index, which is not a WordPress page.
 *
 * @param string $url Current canonical.
 * @return string
 */
function bashaer_sitemap_canonical( $url ) {
	if ( ! is_string( $url ) ) {
		return $url;
	}

	if ( bashaer_is_html_sitemap_request() ) {
		return home_url( '/site-map/' );
	}

	return $url;
}
add_filter( 'aioseo_canonical_url', 'bashaer_sitemap_canonical' );
add_filter( 'get_canonical_url', 'bashaer_sitemap_canonical' );

/**
 * Keep the noindex wholesale page and the empty Uncategorized term out of the sitemap.
 *
 * The second argument is the sitemap type, such as "general", not the post type.
 *
 * @param int[]  $ids          Excluded IDs.
 * @param string $sitemap_type Sitemap type.
 * @return int[]
 */
function bashaer_sitemap_exclude_posts( $ids, $sitemap_type = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( ! is_array( $ids ) ) {
		return $ids;
	}

	$page = get_page_by_path( 'wholesale' );

	if ( $page instanceof WP_Post ) {
		$ids[] = (int) $page->ID;
	}

	return $ids;
}
add_filter( 'aioseo_sitemap_exclude_posts', 'bashaer_sitemap_exclude_posts', 10, 2 );

/**
 * The second argument is the sitemap type, such as "general", not the taxonomy.
 *
 * @param int[]  $ids          Excluded term IDs.
 * @param string $sitemap_type Sitemap type.
 * @return int[]
 */
function bashaer_sitemap_exclude_terms( $ids, $sitemap_type = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
	if ( ! is_array( $ids ) ) {
		return $ids;
	}

	$term = get_term_by( 'slug', 'uncategorized', 'category' );

	if ( $term instanceof WP_Term ) {
		$ids[] = (int) $term->term_id;
	}

	return $ids;
}
add_filter( 'aioseo_sitemap_exclude_terms', 'bashaer_sitemap_exclude_terms', 10, 2 );

/**
 * Category index at /site-map/.
 */
function bashaer_seo_rewrites() {
	add_rewrite_rule( '^site-map/?$', 'index.php?bashaer_html_sitemap=1', 'top' );
}
add_action( 'init', 'bashaer_seo_rewrites' );

/**
 * @param string[] $vars Query vars.
 * @return string[]
 */
function bashaer_seo_query_var( $vars ) {
	$vars[] = 'bashaer_html_sitemap';
	return $vars;
}
add_filter( 'query_vars', 'bashaer_seo_query_var' );

/**
 * True on /site-map/ even before rewrite rules are saved.
 *
 * @return bool
 */
function bashaer_is_html_sitemap_request() {
	if ( get_query_var( 'bashaer_html_sitemap' ) ) {
		return true;
	}

	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	$path = trim( (string) $path, '/' );
	$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );

	if ( '' !== $home && str_starts_with( $path, $home ) ) {
		$path = trim( substr( $path, strlen( $home ) ), '/' );
	}

	return 'site-map' === $path;
}

/**
 * The URL of this request, not whichever post the homepage loop happens to hold.
 *
 * @return string
 */
function bashaer_public_url() {
	if ( bashaer_is_html_sitemap_request() ) {
		return home_url( '/site-map/' );
	}

	if ( is_front_page() ) {
		return home_url( '/' );
	}

	if ( is_home() ) {
		$posts_page = (int) get_option( 'page_for_posts' );

		if ( $posts_page ) {
			$link = get_permalink( $posts_page );

			if ( is_string( $link ) && '' !== $link ) {
				return $link;
			}
		}

		return home_url( '/' );
	}

	if ( function_exists( 'is_shop' ) && is_shop() && function_exists( 'wc_get_page_permalink' ) ) {
		return wc_get_page_permalink( 'shop' );
	}

	if ( is_singular() ) {
		$link = get_permalink();

		if ( is_string( $link ) && '' !== $link ) {
			return $link;
		}
	}

	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();

		if ( $term instanceof WP_Term ) {
			$link = get_term_link( $term );

			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}

	$paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

	if ( $paged > 1 ) {
		$link = get_pagenum_link( $paged );

		if ( is_string( $link ) && '' !== $link ) {
			return $link;
		}
	}

	return home_url( '/' );
}

/**
 * Render the category index.
 */
function bashaer_render_html_sitemap() {
	if ( ! bashaer_is_html_sitemap_request() ) {
		return;
	}

	global $wp_query;

	$wp_query->is_404     = false;
	$wp_query->is_home    = false;
	$wp_query->is_page    = true;
	status_header( 200 );
	nocache_headers();

	get_header();
	?>
	<main id="primary" class="bsh-section">
		<div class="bsh-container">
			<h1 class="bsh-section-title"><?php esc_html_e( 'All categories', 'bashaer' ); ?></h1>
			<p class="mt-4 max-w-2xl text-base text-ink"><?php esc_html_e( 'Every department in the shop, and the pages that explain how an order works.', 'bashaer' ); ?></p>

			<?php
			$terms = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => true,
					'parent'     => 0,
				)
			);

			if ( ! is_wp_error( $terms ) && $terms ) :
				?>
				<ul class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
					<?php foreach ( $terms as $term ) : ?>
						<li>
							<a class="font-display text-2xl text-ink" href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a>
							<?php
							$children = get_terms(
								array(
									'taxonomy'   => 'product_cat',
									'hide_empty' => true,
									'parent'     => (int) $term->term_id,
								)
							);
							if ( ! is_wp_error( $children ) && $children ) :
								?>
								<ul class="mt-3 space-y-2">
									<?php foreach ( $children as $child ) : ?>
										<li><a href="<?php echo esc_url( get_term_link( $child ) ); ?>"><?php echo esc_html( $child->name ); ?></a></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php
			$pages = get_pages(
				array(
					'sort_column' => 'menu_order,post_title',
					'parent'      => 0,
				)
			);
			$skip  = array( 'cart', 'checkout', 'my-account', 'account', 'wholesale' );
			$pages = array_values(
				array_filter(
					$pages,
					static function ( $page ) use ( $skip ) {
						return ! in_array( $page->post_name, $skip, true );
					}
				)
			);
			?>
			<?php if ( $pages ) : ?>
				<h2 class="mt-14 font-display text-2xl text-ink"><?php esc_html_e( 'Help and the shop', 'bashaer' ); ?></h2>
				<ul class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
					<?php foreach ( $pages as $page ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php echo esc_html( get_the_title( $page ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</main>
	<?php
	get_footer();
	exit;
}
add_action( 'template_redirect', 'bashaer_render_html_sitemap' );

/**
 * Drop the public page cache once after this change. The option stops a repeat.
 *
 * @param string[] $headers Response headers.
 * @return string[]
 */
function bashaer_purge_public_cache_once( $headers ) {
	if ( get_option( 'bashaer_cache_purge_seo_d' ) ) {
		return $headers;
	}

	update_option( 'bashaer_cache_purge_seo_d', '1', false );
	$headers['X-LiteSpeed-Purge'] = '*';

	return $headers;
}
add_filter( 'wp_headers', 'bashaer_purge_public_cache_once', 9999 );
