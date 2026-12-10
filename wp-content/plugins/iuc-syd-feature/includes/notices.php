<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IUC_NOTICES_OPTION         = 'iuc_notices';
const IUC_NOTICES_SEEN_META      = 'iuc_notices_seen_ts';
const IUC_NOTICES_DISMISSED_META = 'iuc_dismissed_notices';

function iuc_notices_get_all() {
	$notices = get_option( IUC_NOTICES_OPTION, array() );

	return is_array( $notices ) ? $notices : array();
}

function iuc_notices_for_user( $user_id ) {
	$dismissed = (array) get_user_meta( $user_id, IUC_NOTICES_DISMISSED_META, true );
	$visible   = array();

	foreach ( iuc_notices_get_all() as $notice ) {
		if ( ! in_array( $notice['id'], $dismissed, true ) ) {
			$visible[] = $notice;
		}
	}

	return $visible;
}

function iuc_notices_admin_menu() {
	add_submenu_page(
		IUC_ADMIN_PAGE,
		'IUC Syd – Notiser',
		'Notiser',
		'manage_options',
		'iuc-syd-notices',
		'iuc_notices_render_admin'
	);
}
add_action( 'admin_menu', 'iuc_notices_admin_menu' );

function iuc_notices_handle_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Du har inte behörighet.', '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'iuc_notice_save', 'iuc_notice_nonce' );

	$title = isset( $_POST['iuc_notice_title'] ) ? sanitize_text_field( wp_unslash( $_POST['iuc_notice_title'] ) ) : '';
	$body  = isset( $_POST['iuc_notice_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['iuc_notice_body'] ) ) : '';
	$type  = isset( $_POST['iuc_notice_type'] ) ? sanitize_key( wp_unslash( $_POST['iuc_notice_type'] ) ) : 'info';

	if ( ! in_array( $type, array( 'info', 'warning', 'success' ), true ) ) {
		$type = 'info';
	}

	$notice_key = 'notice_invalid';

	if ( $title && $body ) {
		$notices   = iuc_notices_get_all();
		$notices[] = array(
			'id'      => wp_generate_password( 10, false ),
			'title'   => $title,
			'body'    => $body,
			'type'    => $type,
			'created' => time(),
		);

		update_option( IUC_NOTICES_OPTION, $notices, false );

		do_action( 'iuc_notice_published', end( $notices ) );

		$notice_key = 'notice_added';
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'       => 'iuc-syd-notices',
				'iuc_notice' => $notice_key,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_iuc_notice_save', 'iuc_notices_handle_save' );

function iuc_notices_handle_delete() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Du har inte behörighet.', '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'iuc_notice_delete', 'iuc_notice_nonce' );

	$id      = isset( $_POST['iuc_notice_id'] ) ? sanitize_text_field( wp_unslash( $_POST['iuc_notice_id'] ) ) : '';
	$notices = array_values(
		array_filter(
			iuc_notices_get_all(),
			static function ( $notice ) use ( $id ) {
				return $notice['id'] !== $id;
			}
		)
	);

	update_option( IUC_NOTICES_OPTION, $notices, false );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'       => 'iuc-syd-notices',
				'iuc_notice' => 'notice_deleted',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_iuc_notice_delete', 'iuc_notices_handle_delete' );

function iuc_notices_admin_notice_text( $key ) {
	$messages = array(
		'notice_added'   => 'Notisen är publicerad.',
		'notice_deleted' => 'Notisen är borttagen.',
		'notice_invalid' => 'Titel och meddelande måste fyllas i.',
		'notice_error'   => 'Åtgärden kunde inte genomföras.',
	);

	return isset( $messages[ $key ] ) ? $messages[ $key ] : '';
}

function iuc_notices_render_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notices    = array_reverse( iuc_notices_get_all() );
	$notice_key = isset( $_GET['iuc_notice'] ) ? sanitize_key( wp_unslash( $_GET['iuc_notice'] ) ) : '';
	$notice     = iuc_notices_admin_notice_text( $notice_key );
	?>
	<div class="wrap iuc-admin">
		<header class="iuc-header">
			<h1>Notiser</h1>
			<p>Publicera nyheter och viktig information till medlemmarna</p>
		</header>

		<?php if ( $notice ) : ?>
			<div class="iuc-flash <?php echo 'notice_invalid' === $notice_key || 'notice_error' === $notice_key ? 'iuc-flash-error' : ''; ?>" role="status">
				<?php echo esc_html( $notice ); ?>
			</div>
		<?php endif; ?>

		<div class="iuc-grid">

			<section class="iuc-card" aria-labelledby="iuc-notice-new-title">
				<div class="iuc-card-head">
					<h2 id="iuc-notice-new-title">Ny notis</h2>
					<span>Visas direkt i portalen och som pushnotis</span>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="iuc_notice_save">
					<?php wp_nonce_field( 'iuc_notice_save', 'iuc_notice_nonce' ); ?>

					<p>
						<label for="iuc-notice-title"><strong>Titel</strong></label><br>
						<input type="text" id="iuc-notice-title" name="iuc_notice_title" class="regular-text" required>
					</p>

					<p>
						<label for="iuc-notice-body"><strong>Meddelande</strong></label><br>
						<textarea id="iuc-notice-body" name="iuc_notice_body" rows="4" class="large-text" required></textarea>
					</p>

					<p>
						<label for="iuc-notice-type"><strong>Typ</strong></label><br>
						<select id="iuc-notice-type" name="iuc_notice_type">
							<option value="info">Information</option>
							<option value="warning">Viktigt</option>
							<option value="success">Positivt</option>
						</select>
					</p>

					<?php submit_button( 'Publicera notis' ); ?>
				</form>
			</section>

			<section class="iuc-card" aria-labelledby="iuc-notice-list-title">
				<div class="iuc-card-head">
					<h2 id="iuc-notice-list-title">Publicerade notiser</h2>
					<span><?php echo esc_html( (string) count( $notices ) ); ?> st</span>
				</div>

				<?php if ( ! $notices ) : ?>
					<p class="iuc-empty">Inga notiser publicerade ännu.</p>
				<?php endif; ?>

				<?php foreach ( $notices as $notice_item ) : ?>
					<div class="iuc-row">
						<div>
							<strong><?php echo esc_html( $notice_item['title'] ); ?></strong>
							<span class="iuc-meta">
								<?php echo esc_html( date_i18n( 'j M Y H:i', (int) $notice_item['created'] ) ); ?>
								· <?php echo esc_html( $notice_item['type'] ); ?>
							</span>
							<p><?php echo esc_html( $notice_item['body'] ); ?></p>
						</div>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="iuc-actions">
							<input type="hidden" name="action" value="iuc_notice_delete">
							<input type="hidden" name="iuc_notice_id" value="<?php echo esc_attr( $notice_item['id'] ); ?>">
							<?php wp_nonce_field( 'iuc_notice_delete', 'iuc_notice_nonce' ); ?>
							<button type="submit" class="iuc-btn iuc-btn-danger">Ta bort</button>
						</form>
					</div>
				<?php endforeach; ?>
			</section>

		</div>

		<?php do_action( 'iuc_notices_admin_after_list' ); ?>
	</div>
	<?php
}

function iuc_notices_render_bell() {
	if ( ! is_user_logged_in() ) {
		return;
	}
	?>
	<div class="iuc-notif" id="iuc-notif">
		<button type="button" class="iuc-notif__bell" aria-label="Notiser" aria-expanded="false">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
				<path d="M13.7 21a2 2 0 0 1-3.4 0"></path>
			</svg>
			<span class="iuc-notif__badge" hidden></span>
		</button>
		<div class="iuc-notif__panel" hidden>
			<p class="iuc-notif__empty">Inga nya notiser.</p>
			<div class="iuc-notif__list"></div>
			<div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--iuc-page-border, #cbd9db); text-align: center;">
				<a href="<?php echo esc_url( home_url( '/notiser' ) ); ?>" style="font-size: 13px; font-weight: bold; text-decoration: none;">
					Visa alla notiser &rarr;
				</a>
			</div>

			<button type="button" class="iuc-btn iuc-btn--outline-light iuc-notif__enable" hidden>Aktivera pushnotiser</button>
		</div>
	</div>
	<?php
}

function iuc_notices_shortcode() {
	if ( ! is_user_logged_in() ) {
		return '';
	}

	$user_id = get_current_user_id();
	$notices = iuc_notices_for_user( $user_id );

	update_user_meta( $user_id, IUC_NOTICES_SEEN_META, time() );

	ob_start();
	?>
	<div class="iuc-notice-list">
		<?php if ( ! $notices ) : ?>
			<p class="iuc-notice-list__empty">Det finns inga notiser just nu.</p>
		<?php endif; ?>

		<?php foreach ( array_reverse( $notices ) as $notice ) : ?>
			<article class="iuc-notice iuc-notice--<?php echo esc_attr( $notice['type'] ); ?>">
				<div class="iuc-notice__content">
					<h3 class="iuc-notice__title"><?php echo esc_html( $notice['title'] ); ?></h3>
					<p class="iuc-notice__body"><?php echo esc_html( $notice['body'] ); ?></p>
					<time class="iuc-notice__date"><?php echo esc_html( date_i18n( 'j M Y', (int) $notice['created'] ) ); ?></time>
				</div>
				<button type="button"
						class="iuc-notice__dismiss"
						data-notice-id="<?php echo esc_attr( $notice['id'] ); ?>"
						aria-label="Dölj notisen">
					&times;
				</button>
			</article>
		<?php endforeach; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'iuc_notices', 'iuc_notices_shortcode' );

function iuc_notices_rest_unread() {
	$user_id = get_current_user_id();
	$seen    = (int) get_user_meta( $user_id, IUC_NOTICES_SEEN_META, true );

	$unread = array_values(
		array_filter(
			iuc_notices_for_user( $user_id ),
			static function ( $notice ) use ( $seen ) {
				return (int) $notice['created'] > $seen;
			}
		)
	);

	return rest_ensure_response(
		array(
			'count'   => count( $unread ),
			'notices' => $unread,
		)
	);
}

function iuc_notices_rest_seen() {
	update_user_meta( get_current_user_id(), IUC_NOTICES_SEEN_META, time() );

	return rest_ensure_response( array( 'ok' => true ) );
}

function iuc_notices_rest_dismiss( WP_REST_Request $request ) {
	$id      = sanitize_text_field( (string) $request->get_param( 'id' ) );
	$user_id = get_current_user_id();
	$hidden  = (array) get_user_meta( $user_id, IUC_NOTICES_DISMISSED_META, true );

	if ( $id && ! in_array( $id, $hidden, true ) ) {
		$hidden[] = $id;
		update_user_meta( $user_id, IUC_NOTICES_DISMISSED_META, $hidden );
	}

	return rest_ensure_response( array( 'ok' => true ) );
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'iuc/v1',
			'/notices/unread',
			array(
				'methods'             => 'GET',
				'callback'            => 'iuc_notices_rest_unread',
				'permission_callback' => 'is_user_logged_in',
			)
		);

		register_rest_route(
			'iuc/v1',
			'/notices/seen',
			array(
				'methods'             => 'POST',
				'callback'            => 'iuc_notices_rest_seen',
				'permission_callback' => 'is_user_logged_in',
			)
		);

		register_rest_route(
			'iuc/v1',
			'/notices/dismiss',
			array(
				'methods'             => 'POST',
				'callback'            => 'iuc_notices_rest_dismiss',
				'permission_callback' => 'is_user_logged_in',
			)
		);
	}
);