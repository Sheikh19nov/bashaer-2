<?php
/**
 * Storefront repairs that have to survive a theme switch.
 *
 * Public pages, footer menus, the document title, the account placeholder,
 * and a flat-rate cost that must never silently reduce the order total.
 *
 * @package Bashaer_Functionality
 */

defined( 'ABSPATH' ) || exit;

/**
 * Flat rate shown on the product page when the method cost is not a plain number.
 *
 * Checkout uses the same figure when a misconfigured rate would otherwise
 * come out negative and hide its amount.
 */
const BASHAER_FLAT_RATE_FALLBACK = 250;

/**
 * The delivery line used on the FAQ and shipping pages.
 *
 * @return string
 */
function bashaer_delivery_policy_sentence() {
	return __( 'Delivery takes 2–3 business days in Rawalpindi and Islamabad and 3–5 business days nationwide. Shipping is a flat Rs 250.', 'bashaer' );
}

/**
 * Replace the retired contact address and the old delivery paragraphs on the public site.
 *
 * Does not write those changes back to the database.
 *
 * @param string $content Post content.
 * @return string
 */
function bashaer_storefront_content_repairs( $content ) {
	if ( ! is_string( $content ) || is_admin() ) {
		return $content;
	}

	$content = str_replace( 'idanishi001@gmail.com', 'info@bashaer.pk', $content );

	if ( is_page( array( 'faq', 'shipping-delivery' ) ) ) {
		$policy = bashaer_delivery_policy_sentence();

		if ( ! str_contains( $content, '2–3 business days in Rawalpindi and Islamabad' ) ) {
			$replaced = (string) preg_replace(
				'/<p[^>]*>\s*Delivery is Rs 250 anywhere in Pakistan[\s\S]*?<\/p>/u',
				'<p>' . esc_html( $policy ) . '</p>',
				$content,
				1
			);

			if ( $replaced !== $content ) {
				$content = $replaced;
			} elseif ( is_page( 'shipping-delivery' ) ) {
				$content = '<p>' . esc_html( $policy ) . '</p>' . $content;
			}
		}
	}

	if ( is_page( 'privacy-policy' ) ) {
		$content = bashaer_strip_privacy_boilerplate( $content );
	}

	return $content;
}
add_filter( 'the_content', 'bashaer_storefront_content_repairs', 12 );
add_filter( 'widget_text', 'bashaer_storefront_content_repairs', 12 );
add_filter( 'widget_block_content', 'bashaer_storefront_content_repairs', 12 );

/**
 * Drop the stock WordPress comments and media clauses when a privacy page still has them.
 *
 * @param string $content Page content.
 * @return string
 */
function bashaer_strip_privacy_boilerplate( $content ) {
	$content = (string) preg_replace( '/<h2[^>]*>\s*(Comments|Media)\s*<\/h2>.*?(?=<h2\b|$)/is', '', $content );
	$content = (string) preg_replace( '/<p[^>]*>[^<]*(Gravatar|EXIF)[^<]*<\/p>/i', '', $content );

	return $content;
}

/**
 * Publish the public pages the theme already links to.
 */
