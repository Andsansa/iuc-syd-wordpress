<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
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
