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
 * Read an ACF field on a location, falling back to the default-language post
 * when this translation has nothing stored.
 *
 * Location translations are separate posts with their own meta. Values that are
 * facts about the business rather than copy — the Google reviews URL, a menu
 * PDF, the amenities — are typically only filled in on the French post, which
 * would leave the English page silently missing a button. This keeps both
 * languages showing the same facts without asking staff to enter them twice.
 *
 * @param int    $id    location post ID.
 * @param string $field ACF field name.
 * @return mixed field value, or the default-language value, or null.
 */
function avada_child_loc_field( $id, $field ) {
	$val = get_field( $field, $id );
	if ( ! empty( $val ) ) {
		return $val;
	}
	$default = apply_filters( 'wpml_default_language', null );
	if ( ! $default ) {
		return $val;
	}
	$src = apply_filters( 'wpml_object_id', $id, 'restaurant-3-amigos', false, $default );
	if ( ! $src || (int) $src === (int) $id ) {
		return $val;
	}
	return get_field( $field, $src );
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
	$vals = (array) avada_child_loc_field( $id, 'amenities' );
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
					'key'          => 'field_amigos_local_menu_file',
					'label'        => "This location's own menu — PDF",
					'name'         => 'local_menu_file',
					'type'         => 'file',
					'return_format' => 'array',
					'mime_types'   => 'pdf',
					'instructions' => 'OPTIONAL. Only for a location with its own special menu. Upload the PDF and the location page button points here instead of the main menu. Leave blank and the button falls back to the main menu — no other setup needed.',
				),
				array(
					'key'          => 'field_amigos_local_menu_url',
					'label'        => "This location's own menu — link",
					'name'         => 'local_menu_url',
					'type'         => 'url',
					'instructions' => 'OPTIONAL alternative to the PDF above, for a special menu that lives on its own page. If BOTH are set the PDF wins.',
				),
				array(
					'key'          => 'field_amigos_google_reviews_url',
					'label'        => 'Google reviews URL',
					'name'         => 'google_reviews_url',
					'type'         => 'url',
					'instructions' => "This location's Google reviews page. Renders as a button on the location page.\n\nCURRENTLY INTERIM: these are Maps SEARCH links built from the business name + address. They resolve to the right listing, but a search can still be ambiguous. The final version should be each location's exact Place ID URL, taken from the client's Google Business Profile account:\n  https://www.google.com/maps/place/?q=place_id:PLACE_ID          (view the listing)\n  https://search.google.com/local/writereview?placeid=PLACE_ID     (leave a review)\nA Place ID points at one specific listing and cannot drift.\n\nLINK ONLY. Never copy review text, star ratings or review counts into the page or the schema — a hand-authored aggregateRating is a well-known cause of Google manual actions. If ratings are ever wanted on-page they must come from the Places API at runtime, with Google's attribution requirements met.",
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
