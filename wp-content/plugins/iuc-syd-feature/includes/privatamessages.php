<?php
/**
 * Private member-to-member messages.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_status( 'iuc_private_msg', array(
		'label'               => 'Privat meddelande',
		'public'              => false,
		'internal'            => true,
		'private'             => true,
		'exclude_from_search' => true,
	) );

	register_post_type( 'iuc_private_message', array(
		'labels' => array(
			'name'          => 'Privata meddelanden',
			'singular_name' => 'Privat meddelande',
			'menu_name'     => 'Privata meddelanden',
			'all_items'     => 'Alla meddelanden',
		),
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_menu'        => 'iuc-syd-admin',
		'show_in_nav_menus'   => false,
		'menu_icon'           => 'dashicons-email-alt',
		'supports'            => array( 'title', 'editor', 'author' ),
		'map_meta_cap'        => false,
		'capabilities'        => array_fill_keys(
			array(
				'edit_post', 'read_post', 'delete_post',
				'edit_posts', 'edit_others_posts', 'delete_posts',
				'publish_posts', 'read_private_posts', 'delete_private_posts',
				'delete_published_posts', 'edit_private_posts', 'edit_published_posts',
			),
			'iuc_use_messages'
		),
	) );
} );

function iuc_get_message_company( $user_id ) {
	return function_exists( 'iuc_get_request_company' )
		? iuc_get_request_company( $user_id )
		: get_user_meta( $user_id, 'iuc_company', true );
}

function iuc_message_redirect( $state, $url ) {
	wp_safe_redirect( add_query_arg( 'message', $state, $url ) );
	exit;
}

add_shortcode( 'iuc_private_message_form', function () {
	if ( ! is_user_logged_in() ) {
		return sprintf( '<p><a href="%s">Logga in för att skicka meddelanden.</a></p>', esc_url( wp_login_url( get_permalink() ) ) );
	}

	$user_id    = get_current_user_id();
	$recipients = get_users( array( 'capability' => 'iuc_use_messages', 'exclude' => array( $user_id ), 'orderby' => 'display_name' ) );
	$state      = sanitize_key( wp_unslash( $_GET['message'] ?? '' ) );
	$preselect  = absint( $_GET['to'] ?? 0 );

	ob_start();
	?>
	<section class="iuc-private-message">
		<h2>Skicka ett privat meddelande</h2>
		<p class="iuc-visibility-notice"><strong>Endast mottagaren och IUC Syd kan se meddelandet.</strong> Det publiceras inte i communityt.</p>

		<?php if ( 'sent' === $state ) : ?>
			<p class="iuc-notice iuc-notice-success" role="status">Ditt meddelande har skickats.</p>
		<?php elseif ( $state ) : ?>
			<p class="iuc-notice iuc-notice-error" role="alert">Meddelandet kunde inte skickas. Försök igen.</p>
		<?php endif; ?>

		<?php if ( empty( $recipients ) ) : ?>
			<p class="iuc-notice iuc-notice-error">Det finns inga andra medlemmar att skicka meddelanden till ännu.</p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="iuc_send_private_message">
				<?php wp_nonce_field( 'iuc_send_private_message', 'iuc_private_message_nonce' ); ?>
				<?php if ( function_exists( 'iuc_syd_render_form_guard' ) ) { iuc_syd_render_form_guard(); } ?>

				<p><label for="iuc-message-recipient">Mottagare</label>
				<select id="iuc-message-recipient" name="message_recipient" required>
					<option value="">Välj mottagare</option>
					<?php foreach ( $recipients as $r ) :
						$company = iuc_get_message_company( $r->ID );
						?>
						<option value="<?php echo esc_attr( $r->ID ); ?>" <?php selected( $preselect, $r->ID ); ?>>
							<?php echo esc_html( $r->display_name . ( $company ? ' — ' . $company : '' ) ); ?>
						</option>
					<?php endforeach; ?>
				</select></p>

				<p><label for="iuc-message-subject">Rubrik</label>
				<input id="iuc-message-subject" name="message_subject" type="text" required maxlength="200"></p>

				<p><label for="iuc-message-body">Meddelande</label>
				<textarea id="iuc-message-body" name="message_body" required minlength="10" maxlength="10000" rows="8"></textarea></p>

				<button type="submit">Skicka meddelande</button>
			</form>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
} );

add_shortcode( 'iuc_private_messages_inbox', function () {
	if ( ! is_user_logged_in() ) {
		return sprintf( '<p><a href="%s">Logga in för att se dina meddelanden.</a></p>', esc_url( wp_login_url( get_permalink() ) ) );
	}

	$user_id  = get_current_user_id();
	$base     = array( 'post_type' => 'iuc_private_message', 'post_status' => 'iuc_private_msg', 'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'DESC' );
	$received = get_posts( $base + array( 'meta_key' => 'iuc_message_recipient', 'meta_value' => $user_id ) );
	$sent     = get_posts( $base + array( 'author' => $user_id ) );

	$render = function ( $items, $is_received ) {
		if ( empty( $items ) ) {
			return '<p>' . ( $is_received ? 'Inga mottagna meddelanden.' : 'Inga skickade meddelanden.' ) . '</p>';
		}
		$out = '<ul class="iuc-message-list">';
		foreach ( $items as $m ) {
			if ( $is_received ) {
				$who = get_the_author_meta( 'display_name', $m->post_author );
			} else {
				$rid = (int) get_post_meta( $m->ID, 'iuc_message_recipient', true );
				$who = $rid ? get_the_author_meta( 'display_name', $rid ) : '—';
			}
			$out .= '<li class="iuc-message"><details><summary><strong>' . esc_html( $m->post_title ) . '</strong> — ' . esc_html( $who ) . ' — ' . esc_html( get_the_date( '', $m ) ) . '</summary><div class="iuc-message-body">' . wp_kses_post( wpautop( $m->post_content ) ) . '</div></details></li>';
		}
		return $out . '</ul>';
	};

	ob_start();
	?>
	<section class="iuc-private-messages">
		<h2>Mina meddelanden</h2>
		<h3>Inkorg</h3>
		<?php echo $render( $received, true ); ?>
		<h3>Skickat</h3>
		<?php echo $render( $sent, false ); ?>
	</section>
	<?php
	return ob_get_clean();
} );

add_action( 'admin_post_iuc_send_private_message', function () {
	$redirect_url = wp_get_referer() ?: home_url( '/' );

	if ( ! is_user_logged_in() ) {
		iuc_message_redirect( 'login', home_url( '/' ) );
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['iuc_private_message_nonce'] ?? '' ) );
	if ( ! wp_verify_nonce( $nonce, 'iuc_send_private_message' ) ) {
		iuc_message_redirect( 'security', $redirect_url );
	}

	if ( function_exists( 'iuc_syd_check_form_protection' ) ) {
		$error = iuc_syd_check_form_protection( 'private_message', get_current_user_id(), 10, 10 * MINUTE_IN_SECONDS );
		if ( $error ) {
			iuc_message_redirect( $error, $redirect_url );
		}
	}

	$sender_id = get_current_user_id();
	$recipient = absint( $_POST['message_recipient'] ?? 0 );
	$subject   = sanitize_text_field( wp_unslash( $_POST['message_subject'] ?? '' ) );
	$body      = sanitize_textarea_field( wp_unslash( $_POST['message_body'] ?? '' ) );

	$recipient_user = $recipient ? get_userdata( $recipient ) : false;
	if ( ! $recipient_user || $recipient === $sender_id || ! user_can( $recipient_user, 'iuc_use_messages' ) ) {
		iuc_message_redirect( 'recipient', $redirect_url );
	}

	if ( strlen( $subject ) < 3 || strlen( $body ) < 10 ) {
		iuc_message_redirect( 'invalid', $redirect_url );
	}

	$post_id = wp_insert_post( array(
		'post_type'    => 'iuc_private_message',
		'post_status'  => 'iuc_private_msg',
		'post_author'  => $sender_id,
		'post_title'   => $subject,
		'post_content' => $body,
		'meta_input'   => array(
			'iuc_message_recipient' => $recipient,
			'iuc_message_status'    => 'unread',
		),
	), true );

	if ( is_wp_error( $post_id ) ) {
		iuc_message_redirect( 'failed', $redirect_url );
	}

	$sender = wp_get_current_user();
	wp_mail(
		$recipient_user->user_email,
		'Nytt privat meddelande: ' . $subject,
		sprintf(
			"Du har fått ett nytt privat meddelande.\n\nFrån: %s\nFöretag: %s\n\nLogga in för att läsa och svara.",
			$sender->display_name,
			iuc_get_message_company( $sender_id )
		),
		array( sprintf( 'Reply-To: %s <%s>', $sender->display_name, $sender->user_email ) )
	);

	iuc_message_redirect( 'sent', $redirect_url );
} );