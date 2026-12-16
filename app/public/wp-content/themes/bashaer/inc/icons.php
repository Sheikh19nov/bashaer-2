<?php
/**
 * Inline SVG icons and logos.
 *
 * Icons are inlined rather than sprited or loaded as images so they cost no
 * extra request on a 3G connection and inherit currentColor.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tags and attributes wp_kses() may keep when printing an SVG.
 *
 * @return array
 */
function bashaer_svg_allowed_html() {
	$shared = array(
		'fill'             => array(),
		'fill-rule'        => array(),
		'fill-opacity'     => array(),
		'stroke'           => array(),
		'stroke-width'     => array(),
		'stroke-linecap'   => array(),
		'stroke-linejoin'  => array(),
		'stroke-opacity'   => array(),
	);

	return array(
		'svg'    => array(
			'class'       => array(),
			'viewbox'     => array(),
			'xmlns'       => array(),
			'width'       => array(),
			'height'      => array(),
			'role'        => array(),
			'focusable'   => array(),
			'aria-hidden' => array(),
			'aria-label'  => array(),
		) + $shared,
		'g'      => $shared,
		'path'   => array( 'd' => array() ) + $shared,
		'circle' => array(
			'cx' => array(),
			'cy' => array(),
			'r'  => array(),
		) + $shared,
		'rect'   => array(
			'x'      => array(),
			'y'      => array(),
			'width'  => array(),
			'height' => array(),
			'rx'     => array(),
		) + $shared,
		'line'   => array(
			'x1' => array(),
			'y1' => array(),
			'x2' => array(),
			'y2' => array(),
		) + $shared,
		'text'   => array(
			'x'              => array(),
			'y'              => array(),
			'text-anchor'    => array(),
			'font-size'      => array(),
			'font-weight'    => array(),
			'font-family'    => array(),
			'letter-spacing' => array(),
		) + $shared,
	);
}

/**
 * Icon path data, keyed by name. Each entry draws on a 24x24 canvas.
 *
 * @return array
 */
function bashaer_icon_shapes() {
	$stroke = 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';

	return array(
		'menu'      => '<path d="M3 6h18M3 12h18M3 18h18" ' . $stroke . '/>',
		'close'     => '<path d="M6 6l12 12M18 6L6 18" ' . $stroke . '/>',
		'search'    => '<circle cx="11" cy="11" r="7" ' . $stroke . '/><path d="M20 20l-4.35-4.35" ' . $stroke . '/>',
		'heart'     => '<path d="M12 20s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9Z" ' . $stroke . '/>',
		'cart'      => '<path d="M6 8h12l-1 12H7L6 8Z" ' . $stroke . '/><path d="M9 8V6a3 3 0 0 1 6 0v2" ' . $stroke . '/>',
		'pin'       => '<path d="M12 21s7-5.6 7-10.5a7 7 0 1 0-14 0C5 15.4 12 21 12 21Z" ' . $stroke . '/><circle cx="12" cy="10.5" r="2.5" ' . $stroke . '/>',
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6" ' . $stroke . '/>',
		'cash'      => '<rect x="2" y="6" width="20" height="12" rx="2" ' . $stroke . '/><circle cx="12" cy="12" r="3" ' . $stroke . '/><path d="M6 10v4M18 10v4" ' . $stroke . '/>',
		'exchange'  => '<path d="M4 8h13l-3.5-3.5M20 16H7l3.5 3.5" ' . $stroke . '/>',
		'verified'  => '<circle cx="12" cy="12" r="9" ' . $stroke . '/><path d="M8.5 12.5l2.5 2.5 4.5-5" ' . $stroke . '/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2" ' . $stroke . '/><path d="M3 7l9 7 9-7" ' . $stroke . '/>',
		'whatsapp'  => '<path fill="currentColor" d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.46 1.32 4.96L2 22l5.25-1.38a9.87 9.87 0 0 0 4.79 1.22c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.04-5.14-2.91-7.01A9.82 9.82 0 0 0 12.04 2Zm0 18.1a8.2 8.2 0 0 1-4.18-1.14l-.3-.18-3.1.81.83-3.03-.2-.31a8.18 8.18 0 0 1-1.26-4.34c0-4.54 3.7-8.23 8.24-8.23 2.2 0 4.26.86 5.81 2.42a8.16 8.16 0 0 1 2.41 5.82c0 4.54-3.7 8.23-8.25 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.4-.12-.56.12-.17.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.06-.39-2.02-1.24-.75-.67-1.25-1.49-1.4-1.74-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.12-.15.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.41-.42-.56-.43h-.48c-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.73 2.64 4.19 3.7.59.25 1.04.4 1.4.51.59.19 1.12.16 1.54.1.46-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.1-.23-.16-.48-.29Z"/>',
		'facebook'  => '<path fill="currentColor" d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5.02 3.66 9.18 8.44 9.94v-7.03H7.9v-2.91h2.54V9.85c0-2.52 1.49-3.91 3.77-3.91 1.1 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56v1.9h2.78l-.45 2.91h-2.33V22c4.78-.76 8.44-4.92 8.44-9.94Z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" ' . $stroke . '/><circle cx="12" cy="12" r="4" ' . $stroke . '/><circle cx="17.4" cy="6.6" r="1.3" fill="currentColor"/>',
		'tiktok'    => '<path fill="currentColor" d="M16.6 5.82A4.28 4.28 0 0 1 15.54 3h-3.09v12.4a2.59 2.59 0 1 1-1.83-2.48V9.78a5.71 5.71 0 1 0 4.92 5.65V8.87a7.3 7.3 0 0 0 4.27 1.38V7.16a4.25 4.25 0 0 1-3.21-1.34Z"/>',
		'user'      => '<circle cx="12" cy="8" r="4" ' . $stroke . '/><path d="M4 21a8 8 0 0 1 16 0" ' . $stroke . '/>',
		'home'      => '<path d="M3 11l9-7 9 7" ' . $stroke . '/><path d="M5 10v10h14V10" ' . $stroke . '/><path d="M10 20v-6h4v6" ' . $stroke . '/>',
		'grid'      => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5" ' . $stroke . '/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5" ' . $stroke . '/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5" ' . $stroke . '/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5" ' . $stroke . '/>',
		'chevron-down'  => '<path d="M6 9l6 6 6-6" ' . $stroke . '/>',
		'chevron-left'  => '<path d="M15 6l-6 6 6 6" ' . $stroke . '/>',
		'chevron-right' => '<path d="M9 6l6 6-6 6" ' . $stroke . '/>',
		'arrow-up'  => '<path d="M12 19V5M6 11l6-6 6 6" ' . $stroke . '/>',
		'truck'     => '<path d="M2 6h11v10H2zM13 10h4l3 3v3h-7" ' . $stroke . '/><circle cx="6" cy="17.5" r="1.8" ' . $stroke . '/><circle cx="17" cy="17.5" r="1.8" ' . $stroke . '/>',
		'check'     => '<path d="M5 12.5l4.5 4.5L19 7.5" ' . $stroke . '/>',
		'eye'       => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" ' . $stroke . '/><circle cx="12" cy="12" r="3" ' . $stroke . '/>',
		'shield'    => '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6l8-3Z" ' . $stroke . '/><path d="M8.5 12l2.5 2.5 4.5-5" ' . $stroke . '/>',
		'filter'    => '<path d="M4 6h16M7 12h10M10 18h4" ' . $stroke . '/>',
	);
}