function bashaer_ensure_store_pages() {
	if ( '1' === get_option( 'bashaer_store_pages_v2' ) ) {
		return;
	}

	$ready = true;

	foreach ( bashaer_store_page_definitions() as $page ) {
		$existing = bashaer_page_by_slug( $page['slug'] );

		if ( $existing instanceof WP_Post ) {
			$update = array( 'ID' => $existing->ID );

			if ( 'publish' !== $existing->post_status ) {
				$update['post_status'] = 'publish';
			}

			if ( bashaer_page_content_is_placeholder( $existing->post_content ) ) {
				$update['post_content'] = $page['content'];
			}

			if ( count( $update ) > 1 ) {
				$result = wp_update_post( $update, true );

				if ( is_wp_error( $result ) ) {
					$ready = false;
				}
			}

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

		if ( is_wp_error( $inserted ) || ! $inserted ) {
			$ready = false;
		}
	}

	if ( $ready ) {
		update_option( 'bashaer_store_pages_v2', '1', false );
	}
}
add_action( 'init', 'bashaer_ensure_store_pages', 20 );

/**
 * Page at a slug, including drafts. get_page_by_path skips drafts.
 *
 * @param string $slug Page slug.
 * @return WP_Post|null
 */
function bashaer_page_by_slug( $slug ) {
	$pages = get_posts(
		array(
			'name'                   => $slug,
			'post_type'              => 'page',
			'post_status'            => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page'         => 1,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	return ( ! empty( $pages[0] ) && $pages[0] instanceof WP_Post ) ? $pages[0] : null;
}

/**
 * WordPress sample privacy copy and theme demo sentences.
 *
 * @param string $content Post content.
 * @return bool
 */
function bashaer_page_content_is_placeholder( $content ) {
	$text = trim( wp_strip_all_tags( (string) $content ) );

	if ( '' === $text ) {
		return true;
	}

	return str_contains( $content, 'Suggested text:' )
		|| str_contains( $content, 'Nam nec tellus' )
		|| str_contains( $text, 'Lorem ipsum' );
}

/**
 * FAQ body. Answers match the shipping, returns and contact pages.
 *
 * @return string
 */
function bashaer_faq_page_content() {
	$contact  = esc_url( home_url( '/contact-us/' ) );
	$shipping = esc_url( home_url( '/shipping-delivery/' ) );
	$returns  = esc_url( home_url( '/exchange-returns/' ) );
	$lots     = get_post_type_archive_link( 'wholesale_lot' );
	$lots     = is_string( $lots ) && '' !== $lots ? esc_url( $lots ) : esc_url( home_url( '/lots/' ) );
	return '<div class="bsh-faq">'
		. '<details><summary>How do I contact Bashaer?</summary><p>Use the <a href="' . $contact . '">contact form</a>[bashaer_email_clause], or call the number on that page. WhatsApp is there too. A return or a price request starts the same way, with your order number if you have one.</p></details>'
		. '<details><summary>How does delivery work?</summary><p>' . esc_html( bashaer_delivery_policy_sentence() ) . ' Orders go out with TCS, Leopards or M&amp;P. You pay the rider in cash when the order arrives. Details are on the <a href="' . $shipping . '">shipping page</a>.</p></details>'
		. '<details><summary>How do I return or exchange a pair?</summary><p>An unworn pair in its original box can be swapped within 7 days of delivery. Outbound delivery is not refunded. Start it on the <a href="' . $returns . '">returns page</a> or the contact form, and include your order number. We reply by email and tell you where to send photos.</p></details>'
		. '<details><summary>Why do some sofas say “Ask for a price”?</summary><p>Shoes and priced furniture go through the cart and checkout. A sofa without a saved price is made to order, so the product page sends you to the contact form with that model already named. We reply with the price by email. It is not a WhatsApp-only order.</p></details>'
		. '<details><summary>Can I choose the fabric and size?</summary><p>Yes. On a sofa, pick a colour on the product page, then tell us the room and the seating you need. We confirm the size and the price before anything is made.</p></details>'
		. '<details><summary>Where are the daily wholesale lots?</summary><p>Approved wholesale buyers see daily lots at <a href="' . $lots . '">the lots page</a>. New shops apply from the wholesale link in the menu.</p></details>'
		. '<details><summary>Are the shoes original?</summary><p>Yes. They are original branded pairs bought as export surplus. They are not factory seconds and they are not copies. Most styles are one pair.</p></details>'
		. '</div>';
}

/**
 * Returns page body, with an email path as well as WhatsApp.
 *
 * @return string
 */
function bashaer_returns_page_content() {
	$contact = esc_url( home_url( '/contact-us/' ) );

	return '<p>You can swap an unworn pair within 7 days of delivery. The shoes and the box need to be in the condition they arrived in. Outbound delivery is not refunded.</p>'
		. '<p>Start the request on the <a href="' . $contact . '">contact page</a> with your order number[bashaer_email_clause]. You can also message us on WhatsApp. We reply by email with the next step, including where to send photos of the pair and the box.</p>';
}

/**
 * About page: shoes and made-to-order furniture.
 *
 * @return string
 */
function bashaer_about_page_content() {
	$contact = esc_url( home_url( '/contact-us/' ) );

	return '<p>Bashaer sells original branded shoes: Nike, Puma, Vans, New Balance and others, bought as export surplus. They are not factory seconds and they are not copies. Most styles are one pair. When it sells, it is gone.</p>'
		. '<p>The shop also makes sofas, sectionals, armchairs and swing chairs to order. A priced piece goes through the cart. A sofa without a listed price is quoted from the contact form, with that model already named.</p>'
		. '<p>Orders are cash on delivery across Pakistan. The shop is on Tariq Road, Karachi. For an order, a return, or a price, use the <a href="' . $contact . '">contact page</a>[bashaer_email_clause].</p>';
}

/**
 * Shipping page. Matches the rates charged at checkout.
 *
 * @return string
 */
function bashaer_shipping_page_content() {
	$contact = esc_url( home_url( '/contact-us/' ) );

	return '<p>' . esc_html( bashaer_delivery_policy_sentence() ) . ' Shoes and larger pieces go out with TCS, Leopards or M&amp;P.</p>'
		. '<p>Pay the rider in cash when the order arrives. Questions about a delivery go through the <a href="' . $contact . '">contact page</a>.</p>';
}

/**
 * Privacy page. Names Bashaer, not an older shop.
 *
 * @return string
 */
function bashaer_privacy_page_content() {
	$contact = esc_url( home_url( '/contact-us/' ) );

	return '<p>Bashaer (bashaer.pk) uses the details you give us at checkout to deliver your order.</p><h2>What we collect</h2><p>Your name, phone number and delivery address, and the items in the order. If you create an account or ask to be emailed when a pair is back, we also store that email address.</p><h2>Why we collect it</h2><p>So the rider can call you and deliver the parcel, and so we can deal with an exchange. We do not sell your details.</p><h2>Who else sees it</h2><p>The courier who delivers the order, and the payment provider if you pay online. Cash on delivery is collected by the rider.</p><h2>Cookies</h2><p>The shop stores a cookie so your cart stays with you. Analytics and marketing cookies run only if you accept them on the cookie banner.</p><p>To ask about your details, use the <a href="' . $contact . '">contact page</a>.</p>';
}

/**
 * Point help pages at the contact form once. Later edits in wp-admin stay put.
 */
function bashaer_refresh_help_copy() {
	if ( '1' === get_option( 'bashaer_help_copy_v3' ) ) {
		return;
	}

	$contact = esc_url( home_url( '/contact-us/' ) );
	$ready   = true;
	$pages   = array(
		'faq'               => bashaer_faq_page_content(),
		'about'             => bashaer_about_page_content(),
		'exchange-returns'  => bashaer_returns_page_content(),
		'size-guide'        => '<p>Each pair is listed with its US size. That size is the only one we have for that style.</p><p>If you usually wear a half size we do not have, or you are between two sizes, write to us on the <a href="' . $contact . '">contact page</a> with the pair name and the size you wear in a similar shoe before you order. You can also message us on WhatsApp.</p>',
		'shipping-delivery' => bashaer_shipping_page_content(),
		'privacy-policy'    => bashaer_privacy_page_content(),
	);

	foreach ( $pages as $slug => $content ) {
		$page = bashaer_page_by_slug( $slug );

		if ( ! $page instanceof WP_Post ) {
			continue;
		}

		$keeps_current = ! str_contains( $page->post_content, 'Safi' )
			&& (
				str_contains( $page->post_content, 'bashaer_email_clause' )
				|| ( 'size-guide' === $slug && str_contains( $page->post_content, 'contact page' ) && str_contains( $page->post_content, 'WhatsApp' ) )
				|| ( 'shipping-delivery' === $slug && str_contains( $page->post_content, 'larger pieces' ) )
				|| ( 'privacy-policy' === $slug && str_contains( $page->post_content, 'Bashaer (bashaer.pk)' ) )
			);

		if ( $keeps_current ) {
			continue;
		}

		$result = wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => $content,
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			$ready = false;
			continue;
		}

		$saved = get_post( $page->ID );

		if ( $saved instanceof WP_Post && str_contains( $saved->post_content, 'Safi' ) ) {
			$ready = false;
		}
	}

	$sample = bashaer_page_by_slug( 'sample-page' );

	if ( $sample instanceof WP_Post && 'publish' === $sample->post_status ) {
		$drafted = wp_update_post(
			array(
				'ID'          => $sample->ID,
				'post_status' => 'draft',
			),
			true
		);

		if ( is_wp_error( $drafted ) ) {
			$ready = false;
		}
	}

	if ( $ready ) {
		update_option( 'bashaer_help_copy_v3', '1', false );
	}
}
add_action( 'wp', 'bashaer_refresh_help_copy', 20 );

/**
 * Replace the Astra-era SureForms block on Contact with the shop form.
 */
function bashaer_repair_contact_page() {
	if ( '1' === get_option( 'bashaer_contact_form_v1' ) ) {
		return;
	}

	$page = bashaer_page_by_slug( 'contact-us' );

	if ( ! $page instanceof WP_Post ) {
		$page = bashaer_page_by_slug( 'contact' );
	}

	$content = '<p>Write to us about an order, a return, or a price. We reply by email.</p>[bashaer_contact]';

	if ( ! $page instanceof WP_Post ) {
		$inserted = wp_insert_post(
			array(
				'post_title'     => 'Contact Us',
				'post_name'      => 'contact-us',
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'post_content'   => $content,
				'comment_status' => 'closed',
			),
			true
		);

		if ( ! is_wp_error( $inserted ) && $inserted ) {
			update_option( 'bashaer_contact_form_v1', '1', false );
		}

		return;
	}

	if ( str_contains( $page->post_content, '[bashaer_contact]' ) ) {
		update_option( 'bashaer_contact_form_v1', '1', false );
		return;
	}

	$result = wp_update_post(
		array(
			'ID'             => $page->ID,
			'post_content'   => $content,
			'comment_status' => 'closed',
		),
		true
	);

	if ( ! is_wp_error( $result ) ) {
		update_option( 'bashaer_contact_form_v1', '1', false );
	}
}
add_action( 'init', 'bashaer_repair_contact_page', 25 );

/**
 * Pages linked from the product page, footer and trust strip.
 *
 * @return array<int, array{title: string, slug: string, content: string}>
 */
function bashaer_store_page_definitions() {
	$contact = esc_url( home_url( '/contact-us/' ) );
	return array(
		array(
			'title'   => 'FAQ',
			'slug'    => 'faq',
			'content' => bashaer_faq_page_content(),
		),
		array(
			'title'   => 'Size guide',
			'slug'    => 'size-guide',
			'content' => '<p>Each pair is listed with its US size. That size is the only one we have for that style.</p><p>If you usually wear a half size we do not have, or you are between two sizes, write to us on the <a href="' . $contact . '">contact page</a> with the pair name and the size you wear in a similar shoe before you order. You can also message us on WhatsApp.</p>',
		),
		array(
			'title'   => 'About',
			'slug'    => 'about',
			'content' => bashaer_about_page_content(),
		),
		array(
			'title'   => 'Shipping and delivery',
			'slug'    => 'shipping-delivery',
			'content' => bashaer_shipping_page_content(),
		),
		array(
			'title'   => 'Exchange and returns',
			'slug'    => 'exchange-returns',
			'content' => bashaer_returns_page_content(),
		),
		array(
			'title'   => 'Privacy Policy',
			'slug'    => 'privacy-policy',
			'content' => bashaer_privacy_page_content(),
		),
	);
}

/**
 * Whether a theme menu location has no published links.
 *
 * @param string               $location  Theme location.
 * @param array<string, int>   $locations Location map.
 * @return bool
 */
function bashaer_location_needs_links( $location, $locations ) {
	if ( empty( $locations[ $location ] ) ) {
		return true;
	}

	$items = wp_get_nav_menu_items( (int) $locations[ $location ] );

	return ! is_array( $items ) || ! $items;
}

/**
 * Give the footer columns a menu when Appearance has not assigned one.
 */
function bashaer_ensure_footer_menus() {
	$locations = get_theme_mod( 'nav_menu_locations', array() );

	if ( ! is_array( $locations ) ) {
		$locations = array();
	}

	$changed = false;
	$shop    = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );

	if ( bashaer_location_needs_links( 'footer-shop', $locations ) ) {
		$menu_id = bashaer_ensure_menu(
			'Footer Shop',
			array(
				array(
					'title' => 'Shop',
					'url'   => $shop,
				),
				array(
					'title' => 'Shoes',
					'url'   => bashaer_product_cat_url( 'shoes' ),
				),
				array(
					'title' => 'Sneakers',
					'url'   => bashaer_product_cat_url( 'sneakers-shoes' ),
				),
			)
		);

		if ( $menu_id ) {
			$locations['footer-shop'] = $menu_id;
			$changed                  = true;
		}
	}

	if ( bashaer_location_needs_links( 'footer-help', $locations ) ) {
		$menu_id = bashaer_ensure_menu(
			'Footer Help',
			array(
				array(
					'title' => 'Size guide',
					'url'   => home_url( '/size-guide/' ),
				),
				array(
					'title' => 'Shipping and delivery',
					'url'   => home_url( '/shipping-delivery/' ),
				),
				array(
					'title' => 'Exchange and returns',
					'url'   => home_url( '/exchange-returns/' ),
				),
				array(
					'title' => 'Privacy policy',
					'url'   => home_url( '/privacy-policy/' ),
				),
				array(
					'title' => 'FAQ',
					'url'   => home_url( '/faq/' ),
				),
				array(
					'title' => 'Contact',
					'url'   => home_url( '/contact-us/' ),
				),
				array(
					'title' => 'About',
					'url'   => home_url( '/about/' ),
				),
			)
		);

		if ( $menu_id ) {
			$locations['footer-help'] = $menu_id;
			$changed                  = true;
		}
	}

	if ( $changed ) {
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}
add_action( 'init', 'bashaer_ensure_footer_menus', 30 );

/**
 * Create a menu and its links once. Returns the menu ID.
 *
 * @param string                                      $name  Menu name.
 * @param array<int, array{title: string, url: string}> $links Links.
 * @return int
 */
function bashaer_ensure_menu( $name, $links ) {
	$menu = wp_get_nav_menu_object( $name );

	if ( $menu instanceof WP_Term ) {
		return (int) $menu->term_id;
	}

	$menu_id = wp_create_nav_menu( $name );

	if ( is_wp_error( $menu_id ) || ! $menu_id ) {
		return 0;
	}

	foreach ( $links as $link ) {
		if ( '' === $link['url'] ) {
			continue;
		}

		wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'  => $link['title'],
				'menu-item-url'    => $link['url'],
				'menu-item-status' => 'publish',
				'menu-item-type'   => 'custom',
			)
		);
	}

	return (int) $menu_id;
}

