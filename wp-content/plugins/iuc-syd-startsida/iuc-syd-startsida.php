<?php
/**
 * Plugin Name: IUC Syd Medlemsportal - Startsida
 * Description: Startsida för IUC Syds medlemsportal.
 * Version: 1.1.0
 * Author: IUC Syd Projektteam
 * Requires Plugins: iuc-syd-feature
 * Text Domain: iuc-syd-startsida
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'IUC_STARTSIDA_PATH', plugin_dir_path( __FILE__ ) );
define( 'IUC_STARTSIDA_URL', plugin_dir_url( __FILE__ ) );

function iuc_startsida_load() {

    if (
        ! defined( 'IUC_NEWS_TYPE_META' ) ||
        ! defined( 'IUC_NEWS_DATE_META' ) ||
        ! defined( 'IUC_NEWS_LOCATION_META' ) ||
        ! function_exists( 'iuc_find_page_with_shortcode' )
    ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-error"><p>
                IUC Syd Startsida kräver att IUC Syd Portal Features är aktivt.
            </p></div>';
        });

        return;
    }

    require_once IUC_STARTSIDA_PATH . 'includes/startsida.php';
}

add_action( 'plugins_loaded', 'iuc_startsida_load' );
