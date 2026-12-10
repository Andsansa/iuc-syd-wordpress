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

    return array(

        'id' => (int) $company_id,

        'name' => get_the_title( $company_id ),

        'url' => '',

    );
}