<?php
/**
 * Plugin Name: IUC Syd Medlemsportal - Community
 * Description: Nätverk och forum för IUC Syds medlemsportal.
 * Version: 1.0.0
 * Author: IUC Syd Projektteam
 * Requires Plugins: buddypress, iuc-syd-feature, iuc-syd-layout
 * Text Domain: iuc-syd-community
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define(
    'IUC_COMMUNITY_PATH',
    plugin_dir_path( __FILE__ )
);

define(
    'IUC_COMMUNITY_URL',
    plugin_dir_url( __FILE__ )
);

require_once IUC_COMMUNITY_PATH . 'includes/activity.php';

function iuc_community_load() {

    if (
        ! function_exists( 'bp_is_active' ) ||
        ! bp_is_active( 'activity' ) ||
        ! defined( 'IUC_PORTAL_FEATURES_PATH' ) ||
        ! defined( 'IUC_LAYOUT_PATH' )
    ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-error"><p>
                IUC Syd Community kräver BuddyPress Activity,
                IUC Syd Portal Features och IUC Syd Layout.
            </p></div>';
        });

        return;
    }

    require_once IUC_COMMUNITY_PATH . 'includes/permissions.php';
    require_once IUC_COMMUNITY_PATH . 'includes/filters.php';
    require_once IUC_COMMUNITY_PATH . 'includes/company.php';
    require_once IUC_COMMUNITY_PATH . 'includes/community.php';
    require_once IUC_COMMUNITY_PATH . 'includes/post-actions.php';
}

add_action( 'bp_init', 'iuc_community_load' );