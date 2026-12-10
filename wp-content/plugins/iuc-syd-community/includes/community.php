<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Check whether the current page is the community page.
 */
function iuc_community_is_page() {

    $post = get_queried_object();

    return is_page()
        && $post instanceof WP_Post
        && has_shortcode(
            $post->post_content,
            'iuc_syd_community'
        );
}

/**
 * Load community styles and scripts.
 */
function iuc_community_enqueue_assets() {

    if ( ! iuc_community_is_page() ) {
        return;
    }

    wp_enqueue_style(
        'iuc-community-style',
        IUC_COMMUNITY_URL . 'assets/community.css',
        array( 'iuc-syd-layout-style' ),
        filemtime(
            IUC_COMMUNITY_PATH . 'assets/community.css'
        )
    );

    wp_enqueue_script(
        'iuc-community-script',
        IUC_COMMUNITY_URL . 'assets/community.js',
        array(),
        filemtime(
            IUC_COMMUNITY_PATH . 'assets/community.js'
        ),
        true
    );
}

add_action(
    'wp_enqueue_scripts',
    'iuc_community_enqueue_assets'
);

/**
 * Render the community page.
 */
function iuc_community_render_shortcode() {

    if ( ! iuc_community_can_access() ) {
        return '<p>Du har inte behörighet att visa denna sida.</p>';
    }

    ob_start();

    include IUC_COMMUNITY_PATH . 'templates/community-view.php';

    return ob_get_clean();
}

add_shortcode(
    'iuc_syd_community',
    'iuc_community_render_shortcode'
);

/**
 * Use a custom template for the community page.
 */
function iuc_community_fullscreen_template( $template ) {

    if (
        iuc_community_is_page() &&
        file_exists(
            IUC_COMMUNITY_PATH . 'templates/canvas.php'
        )
    ) {
        return IUC_COMMUNITY_PATH . 'templates/canvas.php';
    }

    return $template;
}

add_filter(
    'template_include',
    'iuc_community_fullscreen_template',
    PHP_INT_MAX
);