<?php
/**
 * Mitt företag: medlemmens företagskort och kontaktpersoner.
 *
 * Bygger på Abbes version (branch feature/mitt-foretag), men kopplad till vår
 * datamodell:
 * - Företaget är posttypen iuc_company (company-admin.php), kopplat via
 *   företags-ID (iuc_company_id på användaren), inte via namn.
 * - Kontaktpersoner är företagets riktiga användare. Huvudkontakten är
 *   iuc_main_user_id på företaget.
 * - Företagets samtycke sparas på användaren (iuc_company_consent), personens
 *   eget samtycke är iuc_consent från registreringen.
 * - IUC Syd hanterar allt i admin under IUC Syd. Medlemmen kan bara läsa och
 *   sätta företagets samtycke.
 *
 * Användning: [iuc_my_company]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IUC_MC_COMPANY = 'iuc_company';

/* ------------------------------------------------------------------
 * Hämta data
 * ------------------------------------------------------------------ */

/**
 * Företaget för en användare, via företags-ID.
 */
function iuc_mc_find_company_for_user( $user_id ) {
	$company_id = function_exists( 'iuc_company_id_for_user' ) ? (int) iuc_company_id_for_user( $user_id ) : 0;
	$company    = $company_id ? get_post( $company_id ) : null;

	if ( $company && IUC_MC_COMPANY === $company->post_type && in_array( $company->post_status, array( 'publish', 'pending', 'draft', 'private' ), true ) ) {
		return $company;
	}

	return null;
}

function iuc_mc_user_status( $user_id ) {
	$status = (string) get_user_meta( $user_id, IUC_APPROVAL_META, true );

	return $status ? $status : 'approved';
}

/**
 * Kontaktpersoner för ett företag: användarna i företaget. Blockerade tas inte
 * med. Huvudkontakten först, sedan i namnordning.
 */
function iuc_mc_get_contact_persons( $company_id ) {
	$main_id         = (int) get_post_meta( $company_id, 'iuc_main_user_id', true );
	$contact_persons = array();

	foreach ( iuc_company_users( $company_id ) as $user ) {
		$status = iuc_mc_user_status( $user->ID );

		if ( 'blocked' === $status || user_can( $user, 'manage_options' ) ) {
			continue;
		}

		$contact_persons[] = iuc_mc_to_contact_person( $user, $status, $main_id );
	}

	usort(
		$contact_persons,
		function ( $a, $b ) {
			if ( $a['is_main_contact'] !== $b['is_main_contact'] ) {
				return $a['is_main_contact'] ? -1 : 1;
			}

			return strcasecmp( $a['name'], $b['name'] );
		}
	);

	return $contact_persons;
}

function iuc_mc_to_contact_person( $user, $status, $main_id ) {
	return array(
		'id'              => (int) $user->ID,
		'name'            => $user->display_name,
		'job_title'       => (string) get_user_meta( $user->ID, 'iuc_job_title', true ),
		'email'           => $user->user_email,
		'phone'           => (string) get_user_meta( $user->ID, 'iuc_phone', true ),
		'approval_status' => 'approved' === $status ? 'approved' : 'pending',
		'is_main_contact' => (int) $user->ID === (int) $main_id,
		'company_consent' => '1' === (string) get_user_meta( $user->ID, 'iuc_company_consent', true ),
		'person_consent'  => (bool) get_user_meta( $user->ID, 'iuc_consent', true ),
	);
}

// IUC har godkänt personen och både företaget och personen har samtyckt.
function iuc_mc_is_visible_to_members( $contact_person ) {
	return 'approved' === $contact_person['approval_status']
		&& $contact_person['company_consent']
		&& $contact_person['person_consent'];
}

function iuc_mc_get_status( $contact_person ) {
	if ( 'pending' === $contact_person['approval_status'] ) {
		return array( 'label' => 'Väntar på godkännande', 'tone' => 'waiting' );
	}
	if ( $contact_person['is_main_contact'] ) {
		return array( 'label' => 'Huvudkontakt', 'tone' => 'main' );
	}
	if ( iuc_mc_is_visible_to_members( $contact_person ) ) {
		return array( 'label' => 'Visas för medlemmar', 'tone' => 'visible' );
	}
	if ( $contact_person['company_consent'] ) {
		return array( 'label' => 'Väntar på personens samtycke', 'tone' => 'waiting' );
	}
	return null;
}

function iuc_mc_initials( $name ) {
	$words    = preg_split( '/\s+/', trim( (string) $name ) );
	$initials = '';
	foreach ( array_slice( array_filter( $words ), 0, 2 ) as $word ) {
		$initials .= mb_substr( $word, 0, 1 );
	}
	return mb_strtoupper( $initials );
}

