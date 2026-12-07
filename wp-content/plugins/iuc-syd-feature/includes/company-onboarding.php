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


/* ------------------------------------------------------------------
 * Vy: formuläret för att skapa företag
 * ------------------------------------------------------------------ */

/**
 * Meddelandet som visas efter att formuläret har skickats.
 */
function iuc_co_render_notice() {
	$state = isset( $_GET['foretag'] ) ? sanitize_key( wp_unslash( $_GET['foretag'] ) ) : '';

	if ( 'kontrollera' === $state ) {
		$error = get_transient( 'iuc_co_error_' . get_current_user_id() );
		$error = $error ? $error : 'Kontrollera uppgifterna och försök igen.';
		?>
		<p class="mf-error" role="alert"><?php echo esc_html( $error ); ?></p>
		<?php
	} elseif ( 'fel' === $state ) {
		?>
		<p class="mf-error" role="alert">Förfrågan skickades inte. Ladda om sidan och försök igen.</p>
		<?php
	} elseif ( 'vantar' === $state ) {
		?>
		<p class="mf-saved" role="status">Förfrågan är skickad till IUC Syd.</p>
		<?php
	}
}

function iuc_co_render_field( $key, $field, $value, $required = false ) {
	$id = 'mf-' . str_replace( '_', '-', $key );
	?>
	<div class="mf-field <?php echo 'textarea' === $field['type'] ? 'mf-field-wide' : ''; ?>">
		<label for="<?php echo esc_attr( $id ); ?>">
			<?php echo esc_html( $field['label'] ); ?>
			<?php if ( $required ) : ?>
				<span class="mf-required">(obligatoriskt)</span>
			<?php endif; ?>
		</label>
		<?php if ( 'textarea' === $field['type'] ) : ?>
			<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" rows="4" placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
		<?php else : ?>
			<input
				id="<?php echo esc_attr( $id ); ?>"
				type="<?php echo esc_attr( $field['type'] ); ?>"
				name="<?php echo esc_attr( $key ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
				<?php echo 'number' === $field['type'] ? 'min="0"' : ''; ?>
				<?php echo $required ? 'required' : ''; ?>
			>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Visas på Mitt företag när medlemmen inte hör till något företag.
 */
function iuc_co_render_create_form() {
	$user = wp_get_current_user();

	// Det medlemmen skrev förra gången, om förfrågan inte gick igenom.
	$saved = get_transient( 'iuc_co_form_' . $user->ID );
	$saved = is_array( $saved ) ? $saved : array();

	ob_start();
	?>
	<main class="mf-page">
		<div class="mf-container">
			<header class="mf-page-header">
				<div>
					<h1 class="mf-page-title">Mitt företag</h1>
					<p class="mf-page-intro">Ditt konto är inte kopplat till något företag. Skapa ert företag här.</p>
				</div>
			</header>

			<?php iuc_ci_render_invitations(); ?>

			<section class="mf-card mf-form-card" aria-labelledby="mf-create-title">
				<h2 id="mf-create-title" class="mf-card-title">Skapa företag</h2>
				<p class="mf-card-intro">
					IUC Syd går igenom uppgifterna innan företaget blir synligt i portalen.
					Du blir huvudkontakt för företaget.
				</p>

				<?php iuc_co_render_notice(); ?>

				<form class="mf-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="iuc_co_create">
					<?php wp_nonce_field( 'iuc_co_create', 'iuc_co_nonce' ); ?>

					<div class="mf-form-grid">
						<?php
						iuc_co_render_field(
							'company_name',
							array( 'label' => 'Företagsnamn', 'type' => 'text', 'placeholder' => 'Företaget AB' ),
							isset( $saved['name'] ) ? $saved['name'] : '',
							true
						);

						foreach ( iuc_co_form_fields() as $key => $field ) {
							iuc_co_render_field( $key, $field, isset( $saved[ $key ] ) ? $saved[ $key ] : '' );
						}
						?>
					</div>

					<p class="mf-form-contact">
						Huvudkontakt: <?php echo esc_html( $user->display_name ); ?>, <?php echo esc_html( $user->user_email ); ?>
					</p>

					<button type="submit" class="mf-button">Skicka förfrågan</button>
				</form>
			</section>
		</div>
	</main>
	<?php
	return ob_get_clean();
}

/* ------------------------------------------------------------------
 * Vy: företaget väntar på godkännande
 * ------------------------------------------------------------------ */

function iuc_co_render_pending( $company ) {
	ob_start();
	?>
	<main class="mf-page">
		<div class="mf-container">
			<header class="mf-page-header">
				<div>
					<h1 class="mf-page-title">Mitt företag</h1>
					<p class="mf-page-intro">Er förfrågan väntar på godkännande.</p>
				</div>
			</header>

			<section class="mf-card mf-form-card" aria-labelledby="mf-pending-title">
				<h2 id="mf-pending-title" class="mf-card-title"><?php echo esc_html( $company->post_title ); ?></h2>
				<?php iuc_co_render_notice(); ?>
				<p>
					<span class="mf-badge mf-badge-waiting">Väntar på godkännande</span>
				</p>
				<p class="mf-muted">
					IUC Syd går igenom uppgifterna. Du får ett mejl när företaget är godkänt.
					När företaget är godkänt ser du företagskortet här.
				</p>
			</section>
		</div>
	</main>
	<?php
	return ob_get_clean();
}

/* ------------------------------------------------------------------
 * När IUC Syd godkänner eller nekar företaget
 * ------------------------------------------------------------------ */

function iuc_co_on_status_change( $new_status, $old_status, $post ) {
	if ( 'iuc_company' !== $post->post_type || 'pending' !== $old_status ) {
		return;
	}

	$main_id = (int) get_post_meta( $post->ID, 'iuc_main_user_id', true );
	$main    = $main_id ? get_userdata( $main_id ) : null;

	if ( 'publish' === $new_status ) {
		if ( ! $main ) {
			return;
		}

		// Profilfältet "Företag" i BuddyPress kan bara sättas för godkända företag.
		$field_id = function_exists( 'iuc_bp_company_field_id' ) ? iuc_bp_company_field_id() : 0;

		if ( $field_id && function_exists( 'xprofile_set_field_data' ) ) {
			xprofile_set_field_data( $field_id, $main->ID, $post->post_title );
		}

		wp_mail(
			$main->user_email,
			'Ert företag är godkänt: ' . $post->post_title,
			sprintf(
				"Hej %s,\n\nIUC Syd har godkänt %s. Logga in i portalen och öppna Mitt företag för att se företagskortet.\n\nHälsningar\nIUC Syd",
				$main->display_name,
				$post->post_title
			)
		);

		return;
	}

	if ( 'trash' === $new_status ) {
		// Kopplingen tas bort, så att medlemmen kan skicka en ny förfrågan.
		$users = get_users(
			array(
				'meta_key'   => 'iuc_company_id',
				'meta_value' => (string) (int) $post->ID,
				'fields'     => 'ID',
			)
		);

		foreach ( $users as $user_id ) {
			delete_user_meta( $user_id, 'iuc_company_id' );
			delete_user_meta( $user_id, 'iuc_company' );
		}

		if ( ! $main ) {
			return;
		}

		wp_mail(
			$main->user_email,
			'Er förfrågan om företag godkändes inte: ' . $post->post_title,
			sprintf(
				"Hej %s,\n\nIUC Syd har inte godkänt förfrågan om att skapa %s. Kontakta IUC Syd om du har frågor. Du kan skicka en ny förfrågan under Mitt företag.\n\nHälsningar\nIUC Syd",
				$main->display_name,
				$post->post_title
			)
		);
	}
}
add_action( 'transition_post_status', 'iuc_co_on_status_change', 10, 3 );