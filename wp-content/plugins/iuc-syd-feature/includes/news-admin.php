<?php
/**
 * News and events: list under IUC Syd in the same layout as the other pages.
 *
 * Creating and editing uses the WordPress editor for the content type
 * (news-events.php): title, text, type, date and place. This page is the
 * overview with search and filters.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IUC_NEWS_PAGE = 'iuc-syd-news';

function iuc_news_admin_menu() {
	add_submenu_page( IUC_ADMIN_PAGE, 'Nyheter & event', 'Nyheter & event', 'manage_options', IUC_NEWS_PAGE, 'iuc_news_admin_render' );
}
add_action( 'admin_menu', 'iuc_news_admin_menu', 17 );

function iuc_news_admin_url( array $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => IUC_NEWS_PAGE ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Keep "IUC Syd → Nyheter & event" highlighted while editing a post.
 */
function iuc_news_admin_parent_file( $parent_file ) {
	global $submenu_file, $typenow;

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( ( $screen && 'iuc_news' === $screen->post_type ) || 'iuc_news' === $typenow ) {
		$submenu_file = IUC_NEWS_PAGE; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		return IUC_ADMIN_PAGE;
	}

	return $parent_file;
}
add_filter( 'parent_file', 'iuc_news_admin_parent_file' );

