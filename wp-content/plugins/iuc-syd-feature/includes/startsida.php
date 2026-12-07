<?php
/**
 * Startsida (from the team's startsida-skal branch) and the links between the
 * member pages.
 *
 * The front page is a full-screen template with the portal menu. The menu
 * points at the real pages (Nyheter & event, Mitt företag, Personlig kontakt),
 * and events, news, new companies and the member's own name and company are
 * read from the data the admin pages manage. The forum column is still the
 * prototype content until the community is connected.
 *
 * Shortcode: [iuc_syd_startsida]
 *
 * @package IUC_Syd_Portal_Features
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The pages the portal menu links to, found by the shortcode they contain, so
 * it does not matter what a page is called or what its address is.
 */
function iuc_startsida_pages() {
	return array(
		'news'       => '[iuc_news',
		'my_company' => '[iuc_my_company',
		'contact'    => '[iuc_private_request_form',
	);
}

/**
 * Oldest published page that contains the shortcode, or 0.
 */
function iuc_find_page_with_shortcode( $needle ) {
	global $wpdb;

	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1",
			'%' . $wpdb->esc_like( $needle ) . '%'
		)
	);
}

/**
 * Address of one of those pages, or '#' while it does not exist.
 */
function iuc_startsida_page_url( $key ) {
	$pages = iuc_startsida_pages();

	if ( empty( $pages[ $key ] ) ) {
		return '#';
	}

	$page_id = iuc_find_page_with_shortcode( $pages[ $key ] );

	return $page_id ? get_permalink( $page_id ) : '#';
}

function iuc_startsida_is_startsida() {
	$post = get_queried_object();

	return is_front_page() || ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'iuc_syd_startsida' ) );
}

