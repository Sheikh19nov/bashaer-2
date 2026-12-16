<?php
/**
 * Single product markup: gallery, pills, Buy it now, quick view chrome.
 *
 * Server-side rules (when the button may render, the checkout redirect, the
 * quick view HTML, the discount figure) live in the bashaer-functionality plugin.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Buy it now button on the single product add-to-cart form.
 *
 * Gated on is_product() so the same form rendered inside a quick view, or an
 * archive AJAX add, never grows a checkout shortcut.
 */
function bashaer_buy_now_button() {
	if ( ! function_exists( 'bashaer_product_supports_buy_now' ) || ! is_product() ) {
		return;
	}

	global $product;

	if ( ! bashaer_product_supports_buy_now( $product ) ) {
		return;
	}

	get_template_part( 'template-parts/buy-now-button' );
}
add_action( 'woocommerce_after_add_to_cart_button', 'bashaer_buy_now_button' );

/*
 * Sale flash sits after the gallery in the DOM so the image defines the
 * media box; CSS then pins the badge to that box's top left.
 */
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
add_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 25 );

/**
 * Breadcrumb after the gallery, before the title. Archives keep the default spot.
 */
function bashaer_relocate_product_breadcrumb() {
	if ( ! is_product() ) {
		return;
	}

	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
	add_action( 'woocommerce_single_product_summary', 'woocommerce_breadcrumb', 3 );
}
add_action( 'wp', 'bashaer_relocate_product_breadcrumb' );

/**
 * Discount percentage as text beside the price.
 */
function bashaer_price_discount_text() {
	if ( ! function_exists( 'bashaer_sale_discount' ) ) {
		return;
	}

	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$discount = bashaer_sale_discount( $product );

	if ( $discount['percent'] < 1 ) {
		return;
	}

	$label = $discount['up_to']
		? sprintf(
			/* translators: %s: discount as a whole number, e.g. 30. */
			__( 'Up to -%s%%', 'bashaer' ),
			number_format_i18n( $discount['percent'] )
		)
		: sprintf(
			/* translators: %s: discount as a whole number, e.g. 30. */
			__( '-%s%%', 'bashaer' ),
			number_format_i18n( $discount['percent'] )
		);

	printf( '<span class="bsh-price-off">%s</span>', esc_html( $label ) );
}
add_action( 'woocommerce_single_product_summary', 'bashaer_price_discount_text', 11 );

/**
 * Shipping amount for the product delivery line.
 *
 * Reads the zone for the store's base country. Free shipping wins when it is
 * unconditional or the product price alone reaches its minimum order. Otherwise
 * the first enabled flat rate whose cost is a plain number, plus the cost for
 * the product's shipping class (or the "no class" cost).
 * The 250 fallback is only for a shop with neither; change it if that rate changes.
 *
 * @param WC_Product|null $product Product on the page.
 * @return string Price HTML, or a translated "Free".
 */
function bashaer_product_shipping_amount_html( $product = null ) {
	$fallback = defined( 'BASHAER_FLAT_RATE_FALLBACK' ) ? (float) BASHAER_FLAT_RATE_FALLBACK : 250;

	if ( ! class_exists( 'WC_Shipping_Zones' ) || ! function_exists( 'wc_get_base_location' ) ) {
		return wc_price( $fallback );
	}

	$location = wc_get_base_location();
	$zone     = WC_Shipping_Zones::get_zone_matching_package(
		array(
			'destination' => array(
				'country'  => isset( $location['country'] ) ? (string) $location['country'] : 'PK',
				'state'    => isset( $location['state'] ) ? (string) $location['state'] : '',
				'postcode' => '',
			),
		)
	);

	if ( ! $zone instanceof WC_Shipping_Zone ) {
		return wc_price( $fallback );
	}

	$flat  = null;
	$free  = false;
	$price = $product instanceof WC_Product ? (float) wc_get_price_to_display( $product ) : 0.0;

	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' === $method->id ) {
			$requires = (string) $method->get_option( 'requires' );
			$minimum  = (float) $method->get_option( 'min_amount' );

			if ( '' === $requires || ( in_array( $requires, array( 'min_amount', 'either' ), true ) && $minimum > 0 && $price >= $minimum ) ) {
				$free = true;
			}
		}

		if ( 'flat_rate' !== $method->id || null !== $flat ) {
			continue;
		}

		$cost = trim( (string) $method->get_option( 'cost' ) );

		if ( ! is_numeric( $cost ) ) {
			continue;
		}

		$class_id   = $product instanceof WC_Product ? (int) $product->get_shipping_class_id() : 0;
		$class_cost = trim( (string) $method->get_option( $class_id > 0 ? 'class_cost_' . $class_id : 'no_class_cost' ) );
		$flat       = (float) $cost + ( is_numeric( $class_cost ) ? (float) $class_cost : 0.0 );
	}

	if ( $free ) {
		return esc_html__( 'Free', 'bashaer' );
	}

	if ( null !== $flat ) {
		return wc_price( $flat );
	}

	return wc_price( $fallback );
}