/**
 * Category archive URL, or the shop when the category is missing.
 *
 * @param string $slug Product category slug.
 * @return string
 */
function bashaer_product_cat_url( $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );

	if ( $term instanceof WP_Term ) {
		$link = get_term_link( $term );

		if ( ! is_wp_error( $link ) && is_string( $link ) ) {
			return $link;
		}
	}

	return function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

/**
 * Fill an empty tagline so the title is not "Bashaer -".
 */
function bashaer_ensure_tagline() {
	if ( '' !== trim( (string) get_option( 'blogdescription' ) ) ) {
		return;
	}

	update_option( 'blogdescription', 'Original branded shoes. Cash on delivery across Pakistan.' );
}
add_action( 'init', 'bashaer_ensure_tagline', 20 );

/**
 * Drop a dangling separator and give the homepage a tagline.
 *
 * SureRank can return "Bashaer - " from pre_get_document_title when the
 * tagline is empty. A non-empty return from that filter skips the parts
 * filter, so this one has to run later.
 *
 * @param string $title Title so far.
 * @return string
 */
function bashaer_clean_document_title( $title ) {
	if ( ! is_string( $title ) || '' === trim( $title ) ) {
		return $title;
	}

	$clean = preg_replace( '/\s+[-–—|]\s*$/u', '', $title );

	if ( ! is_string( $clean ) ) {
		return $title;
	}

	$clean = trim( $clean );
	$name  = trim( wp_strip_all_tags( get_bloginfo( 'name', 'display' ) ) );

	if ( is_front_page() && $clean === $name ) {
		return bashaer_front_page_title( $name );
	}

	return $clean;
}
add_filter( 'pre_get_document_title', 'bashaer_clean_document_title', 9999 );

