<?php
/**
 * [amigos_location] — single-location page component for restaurant-3-amigos.
 *
 * Renders (from ACF + existing fields, all in the child theme):
 *   H1 · intro · photo gallery · visible address/hours/phone · embedded map ·
 *   terrasse note (3-state aware) · nearby-areas · per-location events feed · CTA.
 * Graceful with empty fields; language-aware (FR default / EN). The Restaurant/
 * LocalBusiness JSON-LD stays in schema-restaurant.php — untouched here.
 *
 * Usage: drop [amigos_location] into the shared Avada "Succursale" layout.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'amigos_location', 'avada_child_render_location' );

function avada_child_loc_link_url( $value ) {
	if ( is_array( $value ) ) {
		$value = isset( $value['url'] ) ? $value['url'] : '';
	}
	$value = trim( (string) $value );
	return ( '' === $value || '#' === $value ) ? '' : $value;
}

function avada_child_render_location( $atts ) {
	$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'amigos_location' );
	$id      = $atts['id'] ? absint( $atts['id'] ) : get_the_ID();
	if ( ! $id || 'restaurant-3-amigos' !== get_post_type( $id ) || ! function_exists( 'get_field' ) ) {
		return '';
	}

	$lang = apply_filters( 'wpml_current_language', null );
	$en   = ( 'en' === $lang );
	$t = function ( $fr, $ens ) use ( $en ) { return $en ? $ens : $fr; };

	$nom        = get_field( 'nom_du_restaurant', $id );
	$descriptor = get_field( 'h1_descriptor', $id );
	$intro      = (string) get_field( 'intro', $id );
	$nearby     = trim( (string) get_field( 'nearby_areas', $id ) );
	$terrasse   = get_field( 'terrasse_status', $id );
	$adresse    = trim( preg_replace( '/[\x{00A0}\x{2028}\x{2029}]+/u', ' ', (string) get_field( 'adresse', $id ) ) );
	$phone_raw  = trim( (string) get_field( 'numero_de_telephone', $id ) );
	$phone_link = avada_child_loc_link_url( get_field( 'link_telephone', $id ) );
	$lat        = get_field( 'Latitude', $id );
	$lng        = get_field( 'longitude', $id );

	$terrasse_note = trim( (string) get_field( 'terrasse_note', $id ) );

	ob_start();
	echo '<div class="amigos-loc">';

	// --- Hero: eyebrow + H1 + greca + intro ---
	echo '<header class="amigos-loc__hero">';
	if ( $descriptor ) {
		echo '<p class="amigos-loc__eyebrow">' . esc_html( $descriptor ) . '</p>';
	}
	// H1 text is unchanged ("3 Amigos [Location] — [descriptor]"); only the
	// descriptor is ALSO surfaced as a styled eyebrow above it.
	$h1 = '3 Amigos ' . $nom . ( $descriptor ? ' — ' . $descriptor : '' );
	echo '<h1 class="amigos-loc__title">' . esc_html( $h1 ) . '</h1>';
	echo '<div class="amigos-loc__greca" role="presentation"></div>';

	// --- Intro (paragraphs on blank lines) ---
	if ( '' !== trim( $intro ) ) {
		echo '<div class="amigos-loc__intro">';
		foreach ( preg_split( '/\n\s*\n/', trim( $intro ) ) as $para ) {
			echo '<p>' . esc_html( trim( $para ) ) . '</p>';
		}
		echo '</div>';
	}
	echo '</header>';

	// --- Photo gallery (only images that are set) ---
	$gallery = array(
		'photo_exterior'  => $t( 'Extérieur', 'Exterior' ),
		'photo_interior'  => $t( 'Intérieur', 'Interior' ),
		'photo_terrasse'  => $t( 'Terrasse', 'Terrace' ),
		'photo_signature' => $t( 'Notre plat signature', 'Our signature dish' ),
	);
	$shots = array();
	foreach ( $gallery as $field => $label ) {
		$img = get_field( $field, $id );
		if ( is_array( $img ) && ! empty( $img['sizes']['large'] ) ) {
			$shots[] = array( 'url' => $img['sizes']['large'], 'alt' => $img['alt'] ? $img['alt'] : $label );
		}
	}
	$video  = get_field( 'video_url', $id ); // oEmbed HTML when a URL is set
	$review = ( 0 === (int) get_option( 'blog_public', 1 ) ); // staging/review only
	if ( $shots || $video ) {
		echo '<ul class="amigos-loc__gallery">';
		// Video slot: embed when a URL is set (no placeholder tile — keeps the
		// four photo slots on a single row).
		if ( $video ) {
			echo '<li class="amigos-loc__video">' . $video . '</li>';
		}
		foreach ( $shots as $s ) {
			echo '<li><img src="' . esc_url( $s['url'] ) . '" alt="' . esc_attr( $s['alt'] ) . '" loading="lazy" /></li>';
		}
		echo '</ul>';
	}

	// --- Info: address / hours / phone + map ---
	echo '<div class="amigos-loc__info">';
	echo '<div class="amigos-loc__details">';

	echo '<div class="amigos-loc__block"><h2>' . esc_html( $t( 'Adresse', 'Address' ) ) . '</h2>';
	echo '<p class="amigos-loc__address">' . nl2br( esc_html( $adresse ) ) . '</p>';

	// Terrasse badge. The WORDING is editable per location (terrasse_note) so it
	// can be swapped seasonally from wp-admin with no code change; when it is
	// blank we fall back to a default per status. The SCHEMA claim lives in
	// schema-restaurant.php and is driven only by terrasse_status, so editing
	// this text can never contradict or break the structured data.
	if ( in_array( $terrasse, array( 'has', 'temporarily_closed' ), true ) ) {
		$default_note = ( 'has' === $terrasse )
			? $t( 'Terrasse disponible', 'Terrace available' )
			: $t( 'Terrasse temporairement fermée', 'Terrace temporarily closed' );
		$note = ( '' !== $terrasse_note ) ? $terrasse_note : $default_note;
		$mod  = ( 'has' === $terrasse ) ? 'open' : 'closed';
		echo '<p class="amigos-loc__terrasse amigos-loc__terrasse--' . esc_attr( $mod ) . '">';
		echo '<span class="amigos-loc__terrasse-icon" aria-hidden="true"></span>';
		echo esc_html( $note ) . '</p>';
	}
	echo '</div>';

	if ( $phone_raw ) {
		echo '<div class="amigos-loc__block"><h2>' . esc_html( $t( 'Téléphone', 'Phone' ) ) . '</h2>';
		echo '<p><a href="' . esc_attr( $phone_link ? $phone_link : 'tel:' . preg_replace( '/\D/', '', $phone_raw ) ) . '">' . esc_html( $phone_raw ) . '</a></p></div>';
	}

	// Hours (raw ACF values are already display-formatted per language).
	$days = array(
		'lundi' => $t( 'Lundi', 'Monday' ), 'mardi' => $t( 'Mardi', 'Tuesday' ),
		'mercredi' => $t( 'Mercredi', 'Wednesday' ), 'jeudi' => $t( 'Jeudi', 'Thursday' ),
		'vendredi' => $t( 'Vendredi', 'Friday' ), 'samedi' => $t( 'Samedi', 'Saturday' ),
		'dimanche' => $t( 'Dimanche', 'Sunday' ),
	);
	// Which row to highlight — site timezone, not the visitor's. Use the ISO
	// weekday NUMBER, not wp_date('l'): on a French-locale site that returns
	// "mercredi", so matching against English day names silently never fires.
	$day_keys  = array_keys( $days );            // lundi..dimanche == ISO 1..7
	$today_key = isset( $day_keys[ (int) wp_date( 'N' ) - 1 ] ) ? $day_keys[ (int) wp_date( 'N' ) - 1 ] : '';

	$rows = '';
	foreach ( $days as $key => $label ) {
		$h = trim( (string) get_field( 'horraire_-_' . $key, $id ) );
		if ( '' !== $h ) {
			$is_today = ( $key === $today_key );
			$rows    .= '<tr' . ( $is_today ? ' class="is-today"' : '' ) . '><th scope="row">' . esc_html( $label );
			if ( $is_today ) {
				$rows .= '<span class="amigos-loc__today">' . esc_html( $t( "aujourd'hui", 'today' ) ) . '</span>';
			}
			$rows .= '</th><td>' . esc_html( $h ) . '</td></tr>';
		}
	}
	if ( $rows ) {
		echo '<div class="amigos-loc__block"><h2>' . esc_html( $t( "Heures d'ouverture", 'Hours' ) ) . '</h2>';
		echo '<table class="amigos-loc__hours">' . $rows . '</table></div>';
	}

	// Amenities — badges, per location, label translated at render time. The
	// helper falls back to the default-language post so a translation that has
	// not been re-saved still shows them.
	$amenities = avada_child_location_amenities( $id );
	if ( $amenities ) {
		echo '<div class="amigos-loc__block"><h2>' . esc_html( $t( 'Sur place', 'What we offer' ) ) . '</h2>';
		echo '<ul class="amigos-loc__amenities">';
		foreach ( $amenities as $slug ) {
			echo '<li class="amigos-loc__amenity amigos-loc__amenity--' . esc_attr( $slug ) . '">'
				. esc_html( avada_child_amenity_label( $slug, $en ) ) . '</li>';
		}
		echo '</ul></div>';
	}

	if ( $nearby ) {
		echo '<div class="amigos-loc__block"><h2>' . esc_html( $t( 'Zones desservies', 'Areas served' ) ) . '</h2>';
		// Same text as before, just chipped up for scanning. The plain-text
		// version stays in the DOM order (name first, then each area).
		echo '<ul class="amigos-loc__nearby">';
		echo '<li class="amigos-loc__area amigos-loc__area--primary">' . esc_html( $nom ) . '</li>';
		foreach ( array_filter( array_map( 'trim', explode( ',', $nearby ) ) ) as $area ) {
			echo '<li class="amigos-loc__area">' . esc_html( $area ) . '</li>';
		}
		echo '</ul></div>';
	}

	echo '</div>'; // .details

	// Embedded map (keyless Google embed from lat/long).
	if ( $lat && $lng ) {
		$src = 'https://www.google.com/maps?q=' . rawurlencode( $lat . ',' . $lng ) . '&z=15&output=embed';
		echo '<div class="amigos-loc__map"><iframe src="' . esc_url( $src ) . '" width="100%" height="320" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( $t( 'Carte', 'Map' ) . ' — 3 Amigos ' . $nom ) . '"></iframe></div>';
	}
	echo '</div>'; // .info

	// --- Per-location events: upcoming, then a photo recap of past ones ---
	// Both come from the shared engine in inc/events.php, so a location page and
	// the global section agree on what "belongs" to a location and render the
	// same way. Events reach a location by scope=all, by being tagged to it, or
	// (legacy) by matching TEC's venue.
	if ( function_exists( 'avada_child_get_events' ) ) {
		echo avada_child_render_events_block( avada_child_get_events( 'upcoming', $id, 3 ), 'upcoming', $en ); // phpcs:ignore WordPress.Security.EscapingOutput -- escaped inside.
		echo avada_child_render_events_block( avada_child_get_events( 'past', $id, 4 ), 'past', $en ); // phpcs:ignore WordPress.Security.EscapingOutput -- escaped inside.
	}

	// --- CTA ---
	$reserve = avada_child_loc_link_url( get_field( 'lien_pour_reserver', $id ) );
	$dir     = avada_child_loc_link_url( get_field( 'lien_adresse', $id ) );
	if ( ! $dir && $lat && $lng ) {
		$dir = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $lat . ',' . $lng );
	}

	// Menu button. Resolution order, first hit wins:
	//   1. this location's own menu PDF   (local_menu_file)
	//   2. this location's own menu link  (local_menu_url)
	//   3. the existing per-location menu link (lien_pour_menu)
	//   4. the main menu page, resolved in the current language
	// So the button works everywhere with zero setup, and a location with a
	// special menu only needs its own field filled in.
	// avada_child_loc_field() falls back to the default-language post, so an EN
	// page still finds a menu override / reviews link entered only on the FR one.
	$menu      = '';
	$menu_own  = false;
	$menu_file = avada_child_loc_field( $id, 'local_menu_file' );
	if ( is_array( $menu_file ) && ! empty( $menu_file['url'] ) ) {
		$menu     = $menu_file['url'];
		$menu_own = true;
	}
	if ( ! $menu ) {
		$menu = avada_child_loc_link_url( avada_child_loc_field( $id, 'local_menu_url' ) );
		$menu_own = (bool) $menu;
	}
	if ( ! $menu ) {
		$menu = avada_child_loc_link_url( get_field( 'lien_pour_menu', $id ) );
	}
	if ( ! $menu ) {
		$menu_page = apply_filters( 'wpml_object_id', 949, 'page', true, $lang ? $lang : null );
		$menu      = $menu_page ? get_permalink( $menu_page ) : '';
	}

	$reviews = avada_child_loc_link_url( avada_child_loc_field( $id, 'google_reviews_url' ) );

	if ( $reserve || $menu || $dir || $reviews ) {
		echo '<div class="amigos-loc__cta">';
		if ( $reserve ) {
			echo '<a class="amigos-loc__btn amigos-loc__btn--primary" href="' . esc_url( $reserve ) . '">' . esc_html( $t( 'Réserver', 'Reserve' ) ) . '</a>';
		}
		if ( $menu ) {
			// PDFs open in a new tab; an on-site menu page stays in the tab.
			$is_pdf = (bool) preg_match( '/\.pdf($|\?)/i', $menu );
			echo '<a class="amigos-loc__btn amigos-loc__btn--menu" href="' . esc_url( $menu ) . '"'
				. ( $is_pdf ? ' target="_blank" rel="noopener"' : '' ) . '>'
				. esc_html( $t( 'Voir le menu de cette succursale', "View this location's menu" ) );
			if ( $menu_own ) {
				echo '<span class="amigos-loc__btn-tag">' . esc_html( $t( 'menu local', 'local menu' ) ) . '</span>';
			}
			echo '</a>';
		}
		if ( $reviews ) {
			echo '<a class="amigos-loc__btn amigos-loc__btn--reviews" href="' . esc_url( $reviews ) . '" target="_blank" rel="noopener">'
				. '<span class="amigos-loc__stars" aria-hidden="true">★</span>'
				. esc_html( $t( 'Voir nos avis Google', 'See our Google reviews' ) ) . '</a>';
		}
		if ( $dir ) {
			echo '<a class="amigos-loc__btn" href="' . esc_url( $dir ) . '" target="_blank" rel="noopener">' . esc_html( $t( 'Itinéraire', 'Directions' ) ) . '</a>';
		}
		echo '</div>';
	}

	echo '</div>'; // .amigos-loc
	return ob_get_clean();
}
