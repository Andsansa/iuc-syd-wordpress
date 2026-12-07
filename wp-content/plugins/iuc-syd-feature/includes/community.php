<?php
/**
 * Member reports and active/resolved state for BuddyPress activities.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1. Register Post Type
add_action( 'init', function () {
	register_post_type( 'iuc_activity_report', array(
		'labels' => array(
			'name'          => 'Communityrapporter',
			'singular_name' => 'Communityrapport',
		),
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_ui'             => false,
		'show_in_menu'        => false,
		'show_in_nav_menus'   => false,
		'supports'            => array( 'title', 'editor', 'author' ),
		'map_meta_cap'        => false,
		'capabilities'        => array_fill_keys(
			array(
				'edit_post', 'read_post', 'delete_post',
				'edit_posts', 'edit_others_posts', 'delete_posts',
				'publish_posts', 'read_private_posts', 'delete_private_posts',
				'delete_published_posts', 'edit_private_posts', 'edit_published_posts',
			),
			'iuc_manage_portal'
		),
	) );
} );

// 2. Helper Functions
function iuc_syd_get_activity_status( $activity_id ) {
	if ( function_exists( 'bp_activity_get_meta' ) ) {
		$status = bp_activity_get_meta( $activity_id, 'iuc_activity_status', true );
		return 'resolved' === $status ? 'resolved' : 'active';
	}
	return 'active';
}

function iuc_syd_get_activity_status_label( $status ) {
	return 'resolved' === $status ? 'Löst' : 'Aktiv';
}

function iuc_syd_activity_reports_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'iuc-syd-reports' ), $args ), admin_url( 'admin.php' ) );
}

function iuc_syd_get_activity_report_counts( $activity_id ) {
	$reports = get_posts( array(
		'post_type'      => 'iuc_activity_report',
		'post_status'    => 'private',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => 'iuc_activity_id', 'value' => absint( $activity_id ) ) ),
	) );
	$open = 0;
	foreach ( $reports as $id ) {
		if ( 'open' === get_post_meta( $id, 'iuc_report_status', true ) ) {
			$open++;
		}
	}
	return array( 'total' => count( $reports ), 'open' => $open );
}

function iuc_syd_get_report_status_counts() {
	$reports = get_posts( array(
		'post_type'      => 'iuc_activity_report',
		'post_status'    => 'private',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );
	$counts = array( 'all' => count( $reports ), 'open' => 0, 'handled' => 0 );
	foreach ( $reports as $id ) {
		$status = get_post_meta( $id, 'iuc_report_status', true );
		$counts[ 'handled' === $status ? 'handled' : 'open' ]++;
	}
	return $counts;
}

function iuc_syd_get_user_activity_report( $activity_id, $user_id ) {
	$reports = get_posts( array(
		'post_type'      => 'iuc_activity_report',
		'post_status'    => 'private',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'author'         => absint( $user_id ),
		'meta_query'     => array( array( 'key' => 'iuc_activity_id', 'value' => absint( $activity_id ) ) ),
	) );
	return $reports ? (int) $reports[0] : 0;
}

function iuc_syd_report_reason_labels() {
	return array(
		'spam'       => 'Skräp eller reklam',
		'harassment' => 'Trakasserier eller kränkande innehåll',
		'misleading' => 'Vilseledande eller olämpligt innehåll',
		'other'      => 'Annat',
	);
}

// 3. Feedback Messages
function iuc_syd_get_activity_feedback( $parameter, $activity_id ) {
	$state = sanitize_key( wp_unslash( $_GET[ $parameter ] ?? '' ) );
	$feedback_activity = absint( $_GET['iuc_activity'] ?? 0 );
	
	if ( ! $state || $feedback_activity !== (int) $activity_id ) {
		return array();
	}

	$messages = array(
		'sent'         => array( 'success', 'Tack! Din rapport har skickats till IUC Syd.' ),
		'duplicate'    => array( 'error', 'Du har redan rapporterat den här aktiviteten.' ),
		'invalid'      => array( 'error', 'Kontrollera rapportens uppgifter och försök igen.' ),
		'missing'      => array( 'error', 'Aktiviteten kunde inte hittas.' ),
		'failed'       => array( 'error', 'Rapporten kunde inte sparas. Försök igen.' ),
		'resolved'     => array( 'success', 'Aktiviteten har markerats som löst.' ),
		'active'       => array( 'success', 'Aktiviteten har markerats som aktiv.' ),
		'error'        => array( 'error', 'Statusen kunde inte ändras. Försök igen.' ),
		'spam'         => array( 'error', iuc_syd_form_protection_message( 'spam' ) ),
		'too_fast'     => array( 'error', iuc_syd_form_protection_message( 'too_fast' ) ),
		'expired'      => array( 'error', iuc_syd_form_protection_message( 'expired' ) ),
		'rate_limited' => array( 'error', iuc_syd_form_protection_message( 'rate_limited' ) ),
	);

	return $messages[ $state ] ?? array();
}

add_action( 'bp_actions', function () {
	$activity_id = absint( $_GET['iuc_activity'] ?? 0 );
	if ( ! $activity_id || ! function_exists( 'bp_core_add_message' ) ) {
		return;
	}
	foreach ( array( 'iuc_report', 'iuc_status' ) as $param ) {
		$feedback = iuc_syd_get_activity_feedback( $param, $activity_id );
		if ( $feedback ) {
			bp_core_add_message( $feedback[1], $feedback[0] );
		}
	}
}, 20 );

// 4. Frontend Activity Buttons
add_action( 'bp_activity_entry_meta', 'iuc_syd_activity_tools', 30 );
add_action( 'bp_after_activity_entry_content', 'iuc_syd_activity_tools', 30 );
function iuc_syd_activity_tools() {
	global $activities_template;

	if ( ! is_user_logged_in() || empty( $activities_template->activity ) ) {
		return;
	}

	$activity = $activities_template->activity;
	$activity_id = absint( $activity->id );
	if ( ! $activity_id || empty( $activity->user_id ) ) {
		return;
	}

	static $rendered = array();
	if ( isset( $rendered[ $activity_id ] ) ) {
		return;
	}
	$rendered[ $activity_id ] = true;

	$user_id = get_current_user_id();
	$is_author = (int) $activity->user_id === $user_id;
	$can_change_status = $is_author || current_user_can( 'iuc_manage_portal' );
	$status = iuc_syd_get_activity_status( $activity_id );
	$next_status = 'resolved' === $status ? 'active' : 'resolved';
	$existing_report = iuc_syd_get_user_activity_report( $activity_id, $user_id );
	?>
	<div class="iuc-activity-tools">
		<div class="iuc-activity-status-row">
			<span class="iuc-status iuc-status-<?php echo esc_attr( $status ); ?>">Status: <?php echo esc_html( iuc_syd_get_activity_status_label( $status ) ); ?></span>
			<?php if ( $can_change_status ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="iuc_syd_activity_status">
					<input type="hidden" name="activity_id" value="<?php echo esc_attr( $activity_id ); ?>">
					<input type="hidden" name="status" value="<?php echo esc_attr( $next_status ); ?>">
					<?php wp_nonce_field( 'iuc_syd_activity_status_' . $activity_id, 'iuc_activity_status_nonce' ); ?>
					<button type="submit" class="iuc-secondary-button"><?php echo 'resolved' === $status ? 'Markera som aktiv' : 'Markera som löst'; ?></button>
				</form>
			<?php endif; ?>
		</div>

		<?php if ( ! $is_author ) : ?>
			<details class="iuc-activity-report">
				<summary>Rapportera till IUC Syd</summary>
				<div class="iuc-activity-report-content">
					<p>Rapporten är privat och visas inte för andra medlemmar.</p>
					<?php if ( $existing_report ) : ?>
						<p class="iuc-report-confirmation">Du har redan rapporterat den här aktiviteten. IUC Syd hanterar rapporten.</p>
					<?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="iuc_syd_activity_report">
							<input type="hidden" name="activity_id" value="<?php echo esc_attr( $activity_id ); ?>">
							<?php wp_nonce_field( 'iuc_syd_activity_report_' . $activity_id, 'iuc_activity_report_nonce' ); ?>
							<?php iuc_syd_render_form_guard(); ?>
							<p>
								<label for="iuc-report-reason-<?php echo esc_attr( $activity_id ); ?>">Varför rapporterar du aktiviteten?</label>
								<select id="iuc-report-reason-<?php echo esc_attr( $activity_id ); ?>" name="report_reason" required>
									<option value="">Välj orsak</option>
									<?php foreach ( iuc_syd_report_reason_labels() as $reason => $label ) : ?>
										<option value="<?php echo esc_attr( $reason ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
							<p>
								<label for="iuc-report-details-<?php echo esc_attr( $activity_id ); ?>">Kompletterande beskrivning (valfritt)</label>
								<textarea id="iuc-report-details-<?php echo esc_attr( $activity_id ); ?>" name="report_details" rows="4" maxlength="5000"></textarea>
							</p>
							<button type="submit" class="iuc-button">Skicka privat rapport</button>
						</form>
					<?php endif; ?>
				</div>
			</details>
		<?php endif; ?>
	</div>
	<?php
}

// 5. Handlers & Redirects
function iuc_syd_activity_redirect( $parameter, $state, $activity_id ) {
	$redirect = function_exists( 'bp_activity_get_permalink' ) ? bp_activity_get_permalink( absint( $activity_id ) ) : '';
	if ( ! $redirect ) {
		$redirect = wp_get_referer() ?: home_url( '/' );
	}
	$redirect = remove_query_arg( array( 'iuc_report', 'iuc_status', 'iuc_activity' ), $redirect );
	wp_safe_redirect( add_query_arg( array( $parameter => $state, 'iuc_activity' => absint( $activity_id ) ), $redirect ) . '#activity-' . absint( $activity_id ) );
	exit;
}

add_action( 'admin_post_iuc_syd_activity_status', function () {
	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}
	$activity_id = absint( $_POST['activity_id'] ?? 0 );
	$status = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );
	$nonce = sanitize_text_field( wp_unslash( $_POST['iuc_activity_status_nonce'] ?? '' ) );
	
	if ( ! $activity_id || ! in_array( $status, array( 'active', 'resolved' ), true ) || ! wp_verify_nonce( $nonce, 'iuc_syd_activity_status_' . $activity_id ) ) {
		wp_die( 'Säkerhetskontrollen misslyckades. Gå tillbaka och försök igen.', '', array( 'response' => 403 ) );
	}
	if ( ! class_exists( 'BP_Activity_Activity' ) || ! function_exists( 'bp_activity_update_meta' ) ) {
		iuc_syd_activity_redirect( 'iuc_status', 'missing', $activity_id );
	}

	$activity = new BP_Activity_Activity( $activity_id );
	if ( empty( $activity->component ) ) {
		iuc_syd_activity_redirect( 'iuc_status', 'missing', $activity_id );
	}
	if ( (int) $activity->user_id !== get_current_user_id() && ! current_user_can( 'iuc_manage_portal' ) ) {
		wp_die( 'Du kan bara ändra status på dina egna aktiviteter.', '', array( 'response' => 403 ) );
	}

	bp_activity_update_meta( $activity_id, 'iuc_activity_status', $status );
	bp_activity_update_meta( $activity_id, 'iuc_status_changed_by', get_current_user_id() );
	bp_activity_update_meta( $activity_id, 'iuc_status_changed_at', current_time( 'mysql', true ) );
	iuc_syd_add_audit_entry( 'Ändrade aktivitetsstatus', 'Aktivitet #' . $activity_id, iuc_syd_get_activity_status_label( $status ) );
	iuc_syd_activity_redirect( 'iuc_status', $status, $activity_id );
} );

add_action( 'admin_post_iuc_syd_activity_report', function () {
	if ( ! is_user_logged_in() ) {
		auth_redirect();
	}
	$activity_id = absint( $_POST['activity_id'] ?? 0 );
	$nonce = sanitize_text_field( wp_unslash( $_POST['iuc_activity_report_nonce'] ?? '' ) );
	
	if ( ! $activity_id || ! wp_verify_nonce( $nonce, 'iuc_syd_activity_report_' . $activity_id ) ) {
		wp_die( 'Säkerhetskontrollen misslyckades. Gå tillbaka och försök igen.', '', array( 'response' => 403 ) );
	}
	if ( ! class_exists( 'BP_Activity_Activity' ) ) {
		iuc_syd_activity_redirect( 'iuc_report', 'missing', $activity_id );
	}
	$activity = new BP_Activity_Activity( $activity_id );
	if ( empty( $activity->component ) ) {
		iuc_syd_activity_redirect( 'iuc_report', 'missing', $activity_id );
	}
	if ( iuc_syd_get_user_activity_report( $activity_id, get_current_user_id() ) ) {
		iuc_syd_activity_redirect( 'iuc_report', 'duplicate', $activity_id );
	}

	$error = iuc_syd_check_form_protection( 'activity_report', get_current_user_id(), 10, 10 * MINUTE_IN_SECONDS );
	if ( $error ) {
		iuc_syd_activity_redirect( 'iuc_report', $error, $activity_id );
	}
	$reason = sanitize_key( wp_unslash( $_POST['report_reason'] ?? '' ) );
	$details = sanitize_textarea_field( wp_unslash( $_POST['report_details'] ?? '' ) );
	
	if ( ! array_key_exists( $reason, iuc_syd_report_reason_labels() ) ) {
		iuc_syd_activity_redirect( 'iuc_report', 'invalid', $activity_id );
	}

	$report_id = wp_insert_post( array(
		'post_type'    => 'iuc_activity_report',
		'post_status'  => 'private',
		'post_author'  => get_current_user_id(),
		'post_title'   => 'Rapport på aktivitet #' . $activity_id,
		'post_content' => $details,
		'meta_input'   => array(
			'iuc_activity_id'   => $activity_id,
			'iuc_report_reason' => $reason,
			'iuc_report_status' => 'open',
		),
	), true );
	
	if ( is_wp_error( $report_id ) ) {
		iuc_syd_activity_redirect( 'iuc_report', 'failed', $activity_id );
	}

	iuc_syd_add_audit_entry( 'Skickade communityrapport', 'Aktivitet #' . $activity_id, iuc_syd_report_reason_labels()[ $reason ] );
	wp_mail(
		get_option( 'admin_email' ),
		'Ny IUC-communityrapport för aktivitet #' . $activity_id,
		"En medlem har rapporterat en aktivitet.\n\nGranska rapporten i WordPress-administrationen:\n" . iuc_syd_activity_reports_url( array( 'activity_id' => $activity_id ) )
	);
	iuc_syd_activity_redirect( 'iuc_report', 'sent', $activity_id );
} );

// 6. Admin Menu & Page
add_action( 'admin_menu', function () {
	add_submenu_page(
		'iuc-syd-admin',
		'Rapportering – IUC Syd',
		'Rapportering',
		'iuc_manage_portal',
		'iuc-syd-reports',
		'iuc_syd_reports_admin_page'
	);
}, 20 );

function iuc_syd_reports_admin_page() {
	if ( ! current_user_can( 'iuc_manage_portal' ) ) {
		wp_die( 'Du har inte behörighet till den här sidan.' );
	}

	$view = sanitize_key( wp_unslash( $_GET['view'] ?? 'open' ) );
	$view = in_array( $view, array( 'open', 'handled', 'all' ), true ) ? $view : 'open';
	$activity_id = absint( $_GET['activity_id'] ?? 0 );
	$paged = max( 1, absint( $_GET['paged'] ?? 1 ) );

	$meta_query = array( 'relation' => 'AND' );
	if ( 'all' !== $view ) {
		$meta_query[] = array( 'key' => 'iuc_report_status', 'value' => $view );
	}
	if ( $activity_id ) {
		$meta_query[] = array( 'key' => 'iuc_activity_id', 'value' => $activity_id );
	}

	$query = new WP_Query( array(
		'post_type'      => 'iuc_activity_report',
		'post_status'    => 'private',
		'posts_per_page' => 20,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'meta_query'     => count( $meta_query ) > 1 ? $meta_query : array(),
	) );
	
	$counts = iuc_syd_get_report_status_counts();
	$tabs = array( 'open' => 'Öppna', 'handled' => 'Hanterade', 'all' => 'Alla' );
	?>
	<div class="wrap iuc-admin iuc-reports-admin">
		<h1>Rapportering från communityt</h1>
		<p class="iuc-admin-intro">Rapporter är privata och visas endast här. Att markera en rapport som hanterad ändrar inte aktivitetens status; det görs separat av författaren eller IUC.</p>
		
		<?php 
		$state = sanitize_key( wp_unslash( $_GET['iuc_report_admin'] ?? '' ) );
		$messages = array(
			'open'    => array( 'success', 'Rapporten är återöppnad.' ),
			'handled' => array( 'success', 'Rapporten har markerats som hanterad.' ),
			'error'   => array( 'error', 'Rapportens status kunde inte ändras.' ),
		);
		if ( isset( $messages[ $state ] ) ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $messages[ $state ][0] ), esc_html( $messages[ $state ][1] ) );
		}
		?>

		<nav class="nav-tab-wrapper" aria-label="Rapportstatus">
			<?php foreach ( $tabs as $tab_id => $label ) : ?>
				<a class="nav-tab <?php echo $view === $tab_id ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( iuc_syd_activity_reports_url( array( 'view' => $tab_id, 'activity_id' => $activity_id ) ) ); ?>"><?php echo esc_html( $label ); ?> <span class="iuc-tab-count"><?php echo esc_html( number_format_i18n( $counts[ $tab_id ] ) ); ?></span></a>
			<?php endforeach; ?>
		</nav>
		
		<?php if ( $activity_id ) : ?>
			<p class="iuc-notice">Visar rapporter för aktivitet #<?php echo esc_html( $activity_id ); ?>. <a href="<?php echo esc_url( iuc_syd_activity_reports_url( array( 'view' => $view ) ) ); ?>">Visa alla aktiviteter</a></p>
		<?php endif; ?>
		
		<p class="iuc-result-count"><?php echo esc_html( sprintf( _n( '%s rapport hittades', '%s rapporter hittades', $query->found_posts, 'iuc-portal' ), number_format_i18n( $query->found_posts ) ) ); ?></p>
		
		<div class="iuc-table-scroll">
			<table class="widefat striped iuc-reports-table">
				<thead><tr><th>Aktivitet</th><th>Rapport</th><th>Rapporterad av</th><th>Status</th><th>Datum</th><th>Åtgärd</th></tr></thead>
				<tbody>
				<?php if ( ! $query->have_posts() ) : ?>
					<tr><td colspan="6">Det finns inga rapporter i den här vyn.</td></tr>
				<?php endif; ?>
				<?php while ( $query->have_posts() ) : $query->the_post(); ?>
					<?php
					$report_id = get_the_ID();
					$reported_activity_id = absint( get_post_meta( $report_id, 'iuc_activity_id', true ) );
					$reason = get_post_meta( $report_id, 'iuc_report_reason', true );
					$reasons = iuc_syd_report_reason_labels();
					$report_status = 'handled' === get_post_meta( $report_id, 'iuc_report_status', true ) ? 'handled' : 'open';
					$reporter = get_userdata( get_post_field( 'post_author', $report_id ) );
					$activity = class_exists( 'BP_Activity_Activity' ) ? new BP_Activity_Activity( $reported_activity_id ) : null;
					$activity_exists = $activity && ! empty( $activity->component );
					$activity_url = $activity_exists && function_exists( 'bp_activity_get_permalink' ) ? bp_activity_get_permalink( $reported_activity_id, $activity ) : '';
					?>
					<tr>
						<td class="iuc-content-cell">
							<strong>Aktivitet #<?php echo esc_html( $reported_activity_id ); ?></strong>
							<?php if ( $activity_exists ) : ?>
								<span class="iuc-table-subline"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $activity->content ? $activity->content : $activity->action ), 24 ) ); ?></span>
								<span class="iuc-status iuc-status-<?php echo esc_attr( iuc_syd_get_activity_status( $reported_activity_id ) ); ?>"><?php echo esc_html( iuc_syd_get_activity_status_label( iuc_syd_get_activity_status( $reported_activity_id ) ) ); ?></span>
								<?php if ( $activity_url ) : ?><a class="iuc-table-subline" href="<?php echo esc_url( $activity_url ); ?>" target="_blank" rel="noopener noreferrer">Öppna aktiviteten <span class="screen-reader-text">(öppnas i ny flik)</span></a><?php endif; ?>
							<?php else : ?>
								<span class="iuc-table-subline">Aktiviteten har tagits bort. Rapporten behålls som modereringshistorik.</span>
							<?php endif; ?>
						</td>
						<td><strong><?php echo esc_html( $reasons[ $reason ] ?? $reason ); ?></strong><?php if ( get_the_content() ) : ?><span class="iuc-table-subline iuc-report-details"><?php echo esc_html( get_the_content() ); ?></span><?php endif; ?></td>
						<td><?php echo $reporter ? esc_html( $reporter->display_name . ' (' . $reporter->user_email . ')' ) : 'Raderad användare'; ?></td>
						<td><span class="iuc-status <?php echo 'handled' === $report_status ? 'iuc-status-resolved' : 'iuc-status-pending'; ?>"><?php echo 'handled' === $report_status ? 'Hanterad' : 'Öppen'; ?></span></td>
						<td><?php echo esc_html( get_the_date( 'Y-m-d H:i', $report_id ) ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="iuc_syd_report_status">
								<input type="hidden" name="report_id" value="<?php echo esc_attr( $report_id ); ?>">
								<input type="hidden" name="status" value="<?php echo 'handled' === $report_status ? 'open' : 'handled'; ?>">
								<?php wp_nonce_field( 'iuc_syd_report_status_' . $report_id, 'iuc_report_status_nonce' ); ?>
								<button class="button" type="submit"><?php echo 'handled' === $report_status ? 'Återöppna' : 'Markera hanterad'; ?></button>
							</form>
						</td>
					</tr>
				<?php endwhile; ?>
				</tbody>
			</table>
		</div>
		
		<?php if ( $query->max_num_pages > 1 ) : ?>
			<nav class="iuc-pagination" aria-label="Bläddra bland rapporter">
				<?php
				$base = iuc_syd_activity_reports_url( array( 'view' => $view, 'activity_id' => $activity_id, 'paged' => 'IUC_PAGE' ) );
				$base = str_replace( 'IUC_PAGE', '%#%', $base );
				echo wp_kses_post( paginate_links( array( 'base' => $base, 'format' => '', 'current' => $paged, 'total' => $query->max_num_pages, 'prev_text' => 'Föregående', 'next_text' => 'Nästa' ) ) );
				?>
			</nav>
		<?php endif; ?>
	</div>
	<?php
	wp_reset_postdata();
}

add_action( 'admin_post_iuc_syd_report_status', function () {
	if ( ! current_user_can( 'iuc_manage_portal' ) ) {
		wp_die( 'Du har inte behörighet att hantera rapporter.', '', array( 'response' => 403 ) );
	}
	
	$report_id = absint( $_POST['report_id'] ?? 0 );
	$status = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );
	$nonce = sanitize_text_field( wp_unslash( $_POST['iuc_report_status_nonce'] ?? '' ) );
	
	if ( ! $report_id || 'iuc_activity_report' !== get_post_type( $report_id ) || ! in_array( $status, array( 'open', 'handled' ), true ) || ! wp_verify_nonce( $nonce, 'iuc_syd_report_status_' . $report_id ) ) {
		wp_die( 'Säkerhetskontrollen misslyckades. Gå tillbaka och försök igen.', '', array( 'response' => 403 ) );
	}
	
	update_post_meta( $report_id, 'iuc_report_status', $status );
	update_post_meta( $report_id, 'iuc_report_handled_by', get_current_user_id() );
	update_post_meta( $report_id, 'iuc_report_handled_at', current_time( 'mysql', true ) );
	iuc_syd_add_audit_entry( 'Ändrade rapportstatus', 'Rapport #' . $report_id, 'handled' === $status ? 'Hanterad' : 'Öppen' );
	
	$redirect = wp_get_referer() ?: iuc_syd_activity_reports_url();
	$redirect = remove_query_arg( 'iuc_report_admin', $redirect );
	wp_safe_redirect( add_query_arg( 'iuc_report_admin', $status, $redirect ) );
	exit;
} );