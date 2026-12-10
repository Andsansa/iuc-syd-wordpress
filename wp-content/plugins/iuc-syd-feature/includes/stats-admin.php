<?php
/**
 * Statistics page in the IUC Syd admin.
 *
 * Reads companies, users and event sign-ups and draws four charts. Chart.js is
 * bundled in assets/vendor, so the page works without internet access.
 *
 * @package IUC_Syd_Features
 */

defined( 'ABSPATH' ) || exit;

const IUC_STATS_PAGE      = 'iuc-syd-stats';
const IUC_APPROVED_AT_META = 'iuc_approved_at';

/* ------------------------------------------------------------------
 * Approval date
 * ------------------------------------------------------------------ */

/**
 * Remembers when a company was approved, so the waiting time can be shown.
 */
function iuc_stats_save_approval( $new_status, $old_status, $post ) {
	if ( 'iuc_company' === $post->post_type && 'publish' === $new_status && 'publish' !== $old_status ) {
		update_post_meta( $post->ID, IUC_APPROVED_AT_META, time() );
	}
}
add_action( 'transition_post_status', 'iuc_stats_save_approval', 10, 3 );

/* ------------------------------------------------------------------
 * Data
 * ------------------------------------------------------------------ */

function iuc_stats_post_time( $post ) {
	$gmt = (string) $post->post_date_gmt;

	return ( '' === $gmt || 0 === strpos( $gmt, '0000' ) )
		? (int) strtotime( $post->post_date )
		: (int) strtotime( $gmt . ' UTC' );
}

/**
 * Counts values, keeps the largest ones and folds the rest into "Övriga".
 *
 * @param string[] $values Raw values, one per company.
 * @param int      $keep   Number of groups to keep.
 * @return array{l: string[], v: int[]}
 */
function iuc_stats_group( array $values, $keep ) {
	$counts = array();

	foreach ( $values as $value ) {
		$value            = '' === trim( (string) $value ) ? 'Okänd' : trim( (string) $value );
		$counts[ $value ] = ( $counts[ $value ] ?? 0 ) + 1;
	}

	arsort( $counts );

	$labels = array();
	$values = array();
	$rest   = 0;
	$i      = 0;

	foreach ( $counts as $label => $count ) {
		if ( $i < $keep ) {
			$labels[] = (string) $label;
			$values[] = $count;
		} else {
			$rest += $count;
		}
		++$i;
	}

	if ( $rest ) {
		$labels[] = 'Övriga';
		$values[] = $rest;
	}

	return array(
		'l' => $labels,
		'v' => $values,
	);
}

