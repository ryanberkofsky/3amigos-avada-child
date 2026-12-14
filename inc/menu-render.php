<?php
/**
 * [amigos_menu] shortcode — renders the ACF menu data as crawlable,
 * semantically-structured HTML (H2 sections, H3 dishes) plus a
 * Menu / MenuSection / MenuItem JSON-LD graph.
 *
 * Usage: place [amigos_menu] inside the Menu page content (works inside a
 * Fusion Builder column). Optional attributes:
 *   id="123"                      render another page's menu data;
 *   category="food|drinks|kids"   only the sections assigned to that category
 *                                 (ACF "Category page" per section; empty = food).
 * With no id, a page that has no menu data of its own (the category child
 * pages /menu/bouffe/ etc.) reads its parent's — the menu is edited in one place.
 *
 * [amigos_menu_hub] renders the Food / Drinks / Kids landing cards (/menu/).
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'amigos_menu', 'avada_child_render_menu' );
add_shortcode( 'amigos_menu_hub', 'avada_child_render_menu_hub' );

/**
 * Menu categories: slug => FR / EN labels and hub-card taglines.
 */
function avada_child_menu_categories() {
	return array(
		'food'   => array(
			'fr' => array( 'Bouffe', 'Antojitos, tacos, fajitas, enchiladas, burritos, grillades, desserts et menu lunch.' ),
			'en' => array( 'Food', 'Appetizers, tacos, fajitas, enchiladas, burritos, grills, desserts and the lunch menu.' ),
		),
		'drinks' => array(
			'fr' => array( 'Boissons', 'Margaritas signature, cocktails, mojitos, sangrias, bières, tequilas et sans alcool.' ),
			'en' => array( 'Drinks', 'Signature margaritas, cocktails, mojitos, sangrias, beer, tequila and non-alcoholic drinks.' ),
		),
		'kids'   => array(
			'fr' => array( 'Enfants', 'Le menu Hola Amiguito pour les petits amigos.' ),
			'en' => array( 'Kids', 'The Hola Amiguito menu for the little amigos.' ),
		),
	);
}

/**
 * Category of one ACF section row ('' or unknown falls back to food).
 */
function avada_child_menu_section_category( $section ) {
	$c = isset( $section['section_category'] ) ? (string) $section['section_category'] : '';
	return array_key_exists( $c, avada_child_menu_categories() ) ? $c : 'food';
}

/**
 * Anchor of one ACF section row (same rule as the renderer).
 */
function avada_child_menu_section_anchor( $section ) {
	$n = isset( $section['section_name'] ) ? trim( $section['section_name'] ) : '';
	return ! empty( $section['section_anchor'] ) ? sanitize_title( $section['section_anchor'] ) : sanitize_title( $n );
}

/**
 * The page that holds the menu data for $page_id: itself if it has sections,
 * otherwise its parent (category child pages read the /menu/ page's data).
 */
function avada_child_menu_data_post_id( $page_id ) {
	$page_id = absint( $page_id );
	if ( ! $page_id || (int) get_post_meta( $page_id, 'menu_sections', true ) > 0 ) {
		return $page_id;
	}
	$parent = (int) wp_get_post_parent_id( $page_id );
	return ( $parent && (int) get_post_meta( $parent, 'menu_sections', true ) > 0 ) ? $parent : $page_id;
}

/**
 * Published category child pages of a menu data page: category => page ID.
 * Found by the category="" attribute in their [amigos_menu] shortcode.
 */
function avada_child_menu_category_pages( $data_post_id ) {
	static $cache = array();
	$data_post_id = absint( $data_post_id );
	if ( isset( $cache[ $data_post_id ] ) ) {
		return $cache[ $data_post_id ];
	}
	$out      = array();
	$children = get_posts(
		array(
			'post_type'        => 'page',
			'post_parent'      => $data_post_id,
			'post_status'      => 'publish',
			'posts_per_page'   => 20,
			'orderby'          => 'menu_order',
			'order'            => 'ASC',
			'suppress_filters' => true,
		)
	);
	foreach ( $children as $child ) {
		if ( preg_match( '/\[amigos_menu\s[^\]]*category=["\']?(food|drinks|kids)/', $child->post_content, $m ) && ! isset( $out[ $m[1] ] ) ) {
			$out[ $m[1] ] = $child->ID;
		}
	}
	return $cache[ $data_post_id ] = $out;
}

