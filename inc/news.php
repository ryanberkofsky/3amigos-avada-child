<?php
/**
 * [amigos_press] — recent posts from the "Presse" category, language-aware.
 *
 * Renders the latest press mentions as a simple semantic list (title, date,
 * excerpt, "read more"). WPML-aware: resolves the Presse category to the
 * current language so the FR page shows FR posts and the EN page EN posts.
 *
 * Usage: [amigos_press count="3"]
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'amigos_press', 'avada_child_render_press' );

function avada_child_render_press( $atts ) {
	$atts = shortcode_atts( array( 'count' => 3 ), $atts, 'amigos_press' );

	// Resolve the Presse category (created in FR: slug "presse") to current language.
	$fr_term = get_term_by( 'slug', 'presse', 'category' );
	if ( ! $fr_term ) {
		return '';
	}
	$lang    = apply_filters( 'wpml_current_language', null );
	$term_id = apply_filters( 'wpml_object_id', $fr_term->term_id, 'category', true, $lang ? $lang : null );

	$q = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => (int) $atts['count'],
			'cat'            => (int) $term_id,
			'no_found_rows'  => true,
		)
	);
	if ( ! $q->have_posts() ) {
		wp_reset_postdata();
		return '';
	}

	$read_more = ( 'en' === $lang ) ? 'Read more' : 'Lire la suite';

	ob_start();
	echo '<ul class="amigos-press">';
	while ( $q->have_posts() ) {
		$q->the_post();
		echo '<li class="amigos-press__item">';
		if ( has_post_thumbnail() ) {
			echo '<a class="amigos-press__thumb" href="' . esc_url( get_permalink() ) . '">' . get_the_post_thumbnail( get_the_ID(), 'medium' ) . '</a>';
		}
		echo '<div class="amigos-press__body">';
		echo '<h3 class="amigos-press__title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></h3>';
		echo '<time class="amigos-press__date" datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time>';
		if ( has_excerpt() ) {
			echo '<p class="amigos-press__excerpt">' . esc_html( get_the_excerpt() ) . '</p>';
		}
		echo '<a class="amigos-press__more" href="' . esc_url( get_permalink() ) . '">' . esc_html( $read_more ) . ' →</a>';
		echo '</div></li>';
	}
	echo '</ul>';
	wp_reset_postdata();
	return ob_get_clean();
}
