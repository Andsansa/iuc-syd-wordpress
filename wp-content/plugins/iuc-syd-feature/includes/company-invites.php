<?php
/**
 * Mitt företag: inbjudningar.
 *
 * Huvudkontakten i ett godkänt företag kan bjuda in medlemmar som redan har
 * ett konto. Den inbjudna ser inbjudan på Mitt företag och måste acceptera
 * innan kontot kopplas till företaget. Huvudkontakten kan återkalla en
 * inbjudan som inte är besvarad.
 *
 * Inbjudan sparas på den inbjudna användaren (iuc_company_invite = företags-ID).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IUC_CI_META = 'iuc_company_invite';

/* ------------------------------------------------------------------
 * Hjälpfunktioner
 * ------------------------------------------------------------------ */

/**
 * Bara huvudkontakten får bjuda in, och först när företaget är godkänt.
 */
function iuc_ci_can_invite( $company, $user_id ) {
	return $company
		&& 'publish' === $company->post_status
		&& (int) get_post_meta( $company->ID, 'iuc_main_user_id', true ) === (int) $user_id;
}

/**
 * Användare som är inbjudna till företaget och inte har svarat.
 */
function iuc_ci_invited_users( $company_id ) {
	return get_users(
		array(
			'meta_key'   => IUC_CI_META,
			'meta_value' => (string) (int) $company_id,
			'orderby'    => 'display_name',
			'order'      => 'ASC',
		)
	);
}

/**
 * Företagen som en användare är inbjuden till. Bara godkända företag tas med.
 */
function iuc_ci_invites_for_user( $user_id ) {
	$companies = array();

	foreach ( array_unique( array_map( 'intval', get_user_meta( $user_id, IUC_CI_META, false ) ) ) as $company_id ) {
		$company = $company_id ? get_post( $company_id ) : null;

		if ( $company && 'iuc_company' === $company->post_type && 'publish' === $company->post_status ) {
			$companies[] = $company;
		}
	}

	return $companies;
}

function iuc_ci_is_invited( $user_id, $company_id ) {
	return in_array( (int) $company_id, array_map( 'intval', get_user_meta( $user_id, IUC_CI_META, false ) ), true );
}

function iuc_ci_redirect( $state ) {
	$url = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$url = remove_query_arg( array( 'inbjudan', 'foretag', 'samtycke', 'kontakt', 'vy' ), $url );

	wp_safe_redirect( add_query_arg( 'inbjudan', $state, $url ) );
	exit;
}

/**
 * Kontrollerar inloggning och nonce. Avbryter med ett felmeddelande annars.
 */
