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
 * ÄNDRAT (NYTT): redigera företagsuppgifter
 * ------------------------------------------------------------------ */

/**
 * ÄNDRAT (NYTT): Bara huvudkontakten i ett godkänt företag får redigera.
 */
function iuc_mc_can_edit( $company, $user_id ) {
	return $company
		&& 'publish' === $company->post_status
		&& (int) get_post_meta( $company->ID, 'iuc_main_user_id', true ) === (int) $user_id;
}

/**
 * ÄNDRAT (NYTT): Fälten som huvudkontakten får ändra. Organisationsnummer,
 * antal anställda och intern anteckning hanteras bara av IUC Syd.
 */
function iuc_mc_edit_fields() {
	$all    = function_exists( 'iuc_company_fields' ) ? iuc_company_fields() : array();
	$keys   = array( 'iuc_kommun', 'iuc_contact_email', 'iuc_contact_phone', 'iuc_address', 'iuc_postcode', 'iuc_city', 'iuc_website', 'iuc_industry', 'iuc_description' );
	$fields = array();

	foreach ( $keys as $key ) {
		if ( isset( $all[ $key ] ) ) {
			$fields[ $key ] = $all[ $key ];
		}
	}

	if ( isset( $fields['iuc_contact_email'] ) ) {
		$fields['iuc_contact_email']['label'] = 'E-post (visas på företagskortet)';
	}

	if ( isset( $fields['iuc_contact_phone'] ) ) {
		$fields['iuc_contact_phone']['label'] = 'Telefon (visas på företagskortet)';
	}

	return $fields;
}

/**
 * ÄNDRAT (NYTT): Engångsmeddelande efter att uppgifterna sparats.
 */
function iuc_mc_set_flash( $state ) {
	set_transient( 'iuc_mc_flash_' . get_current_user_id(), $state, MINUTE_IN_SECONDS );
}

