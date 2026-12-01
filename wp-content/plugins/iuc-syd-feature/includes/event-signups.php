<?php
/**
 * Anmälan till event: kopplar event (news-events.php) till företagskortet
 * (my-company.php).
 *
 * - Medlemmen anmäler sitt företag med en knapp på eventet i [iuc_news].
 * - Anmälan sparas på eventet som post meta iuc_event_signup, ett värde per
 *   företag (företagets post-ID).
 * - Mitt företag visar företagets kommande event under "Deltar i och anmäld till".
 * - IUC Syd ser vilka företag som är anmälda i admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IUC_SIGNUP_META = 'iuc_event_signup';

/* ------------------------------------------------------------------
 * Hämta data
 * ------------------------------------------------------------------ */

/**
 * Företaget för den inloggade användaren. Slås bara upp en gång per sidvisning.
 */
function iuc_signup_current_company() {
	static $company = false;

	if ( false === $company ) {
		$company = is_user_logged_in()
			? iuc_mc_find_company_for_user( get_current_user_id() )
			: null;
	}

	return $company;
}

/**
 * ID för de företag som är anmälda till ett event.
 */
function iuc_signup_company_ids( $event_id ) {
	return array_map( 'intval', get_post_meta( $event_id, IUC_SIGNUP_META, false ) );
}

function iuc_signup_is_signed_up( $event_id, $company_id ) {
	return in_array( (int) $company_id, iuc_signup_company_ids( $event_id ), true );
}

/**
 * Går det att anmäla sig? Bara publicerade event som inte har passerat.
 */
function iuc_signup_is_open( $event_id ) {
	$event = get_post( $event_id );

	if ( ! $event || 'iuc_news' !== $event->post_type || 'publish' !== $event->post_status ) {
		return false;
	}

	if ( 'event' !== get_post_meta( $event_id, IUC_NEWS_TYPE_META, true ) ) {
		return false;
	}

	$date = (string) get_post_meta( $event_id, IUC_NEWS_DATE_META, true );

	// Event utan datum visas alltid, precis som i nyhetslistan.
	return '' === $date || $date >= wp_date( 'Y-m-d\TH:i' );
}

/**
 * Kommande event som företaget är anmält till, närmast i tid först.
 * Returnerar rader för iuc_mc_render_participations() i my-company.php.
 */
function iuc_signup_get_participations( $company_id ) {
	$upcoming = iuc_news_meta_query( 'event' );

	$events = get_posts(
		array(
			'post_type'   => 'iuc_news',
			'post_status' => 'publish',
			'numberposts' => -1,
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'AND',
				array(
					'key'   => IUC_SIGNUP_META,
					'value' => (string) (int) $company_id,
				),
				$upcoming[0],
			),
		)
	);

	$participations = array();
	foreach ( $events as $event ) {
		$date  = (string) get_post_meta( $event->ID, IUC_NEWS_DATE_META, true );
		$place = (string) get_post_meta( $event->ID, IUC_NEWS_LOCATION_META, true );

		$participations[] = array(
			'title'  => get_the_title( $event ),
			'detail' => implode( ' · ', array_filter( array( $date ? iuc_news_format_date( $date ) : '', $place ) ) ),
			'status' => 'anmald',
			'date'   => $date,
		);
	}

	// Event utan datum hamnar sist.
	usort(
		$participations,
		function ( $a, $b ) {
			if ( $a['date'] === $b['date'] ) {
				return strcmp( $a['title'], $b['title'] );
			}
			if ( '' === $a['date'] ) {
				return 1;
			}
			if ( '' === $b['date'] ) {
				return -1;
			}
			return strcmp( $a['date'], $b['date'] );
		}
	);

	return $participations;
}

/* ------------------------------------------------------------------
 * Medlemsvyn: etikett, knapp och meddelande i [iuc_news]
 * ------------------------------------------------------------------ */

/**
 * Etiketten "Ni är anmälda" bredvid eventets rubrik.
 */
function iuc_signup_render_badge( $event_id ) {
	$company = iuc_signup_current_company();

	if ( $company && iuc_signup_is_signed_up( $event_id, $company->ID ) ) {
		echo '<span class="iuc-news-badge iuc-news-badge-signed">Ni är anmälda</span>';
	}
}

/**
 * Knappen för att anmäla eller avanmäla företaget.
 */
function iuc_signup_render_button( $event_id ) {
	$company = iuc_signup_current_company();

	if ( ! $company ) {
		echo '<p class="iuc-news-signup-note">Ditt konto är inte kopplat till något företag, så ni kan inte anmäla er här. Kontakta IUC Syd.</p>';
		return;
	}

	$is_signed_up = iuc_signup_is_signed_up( $event_id, $company->ID );
	?>
	<form class="iuc-news-signup" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="iuc_event_signup">
		<input type="hidden" name="event" value="<?php echo esc_attr( $event_id ); ?>">
		<input type="hidden" name="signup" value="<?php echo $is_signed_up ? '0' : '1'; ?>">
		<input type="hidden" name="iuc_event_signup_nonce" value="<?php echo esc_attr( wp_create_nonce( 'iuc_event_signup' ) ); ?>">

		<?php if ( $is_signed_up ) : ?>
			<button type="submit" class="iuc-news-button iuc-news-button-quiet">Avanmäl <?php echo esc_html( $company->post_title ); ?></button>
		<?php else : ?>
			<button type="submit" class="iuc-news-button">Anmäl <?php echo esc_html( $company->post_title ); ?></button>
		<?php endif; ?>
	</form>
	<?php
}

