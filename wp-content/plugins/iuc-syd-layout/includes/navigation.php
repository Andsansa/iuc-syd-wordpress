
<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Find a WordPress page based on its shortcode.
 */
function iuc_layout_page_id( $shortcode ) {

    if ( ! function_exists( 'iuc_find_page_with_shortcode' ) ) {
        return 0;
    }

    return iuc_find_page_with_shortcode( '[' . $shortcode );
}

/**
 * Get the URL of a WordPress page.
 */
function iuc_layout_page_url( $page_id ) {

    if ( ! $page_id ) {
        return '';
    }

    return (string) get_permalink( $page_id );
}

/**
 * Get navigation links and user information.
 */
function iuc_layout_get_header_data() {

    $user = wp_get_current_user();

    $start_id = iuc_layout_page_id( 'iuc_syd_startsida' );
    $network_id = iuc_layout_page_id( 'iuc_syd_community' );
    $news_id = iuc_layout_page_id( 'iuc_news' );
    $company_page_id = iuc_layout_page_id( 'iuc_my_company' );
    $contact_id = iuc_layout_page_id( 'iuc_private_request_form' );
    $members_id = iuc_layout_page_id( 'iuc_member_companies' );

    $home_url = iuc_layout_page_url( $start_id );

    if ( ! $home_url ) {
        $home_url = home_url( '/' );
    }

    $news_url = iuc_layout_page_url( $news_id );
    $network_url = iuc_layout_page_url( $network_id );
    $company_url = iuc_layout_page_url( $company_page_id );
    $contact_url = iuc_layout_page_url( $contact_id );
    $members_url = iuc_layout_page_url( $members_id );

    if ( ! $members_url ) {
        $members_url = $home_url . '#medlemsforetag';
    }

    if ( is_user_logged_in() ) {

        $user_name = $user->display_name;
        $company_id = 0;

        if ( function_exists( 'iuc_company_id_for_user' ) ) {
            $company_id = (int) iuc_company_id_for_user( $user->ID );
        }

        if ( $company_id ) {
            $company_name = get_the_title( $company_id );
        } else {
            $company_name = 'Inget företag kopplat';
        }

        $profile_url = $company_url;

    } else {

        $user_name = 'Gäst';
        $company_name = 'Logga in';
        $profile_url = wp_login_url( $home_url );
    }

    return array(
        'user_name' => $user_name,
        'company_name' => $company_name,
        'profile_url' => $profile_url,

        'urls' => array(
            'home' => $home_url,
            'network' => $network_url ?: $home_url . '#natverk-forum',
            'members' => $home_url . '#medlemsforetag',
            'news' => $news_url,
            'my_company' => $profile_url,
            'contact' => $contact_url,
        ),

        'active' => array(
            'home' => is_front_page() || ( $start_id && is_page( $start_id ) ),
            'members' => $members_id && is_page( $members_id ),
            'network' => $network_id && is_page( $network_id ),
            'news' => $news_id && is_page( $news_id ),
            'my_company' => $company_page_id && is_page( $company_page_id ),
        ),
    );
}