function iuc_news_admin_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Du har inte behörighet.', '', array( 'response' => 403 ) );
	}

	$q      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$type   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
	$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$types  = iuc_news_types();

	$posts = get_posts(
		array(
			'post_type'      => 'iuc_news',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => 500,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$needle   = mb_strtolower( $q );
	$filtered = array();

	foreach ( $posts as $post ) {
		$ptype = (string) get_post_meta( $post->ID, IUC_NEWS_TYPE_META, true );
		$ptype = isset( $types[ $ptype ] ) ? $ptype : 'news';

		if ( isset( $types[ $type ] ) && $ptype !== $type ) {
			continue;
		}

		if ( 'publish' === $status && 'publish' !== $post->post_status ) {
			continue;
		}

		if ( 'draft' === $status && 'publish' === $post->post_status ) {
			continue;
		}

		$hay = mb_strtolower( $post->post_title . ' ' . wp_strip_all_tags( $post->post_content ) . ' ' . get_post_meta( $post->ID, IUC_NEWS_LOCATION_META, true ) );

		if ( '' !== $needle && false === mb_strpos( $hay, $needle ) ) {
			continue;
		}

		$filtered[] = array( $post, $ptype );
	}

	$total = count( $filtered );
	$pages = max( 1, (int) ceil( $total / IUC_LIST_PER_PAGE ) );
	$paged = min( $paged, $pages );
	$slice = array_slice( $filtered, ( $paged - 1 ) * IUC_LIST_PER_PAGE, IUC_LIST_PER_PAGE );

	$filter_args = array_filter(
		array(
			's'      => $q,
			'type'   => isset( $types[ $type ] ) ? $type : '',
			'status' => in_array( $status, array( 'publish', 'draft' ), true ) ? $status : '',
		),
		'strlen'
	);
	?>
	<div class="wrap iuc-admin">
		<header class="iuc-header iuc-header-split">
			<div>
				<h1>Nyheter &amp; event</h1>
				<p>Det du publicerar här visas för medlemmarna. Event kan medlemsföretag anmäla sig till.</p>
			</div>
			<div class="iuc-actions">
				<a class="iuc-btn iuc-btn-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=iuc_news' ) ); ?>">Ny nyhet eller event</a>
			</div>
		</header>

		<?php iuc_company_render_notice(); ?>

		<form method="get" class="iuc-card iuc-filters" role="search" aria-label="Sök och filtrera nyheter och event">
			<input type="hidden" name="page" value="<?php echo esc_attr( IUC_NEWS_PAGE ); ?>">

			<div class="iuc-field iuc-field-grow">
				<label for="iuc-n-s">Sök</label>
				<input id="iuc-n-s" type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="Rubrik, text eller plats…">
			</div>

			<div class="iuc-field">
				<label for="iuc-n-type">Typ</label>
				<select id="iuc-n-type" name="type">
					<option value="">Alla</option>
					<?php foreach ( $types as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="iuc-field">
				<label for="iuc-n-status">Status</label>
				<select id="iuc-n-status" name="status">
					<option value="">Alla</option>
					<option value="publish" <?php selected( $status, 'publish' ); ?>>Publicerade</option>
					<option value="draft" <?php selected( $status, 'draft' ); ?>>Utkast</option>
				</select>
			</div>

			<div class="iuc-actions iuc-filter-actions">
				<button type="submit" class="iuc-btn iuc-btn-primary">Filtrera</button>
				<?php if ( $filter_args ) : ?>
					<a class="iuc-btn iuc-btn-ghost" href="<?php echo esc_url( iuc_news_admin_url() ); ?>">Rensa</a>
				<?php endif; ?>
			</div>
		</form>

		<p class="iuc-count" role="status"><?php echo esc_html( 1 === $total ? '1 post' : $total . ' poster' ); ?></p>

		<?php if ( ! $slice ) : ?>
			<div class="iuc-card iuc-empty-card">
				<strong>Inga nyheter eller event</strong>
				<span>Skapa den första med knappen "Ny nyhet eller event".</span>
			</div>
		<?php else : ?>
			<div class="iuc-list iuc-news-list" role="list">
				<div class="iuc-list-head" aria-hidden="true">
					<span>Rubrik</span><span>Typ</span><span>Datum och plats</span><span>Anmälda</span><span>Status</span>
				</div>
				<?php
				foreach ( $slice as $row ) :
					list( $post, $ptype ) = $row;
					$date  = (string) get_post_meta( $post->ID, IUC_NEWS_DATE_META, true );
					$place = (string) get_post_meta( $post->ID, IUC_NEWS_LOCATION_META, true );
					$live  = 'publish' === $post->post_status;
					?>
					<a class="iuc-list-item" role="listitem" href="<?php echo esc_url( get_edit_post_link( $post->ID, 'raw' ) ); ?>">
						<span class="iuc-list-name">
							<span class="iuc-avatar" aria-hidden="true"><?php echo esc_html( 'event' === $ptype ? 'E' : 'N' ); ?></span>
							<span><strong><?php echo esc_html( $post->post_title ?: '(utan rubrik)' ); ?></strong></span>
						</span>
						<span data-label="Typ"><?php echo esc_html( $types[ $ptype ] ); ?></span>
						<span data-label="Datum och plats">
							<?php
							$line = implode( ' · ', array_filter( array( $date ? date_i18n( 'j M Y, H:i', strtotime( $date ) ) : '', $place ) ) );
							echo esc_html( $line ? $line : '–' );
							?>
						</span>
						<span data-label="Anmälda">
							<?php echo esc_html( 'event' === $ptype && function_exists( 'iuc_signup_company_ids' ) ? (string) count( iuc_signup_company_ids( $post->ID ) ) : '–' ); ?>
						</span>
						<span data-label="Status"><span class="iuc-badge <?php echo $live ? '' : 'iuc-badge-amber'; ?>"><?php echo esc_html( $live ? 'Publicerad' : 'Utkast' ); ?></span></span>
					</a>
				<?php endforeach; ?>
			</div>

			<?php if ( $pages > 1 ) : ?>
				<nav class="iuc-pager" aria-label="Sidor">
					<?php for ( $i = 1; $i <= $pages; $i++ ) : ?>
						<a class="iuc-btn <?php echo $i === $paged ? 'iuc-btn-primary' : 'iuc-btn-ghost'; ?>" href="<?php echo esc_url( iuc_news_admin_url( array_merge( $filter_args, array( 'paged' => $i ) ) ) ); ?>" <?php echo $i === $paged ? 'aria-current="page"' : ''; ?>><?php echo esc_html( (string) $i ); ?></a>
					<?php endfor; ?>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}