function iuc_stats_collect() {
	static $cache = null;

	if ( null !== $cache ) {
		return $cache;
	}

	$now      = time();
	$pending  = array();
	$waits    = array();
	$by       = array(
		'bransch' => array(),
		'kommun'  => array(),
	);
	$status   = array(
		'publish' => 0,
		'pending' => 0,
		'trash'   => 0,
	);
	$last_30  = 0;

	$companies = get_posts(
		array(
			'post_type'      => 'iuc_company',
			'post_status'    => array( 'publish', 'pending', 'trash' ),
			'posts_per_page' => -1,
			'no_found_rows'  => true,
		)
	);

	foreach ( $companies as $company ) {
		$created = iuc_stats_post_time( $company );

		if ( isset( $status[ $company->post_status ] ) ) {
			++$status[ $company->post_status ];
		}

		if ( 'trash' === $company->post_status ) {
			continue;
		}

		$by['bransch'][] = get_post_meta( $company->ID, 'iuc_industry', true );
		$by['kommun'][]  = get_post_meta( $company->ID, 'iuc_kommun', true );

		if ( 'pending' === $company->post_status ) {
			$pending[] = array(
				'id'   => (int) $company->ID,
				'url'  => iuc_company_card_url( $company->ID ),
				'name' => $company->post_title,
				'days' => max( 0, (int) floor( ( $now - $created ) / DAY_IN_SECONDS ) ),
			);
			continue;
		}

		$approved = (int) get_post_meta( $company->ID, IUC_APPROVED_AT_META, true );

		if ( $approved ) {
			$waits[] = max( 0, $approved - $created ) / DAY_IN_SECONDS;

			if ( $approved >= $now - 30 * DAY_IN_SECONDS ) {
				++$last_30;
			}
		}
	}

	usort(
		$pending,
		static function ( $a, $b ) {
			return $b['days'] <=> $a['days'];
		}
	);

	$groups = array(
		'bransch' => iuc_stats_group( $by['bransch'], 6 ),
		'kommun'  => iuc_stats_group( $by['kommun'], 6 ),
		'status'  => array(
			'l' => array(),
			'v' => array(),
		),
	);

	foreach ( array(
		'publish' => 'Godkända',
		'pending' => 'Väntar',
		'trash'   => 'Avvisade',
	) as $key => $label ) {
		if ( $status[ $key ] ) {
			$groups['status']['l'][] = $label;
			$groups['status']['v'][] = $status[ $key ];
		}
	}

	// New users per week, oldest first. Index 0 of $weeks is the latest week.
	$weeks = array_fill( 0, 12, 0 );
	$users = get_users(
		array(
			'role__not_in' => array( 'administrator' ),
			'fields'       => array( 'user_registered' ),
		)
	);

	foreach ( $users as $user ) {
		$age = (int) floor( ( $now - (int) strtotime( $user->user_registered . ' UTC' ) ) / WEEK_IN_SECONDS );

		if ( $age >= 0 && $age < 12 ) {
			++$weeks[ $age ];
		}
	}

	$week_labels = array();

	for ( $i = 11; $i >= 0; $i-- ) {
		$week_labels[] = 'v. ' . wp_date( 'W', $now - $i * WEEK_IN_SECONDS );
	}

	// Sign-ups per event.
	$events = array();
	$posts  = get_posts(
		array(
			'post_type'      => 'iuc_news',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'meta_key'       => IUC_NEWS_TYPE_META,
			'meta_value'     => 'event',
		)
	);

	foreach ( $posts as $post ) {
		$events[] = array(
			'l' => mb_strimwidth( $post->post_title, 0, 30, '…' ),
			'v' => count( get_post_meta( $post->ID, IUC_SIGNUP_META, false ) ),
		);
	}

	usort(
		$events,
		static function ( $a, $b ) {
			return $b['v'] <=> $a['v'];
		}
	);

	$events = array_slice( $events, 0, 6 );

	$cache = array(
		'kpi'     => array(
			'pending'  => count( $pending ),
			'average'  => $waits ? round( array_sum( $waits ) / count( $waits ), 1 ) : null,
			'longest'  => $pending ? $pending[0]['days'] : null,
			'approved' => $status['publish'],
			'last30'   => $last_30,
		),
		'groups'  => $groups,
		'waiting' => array_slice( $pending, 0, 8 ),
		'weeks'   => array(
			'l' => $week_labels,
			'v' => array_reverse( $weeks ),
		),
		'events'  => array(
			'l' => wp_list_pluck( $events, 'l' ),
			'v' => wp_list_pluck( $events, 'v' ),
		),
	);

	return $cache;
}

function iuc_stats_days( $days ) {
	if ( null === $days ) {
		return '–';
	}

	$text = rtrim( rtrim( number_format( (float) $days, 1, ',', '' ), '0' ), ',' );

	return $text . ( 1.0 === (float) $days ? ' dag' : ' dagar' );
}

/* ------------------------------------------------------------------
 * Page
 * ------------------------------------------------------------------ */

function iuc_stats_menu() {
	add_submenu_page(
		IUC_ADMIN_PAGE,
		'Statistik',
		'Statistik',
		'manage_options',
		IUC_STATS_PAGE,
		'iuc_stats_render'
	);
}
add_action( 'admin_menu', 'iuc_stats_menu', 30 );