/**
 * Delivery cost and estimate under the price, above the short description.
 */
function bashaer_product_delivery_line() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	global $product;

	if ( ! $product instanceof WC_Product || ! $product->needs_shipping() ) {
		return;
	}

	printf(
		'<p class="bsh-delivery">%s</p>',
		sprintf(
			/* translators: %s: formatted shipping cost, or "Free". */
			esc_html__( 'Delivery: %s. 2–3 business days in Rawalpindi & Islamabad, 3–5 business days nationwide. Cash on delivery available.', 'bashaer' ),
			wp_kses_post( bashaer_product_shipping_amount_html( $product ) )
		)
	);
}
add_action( 'woocommerce_single_product_summary', 'bashaer_product_delivery_line', 12 );

/**
 * A labelled fact from attributes, then from the short description.
 *
 * @param WC_Product $product Product.
 * @param string[]   $labels  Attribute labels or short-description prefixes.
 * @return string
 */
function bashaer_product_fact( $product, $labels ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	foreach ( $product->get_attributes() as $key => $attribute ) {
		if ( $attribute instanceof WC_Product_Attribute ) {
			$name  = $attribute->is_taxonomy() ? wc_attribute_label( $attribute->get_name() ) : $attribute->get_name();
			$value = $product->get_attribute( $attribute->get_name() );
		} elseif ( is_string( $attribute ) ) {
			// Variations return slug => value, not attribute objects.
			$name  = wc_attribute_label( (string) $key );
			$value = $attribute;
		} else {
			continue;
		}

		foreach ( $labels as $label ) {
			if ( 0 === strcasecmp( $name, $label ) && '' !== $value ) {
				return $value;
			}
		}
	}

	$text = trim( preg_replace( "/\r\n?/", "\n", wp_strip_all_tags( $product->get_short_description() ) ) );

	foreach ( $labels as $label ) {
		$pattern = '/^' . preg_quote( $label, '/' ) . '\s*:\s*(.+)$/mi';

		if ( preg_match( $pattern, $text, $matches ) ) {
			return trim( $matches[1] );
		}
	}

	return '';
}

/**
 * Size and condition, pulled out of the short description and attributes.
 */
function bashaer_product_size_badge() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$size      = bashaer_product_fact( $product, array( 'Size', 'Sizes', 'Shoe size' ) );
	$condition = bashaer_product_fact( $product, array( 'Condition' ) );

	if ( '' === $size && '' === $condition ) {
		return;
	}

	$parts = array();

	if ( '' !== $size ) {
		$parts[] = sprintf(
			/* translators: %s: size, e.g. US 7.5 / EU 40.5. */
			__( 'Size: %s', 'bashaer' ),
			$size
		);
	}

	if ( '' !== $condition ) {
		$parts[] = $condition;
	}

	echo '<p class="bsh-size-badge">';
	echo esc_html( implode( ', ', $parts ) );
	echo ' <a href="' . esc_url( home_url( '/size-guide/' ) ) . '">' . esc_html__( 'Size guide', 'bashaer' ) . '</a>';
	echo '</p>';
}
add_action( 'woocommerce_single_product_summary', 'bashaer_product_size_badge', 13 );