/**
 * Inline script that forwards an old deep link (#anchor) whose section now
 * lives on another category page, e.g. /menu/#tequila -> /menu/boissons/#tequila.
 * Fragments never reach the server, so this cannot be a 301.
 *
 * @param int    $data_post_id Menu data page.
 * @param array  $sections     ALL section rows of that page.
 * @param string $current      Category shown on this page ('' = hub/all).
 */
function avada_child_menu_forward_script( $data_post_id, $sections, $current ) {
	$pages = avada_child_menu_category_pages( $data_post_id );
	$map   = array();
	foreach ( (array) $sections as $section ) {
		$cat    = avada_child_menu_section_category( $section );
		$anchor = avada_child_menu_section_anchor( $section );
		if ( '' !== $anchor && $cat !== $current && isset( $pages[ $cat ] ) ) {
			$map[ $anchor ] = get_permalink( $pages[ $cat ] );
		}
	}
	if ( ! $map ) {
		return '';
	}
	return '<script>(function(m){function f(){var h=location.hash.slice(1);try{h=decodeURIComponent(h)}catch(e){}if(h&&Object.prototype.hasOwnProperty.call(m,h)){location.replace(m[h]+"#"+h)}}f();addEventListener("hashchange",f)})('
		. wp_json_encode( $map, JSON_UNESCAPED_SLASHES ) . ');</script>';
}

/**
 * Default photo display mode for the HTML menu.
 *
 *   'inline' — each dish photo is PERMANENTLY visible beside its item (print-menu style).
 *   'toggle' — photos collapsed behind the per-dish greca-cross button (previous behaviour).
 *
 * Either way the dish name, description and the <img> itself are always in the
 * HTML source, so crawlability is identical between the two modes.
 *
 * Ways to flip it (first match wins):
 *   1. Shortcode attribute ....... [amigos_menu photos="toggle"]
 *   2. URL query string .......... ?menu_photos=toggle   (handy for demoing both
 *                                  versions to the client on the same page)
 *   3. Filter .................... add_filter( 'avada_child_menu_photo_mode', fn() => 'toggle' );
 *   4. This constant (define it in wp-config.php or functions.php to override).
 */
if ( ! defined( 'AVADA_CHILD_MENU_PHOTO_MODE' ) ) {
	define( 'AVADA_CHILD_MENU_PHOTO_MODE', 'inline' );
}

/**
 * Resolve the photo display mode for one render pass.
 *
 * @param string $att Shortcode attribute value ('' when not supplied).
 * @return string 'inline' or 'toggle'.
 */
