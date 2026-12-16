<?php
/**
 * Customizer controls for the homepage sections.
 *
 * Hero and editorial content is authored here rather than hardcoded. Values are
 * theme mods, so they are scoped to this theme and will not follow a theme
 * switch.
 *
 * @package Bashaer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defaults for every homepage setting, in one place.
 *
 * @return array<string, string|int>
 */
function bashaer_home_defaults() {
	return array(
		'bashaer_hero_image'           => 0,
		'bashaer_hero_headline'        => __( 'Branded shoes from ₨6,500', 'bashaer' ),
		'bashaer_hero_button_label'    => __( 'Shop the drop', 'bashaer' ),
		'bashaer_hero_button_url'      => '',
		'bashaer_editorial_image'      => 0,
		'bashaer_editorial_heading'    => __( 'One pair. Then it is gone.', 'bashaer' ),
		'bashaer_editorial_copy'       => __( 'Authentic Nike, Puma, Vans, New Balance and more, sourced as export surplus. Not factory seconds and not copies. One pair per style.', 'bashaer' ),
		'bashaer_editorial_link_label' => __( 'About House of Brands', 'bashaer' ),
		'bashaer_editorial_link_url'   => '',
	);
}

/**
 * Read a homepage setting, falling back to its default.
 *
 * @param string $key Setting key.
 * @return string|int
 */
function bashaer_home_mod( $key ) {
	$defaults = bashaer_home_defaults();
	$default  = $defaults[ $key ] ?? '';

	return get_theme_mod( $key, $default );
}

