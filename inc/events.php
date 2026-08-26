<?php
/**
 * Events: shared query + render used by BOTH the global events section
 * ([amigos_events]) and the per-location feed inside [amigos_location].
 *
 * Upcoming and past are the same data with opposite date direction and a
 * different visual treatment — past events read as a photo recap.
 *
 * Location targeting: an event is either scope=all (brand-wide) or
 * scope=specific with a list of location posts. TEC's own single venue is still
 * honoured as a fallback so events created before these fields existed keep
 * working.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'amigos_events', 'avada_child_render_events' );

/**
 * Normalise a post ID to the site's default language, so a FR location post and
 * its EN twin compare equal.
 */
function avada_child_norm_id( $id ) {
	$id = (int) $id;
	if ( ! $id || ! function_exists( 'apply_filters' ) ) {
		return $id;
	}
	$default = apply_filters( 'wpml_default_language', null );
	if ( ! $default ) {
		return $id;
	}
	$type = get_post_type( $id );
	$norm = apply_filters( 'wpml_object_id', $id, $type ? $type : 'post', true, $default );
	return $norm ? (int) $norm : $id;
}

/**
 * Fetch events.
 *
 * @param string $when        'upcoming' | 'past'
 * @param int    $location_id restaurant-3-amigos post ID, or 0 for "everything".
 * @param int    $limit       max events.
 * @return WP_Post[]
 */
function avada_child_get_events( $when = 'upcoming', $location_id = 0, $limit = 6 ) {
	if ( ! post_type_exists( 'tribe_events' ) ) {
		return array();
	}

	$now  = current_time( 'Y-m-d H:i:s' );
	$args = array(
		'post_type'      => 'tribe_events',
		'post_status'    => 'publish',
		'posts_per_page' => ( $location_id ? 60 : $limit ), // filter in PHP when scoping
		'meta_key'       => '_EventStartDate',
		'orderby'        => 'meta_value',
		'order'          => ( 'past' === $when ) ? 'DESC' : 'ASC',
		'meta_query'     => array(
			array(
				'key'     => '_EventStartDate',
				'value'   => $now,
				'compare' => ( 'past' === $when ) ? '<' : '>=',
				'type'    => 'DATETIME',
			),
		),
		'no_found_rows'  => true,
	);

	$posts = get_posts( $args );
	if ( ! $location_id ) {
		return $posts;
	}

	$target = avada_child_norm_id( $location_id );
	$venue  = (int) get_post_meta( $location_id, '_amigos_venue_id', true );

	$hits = array();
	foreach ( $posts as $p ) {
		if ( avada_child_event_matches_location( $p->ID, $target, $venue ) ) {
			$hits[] = $p;
			if ( count( $hits ) >= $limit ) {
				break;
			}
		}
	}
	return $hits;
}

/**
 * Does this event belong on the given location's page?
 */
function avada_child_event_matches_location( $event_id, $target_norm_id, $venue_id = 0 ) {
	$scope = function_exists( 'get_field' ) ? get_field( 'event_scope', $event_id ) : '';

	// Brand-wide event: shows everywhere.
	if ( 'all' === $scope ) {
		return true;
	}

	if ( 'specific' === $scope ) {
		$locs = function_exists( 'get_field' ) ? (array) get_field( 'event_locations', $event_id ) : array();
		foreach ( $locs as $loc ) {
			$loc_id = is_array( $loc ) ? ( $loc['ID'] ?? 0 ) : $loc;
			if ( avada_child_norm_id( $loc_id ) === $target_norm_id ) {
				return true;
			}
		}
		return false;
	}

	// No scope set (events created before these fields existed): fall back to
	// TEC's venue so nothing silently disappears.
	if ( $venue_id && (int) get_post_meta( $event_id, '_EventVenueID', true ) === $venue_id ) {
		return true;
	}
	return false;
}

/**
 * Photos attached to an event, as [url, full, alt] rows.
 */
