<?php
/**
 * Connects BuddyPress registrations to the IUC Syd admin.
 *
 * BuddyPress only stores a signup until the e-mail link is clicked, so the
 * account never reaches the admin. Here the account is created at once, as
 * "pending", and IUC Syd approves it from the dashboard instead.
 *
 * @package IUC_Syd_Features
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates the user for a stored BuddyPress signup and marks it as pending.
 *
 * Signups that cannot become a user (e-mail already taken, BuddyPress error)
 * are remembered and skipped, so one bad signup never blocks the admin.
 *
 * @param object $signup BP_Signup row.
 * @return int User ID, or 0 when skipped or failed.
 */
function iuc_bp_activate_signup( $signup ) {
	$skipped = (array) get_option( 'iuc_bp_skipped_signups', array() );
	$key     = (string) $signup->activation_key;

	if ( ! function_exists( 'bp_core_activate_signup' ) || in_array( $key, $skipped, true ) ) {
		return 0;
	}

	$user_id = 0;

	if ( ! username_exists( $signup->user_login ) && ! email_exists( $signup->user_email ) ) {
		try {
			$user_id = bp_core_activate_signup( $key );
		} catch ( Throwable $e ) {
			$user_id = 0;
		}
	}

	if ( ! is_int( $user_id ) || $user_id < 1 ) {
		$skipped[] = $key;
		update_option( 'iuc_bp_skipped_signups', array_slice( array_unique( $skipped ), -200 ), false );
		return 0;
	}

	// An admin-side activation would otherwise count as "created by admin".
	update_user_meta( $user_id, IUC_APPROVAL_META, 'pending' );

	return $user_id;
}

/**
 * Activates the signup that was just stored. No activation e-mail is needed.
 */
function iuc_bp_activate_new_signup( $user_id, $user_login, $user_password, $user_email ) {
	if ( $user_id || ! class_exists( 'BP_Signup' ) ) {
		return;
	}

	$found = BP_Signup::get(
		array(
			'user_email' => $user_email,
			'active'     => 0,
		)
	);

	foreach ( (array) ( $found['signups'] ?? array() ) as $signup ) {
		iuc_bp_activate_signup( $signup );
	}
}
add_action( 'bp_core_signup_user', 'iuc_bp_activate_new_signup', 10, 4 );
add_filter( 'bp_core_signup_send_activation_key', '__return_false' );

/**
 * Picks up signups that were stored before this link existed.
 */
function iuc_bp_activate_open_signups() {
	if ( ! class_exists( 'BP_Signup' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$found = BP_Signup::get( array( 'active' => 0, 'number' => 50 ) );

	foreach ( (array) ( $found['signups'] ?? array() ) as $signup ) {
		iuc_bp_activate_signup( $signup );
	}
}

function iuc_bp_maybe_activate_open_signups() {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( in_array( $page, array( IUC_ADMIN_PAGE, IUC_USERS_PAGE ), true ) ) {
		iuc_bp_activate_open_signups();
	}
}
add_action( 'admin_init', 'iuc_bp_maybe_activate_open_signups' );