/**
 * Whether this product belongs to the shoes catalogue.
 *
 * A pair is usually filed only under a child such as sneakers, so the check
 * walks up to shoes or sandals.
 *
 * @param WC_Product $product Product.
 * @return bool
 */
function bashaer_product_is_footwear( $product ) {
	if ( ! $product instanceof WC_Product || ! taxonomy_exists( 'product_cat' ) ) {
		return false;
	}

	$id    = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
	$slugs = array( 'shoes', 'sandals' );
	$found = has_term( $slugs, 'product_cat', $id );

	if ( ! $found ) {
		$terms = get_the_terms( $id, 'product_cat' );

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( ! $term instanceof WP_Term ) {
					continue;
				}

				foreach ( get_ancestors( $term->term_id, 'product_cat' ) as $ancestor_id ) {
					$ancestor = get_term( (int) $ancestor_id, 'product_cat' );

					if ( $ancestor instanceof WP_Term && in_array( $ancestor->slug, $slugs, true ) ) {
						$found = true;
						break 2;
					}
				}
			}
		}
	}

	return (bool) apply_filters( 'bashaer/product_is_footwear', $found, $product );
}

/**
 * US, UK and EU figures in a title or attribute, such as "US 7.5/8".
 *
 * @param string $text Source text.
 * @return string[]
 */
function bashaer_parse_shoe_size_labels( $text ) {
	$text = trim( (string) preg_replace( '/\s+/', ' ', (string) $text ) );

	if ( '' === $text ) {
		return array();
	}

	$labels = array();

	if ( preg_match_all( '/\b(US|UK|EU)\s*(\d{1,2}(?:\.\d)?)(?:\s*\/\s*(\d{1,2}(?:\.\d)?))?/i', $text, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$number = $match[2];

			if ( isset( $match[3] ) && '' !== $match[3] ) {
				$number .= '/' . $match[3];
			}

			$labels[] = strtoupper( $match[1] ) . ' ' . $number;
		}
	}

	return array_values( array_unique( $labels ) );
}

/**
 * Shoe-size labels for a card, or an empty list when this product has none.
 *
 * Reads the Size attribute first, then a US, UK or EU figure in the title.
 * Bedding and bags also carry a Size attribute, in inches and feet, so only
 * footwear products get a badge.
 *
 * @param WC_Product $product Product.
 * @return string[]
 */
function bashaer_product_card_sizes( $product ) {
	if ( ! $product instanceof WC_Product || ! bashaer_product_is_footwear( $product ) ) {
		return array();
	}

	$labels = bashaer_parse_shoe_size_labels( bashaer_product_fact( $product, array( 'Size', 'Sizes', 'Shoe size' ) ) );

	if ( taxonomy_exists( 'pa_size' ) ) {
		$terms = get_the_terms( $product->get_id(), 'pa_size' );

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( $term instanceof WP_Term ) {
					$labels = array_merge( $labels, bashaer_parse_shoe_size_labels( $term->name ) );
				}
			}
		}
	}

	$labels = array_merge( $labels, bashaer_parse_shoe_size_labels( $product->get_name() ) );

	return array_values( array_unique( $labels ) );
}

/**
 * Size badges above the product title.
 *
 * @param WC_Product $product Product.
 */
function bashaer_product_card_size_badge( $product ) {
	$labels   = bashaer_product_card_sizes( $product );
	$sold_out = $product instanceof WC_Product && ! $product->is_in_stock();

	if ( ! $labels && ! $sold_out ) {
		return;
	}

	echo '<span class="bsh-size-chips">';

	if ( $sold_out ) {
		echo '<span class="bsh-size-chip bsh-size-chip-sold">' . esc_html__( 'Sold out', 'bashaer' ) . '</span>';
	}

	foreach ( $labels as $label ) {
		echo '<span class="bsh-size-chip">';
		echo '<span class="screen-reader-text">' . esc_html__( 'Size', 'bashaer' ) . ' </span>';
		echo esc_html( $label );
		echo '</span>';
	}

	echo '</span>';
}