/**
 * Register the homepage panel and its controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function bashaer_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'bashaer_home',
		array(
			'title'       => __( 'Homepage', 'bashaer' ),
			'description' => __( 'Content for the homepage hero and editorial band.', 'bashaer' ),
			'priority'    => 20,
		)
	);

	/* ---------------------------------------------------------------
	 * Hero
	 * --------------------------------------------------------------- */

	$wp_customize->add_section(
		'bashaer_hero',
		array(
			'title' => __( 'Hero', 'bashaer' ),
			'panel' => 'bashaer_home',
		)
	);

	$wp_customize->add_setting(
		'bashaer_hero_image',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'bashaer_hero_image',
			array(
				'label'       => __( 'Hero image', 'bashaer' ),
				'description' => __( 'Lifestyle photo, at least 1600px wide. Add a second and third image to turn the hero into a carousel.', 'bashaer' ),
				'section'     => 'bashaer_hero',
				'mime_type'   => 'image',
			)
		)
	);

	foreach ( array( 2, 3 ) as $bashaer_hero_index ) {
		$bashaer_hero_key = 'bashaer_hero_image_' . $bashaer_hero_index;

		$wp_customize->add_setting(
			$bashaer_hero_key,
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				$bashaer_hero_key,
				array(
					'label'     => sprintf(
						/* translators: %d: slide number. */
						__( 'Hero image %d', 'bashaer' ),
						$bashaer_hero_index
					),
					'section'   => 'bashaer_hero',
					'mime_type' => 'image',
				)
			)
		);
	}

	$wp_customize->add_setting(
		'bashaer_hero_headline',
		array(
			'default'           => bashaer_home_defaults()['bashaer_hero_headline'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'bashaer_hero_headline',
		array(
			'label'   => __( 'Headline', 'bashaer' ),
			'section' => 'bashaer_hero',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'bashaer_hero_button_label',
		array(
			'default'           => bashaer_home_defaults()['bashaer_hero_button_label'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'bashaer_hero_button_label',
		array(
			'label'   => __( 'Button label', 'bashaer' ),
			'section' => 'bashaer_hero',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'bashaer_hero_button_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'bashaer_hero_button_url',
		array(
			'label'       => __( 'Button link', 'bashaer' ),
			'description' => __( 'Leave empty to link to the shop.', 'bashaer' ),
			'section'     => 'bashaer_hero',
			'type'        => 'url',
		)
	);

	/* ---------------------------------------------------------------
	 * Editorial band
	 * --------------------------------------------------------------- */

	$wp_customize->add_section(
		'bashaer_editorial',
		array(
			'title' => __( 'Editorial band', 'bashaer' ),
			'panel' => 'bashaer_home',
		)
	);

	$wp_customize->add_setting(
		'bashaer_editorial_image',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'bashaer_editorial_image',
			array(
				'label'     => __( 'Image', 'bashaer' ),
				'section'   => 'bashaer_editorial',
				'mime_type' => 'image',
			)
		)
	);

	$wp_customize->add_setting(
		'bashaer_editorial_heading',
		array(
			'default'           => bashaer_home_defaults()['bashaer_editorial_heading'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'bashaer_editorial_heading',
		array(
			'label'   => __( 'Heading', 'bashaer' ),
			'section' => 'bashaer_editorial',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'bashaer_editorial_copy',
		array(
			'default'           => bashaer_home_defaults()['bashaer_editorial_copy'],
			'sanitize_callback' => 'sanitize_textarea_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'bashaer_editorial_copy',
		array(
			'label'   => __( 'Copy', 'bashaer' ),
			'section' => 'bashaer_editorial',
			'type'    => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'bashaer_editorial_link_label',
		array(
			'default'           => bashaer_home_defaults()['bashaer_editorial_link_label'],
			'sanitize_callback' => 'sanitize_text_field',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'bashaer_editorial_link_label',
		array(
			'label'   => __( 'Link label', 'bashaer' ),
			'section' => 'bashaer_editorial',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'bashaer_editorial_link_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'bashaer_editorial_link_url',
		array(
			'label'       => __( 'Link URL', 'bashaer' ),
			'description' => __( 'Leave empty to link to the About page.', 'bashaer' ),
			'section'     => 'bashaer_editorial',
			'type'        => 'url',
		)
	);

	$wp_customize->add_section(
		'bashaer_contact',
		array(
			'title' => __( 'WhatsApp', 'bashaer' ),
			'panel' => 'bashaer_home',
		)
	);

	$wp_customize->add_setting(
		'bashaer_whatsapp_number',
		array(
			'default'           => '923338357036',
			'sanitize_callback' => 'bashaer_sanitize_whatsapp_number',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'bashaer_whatsapp_number',
		array(
			'label'       => __( 'WhatsApp number', 'bashaer' ),
			'description' => __( 'Digits only. 03338357036 is stored as 923338357036. Used by the product button, the footer link and the floating button.', 'bashaer' ),
			'section'     => 'bashaer_contact',
			'type'        => 'text',
		)
	);
}
add_action( 'customize_register', 'bashaer_customize_register' );

/**
 * Keep only digits in the WhatsApp number.
 *
 * @param mixed $value Raw setting.
 * @return string
 */
function bashaer_sanitize_whatsapp_number( $value ) {
	return preg_replace( '/\D/', '', (string) $value );
}

/**
 * Replace the old leather homepage sentences if they are still saved.
 *
 * Defaults only apply when a mod has never been saved, so a site that already
 * stored "Leather that lasts" would keep it.
 */
function bashaer_replace_legacy_home_copy() {
	if ( get_option( 'bashaer_home_copy_version' ) === 'sneakers-3' ) {
		return;
	}

	$replacements = array(
		'bashaer_hero_headline'     => array(
			'Leather that lasts' => 'Branded shoes from ₨6,500',
			'Original brand leftovers from ₨6,500 · COD nationwide' => 'Branded shoes from ₨6,500',
		),
		'bashaer_hero_button_label' => array(
			'Shop new arrivals' => 'Shop the drop',
		),
		'bashaer_editorial_heading' => array(
			'Made to be worn in' => 'One pair. Then it is gone.',
		),
		'bashaer_editorial_copy'    => array(
			'Full-grain leather, stitched by hand in Karachi. Every pair softens to your shape and only looks better for it.' => 'Authentic Nike, Puma, Vans, New Balance and more, sourced as export surplus. Not factory seconds and not copies. One pair per style.',
		),
		'bashaer_editorial_link_label' => array(
			'Read our story' => 'About House of Brands',
		),
	);

	foreach ( $replacements as $key => $map ) {
		$current = get_theme_mod( $key, null );

		if ( ! is_string( $current ) || ! isset( $map[ $current ] ) ) {
			continue;
		}

		set_theme_mod( $key, $map[ $current ] );
	}

	$number = get_theme_mod( 'bashaer_whatsapp_number', null );

	if ( null === $number || '923001234567' === $number || '' === $number ) {
		set_theme_mod( 'bashaer_whatsapp_number', '923338357036' );
	}

	update_option( 'bashaer_home_copy_version', 'sneakers-3', false );
}
add_action( 'init', 'bashaer_replace_legacy_home_copy' );
