<?php
/**
 * Production URL redirects.
 *
 * WPML/TEC leaves the *untranslated* base events-archive slug reachable in
 * English (/en/evenements/) alongside the translated /en/events/, creating a
 * duplicate. 301 the base-slug version to the canonical translated one so only
 * /en/events/ is ever indexed.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'avada_child_redirect_en_events_slug' );

function avada_child_redirect_en_events_slug() {
	if ( is_admin() || ! is_post_type_archive( 'tribe_events' ) ) {
		return;
	}
	if ( 'en' !== apply_filters( 'wpml_current_language', null ) ) {
		return;
	}

	$path = strtok( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', '?' );

	// EN archive reached via the untranslated base slug "evenements".
	if ( false === strpos( $path, '/evenements' ) ) {
		return;
	}

	$host   = isset( $_SERVER['HTTP_HOST'] ) ? wp_unslash( $_SERVER['HTTP_HOST'] ) : wp_parse_url( home_url(), PHP_URL_HOST );
	$target = ( is_ssl() ? 'https://' : 'http://' ) . $host . str_replace( '/evenements', '/events', $path );

	wp_safe_redirect( $target, 301 );
	exit;
}