/**
 * One pair left, in place of a quantity stepper.
 */
function bashaer_product_only_one() {
	global $product;

	if ( ! $product instanceof WC_Product || ! $product->managing_stock() ) {
		return;
	}

	if ( 1 !== (int) $product->get_stock_quantity() ) {
		return;
	}

	echo '<p class="bsh-only-one">' . esc_html__( 'Only 1 pair left', 'bashaer' ) . '</p>';
}
add_action( 'woocommerce_before_add_to_cart_button', 'bashaer_product_only_one' );

/**
 * Delivery, COD and exchange under Buy it now, plus WhatsApp.
 */
function bashaer_product_reassure() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	if ( function_exists( 'bashaer_whatsapp_url' ) ) {
		echo '<a class="bsh-btn-ghost bsh-order-wa" href="' . esc_url( bashaer_whatsapp_url() ) . '" target="_blank" rel="noopener noreferrer">';
		bashaer_icon( 'whatsapp', 'h-5 w-5' );
		echo esc_html__( 'Order on WhatsApp', 'bashaer' );
		echo '</a>';
	}

	$bashaer_points = array(
		'truck'    => __( '2–3 business days in Rawalpindi and Islamabad, 3–5 business days nationwide.', 'bashaer' ),
		'cash'     => __( 'Cash on delivery. Pay the rider when it arrives.', 'bashaer' ),
		'exchange' => __( 'Swap an unworn pair within 7 days.', 'bashaer' ),
	);

	echo '<ul class="bsh-reassure">';

	foreach ( $bashaer_points as $bashaer_icon => $bashaer_text ) {
		echo '<li><span class="bsh-reassure-icon">' . bashaer_get_icon( $bashaer_icon, 'h-[18px] w-[18px]' ) . '</span><span>' . esc_html( $bashaer_text ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in bashaer_get_icon().
	}

	echo '</ul>';
}
add_action( 'woocommerce_after_add_to_cart_button', 'bashaer_product_reassure', 20 );

/**
 * Add to cart bar pinned to the bottom of a phone once the buy box scrolls away.
 *
 * Its button presses the form's own add to cart button, so variations,
 * validation and the AJAX cart behave exactly as they do in the form.
 */
