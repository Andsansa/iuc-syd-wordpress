<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Available community filter options.
 */
function iuc_community_filter_options() {

    return array(

        'view' => array(
            'all' => 'Alla inlägg',
            'mine' => 'Mina inlägg',
            'saved' => 'Sparade inlägg',
        ),

        'type' => array(
            'all' => 'Alla inläggstyper',
            'question' => 'Frågor',
            'challenge' => 'Utmaningar',
            'experience' => 'Erfarenheter',
            'collaboration' => 'Samarbeten',
            'ask_iuc' => 'Frågor till IUC Syd',
        ),

        'status' => array(
            'all' => 'Alla statusar',
            'active' => 'Aktuella',
            'resolved' => 'Lösta',
        ),

        'sort' => array(
            'latest' => 'Senaste aktivitet',
            'newest' => 'Nyaste inlägg',
            'oldest' => 'Äldsta inlägg',
        ),

    );
}

/**
 * Read and sanitize a query parameter.
 */
function iuc_community_get_parameter( $key, $default = '' ) {

    if (
        ! isset( $_GET[ $key ] ) ||
        ! is_string( $_GET[ $key ] )
    ) {
        return $default;
    }

    return sanitize_text_field(
        wp_unslash( $_GET[ $key ] )
    );
}

/**
 * Get the currently selected community filters.
 */
function iuc_community_get_filters() {

    $options = iuc_community_filter_options();

    $filters = array(

        'view' => iuc_community_get_parameter(
            'iuc_view',
            'all'
        ),

        'search' => iuc_community_get_parameter(
            'iuc_q'
        ),

        'type' => iuc_community_get_parameter(
            'iuc_type',
            'all'
        ),

        'status' => iuc_community_get_parameter(
            'iuc_status',
            'all'
        ),

        'sort' => iuc_community_get_parameter(
            'iuc_sort',
            'latest'
        ),

    );

    $defaults = array(
        'view' => 'all',
        'type' => 'all',
        'status' => 'all',
        'sort' => 'latest',
    );

    foreach ( $defaults as $key => $default ) {

        if ( ! isset( $options[ $key ][ $filters[ $key ] ] ) ) {
            $filters[ $key ] = $default;
        }

    }

    return $filters;
}

/**
 * Build a URL while preserving selected filters.
 */
function iuc_community_filter_url( $filters, $view ) {

    return add_query_arg(

        array(
            'iuc_view' => $view,
            'iuc_q' => rawurlencode( $filters['search'] ),
            'iuc_type' => $filters['type'],
            'iuc_status' => $filters['status'],
            'iuc_sort' => $filters['sort'],
        ),

        get_permalink( get_queried_object_id() )

    );
}