/**
 * Build an inline SVG icon.
 *
 * Pass a label for icons that carry meaning on their own; leave it empty for
 * decorative icons sitting next to visible text, so screen readers skip them.
 *
 * @param string $name  Icon name from bashaer_icon_shapes().
 * @param string $class CSS classes for the svg element.
 * @param string $label Accessible label. Empty means decorative.
 * @return string
 */
function bashaer_get_icon( $name, $class = 'h-6 w-6', $label = '' ) {
	$shapes = bashaer_icon_shapes();

	if ( ! isset( $shapes[ $name ] ) ) {
		return '';
	}

	$attributes = '' === $label
		? ' aria-hidden="true" focusable="false"'
		: ' role="img" aria-label="' . esc_attr( $label ) . '"';

	$svg = sprintf(
		'<svg class="%1$s" width="24" height="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"%2$s>%3$s</svg>',
		esc_attr( $class ),
		$attributes,
		$shapes[ $name ]
	);

	return wp_kses( $svg, bashaer_svg_allowed_html() );
}

/**
 * Print an inline SVG icon.
 *
 * @param string $name  Icon name.
 * @param string $class CSS classes.
 * @param string $label Accessible label.
 */
function bashaer_icon( $name, $class = 'h-6 w-6', $label = '' ) {
	echo bashaer_get_icon( $name, $class, $label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in bashaer_get_icon().
}

/**
 * Build a wordmark badge used for payment and courier marks.
 *
 * These are neutral typographic placeholders, not official brand artwork.
 * Swap in the real vector assets before launch.
 *
 * @param string $text  Wordmark text.
 * @param string $label Accessible label.
 * @return string
 */
function bashaer_get_logo( $text, $label = '' ) {
	$label = '' === $label ? $text : $label;

	$svg = sprintf(
		'<svg class="h-7 w-auto" width="72" height="28" viewBox="0 0 72 28" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="%1$s"><rect x="0.75" y="0.75" width="70.5" height="26.5" rx="3" fill="none" stroke="currentColor" stroke-opacity="0.25"/><text x="36" y="18" text-anchor="middle" font-size="9" font-weight="700" letter-spacing="0.6" fill="currentColor">%2$s</text></svg>',
		esc_attr( $label ),
		esc_html( $text )
	);

	return wp_kses( $svg, bashaer_svg_allowed_html() );
}

/**
 * Print a wordmark badge.
 *
 * @param string $text  Wordmark text.
 * @param string $label Accessible label.
 */
function bashaer_logo( $text, $label = '' ) {
	echo bashaer_get_logo( $text, $label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in bashaer_get_logo().
}
