<?php
/**
 * Avada Child theme bootstrap — 3 Amigos Restaurants.
 *
 * Home for custom SEO work: Restaurant/LocalBusiness schema, the crawlable
 * HTML menu template, and the Menu/MenuSection/MenuItem schema. Keeps the
 * Avada parent theme upgradeable (no core files touched).
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AVADA_CHILD_DIR', get_stylesheet_directory() );
define( 'AVADA_CHILD_URI', get_stylesheet_directory_uri() );
define( 'AVADA_CHILD_VERSION', '0.1.0' );

/**
 * Enqueue the parent Avada stylesheet, then the child stylesheet.
 * Avada compiles most of its CSS separately; this keeps the standard
 * child-theme cascade intact and gives us a place for custom CSS.
 */
function avada_child_enqueue_styles() {
	// Brand fonts for the HTML menu: Anton (display headings) + Poppins (body).
	wp_enqueue_style(
		'avada-child-fonts',
		'https://fonts.googleapis.com/css2?family=Anton&family=Poppins:ital,wght@0,400;0,600;0,700;1,400&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'avada-parent-style',
		get_template_directory_uri() . '/style.css',
		array(),
		defined( 'AVADA_VERSION' ) ? AVADA_VERSION : null
	);

	wp_enqueue_style(
		'avada-child-style',
		AVADA_CHILD_URI . '/style.css',
		array( 'avada-parent-style' ),
		AVADA_CHILD_VERSION
	);

	// Menu photo-toggle script (progressive enhancement).
	$menu_js = AVADA_CHILD_DIR . '/assets/js/menu.js';
	if ( file_exists( $menu_js ) ) {
		wp_enqueue_script(
			'avada-child-menu',
			AVADA_CHILD_URI . '/assets/js/menu.js',
			array(),
			filemtime( $menu_js ),
			true
		);
	}

	// Optional custom CSS bundle (menus, location pages) if present.
	$custom_css = AVADA_CHILD_DIR . '/assets/css/custom.css';
	if ( file_exists( $custom_css ) ) {
		wp_enqueue_style(
			'avada-child-custom',
			AVADA_CHILD_URI . '/assets/css/custom.css',
			array( 'avada-child-style' ),
			filemtime( $custom_css )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'avada_child_enqueue_styles', 20 );

/**
 * Load feature modules. Each file is self-contained and guards its own
 * dependencies (ACF, WPML) so a missing plugin never fatals the site.
 */
$avada_child_modules = array(
	'inc/acf-menu-fields.php',        // registers the Menu ACF field group
	'inc/menu-render.php',            // [amigos_menu] shortcode: semantic HTML + JSON-LD
	'inc/schema-restaurant.php',      // Restaurant/LocalBusiness JSON-LD on single locations
	'inc/schema-locations-list.php',  // ItemList JSON-LD on the "Nos Restaurants" listing page
	'inc/acf-restaurant-fields.php',  // extra ACF fields (e.g. terrace) for the restaurant CPT
	'inc/canonical-fix.php',          // INTERIM: undo WPML-glue urlencode of Yoast canonical (remove before prod)
	'inc/news.php',                   // [amigos_press] recent press-mention posts (language-aware)
	'inc/redirects.php',              // production URL 301s (EN events base-slug -> translated slug)
	'inc/acf-event-fields.php',       // event photo gallery + multi-location targeting
	'inc/events.php',                 // [amigos_events] shared upcoming/past events engine
	'inc/location.php',               // [amigos_location] single-location page component
	'inc/instagram.php',              // [amigos_instagram] placeholder IG feed (demo)
	'inc/chatbot.php',                // simulated demo chatbot widget (scripted, no AI)
	'inc/noindex.php',                // enforce noindex while blog_public=0 (staging/review); inert in prod
);

foreach ( $avada_child_modules as $module ) {
	$path = AVADA_CHILD_DIR . '/' . $module;
	if ( file_exists( $path ) ) {
		require_once $path;
	}
}