function bashaer_sticky_add_to_cart() {
	global $product;

	if ( ! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}

	$bashaer_price = $product->get_price_html();
	?>
	<div class="bsh-sticky-atc lg:hidden" data-bsh-sticky-atc hidden inert aria-hidden="true">
		<span class="bsh-sticky-atc-thumb" aria-hidden="true">
			<?php echo $product->get_image( 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes the attributes. ?>
		</span>
		<span class="bsh-sticky-atc-info">
			<span class="bsh-sticky-atc-name"><?php echo esc_html( $product->get_name() ); ?></span>
			<?php if ( $bashaer_price ) : ?>
				<span class="bsh-sticky-atc-price"><?php echo wp_kses_post( $bashaer_price ); ?></span>
			<?php endif; ?>
		</span>
		<button type="button" class="bsh-btn" data-bsh-sticky-atc-btn>
			<?php bashaer_icon( 'cart', 'h-4 w-4' ); ?>
			<?php echo esc_html( $product->single_add_to_cart_text() ); ?>
		</button>
	</div>
	<?php
}
add_action( 'woocommerce_after_single_product', 'bashaer_sticky_add_to_cart' );

/**
 * Open the short-description clamp wrapper.
 */
function bashaer_excerpt_open() {
	global $post;

	if ( ! $post instanceof WP_Post || '' === trim( (string) $post->post_excerpt ) ) {
		return;
	}

	echo '<div class="bsh-excerpt" data-bsh-excerpt>';
}
add_action( 'woocommerce_single_product_summary', 'bashaer_excerpt_open', 19 );

/**
 * Close the short-description clamp wrapper and print the read-more control.
 */
function bashaer_excerpt_close() {
	global $post;

	if ( ! $post instanceof WP_Post || '' === trim( (string) $post->post_excerpt ) ) {
		return;
	}

	echo '<button type="button" class="bsh-excerpt-more" data-bsh-excerpt-more hidden>';
	esc_html_e( 'Read more', 'bashaer' );
	echo '</button></div>';
}
add_action( 'woocommerce_single_product_summary', 'bashaer_excerpt_close', 21 );

/**
 * Minus control before the quantity field.
 */
function bashaer_quantity_minus() {
	echo '<button type="button" class="bsh-qty-btn" data-bsh-qty="dec" aria-label="' . esc_attr__( 'Decrease quantity', 'bashaer' ) . '">&minus;</button>';
}
add_action( 'woocommerce_before_quantity_input_field', 'bashaer_quantity_minus' );

/**
 * Plus control after the quantity field.
 */
function bashaer_quantity_plus() {
	echo '<button type="button" class="bsh-qty-btn" data-bsh-qty="inc" aria-label="' . esc_attr__( 'Increase quantity', 'bashaer' ) . '">+</button>';
}
add_action( 'woocommerce_after_quantity_input_field', 'bashaer_quantity_plus' );

/**
 * Heart control. Saved pairs stay in localStorage so the cached page stays anonymous.
 *
 * @param WC_Product|null $product Product.
 */
function bashaer_wishlist_button( $product = null ) {
	if ( ! $product instanceof WC_Product ) {
		$product = $GLOBALS['product'] ?? null;
	}

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	printf(
		'<button type="button" class="bsh-wish" data-bsh-wish data-product-id="%1$s" aria-pressed="false" aria-label="%4$s"><span class="bsh-wish-icon" aria-hidden="true">%2$s</span><span class="bsh-wish-label">%3$s</span></button>',
		esc_attr( (string) $product->get_id() ),
		bashaer_get_icon( 'heart', 'h-5 w-5' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in bashaer_get_icon().
		esc_html__( 'Save', 'bashaer' ),
		/* translators: %s: product name. */
		esc_attr( sprintf( __( 'Save %s', 'bashaer' ), $product->get_name() ) )
	);
}
add_action( 'woocommerce_after_add_to_cart_button', 'bashaer_wishlist_button', 15 );

/**
 * Email capture in place of Add to cart when the pair is sold out.
 */
function bashaer_notify_form() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	global $product;

	if ( ! $product instanceof WC_Product || $product->is_in_stock() ) {
		return;
	}
	?>
	<form
		class="bsh-notify"
		data-bsh-notify
		data-nonce-url="<?php echo esc_url( rest_url( 'bashaer/v1/notify-nonce' ) ); ?>"
		data-submit-url="<?php echo esc_url( rest_url( 'bashaer/v1/notify' ) ); ?>"
		data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>"
	>
		<p class="bsh-notify-title"><?php esc_html_e( 'Sold out. Get an email when this pair is back.', 'bashaer' ); ?></p>
		<label class="screen-reader-text" for="bsh-notify-email"><?php esc_html_e( 'Email', 'bashaer' ); ?></label>
		<input class="bsh-input" id="bsh-notify-email" type="email" name="email" required autocomplete="email" placeholder="<?php esc_attr_e( 'Email address', 'bashaer' ); ?>">
		<button class="bsh-btn" type="submit"><?php esc_html_e( 'Notify me', 'bashaer' ); ?></button>
		<p class="bsh-notify-status" role="status" data-bsh-notify-status></p>
	</form>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'bashaer_notify_form', 31 );

/**
 * Whether stored alt text is empty or just a camera filename.
 *
 * @param string $alt            Current alt.
 * @param int    $attachment_id  Attachment ID.
 * @return bool
 */
function bashaer_alt_needs_replacement( $alt, $attachment_id ) {
	$alt = trim( $alt );

	if ( '' === $alt ) {
		return true;
	}

	if ( preg_match( '/^hob[\s_-]?\d+/i', $alt ) ) {
		return true;
	}

	if ( preg_match( '/\.(jpe?g|png|webp|gif)$/i', $alt ) ) {
		return true;
	}

	$file = get_attached_file( $attachment_id );

	if ( ! $file ) {
		return false;
	}

	$base = pathinfo( $file, PATHINFO_FILENAME );

	return 0 === strcasecmp( $alt, $base ) || 0 === strcasecmp( $alt, wp_basename( $file ) );
}

/**
 * Alt text from the product title, brand and colour.
 *
 * @param int        $attachment_id Attachment ID.
 * @param WC_Product $product       Product, when known.
 * @param string     $current       Alt already chosen.
 * @return string
 */
function bashaer_descriptive_alt( $attachment_id, $product, $current ) {
	if ( ! bashaer_alt_needs_replacement( $current, $attachment_id ) ) {
		return $current;
	}

	if ( ! $product instanceof WC_Product ) {
		$parent = (int) wp_get_post_parent_id( $attachment_id );
		$loaded = $parent && function_exists( 'wc_get_product' ) ? wc_get_product( $parent ) : null;
		$product = $loaded instanceof WC_Product ? $loaded : null;
	}

	if ( ! $product instanceof WC_Product ) {
		return $current;
	}

	$parts = array( $product->get_name() );
	$brand = function_exists( 'bashaer_product_brand_name' ) ? bashaer_product_brand_name( $product ) : '';
	$color = bashaer_product_fact( $product, array( 'Color', 'Colour' ) );

	if ( '' !== $brand && false === stripos( $product->get_name(), $brand ) ) {
		$parts[] = $brand;
	}

	if ( '' !== $color ) {
		$parts[] = $color;
	}

	return implode( ', ', $parts );
}

/**
 * Fill empty or filename alt text on product images.
 *
 * @param array        $attr       Image attributes.
 * @param WP_Post      $attachment Attachment post.
 * @return array
 */
function bashaer_attachment_alt( $attr, $attachment ) {
	if ( ! $attachment instanceof WP_Post ) {
		return $attr;
	}

	$current = isset( $attr['alt'] ) ? (string) $attr['alt'] : '';
	$attr['alt'] = bashaer_descriptive_alt( $attachment->ID, null, $current );

	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'bashaer_attachment_alt', 20, 2 );

/**
 * Show the size on the cart and checkout line when the catalogue has one.
 *
 * @param array $data Item data.
 * @param array $item Cart item.
 * @return array
 */
function bashaer_cart_item_size( $data, $item ) {
	if ( empty( $item['data'] ) || ! $item['data'] instanceof WC_Product ) {
		return $data;
	}

	$size = bashaer_product_fact( $item['data'], array( 'Size', 'Sizes', 'Shoe size' ) );

	if ( '' === $size ) {
		return $data;
	}

	$data[] = array(
		'key'     => __( 'Size', 'bashaer' ),
		'value'   => $size,
		'display' => $size,
	);

	return $data;
}
add_filter( 'woocommerce_get_item_data', 'bashaer_cart_item_size', 10, 2 );

/**
 * One gallery slide: a full-width image, no lightbox anchor (that fights snap-scroll).
 *
 * @param int  $attachment_id Attachment ID.
 * @param bool $is_first      First slide gets fetchpriority high and eager loading.
 * @param int  $index         Zero-based index, used for alt text.
 * @return string
 */
function bashaer_gallery_slide_html( $attachment_id, $is_first, $index = 0 ) {
	$attachment_id = absint( $attachment_id );

	if ( ! $attachment_id ) {
		return '';
	}

	global $product;

	$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );

	$alt = bashaer_descriptive_alt( $attachment_id, $product, $alt );

	$attrs = array(
		'class'     => $is_first ? 'bsh-gallery-img wp-post-image' : 'bsh-gallery-img',
		'loading'   => $is_first ? 'eager' : 'lazy',
		'decoding'  => 'async',
		'draggable' => 'false',
		'alt'       => $alt,
	);

	if ( $is_first ) {
		$attrs['fetchpriority'] = 'high';
	}

	$image = wp_get_attachment_image( $attachment_id, BASHAER_SIZE_GALLERY, false, $attrs );

	return '<div class="woocommerce-product-gallery__image bsh-gallery-slide">' . $image . '</div>';
}

