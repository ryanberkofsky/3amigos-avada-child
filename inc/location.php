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

	ob_start();
	echo '<div class="amigos-loc">';

	// --- H1: "3 Amigos [Location] — [descriptor]" ---
	$h1 = '3 Amigos ' . $nom . ( $descriptor ? ' — ' . $descriptor : '' );
	echo '<h1 class="amigos-loc__title">' . esc_html( $h1 ) . '</h1>';

	// --- Intro (paragraphs on blank lines) ---
	if ( '' !== trim( $intro ) ) {
		echo '<div class="amigos-loc__intro">';
		foreach ( preg_split( '/\n\s*\n/', trim( $intro ) ) as $para ) {
			echo '<p>' . esc_html( trim( $para ) ) . '</p>';
		}
		echo '</div>';
	}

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
	if ( $shots || $video || $review ) {
		echo '<ul class="amigos-loc__gallery">';
		// Video slot: embed when set; otherwise a "video to come" placeholder in review.
		if ( $video ) {
			echo '<li class="amigos-loc__video">' . $video . '</li>';
		} elseif ( $review ) {
			echo '<li class="amigos-loc__video amigos-loc__video--ph"><span>&#9654; ' . esc_html( $t( 'Vidéo à venir', 'Video to come' ) ) . '</span></li>';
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
	if ( 'has' === $terrasse ) {
		echo '<p class="amigos-loc__terrasse">✓ ' . esc_html( $t( 'Terrasse disponible', 'Terrace available' ) ) . '</p>';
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
	$rows = '';
	foreach ( $days as $key => $label ) {
		$h = trim( (string) get_field( 'horraire_-_' . $key, $id ) );
		if ( '' !== $h ) {
			$rows .= '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $h ) . '</td></tr>';
		}
	}
	if ( $rows ) {
		echo '<div class="amigos-loc__block"><h2>' . esc_html( $t( "Heures d'ouverture", 'Hours' ) ) . '</h2>';
		echo '<table class="amigos-loc__hours">' . $rows . '</table></div>';
	}

	if ( $nearby ) {
		echo '<div class="amigos-loc__block"><h2>' . esc_html( $t( 'Zones desservies', 'Areas served' ) ) . '</h2>';
		echo '<p class="amigos-loc__nearby">' . esc_html( $nom . ', ' . $nearby ) . '</p></div>';
	}

	echo '</div>'; // .details

	// Embedded map (keyless Google embed from lat/long).
	if ( $lat && $lng ) {
		$src = 'https://www.google.com/maps?q=' . rawurlencode( $lat . ',' . $lng ) . '&z=15&output=embed';
		echo '<div class="amigos-loc__map"><iframe src="' . esc_url( $src ) . '" width="100%" height="320" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr( $t( 'Carte', 'Map' ) . ' — 3 Amigos ' . $nom ) . '"></iframe></div>';
	}
	echo '</div>'; // .info

	// --- Per-location upcoming events (from The Events Calendar) ---
	$venue_id = (int) get_post_meta( $id, '_amigos_venue_id', true );
	if ( $venue_id && function_exists( 'tribe_get_events' ) ) {
		$events = tribe_get_events( array(
			'posts_per_page' => 3,
			'start_date'     => 'now',
			'venue'          => $venue_id,
		) );
		if ( $events ) {
			echo '<div class="amigos-loc__events"><h2>' . esc_html( $t( 'Événements à venir', 'Upcoming events' ) ) . '</h2><ul>';
			foreach ( $events as $ev ) {
				$when = function_exists( 'tribe_get_start_date' ) ? tribe_get_start_date( $ev->ID, false, ( $en ? 'F j, Y · g:i a' : 'j F Y · H\hi' ) ) : get_the_date( '', $ev->ID );
				echo '<li><a href="' . esc_url( get_permalink( $ev->ID ) ) . '"><span class="amigos-loc__event-date">' . esc_html( $when ) . '</span> ' . esc_html( get_the_title( $ev->ID ) ) . '</a></li>';
			}
			echo '</ul></div>';
		}
	}

	// --- CTA ---
	$reserve = avada_child_loc_link_url( get_field( 'lien_pour_reserver', $id ) );
	$menu    = avada_child_loc_link_url( get_field( 'lien_pour_menu', $id ) );
	$dir     = avada_child_loc_link_url( get_field( 'lien_adresse', $id ) );
	if ( ! $dir && $lat && $lng ) {
		$dir = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $lat . ',' . $lng );
	}
	if ( $reserve || $menu || $dir ) {
		echo '<div class="amigos-loc__cta">';
		if ( $reserve ) { echo '<a class="amigos-loc__btn amigos-loc__btn--primary" href="' . esc_url( $reserve ) . '">' . esc_html( $t( 'Réserver', 'Reserve' ) ) . '</a>'; }
		if ( $menu ) { echo '<a class="amigos-loc__btn" href="' . esc_url( $menu ) . '">' . esc_html( $t( 'Voir le menu', 'View menu' ) ) . '</a>'; }
		if ( $dir ) { echo '<a class="amigos-loc__btn" href="' . esc_url( $dir ) . '" target="_blank" rel="noopener">' . esc_html( $t( 'Itinéraire', 'Directions' ) ) . '</a>'; }
		echo '</div>';
	}

	echo '</div>'; // .amigos-loc
	return ob_get_clean();
}
