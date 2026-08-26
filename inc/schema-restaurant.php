<?php
/**
 * Restaurant / LocalBusiness JSON-LD for single location pages.
 *
 * Emits one Restaurant node per single `restaurant-3-amigos` page, built
 * entirely from existing ACF fields. Standalone block (not merged into the
 * Yoast graph). Yoast still emits its WebPage/Organization graph on the same
 * page — no Restaurant conflict.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_head', 'avada_child_restaurant_schema', 20 );

/**
 * Pull a URL out of an ACF link field (array) or plain string. '' if none/#.
 */
function avada_child_link_url( $value ) {
	if ( is_array( $value ) ) {
		$value = isset( $value['url'] ) ? $value['url'] : '';
	}
	$value = trim( (string) $value );
	if ( '' === $value || '#' === $value ) {
		return '';
	}
	return $value;
}

/**
 * Normalize a Quebec phone string to +1-XXX-XXX-XXXX. '' if not 10 digits.
 */
function avada_child_normalize_phone( $raw ) {
	$digits = preg_replace( '/\D/', '', (string) $raw );
	if ( strlen( $digits ) === 11 && $digits[0] === '1' ) {
		$digits = substr( $digits, 1 );
	}
	if ( strlen( $digits ) !== 10 ) {
		return '';
	}
	return '+1-' . substr( $digits, 0, 3 ) . '-' . substr( $digits, 3, 3 ) . '-' . substr( $digits, 6 );
}

/**
 * Parse a full address string into structured parts.
 * Prefers a parsed city (more accurate than the ville field for off-island
 * sites, e.g. Pointe-Claire vs "Montréal").
 */
function avada_child_parse_address( $adr, $ville_fallback = '' ) {
	// Collapse ASCII whitespace AND Unicode separators (U+00A0 no-break space,
	// U+2028 line separator, U+2029 paragraph separator) that leak in from the
	// editor and would otherwise survive trim() into the city/street.
	$adr = preg_replace( '/[\x{00A0}\x{2028}\x{2029}\s]+/u', ' ', (string) $adr );
	$adr = trim( $adr );
	$ville_fallback = trim( preg_replace( '/[\x{00A0}\x{2028}\x{2029}\s]+/u', ' ', (string) $ville_fallback ) );
	$postal = '';
	if ( preg_match( '/([A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d)/', $adr, $m ) ) {
		$postal = strtoupper( trim( $m[1] ) );
	}
	// Strip postal + province token to isolate street + city.
	$work = $adr;
	if ( '' !== $postal ) {
		$work = str_ireplace( $postal, '', $work );
	}
	$work = preg_replace( '/,?\s*(QC|Qu[ée]bec)\s*/i', ',', $work );
	$parts = array_values( array_filter( array_map( 'trim', explode( ',', $work ) ), 'strlen' ) );

	$street = isset( $parts[0] ) ? $parts[0] : '';
	$city   = count( $parts ) >= 2 ? end( $parts ) : $ville_fallback;
	if ( '' === $city ) {
		$city = $ville_fallback;
	}

	return array(
		'street'  => $street,
		'city'    => $city,
		'region'  => 'QC',
		'postal'  => $postal,
		'country' => 'CA',
	);
}

/**
 * Parse an ACF "horraire" value into ['opens','closes'] in 24h HH:MM.
 * Handles both the French 24h format ("11h00 – 23h30") and the English
 * 12h am/pm format ("11:00 am – 10:00 pm"). Returns null if closed/unparseable.
 */
function avada_child_parse_hours( $raw ) {
	$raw = strtolower( trim( (string) $raw ) );
	if ( '' === $raw || preg_match( '/ferm|closed/', $raw ) ) {
		return null;
	}
	// Each time token: hour, separator (h or :), minutes, optional am/pm.
	if ( ! preg_match_all( '/(\d{1,2})\s*[h:]\s*(\d{2})\s*(am|pm)?/', $raw, $m, PREG_SET_ORDER ) ) {
		return null;
	}
	if ( count( $m ) < 2 ) {
		return null;
	}
	$to24 = function ( $tok ) {
		$h = (int) $tok[1];
		$min = (int) $tok[2];
		$mer = isset( $tok[3] ) ? $tok[3] : '';
		if ( 'pm' === $mer && $h < 12 ) {
			$h += 12;
		} elseif ( 'am' === $mer && 12 === $h ) {
			$h = 0;
		}
		return sprintf( '%02d:%02d', $h % 24, $min );
	};
	return array( $to24( $m[0] ), $to24( $m[1] ) );
}