function avada_child_event_photos( $event_id, $max = 0 ) {
	if ( ! function_exists( 'get_field' ) ) {
		return array();
	}
	$gallery = get_field( 'event_gallery', $event_id );
	if ( empty( $gallery ) || ! is_array( $gallery ) ) {
		return array();
	}
	$out = array();
	foreach ( $gallery as $img ) {
		if ( ! is_array( $img ) || empty( $img['url'] ) ) {
			continue;
		}
		$src = $img['url'];
		foreach ( array( 'medium_large', 'large', 'medium' ) as $sz ) {
			if ( ! empty( $img['sizes'][ $sz ] ) ) {
				$src = $img['sizes'][ $sz ];
				break;
			}
		}
		$out[] = array(
			'url'  => $src,
			'full' => $img['url'],
			'alt'  => ! empty( $img['alt'] )
				? $img['alt']
				: html_entity_decode( get_the_title( $event_id ), ENT_QUOTES, 'UTF-8' ),
		);
		if ( $max && count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

/**
 * Render one events block (upcoming or past).
 *
 * @param WP_Post[] $events
 * @param string    $when  'upcoming' | 'past'
 * @param bool      $en    English?
 * @param string    $title heading override ('' = default)
 */
function avada_child_render_events_block( $events, $when, $en, $title = '' ) {
	if ( ! $events ) {
		return '';
	}
	$past = ( 'past' === $when );
	$fmt  = $en ? 'F j, Y' : 'j F Y';
	$fmt .= $past ? '' : ( $en ? ' · g:i a' : ' · H\hi' );

	if ( '' === $title ) {
		$title = $past
			? ( $en ? 'Event recap' : 'Retour sur nos événements' )
			: ( $en ? 'Upcoming events' : 'Événements à venir' );
	}

	ob_start();
	echo '<section class="amigos-ev amigos-ev--' . esc_attr( $when ) . '">';
	echo '<h2 class="amigos-ev__title">' . esc_html( $title ) . '</h2>';
	echo '<div class="amigos-loc__greca amigos-loc__greca--sm" role="presentation"></div>';
	echo '<ul class="amigos-ev__list">';

	foreach ( $events as $ev ) {
		$when_txt = function_exists( 'tribe_get_start_date' )
			? tribe_get_start_date( $ev->ID, false, $fmt )
			: get_the_date( $fmt, $ev->ID );
		$photos = avada_child_event_photos( $ev->ID, $past ? 5 : 1 );
		$venue  = function_exists( 'tribe_get_venue' ) ? tribe_get_venue( $ev->ID ) : '';

		echo '<li class="amigos-ev__item">';
		echo '<a class="amigos-ev__link" href="' . esc_url( get_permalink( $ev->ID ) ) . '">';
		echo '<span class="amigos-ev__date">' . esc_html( $when_txt ) . '</span>';
		// get_the_title() returns HTML-encoded text ("Tacos &amp; Margaritas"),
		// so decode before esc_html or the entity is double-escaped on screen.
		$name = html_entity_decode( get_the_title( $ev->ID ), ENT_QUOTES, 'UTF-8' );
		echo '<span class="amigos-ev__name">' . esc_html( $name ) . '</span>';
		if ( $venue ) {
			echo '<span class="amigos-ev__venue">' . esc_html( $venue ) . '</span>';
		}
		echo '</a>';

		if ( $photos ) {
			echo '<ul class="amigos-ev__photos' . ( $past ? ' amigos-ev__photos--recap' : '' ) . '">';
			foreach ( $photos as $p ) {
				echo '<li><a href="' . esc_url( $p['full'] ) . '" target="_blank" rel="noopener">';
				echo '<img src="' . esc_url( $p['url'] ) . '" alt="' . esc_attr( $p['alt'] ) . '" loading="lazy" /></a></li>';
			}
			echo '</ul>';
		}
		echo '</li>';
	}

	echo '</ul></section>';
	return ob_get_clean();
}

/**
 * [amigos_events] — global events section.
 *
 * Attributes:
 *   show="both|upcoming|past"  (default both)
 *   upcoming="4"  past="6"     (counts)
 *   location="123"             (optional: scope to one location post)
 */
function avada_child_render_events( $atts ) {
	$atts = shortcode_atts(
		array(
			'show'     => 'both',
			'upcoming' => 4,
			'past'     => 6,
			'location' => 0,
		),
		$atts,
		'amigos_events'
	);

	$lang = apply_filters( 'wpml_current_language', null );
	$en   = ( 'en' === $lang );
	$loc  = absint( $atts['location'] );
	$show = in_array( $atts['show'], array( 'both', 'upcoming', 'past' ), true ) ? $atts['show'] : 'both';

	$out = '';
	if ( 'past' !== $show ) {
		$out .= avada_child_render_events_block(
			avada_child_get_events( 'upcoming', $loc, max( 1, (int) $atts['upcoming'] ) ), 'upcoming', $en
		);
	}
	if ( 'upcoming' !== $show ) {
		$out .= avada_child_render_events_block(
			avada_child_get_events( 'past', $loc, max( 1, (int) $atts['past'] ) ), 'past', $en
		);
	}

	return $out ? '<div class="amigos-events">' . $out . '</div>' : '';
}