function avada_child_menu_photo_mode( $att = '' ) {
	$allowed = array( 'inline', 'toggle' );
	$mode    = '';

	if ( in_array( $att, $allowed, true ) ) {
		$mode = $att;
	} elseif ( isset( $_GET['menu_photos'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display preference.
		$q = sanitize_key( wp_unslash( $_GET['menu_photos'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $q, $allowed, true ) ) {
			$mode = $q;
		}
	}

	if ( '' === $mode ) {
		$mode = AVADA_CHILD_MENU_PHOTO_MODE;
	}

	$mode = apply_filters( 'avada_child_menu_photo_mode', $mode );

	return in_array( $mode, $allowed, true ) ? $mode : 'inline';
}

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

/**
 * Split a description that ends in a pipe-separated options line (fillings,
 * sauces, add-ons) into the lead text and the list of options.
 *
 * The data keeps the printed-menu form, e.g.
 *   "… Servies avec riz, salade et haricots frits. Chili con Carne | Légumes | Bœuf haché"
 *   "… sauce rouge épicée. AJOUTEZ : Guacamole | Poulet | Bœuf haché"
 * The options line is everything after the last sentence/label boundary
 * (". ", ": ", ") ", "! ", "? ") that precedes the first "|". A label such as
 * "AJOUTEZ :" or "Fillings:" stays at the end of the lead text.
 * Display only: the stored text (and the JSON-LD description) is unchanged.
 *
 * @param string $text Raw description.
 * @return array{0:string,1:string[]} Lead text ('' if none) and options (empty if no options line).
 */
function avada_child_menu_split_options( $text ) {
	$text  = (string) $text;
	$first = strpos( $text, '|' );
	if ( false === $first ) {
		return array( $text, array() );
	}
	$before = substr( $text, 0, $first );
	$cut    = 0;
	foreach ( array( '. ', ': ', ') ', '! ', '? ' ) as $boundary ) {
		$p = strrpos( $before, $boundary );
		if ( false !== $p && $p + strlen( $boundary ) > $cut ) {
			$cut = $p + strlen( $boundary );
		}
	}
	$options = array_values( array_filter( array_map( 'trim', explode( '|', substr( $text, $cut ) ) ), 'strlen' ) );
	if ( count( $options ) < 2 ) {
		return array( $text, array() );
	}
	return array( rtrim( substr( $text, 0, $cut ) ), $options );
}

/**
 * Echo a description paragraph, with any trailing options line as a bulleted list.
 *
 * @param string $text      Raw description.
 * @param string $p_class   Class for the lead paragraph.
 * @param string $ul_class  Extra class for the options list.
 */
function avada_child_menu_echo_desc( $text, $p_class, $ul_class = '' ) {
	list( $lead, $options ) = avada_child_menu_split_options( $text );
	if ( '' !== $lead ) {
		echo '<p class="' . esc_attr( $p_class ) . '">' . esc_html( $lead ) . '</p>';
	}
	if ( $options ) {
		echo '<ul class="amigos-menu__options' . ( $ul_class ? ' ' . esc_attr( $ul_class ) : '' ) . '">';
		foreach ( $options as $option ) {
			echo '<li>' . esc_html( $option ) . '</li>';
		}
		echo '</ul>';
	}
}

function avada_child_render_menu( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'       => 0,
			'photos'   => '', // 'inline' | 'toggle' — see avada_child_menu_photo_mode().
			'category' => '', // 'food' | 'drinks' | 'kids'; '' = every section.
		),
		$atts,
		'amigos_menu'
	);

	$photo_mode = avada_child_menu_photo_mode( sanitize_key( (string) $atts['photos'] ) );
	$is_inline  = ( 'inline' === $photo_mode );

	$page_id = (int) get_the_ID();
	$post_id = $atts['id'] ? absint( $atts['id'] ) : avada_child_menu_data_post_id( $page_id );
	if ( ! $post_id ) {
		return '';
	}
	if ( ! $page_id ) {
		$page_id = $post_id;
	}

	$sections = function_exists( 'get_field' ) ? get_field( 'menu_sections', $post_id ) : null;
	if ( empty( $sections ) || ! is_array( $sections ) ) {
		return '';
	}

	// Optional category filter (food / drinks / kids). Unknown value = all.
	$all_sections = $sections;
	$category     = sanitize_key( (string) $atts['category'] );
	if ( array_key_exists( $category, avada_child_menu_categories() ) ) {
		$sections = array_values(
			array_filter(
				$sections,
				function ( $s ) use ( $category ) {
					return avada_child_menu_section_category( $s ) === $category;
				}
			)
		);
		if ( ! $sections ) {
			return '';
		}
	} else {
		$category = '';
	}

	$intro     = function_exists( 'get_field' ) ? (string) get_field( 'menu_intro', $post_id ) : '';
	$diet_map  = avada_child_menu_diet_map();
	$permalink = get_permalink( $page_id ); // schema @id/url = the page being viewed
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
	// Old deep links to sections that live on another category page.
	echo avada_child_menu_forward_script( $post_id, $all_sections, $category ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded map.

	// Category pages: the page heading (the only H1) above the menu card.
	if ( $category ) {
		$labels = avada_child_menu_categories();
		echo '<h1 class="amigos-page-title">' . esc_html( $labels[ $category ][ ( 'en' === $lang ) ? 'en' : 'fr' ][0] ) . '</h1>';
	}
	echo '<div class="amigos-menu amigos-menu--photos-' . esc_attr( $photo_mode ) . ( $category ? ' amigos-menu--' . esc_attr( $category ) : '' ) . '" itemscope itemtype="https://schema.org/Menu">';

	if ( '' !== trim( $intro ) ) {
		echo '<p class="amigos-menu__intro">' . esc_html( $intro ) . '</p>';
	}

	// Category jump-nav (helps with a long, many-section menu).
	if ( count( $nav ) > 1 ) {
		$nav_label = ( 'en' === $lang ) ? 'Menu categories' : 'Catégories du menu';
		// Sticky band (opaque, full card width) wrapping the scrollable pill
		// row; pinned just below Avada's sticky header (see menu.js / CSS).
		echo '<div class="amigos-menu__navbar">';
		echo '<div class="amigos-menu__navwrap">';
		echo '<nav class="amigos-menu__nav" aria-label="' . esc_attr( $nav_label ) . '">';
		foreach ( $nav as $n ) {
			echo '<a class="amigos-menu__nav-link" href="#' . esc_attr( $n['anchor'] ) . '">' . esc_html( $n['name'] ) . '</a>';
		}
		echo '</nav>';
		// Large scroll arrows for the pill row (shown by menu.js only when the
		// row overflows in that direction; the native scrollbar is hidden).
		$prev_lbl = ( 'en' === $lang ) ? 'Previous categories' : 'Catégories précédentes';
		$next_lbl = ( 'en' === $lang ) ? 'More categories' : 'Autres catégories';
		echo '<button type="button" class="amigos-menu__nav-arrow amigos-menu__nav-arrow--prev" aria-label="' . esc_attr( $prev_lbl ) . '" hidden><span aria-hidden="true"></span></button>';
		echo '<button type="button" class="amigos-menu__nav-arrow amigos-menu__nav-arrow--next" aria-label="' . esc_attr( $next_lbl ) . '" hidden><span aria-hidden="true"></span></button>';
		echo '</div>';
		echo '</div>';
	}

	// Desktop layout (> 980px): side-nav column + content column. The top band
	// above is hidden there by CSS, and this side-nav is hidden on mobile.
	// Single-section pages (e.g. Kids) have no side-nav: one full-width column.
	echo '<div class="amigos-menu__layout' . ( count( $nav ) > 1 ? '' : ' amigos-menu__layout--single' ) . '">';
	if ( count( $nav ) > 1 ) {
		// The aside is the sticky card; it holds the collapse toggle (desktop
		// only, revealed by menu.js, so it never shows without JS) and the nav.
		// Collapsed, the nav is hidden and the toggle stays as a slim tab.
		$side_id = 'amigos-sidenav';
		echo '<div class="amigos-menu__aside">';
		echo '<button type="button" class="amigos-menu__side-toggle" aria-expanded="true" aria-controls="' . esc_attr( $side_id ) . '" hidden>';
		echo '<span class="amigos-menu__side-toggle-label">Sections</span><span class="amigos-menu__side-toggle-chev" aria-hidden="true"></span>';
		echo '</button>';
		echo '<nav id="' . esc_attr( $side_id ) . '" class="amigos-menu__sidenav" aria-label="' . esc_attr( $nav_label ) . '">';
		echo '<ul class="amigos-menu__sidenav-list">';
		foreach ( $nav as $n ) {
			echo '<li><a class="amigos-menu__sidenav-link" href="#' . esc_attr( $n['anchor'] ) . '">' . esc_html( $n['name'] ) . '</a></li>';
		}
		echo '</ul>';
		echo '</nav>';
		echo '</div>';
		// Apply a saved "collapsed" choice before first paint (no layout jump).
		// The class only has an effect inside the desktop media query.
		echo '<script>try{if(localStorage.getItem("amigosSidenav")==="collapsed"){document.currentScript.parentNode.classList.add("is-side-collapsed");}}catch(e){}</script>';
	}
	echo '<div class="amigos-menu__content">';

	foreach ( $sections as $section ) {
		$name = isset( $section['section_name'] ) ? trim( $section['section_name'] ) : '';
		if ( '' === $name ) {
			continue;
		}
		$anchor = ! empty( $section['section_anchor'] ) ? sanitize_title( $section['section_anchor'] ) : sanitize_title( $name );
		$desc   = isset( $section['section_description'] ) ? trim( $section['section_description'] ) : '';
		$items  = ( ! empty( $section['items'] ) && is_array( $section['items'] ) ) ? $section['items'] : array();

		$items_schema = array();

		$panel_id = $anchor . '-panel';
		echo '<section class="amigos-menu__section" id="' . esc_attr( $anchor ) . '">';
		// The pink band is a plain heading. On mobile only (<= 980px), menu.js
		// wraps the name in a disclosure button (aria-expanded/aria-controls +
		// chevron) that collapses the panel below; on desktop it stays a heading.
		echo '<h2 class="amigos-menu__section-title" data-panel="' . esc_attr( $panel_id ) . '">';
		echo '<span class="amigos-menu__section-name">' . esc_html( $name ) . '</span>';
		echo '</h2>';
		// Decorative multi-colour Aztec greca divider (image, cropped from the
		// printed PNG menu). Purely presentational — no SEO cost.
		echo '<div class="amigos-menu__greca" role="presentation"></div>';
		echo '<div class="amigos-menu__section-panel" id="' . esc_attr( $panel_id ) . '">';
		if ( '' !== $desc ) {
			avada_child_menu_echo_desc( $desc, 'amigos-menu__section-desc', 'amigos-menu__options--section' );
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

			// Photo markup is identical in both modes (same <img>, same source
			// position within the item) — only where the wrapper sits and how
			// CSS presents it changes.
			$photo_html = '';
			if ( $has_img ) {
				// Per-language alt text. WPML keeps a duplicate attachment per
				// language, so on the EN menu ACF normally hands us the EN
				// attachment and its own (English) alt — nothing to do. But the
				// FR original also carries the English string in _amigos_alt_en,
				// as a safety net for when the ID is NOT remapped (a dish whose
				// image has no EN duplicate yet). Order: EN override, then the
				// attachment's own alt, then the dish name.
				$att_id = ! empty( $image['ID'] ) ? (int) $image['ID'] : 0;
				$alt    = '';
				if ( $att_id && 'en' === $lang ) {
					$alt = trim( (string) get_post_meta( $att_id, '_amigos_alt_en', true ) );
				}
				if ( '' === $alt ) {
					$alt = ! empty( $image['alt'] ) ? $image['alt'] : $item_name;
				}
				// The U EATS dish shots are cut-out plates on a transparent
				// background; a normal photo is a rectangle that wants a frame.
				// PNG => cut-out (float it on the paper), anything else => photo.
				$mime      = ! empty( $image['mime_type'] ) ? $image['mime_type'] : '';
				$is_cutout = ( 'image/png' === $mime )
					|| ( '' === $mime && preg_match( '/\.png$/i', (string) $image['url'] ) );
				// Serve a resized version, not the full-size upload. If the file
				// is too small to have a medium_large/large size (cut-outs that
				// were trimmed to their content can be < 768px wide), use the
				// full file — it is small anyway — rather than the 300px
				// "medium", which looks soft at the enlarged hover size.
				$img_src = $image['url'];
				foreach ( array( 'medium_large', 'large' ) as $sz ) {
					if ( ! empty( $image['sizes'][ $sz ] ) ) {
						$img_src = $image['sizes'][ $sz ];
						break;
					}
				}
				$img_class   = 'amigos-menu__item-img' . ( $is_cutout ? ' amigos-menu__item-img--cutout' : '' );
				$photo_html  = '<div class="amigos-menu__photo" id="' . esc_attr( $photo_id ) . '">';
				if ( $is_inline ) {
					// Enlarge: the photo is a real button. Desktop hover/focus
					// scales it in place (CSS transform, so nothing reflows);
					// click/tap/Enter opens a native popover with a larger view
					// — no JS, Esc and tap-outside close it, and it renders in
					// the browser top layer so it can never be clipped.
					$zoom_id    = $photo_id . '-zoom';
					$zoom_src   = ! empty( $image['sizes']['large'] ) ? $image['sizes']['large'] : $image['url'];
					$zoom_label = ( 'en' === $lang ) ? 'Enlarge photo: ' . $item_name : 'Agrandir la photo : ' . $item_name;
					$close_lbl  = ( 'en' === $lang ) ? 'Close' : 'Fermer';
					$photo_html .= '<button type="button" class="amigos-menu__zoom" popovertarget="' . esc_attr( $zoom_id ) . '" aria-label="' . esc_attr( $zoom_label ) . '">';
					$photo_html .= '<img class="' . esc_attr( $img_class ) . '" src="' . esc_url( $img_src ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
					$photo_html .= '</button>';
					$photo_html .= '<div class="amigos-menu__zoom-pop" id="' . esc_attr( $zoom_id ) . '" popover>';
					$photo_html .= '<figure class="amigos-menu__zoom-fig' . ( $is_cutout ? ' amigos-menu__zoom-fig--cutout' : '' ) . '">';
					$photo_html .= '<img src="' . esc_url( $zoom_src ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
					$photo_html .= '<figcaption>' . esc_html( $item_name ) . '</figcaption>';
					$photo_html .= '</figure>';
					$photo_html .= '<button type="button" class="amigos-menu__zoom-close" popovertarget="' . esc_attr( $zoom_id ) . '" popovertargetaction="hide" aria-label="' . esc_attr( $close_lbl ) . '"><span aria-hidden="true">&times;</span></button>';
					$photo_html .= '</div>';
				} else {
					$photo_html .= '<img class="' . esc_attr( $img_class ) . '" src="' . esc_url( $img_src ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" />';
				}
				$photo_html .= '</div>';
			}

			echo '<li class="amigos-menu__item' . ( $has_img ? ' amigos-menu__item--has-img' : '' ) . '">';

			// Inline mode: the photo comes FIRST in the source so that on phones
			// it can float right and the description wraps around/under it
			// (custom.css). On wider screens flex `order` puts it back on the
			// right as a sibling column, so the visual layout is unchanged.
			if ( $has_img && $is_inline ) {
				echo $photo_html; // phpcs:ignore WordPress.Security.EscapingOutput -- built with esc_url/esc_attr above.
			}

			echo '<div class="amigos-menu__item-body">';
			echo '<div class="amigos-menu__item-head">';

			// Photo toggle: a real accessible button, only in toggle mode.
			// Dish name + description ALWAYS stay in the HTML; the photo is also
			// in the HTML, just visually collapsed until expanded (never JS-injected).
			if ( $has_img && ! $is_inline ) {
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
				avada_child_menu_echo_desc( $item_desc, 'amigos-menu__item-desc' );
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

			// Toggle mode: collapsible photo panel inside the text body — present
			// in the HTML source (SEO), hidden via CSS until the toggle fires.
			if ( $has_img && ! $is_inline ) {
				echo $photo_html; // phpcs:ignore WordPress.Security.EscapingOutput -- built with esc_url/esc_attr above.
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
		echo '</div>'; // .amigos-menu__section-panel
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

	echo '</div>'; // .amigos-menu__content
	echo '</div>'; // .amigos-menu__layout
	echo '</div>'; // .amigos-menu

	// Floating "back to top" button (menu.js moves it to <body> and shows it
	// after ~one viewport of scrolling). Not rendered by the hub shortcode.
	echo '<button type="button" class="amigos-totop" aria-label="' . esc_attr( ( 'en' === $lang ) ? 'Back to top' : 'Retour en haut' ) . '"><span aria-hidden="true"></span></button>';

	// --- Emit the Menu JSON-LD graph ---
	if ( $menu_sections_schema ) {
		$menu_schema = array(
			'@context'       => 'https://schema.org',
			'@type'          => 'Menu',
			'@id'            => $permalink . '#menu',
			'name'           => wp_strip_all_tags( html_entity_decode( get_the_title( $page_id ), ENT_QUOTES, 'UTF-8' ) ),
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

/**
 * [amigos_menu_hub] — Food / Drinks / Kids landing cards for the /menu/ page.
 * Each card links to its category page; ItemList JSON-LD lists the three.
 */
function avada_child_render_menu_hub() {
	$page_id  = (int) get_the_ID();
	$data_id  = avada_child_menu_data_post_id( $page_id );
	$sections = ( $data_id && function_exists( 'get_field' ) ) ? get_field( 'menu_sections', $data_id ) : array();
	$pages    = avada_child_menu_category_pages( $data_id );
	if ( ! $pages ) {
		return '';
	}
	$lang = apply_filters( 'wpml_current_language', null );
	$lang = ( 'en' === $lang ) ? 'en' : 'fr';
	$cta  = ( 'en' === $lang ) ? 'View the menu' : 'Voir le menu';

	ob_start();
	echo avada_child_menu_forward_script( $data_id, is_array( $sections ) ? $sections : array(), '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<div class="amigos-hub">';
	echo '<h1 class="amigos-page-title">' . esc_html( ( 'en' === $lang ) ? 'Our menu' : 'Notre menu' ) . '</h1>';
	echo '<p class="amigos-page-intro">' . esc_html( ( 'en' === $lang ) ? 'Pick a section to explore.' : 'Choisissez une section.' ) . '</p>';
	echo '<ul class="amigos-hub__cards">';
	$list = array();
	$pos  = 0;
	foreach ( avada_child_menu_categories() as $slug => $labels ) {
		if ( empty( $pages[ $slug ] ) ) {
			continue;
		}
		$url   = get_permalink( $pages[ $slug ] );
		$title = $labels[ $lang ][0];
		echo '<li class="amigos-hub__item">';
		echo '<a class="amigos-hub__card amigos-hub__card--' . esc_attr( $slug ) . '" href="' . esc_url( $url ) . '">';
		echo '<h2 class="amigos-hub__title">' . esc_html( $title ) . '</h2>';
		echo '<span class="amigos-hub__greca" aria-hidden="true"></span>';
		echo '<span class="amigos-hub__text">' . esc_html( $labels[ $lang ][1] ) . '</span>';
		echo '<span class="amigos-hub__cta">' . esc_html( $cta ) . '<span aria-hidden="true"> &rarr;</span></span>';
		echo '</a>';
		echo '</li>';
		$list[] = array(
			'@type'    => 'ListItem',
			'position' => ++$pos,
			'name'     => wp_strip_all_tags( html_entity_decode( get_the_title( $pages[ $slug ] ), ENT_QUOTES, 'UTF-8' ) ),
			'url'      => $url,
		);
	}
	echo '</ul>';
	echo '</div>';
	$schema = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'ItemList',
		'@id'             => get_permalink( $page_id ) . '#menus',
		'name'            => wp_strip_all_tags( html_entity_decode( get_the_title( $page_id ), ENT_QUOTES, 'UTF-8' ) ),
		'itemListElement' => $list,
	);
	echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	return ob_get_clean();
}