/**
 * Homepage title when WordPress builds the parts itself.
 *
 * @param array $parts Title parts.
 * @return array
 */
function bashaer_document_title_parts( $parts ) {
	if ( ! is_array( $parts ) || ! is_front_page() ) {
		return $parts;
	}

	$name = trim( wp_strip_all_tags( get_bloginfo( 'name', 'display' ) ) );
	$full = bashaer_front_page_title( $name );
	$sep  = (string) apply_filters( 'document_title_separator', '-' );
	$bits = preg_split( '/\s+' . preg_quote( $sep, '/' ) . '\s+/u', $full, 2 );

	if ( ! is_array( $bits ) || ! isset( $bits[0] ) ) {
		return $parts;
	}

	$parts['title'] = $bits[0];

	if ( isset( $bits[1] ) && '' !== $bits[1] ) {
		$parts['tagline'] = $bits[1];
	} else {
		unset( $parts['tagline'] );
	}

	return $parts;
}
add_filter( 'document_title_parts', 'bashaer_document_title_parts', 9999 );

/**
 * Site name plus the tagline. The separator is an en dash, not the
 * document-title hyphen, so a trailing " -" cannot be mistaken for an empty part.
 *
 * @param string $name Site name.
 * @return string
 */
function bashaer_front_page_title( $name ) {
	$tagline = trim( wp_strip_all_tags( get_bloginfo( 'description', 'display' ) ) );

	if ( '' === $tagline ) {
		$tagline = 'Original branded shoes. Cash on delivery across Pakistan.';
	}

	return $name . ' – ' . $tagline;
}

