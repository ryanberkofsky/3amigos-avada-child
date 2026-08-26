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

/**
 * Amenity slugs -> admin-facing labels.
 *
 * Client-approved set of 8. Chosen for local-SEO value ("sports bar",
 * "watch the game", "free parking near me") plus the real amenities the
 * locations have. Keep it short: a wall of badges reads as noise and dilutes
 * the ones that matter.
 *
 * The terrasse is deliberately NOT here — it has its own field and its own
 * 3-state logic (see field_amigos_terrasse_status). Do not duplicate it.
 *
 * Adding or removing a slug means updating three places in step: this list,
 * avada_child_amenity_label() below, and $amenity_schema_names in
 * inc/schema-restaurant.php. A slug missing from either of the other two is
 * silently dropped from the page or the schema.
 */
function avada_child_amenity_choices() {
	return array(
		'tv_sports'   => 'TV / sports viewing — écrans, matchs',
		'live_music'  => 'Live music / DJ — musique live, DJ',
		'groups'      => 'Groups & private events — groupes, événements privés',
		'parking'     => 'Free parking — stationnement gratuit',
		'wifi'        => 'Free Wi-Fi — Wi-Fi gratuit',
		'accessible'  => 'Wheelchair accessible — accessible en fauteuil roulant',
		'kids'        => 'Kids welcome / kids menu — menu enfant',
		'takeout'     => 'Takeout & delivery — commande à emporter, livraison',
	);
}

/**
 * Amenities for a location, with a cross-language fallback.
 *
 * The field is set to COPY across translations, but that only fires when a
 * translation is saved. Existing translated posts (and any created before this
 * field existed) have nothing stored, which would leave the EN page showing no
 * amenities while FR shows them. So: read this post, and if it is empty fall
 * back to the default-language counterpart.
 *
 * @param int $id location post ID.
 * @return string[] amenity slugs.
 */
function avada_child_location_amenities( $id ) {
	$vals = (array) get_field( 'amenities', $id );
	$vals = array_values( array_filter( array_map( 'strval', $vals ) ) );
	if ( $vals ) {
		return $vals;
	}

	$default = apply_filters( 'wpml_default_language', null );
	if ( ! $default ) {
		return array();
	}
	$src = apply_filters( 'wpml_object_id', $id, 'restaurant-3-amigos', false, $default );
	if ( ! $src || (int) $src === (int) $id ) {
		return array();
	}
	$vals = (array) get_field( 'amenities', $src );
	return array_values( array_filter( array_map( 'strval', $vals ) ) );
}

/**
 * Public-facing amenity label in the current language.
 */
function avada_child_amenity_label( $slug, $en = false ) {
	$labels = array(
		'tv_sports'  => array( 'Écrans TV · sports',        'TV & sports viewing' ),
		'live_music' => array( 'Musique live · DJ',         'Live music & DJ' ),
		'groups'     => array( 'Groupes & événements',      'Groups & private events' ),
		'parking'    => array( 'Stationnement gratuit',     'Free parking' ),
		'wifi'       => array( 'Wi-Fi gratuit',             'Free Wi-Fi' ),
		'accessible' => array( 'Accessible en fauteuil',    'Wheelchair accessible' ),
		'kids'       => array( 'Menu enfant',               'Kids menu' ),
		'takeout'    => array( 'Emporter & livraison',      'Takeout & delivery' ),
	);
	if ( ! isset( $labels[ $slug ] ) ) {
		return $slug;
	}
	return $en ? $labels[ $slug ][1] : $labels[ $slug ][0];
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
					'key'          => 'field_amigos_amenities',
					'label'        => 'Amenities',
					'name'         => 'amenities',
					'type'         => 'checkbox',
					// Keys are stable slugs; the public labels are translated at render
					// time in avada_child_amenity_label(), so the admin-facing wording
					// here is bilingual on purpose and changing it does not affect the
					// front end.
					'choices'      => avada_child_amenity_choices(),
					'layout'       => 'vertical',
					// Whether a location has TVs or parking is a fact about the
					// building, not language-specific copy — so WPML COPIES this
					// value to the translation instead of asking staff to tick the
					// same boxes twice (and drift apart). 1 = copy.
					// Contrast terrasse_note, which is wording and stays translatable.
					'wpml_cf_preferences' => 1,
					'instructions' => 'Tick everything this location genuinely offers. These appear as badges on the location page and are emitted as LocalBusiness amenityFeature for SEO — so only tick what is actually true. The terrasse is handled by its own field above; do not duplicate it here.',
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