function iuc_ci_verify( $action ) {
	$nonce = isset( $_POST['iuc_ci_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['iuc_ci_nonce'] ) )
		: '';

	if ( ! is_user_logged_in() || ! wp_verify_nonce( $nonce, $action ) ) {
		iuc_ci_redirect( 'fel' );
	}
}

function iuc_ci_render_notice() {
	$state = isset( $_GET['inbjudan'] ) ? sanitize_key( wp_unslash( $_GET['inbjudan'] ) ) : '';

	$saved = array(
		'skickad'    => 'Inbjudan är skickad.',
		'aterkallad' => 'Inbjudan är återkallad.',
		'avbojd'     => 'Du har avböjt inbjudan.',
	);

	$errors = array(
		'okand'    => 'Det finns inget godkänt konto med den e-postadressen. Personen behöver skapa ett konto i portalen först.',
		'upptagen' => 'Personen är redan kopplad till ett företag.',
		'redan'    => 'Personen är redan inbjuden.',
		'fel'      => 'Det gick inte att genomföra. Ladda om sidan och försök igen.',
	);

	if ( isset( $saved[ $state ] ) ) {
		?>
		<p class="mf-saved" role="status"><?php echo esc_html( $saved[ $state ] ); ?></p>
		<?php
	} elseif ( isset( $errors[ $state ] ) ) {
		?>
		<p class="mf-error" role="alert"><?php echo esc_html( $errors[ $state ] ); ?></p>
		<?php
	}
}

/* ------------------------------------------------------------------
 * Kort: bjud in medlemmar (visas för huvudkontakten)
 * ------------------------------------------------------------------ */

function iuc_ci_render_invite_card( $company ) {
	if ( ! iuc_ci_can_invite( $company, get_current_user_id() ) ) {
		return;
	}

	$invited = iuc_ci_invited_users( $company->ID );
	?>
	<section class="mf-card" aria-labelledby="mf-invite-title">
		<h2 id="mf-invite-title" class="mf-card-title">Bjud in medlemmar</h2>
		<p class="mf-card-intro">
			Bjud in en kollega som redan har ett konto i portalen. Personen kopplas till
			företaget när hen har accepterat inbjudan.
		</p>

		<?php iuc_ci_render_notice(); ?>

		<form class="mf-invite-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="iuc_ci_invite">
			<?php wp_nonce_field( 'iuc_ci_invite', 'iuc_ci_nonce' ); ?>
			<div class="mf-field">
				<label for="mf-invite-email">E-postadress</label>
				<input id="mf-invite-email" type="email" name="invite_email" placeholder="namn@foretag.se" required>
			</div>
			<button type="submit" class="mf-button">Skicka inbjudan</button>
		</form>

		<?php if ( $invited ) : ?>
			<h3 class="mf-card-subtitle">Väntar på svar</h3>
			<ul class="mf-list">
				<?php foreach ( $invited as $user ) : ?>
					<li class="mf-row">
						<span class="mf-avatar" aria-hidden="true"><?php echo esc_html( iuc_mc_initials( $user->display_name ) ); ?></span>
						<div class="mf-row-text">
							<p class="mf-row-name"><?php echo esc_html( $user->display_name ); ?></p>
							<p class="mf-row-detail"><?php echo esc_html( $user->user_email ); ?></p>
						</div>
						<div class="mf-row-actions">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="iuc_ci_revoke">
								<input type="hidden" name="invited_user" value="<?php echo esc_attr( $user->ID ); ?>">
								<?php wp_nonce_field( 'iuc_ci_revoke', 'iuc_ci_nonce' ); ?>
								<button type="submit" class="mf-button-quiet">
									Återkalla
									<span class="mf-visually-hidden"> inbjudan till <?php echo esc_html( $user->display_name ); ?></span>
								</button>
							</form>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}

/* ------------------------------------------------------------------
 * Kort: mina inbjudningar (visas för medlem utan företag)
 * ------------------------------------------------------------------ */

function iuc_ci_render_invitations() {
	$companies = iuc_ci_invites_for_user( get_current_user_id() );
	$state     = isset( $_GET['inbjudan'] ) ? sanitize_key( wp_unslash( $_GET['inbjudan'] ) ) : '';

	if ( ! $companies && ! in_array( $state, array( 'avbojd', 'fel' ), true ) ) {
		return;
	}
	?>
	<section class="mf-card mf-form-card mf-invitations" aria-labelledby="mf-invitations-title">
		<h2 id="mf-invitations-title" class="mf-card-title">Inbjudningar</h2>

		<?php iuc_ci_render_notice(); ?>

		<?php if ( ! $companies ) : ?>
			<p class="mf-empty">Du har inga inbjudningar.</p>
		<?php else : ?>
			<p class="mf-card-intro">Du är inbjuden till företaget nedan. Accepterar du kopplas ditt konto till företaget.</p>
			<ul class="mf-list">
				<?php foreach ( $companies as $company ) : ?>
					<li class="mf-row">
						<span class="mf-avatar" aria-hidden="true"><?php echo esc_html( iuc_mc_initials( $company->post_title ) ); ?></span>
						<div class="mf-row-text">
							<p class="mf-row-name"><?php echo esc_html( $company->post_title ); ?></p>
						</div>
						<div class="mf-row-actions">
							<form class="mf-invite-answer" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="iuc_ci_answer">
								<input type="hidden" name="company" value="<?php echo esc_attr( $company->ID ); ?>">
								<?php wp_nonce_field( 'iuc_ci_answer', 'iuc_ci_nonce' ); ?>
								<button type="submit" name="svar" value="acceptera" class="mf-button">Acceptera</button>
								<button type="submit" name="svar" value="avboj" class="mf-button-quiet">Avböj</button>
							</form>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}

/* ------------------------------------------------------------------
 * Tar emot: bjud in
 * ------------------------------------------------------------------ */

function iuc_ci_handle_invite() {
	iuc_ci_verify( 'iuc_ci_invite' );

	$user = wp_get_current_user();

	// Företaget slås alltid upp från den inloggade användaren, aldrig från formuläret.
	$company = iuc_mc_find_company_for_user( $user->ID );

	if ( ! iuc_ci_can_invite( $company, $user->ID ) ) {
		iuc_ci_redirect( 'fel' );
	}

	$email   = isset( $_POST['invite_email'] ) ? sanitize_email( wp_unslash( $_POST['invite_email'] ) ) : '';
	$invited = $email ? get_user_by( 'email', $email ) : null;

	// Bara befintliga, godkända konton kan bjudas in.
	if ( ! $invited || user_can( $invited, 'manage_options' ) || 'approved' !== iuc_mc_user_status( $invited->ID ) ) {
		iuc_ci_redirect( 'okand' );
	}

	if ( iuc_mc_find_company_for_user( $invited->ID ) ) {
		iuc_ci_redirect( 'upptagen' );
	}

	if ( iuc_ci_is_invited( $invited->ID, $company->ID ) ) {
		iuc_ci_redirect( 'redan' );
	}

	add_user_meta( $invited->ID, IUC_CI_META, (int) $company->ID );

	wp_mail(
		$invited->user_email,
		'Du är inbjuden till ' . $company->post_title,
		sprintf(
			"Hej %s,\n\n%s har bjudit in dig till %s i IUC Syds medlemsportal. Logga in och öppna Mitt företag för att acceptera eller avböja.\n\nHälsningar\nIUC Syd",
			$invited->display_name,
			$user->display_name,
			$company->post_title
		)
	);

	iuc_ci_redirect( 'skickad' );
}
add_action( 'admin_post_iuc_ci_invite', 'iuc_ci_handle_invite' );

/* ------------------------------------------------------------------
 * Tar emot: återkalla
 * ------------------------------------------------------------------ */

function iuc_ci_handle_revoke() {
	iuc_ci_verify( 'iuc_ci_revoke' );

	$company    = iuc_mc_find_company_for_user( get_current_user_id() );
	$invited_id = isset( $_POST['invited_user'] ) ? absint( $_POST['invited_user'] ) : 0;

	if ( ! iuc_ci_can_invite( $company, get_current_user_id() ) || ! $invited_id || ! iuc_ci_is_invited( $invited_id, $company->ID ) ) {
		iuc_ci_redirect( 'fel' );
	}

	delete_user_meta( $invited_id, IUC_CI_META, (int) $company->ID );

	iuc_ci_redirect( 'aterkallad' );
}
add_action( 'admin_post_iuc_ci_revoke', 'iuc_ci_handle_revoke' );

/* ------------------------------------------------------------------
 * Tar emot: acceptera eller avböj
 * ------------------------------------------------------------------ */

function iuc_ci_handle_answer() {
	iuc_ci_verify( 'iuc_ci_answer' );

	$user       = wp_get_current_user();
	$company_id = isset( $_POST['company'] ) ? absint( $_POST['company'] ) : 0;
	$answer     = isset( $_POST['svar'] ) ? sanitize_key( wp_unslash( $_POST['svar'] ) ) : '';

	// Inbjudan måste finnas kvar. Den kan ha återkallats sedan sidan laddades.
	if ( ! $company_id || ! iuc_ci_is_invited( $user->ID, $company_id ) ) {
		iuc_ci_redirect( 'fel' );
	}

	if ( 'avboj' === $answer ) {
		delete_user_meta( $user->ID, IUC_CI_META, $company_id );
		iuc_ci_redirect( 'avbojd' );
	}

	// En medlem kan bara höra till ett företag, och företaget måste vara godkänt.
	if (
		'acceptera' !== $answer
		|| 'publish' !== get_post_status( $company_id )
		|| iuc_mc_find_company_for_user( $user->ID )
		|| ! function_exists( 'iuc_admin_set_user_company' )
		|| ! iuc_admin_set_user_company( $user->ID, $company_id )
	) {
		iuc_ci_redirect( 'fel' );
	}

	// Övriga inbjudningar gäller inte längre.
	delete_user_meta( $user->ID, IUC_CI_META );

	$main_id = (int) get_post_meta( $company_id, 'iuc_main_user_id', true );
	$main    = $main_id ? get_userdata( $main_id ) : null;

	if ( $main ) {
		wp_mail(
			$main->user_email,
			$user->display_name . ' har accepterat inbjudan',
			sprintf(
				"Hej %s,\n\n%s har accepterat inbjudan och är nu kopplad till %s. Under Mitt företag kan du ge företagets samtycke till att personen visas för andra medlemmar.\n\nHälsningar\nIUC Syd",
				$main->display_name,
				$user->display_name,
				get_the_title( $company_id )
			)
		);
	}

	iuc_ci_redirect( 'accepterad' );
}
add_action( 'admin_post_iuc_ci_answer', 'iuc_ci_handle_answer' );