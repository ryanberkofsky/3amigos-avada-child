<?php
/**
 * INTERIM PATCH — emit canonical URLs that Yoast is failing to output.
 *
 * ─────────────────────────────────────────────────────────────────────────
 *  ⚠ TEMPORARY. REVISIT BEFORE PRODUCTION.
 * ─────────────────────────────────────────────────────────────────────────
 *
 * Symptom: no <link rel="canonical"> is emitted anywhere on the site.
 *
 * Diagnosis (verified on this install, 2026-07-15):
 *   - Yoast's Canonical_Presenter IS active, but the presentation it renders
 *     carries an EMPTY canonical, so it prints nothing and the `wpseo_canonical`
 *     value filter is never reached (0 invocations on a real request).
 *   - The `wpseo_frontend_presentation` filter fires on several presentation
 *     instances; forcing a value there does NOT change output — the presenter
 *     reads a different instance. So Yoast's canonical cannot be corrected from
 *     a child theme via its filters.
 *   - Root cause is a Yoast↔WPML-glue incompatibility (`wp-seo-multilingual`
 *     2.2.5 vs Yoast 27.7) on this migrated DB; the proper fix is to register
 *     WPML and update the glue, which is blocked on this unregistered clone.
 *
 * Interim fix: output the canonical tag ourselves on wp_head, right after
 * Yoast's head block. Because Yoast currently emits NONE, there is no
 * duplication. URLs are language-correct (per-post permalink / WPML home).
 *
 * TODO(production): register WPML, update `wp-seo-multilingual`, confirm Yoast
 * emits canonicals natively, then DELETE this file and its require in
 * functions.php (leaving it would create duplicate canonical tags).
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Priority 2 → immediately after Yoast's wpseo_head (priority 1).
add_action( 'wp_head', 'avada_child_emit_canonical', 2 );

/**
 * Compute the canonical URL for the current main request. '' if none applies.
 */
function avada_child_canonical_url() {
	if ( is_front_page() ) {
		// Language-correct site root (e.g. /en/ under WPML).
		return apply_filters( 'wpml_permalink', home_url( '/' ), null );
	}
	if ( is_singular() ) {
		$url = get_permalink( get_queried_object_id() );
		return $url ? $url : '';
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) {
			$link = get_term_link( $term );
			return is_wp_error( $link ) ? '' : $link;
		}
	}
	if ( is_post_type_archive() || is_home() ) {
		// Self-referential: the archive link function isn't WPML-slug-aware
		// (returns the untranslated base slug), so use the actual request URL.
		return avada_child_current_url();
	}
	return '';
}

/**
 * Current request URL (scheme + host + path), query string stripped.
 */
function avada_child_current_url() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? wp_unslash( $_SERVER['HTTP_HOST'] ) : wp_parse_url( home_url(), PHP_URL_HOST );
	$path = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$path = strtok( $path, '?' ); // drop query string
	return ( is_ssl() ? 'https://' : 'http://' ) . $host . $path;
}

function avada_child_emit_canonical() {
	// Only main queries in the <head>; skip feeds/robots-excluded contexts.
	if ( is_admin() || is_feed() || is_search() || is_404() ) {
		return;
	}

	$url = avada_child_canonical_url();
	if ( ! $url ) {
		return;
	}

	echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
}
