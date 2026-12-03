<?php
/**
 * Mitt företag: skapa företag.
 *
 * En medlem utan företag kan skicka en förfrågan om att skapa ett företag.
 * Företaget sparas som "pending" och godkänns eller nekas av IUC Syd i admin
 * (IUC Syd → Företag att godkänna). Den som skickar förfrågan blir
 * huvudkontakt.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Hjälpfunktioner
 * ------------------------------------------------------------------ */

/**
 * Fälten medlemmen fyller i. Huvudkontaktens namn och e-post hämtas från
 * kontot, och den interna anteckningen är bara till för IUC Syd.
 */
function iuc_co_form_fields() {
	$fields = function_exists( 'iuc_company_fields' ) ? iuc_company_fields() : array();

	unset( $fields['iuc_contact_name'], $fields['iuc_contact_email'], $fields['iuc_notes'] );

	return $fields;
}

function iuc_co_redirect( $state ) {
	$url = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$url = remove_query_arg( array( 'foretag', 'samtycke', 'kontakt', 'vy' ), $url );

	wp_safe_redirect( add_query_arg( 'foretag', $state, $url ) );
	exit;
}

/**
 * Kontrollerar inloggning och nonce. Avbryter med ett felmeddelande annars.
 */
function iuc_co_verify( $action ) {
	$nonce = isset( $_POST['iuc_co_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['iuc_co_nonce'] ) )
		: '';

	if ( ! is_user_logged_in() || ! wp_verify_nonce( $nonce, $action ) ) {
		iuc_co_redirect( 'fel' );
	}
}

/* ------------------------------------------------------------------
 * Tar emot: skapa företag
 * ------------------------------------------------------------------ */

function iuc_co_handle_create() {
	iuc_co_verify( 'iuc_co_create' );

	$user = wp_get_current_user();

	// En medlem kan bara höra till ett företag.
	if ( iuc_mc_find_company_for_user( $user->ID ) || ! function_exists( 'iuc_company_create' ) ) {
		iuc_co_redirect( 'fel' );
	}

	$post = wp_unslash( $_POST );
	$data = array( 'name' => isset( $post['company_name'] ) ? (string) $post['company_name'] : '' );

	foreach ( array_keys( iuc_co_form_fields() ) as $key ) {
		$data[ $key ] = isset( $post[ $key ] ) ? (string) $post[ $key ] : '';
	}

	// Huvudkontakten är alltid den inloggade användaren, aldrig formuläret.
	$data['iuc_contact_name']  = $user->display_name;
	$data['iuc_contact_email'] = $user->user_email;

	$company_id = iuc_company_create( $data, 'pending' );

	if ( is_wp_error( $company_id ) ) {
		set_transient( 'iuc_co_form_' . $user->ID, $data, 5 * MINUTE_IN_SECONDS );
		set_transient( 'iuc_co_error_' . $user->ID, $company_id->get_error_message(), MINUTE_IN_SECONDS );
		iuc_co_redirect( 'kontrollera' );
	}

	update_post_meta( $company_id, 'iuc_main_user_id', (int) $user->ID );
	update_user_meta( $user->ID, 'iuc_company_id', (int) $company_id );
	update_user_meta( $user->ID, 'iuc_company', get_the_title( $company_id ) );

	wp_mail(
		get_option( 'admin_email' ),
		'Nytt företag att godkänna: ' . get_the_title( $company_id ),
		sprintf(
			"En medlem har skickat en förfrågan om att skapa ett företag.\n\nFöretag: %s\nFrån: %s\nE-post: %s\n\nGodkänn eller neka under IUC Syd i WordPress-administrationen.",
			get_the_title( $company_id ),
			$user->display_name,
			$user->user_email
		)
	);

	iuc_co_redirect( 'vantar' );
}
add_action( 'admin_post_iuc_co_create', 'iuc_co_handle_create' );