/**
 * Whether this variation attribute should render as size pills.
 *
 * @param string $attribute_name Attribute taxonomy or custom name.
 * @return bool
 */
function bashaer_is_size_attribute( $attribute_name ) {
	$slug  = sanitize_title( $attribute_name );
	$label = strtolower( wc_attribute_label( $attribute_name ) );

	$is_size = in_array( $slug, array( 'size', 'pa_size' ), true )
		|| str_ends_with( $slug, '-size' )
		|| str_ends_with( $slug, '_size' )
		|| 'size' === $label;

	return (bool) apply_filters( 'bashaer/is_size_attribute', $is_size, $attribute_name );
}

/**
 * Tappable size pills. The native select stays in the form for WooCommerce JS.
 *
 * Out-of-stock sizes stay visible and are disabled in product.js, not hidden.
 *
 * @param string     $attribute_name Attribute name.
 * @param array      $options        Option slugs or labels.
 * @param WC_Product $product        Product.
 */
function bashaer_variation_size_pills( $attribute_name, $options, $product ) {
	if ( empty( $options ) || ! $product instanceof WC_Product ) {
		return;
	}

	$attr_slug = sanitize_title( $attribute_name );
	$selected  = $product->get_variation_default_attribute( $attribute_name );
	$pills     = array();

	if ( taxonomy_exists( $attribute_name ) ) {
		$terms = wc_get_product_terms(
			$product->get_id(),
			$attribute_name,
			array( 'fields' => 'all' )
		);

		foreach ( $terms as $term ) {
			if ( in_array( $term->slug, $options, true ) ) {
				$pills[] = array(
					'value' => $term->slug,
					'label' => apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute_name, $product ),
				);
			}
		}
	} else {
		foreach ( $options as $option ) {
			$pills[] = array(
				'value' => $option,
				'label' => apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute_name, $product ),
			);
		}
	}

	if ( empty( $pills ) ) {
		return;
	}

	echo '<div class="bsh-pills" data-bsh-pills="' . esc_attr( $attr_slug ) . '" role="group" aria-label="' . esc_attr( wc_attribute_label( $attribute_name ) ) . '">';

	foreach ( $pills as $pill ) {
		$is_selected = sanitize_title( (string) $selected ) === sanitize_title( (string) $pill['value'] )
			|| (string) $selected === (string) $pill['value'];

		printf(
			'<button type="button" class="bsh-pill%1$s" data-value="%2$s" aria-pressed="%3$s">%4$s</button>',
			$is_selected ? ' is-selected' : '',
			esc_attr( $pill['value'] ),
			$is_selected ? 'true' : 'false',
			esc_html( $pill['label'] )
		);
	}

	echo '</div>';
}

