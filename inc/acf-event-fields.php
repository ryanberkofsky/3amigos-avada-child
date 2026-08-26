<?php
/**
 * ACF fields for The Events Calendar events — photo gallery + location scope.
 *
 * Registered in code (no DB row) so they stay version-controlled.
 *
 * WHY THIS EXISTS: TEC gives an event exactly ONE venue (_EventVenueID), so out
 * of the box an event cannot be shown at several locations, nor marked as a
 * brand-wide "all locations" event. These fields add that, without touching the
 * venue (which still describes where the event physically happens).
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'acf/init', 'avada_child_register_event_fields' );

function avada_child_register_event_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	acf_add_local_field_group(
		array(
			'key'    => 'group_amigos_event',
			'title'  => 'Événement — photos & succursales',
			'fields' => array(
				array(
					'key'          => 'field_amigos_event_scope',
					'label'        => 'Where does this event show?',
					'name'         => 'event_scope',
					'type'         => 'select',
					'choices'      => array(
						'all'      => 'All locations (brand-wide)',
						'specific' => 'Selected locations only',
					),
					'default_value' => 'all',
					'ui'           => 1,
					'instructions' => '"All locations" shows the event in the global events section AND on every location page. "Selected locations only" shows it globally too, but on the chosen location pages only.',
				),
				array(
					'key'          => 'field_amigos_event_locations',
					'label'        => 'Locations',
					'name'         => 'event_locations',
					'type'         => 'relationship',
					'post_type'    => array( 'restaurant-3-amigos' ),
					'filters'      => array( 'search' ),
					'return_format' => 'id',
					'instructions' => 'Pick one or more locations. Only used when the scope above is "Selected locations only".',
					'conditional_logic' => array(
						array(
							array(
								'field'    => 'field_amigos_event_scope',
								'operator' => '==',
								'value'    => 'specific',
							),
						),
					),
				),
				array(
					'key'          => 'field_amigos_event_gallery',
					'label'        => 'Event photos',
					'name'         => 'event_gallery',
					'type'         => 'gallery',
					'return_format' => 'array',
					'preview_size' => 'medium',
					'insert'       => 'append',
					'instructions' => 'Attach as many photos as you like. They travel with the event: they appear wherever the event is shown — the global events section and each location page it is tagged to. Photos are what turn a finished event into a recap, so they matter most for past events.',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'tribe_events',
					),
				),
			),
			'menu_order'  => 5,
			'position'    => 'normal',
			'active'      => true,
			'description' => 'Photo gallery and multi-location targeting for the [amigos_events] feed.',
		)
	);
}
