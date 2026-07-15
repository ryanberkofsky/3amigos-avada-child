<?php
/**
 * Extra ACF fields for the restaurant-3-amigos CPT.
 *
 * Adds a "terrasse" (outdoor seating) true/false used to emit an
 * amenityFeature in the Restaurant schema. Registered in code (no DB row).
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
			'key'    => 'group_amigos_restaurant_extra',
			'title'  => 'Détails SEO — Succursale',
			'fields' => array(
				array(
					'key'          => 'field_amigos_terrasse',
					'label'        => 'Terrasse',
					'name'         => 'terrasse',
					'type'         => 'true_false',
					'instructions' => 'Cette succursale a-t-elle une terrasse ? Utilisé pour le schéma (amenityFeature).',
					'ui'           => 1,
					'default_value' => 0,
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
			'position'    => 'side',
			'active'      => true,
			'description' => 'Extra location attributes for schema output.',
		)
	);
}
