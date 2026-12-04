
<?php
/**
 * Plugin Name: IUC Syd Medlemsportal - Layout
 * Description: Gemensam header, footer och navigering för medlemsportalen.
 * Version: 1.0.0
 * Author: IUC Syd Projektteam
 * Requires Plugins: iuc-syd-feature
 * Text Domain: iuc-syd-layout
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'IUC_LAYOUT_PATH', plugin_dir_path( __FILE__ ) );
define( 'IUC_LAYOUT_URL', plugin_dir_url( __FILE__ ) );
require_once IUC_LAYOUT_PATH . 'includes/navigation.php';
require_once IUC_LAYOUT_PATH . 'includes/global-layout.php';

function iuc_layout_render_header() {

    $data = iuc_layout_get_header_data();

    include IUC_LAYOUT_PATH . 'templates/header.php';
}

function iuc_layout_render_footer() {
    include IUC_LAYOUT_PATH . 'templates/footer.php';
}


/**
 * Load the shared layout stylesheet.
 */
function iuc_layout_enqueue_assets() {

    wp_enqueue_style(
        'iuc-syd-layout-style',
        IUC_LAYOUT_URL . 'assets/layout.css',
        array(),
        filemtime( IUC_LAYOUT_PATH . 'assets/layout.css' )
    );
}

add_action( 'wp_enqueue_scripts', 'iuc_layout_enqueue_assets' );