/* ------------------------------------------------------------------
 * CSS laddas bara på sidor som har shortcoden
 * ------------------------------------------------------------------ */

function iuc_mc_enqueue_styles() {
	$post = get_post();
	if ( ! $post || ! has_shortcode( $post->post_content, 'iuc_my_company' ) ) {
		return;
	}
	$path = IUC_PORTAL_FEATURES_PATH . 'assets/my-company.css';
	wp_enqueue_style(
		'iuc-my-company',
		IUC_PORTAL_FEATURES_URL . 'assets/my-company.css',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1.0.0'
	);
}
add_action( 'wp_enqueue_scripts', 'iuc_mc_enqueue_styles' );

/* ------------------------------------------------------------------
 * Shortcoden [iuc_my_company]
 * ------------------------------------------------------------------ */

function iuc_my_company_shortcode() {
	if ( ! is_user_logged_in() ) {
		return iuc_mc_render_message(
			'Logga in för att se ert företag.',
			wp_login_url( get_permalink() ),
			'Gå till inloggningen'
		);
	}

	$company = iuc_mc_find_company_for_user( get_current_user_id() );
	if ( ! $company ) {
		return iuc_co_render_create_form();
	}

	if ( 'publish' !== $company->post_status ) {
		return iuc_co_render_pending( $company );
	}

	$contact_persons   = iuc_mc_get_contact_persons( $company->ID );
	$is_member_preview = isset( $_GET['vy'] ) && 'medlem' === sanitize_key( wp_unslash( $_GET['vy'] ) );
	$page_url          = remove_query_arg( array( 'vy', 'samtycke', 'kontakt' ) );
	$consent_state     = isset( $_GET['samtycke'] ) ? sanitize_key( wp_unslash( $_GET['samtycke'] ) ) : '';

	ob_start();
	?>
	<main class="mf-page">
		<div class="mf-container">
			<header class="mf-page-header">
				<div>
					<h1 class="mf-page-title">
						<?php echo $is_member_preview ? 'Så ser andra medlemmar kortet' : 'Mitt företag'; ?>
					</h1>
					<p class="mf-page-intro">
						<?php
						echo $is_member_preview
							? 'Andra medlemmar ser företagsuppgifterna och de kontaktpersoner som har samtycke från både företaget och personen.'
							: 'Så ser ert företagskort ut, vilka som är kopplade till det och vilka behov ni har registrerat.';
						?>
					</p>
				</div>
				<?php if ( $is_member_preview ) : ?>
					<a class="mf-button-quiet" href="<?php echo esc_url( $page_url ); ?>">Tillbaka till Mitt företag</a>
				<?php else : ?>
					<a class="mf-button-quiet" href="<?php echo esc_url( add_query_arg( 'vy', 'medlem', $page_url ) ); ?>">Se hur andra medlemmar ser kortet</a>
				<?php endif; ?>
			</header>

			<?php if ( $is_member_preview ) : ?>
				<div class="mf-preview">
					<?php iuc_mc_render_company_card( $company, false ); ?>
					<?php iuc_mc_render_member_preview( array_filter( $contact_persons, 'iuc_mc_is_visible_to_members' ) ); ?>
				</div>
			<?php else : ?>
				<div class="mf-layout">
					<div class="mf-column">
						<?php iuc_mc_render_company_card( $company, true ); ?>
						<?php iuc_mc_render_contact_person_list( $contact_persons, $consent_state ); ?>
						<?php iuc_ci_render_invite_card( $company ); ?>
					</div>
					<div class="mf-column">
						<?php // Identifierade behov och Engagemang i communityt byggs separat och hamnar i den här kolumnen. ?>
						<?php iuc_mc_render_participations( iuc_signup_get_participations( $company->ID ) ); ?>					</div>
				</div>
			<?php endif; ?>
		</div>
	</main>
	<?php
	return ob_get_clean();
}
add_shortcode( 'iuc_my_company', 'iuc_my_company_shortcode' );

