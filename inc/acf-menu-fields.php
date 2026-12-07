<?php
/**
 * ACF field group for the crawlable HTML menu.
 *
 * Registered in code (no DB row) so it's version-controlled and reversible.
 * Structure: sections (H2 categories) -> items (H3 dishes) with description,
 * price, dietary tags and an optional photo.
 *
 * WPML model: the field group is attached to BOTH the French (949) and
 * English (1927) Menu pages. Because ACF values are stored per-post, the
 * French menu lives on the French page and the English menu on the English
 * page — each edited independently. No acfml sub-field mapping required.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'acf/init', 'avada_child_register_menu_fields' );

function avada_child_register_menu_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group(
		array(
			'key'    => 'group_amigos_menu',
			'title'  => 'Menu — 3 Amigos',
			'fields' => array(
				array(
					'key'          => 'field_amigos_menu_intro',
					'label'        => 'Menu intro (optional)',
					'name'         => 'menu_intro',
					'type'         => 'textarea',
					'rows'         => 2,
					'instructions' => 'Short lead paragraph shown above the menu. Plain text.',
				),
				array(
					'key'          => 'field_amigos_menu_sections',
					'label'        => 'Menu sections',
					'name'         => 'menu_sections',
					'type'         => 'repeater',
					'instructions' => 'Each section is a menu category (rendered as an H2).',
					'layout'       => 'block',
					'button_label' => 'Add section',
					'sub_fields'   => array(
						array(
							'key'      => 'field_amigos_section_name',
							'label'    => 'Section name',
							'name'     => 'section_name',
							'type'     => 'text',
							'required' => 1,
							'wrapper'  => array( 'width' => '50' ),
						),
						array(
							'key'     => 'field_amigos_section_anchor',
							'label'   => 'Anchor slug (optional)',
							'name'    => 'section_anchor',
							'type'    => 'text',
							'wrapper' => array( 'width' => '50' ),
							'instructions' => 'Used for in-page links (#tacos). Auto-generated from the name if left blank.',
						),
						array(
							'key'           => 'field_amigos_section_category',
							'label'         => 'Category page',
							'name'          => 'section_category',
							'type'          => 'select',
							'instructions'  => 'Which menu page shows this section (Food / Drinks / Kids). Empty = Food.',
							'choices'       => array(
								'food'   => 'Food / Bouffe',
								'drinks' => 'Drinks / Boissons',
								'kids'   => 'Kids / Enfants',
							),
							'allow_null'    => 1,
							'default_value' => '',
							'return_format' => 'value',
							'ui'            => 0,
						),
						array(
							'key'   => 'field_amigos_section_desc',
							'label' => 'Section description (optional)',
							'name'  => 'section_description',
							'type'  => 'textarea',
							'rows'  => 2,
						),
						array(
							'key'          => 'field_amigos_section_items',
							'label'        => 'Dishes',
							'name'         => 'items',
							'type'         => 'repeater',
							'layout'       => 'table',
							'button_label' => 'Add dish',
							'sub_fields'   => array(
								array(
									'key'      => 'field_amigos_item_name',
									'label'    => 'Dish name',
									'name'     => 'item_name',
									'type'     => 'text',
									'required' => 1,
								),
								array(
									'key'   => 'field_amigos_item_desc',
									'label' => 'Description',
									'name'  => 'item_description',
									'type'  => 'textarea',
									'rows'  => 2,
								),
								array(
									'key'          => 'field_amigos_item_price',
									'label'        => 'Price',
									'name'         => 'item_price',
									'type'         => 'text',
									'instructions' => 'Number only where possible, e.g. 14.95. Free text (e.g. "MP") is allowed but only numeric prices go into schema.',
									'wrapper'      => array( 'width' => '18' ),
								),
								array(
									'key'          => 'field_amigos_item_diet_note',
									'label'        => 'Diet / allergen note',
									'name'         => 'item_diet_note',
									'type'         => 'text',
									'instructions' => 'Customer-facing note (e.g. gluten-sensitive option, may contain nuts). Shown as a note on the item — NOT a schema suitableForDiet claim.',
								),
								array(
									'key'     => 'field_amigos_item_tags',
									'label'   => 'Tags',
									'name'    => 'item_tags',
									'type'    => 'checkbox',
									'choices' => array(
										'vegetarien'  => 'Végétarien',
										'vegan'       => 'Végane',
										'epice'       => 'Épicé',
										'sans_gluten' => 'Sans gluten',
										'populaire'   => 'Populaire',
									),
									'layout'  => 'vertical',
								),
								array(
									'key'          => 'field_amigos_item_image',
									'label'        => 'Photo (optional)',
									'name'         => 'item_image',
									'type'         => 'image',
									'return_format' => 'array',
									'preview_size' => 'thumbnail',
									'library'      => 'all',
								),
							),
						),
					),
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'page',
						'operator' => '==',
						'value'    => '949',
					),
				),
				array(
					array(
						'param'    => 'page',
						'operator' => '==',
						'value'    => '1927',
					),
				),
			),
			'menu_order'    => 0,
			'position'      => 'normal',
			'style'         => 'default',
			'active'        => true,
			'description'   => 'Structured menu data for 3 Amigos. Rendered on the front end via the [amigos_menu] shortcode with Menu/MenuSection/MenuItem schema.',
		)
	);
}