function avada_child_restaurant_schema() {
	if ( ! is_singular( 'restaurant-3-amigos' ) || ! function_exists( 'get_field' ) ) {
		return;
	}

	$id = get_the_ID();
	$permalink = get_permalink( $id );

	// Language of the current request (reliable on a single post page) +
	// matching menu page (949 FR / 1927 EN).
	$lang = apply_filters( 'wpml_current_language', null );
	$menu_page = apply_filters( 'wpml_object_id', 949, 'page', true, $lang ? $lang : null );
	$menu_url  = $menu_page ? get_permalink( $menu_page ) : '';

	// Core fields.
	$name  = get_field( 'nom_du_restaurant', $id );
	$name  = $name ? '3 Amigos ' . $name : get_the_title( $id );
	$adr   = get_field( 'adresse', $id );
	if ( ! $adr ) {
		$adr = get_field( 'adresse_complete', $id );
	}
	$addr  = avada_child_parse_address( $adr, (string) get_field( 'ville_du_restaurant', $id ) );
	$phone = avada_child_normalize_phone( get_field( 'numero_de_telephone', $id ) );
	$lat   = get_field( 'Latitude', $id );
	$lng   = get_field( 'longitude', $id );

	// Image: ACF featured_image (attachment id) or the post thumbnail.
	$image = '';
	$fimg  = get_field( 'featured_image', $id );
	if ( is_array( $fimg ) && ! empty( $fimg['url'] ) ) {
		$image = $fimg['url'];
	} elseif ( is_numeric( $fimg ) ) {
		$image = wp_get_attachment_image_url( (int) $fimg, 'large' );
	}
	if ( ! $image ) {
		$image = get_the_post_thumbnail_url( $id, 'large' );
	}

	// --- Assemble the Restaurant node ---
	$node = array(
		'@context'      => 'https://schema.org',
		'@type'         => 'Restaurant',
		'@id'           => $permalink . '#restaurant',
		'name'          => $name,
		'url'           => $permalink,
		'servesCuisine' => 'Mexican',
		'priceRange'    => '$$',
	);

	$address = array( '@type' => 'PostalAddress', 'addressCountry' => 'CA', 'addressRegion' => 'QC' );
	if ( $addr['street'] ) { $address['streetAddress'] = $addr['street']; }
	if ( $addr['city'] ) { $address['addressLocality'] = $addr['city']; }
	if ( $addr['postal'] ) { $address['postalCode'] = $addr['postal']; }
	$node['address'] = $address;

	if ( $lat && $lng ) {
		$node['geo'] = array(
			'@type'     => 'GeoCoordinates',
			'latitude'  => (float) $lat,
			'longitude' => (float) $lng,
		);
	}
	if ( $phone ) { $node['telephone'] = $phone; }
	if ( $image ) { $node['image'] = $image; }
	if ( $menu_url ) { $node['hasMenu'] = $menu_url; }

	// Opening hours from the 7 per-day fields.
	$day_map = array(
		'lundi' => 'Monday', 'mardi' => 'Tuesday', 'mercredi' => 'Wednesday',
		'jeudi' => 'Thursday', 'vendredi' => 'Friday', 'samedi' => 'Saturday',
		'dimanche' => 'Sunday',
	);
	$hours = array();
	foreach ( $day_map as $fr => $en ) {
		$parsed = avada_child_parse_hours( get_field( 'horraire_-_' . $fr, $id ) );
		if ( $parsed ) {
			$hours[] = array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => 'https://schema.org/' . $en,
				'opens'     => $parsed[0],
				'closes'    => $parsed[1],
			);
		}
	}
	if ( $hours ) { $node['openingHoursSpecification'] = $hours; }

	// amenityFeature: terrasse + the per-location amenities checkboxes.
	// Every entry here is a factual claim about the business, so ONLY ticked
	// amenities are emitted — nothing is asserted false, and nothing is inferred.
	$features = array();

	// Terrace. Only "has" makes a claim; "temporarily_closed" and "none" stay
	// neutral (no amenity emitted either way).
	if ( 'has' === get_field( 'terrasse_status', $id ) ) {
		$features[] = array(
			'@type' => 'LocationFeatureSpecification',
			'name'  => ( 'en' === $lang ) ? 'Outdoor seating' : 'Terrasse',
			'value' => true,
		);
	}

	$amenity_schema_names = array(
		'tv_sports'  => array( 'Télévision · sports',     'Television / sports viewing' ),
		'live_music' => array( 'Musique live',            'Live music' ),
		'groups'     => array( 'Groupes & événements',    'Groups and private events' ),
		'parking'    => array( 'Stationnement gratuit',   'Free parking' ),
		'wifi'       => array( 'Wi-Fi gratuit',           'Free Wi-Fi' ),
		'accessible' => array( 'Accès fauteuil roulant',  'Wheelchair accessible' ),
		'kids'       => array( 'Menu enfant',             'Kids menu' ),
		'takeout'    => array( 'Emporter & livraison',    'Takeout and delivery' ),
	);
	$amenity_slugs = function_exists( 'avada_child_location_amenities' )
		? avada_child_location_amenities( $id )   // same cross-language fallback as the page
		: (array) get_field( 'amenities', $id );
	foreach ( $amenity_slugs as $slug ) {
		if ( isset( $amenity_schema_names[ $slug ] ) ) {
			$features[] = array(
				'@type' => 'LocationFeatureSpecification',
				'name'  => ( 'en' === $lang ) ? $amenity_schema_names[ $slug ][1] : $amenity_schema_names[ $slug ][0],
				'value' => true,
			);
		}
	}

	if ( $features ) {
		// Keep the single-item shape schema.org consumers already saw.
		$node['amenityFeature'] = ( 1 === count( $features ) ) ? $features[0] : $features;
	}

	// Reservations + delivery/order actions.
	$actions = array();
	$reserve = avada_child_link_url( get_field( 'lien_pour_reserver', $id ) );
	if ( $reserve ) {
		$node['acceptsReservations'] = true;
		$actions[] = array(
			'@type'  => 'ReserveAction',
			'target' => array( '@type' => 'EntryPoint', 'urlTemplate' => $reserve ),
		);
	}
	foreach ( array( 'uber_eats', 'doordash', 'skip', 'alce_' ) as $field ) {
		$url = avada_child_link_url( get_field( $field, $id ) );
		if ( $url ) {
			$actions[] = array(
				'@type'  => 'OrderAction',
				'target' => array( '@type' => 'EntryPoint', 'urlTemplate' => $url ),
			);
		}
	}
	if ( $actions ) { $node['potentialAction'] = $actions; }

	echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}