function iuc_mc_render_flash() {
	$key   = 'iuc_mc_flash_' . get_current_user_id();
	$state = get_transient( $key );

	if ( ! $state ) {
		return;
	}

	delete_transient( $key );

	$saved  = array( 'saved' => 'Företagsuppgifterna är sparade.' );
	$errors = array(
		'error'     => 'Det gick inte att spara. Ladda om sidan och försök igen.',
		'no_name'   => 'Företagsnamn saknas.',
		'duplicate' => 'Ett företag med samma namn finns redan.',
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

/**
 * ÄNDRAT (NYTT): Formuläret för att redigera företagsuppgifter.
 */
function iuc_mc_render_edit_form( $company, $page_url ) {
	// Det som skrevs förra gången, om sparandet inte gick igenom.
	$transient = 'iuc_mc_edit_form_' . get_current_user_id();
	$saved     = get_transient( $transient );
	$saved     = is_array( $saved ) ? $saved : array();
	delete_transient( $transient );

	$name = isset( $saved['name'] ) ? $saved['name'] : $company->post_title;

	ob_start();
	?>
	<main class="mf-page alignwide">
		<div class="mf-container">
			<header class="mf-page-header">
				<div>
					<h1 class="mf-page-title">Redigera företagsuppgifter</h1>
					<p class="mf-page-intro">Uppgifterna visas på ert företagskort för andra medlemmar. Organisationsnummer och antal anställda hanteras av IUC Syd.</p>
				</div>
				<a class="mf-button-quiet" href="<?php echo esc_url( $page_url ); ?>">Avbryt</a>
			</header>

			<section class="mf-card mf-form-card" aria-labelledby="mf-edit-title">
				<h2 id="mf-edit-title" class="mf-card-title">Företagsuppgifter</h2>

				<?php iuc_mc_render_flash(); ?>

				<form class="mf-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="iuc_mc_edit">
					<?php wp_nonce_field( 'iuc_mc_edit', 'iuc_mc_edit_nonce' ); ?>

					<div class="mf-form-grid">
						<?php
						iuc_co_render_field(
							'company_name',
							array( 'label' => 'Företagsnamn', 'type' => 'text', 'placeholder' => 'Företaget AB' ),
							$name,
							true
						);

						foreach ( iuc_mc_edit_fields() as $key => $field ) {
							$value = isset( $saved[ $key ] ) ? $saved[ $key ] : (string) get_post_meta( $company->ID, $key, true );
							iuc_co_render_field( $key, $field, $value );
						}
						?>
					</div>

					<div class="mf-form-actions">
						<button type="submit" class="mf-button">Spara</button>
						<a class="mf-button-quiet" href="<?php echo esc_url( $page_url ); ?>">Avbryt</a>
					</div>
				</form>
			</section>
		</div>
	</main>
	<?php
	return ob_get_clean();
}

/**
 * ÄNDRAT (NYTT): Tar emot formuläret.
 */
function iuc_mc_handle_edit() {
	$base     = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$base     = remove_query_arg( array( 'vy', 'samtycke', 'kontakt' ), $base );
	$edit_url = add_query_arg( 'vy', 'redigera', $base );

	$nonce = isset( $_POST['iuc_mc_edit_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['iuc_mc_edit_nonce'] ) )
		: '';

	if ( ! is_user_logged_in() || ! wp_verify_nonce( $nonce, 'iuc_mc_edit' ) ) {
		iuc_mc_set_flash( 'error' );
		wp_safe_redirect( $base );
		exit;
	}

	// Företaget slås alltid upp från den inloggade användaren, aldrig från formuläret.
	$company = iuc_mc_find_company_for_user( get_current_user_id() );

	if ( ! iuc_mc_can_edit( $company, get_current_user_id() ) ) {
		iuc_mc_set_flash( 'error' );
		wp_safe_redirect( $base );
		exit;
	}

	$post   = wp_unslash( $_POST );
	$fields = iuc_mc_edit_fields();
	$name   = isset( $post['company_name'] ) ? sanitize_text_field( (string) $post['company_name'] ) : '';
	$values = array();

	foreach ( $fields as $key => $field ) {
		$values[ $key ] = iuc_company_sanitize_field( $field['type'], isset( $post[ $key ] ) ? (string) $post[ $key ] : '' );
	}

	$error = '';

	if ( '' === $name ) {
		$error = 'no_name';
	} elseif ( function_exists( 'iuc_company_find_duplicate' ) && iuc_company_find_duplicate( $name, '', $company->ID ) ) {
		$error = 'duplicate';
	}

	if ( $error ) {
		$values['name'] = $name;
		set_transient( 'iuc_mc_edit_form_' . get_current_user_id(), $values, 5 * MINUTE_IN_SECONDS );
		iuc_mc_set_flash( $error );
		wp_safe_redirect( $edit_url );
		exit;
	}

	foreach ( $values as $key => $value ) {
		if ( '' === $value ) {
			delete_post_meta( $company->ID, $key );
		} else {
			update_post_meta( $company->ID, $key, $value );
		}
	}

	// Namnbyte: iuc_company_sync_rename (company-link.php) uppdaterar användare och förfrågningar.
	if ( $name !== $company->post_title ) {
		wp_update_post(
			wp_slash(
				array(
					'ID'         => $company->ID,
					'post_title' => $name,
				)
			)
		);
	}

	iuc_mc_set_flash( 'saved' );
	wp_safe_redirect( $base );
	exit;
}
add_action( 'admin_post_iuc_mc_edit', 'iuc_mc_handle_edit' );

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

	// ÄNDRAT (NYTT): redigeringsvyn, bara för huvudkontakten.
	if ( isset( $_GET['vy'] ) && 'redigera' === sanitize_key( wp_unslash( $_GET['vy'] ) ) && iuc_mc_can_edit( $company, get_current_user_id() ) ) {
		return iuc_mc_render_edit_form( $company, $page_url );
	}

	ob_start();
	?>
	<?php /* ÄNDRAT: alignwide så att sidan tar hela bredden, som Nyheter & event. */ ?>
	<main class="mf-page alignwide">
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

			<?php iuc_mc_render_flash(); /* ÄNDRAT: meddelande efter sparat. */ ?>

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
			<?php /* ÄNDRAT: huvudkontakten får en redigera-knapp, övriga får en förklaring. */ ?>
			<?php if ( iuc_mc_can_edit( $company, get_current_user_id() ) ) : ?>
				<p class="mf-company-actions">
					<a class="mf-button-quiet" href="<?php echo esc_url( add_query_arg( 'vy', 'redigera', remove_query_arg( array( 'vy', 'samtycke', 'kontakt' ) ) ) ); ?>">Redigera företagsuppgifter</a>
				</p>
				<p class="mf-notice">Organisationsnummer och antal anställda hanteras av IUC Syd. Hör av er om något är fel.</p>
			<?php else : ?>
				<p class="mf-notice">Företagsuppgifter uppdateras av huvudkontakten eller IUC Syd. Hör av er om något är fel.</p>
			<?php endif; ?>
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

/* ------------------------------------------------------------------
 * ÄNDRAT (NYTT): länk till eventkortet från "Deltar i och anmäld till"
 * ------------------------------------------------------------------ */

/**
 * ÄNDRAT (NYTT): Länk till ett event, från vilken sida som helst.
 * Hittar sidan som innehåller [iuc_news] och bygger ?nyhet=ID#iuc-news.
 */
if ( ! function_exists( 'iuc_news_event_url' ) ) {
	function iuc_news_event_url( $post_id ) {
		$page_id = (int) get_option( 'iuc_news_page_id' );

		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
			global $wpdb;
			$page_id = (int) $wpdb->get_var(
				"SELECT ID FROM {$wpdb->posts}
				 WHERE post_type = 'page' AND post_status = 'publish'
				 AND post_content LIKE '%[iuc_news%'
				 ORDER BY ID ASC LIMIT 1"
			);
			update_option( 'iuc_news_page_id', $page_id, false );
		}

		if ( ! $page_id ) {
			return '';
		}

		return add_query_arg( 'nyhet', (int) $post_id, get_permalink( $page_id ) ) . '#iuc-news';
	}
}

/**
 * ÄNDRAT (NYTT): Event-ID för en anmälan. Använder ID från anmälan om det
 * finns, annars matchas eventet på titel.
 */
if ( ! function_exists( 'iuc_news_event_id_from_participation' ) ) {
	function iuc_news_event_id_from_participation( $participation ) {
		foreach ( array( 'event_id', 'post_id', 'id' ) as $key ) {
			if ( ! empty( $participation[ $key ] ) && 'iuc_news' === get_post_type( (int) $participation[ $key ] ) ) {
				return (int) $participation[ $key ];
			}
		}

		$title = isset( $participation['title'] ) ? trim( (string) $participation['title'] ) : '';

		if ( '' === $title ) {
			return 0;
		}

		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				 WHERE post_type = 'iuc_news' AND post_status = 'publish' AND post_title = %s
				 ORDER BY ID DESC LIMIT 1",
				$title
			)
		);
	}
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
						<?php
						// ÄNDRAT (NYTT): hitta eventet och bygg länken till eventkortet.
						$event_id  = iuc_news_event_id_from_participation( $participation );
						$event_url = $event_id ? iuc_news_event_url( $event_id ) : '';
						?>
						<p class="mf-row-name">
							<?php if ( $event_url ) : ?>
								<a class="mf-row-link" href="<?php echo esc_url( $event_url ); ?>"><?php echo esc_html( $participation['title'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $participation['title'] ); ?>
							<?php endif; ?>
						</p>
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