function iuc_stats_assets() {
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( IUC_STATS_PAGE !== $page ) {
		return;
	}

	$assets = array(
		'chart' => 'assets/vendor/chart.umd.js',
		'js'    => 'assets/stats.js',
		'css'   => 'assets/admin-stats.css',
	);

	$version = static function ( $file ) {
		$path = IUC_PORTAL_FEATURES_PATH . $file;

		return file_exists( $path ) ? (string) filemtime( $path ) : '1.0.0';
	};

	wp_enqueue_style( 'iuc-syd-stats', IUC_PORTAL_FEATURES_URL . $assets['css'], array(), $version( $assets['css'] ) );
	wp_enqueue_script( 'iuc-syd-chartjs', IUC_PORTAL_FEATURES_URL . $assets['chart'], array(), '4.4.1', true );
	wp_enqueue_script( 'iuc-syd-stats', IUC_PORTAL_FEATURES_URL . $assets['js'], array( 'iuc-syd-chartjs' ), $version( $assets['js'] ), true );
	$data          = iuc_stats_collect();
	$data['links'] = array( 'list' => iuc_company_list_url() );
	wp_add_inline_script( 'iuc-syd-stats', 'window.iucStats = ' . wp_json_encode( $data ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'iuc_stats_assets' );

/**
 * Download the statistics as a JSON file.
 */
function iuc_stats_download_json() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Du har inte behörighet.', '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'iuc_stats_json', 'iuc_stats_nonce' );

	$payload = array(
		'genererad' => gmdate( 'c' ),
		'webbplats' => home_url(),
		'statistik' => iuc_stats_collect(),
	);

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="iuc-syd-statistik-' . gmdate( 'Y-m-d' ) . '.json"' );
	echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'admin_post_iuc_stats_json', 'iuc_stats_download_json' );

/**
 * "Uppdatera": reload the test data from data/mock-data.json when it exists
 * (test environments only), then go back to the statistics page.
 */
