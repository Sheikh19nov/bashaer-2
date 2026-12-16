<?php
/**
 * ACF field groups for wholesale lots.
 *
 * Skipped entirely when ACF is not active. See bashaer_boot().
 *
 * @package Bashaer
 */

namespace Bashaer\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Registers local ACF field groups.
 */
class Acf_Fields {

	/**
	 * Register hooks. No work on construction.
	 */
	public function hooks() {
		add_action( 'acf/init', array( $this, 'register_field_groups' ) );
	}

	/**
	 * Register local field groups. Free ACF only.
	 */
	public function register_field_groups() {
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}

		acf_add_local_field_group( $this->lot_details_group() );
	}

	/**
	 * Lot details group for wholesale_lot.
	 *
	 * @return array
	 */
	private function lot_details_group() {
		$conditions = Cpt_Wholesale_Lot::conditions();
		$statuses   = Cpt_Wholesale_Lot::statuses();

		return array(
			'key'                   => 'group_bashaer_lot_details',
			'title'                 => 'Lot details',
			'fields'                => array(
				array(
					'key'           => 'field_bsh_lot_ref',
					'label'         => __( 'Reference', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_REF,
					'type'          => 'text',
					'required'      => 0,
					'placeholder'   => 'LOT-2026-014',
					'maxlength'     => 40,
					'instructions'  => __( 'Leave blank to auto-assign LOT-YEAR-NNN on first save.', 'bashaer' ),
				),
				array(
					'key'           => 'field_bsh_lot_video',
					'label'         => __( 'Video', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_VIDEO,
					'type'          => 'file',
					'required'      => 0,
					'return_format' => 'id',
					'library'       => 'all',
					'mime_types'    => 'mp4,webm,mov',
					'instructions'  => __( 'MP4, WebM or MOV. Hostinger upload limit is 64MB — keep the file under that.', 'bashaer' ),
				),
				array(
					'key'           => 'field_bsh_lot_image_1',
					'label'         => __( 'Image 1', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_IMAGE_1,
					'type'          => 'image',
					'required'      => 1,
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'library'       => 'all',
					'mime_types'    => 'jpg,jpeg,png,webp',
				),
				array(
					'key'           => 'field_bsh_lot_image_2',
					'label'         => __( 'Image 2', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_IMAGE_2,
					'type'          => 'image',
					'required'      => 0,
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'library'       => 'all',
					'mime_types'    => 'jpg,jpeg,png,webp',
				),
				array(
					'key'           => 'field_bsh_lot_image_3',
					'label'         => __( 'Image 3', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_IMAGE_3,
					'type'          => 'image',
					'required'      => 0,
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'library'       => 'all',
					'mime_types'    => 'jpg,jpeg,png,webp',
				),
				array(
					'key'           => 'field_bsh_lot_image_4',
					'label'         => __( 'Image 4', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_IMAGE_4,
					'type'          => 'image',
					'required'      => 0,
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'library'       => 'all',
					'mime_types'    => 'jpg,jpeg,png,webp',
				),
				array(
					'key'           => 'field_bsh_lot_price',
					'label'         => __( 'Price', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_PRICE,
					'type'          => 'number',
					'required'      => 1,
					'min'           => 0,
					'step'          => 1,
					'prepend'       => 'Rs',
				),
				array(
					'key'           => 'field_bsh_lot_unit_price',
					'label'         => __( 'Unit price', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_UNIT_PRICE,
					'type'          => 'number',
					'required'      => 0,
					'min'           => 0,
					'step'          => 1,
					'prepend'       => 'Rs',
					'instructions'  => __( 'Optional price per pair.', 'bashaer' ),
				),
				array(
					'key'           => 'field_bsh_lot_quantity',
					'label'         => __( 'Quantity', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_QUANTITY,
					'type'          => 'number',
					'required'      => 1,
					'min'           => 0,
					'step'          => 1,
				),
				array(
					'key'           => 'field_bsh_lot_sizes',
					'label'         => __( 'Sizes', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_SIZES,
					'type'          => 'text',
					'required'      => 0,
					'placeholder'   => '36-41 mixed',
				),
				array(
					'key'           => 'field_bsh_lot_condition',
					'label'         => __( 'Condition', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_CONDITION,
					'type'          => 'select',
					'required'      => 0,
					'choices'       => $conditions,
					'allow_null'    => 1,
					'ui'            => 0,
				),
				array(
					'key'           => 'field_bsh_lot_status',
					'label'         => __( 'Status', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_STATUS,
					'type'          => 'button_group',
					'required'      => 1,
					'choices'       => $statuses,
					'default_value' => Cpt_Wholesale_Lot::STATUS_AVAILABLE,
					'return_format' => 'value',
					'layout'        => 'horizontal',
				),
				array(
					'key'           => 'field_bsh_lot_notes',
					'label'         => __( 'Notes', 'bashaer' ),
					'name'          => Cpt_Wholesale_Lot::META_NOTES,
					'type'          => 'textarea',
					'required'      => 0,
					'rows'          => 4,
					'instructions'  => __( 'Shown to approved buyers only. Never printed for guests.', 'bashaer' ),
				),
			),
			'location'              => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => Cpt_Wholesale_Lot::POST_TYPE,
					),
				),
			),
			'menu_order'            => 0,
			'position'              => 'normal',
			'style'                 => 'default',
			'label_placement'       => 'top',
			'instruction_placement' => 'label',
			'active'                => true,
			'show_in_rest'          => 0,
		);
	}
}
