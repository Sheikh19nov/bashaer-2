<?php
/**
 * Template helpers for daily lots. Loaded from Cpt_Wholesale_Lot::hooks().
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Raw lot meta, preferring ACF when it is active.
 *
 * @param string $key     Meta key.
 * @param int    $post_id Post ID.
 * @return mixed
 */
function bashaer_lot_meta( $key, $post_id = 0 ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();

	if ( $post_id <= 0 ) {
		return '';
	}

	if ( function_exists( 'get_field' ) ) {
		$value = get_field( $key, $post_id );

		if ( false !== $value && null !== $value && '' !== $value ) {
			if ( is_array( $value ) && isset( $value['ID'] ) ) {
				return (int) $value['ID'];
			}

			return $value;
		}
	}

	return get_post_meta( $post_id, $key, true );
}

/**
 * Lot status slug.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bashaer_lot_status( $post_id = 0 ) {
	$status = sanitize_key( (string) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_STATUS, $post_id ) );
	$known  = \Bashaer\Modules\Cpt_Wholesale_Lot::statuses();

	return isset( $known[ $status ] ) ? $status : \Bashaer\Modules\Cpt_Wholesale_Lot::STATUS_AVAILABLE;
}

/**
 * Human status label.
 *
 * @param string $status Status slug.
 * @return string
 */
function bashaer_lot_status_label( $status ) {
	$known = \Bashaer\Modules\Cpt_Wholesale_Lot::statuses();

	return $known[ $status ] ?? $known[ \Bashaer\Modules\Cpt_Wholesale_Lot::STATUS_AVAILABLE ];
}

/**
 * Status pill HTML.
 *
 * @param string $status Status slug.
 * @return string
 */
function bashaer_lot_status_pill( $status ) {
	$label = bashaer_lot_status_label( $status );

	return sprintf(
		'<span class="bsh-status-pill bsh-status-pill--%s">%s</span>',
		esc_attr( $status ),
		esc_html( $label )
	);
}

/**
 * Rs amount with zero decimals.
 *
 * @param mixed $amount Amount.
 * @return string
 */
function bashaer_lot_format_price( $amount ) {
	return 'Rs ' . number_format( (float) $amount, 0, '.', ',' );
}

/**
 * Image attachment IDs 1-4 that are set.
 *
 * @param int $post_id Post ID.
 * @return int[]
 */
function bashaer_lot_image_ids( $post_id = 0 ) {
	$keys = array(
		\Bashaer\Modules\Cpt_Wholesale_Lot::META_IMAGE_1,
		\Bashaer\Modules\Cpt_Wholesale_Lot::META_IMAGE_2,
		\Bashaer\Modules\Cpt_Wholesale_Lot::META_IMAGE_3,
		\Bashaer\Modules\Cpt_Wholesale_Lot::META_IMAGE_4,
	);
	$ids  = array();

	foreach ( $keys as $key ) {
		$id = (int) bashaer_lot_meta( $key, $post_id );

		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}

	return $ids;
}

/**
 * Video attachment URL or empty.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bashaer_lot_video_url( $post_id = 0 ) {
	$id = (int) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_VIDEO, $post_id );

	if ( $id <= 0 ) {
		return '';
	}

	$url = wp_get_attachment_url( $id );

	return $url ? $url : '';
}

/**
 * Video mime type.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bashaer_lot_video_mime( $post_id = 0 ) {
	$id = (int) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_VIDEO, $post_id );

	if ( $id <= 0 ) {
		return '';
	}

	$mime = get_post_mime_type( $id );

	return is_string( $mime ) ? $mime : '';
}

/**
 * Poster image URL from image 1.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bashaer_lot_poster_url( $post_id = 0 ) {
	$id = (int) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_IMAGE_1, $post_id );

	if ( $id <= 0 ) {
		return '';
	}

	$src = wp_get_attachment_image_url( $id, 'bashaer_gallery' );

	return $src ? $src : '';
}

/**
 * WhatsApp reserve URL. Number comes from plugin settings, not a constant.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bashaer_lot_reserve_url( $post_id = 0 ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	$number  = preg_replace( '/\D+/', '', (string) get_option( \Bashaer\Modules\Settings::OPTION_WHATSAPP_NUMBER, '' ) );

	if ( ! is_string( $number ) || '' === $number ) {
		return '';
	}

	$ref   = (string) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_REF, $post_id );
	$title = get_the_title( $post_id );
	$price = bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_PRICE, $post_id );
	$qty   = bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_QUANTITY, $post_id );
	$link  = get_permalink( $post_id );

	$text = sprintf(
		'Assalam o Alaikum, I want to reserve %s — %s (Rs %s, %s pcs). %s',
		$ref,
		$title,
		number_format( (float) $price, 0, '.', '' ),
		(string) (int) $qty,
		$link
	);

	return 'https://wa.me/' . $number . '?text=' . rawurlencode( $text );
}

/**
 * Condition label.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function bashaer_lot_condition_label( $post_id = 0 ) {
	$key    = sanitize_key( (string) bashaer_lot_meta( \Bashaer\Modules\Cpt_Wholesale_Lot::META_CONDITION, $post_id ) );
	$known  = \Bashaer\Modules\Cpt_Wholesale_Lot::conditions();

	return $known[ $key ] ?? '';
}

/**
 * Theme template-part, else the plugin copy.
 *
 * @param string $slug File slug without .php (lot-card).
 */
function bashaer_lot_template_part( $slug ) {
	$slug  = sanitize_file_name( $slug );
	$theme = locate_template( array( 'template-parts/' . $slug . '.php', $slug . '.php' ) );

	if ( $theme ) {
		load_template( $theme, false );
		return;
	}

	$plugin = BASHAER_FUNCTIONALITY_PATH . 'templates/' . $slug . '.php';

	if ( is_readable( $plugin ) ) {
		load_template( $plugin, false );
	}
}

/**
 * Lot category terms for filter chips.
 *
 * @return \WP_Term[]
 */
function bashaer_lot_categories() {
	$terms = get_terms(
		array(
			'taxonomy'   => \Bashaer\Modules\Cpt_Wholesale_Lot::TAX_CATEGORY,
			'hide_empty' => true,
		)
	);

	return is_wp_error( $terms ) ? array() : $terms;
}
