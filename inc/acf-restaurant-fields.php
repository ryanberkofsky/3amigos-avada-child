<?php
/**
 * ACF fields for the restaurant-3-amigos CPT — location page content.
 *
 * Registered in code (no DB row) so they're version-controlled. Per-post
 * storage = WPML translation pairs (FR data on FR post, EN on EN post),
 * except gallery images / terrasse_status which are language-neutral.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'acf/init', 'avada_child_register_restaurant_fields' );

function avada_child_register_restaurant_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group(
		array(
			'key'    => 'group_amigos_location',
			'title'  => 'Page succursale — contenu',
			'fields' => array(
				array(
					'key'          => 'field_amigos_h1_descriptor',
					'label'        => 'H1 descriptor',
					'name'         => 'h1_descriptor',
					'type'         => 'text',
					'instructions' => 'Suffix after "3 Amigos [Location] — ". E.g. "Restaurant mexicain" / "Mexican Restaurant".',
				),
				array(
					'key'          => 'field_amigos_intro',
					'label'        => 'Intro paragraph',
					'name'         => 'intro',
					'type'         => 'textarea',
					'rows'         => 6,
					'instructions' => 'Unique per location (FR on the French post, EN on the English post). Blank lines start new paragraphs.',
				),
				array(
					'key'          => 'field_amigos_nearby',
					'label'        => 'Nearby areas served',
					'name'         => 'nearby_areas',
					'type'         => 'text',
					'instructions' => 'Comma-separated neighbourhoods/suburbs for local SEO. E.g. "Chomedey, Sainte-Dorothée, Vimont".',
				),
				array(
					'key'          => 'field_amigos_terrasse_status',
					'label'        => 'Terrasse status',
					'name'         => 'terrasse_status',
					'type'         => 'select',
					'choices'      => array(
						'has'                => 'Has a terrasse (✓)',
						'temporarily_closed' => 'Temporarily closed (neutral)',
						'none'               => 'No terrasse',
					),
					'default_value' => 'has',
					'ui'           => 1,
					'instructions' => 'Drives the terrasse note AND the LocalBusiness amenityFeature. Only "Has" makes a schema claim; the others are neutral (no claim).',
				),
				array(
					'key'          => 'field_amigos_terrasse_note',
					'label'        => 'Terrasse wording (optional)',
					'name'         => 'terrasse_note',
					'type'         => 'text',
					'instructions' => 'DISPLAY TEXT ONLY — safe to change seasonally, e.g. "Terrasse ouverte" in summer, "Terrasse fermée pour la saison" off-season. Leave blank to use the default wording for the status above. This text never touches the schema: the LocalBusiness amenityFeature is driven solely by "Terrasse status", so when the terrasse actually closes, change that SELECT too — not just this wording.',
					'conditional_logic' => array(
						array(
							array(
								'field'    => 'field_amigos_terrasse_status',
								'operator' => '!=',
								'value'    => 'none',
							),
						),
					),
				),
				array(
					'key'   => 'field_amigos_photo_exterior',
					'label' => 'Photo — exterior',
					'name'  => 'photo_exterior',
					'type'  => 'image',
					'return_format' => 'array',
					'preview_size'  => 'medium',
				),
				array(
					'key'   => 'field_amigos_photo_interior',
					'label' => 'Photo — interior',
					'name'  => 'photo_interior',
					'type'  => 'image',
					'return_format' => 'array',
					'preview_size'  => 'medium',
				),
				array(
					'key'   => 'field_amigos_photo_terrasse',
					'label' => 'Photo — terrasse',
					'name'  => 'photo_terrasse',
					'type'  => 'image',
					'return_format' => 'array',
					'preview_size'  => 'medium',
				),
				array(
					'key'   => 'field_amigos_photo_signature',
					'label' => 'Photo — signature dish',
					'name'  => 'photo_signature',
					'type'  => 'image',
					'return_format' => 'array',
					'preview_size'  => 'medium',
				),
				array(
					'key'          => 'field_amigos_video_url',
					'label'        => 'Video (YouTube / Vimeo URL)',
					'name'         => 'video_url',
					'type'         => 'oembed',
					'instructions' => 'Optional. Paste a YouTube/Vimeo URL to embed a location video (e.g. interior ambiance). Leave blank for none.',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'restaurant-3-amigos',
					),
				),
			),
			'menu_order'  => 5,
			'position'    => 'normal',
			'active'      => true,
			'description' => 'Location page content for the [amigos_location] component.',
		)
	);
}
