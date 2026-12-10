<?php
/**
 * Plugin Name: IUC Syd Layout
 * Description: Gemensam header, footer och layout för IUC Syds medlemsportal.
 * Version: 1.0.0
 * Author: IUC Syd Projektteam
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

function iuc_layout_enqueue_assets() {
    $css = IUC_LAYOUT_PATH . 'assets/layout.css';
    $dark_css = IUC_LAYOUT_PATH . 'assets/dark-mode.css';
    $dark_js = IUC_LAYOUT_PATH . 'assets/dark-mode.js';

    wp_enqueue_style(
        'iuc-syd-layout-style',
        IUC_LAYOUT_URL . 'assets/layout.css',
        array(),
        file_exists( $css ) ? filemtime( $css ) : '1.0.0'
    );

    wp_enqueue_style(
        'iuc-syd-dark-mode',
        IUC_LAYOUT_URL . 'assets/dark-mode.css',
        array( 'iuc-syd-layout-style' ),
        file_exists( $dark_css ) ? filemtime( $dark_css ) : '1.0.0'
    );

    wp_enqueue_script(
        'iuc-syd-dark-mode',
        IUC_LAYOUT_URL . 'assets/dark-mode.js',
        array(),
        file_exists( $dark_js ) ? filemtime( $dark_js ) : '1.0.0',
        true
    );
}
add_action( 'wp_enqueue_scripts', 'iuc_layout_enqueue_assets' );

function iuc_layout_theme_early_script() {
    ?>
    <script>
    (function () {
        var theme = 'light';
        try {
            var saved = window.localStorage.getItem('iuc-theme');
            if (saved === 'light' || saved === 'dark') {
                theme = saved;
            } else if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                theme = 'dark';
            }
        } catch (err) {}
        document.documentElement.setAttribute('data-theme', theme);
    })();
    </script>
    <?php
}
add_action( 'wp_head', 'iuc_layout_theme_early_script', 0 );