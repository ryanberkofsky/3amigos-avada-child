<?php
/**
 * ItemList JSON-LD for the "Nos Restaurants" / "Our Restaurants" listing page.
 *
 * Emits a language-correct directory of the 8 locations, each ListItem
 * referencing the per-location Restaurant node's @id (see schema-restaurant.php).
 * Replaces the hand-maintained HFCM "Restaurant FR/EN Schema" snippets — the FR
 * one shipped broken placeholder URLs. Built from the CPT, so it never drifts.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// FR + EN "Nos Restaurants" pages (a WPML translation pair).
if ( ! defined( 'AVADA_CHILD_LOCATIONS_PAGES' ) ) {
	define( 'AVADA_CHILD_LOCATIONS_PAGES', array( 226, 1968 ) );
}

add_action( 'wp_head', 'avada_child_locations_itemlist', 20 );

function avada_child_locations_itemlist() {
	if ( ! is_page( AVADA_CHILD_LOCATIONS_PAGES ) || ! function_exists( 'get_field' ) ) {
		return;
	}

	$lang = apply_filters( 'wpml_current_language', null );

	// Locations in the CURRENT language (WPML filters the query automatically).
	$q = new WP_Query(
		array(
			'post_type'      => 'restaurant-3-amigos',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		)
	);
	if ( ! $q->have_posts() ) {
		return;
	}

	$items = array();
	$pos   = 0;
	foreach ( $q->posts as $loc ) {
		$pos++;
		$permalink = get_permalink( $loc->ID );
		$nom = get_field( 'nom_du_restaurant', $loc->ID );
		$name = $nom ? '3 Amigos ' . $nom : get_the_title( $loc->ID );
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $pos,
			'item'     => array(
				'@type' => 'Restaurant',
				'@id'   => $permalink . '#restaurant',
				'name'  => $name,
				'url'   => $permalink,
			),
		);
	}
	wp_reset_postdata();

	$listing_url = get_permalink( get_queried_object_id() );
	$node = array(
		'@context'       => 'https://schema.org',
		'@type'          => 'ItemList',
		'@id'            => $listing_url . '#locations',
		'name'           => ( 'en' === $lang ) ? '3 Amigos restaurant locations' : 'Succursales de 3 Amigos',
		'url'            => $listing_url,
		'numberOfItems'  => count( $items ),
		'itemListElement' => $items,
	);
	if ( $lang ) {
		$node['inLanguage'] = $lang;
	}

	echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}