function iuc_stats_refresh() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Du har inte behörighet.', '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'iuc_stats_refresh', 'iuc_stats_nonce' );

	$notice = 'refreshed';
	if ( function_exists( 'iuc_mock_available' ) && iuc_mock_available() && function_exists( 'iuc_mock_seed' ) ) {
		$notice = iuc_mock_seed() ? 'refreshed_json' : 'refresh_failed';
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'        => IUC_STATS_PAGE,
				'iuc_refresh' => $notice,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_iuc_stats_refresh', 'iuc_stats_refresh' );

function iuc_stats_render_tools() {
	$has_mock = function_exists( 'iuc_mock_available' ) && iuc_mock_available();
	?>
	<div class="iuc-stats-tools">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="iuc_stats_refresh">
			<?php wp_nonce_field( 'iuc_stats_refresh', 'iuc_stats_nonce' ); ?>
			<button type="submit" class="iuc-btn iuc-btn-primary"><?php echo $has_mock ? 'Uppdatera från JSON' : 'Uppdatera'; ?></button>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="iuc_stats_json">
			<?php wp_nonce_field( 'iuc_stats_json', 'iuc_stats_nonce' ); ?>
			<button type="submit" class="iuc-btn iuc-btn-ghost">Hämta JSON</button>
		</form>
	</div>
	<?php
}

function iuc_stats_render_notice() {
	$key = isset( $_GET['iuc_refresh'] ) ? sanitize_key( wp_unslash( $_GET['iuc_refresh'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$map = array(
		'refreshed'      => array( 'updated', 'Statistiken är uppdaterad.' ),
		'refreshed_json' => array( 'updated', 'Testdatan lästes in på nytt från data/mock-data.json och statistiken är uppdaterad.' ),
		'refresh_failed' => array( 'error', 'Det gick inte att läsa in testdatan.' ),
	);
	if ( ! isset( $map[ $key ] ) ) {
		return;
	}
	printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', $map[ $key ][0] === 'error' ? 'error' : 'success', esc_html( $map[ $key ][1] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
}

function iuc_stats_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$kpi_all = iuc_stats_collect();
	$kpi     = $kpi_all['kpi'];
	$first = ! empty( $kpi_all['waiting'][0]['url'] ) ? $kpi_all['waiting'][0]['url'] : '';
	$cards = array(
		array( 'Väntar på godkännande', (string) $kpi['pending'], '', iuc_company_list_url( array( 'status' => 'pending' ) ) ),
		array( 'Medelväntetid', iuc_stats_days( $kpi['average'] ), '', iuc_company_list_url( array( 'status' => 'pending' ) ) ),
		array( 'Längst väntande', iuc_stats_days( $kpi['longest'] ), ( $kpi['longest'] ?? 0 ) >= 5 ? 'iuc-stat-warn' : '', $first ),
		array( 'Godkända företag', (string) $kpi['approved'], '', iuc_company_list_url( array( 'status' => 'publish' ) ) ),
		array( 'Godkända senaste 30 dagarna', (string) $kpi['last30'], '', iuc_company_list_url( array( 'status' => 'publish' ) ) ),
	);
	?>
	<div class="wrap iuc-admin iuc-stats-page">
		<header class="iuc-header">
			<h1>Statistik</h1>
			<p>Överblick över medlemsnätverket och väntetider</p>
			<?php iuc_stats_render_tools(); ?>
		</header>

		<?php iuc_stats_render_notice(); ?>

		<div class="iuc-stats">
			<?php foreach ( $cards as $card ) : ?>
				<?php $tag = $card[3] ? 'a' : 'div'; ?>
				<<?php echo $tag; ?> class="iuc-card iuc-stat <?php echo $card[3] ? 'iuc-stat-link' : ''; ?>"<?php echo $card[3] ? ' href="' . esc_url( $card[3] ) . '"' : ''; ?>>
					<span class="iuc-stat-label"><?php echo esc_html( $card[0] ); ?></span>
					<span class="iuc-stat-value <?php echo esc_attr( $card[2] ); ?>"><?php echo esc_html( $card[1] ); ?></span>
				</<?php echo $tag; ?>>
			<?php endforeach; ?>
		</div>

		<div class="iuc-grid">
			<section class="iuc-card" aria-labelledby="iuc-stats-pie-title">
				<div class="iuc-card-head">
					<h2 id="iuc-stats-pie-title">Företag fördelade på</h2>
					<span>Antal företag i medlemsnätverket</span>
				</div>
				<div class="iuc-stats-toggle" id="iuc-stats-pie-toggle" role="group" aria-label="Välj fördelning">
					<button type="button" class="iuc-btn iuc-btn-ghost is-on" data-key="bransch" aria-pressed="true">Bransch</button>
					<button type="button" class="iuc-btn iuc-btn-ghost" data-key="kommun" aria-pressed="false">Kommun</button>
					<button type="button" class="iuc-btn iuc-btn-ghost" data-key="status" aria-pressed="false">Status</button>
				</div>
				<div class="iuc-stats-canvas iuc-stats-canvas-pie"><canvas id="iuc-stats-pie" role="img" aria-label="Cirkeldiagram över antal företag"></canvas></div>
				<ul class="iuc-stats-legend" id="iuc-stats-pie-legend"></ul>
			</section>

			<section class="iuc-card" aria-labelledby="iuc-stats-wait-title">
				<div class="iuc-card-head">
					<h2 id="iuc-stats-wait-title">Väntetid på godkännande</h2>
					<span>Dagar sedan förfrågan skickades, företag som väntar nu</span>
				</div>
				<p class="iuc-empty" id="iuc-stats-wait-empty" hidden>Inga företag väntar på godkännande.</p>
				<div class="iuc-stats-canvas iuc-stats-canvas-bar" id="iuc-stats-wait-wrap"><canvas id="iuc-stats-wait" role="img" aria-label="Stapeldiagram över väntetid per företag"></canvas></div>
				<ul class="iuc-stats-legend">
					<li><i style="background:#0b6e63"></i>1–2 dagar</li>
					<li><i style="background:#c98a1b"></i>3–4 dagar</li>
					<li><i style="background:#9b2c22"></i>5 dagar eller mer</li>
				</ul>
			</section>

			<section class="iuc-card" aria-labelledby="iuc-stats-users-title">
				<div class="iuc-card-head">
					<h2 id="iuc-stats-users-title">Nya användare</h2>
					<span>Registreringar per vecka</span>
				</div>
				<div class="iuc-stats-toggle" id="iuc-stats-weeks-toggle" role="group" aria-label="Välj period">
					<button type="button" class="iuc-btn iuc-btn-ghost is-on" data-weeks="8" aria-pressed="true">8 veckor</button>
					<button type="button" class="iuc-btn iuc-btn-ghost" data-weeks="12" aria-pressed="false">12 veckor</button>
				</div>
				<div class="iuc-stats-canvas"><canvas id="iuc-stats-users" role="img" aria-label="Linjediagram över nya användare per vecka"></canvas></div>
			</section>

			<section class="iuc-card" aria-labelledby="iuc-stats-events-title">
				<div class="iuc-card-head">
					<h2 id="iuc-stats-events-title">Anmälningar till event</h2>
					<span>Antal anmälda företag per event</span>
				</div>
				<p class="iuc-empty" id="iuc-stats-events-empty" hidden>Inga event har anmälningar än.</p>
				<div class="iuc-stats-canvas" id="iuc-stats-events-wrap"><canvas id="iuc-stats-events" role="img" aria-label="Stapeldiagram över anmälningar per event"></canvas></div>
			</section>
		</div>
	</div>
	<?php
}
