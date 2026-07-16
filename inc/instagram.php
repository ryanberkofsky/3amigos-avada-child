<?php
/**
 * [amigos_instagram] — placeholder Instagram feed for the demo.
 *
 * The real feed uses Instagram Feed Pro (Smash Balloon), whose connector for
 * @3amigosresto is broken and can't run on this local clone (no valid API
 * token). This renders a clearly-labelled placeholder grid styled like an
 * Instagram feed, with a follow heading linking to the real profile.
 * Replace with the live [instagram-feed] shortcode once the token is reconnected.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'amigos_instagram', 'avada_child_render_instagram' );

function avada_child_render_instagram( $atts ) {
	$atts   = shortcode_atts( array( 'count' => 8 ), $atts, 'amigos_instagram' );
	$en     = ( 'en' === apply_filters( 'wpml_current_language', null ) );
	$url    = 'https://www.instagram.com/3amigosresto/';
	$handle = '@3amigosresto';
	$follow = $en ? 'Follow us' : 'Suivez-nous';
	$note   = $en ? 'Placeholder — Instagram feed to be connected' : 'Aperçu — flux Instagram à connecter';
	$cta    = $en ? 'View on Instagram' : 'Voir sur Instagram';

	// Placeholder tile imagery — real @3amigosresto post screenshots supplied
	// for the demo so the feed reads realistically. Each tile keeps a
	// "placeholder" marker until the live Instagram Feed Pro token is connected.
	$imgs = array( 3681, 3683, 3685, 3687, 3689, 3691, 3693, 3695 );

	ob_start();
	echo '<section class="amigos-ig" aria-label="Instagram">';
	echo '<h2 class="amigos-ig__title">' . esc_html( $follow ) . ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $handle ) . '</a></h2>';
	echo '<p class="amigos-ig__note"><span>&#9888;</span> ' . esc_html( $note ) . '</p>';
	echo '<ul class="amigos-ig__grid">';
	for ( $i = 0; $i < (int) $atts['count']; $i++ ) {
		$aid = $imgs[ $i % count( $imgs ) ];
		$src = wp_get_attachment_image_url( $aid, 'medium_large' );
		echo '<li class="amigos-ig__tile">';
		if ( $src ) {
			echo '<img src="' . esc_url( $src ) . '" alt="" loading="lazy" />';
		}
		echo '<span class="amigos-ig__ph">PLACEHOLDER</span></li>';
	}
	echo '</ul>';
	echo '<a class="amigos-ig__cta" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $cta ) . ' &rarr;</a>';
	echo '</section>';
	return ob_get_clean();
}
