<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Check whether a company exists and is approved.
 */
function iuc_community_is_valid_company( $company_id ) {

    $company_id = absint( $company_id );

    if ( ! $company_id ) {
        return false;
    }

    $company = get_post( $company_id );

    return $company instanceof WP_Post
        && $company->post_type === 'iuc_company'
        && $company->post_status === 'publish';
}


/**
 * Get the current user's approved company.
 */
function iuc_community_get_current_company_id() {

    if ( ! iuc_community_can_access() ) {
        return 0;
    }

    $user_id = get_current_user_id();

    $company_id = (int) get_user_meta(
        $user_id,
        'iuc_company_id',
        true
    );

    if ( ! iuc_community_is_valid_company( $company_id ) ) {
        return 0;
    }

    return $company_id;
}


/**
 * Get the URL of the member companies page.
 */
function iuc_community_get_members_page_url() {

    static $members_url = null;

    if ( $members_url !== null ) {
        return $members_url;
    }

    $members_url = '';

    if (
        function_exists( 'iuc_layout_page_id' ) &&
        function_exists( 'iuc_layout_page_url' )
    ) {
        $members_page_id = iuc_layout_page_id( 'iuc_member_companies' );
        $members_url = iuc_layout_page_url( $members_page_id );
    }

    return $members_url;
}


/**
 * Get company information for a community post.
 */
function iuc_community_get_company_data( $company_id ) {

    if ( ! iuc_community_is_valid_company( $company_id ) ) {

        return array(
            'id' => 0,
            'name' => 'Företag ej tillgängligt',
            'url' => '',
        );

    }

    $company_url = '';
    $members_url = iuc_community_get_members_page_url();

    if ( $members_url !== '' ) {
        $company_url = add_query_arg(
            'foretag',
            (int) $company_id,
            $members_url
        ) . '#iuc-members';
    }

    return array(

        'id' => (int) $company_id,

        'name' => get_the_title( $company_id ),

        'url' => $company_url,

    );
}

/**
 * Company shown for a post or comment by this user.
 */
function iuc_community_get_author_company( $company_id, $user_id ) {

    $company_id = absint( $company_id );

    if ( ! $company_id && $user_id ) {
        $company_id = (int) get_user_meta( $user_id, 'iuc_company_id', true );
    }

    if ( iuc_community_is_valid_company( $company_id ) ) {
        $company = iuc_community_get_company_data( $company_id );
        $company['is_iuc'] = false;

        return $company;
    }

    if ( $user_id && user_can( $user_id, 'manage_options' ) ) {
        return array(
            'id'     => 0,
            'name'   => 'IUC Syd',
            'url'    => '',
            'is_iuc' => true,
        );
    }

    $company = iuc_community_get_company_data( 0 );
    $company['is_iuc'] = false;

    return $company;
}