/**
 * Meddelandet efter en anmälan. Visas en gång och tas sedan bort.
 */
function iuc_signup_render_notice() {
	$key   = 'iuc_signup_notice_' . get_current_user_id();
	$state = get_transient( $key );

	if ( ! $state ) {
		return;
	}
	delete_transient( $key );

	$messages = array(
		'saved'   => 'Ert företag är anmält. Eventet visas nu under Mitt företag.',
		'removed' => 'Ert företag är avanmält.',
		'error'   => 'Anmälan sparades inte. Ladda om sidan och försök igen.',
	);

	if ( ! isset( $messages[ $state ] ) ) {
		return;
	}

	printf(
		'<p class="iuc-news-notice%s" role="%s">%s</p>',
		'error' === $state ? ' is-error' : '',
		'error' === $state ? 'alert' : 'status',
		esc_html( $messages[ $state ] )
	);
}

/* ------------------------------------------------------------------
 * Tar emot anmälan
 * ------------------------------------------------------------------ */

function iuc_signup_handle() {
	$redirect_url = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$redirect_url = strtok( $redirect_url, '#' ) . '#iuc-news';
	$notice_key   = 'iuc_signup_notice_' . get_current_user_id();

	$nonce = isset( $_POST['iuc_event_signup_nonce'] )
		? sanitize_text_field( wp_unslash( $_POST['iuc_event_signup_nonce'] ) )
		: '';

	// Företaget slås alltid upp från den inloggade användaren, aldrig från formuläret.
	$company  = iuc_signup_current_company();
	$event_id = isset( $_POST['event'] ) ? absint( $_POST['event'] ) : 0;

	if ( ! wp_verify_nonce( $nonce, 'iuc_event_signup' ) || ! $company || ! iuc_signup_is_open( $event_id ) ) {
		set_transient( $notice_key, 'error', MINUTE_IN_SECONDS );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	$wants_signup = isset( $_POST['signup'] ) && '1' === $_POST['signup'];
	$is_signed_up = iuc_signup_is_signed_up( $event_id, $company->ID );
	$company_id   = (string) (int) $company->ID;

	if ( $wants_signup && ! $is_signed_up ) {
		add_post_meta( $event_id, IUC_SIGNUP_META, $company_id );
	}
	if ( ! $wants_signup && $is_signed_up ) {
		delete_post_meta( $event_id, IUC_SIGNUP_META, $company_id );
	}

	set_transient( $notice_key, $wants_signup ? 'saved' : 'removed', MINUTE_IN_SECONDS );
	wp_safe_redirect( $redirect_url );
	exit;
}
add_action( 'admin_post_iuc_event_signup', 'iuc_signup_handle' );

/* ------------------------------------------------------------------
 * Admin: IUC Syd ser vilka företag som är anmälda
 * ------------------------------------------------------------------ */

function iuc_signup_add_meta_box() {
	add_meta_box( 'iuc-signups', 'Anmälda företag', 'iuc_signup_meta_box', 'iuc_news', 'side' );
}
add_action( 'add_meta_boxes', 'iuc_signup_add_meta_box' );

function iuc_signup_meta_box( $post ) {
	$names = array();
	foreach ( iuc_signup_company_ids( $post->ID ) as $company_id ) {
		$company = get_post( $company_id );
		if ( $company && IUC_MC_COMPANY === $company->post_type ) {
			$names[] = $company->post_title;
		}
	}

	if ( ! $names ) {
		echo '<p>Inga företag är anmälda ännu.</p>';
		return;
	}

	sort( $names );
	echo '<ul>';
	foreach ( $names as $name ) {
		echo '<li>' . esc_html( $name ) . '</li>';
	}
	echo '</ul>';
}

// Kolumnen "Anmälda" i listan över nyheter och event.
add_filter(
	'manage_iuc_news_posts_columns',
	function ( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'iuc_event' === $key ) {
				$new['iuc_signups'] = 'Anmälda';
			}
		}
		return $new;
	},
	20
);

add_action(
	'manage_iuc_news_posts_custom_column',
	function ( $column, $post_id ) {
		if ( 'iuc_signups' !== $column ) {
			return;
		}
		$is_event = 'event' === get_post_meta( $post_id, IUC_NEWS_TYPE_META, true );
		echo esc_html( $is_event ? (string) count( iuc_signup_company_ids( $post_id ) ) : '–' );
	},
	10,
	2
);