function iuc_startsida_enqueue_assets() {
	if ( ! iuc_startsida_is_startsida() ) {
		return;
	}

	wp_enqueue_style( 'iuc-startsida-style', IUC_PORTAL_FEATURES_URL . 'assets/startsida/startsida.css', array(), '1.1.0' );
	wp_enqueue_script( 'iuc-startsida-script', IUC_PORTAL_FEATURES_URL . 'assets/startsida/startsida.js', array(), '1.1.0', true );
	wp_localize_script(
		'iuc-startsida-script',
		'iucPortalData',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'iuc_portal_nonce' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'iuc_startsida_enqueue_assets' );

/**
 * Topic of an event, guessed from its title, for the topic filter.
 */
function iuc_startsida_topic( $title ) {
	$map = array(
		'Artificiell intelligens' => array( 'ai', 'kickstart' ),
		'Cybersäkerhet'           => array( 'cyber' ),
		'Effektivisering'         => array( 'effektivisering', '5s' ),
		'Hållbarhet'              => array( 'hållbarhet' ),
		'Kompetensutveckling'     => array( 'kompetens' ),
		'Automation'              => array( 'automation' ),
	);

	$title = mb_strtolower( $title );

	foreach ( $map as $topic => $words ) {
		foreach ( $words as $word ) {
			if ( preg_match( '/(^|[^\p{L}])' . preg_quote( $word, '/' ) . '/u', $title ) ) {
				return $topic;
			}
		}
	}

	return '';
}

/**
 * Upcoming events, soonest first.
 */
function iuc_startsida_upcoming_events( $limit ) {
	$posts = get_posts(
		array(
			'post_type'      => 'iuc_news',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'meta_key'       => IUC_NEWS_DATE_META,
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => array(
				'relation' => 'AND',
				array(
					'key'   => IUC_NEWS_TYPE_META,
					'value' => 'event',
				),
				array(
					'key'     => IUC_NEWS_DATE_META,
					'value'   => wp_date( 'Y-m-d\TH:i' ),
					'compare' => '>=',
					'type'    => 'CHAR',
				),
			),
		)
	);

	return $posts;
}

function iuc_startsida_get_data() {
	$user = wp_get_current_user();
	$news = iuc_startsida_page_url( 'news' );

	if ( is_user_logged_in() ) {
		$company_id   = function_exists( 'iuc_company_id_for_user' ) ? (int) iuc_company_id_for_user( $user->ID ) : 0;
		$user_name    = $user->display_name;
		$company_name = $company_id ? get_the_title( $company_id ) : 'Inget företag kopplat';
		$profile_url  = iuc_startsida_page_url( 'my_company' );
	} else {
		$user_name    = 'Gäst';
		$company_name = 'Logga in';
		$profile_url  = wp_login_url( home_url( '/' ) );
	}

	// Events.
	$events   = array();
	$upcoming = iuc_startsida_upcoming_events( 4 );

	foreach ( $upcoming as $event ) {
		$stamp    = strtotime( (string) get_post_meta( $event->ID, IUC_NEWS_DATE_META, true ) );
		$events[] = array(
			'day'      => $stamp ? date_i18n( 'j', $stamp ) : '',
			'month'    => $stamp ? mb_strtoupper( date_i18n( 'M', $stamp ) ) : '',
			'title'    => get_the_title( $event ),
			'location' => (string) get_post_meta( $event->ID, IUC_NEWS_LOCATION_META, true ),
			'topic'    => iuc_startsida_topic( $event->post_title ),
			'url'      => $news,
		);
	}

	// The soonest event is pinned at the top; without one, the latest news item.
	if ( $upcoming ) {
		$first    = $upcoming[0];
		$stamp    = strtotime( (string) get_post_meta( $first->ID, IUC_NEWS_DATE_META, true ) );
		$featured = array(
			'badge'    => 'NÄSTA AKTIVITET',
			'title'    => get_the_title( $first ),
			'excerpt'  => wp_trim_words( wp_strip_all_tags( $first->post_content ), 30 ),
			'deadline' => $stamp ? date_i18n( 'j F Y', $stamp ) : '',
			'cta_text' => 'Läs mer och anmäl',
			'cta_url'  => $news,
		);
	} else {
		$featured = array(
			'badge'    => 'FRÅN IUC SYD',
			'title'    => 'Inga kommande aktiviteter just nu',
			'excerpt'  => 'Nya event publiceras här så fort de är klara.',
			'deadline' => '',
			'cta_text' => 'Se alla nyheter',
			'cta_url'  => $news,
		);
	}

	// News.
	$news_items = array();

	foreach ( get_posts(
		array(
			'post_type'      => 'iuc_news',
			'post_status'    => 'publish',
			'posts_per_page' => 3,
			'meta_key'       => IUC_NEWS_TYPE_META,
			'meta_value'     => 'news',
		)
	) as $item ) {
		$news_items[] = array(
			'date'    => get_the_date( 'j M', $item ),
			'title'   => get_the_title( $item ),
			'excerpt' => wp_trim_words( wp_strip_all_tags( $item->post_content ), 16 ),
			'url'     => $news,
		);
	}

	// Sidebar: the two newest news items or upcoming events. A click opens the
	// detail view on the news page (?nyhet=ID).
	$sidebar_items = array();
	$news_types    = function_exists( 'iuc_news_types' ) ? iuc_news_types() : array();

	foreach ( get_posts(
		array(
			'post_type'      => 'iuc_news',
			'post_status'    => 'publish',
			'posts_per_page' => 2,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => iuc_news_meta_query( 'all' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	) as $item ) {
		$item_type = (string) get_post_meta( $item->ID, IUC_NEWS_TYPE_META, true );
		$item_date = (string) get_post_meta( $item->ID, IUC_NEWS_DATE_META, true );
		$item_text = function_exists( 'iuc_news_card_text' )
			? iuc_news_card_text( $item )
			: wp_trim_words( wp_strip_all_tags( $item->post_content ), 20 );

		$sidebar_items[] = array(
			'type_label' => isset( $news_types[ $item_type ] ) ? $news_types[ $item_type ] : 'Nyhet',
			'date_label' => ( 'event' === $item_type && $item_date ) ? iuc_news_format_date( $item_date ) : get_the_date( 'j M Y', $item ),
			'title'      => get_the_title( $item ),
			'text'       => $item_text,
			'url'        => '#' === $news ? '#' : add_query_arg( 'nyhet', (int) $item->ID, $news ) . '#iuc-news',
		);
	}

	// Newest approved companies.
	$new_members = array();

	foreach ( get_posts(
		array(
			'post_type'      => 'iuc_company',
			'post_status'    => 'publish',
			'posts_per_page' => 2,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	) as $company ) {
		$new_members[] = array(
			'name'     => get_the_title( $company ),
			'city'     => (string) get_post_meta( $company->ID, 'iuc_city', true ),
			'industry' => (string) get_post_meta( $company->ID, 'iuc_industry', true ),
			'url'      => '#',
		);
	}

	return array(
		'user_name'    => $user_name,
		'first_name'   => explode( ' ', trim( $user_name ) )[0],
		'company_name' => $company_name,
		'urls'         => array(
			'news'       => $news,
			'my_company' => $profile_url,
			'contact'    => iuc_startsida_page_url( 'contact' ),
		),
		'amnen'        => array( 'Automation', 'Artificiell intelligens', 'Cybersäkerhet', 'Effektivisering', 'Hållbarhet', 'Kompetensutveckling' ),
		'featured_iuc' => $featured,
		'news_items'   => $news_items,
		'events'       => $events,
		'sidebar_items' => $sidebar_items,
		'new_members'  => $new_members,
		'forum_posts'  => iuc_startsida_forum_posts(),
	);
}

/**
 * Forum column. Prototype content until the community (BuddyPress) is connected.
 */
function iuc_startsida_forum_posts() {
	return array(
		array(
			'id'           => 101,
			'initials'     => 'ES',
			'author'       => 'Erik Sandberg',
			'company'      => 'Nordisk Plåtteknik AB',
			'company_url'  => '#',
			'time'         => '2 tim sedan',
			'post_type'    => 'Fråga till nätverket',
			'topic'        => 'Automation',
			'is_iuc_reply' => true,
			'body'         => 'Någon som har erfarenhet av att koppla ihop ERP-systemet med en robotcell? Vi funderar på hur vi hanterar orderdata på ett säkert sätt.',
			'comments'     => array(
				array(
					'author'  => 'Maria Bergström',
					'company' => 'Ystad Pumpteknik AB',
					'is_iuc'  => false,
					'text'    => 'Vi gjorde det i våras. Det som tog mest tid var att bestämma vilket system som äger orderdatan.',
				),
				array(
					'author'  => 'IUC Syd',
					'company' => 'Rådgivare IUC Syd',
					'is_iuc'  => true,
					'text'    => 'Vi kan koppla ihop er med fler medlemsföretag som jobbat med detta. Hör av er om ni vill boka ett kort avstämningsmöte.',
				),
			),
		),
		array(
			'id'           => 102,
			'initials'     => 'MB',
			'author'       => 'Maria Bergström',
			'company'      => 'Ystad Pumpteknik AB',
			'company_url'  => '#',
			'time'         => '3 dagar sedan',
			'post_type'    => 'Söker samarbete',
			'topic'        => 'Cybersäkerhet',
			'is_iuc_reply' => false,
			'body'         => 'Vi vill gå igenom vår cybersäkerhet inför skärpta kundkrav (NIS2). Finns det fler företag i Skåne som står inför samma sak och vill utbyta erfarenheter?',
			'comments'     => array(
				array(
					'author'  => 'Johan Nilsson',
					'company' => 'Trelleborg Verktyg AB',
					'is_iuc'  => false,
					'text'    => 'Vi håller precis på med en kartläggning och deltar gärna i ett gemensamt erfarenhetsutbyte.',
				),
			),
		),
	);
}

function iuc_startsida_render_shortcode() {
	$data = iuc_startsida_get_data();

	ob_start();
	include IUC_PORTAL_FEATURES_PATH . 'templates/startsida-view.php';

	return ob_get_clean();
}
add_shortcode( 'iuc_syd_startsida', 'iuc_startsida_render_shortcode' );

/**
 * The start page uses its own full-screen template, without the theme's header.
 */
function iuc_startsida_fullscreen_template( $template ) {
	if ( iuc_startsida_is_startsida() && file_exists( IUC_PORTAL_FEATURES_PATH . 'templates/canvas.php' ) ) {
		return IUC_PORTAL_FEATURES_PATH . 'templates/canvas.php';
	}

	return $template;
}
add_filter( 'template_include', 'iuc_startsida_fullscreen_template', PHP_INT_MAX );