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
		'members'    => '[iuc_member_companies',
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

	$css = IUC_STARTSIDA_PATH . 'assets/startsida/startsida.css';
	$js  = IUC_STARTSIDA_PATH . 'assets/startsida/startsida.js';

	wp_enqueue_style( 'iuc-startsida-style', IUC_STARTSIDA_URL . 'assets/startsida/startsida.css', array(), file_exists( $css ) ? (string) filemtime( $css ) : '1.2.0' );
	wp_enqueue_script( 'iuc-startsida-script', IUC_STARTSIDA_URL . 'assets/startsida/startsida.js', array(), file_exists( $js ) ? (string) filemtime( $js ) : '1.2.0', true );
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
	$upcoming = iuc_startsida_upcoming_events( 3 );

	foreach ( array_slice( $upcoming, 1 ) as $event ) {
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

$default_image = IUC_STARTSIDA_URL . 'assets/images/featured-industri.png';

	// The soonest event is pinned at the top; without one, the latest news item.
	if ( $upcoming ) {
		$first    = $upcoming[0];
		$stamp    = strtotime( (string) get_post_meta( $first->ID, IUC_NEWS_DATE_META, true ) );
		$featured = array(
			'badge'    => 'NÄSTA AKTIVITET',
			'title'    => get_the_title( $first ),
			'excerpt'  => wp_trim_words( wp_strip_all_tags( $first->post_content ), 30 ),
			'deadline' => $stamp ? date_i18n( 'j F Y', $stamp ) : '',
			'image'    => get_the_post_thumbnail_url( $first->ID, 'large' ) ?: $default_image,
			'cta_text' => 'Läs mer och anmäl',
			'cta_url'  => $news,
		);
	} else {
		$featured = array(
			'badge'    => 'FRÅN IUC SYD',
			'title'    => 'Inga kommande aktiviteter just nu',
			'excerpt'  => 'Nya event publiceras här så fort de är klara.',
			'deadline' => '',
			'image'    => $default_image,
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
			'posts_per_page' => 2,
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

	// Newest approved companies.
	$new_members = array();
	$members_url = iuc_startsida_page_url( 'members' );

	foreach ( get_posts(
		array(
			'post_type'      => 'iuc_company',
			'post_status'    => 'publish',
			'posts_per_page' => 2,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	) as $company ) {
		$company_url = '#';

		if ( $members_url !== '#' ) {
			$company_url = add_query_arg( 'foretag', $company->ID, $members_url ) . '#iuc-members';
		}

		$name = get_the_title( $company );

		$new_members[] = array(
			'name'     => $name,
			'initials' => function_exists( 'iuc_mem_initials' ) ? iuc_mem_initials( $name ) : mb_strtoupper( mb_substr( $name, 0, 1 ) ),
			'city'     => (string) ( get_post_meta( $company->ID, 'iuc_kommun', true ) ?: get_post_meta( $company->ID, 'iuc_city', true ) ),
			'industry' => (string) get_post_meta( $company->ID, 'iuc_industry', true ),
			'url'      => $company_url,
		);
	}

	// Nätverk & Forum.
	$forum_posts = iuc_startsida_forum_posts( 4 );
	$network_url = function_exists( 'iuc_layout_page_id' ) ? iuc_layout_page_url( iuc_layout_page_id( 'iuc_syd_community' ) ) : '';
	$can_publish = function_exists( 'iuc_community_can_publish' ) && iuc_community_can_publish();

	return array(
		'user_name'    => $user_name,
		'first_name'   => explode( ' ', trim( $user_name ) )[0],
		'company_name' => $company_name,
		'urls'         => array(
			'news'       => $news,
			'my_company' => $profile_url,
			'contact'    => iuc_startsida_page_url( 'contact' ),
			'members'    => $members_url,
			'network'    => $network_url,
			'new_post'   => $network_url ? add_query_arg( 'iuc_create', '1', $network_url ) : '',
		),
		'amnen'        => iuc_startsida_forum_topics( $forum_posts ),
		'featured_iuc' => $featured,
		'news_items'   => $news_items,
		'events'       => $events,
		'new_members'  => $new_members,
		'forum_posts'  => $forum_posts,
		'can_publish'  => $can_publish,
	);
}

/**
* De senaste inläggen från Nätverk & Forum (pluginet iuc-syd-community), i ordningen ”Senaste aktivitet”. Tomt när communityn inte är tillgänglig. 
*/
function iuc_startsida_forum_posts( $limit = 4 ) {
	if ( ! function_exists( 'iuc_community_get_posts' ) ) {
		return array();
	}

	$posts = array_slice(
		iuc_community_get_posts(
			array(
				'view' => 'all',
				'sort' => 'latest',
			)
		),
		0,
		$limit
	);

	foreach ( $posts as &$post ) {
		$name = $post['author'] !== '' ? $post['author'] : $post['company'];
		$initials = '';

		foreach ( array_slice( preg_split( '/\s+/u', trim( $name ), -1, PREG_SPLIT_NO_EMPTY ), 0, 2 ) as $part ) {
			$initials .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
		}

		$post['initials'] = $initials;
		$post['comments'] = array_slice( $post['comments'], -2 );
	}
	unset( $post );

	return $posts;
}

function iuc_startsida_forum_topics( $posts ) {
	$topics = array();

	foreach ( $posts as $post ) {
		foreach ( $post['topics'] as $topic ) {
			$key = mb_strtolower( $topic );

			if ( ! isset( $topics[ $key ] ) ) {
				$topics[ $key ] = $topic;
			}
		}
	}

	return array_values( $topics );
}

function iuc_startsida_render_shortcode() {
    $data = iuc_startsida_get_data();

    ob_start();
    include IUC_STARTSIDA_PATH . 'templates/startsida-view.php';

    return ob_get_clean();
}
add_shortcode( 'iuc_syd_startsida', 'iuc_startsida_render_shortcode' );

/**
 * The start page uses its own full-screen template, without the theme's header.
 */
function iuc_startsida_fullscreen_template( $template ) {
    if ( iuc_startsida_is_startsida() && file_exists( IUC_STARTSIDA_PATH . 'templates/canvas.php' ) ) {
        return IUC_STARTSIDA_PATH . 'templates/canvas.php';
    }

    return $template;
}
add_filter( 'template_include', 'iuc_startsida_fullscreen_template', PHP_INT_MAX );
