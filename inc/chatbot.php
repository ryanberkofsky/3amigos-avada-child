<?php
/**
 * Simulated demo chatbot — floating button + chat panel, brand-styled.
 *
 * IMPORTANT: this is a DEMO. There is no AI, no API call and no data leaves the
 * page. Replies are scripted keyword matches, defined here in PHP so they can be
 * edited without touching JS. The panel is labelled as a demo on purpose — it is
 * meant to show the client what a booking/support bot would feel like, not to
 * pass itself off as a working one.
 *
 * Real site data (location names, hours, key URLs) is passed in so the canned
 * answers stay true rather than invented.
 *
 * @package Avada_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'avada_child_chatbot_assets', 30 );
add_action( 'wp_footer', 'avada_child_chatbot_markup', 5 );

/**
 * Should the demo bot appear at all? Filterable so it can be switched off in
 * one line before this ever reaches production.
 */
function avada_child_chatbot_enabled() {
	return (bool) apply_filters( 'avada_child_chatbot_enabled', true );
}

/**
 * Scripted knowledge base for the current language.
 */
function avada_child_chatbot_script( $en = false ) {
	// Real location names + a menu URL, so the demo answers with true content.
	$locations = array();
	$q = new WP_Query(
		array(
			'post_type'      => 'restaurant-3-amigos',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $q->posts as $lid ) {
		$nom = get_field( 'nom_du_restaurant', $lid );
		if ( $nom ) {
			$locations[] = array( 'name' => $nom, 'url' => get_permalink( $lid ) );
		}
	}
	wp_reset_postdata();

	$menu_page = apply_filters( 'wpml_object_id', 949, 'page', true, $en ? 'en' : 'fr' );
	$menu_url  = $menu_page ? get_permalink( $menu_page ) : home_url( '/menu/' );

	$loc_list = implode( ', ', wp_list_pluck( $locations, 'name' ) );

	// Each intent: keywords to match, and the scripted reply.
	$intents = $en ? array(
		array(
			'id'      => 'hours',
			'chip'    => 'Opening hours',
			'keys'    => array( 'hour', 'open', 'close', 'time', 'today', 'tonight' ),
			'reply'   => 'Most of our restaurants are open from 11:00 until late, seven days a week. Hours vary a little by location and season — the exact hours for each one are on its page, always up to date.',
			'actions' => array( array( 'label' => 'See all locations', 'url' => home_url( '/en/restaurants/' ) ) ),
		),
		array(
			'id'      => 'locations',
			'chip'    => 'Locations',
			'keys'    => array( 'location', 'where', 'address', 'near', 'restaurant', 'parking' ),
			'keys_any' => $loc_list,
			'reply'   => 'We have ' . count( $locations ) . ' restaurants: ' . $loc_list . '. Each page has the address, hours, a map and directions.',
			'actions' => array( array( 'label' => 'Find a restaurant', 'url' => home_url( '/en/restaurants/' ) ) ),
		),
		array(
			'id'      => 'menu',
			'chip'    => 'Menu',
			'keys'    => array( 'menu', 'eat', 'food', 'taco', 'vegan', 'vegetarian', 'gluten', 'allerg', 'kids', 'price' ),
			'reply'   => 'Our full menu — tacos, fajitas, burritos, salads, desserts and drinks — is on the site with photos. Gluten-sensitive options are available on many dishes; just ask your server.',
			'actions' => array( array( 'label' => 'View the menu', 'url' => $menu_url ) ),
		),
		array(
			'id'      => 'reservation',
			'chip'    => 'Reservations',
			'keys'    => array( 'reserv', 'book', 'table', 'group', 'party', 'birthday' ),
			'reply'   => 'You can book online in a few seconds. Pick your restaurant and the booking page opens with live availability. For larger groups there is a group reservation form.',
			'actions' => array( array( 'label' => 'Book a table', 'url' => home_url( '/en/restaurants/' ) ) ),
		),
		array(
			'id'      => 'promos',
			'chip'    => 'Promotions',
			'keys'    => array( 'promo', 'deal', 'special', 'offer', 'happy hour', '5 a 7', 'discount', 'event' ),
			'reply'   => 'There are always a few things running — 5 à 7 specials, seasonal promotions and events at individual restaurants. The promotions page has whatever is current.',
			'actions' => array( array( 'label' => 'See promotions', 'url' => home_url( '/en/promotions/' ) ) ),
		),
		array(
			// "Watch the game" is a real search intent for these restaurants, so
			// the demo should answer it rather than fall back.
			'id'      => 'sports',
			'chip'    => 'Watch the game',
			'keys'    => array( 'game', 'sport', 'tv', 'screen', 'hockey', 'canadiens', 'habs', 'soccer', 'football', 'ufc', 'match', 'watch' ),
			'reply'   => 'Several of our restaurants have screens and show the game — it varies by location, and each location page lists what that restaurant offers. Call ahead if you want a table with a good view of a specific match.',
			'actions' => array( array( 'label' => 'Find a restaurant', 'url' => home_url( '/en/restaurants/' ) ) ),
		),
	) : array(
		array(
			'id'      => 'hours',
			'chip'    => "Heures d'ouverture",
			'keys'    => array( 'heure', 'ouvert', 'ferm', 'horaire', "aujourd'hui", 'ce soir', 'ouvre' ),
			'reply'   => 'La plupart de nos restaurants sont ouverts dès 11h00 et en soirée, 7 jours sur 7. Les heures varient un peu selon la succursale et la saison — les heures exactes sont sur la page de chaque restaurant, toujours à jour.',
			'actions' => array( array( 'label' => 'Voir les succursales', 'url' => home_url( '/restaurants/' ) ) ),
		),
		array(
			'id'      => 'locations',
			'chip'    => 'Nos restaurants',
			'keys'    => array( 'succursale', 'où', 'ou est', 'adresse', 'près', 'restaurant', 'stationnement' ),
			'keys_any' => $loc_list,
			'reply'   => 'Nous avons ' . count( $locations ) . ' restaurants : ' . $loc_list . '. Chaque page contient l\'adresse, les heures, une carte et l\'itinéraire.',
			'actions' => array( array( 'label' => 'Trouver un restaurant', 'url' => home_url( '/restaurants/' ) ) ),
		),
		array(
			'id'      => 'menu',
			'chip'    => 'Menu',
			'keys'    => array( 'menu', 'manger', 'bouffe', 'taco', 'végé', 'vegan', 'gluten', 'allerg', 'enfant', 'prix' ),
			'reply'   => 'Notre menu complet — tacos, fajitas, burritos, salades, desserts et boissons — est sur le site avec photos. Des options sans gluten sont offertes sur plusieurs plats; demandez à votre serveur.',
			'actions' => array( array( 'label' => 'Voir le menu', 'url' => $menu_url ) ),
		),
		array(
			'id'      => 'reservation',
			'chip'    => 'Réservation',
			'keys'    => array( 'réserv', 'reserv', 'table', 'groupe', 'anniversaire', 'party' ),
			'reply'   => 'Vous pouvez réserver en ligne en quelques secondes. Choisissez votre restaurant et la page de réservation s\'ouvre avec les disponibilités en temps réel. Pour les grands groupes, un formulaire dédié est disponible.',
			'actions' => array( array( 'label' => 'Réserver une table', 'url' => home_url( '/restaurants/' ) ) ),
		),
		array(
			'id'      => 'promos',
			'chip'    => 'Promotions',
			'keys'    => array( 'promo', 'rabais', 'spécial', 'special', 'offre', '5 à 7', '5 a 7', 'événement', 'evenement' ),
			'reply'   => 'Il y a toujours quelque chose en cours — 5 à 7, promotions saisonnières et événements dans certaines succursales. La page promotions présente ce qui est offert en ce moment.',
			'actions' => array( array( 'label' => 'Voir les promotions', 'url' => home_url( '/promotions/' ) ) ),
		),
		array(
			// « Voir le match » est une vraie intention de recherche ici : le démo
			// doit y répondre plutôt que de retomber sur le message générique.
			'id'      => 'sports',
			'chip'    => 'Voir le match',
			'keys'    => array( 'match', 'sport', 'tv', 'écran', 'ecran', 'hockey', 'canadiens', 'soccer', 'football', 'ufc', 'partie', 'regarder' ),
			'reply'   => 'Plusieurs de nos restaurants ont des écrans et diffusent les matchs — ça varie selon la succursale, et chaque page de restaurant indique ce qui est offert sur place. Appelez à l\'avance si vous voulez une table avec une bonne vue sur un match en particulier.',
			'actions' => array( array( 'label' => 'Trouver un restaurant', 'url' => home_url( '/restaurants/' ) ) ),
		),
	);

	return array(
		'intents'  => $intents,
		'strings'  => $en ? array(
			'title'       => '3 Amigos — Assistant',
			'subtitle'    => 'Demo assistant · scripted replies',
			'open'        => 'Open the chat assistant',
			'close'       => 'Close chat',
			'placeholder' => 'Ask about hours, menu, reservations…',
			'send'        => 'Send',
			'greeting'    => 'Hola! 👋 I can help with hours, locations, the menu, reservations and current promotions. What are you looking for?',
			'fallback'    => "I'm a demo assistant, so I only know a few topics: hours, locations, menu, reservations and promotions. Try one of the buttons below — or call the restaurant directly and a human will sort you out.",
			'demoNote'    => 'Demo — scripted replies, no AI',
			'you'         => 'You',
			'bot'         => 'Assistant',
		) : array(
			'title'       => '3 Amigos — Assistant',
			'subtitle'    => 'Assistant démo · réponses scriptées',
			'open'        => "Ouvrir l'assistant de clavardage",
			'close'       => 'Fermer',
			'placeholder' => 'Heures, menu, réservation…',
			'send'        => 'Envoyer',
			'greeting'    => 'Hola ! 👋 Je peux vous aider avec les heures, les succursales, le menu, les réservations et les promotions en cours. Que cherchez-vous ?',
			'fallback'    => "Je suis un assistant de démonstration : je connais seulement quelques sujets — heures, succursales, menu, réservations et promotions. Essayez un des boutons ci-dessous, ou appelez directement le restaurant.",
			'demoNote'    => 'Démo — réponses scriptées, sans IA',
			'you'         => 'Vous',
			'bot'         => 'Assistant',
		),
	);
}

function avada_child_chatbot_assets() {
	if ( ! avada_child_chatbot_enabled() ) {
		return;
	}
	$js = AVADA_CHILD_DIR . '/assets/js/chatbot.js';
	if ( ! file_exists( $js ) ) {
		return;
	}
	wp_enqueue_script( 'avada-child-chatbot', AVADA_CHILD_URI . '/assets/js/chatbot.js', array(), filemtime( $js ), true );

	$lang = apply_filters( 'wpml_current_language', null );
	wp_localize_script( 'avada-child-chatbot', 'AmigosBot', avada_child_chatbot_script( 'en' === $lang ) );
}

function avada_child_chatbot_markup() {
	if ( ! avada_child_chatbot_enabled() || ! wp_script_is( 'avada-child-chatbot', 'enqueued' ) ) {
		return;
	}
	// The widget builds itself in JS; this is just the mount point, so no
	// chat markup is in the DOM (or the crawlable page) until it is opened.
	echo '<div id="amigos-bot" class="amigos-bot" data-demo="1"></div>';
}