/**
 * Remove the Spectra demo heading from My Account and Lost password.
 */
function bashaer_clean_account_placeholder() {
	if ( '1' === get_option( 'bashaer_account_copy_v1' ) || ! function_exists( 'wc_get_page_id' ) ) {
		return;
	}

	$page_id = (int) wc_get_page_id( 'myaccount' );

	if ( $page_id <= 0 ) {
		return;
	}

	$post = get_post( $page_id );

	if ( ! $post instanceof WP_Post || ! str_contains( $post->post_content, 'Nam nec tellus' ) ) {
		update_option( 'bashaer_account_copy_v1', '1', false );
		return;
	}

	$result = wp_update_post(
		array(
			'ID'           => $page_id,
			'post_content' => bashaer_strip_account_placeholder( $post->post_content ),
		),
		true
	);

	if ( ! is_wp_error( $result ) ) {
		update_option( 'bashaer_account_copy_v1', '1', false );
	}
}
add_action( 'init', 'bashaer_clean_account_placeholder', 20 );

/**
 * Drop the demo block even before the stored content is rewritten.
 *
 * @param string $content Page content.
 * @return string
 */
function bashaer_filter_account_placeholder( $content ) {
	if ( ! is_string( $content ) || ! str_contains( $content, 'Nam nec tellus' ) ) {
		return $content;
	}

	if ( function_exists( 'is_account_page' ) && ! is_account_page() ) {
		return $content;
	}

	return bashaer_strip_account_placeholder( $content );
}
add_filter( 'the_content', 'bashaer_filter_account_placeholder', 8 );

