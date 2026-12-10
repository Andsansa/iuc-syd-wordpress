<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IUC_PUSH_SUBSCRIPTION_META = 'iuc_push_subscription';
const IUC_PUSH_SW_FILENAME       = 'iuc-sw.js';

function iuc_push_maybe_install_sw() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$source = IUC_PORTAL_FEATURES_PATH . 'assets/' . IUC_PUSH_SW_FILENAME;
	$target = ABSPATH . IUC_PUSH_SW_FILENAME;

	if (
		file_exists( $source ) &&
		( ! file_exists( $target ) || filemtime( $target ) < filemtime( $source ) )
	) {
		copy( $source, $target );
	}
}
add_action( 'admin_init', 'iuc_push_maybe_install_sw' );

function iuc_push_enqueue() {
	if ( ! is_user_logged_in() || is_admin() ) {
		return;
	}

	$path = IUC_PORTAL_FEATURES_PATH . 'assets/push.js';

	wp_enqueue_script(
		'iuc-push',
		IUC_PORTAL_FEATURES_URL . 'assets/push.js',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1.0.0',
		true
	);

	wp_localize_script(
		'iuc-push',
		'IUC_PUSH',
		array(
			'restUrl' => esc_url_raw( rest_url( 'iuc/v1' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'swUrl'   => home_url( '/' . IUC_PUSH_SW_FILENAME ),
			'vapidKey' => (string) get_option( 'iuc_push_vapid_public', '' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'iuc_push_enqueue' );

function iuc_push_rest_subscribe( WP_REST_Request $request ) {
	$subscription = $request->get_json_params();

	if ( empty( $subscription['endpoint'] ) ) {
		return new WP_Error(
			'iuc_push_invalid',
			'Prenumerationen saknar en endpoint.',
			array( 'status' => 400 )
		);
	}

	update_user_meta( get_current_user_id(), IUC_PUSH_SUBSCRIPTION_META, $subscription );

	return rest_ensure_response( array( 'ok' => true ) );
}

function iuc_push_rest_unsubscribe( WP_REST_Request $request ) {
	$subscription = $request->get_json_params();
	$stored       = (array) get_user_meta( get_current_user_id(), IUC_PUSH_SUBSCRIPTION_META, true );

	if ( $stored && $subscription && $stored['endpoint'] === ( $subscription['endpoint'] ?? '' ) ) {
		delete_user_meta( get_current_user_id(), IUC_PUSH_SUBSCRIPTION_META );
	}

	return rest_ensure_response( array( 'ok' => true ) );
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'iuc/v1',
			'/push/subscribe',
			array(
				'methods'             => 'POST',
				'callback'            => 'iuc_push_rest_subscribe',
				'permission_callback' => 'is_user_logged_in',
			)
		);

		register_rest_route(
			'iuc/v1',
			'/push/unsubscribe',
			array(
				'methods'             => 'POST',
				'callback'            => 'iuc_push_rest_unsubscribe',
				'permission_callback' => 'is_user_logged_in',
			)
		);
	}
);

function iuc_push_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$public_key  = (string) get_option( 'iuc_push_vapid_public', '' );
	$private_key = (string) get_option( 'iuc_push_vapid_private', '' );
	?>
	<section class="iuc-card iuc-card-wide" aria-labelledby="iuc-push-settings-title">
		<div class="iuc-card-head">
			<h2 id="iuc-push-settings-title">Pushnotiser (web push)</h2>
			<span>Lämnas tomma tills ni har ett push-bibliotek på servern</span>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="iuc_push_save_settings">
			<?php wp_nonce_field( 'iuc_push_settings', 'iuc_push_nonce' ); ?>

			<p>
				<label for="iuc-vapid-public"><strong>VAPID public key</strong></label><br>
				<input type="text" id="iuc-vapid-public" name="iuc_push_vapid_public" class="large-text" value="<?php echo esc_attr( $public_key ); ?>">
			</p>

			<p>
				<label for="iuc-vapid-private"><strong>VAPID private key</strong></label><br>
				<input type="text" id="iuc-vapid-private" name="iuc_push_vapid_private" class="large-text" value="<?php echo esc_attr( $private_key ); ?>">
			</p>

			<?php submit_button( 'Spara push-inställningar' ); ?>
		</form>
	</section>
	<?php
}
add_action( 'iuc_notices_admin_after_list', 'iuc_push_render_settings' );

function iuc_push_handle_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Du har inte behörighet.', '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'iuc_push_settings', 'iuc_push_nonce' );

	update_option(
		'iuc_push_vapid_public',
		sanitize_text_field( wp_unslash( $_POST['iuc_push_vapid_public'] ?? '' ) ),
		false
	);

	update_option(
		'iuc_push_vapid_private',
		sanitize_text_field( wp_unslash( $_POST['iuc_push_vapid_private'] ?? '' ) ),
		false
	);

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'       => 'iuc-syd-notices',
				'iuc_notice' => 'notice_added',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_iuc_push_save_settings', 'iuc_push_handle_settings' );

function iuc_push_deliver( $notice ) {
	if ( ! class_exists( '\Minishlink\WebPush\WebPush' ) ) {
		return;
	}

	$public_key  = (string) get_option( 'iuc_push_vapid_public', '' );
	$private_key = (string) get_option( 'iuc_push_vapid_private', '' );

	if ( ! $public_key || ! $private_key ) {
		return;
	}

	$auth = array(
		'VAPID' => array(
			'subject'    => home_url( '/' ),
			'publicKey'  => $public_key,
			'privateKey' => $private_key,
		),
	);

	try {
		$web_push = new \Minishlink\WebPush\WebPush( $auth );
	} catch ( \Exception $e ) {
		return;
	}

	$payload = wp_json_encode(
		array(
			'title' => $notice['title'],
			'body'  => $notice['body'],
			'url'   => home_url( '/' ),
		)
	);

	$subscriptions = iuc_push_all_subscriptions();

	foreach ( $subscriptions as $user_id => $subscription ) {
		if ( empty( $subscription['endpoint'] ) ) {
			continue;
		}

		try {
			$web_push->queueNotification(
				\Minishlink\WebPush\Subscription::create( $subscription ),
				$payload
			);
		} catch ( \Exception $e ) {
			continue;
		}
	}

	try {
		foreach ( $web_push->flush() as $report ) {
			if ( ! $report->isSuccess() && $report->isSubscriptionExpired() ) {
				$endpoint = $report->getEndpoint();

				foreach ( $subscriptions as $user_id => $subscription ) {
					if ( isset( $subscription['endpoint'] ) && $subscription['endpoint'] === $endpoint ) {
						delete_user_meta( $user_id, IUC_PUSH_SUBSCRIPTION_META );
						break;
					}
				}
			}
		}
	} catch ( \Exception $e ) {
		// Flush failed; nothing more to do.
	}
}
add_action( 'iuc_notice_published', 'iuc_push_deliver' );

function iuc_push_all_subscriptions() {
	$out = array();

	foreach ( get_users( array( 'meta_key' => IUC_PUSH_SUBSCRIPTION_META ) ) as $user ) {
		$out[ $user->ID ] = get_user_meta( $user->ID, IUC_PUSH_SUBSCRIPTION_META, true );
	}

	return $out;
}