<?php
/**
 * [amigos_menu] shortcode — renders the ACF menu data as crawlable,
 * semantically-structured HTML (H2 sections, H3 dishes) plus a
 * Menu / MenuSection / MenuItem JSON-LD graph.
 *
 * Usage: place [amigos_menu] inside the Menu page content (works inside a
 * Fusion Builder column). Optional attribute id="123" to render another
 * page's menu data.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'amigos_menu', 'avada_child_render_menu' );

/**
 * Map dietary tag -> schema.org RestrictedDiet value.
 */
function avada_child_menu_diet_map() {
	return array(
		'vegetarien'  => 'https://schema.org/VegetarianDiet',
		'vegan'       => 'https://schema.org/VeganDiet',
		'sans_gluten' => 'https://schema.org/GlutenFreeDiet',
	);
}

/**
 * Human-readable label for a dietary/attribute tag (current UI language).
 */
function avada_child_menu_tag_label( $tag ) {
	$labels = array(
		'vegetarien'  => __( 'Végétarien', 'avada-child' ),
		'vegan'       => __( 'Végane', 'avada-child' ),
		'epice'       => __( 'Épicé', 'avada-child' ),
		'sans_gluten' => __( 'Sans gluten', 'avada-child' ),
		'populaire'   => __( 'Populaire', 'avada-child' ),
	);
	return isset( $labels[ $tag ] ) ? $labels[ $tag ] : $tag;
}

/**
 * Parse a free-text price into a numeric string for schema, or '' if none.
 * Accepts "14.95", "14,95", "14.95 $", "$14.95". Returns '' for "MP" etc.
 */
function avada_child_menu_parse_price( $raw ) {
	$raw = str_replace( ',', '.', (string) $raw );
	if ( preg_match( '/\d+(?:\.\d{1,2})?/', $raw, $m ) ) {
		return $m[0];
	}
	return '';
}