/**
 * Remove the UAG heading that holds the demo sentence.
 *
 * @param string $content HTML.
 * @return string
 */
function bashaer_strip_account_placeholder( $content ) {
	$stripped = preg_replace( '/<div class="wp-block-uagb-advanced-heading\b.*?<\/div>/s', '', $content, 1 );

	if ( ! is_string( $stripped ) ) {
		$stripped = $content;
	}

	$stripped = str_replace( 'Nam nec tellus a odio tincidunt auctor a ornare odio.', '', $stripped );
	$stripped = str_replace( 'My Account???', '', $stripped );

	return $stripped;
}

/**
 * Keep the same sentence out of the meta description.
 *
 * @param string $text Description.
 * @return string
 */
function bashaer_strip_lorem_meta( $text ) {
	if ( ! is_string( $text ) || ! str_contains( $text, 'Nam nec tellus' ) ) {
		return $text;
	}

	$text = str_replace( 'Nam nec tellus a odio tincidunt auctor a ornare odio.', '', $text );
	$text = str_replace( 'My Account???', '', $text );

	return trim( $text );
}
add_filter( 'surerank_meta_description', 'bashaer_strip_lorem_meta' );
add_filter( 'surerank_description', 'bashaer_strip_lorem_meta' );

/**
 * Positive base cost of a flat rate, used when the calculated cost is negative.
 *
 * A shipping-class cost can be added on top of the base and drive the rate
 * below zero. WooCommerce then hides the amount, and the order total drops
 * below the subtotal with no discount line.
 *
 * @param int $instance_id Shipping method instance.
 * @return float
 */
