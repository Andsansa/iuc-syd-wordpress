<?php
/**
 * Plugin Name: IUC Syd Portal Features
 * Description: Company, communication and private-request features extending BuddyPress.
 * Version: 1.0.0
 * Author: IUC Syd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define(
	'IUC_PORTAL_FEATURES_PATH',
	plugin_dir_path( __FILE__ )
);

define(
	'IUC_PORTAL_FEATURES_URL',
	plugin_dir_url( __FILE__ )
);

require_once IUC_PORTAL_FEATURES_PATH . 'includes/member-companies.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/private-requests.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/admin-dashboard.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/stats-admin.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/company-admin.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/company-view.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/company-link.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/user-admin.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/request-admin.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/news-events.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/my-company.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/event-signups.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/news-admin.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/page-helpers.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/content-shells.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/mock-data.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/company-onboarding.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/company-invites.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/buddypress-link.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/notices.php';
require_once IUC_PORTAL_FEATURES_PATH . 'includes/push.php';

/**
 * Load the plugin's frontend styles.
 */
function iuc_syd_features_assets() {
	$path = IUC_PORTAL_FEATURES_PATH . 'assets/features.css';

	wp_enqueue_style(
		'iuc-syd-features',
		IUC_PORTAL_FEATURES_URL . 'assets/features.css',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1.0.0'
	);

	// Notiser.
	$notices_css = IUC_PORTAL_FEATURES_PATH . 'assets/notices.css';

	wp_enqueue_style(
		'iuc-syd-notices',
		IUC_PORTAL_FEATURES_URL . 'assets/notices.css',
		array(),
		file_exists( $notices_css ) ? (string) filemtime( $notices_css ) : '1.0.0'
	);

	$notices_js = IUC_PORTAL_FEATURES_PATH . 'assets/notices.js';

	wp_enqueue_script(
		'iuc-syd-notices',
		IUC_PORTAL_FEATURES_URL . 'assets/notices.js',
		array(),
		file_exists( $notices_js ) ? (string) filemtime( $notices_js ) : '1.0.0',
		true
	);

	wp_localize_script(
		'iuc-syd-notices',
		'IUC_NOTICES',
		array(
			'restUrl' => esc_url_raw( rest_url( 'iuc/v1' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'iuc_syd_features_assets' );