function avada_child_render_menu( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'amigos_menu' );

	$post_id = $atts['id'] ? absint( $atts['id'] ) : get_the_ID();
	if ( ! $post_id ) {
		return '';
	}

	$sections = function_exists( 'get_field' ) ? get_field( 'menu_sections', $post_id ) : null;
	if ( empty( $sections ) || ! is_array( $sections ) ) {
		return '';
	}

	$intro     = function_exists( 'get_field' ) ? (string) get_field( 'menu_intro', $post_id ) : '';
	$diet_map  = avada_child_menu_diet_map();
	$permalink = get_permalink( $post_id );
	$currency  = 'CAD';
	$lang      = function_exists( 'apply_filters' ) ? apply_filters( 'wpml_current_language', null ) : '';

	// --- Build schema graph while we render the HTML. ---
	$menu_sections_schema = array();

	// Pre-compute section (name, anchor) pairs for the category jump-nav.
	$nav = array();
	foreach ( $sections as $section ) {
		$n = isset( $section['section_name'] ) ? trim( $section['section_name'] ) : '';
		if ( '' === $n ) {
			continue;
		}
		$a = ! empty( $section['section_anchor'] ) ? sanitize_title( $section['section_anchor'] ) : sanitize_title( $n );
		$nav[] = array( 'name' => $n, 'anchor' => $a );
	}

	ob_start();
	echo '<div class="amigos-menu" itemscope itemtype="https://schema.org/Menu">';

	if ( '' !== trim( $intro ) ) {
		echo '<p class="amigos-menu__intro">' . esc_html( $intro ) . '</p>';
	}

	// Category jump-nav (helps with a long, many-section menu).
	if ( count( $nav ) > 1 ) {
		$nav_label = ( 'en' === $lang ) ? 'Menu categories' : 'Catégories du menu';
		echo '<nav class="amigos-menu__nav" aria-label="' . esc_attr( $nav_label ) . '">';
		foreach ( $nav as $n ) {
			echo '<a class="amigos-menu__nav-link" href="#' . esc_attr( $n['anchor'] ) . '">' . esc_html( $n['name'] ) . '</a>';
		}
		echo '</nav>';
	}

	foreach ( $sections as $section ) {
		$name = isset( $section['section_name'] ) ? trim( $section['section_name'] ) : '';
		if ( '' === $name ) {
			continue;
		}
		$anchor = ! empty( $section['section_anchor'] ) ? sanitize_title( $section['section_anchor'] ) : sanitize_title( $name );
		$desc   = isset( $section['section_description'] ) ? trim( $section['section_description'] ) : '';
		$items  = ( ! empty( $section['items'] ) && is_array( $section['items'] ) ) ? $section['items'] : array();

		$items_schema = array();

		echo '<section class="amigos-menu__section" id="' . esc_attr( $anchor ) . '">';
		echo '<h2 class="amigos-menu__section-title">' . esc_html( $name ) . '</h2>';
		// Decorative multi-colour Aztec greca divider (image, cropped from the
		// printed PNG menu). Purely presentational — no SEO cost.
		echo '<div class="amigos-menu__greca" role="presentation"></div>';
		if ( '' !== $desc ) {
			echo '<p class="amigos-menu__section-desc">' . esc_html( $desc ) . '</p>';
		}

		echo '<ul class="amigos-menu__items">';
		foreach ( $items as $i => $item ) {
			$item_name = isset( $item['item_name'] ) ? trim( $item['item_name'] ) : '';
			if ( '' === $item_name ) {
				continue;
			}
			$item_desc  = isset( $item['item_description'] ) ? trim( $item['item_description'] ) : '';
			$price_raw  = isset( $item['item_price'] ) ? trim( $item['item_price'] ) : '';
			$price_num  = avada_child_menu_parse_price( $price_raw );
			$tags       = ( ! empty( $item['item_tags'] ) && is_array( $item['item_tags'] ) ) ? $item['item_tags'] : array();
			$image      = ( ! empty( $item['item_image'] ) && is_array( $item['item_image'] ) ) ? $item['item_image'] : null;
			$diet_note  = isset( $item['item_diet_note'] ) ? trim( $item['item_diet_note'] ) : '';

			$has_img  = ( $image && ! empty( $image['url'] ) );
			$photo_id = 'am-photo-' . $post_id . '-' . $anchor . '-' . $i;

			echo '<li class="amigos-menu__item' . ( $has_img ? ' amigos-menu__item--has-img' : '' ) . '">';
			echo '<div class="amigos-menu__item-body">';
			echo '<div class="amigos-menu__item-head">';

			// Photo toggle: a real accessible button, only when a photo exists.
			// Dish name + description ALWAYS stay in the HTML; the photo is also
			// in the HTML, just visually collapsed until expanded (never JS-injected).
			if ( $has_img ) {
				$toggle_label = ( 'en' === $lang ) ? 'Show photo of ' . $item_name : 'Voir la photo : ' . $item_name;
				echo '<button type="button" class="amigos-menu__toggle" aria-expanded="false" aria-controls="' . esc_attr( $photo_id ) . '">';
				echo '<span class="amigos-menu__toggle-icon" aria-hidden="true"></span>';
				echo '<span class="amigos-menu__sr">' . esc_html( $toggle_label ) . '</span>';
				echo '</button>';
			}

			echo '<h3 class="amigos-menu__item-name">' . esc_html( $item_name ) . '</h3>';
			if ( '' !== $price_raw ) {
				echo '<span class="amigos-menu__item-price">' . esc_html( $price_raw ) . '</span>';
			}
			echo '</div>'; // .amigos-menu__item-head

			if ( '' !== $item_desc ) {
				echo '<p class="amigos-menu__item-desc">' . esc_html( $item_desc ) . '</p>';
			}
			// Customer-facing diet/allergen note — HTML only, deliberately NOT
			// emitted as schema suitableForDiet (these are conditional notes).
			if ( '' !== $diet_note ) {
				echo '<p class="amigos-menu__item-note">' . esc_html( $diet_note ) . '</p>';
			}
			if ( $tags ) {
				echo '<ul class="amigos-menu__item-tags">';
				foreach ( $tags as $tag ) {
					echo '<li class="amigos-menu__tag amigos-menu__tag--' . esc_attr( $tag ) . '">' . esc_html( avada_child_menu_tag_label( $tag ) ) . '</li>';
				}
				echo '</ul>';
			}

			// Collapsible photo panel — present in the HTML source (SEO), hidden
			// via CSS until the toggle is activated.
			if ( $has_img ) {
				$alt = ! empty( $image['alt'] ) ? $image['alt'] : $item_name;
				// Serve a resized version, not the full-size upload (thumbnails
				// only display ~190px tall — full photos can be several MB).
				$img_src = $image['url'];
				foreach ( array( 'large', 'medium_large', 'medium' ) as $sz ) {
					if ( ! empty( $image['sizes'][ $sz ] ) ) {
						$img_src = $image['sizes'][ $sz ];
						break;
					}
				}
				echo '<div class="amigos-menu__photo" id="' . esc_attr( $photo_id ) . '">';
				echo '<img class="amigos-menu__item-img" src="' . esc_url( $img_src ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
				echo '</div>';
			}

			echo '</div>'; // .amigos-menu__item-body
			echo '</li>';

			// --- MenuItem schema ---
			$item_schema = array(
				'@type' => 'MenuItem',
				'name'  => $item_name,
			);
			if ( '' !== $item_desc ) {
				$item_schema['description'] = $item_desc;
			}
			if ( '' !== $price_num ) {
				$item_schema['offers'] = array(
					'@type'         => 'Offer',
					'price'         => $price_num,
					'priceCurrency' => $currency,
				);
			}
			$diets = array();
			foreach ( $tags as $tag ) {
				if ( isset( $diet_map[ $tag ] ) ) {
					$diets[] = $diet_map[ $tag ];
				}
			}
			if ( $diets ) {
				$item_schema['suitableForDiet'] = count( $diets ) === 1 ? $diets[0] : $diets;
			}
			if ( $image && ! empty( $image['url'] ) ) {
				$item_schema['image'] = $image['url'];
			}
			$items_schema[] = $item_schema;
		}
		echo '</ul>';
		echo '</section>';

		$section_schema = array(
			'@type' => 'MenuSection',
			'name'  => $name,
		);
		if ( '' !== $desc ) {
			$section_schema['description'] = $desc;
		}
		if ( $items_schema ) {
			$section_schema['hasMenuItem'] = $items_schema;
		}
		$menu_sections_schema[] = $section_schema;
	}

	echo '</div>'; // .amigos-menu

	// --- Emit the Menu JSON-LD graph ---
	if ( $menu_sections_schema ) {
		$menu_schema = array(
			'@context'       => 'https://schema.org',
			'@type'          => 'Menu',
			'@id'            => $permalink . '#menu',
			'name'           => get_the_title( $post_id ),
			'url'            => $permalink,
			'hasMenuSection' => $menu_sections_schema,
		);
		if ( $lang ) {
			$menu_schema['inLanguage'] = $lang;
		}
		echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $menu_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}

	return ob_get_clean();
}