function bashaer_flat_rate_base_cost( $instance_id ) {
	if ( class_exists( 'WC_Shipping_Zones' ) ) {
		$method = WC_Shipping_Zones::get_shipping_method( $instance_id );

		if ( $method && is_callable( array( $method, 'get_option' ) ) ) {
			$raw = trim( (string) $method->get_option( 'cost' ) );

			if ( is_numeric( $raw ) && (float) $raw > 0 ) {
				return (float) $raw;
			}
		}
	}

	return (float) BASHAER_FLAT_RATE_FALLBACK;
}

/**
 * Replace a negative flat rate with its positive base cost.
 *
 * @param array $rates   Rates.
 * @param array $package Package. Unused.
 * @return array
 */
function bashaer_fix_negative_shipping_rates( $rates, $package ) {
	unset( $package );

	if ( ! is_array( $rates ) ) {
		return $rates;
	}

	foreach ( $rates as $key => $rate ) {
		if ( ! $rate instanceof WC_Shipping_Rate || 'flat_rate' !== $rate->get_method_id() ) {
			continue;
		}

		if ( (float) $rate->get_cost() >= 0 ) {
			continue;
		}

		$rate->set_cost( bashaer_flat_rate_base_cost( $rate->get_instance_id() ) );

		$taxes = $rate->get_taxes();

		if ( is_array( $taxes ) && $taxes ) {
			$rate->set_taxes( array_fill_keys( array_keys( $taxes ), 0 ) );
		}

		$rates[ $key ] = $rate;
	}

	return $rates;
}
add_filter( 'woocommerce_package_rates', 'bashaer_fix_negative_shipping_rates', 20, 2 );

/**
 * Drop a session that already cached the negative flat rate.
 *
 * WooCommerce keys the cached rates on the package contents. Adding a version
 * makes the next cart load calculate again.
 *
 * @param array $packages Shipping packages.
 * @return array
 */
function bashaer_shipping_package_version( $packages ) {
	if ( ! is_array( $packages ) ) {
		return $packages;
	}

	foreach ( $packages as $index => $package ) {
		if ( is_array( $package ) ) {
			$packages[ $index ]['bashaer_rate_version'] = 2;
		}
	}

	return $packages;
}
add_filter( 'woocommerce_cart_shipping_packages', 'bashaer_shipping_package_version' );

/**
 * A zero-cost flat rate still needs a figure, otherwise the row reads "Flat rate".
 *
 * @param string           $label  Method label.
 * @param WC_Shipping_Rate $method Rate.
 * @return string
 */
function bashaer_shipping_label_shows_cost( $label, $method ) {
	if ( ! $method instanceof WC_Shipping_Rate || 'flat_rate' !== $method->get_method_id() ) {
		return $label;
	}

	if ( (float) $method->cost > 0 ) {
		return $label;
	}

	return $label . ': ' . wc_price( (float) $method->cost );
}
add_filter( 'woocommerce_cart_shipping_method_full_label', 'bashaer_shipping_label_shows_cost', 20, 2 );

/**
 * Remind a shop manager which published products have no price.
 */
function bashaer_unpriced_product_notice() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ! $screen || ! in_array( $screen->id, array( 'edit-product', 'dashboard', 'product' ), true ) ) {
		return;
	}

	if ( ! function_exists( 'wc_get_products' ) ) {
		return;
	}

	$products = wc_get_products(
		array(
			'status'     => 'publish',
			'limit'      => 20,
			'return'     => 'objects',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin notice, capped at 20.
				'relation' => 'OR',
				array(
					'key'     => '_price',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_price',
					'value'   => '',
					'compare' => '=',
				),
			),
		)
	);

	if ( ! $products ) {
		return;
	}

	$names = array();

	foreach ( $products as $product ) {
		if ( $product instanceof WC_Product && '' === (string) $product->get_price() ) {
			$names[] = $product->get_name();
		}
	}

	if ( ! $names ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'These products have no price, so the shop shows “Read more” instead of Add to cart. Set a regular price on each one:', 'bashaer' );
	echo ' ' . esc_html( implode( ', ', $names ) ) . '.';
	echo '</p></div>';
}
add_action( 'admin_notices', 'bashaer_unpriced_product_notice' );

/**
 * Flush rules once after the wholesale endpoint stops claiming /wholesale/.
 */
function bashaer_flush_wholesale_rewrite() {
	if ( '1' === get_option( 'bashaer_rewrite_wholesale_v2' ) ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( 'bashaer_rewrite_wholesale_v2', '1', false );
}
add_action( 'init', 'bashaer_flush_wholesale_rewrite', 99 );