function iuc_mc_render_message( $text, $link_url = '', $link_text = '' ) {
	ob_start();
	?>
	<main class="mf-page">
		<div class="mf-container">
			<div class="mf-card mf-message" role="alert">
				<p><?php echo esc_html( $text ); ?></p>
				<?php if ( $link_url ) : ?>
					<a class="mf-button" href="<?php echo esc_url( $link_url ); ?>"><?php echo esc_html( $link_text ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</main>
	<?php
	return ob_get_clean();
}

function iuc_mc_render_company_card( $company, $show_edit_notice ) {
	$city        = get_post_meta( $company->ID, 'iuc_city', true );
	$industry    = get_post_meta( $company->ID, 'iuc_industry', true );
	$email       = get_post_meta( $company->ID, 'iuc_contact_email', true );
	$phone       = get_post_meta( $company->ID, 'iuc_contact_phone', true );
	$location    = implode( ' · ', array_filter( array( $city, $industry ) ) );
	$description = get_post_meta( $company->ID, 'iuc_description', true );
	$description = $description ? $description : $company->post_content;
	?>
	<section class="mf-card" aria-label="<?php echo esc_attr( $company->post_title ); ?>">
		<div class="mf-company-head">
			<span class="mf-avatar mf-avatar-large" aria-hidden="true"><?php echo esc_html( iuc_mc_initials( $company->post_title ) ); ?></span>
			<div>
				<h2 class="mf-company-name"><?php echo esc_html( $company->post_title ); ?></h2>
				<?php if ( $location ) : ?>
					<p class="mf-muted"><?php echo esc_html( $location ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $description ) : ?>
			<p class="mf-company-description"><?php echo nl2br( esc_html( wp_strip_all_tags( $description ) ) ); ?></p>
		<?php endif; ?>

		<?php if ( $email || $phone ) : ?>
			<p class="mf-company-contact">
				<?php if ( $email ) : ?>
					<a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a>
				<?php endif; ?>
				<?php if ( $phone ) : ?>
					<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<?php if ( $show_edit_notice ) : ?>
			<p class="mf-notice">Företagsuppgifter läggs in och uppdateras av IUC Syd. Hör av er om något är fel.</p>
		<?php endif; ?>
	</section>
	<?php
}

function iuc_mc_render_contact_person_list( $contact_persons, $consent_state ) {
	?>
	<section class="mf-card" aria-labelledby="mf-contacts-title">
		<h2 id="mf-contacts-title" class="mf-card-title">Kontaktpersoner</h2>
		<p class="mf-card-intro">
			Andra medlemmar ser bara huvudkontakten. Namn, roll och e-post visas först när både
			företaget och personen har gett samtycke.
		</p>

		<?php if ( 'error' === $consent_state ) : ?>
			<p class="mf-error" role="alert">Samtycket sparades inte. Ladda om sidan och försök igen.</p>
		<?php elseif ( 'saved' === $consent_state ) : ?>
			<p class="mf-saved" role="status">Samtycket är sparat.</p>
		<?php endif; ?>

		<?php if ( empty( $contact_persons ) ) : ?>
			<p class="mf-empty">Inga kontaktpersoner ännu.</p>
		<?php else : ?>
			<ul class="mf-list">
				<?php foreach ( $contact_persons as $contact_person ) : ?>
					<?php iuc_mc_render_contact_person_row( $contact_person ); ?>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}

function iuc_mc_render_contact_person_row( $contact_person ) {
	$status      = iuc_mc_get_status( $contact_person );
	$checkbox_id = 'mf-consent-' . $contact_person['id'];
	?>
	<li class="mf-row">
		<span class="mf-avatar" aria-hidden="true"><?php echo esc_html( iuc_mc_initials( $contact_person['name'] ) ); ?></span>
		<div class="mf-row-text">
			<p class="mf-row-name"><?php echo esc_html( $contact_person['name'] ); ?></p>
			<?php if ( $contact_person['job_title'] ) : ?>
				<p class="mf-row-detail"><?php echo esc_html( $contact_person['job_title'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="mf-row-actions">
			<?php if ( $status ) : ?>
				<span class="mf-badge mf-badge-<?php echo esc_attr( $status['tone'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span>
			<?php endif; ?>

			<?php if ( 'approved' === $contact_person['approval_status'] ) : ?>
				<form class="mf-consent-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="iuc_company_consent">
					<input type="hidden" name="contact_person" value="<?php echo esc_attr( $contact_person['id'] ); ?>">
					<?php wp_nonce_field( 'iuc_company_consent', 'iuc_company_consent_nonce' ); ?>
					<input type="hidden" name="company_consent" value="0">
					<label class="mf-consent" for="<?php echo esc_attr( $checkbox_id ); ?>">
						<input
							id="<?php echo esc_attr( $checkbox_id ); ?>"
							type="checkbox"
							name="company_consent"
							value="1"
							<?php checked( $contact_person['company_consent'] ); ?>
							onchange="this.form.submit()"
						>
						Samtycke
						<span class="mf-visually-hidden"> för <?php echo esc_html( $contact_person['name'] ); ?></span>
					</label>
					<noscript><button type="submit" class="mf-button-quiet">Spara</button></noscript>
				</form>
			<?php endif; ?>
		</div>
	</li>
	<?php
}

function iuc_mc_render_participations( $participations ) {
	$labels = array(
		'deltar' => 'Deltar',
		'anmald' => 'Anmäld',
	);
	?>
	<section class="mf-card" aria-labelledby="mf-participation-title">
		<h2 id="mf-participation-title" class="mf-card-title">Deltar i och anmäld till</h2>
				<?php if ( empty( $participations ) ) : ?>
			<p class="mf-empty">Inga projekt eller anmälningar ännu.</p>
		<?php else : ?>
		<ul class="mf-list mf-list-plain">
			<?php foreach ( $participations as $participation ) : ?>
				<li class="mf-row">
					<div class="mf-row-text">
						<p class="mf-row-name"><?php echo esc_html( $participation['title'] ); ?></p>
						<p class="mf-row-detail"><?php echo esc_html( $participation['detail'] ); ?></p>
					</div>
					<span class="mf-badge mf-badge-neutral"><?php echo esc_html( $labels[ $participation['status'] ] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</section>
	<?php
}

function iuc_mc_render_member_preview( $visible_contact_persons ) {
	?>
	<section class="mf-card" aria-labelledby="mf-preview-contacts-title">
		<h2 id="mf-preview-contacts-title" class="mf-card-title">Kontaktpersoner</h2>
		<?php if ( empty( $visible_contact_persons ) ) : ?>
			<p class="mf-empty">
				Inga kontaktpersoner visas för andra medlemmar ännu. Det krävs samtycke från både
				företaget och personen.
			</p>
		<?php else : ?>
			<ul class="mf-list">
				<?php foreach ( $visible_contact_persons as $contact_person ) : ?>
					<li class="mf-row">
						<span class="mf-avatar" aria-hidden="true"><?php echo esc_html( iuc_mc_initials( $contact_person['name'] ) ); ?></span>
						<div class="mf-row-text">
							<p class="mf-row-name"><?php echo esc_html( $contact_person['name'] ); ?></p>
							<?php if ( $contact_person['job_title'] ) : ?>
								<p class="mf-row-detail"><?php echo esc_html( $contact_person['job_title'] ); ?></p>
							<?php endif; ?>
							<?php if ( $contact_person['email'] ) : ?>
								<a class="mf-row-link" href="<?php echo esc_url( 'mailto:' . $contact_person['email'] ); ?>"><?php echo esc_html( $contact_person['email'] ); ?></a>
							<?php endif; ?>
						</div>
						<?php if ( $contact_person['is_main_contact'] ) : ?>
							<span class="mf-badge mf-badge-main">Huvudkontakt</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
	<?php
}


/* ------------------------------------------------------------------
 * Tar emot samtycket
 * ------------------------------------------------------------------ */

function iuc_mc_handle_company_consent() {
	$redirect_url = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$redirect_url = remove_query_arg( array( 'samtycke', 'kontakt' ), $redirect_url );

	$nonce = isset( $_POST['iuc_company_consent_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['iuc_company_consent_nonce'] ) )
		: '';

	if ( ! is_user_logged_in() || ! wp_verify_nonce( $nonce, 'iuc_company_consent' ) ) {
		wp_safe_redirect( add_query_arg( 'samtycke', 'error', $redirect_url ) );
		exit;
	}

	// Företaget slås alltid upp från den inloggade användaren, aldrig från formuläret.
	$company   = iuc_mc_find_company_for_user( get_current_user_id() );
	$person_id = isset( $_POST['contact_person'] ) ? absint( $_POST['contact_person'] ) : 0;
	$person    = $person_id ? get_userdata( $person_id ) : null;

	$belongs_to_company = $company
		&& $person
		&& (int) iuc_company_id_for_user( $person_id ) === (int) $company->ID;

	// Samtycke kan ges först när IUC Syd har godkänt personen.
	if ( ! $belongs_to_company || 'approved' !== iuc_mc_user_status( $person_id ) ) {
		wp_safe_redirect( add_query_arg( 'samtycke', 'error', $redirect_url ) );
		exit;
	}

	$company_consent = isset( $_POST['company_consent'] ) && '1' === $_POST['company_consent'] ? '1' : '0';
	update_user_meta( $person_id, 'iuc_company_consent', $company_consent );

	wp_safe_redirect( add_query_arg( 'samtycke', 'saved', $redirect_url ) );
	exit;
}
add_action( 'admin_post_iuc_company_consent', 'iuc_mc_handle_company_consent' );