/**
 * Quick view dialog, printed once so any card on the page can fill it.
 */
function bashaer_quick_view_modal() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	if ( function_exists( 'bashaer_needs_quick_view' ) && ! bashaer_needs_quick_view() ) {
		return;
	}

	get_template_part( 'template-parts/quick-view-modal' );
}
add_action( 'wp_footer', 'bashaer_quick_view_modal' );

/**
 * Scripts the single product form and the quick view modal need.
 */
function bashaer_enqueue_product_assets() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	$needs_product = function_exists( 'is_product' ) && is_product();
	$needs_qv      = function_exists( 'bashaer_needs_quick_view' ) && bashaer_needs_quick_view();

	if ( $needs_product || $needs_qv ) {
		wp_enqueue_script( 'wc-add-to-cart-variation' );
		wp_enqueue_script(
			'bashaer-product',
			get_theme_file_uri( 'src/js/product.js' ),
			array(),
			bashaer_asset_version( 'src/js/product.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	if ( ! $needs_qv ) {
		return;
	}

	wp_enqueue_script(
		'bashaer-quick-view',
		get_theme_file_uri( 'src/js/quick-view.js' ),
		array(),
		bashaer_asset_version( 'src/js/quick-view.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_localize_script(
		'bashaer-quick-view',
		'bashaerQuickView',
		array(
			'endpoint' => esc_url_raw( rest_url( 'bashaer/v1/quickview/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'i18n'     => array(
				'dialog'      => __( 'Product preview', 'bashaer' ),
				'loading'     => __( 'Loading…', 'bashaer' ),
				'failed'      => __( 'Could not load a preview.', 'bashaer' ),
				'viewProduct' => __( 'View product', 'bashaer' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'bashaer_enqueue_product_assets' );

/**
 * Brand name for Product schema, when the catalogue has one.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function bashaer_product_brand_name( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	foreach ( array( 'product_brand', 'pa_brand' ) as $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}

		$terms = get_the_terms( $product->get_id(), $taxonomy );

		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			return $terms[0]->name;
		}
	}

	$attribute = $product->get_attribute( 'brand' );

	return is_string( $attribute ) ? $attribute : '';
}

/**
 * Product JSON-LD for Google merchant listings.
 *
 * Printed beside any WebSite, Organization or Breadcrumb graph from an SEO plugin.
 */
function bashaer_product_schema() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	$product = wc_get_product( get_queried_object_id() );

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$image_ids = array_filter(
		array_map( 'absint', array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) )
	);
	$images    = array();

	foreach ( $image_ids as $image_id ) {
		$url = wp_get_attachment_url( $image_id );

		if ( $url ) {
			$images[] = $url;
		}
	}

	$description = wp_strip_all_tags( $product->get_short_description() );

	if ( '' === $description ) {
		$description = wp_trim_words( wp_strip_all_tags( $product->get_description() ), 40, '' );
	}

	$in_stock    = $product->is_in_stock();
	$currency    = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'PKR';
	$swing_start = 0;

	if ( function_exists( 'bashaer_swing_product_is_customizable' ) && bashaer_swing_product_is_customizable( $product ) && function_exists( 'bashaer_swing_starting_price' ) ) {
		$swing_start = bashaer_swing_starting_price();
	}

	if ( $swing_start > 0 ) {
		$offer = array(
			'@type'         => 'Offer',
			'price'         => wc_format_decimal( $swing_start, wc_get_price_decimals() ),
			'priceCurrency' => $currency,
			'availability'  => $in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			'itemCondition' => 'https://schema.org/NewCondition',
			'url'           => $product->get_permalink(),
		);
	} elseif ( $product->is_type( 'variable' ) ) {
		$offer = array(
			'@type'         => 'AggregateOffer',
			'lowPrice'      => wc_format_decimal( $product->get_variation_price( 'min', true ), wc_get_price_decimals() ),
			'highPrice'     => wc_format_decimal( $product->get_variation_price( 'max', true ), wc_get_price_decimals() ),
			'priceCurrency' => $currency,
			'offerCount'    => count( $product->get_children() ),
			'availability'  => $in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			'url'           => $product->get_permalink(),
		);
	} else {
		$offer = array(
			'@type'         => 'Offer',
			'price'         => wc_format_decimal( $product->get_price(), wc_get_price_decimals() ),
			'priceCurrency' => $currency,
			'availability'  => $in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			'itemCondition' => 'https://schema.org/NewCondition',
			'url'           => $product->get_permalink(),
		);
	}

	$data = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Product',
		'name'        => $product->get_name(),
		'image'       => $images,
		'description' => $description,
		'sku'         => $product->get_sku(),
		'url'         => $product->get_permalink(),
		'offers'      => $offer,
	);

	$brand = bashaer_product_brand_name( $product );

	if ( '' !== $brand ) {
		$data['brand'] = array(
			'@type' => 'Brand',
			'name'  => $brand,
		);
	}

	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}
add_action( 'wp_head', 'bashaer_product_schema', 20 );
