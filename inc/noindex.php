<?php
/**
 * Reliably enforce WordPress's "Discourage search engines" setting.
 *
 * On this install Yoast does not honour blog_public=0 (no robots meta is
 * emitted and robots.txt still allows crawling). For a publicly-shared review
 * clone that MUST NOT be indexed, this belt-and-suspenders enforcer adds a
 * noindex robots meta, an X-Robots-Tag header, and a robots.txt Disallow.
 *
 * SELF-DISABLING: it only runs when blog_public is 0 (the standard "Discourage
 * search engines" toggle). In production, set that toggle back on (blog_public
 * = 1) and this module becomes completely inert — so it is safe to keep in the
 * codebase and cannot accidentally de-index the live site.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Only active while the site is set to discourage search engines.
if ( 0 !== (int) get_option( 'blog_public', 1 ) ) {
	return;
}

// 1) HTTP header — the crawler-proof safety net (independent of HTML/Yoast).
add_action( 'send_headers', function () {
	if ( ! is_admin() ) {
		header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
	}
} );

// 2) HTML robots meta — emitted directly (Yoast removes core's wp_robots
//    output on this install, so we can't rely on filtering it).
add_action( 'wp_head', function () {
	if ( ! is_admin() ) {
		echo '<meta name="robots" content="noindex, nofollow, noarchive" />' . "\n";
	}
}, 1 );

// Also feed the core/Yoast robots APIs in case they emit a tag.
add_filter( 'wp_robots', function ( $robots ) {
	$robots['noindex']   = true;
	$robots['nofollow']  = true;
	$robots['noarchive'] = true;
	unset( $robots['max-snippet'], $robots['max-image-preview'], $robots['max-video-preview'], $robots['index'], $robots['follow'] );
	return $robots;
}, PHP_INT_MAX );
add_filter( 'wpseo_robots', function () {
	return 'noindex, nofollow, noarchive';
}, PHP_INT_MAX );

// 3) robots.txt — disallow everything (run last so it wins over Yoast's block).
add_filter( 'robots_txt', function () {
	return "# Staging/review clone — do not index.\nUser-agent: *\nDisallow: /\n";
}, PHP_INT_MAX );
