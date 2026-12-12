<?php
/**
 * News and events published by IUC Syd administrators.
 *
 * - Admin: a content type ("Nyheter & event") where administrators create,
 *   edit and delete news and events.
 * - Members: the shortcode [iuc_news] shows them to logged-in users.
 *
 * Usage: [iuc_news]  [iuc_news type="event" limit="5"]  (limit = items per page)
 *
 * The list shows cards with the title and a short text (the excerpt). Clicking
 * a card opens the same page with ?nyhet=ID, which shows the full text.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IUC_NEWS_TYPE_META     = 'iuc_news_type';      // news | event
const IUC_NEWS_DATE_META     = 'iuc_event_date';     // Y-m-d\TH:i (site time)
const IUC_NEWS_LOCATION_META = 'iuc_event_location';

/**
 * The kinds of posts an administrator can publish.
 */
function iuc_news_types() {
	return array(
		'news'  => 'Nyhet',
		'event' => 'Event',
	);
}

/* ---------------------------------------------------------------------
 * Content type (admin side)
 * ------------------------------------------------------------------ */

function iuc_register_news() {
	$caps = array(
		'edit_post',
		'read_post',
		'delete_post',
		'edit_posts',
		'edit_others_posts',
		'delete_posts',
		'publish_posts',
		'read_private_posts',
		'delete_private_posts',
		'delete_published_posts',
		'edit_private_posts',
		'edit_published_posts',
	);

	register_post_type(
		'iuc_news',
		array(
			'labels'              => array(
				'name'          => 'Nyheter & event',
				'singular_name' => 'Nyhet eller event',
				'menu_name'     => 'Nyheter & event',
				'all_items'     => 'Alla nyheter & event',
				'add_new'       => 'Ny nyhet eller event',
				'add_new_item'  => 'Lägg till nyhet eller event',
				'edit_item'     => 'Redigera',
				'not_found'     => 'Inga nyheter eller event ännu.',
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => false, // Listas under IUC Syd, se news-admin.php
			'show_in_nav_menus'   => false,
			'supports'            => array( 'title', 'editor' ),
			'map_meta_cap'        => false,
			'capabilities'        => array_fill_keys( $caps, 'manage_options' ),
		)
	);
}
add_action( 'init', 'iuc_register_news' );

/* ---------------------------------------------------------------------
 * Meta box: type, date and place
 * ------------------------------------------------------------------ */

function iuc_news_add_meta_box() {
	add_meta_box(
		'iuc-news-details',
		'Typ och eventinformation',
		'iuc_news_render_meta_box',
		'iuc_news',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'iuc_news_add_meta_box' );

/* ---------------------------------------------------------------------
 * Short text: shown in the card. The editor below holds the full text,
 * which is shown when the member opens the card.
 * ------------------------------------------------------------------ */

function iuc_news_render_excerpt_field( $post ) {
	if ( 'iuc_news' !== $post->post_type ) {
		return;
	}

	wp_nonce_field( 'iuc_news_excerpt', 'iuc_news_excerpt_nonce' );
	?>
	<div id="iuc-news-excerpt-wrap" style="margin:16px 0 4px;">
		<label for="iuc-news-excerpt" style="display:block;margin-bottom:4px;font-weight:600;">Kort text (visas i kortet)</label>
		<textarea id="iuc-news-excerpt" name="iuc_news_excerpt" rows="3" maxlength="300" style="width:100%;"><?php echo esc_textarea( $post->post_excerpt ); ?></textarea>
		<p class="description">En eller två meningar som visas i kortet i listan. Hela texten skriver du i fältet nedan – den visas när medlemmen öppnar kortet.</p>
	</div>
	<?php
}
add_action( 'edit_form_after_title', 'iuc_news_render_excerpt_field' );

function iuc_news_save_excerpt( $data, $postarr ) {
	if ( 'iuc_news' !== $data['post_type'] || ! isset( $_POST['iuc_news_excerpt_nonce'], $_POST['iuc_news_excerpt'] ) ) {
		return $data;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return $data;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['iuc_news_excerpt_nonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'iuc_news_excerpt' ) || ! current_user_can( 'manage_options' ) ) {
		return $data;
	}

	$data['post_excerpt'] = sanitize_textarea_field( wp_unslash( $_POST['iuc_news_excerpt'] ) );

	return $data;
}
add_filter( 'wp_insert_post_data', 'iuc_news_save_excerpt', 10, 2 );

function iuc_news_render_meta_box( $post ) {
	$types = iuc_news_types();
	$type  = get_post_meta( $post->ID, IUC_NEWS_TYPE_META, true );
	$date  = get_post_meta( $post->ID, IUC_NEWS_DATE_META, true );
	$place = get_post_meta( $post->ID, IUC_NEWS_LOCATION_META, true );

	if ( ! isset( $types[ $type ] ) ) {
		$type = 'news';
	}

	wp_nonce_field( 'iuc_news_save', 'iuc_news_nonce' );
	?>
	<p>
		<label for="iuc-news-type"><strong>Typ</strong></label><br>
		<select id="iuc-news-type" name="iuc_news_type">
			<?php foreach ( $types as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</p>

	<div id="iuc-news-event-fields">
		<p>
			<label for="iuc-news-date"><strong>Datum och tid</strong></label><br>
			<input id="iuc-news-date" name="iuc_event_date" type="datetime-local" value="<?php echo esc_attr( $date ); ?>">
		</p>
		<p>
			<label for="iuc-news-place"><strong>Plats</strong></label><br>
			<input id="iuc-news-place" name="iuc_event_location" type="text" class="regular-text" maxlength="200" value="<?php echo esc_attr( $place ); ?>">
		</p>
		<p class="description">Event utan datum visas alltid. Event med datum döljs när tiden har passerat.</p>
	</div>

	<script>
		( function () {
			var select = document.getElementById( 'iuc-news-type' );
			var box    = document.getElementById( 'iuc-news-event-fields' );

			function toggle() {
				box.style.display = 'event' === select.value ? '' : 'none';
			}

			select.addEventListener( 'change', toggle );
			toggle();
		}() );
	</script>
	<?php
}

function iuc_news_save_meta( $post_id ) {
	if ( ! isset( $_POST['iuc_news_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['iuc_news_nonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'iuc_news_save' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$type = isset( $_POST['iuc_news_type'] )
		? sanitize_key( wp_unslash( $_POST['iuc_news_type'] ) )
		: 'news';

	if ( ! isset( iuc_news_types()[ $type ] ) ) {
		$type = 'news';
	}

	update_post_meta( $post_id, IUC_NEWS_TYPE_META, $type );

	if ( 'event' !== $type ) {
		delete_post_meta( $post_id, IUC_NEWS_DATE_META );
		delete_post_meta( $post_id, IUC_NEWS_LOCATION_META );
		return;
	}

	$date = isset( $_POST['iuc_event_date'] )
		? sanitize_text_field( wp_unslash( $_POST['iuc_event_date'] ) )
		: '';

	if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $date ) ) {
		update_post_meta( $post_id, IUC_NEWS_DATE_META, $date );
	} else {
		delete_post_meta( $post_id, IUC_NEWS_DATE_META );
	}

	$place = isset( $_POST['iuc_event_location'] )
		? sanitize_text_field( wp_unslash( $_POST['iuc_event_location'] ) )
		: '';

	update_post_meta( $post_id, IUC_NEWS_LOCATION_META, $place );
}
add_action( 'save_post_iuc_news', 'iuc_news_save_meta' );

/* ---------------------------------------------------------------------
 * Admin list columns
 * ------------------------------------------------------------------ */

function iuc_news_columns( $columns ) {
	$new = array();

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;

		if ( 'title' === $key ) {
			$new['iuc_type']  = 'Typ';
			$new['iuc_event'] = 'Eventdatum';
		}
	}

	return $new;
}
add_filter( 'manage_iuc_news_posts_columns', 'iuc_news_columns' );

function iuc_news_column_content( $column, $post_id ) {
	if ( 'iuc_type' === $column ) {
		$types = iuc_news_types();
		$type  = get_post_meta( $post_id, IUC_NEWS_TYPE_META, true );

		echo esc_html( isset( $types[ $type ] ) ? $types[ $type ] : '–' );
	}

	if ( 'iuc_event' === $column ) {
		$date = get_post_meta( $post_id, IUC_NEWS_DATE_META, true );

		echo esc_html( $date ? iuc_news_format_date( $date ) : '–' );
	}
}
add_action( 'manage_iuc_news_posts_custom_column', 'iuc_news_column_content', 10, 2 );

/* ---------------------------------------------------------------------
 * Member view
 * ------------------------------------------------------------------ */

/**
 * Format a stored event date (site time) for display.
 */
function iuc_news_format_date( $value ) {
	$timestamp = strtotime( $value );

	return $timestamp ? date_i18n( 'j F Y, H:i', $timestamp ) : '';
}

/**
 * Day and short month of a stored event date, for the date box.
 */
function iuc_news_date_parts( $value ) {
	$timestamp = strtotime( $value );

	if ( ! $timestamp ) {
		return null;
	}

	return array(
		'day'   => date_i18n( 'j', $timestamp ),
		'month' => date_i18n( 'M', $timestamp ),
	);
}

/**
 * Meta query for the chosen filter: all, news or event.
 */
function iuc_news_meta_query( $filter ) {
	$now = wp_date( 'Y-m-d\TH:i' );

	$news = array(
		'key'   => IUC_NEWS_TYPE_META,
		'value' => 'news',
	);

	$events = array(
		'relation' => 'AND',
		array(
			'key'   => IUC_NEWS_TYPE_META,
			'value' => 'event',
		),
		array(
			'relation' => 'OR',
			array(
				'key'     => IUC_NEWS_DATE_META,
				'value'   => $now,
				'compare' => '>=',
				'type'    => 'CHAR',
			),
			array(
				'key'     => IUC_NEWS_DATE_META,
				'compare' => 'NOT EXISTS',
			),
		),
	);

	if ( 'news' === $filter ) {
		return array( $news );
	}

	if ( 'event' === $filter ) {
		return array( $events );
	}

	return array(
		'relation' => 'OR',
		$news,
		$events,
	);
}

/**
 * Short text for the card: the excerpt, or the start of the full text when
 * no short text has been written.
 */
function iuc_news_card_text( $post ) {
	$text = trim( (string) $post->post_excerpt );

	if ( '' === $text ) {
		$text = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 30 );
	}

	return $text;
}

/**
 * Address of the detail view of one item on the current page.
 */
function iuc_news_detail_url( $post_id ) {
	return add_query_arg( 'nyhet', (int) $post_id, remove_query_arg( 'nyhet' ) ) . '#iuc-news';
}

/**
 * One card. In the list it shows the short text and the whole card is a link;
 * in the detail view it shows the full text.
 */
function iuc_news_render_card( $item, $detail = false ) {
	$types = iuc_news_types();
	$type  = get_post_meta( $item->ID, IUC_NEWS_TYPE_META, true );
	$type  = isset( $types[ $type ] ) ? $type : 'news';
	$date  = get_post_meta( $item->ID, IUC_NEWS_DATE_META, true );
	$place = get_post_meta( $item->ID, IUC_NEWS_LOCATION_META, true );
	$parts = ( 'event' === $type && $date ) ? iuc_news_date_parts( $date ) : null;
	$title = get_the_title( $item );
	?>
	<article class="iuc-news-card iuc-news-<?php echo esc_attr( $type ); ?><?php echo $detail ? ' is-detail' : ''; ?>">
		<?php if ( $detail ) : ?>
			<div class="iuc-news-plate">
		<?php endif; ?>

		<header>
			<?php if ( $parts ) : ?>
				<div class="iuc-news-datebox" aria-hidden="true">
					<span class="iuc-news-day"><?php echo esc_html( $parts['day'] ); ?></span>
					<span class="iuc-news-month"><?php echo esc_html( $parts['month'] ); ?></span>
				</div>
			<?php endif; ?>

			<div class="iuc-news-head">
				<span class="iuc-news-badge"><?php echo esc_html( $types[ $type ] ); ?></span>
				<?php if ( 'event' === $type ) : ?>
					<?php iuc_signup_render_badge( $item->ID ); ?>
				<?php endif; ?>

				<h2>
					<?php if ( $detail ) : ?>
						<?php echo esc_html( $title ); ?>
					<?php else : ?>
						<a class="iuc-news-card-link" href="<?php echo esc_url( iuc_news_detail_url( $item->ID ) ); ?>"><?php echo esc_html( $title ); ?><span class="iuc-news-arrow" aria-hidden="true"> &rarr;</span></a>
					<?php endif; ?>
				</h2>

				<p class="iuc-news-meta">
					<?php if ( 'event' === $type && $date ) : ?>
						<span class="iuc-news-date"><?php echo esc_html( iuc_news_format_date( $date ) ); ?></span>
					<?php else : ?>
						<span class="iuc-news-published">Publicerad <?php echo esc_html( get_the_date( 'j F Y', $item ) ); ?></span>
					<?php endif; ?>

					<?php if ( 'event' === $type && $place ) : ?>
						<span class="iuc-news-place"><?php echo esc_html( $place ); ?></span>
					<?php endif; ?>
				</p>
			</div>
		</header>

		<?php if ( $detail ) : ?>
			<?php if ( 'event' === $type && iuc_signup_is_open( $item->ID ) ) : ?>
				<?php iuc_signup_render_button( $item->ID ); ?>
			<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="iuc-news-body">
			<?php if ( $detail ) : ?>
				<?php if ( '' !== trim( (string) $item->post_excerpt ) ) : ?>
					<p class="iuc-news-ingress"><?php echo esc_html( $item->post_excerpt ); ?></p>
				<?php endif; ?>
				<?php echo wp_kses_post( apply_filters( 'the_content', $item->post_content ) ); ?>
			<?php else : ?>
				<p><?php echo esc_html( iuc_news_card_text( $item ) ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( ! $detail && 'event' === $type ) : ?>
			<?php iuc_signup_render_button( $item->ID ); ?>
		<?php endif; ?>
	</article>
	<?php
}

/* ---------------------------------------------------------------------
 * ÄNDRAT (NYTT): meddelande efter anmälan eller avanmälan
 * ------------------------------------------------------------------ */

/**
 * ÄNDRAT (NYTT): Länk till sidan Mitt företag (sidan med [iuc_my_company]).
 */
function iuc_news_my_company_url() {
	$page_id = (int) get_option( 'iuc_my_company_page_id' );

	if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
		global $wpdb;
		$page_id = (int) $wpdb->get_var(
			"SELECT ID FROM {$wpdb->posts}
			 WHERE post_type = 'page' AND post_status = 'publish'
			 AND post_content LIKE '%[iuc_my_company%'
			 ORDER BY ID ASC LIMIT 1"
		);
		update_option( 'iuc_my_company_page_id', $page_id, false );
	}

	return $page_id ? get_permalink( $page_id ) . '#mf-participation-title' : '';
}

/**
 * ÄNDRAT (NYTT): Skriver ut meddelandet efter en anmälan. Texten kommer från
 * iuc_signup_render_notice() som förut, men visas som ett meddelande som
 * försvinner av sig självt (ingen bekräftelse behövs). Utan
 * JavaScript syns meddelandet som vanlig text i sidan, precis som tidigare.
 */
function iuc_news_render_signup_notice() {
	ob_start();
	iuc_signup_render_notice();
	$html = trim( ob_get_clean() );

	if ( '' === $html ) {
		return;
	}

	$is_error = false !== stripos( $html, 'role="alert"' ) || false !== stripos( $html, 'error' );

	// Skriptet laddas bara när det finns ett meddelande att visa.
	wp_register_script( 'iuc-syd-news-popup', false, array(), '1.0.0', true );
	wp_enqueue_script( 'iuc-syd-news-popup' );
	wp_add_inline_script(
		'iuc-syd-news-popup',
		<<<'JS'
(function () {
  var wrap = document.querySelector("[data-iuc-popup]");
  if (!wrap) return;

  var isError = wrap.getAttribute("data-iuc-popup") === "error";
  var message = (wrap.textContent || "").replace(/\s+/g, " ").trim();
  var url = wrap.getAttribute("data-company-url") || "";
  if (!message) return;

  // Rubrik: avanmälan, anmälan eller fel.
  var title;
  if (isError) {
    title = "Något gick fel";
  } else if (/avanm|avbok|avregistr/i.test(message)) {
    title = "Du har avanmält dig";
  } else {
    title = "Du är anmäld";
  }

  var toast = document.createElement("div");
  toast.className = "iuc-news-toast" + (isError ? " is-error" : "");
  toast.setAttribute("role", isError ? "alert" : "status");

  var body = document.createElement("div");
  body.className = "iuc-news-toast__body";

  var strong = document.createElement("strong");
  strong.textContent = title;
  body.appendChild(strong);

  // Visa meddelandets egen text om den säger något mer än rubriken.
  var norm = function (t) { return t.toLowerCase().replace(/[^a-zåäö0-9 ]/g, "").trim(); };
  if (norm(message) !== norm(title)) {
    var detail = document.createElement("span");
    detail.textContent = message;
    body.appendChild(detail);
  }

  if (!isError && url && title === "Du är anmäld") {
    var link = document.createElement("a");
    link.href = url;
    link.textContent = "Se mina anmälningar";
    body.appendChild(link);
  }

  var close = document.createElement("button");
  close.type = "button";
  close.className = "iuc-news-toast__close";
  close.setAttribute("aria-label", "Stäng meddelandet");
  close.textContent = "×";

  toast.appendChild(body);
  toast.appendChild(close);
  document.body.appendChild(toast);

  // Meddelandet visas här i stället för i sidan.
  wrap.hidden = true;

  var timer;
  function hide() {
    clearTimeout(timer);
    toast.classList.add("is-leaving");
    setTimeout(function () { toast.remove(); }, 250);
  }

  close.addEventListener("click", hide);
  toast.addEventListener("mouseenter", function () { clearTimeout(timer); });
  toast.addEventListener("mouseleave", function () { timer = setTimeout(hide, 3000); });

  // Försvinner av sig själv.
  timer = setTimeout(hide, isError ? 9000 : 6000);
})();
JS
	);
	?>
	<div
		class="iuc-news-signup-notice"
		data-iuc-popup="<?php echo $is_error ? 'error' : 'ok'; ?>"
		data-company-url="<?php echo esc_url( iuc_news_my_company_url() ); ?>"
	>
		<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- redan escaped av iuc_signup_render_notice(). ?>
	</div>
	<?php
}

/**
 * Display news and events a few at a time, with paging and a filter.
 *
 * Usage: [iuc_news]  [iuc_news type="event" limit="5"]
 * "limit" is the number of items per page (default 3).
 */
function iuc_news_shortcode( $atts ) {
	if ( ! is_user_logged_in() ) {
		return sprintf(
			'<p><a href="%s">%s</a></p>',
			esc_url( home_url( '/' ) ),
			esc_html__( 'Logga in för att läsa nyheter och event.', 'iuc-portal' )
		);
	}

	$atts = shortcode_atts(
		array(
			'type'  => 'all',
			'limit' => 3,
		),
		$atts,
		'iuc_news'
	);

	$allowed  = array( 'all', 'news', 'event' );
	$filter   = sanitize_key( $atts['type'] );
	$filter   = in_array( $filter, $allowed, true ) ? $filter : 'all';
	$per_page = max( 1, min( 12, absint( $atts['limit'] ) ) );

	// Members can switch between all / news / events when the page shows all.
	$show_tabs = 'all' === $filter;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filter and paging.
	if ( $show_tabs && isset( $_GET['visa'] ) ) {
		$chosen = sanitize_key( wp_unslash( $_GET['visa'] ) );

		if ( in_array( $chosen, $allowed, true ) ) {
			$filter = $chosen;
		}
	}

	$requested_page = isset( $_GET['sida'] ) ? absint( $_GET['sida'] ) : 1;

	// Free-text search in title and text (?sok=...).
	$search = isset( $_GET['sok'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['sok'] ) ) ) : '';
	$search = mb_substr( $search, 0, 100 );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$path = IUC_PORTAL_FEATURES_PATH . 'assets/news.css';

	wp_enqueue_style(
		'iuc-syd-news',
		IUC_PORTAL_FEATURES_URL . 'assets/news.css',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1.0.0'
	);

	// Loads more items automatically when the member scrolls.
	$js_path = IUC_PORTAL_FEATURES_PATH . 'assets/news-scroll.js';

	wp_enqueue_script(
		'iuc-syd-news-scroll',
		IUC_PORTAL_FEATURES_URL . 'assets/news-scroll.js',
		array(),
		file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0',
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// All matching IDs (capped), so that ordering and paging stay correct.
	$ids = get_posts(
		array(
			'post_type'      => 'iuc_news',
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			's'              => $search,
			'no_found_rows'  => true,
			'meta_query'     => iuc_news_meta_query( $filter ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	);

	// Events are easier to read soonest-first.
	if ( 'event' === $filter ) {
		usort(
			$ids,
			static function ( $a, $b ) {
				$da = get_post_meta( $a, IUC_NEWS_DATE_META, true );
				$db = get_post_meta( $b, IUC_NEWS_DATE_META, true );

				if ( $da === $db ) {
					return 0;
				}

				if ( '' === $da ) {
					return 1;
				}

				if ( '' === $db ) {
					return -1;
				}

				return strcmp( $da, $db );
			}
		);
	}

	$total   = count( $ids );
	$pages   = max( 1, (int) ceil( $total / $per_page ) );
	$current = max( 1, min( $pages, $requested_page ) );
	$offset  = ( $current - 1 ) * $per_page;
	$items   = array_filter( array_map( 'get_post', array_slice( $ids, $offset, $per_page ) ) );

	$page_url = static function ( $page ) {
		$url = remove_query_arg( 'sida' );

		if ( $page > 1 ) {
			$url = add_query_arg( 'sida', $page, $url );
		}

		return $url . '#iuc-news';
	};

	$tabs = array(
		'all'   => 'Alla',
		'news'  => 'Nyheter',
		'event' => 'Event',
	);

	// Detail view: ?nyhet=ID shows one item with its full text.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only.
	$detail_id   = isset( $_GET['nyhet'] ) ? absint( $_GET['nyhet'] ) : 0;
	$detail_post = $detail_id ? get_post( $detail_id ) : null;

	if ( ! $detail_post || 'iuc_news' !== $detail_post->post_type || 'publish' !== $detail_post->post_status ) {
		$detail_post = null;
	}

	ob_start();
	?>

	<section id="iuc-news" class="iuc-news alignwide" aria-label="Nyheter och event">
		<?php iuc_news_render_signup_notice(); /* ÄNDRAT: meddelandet visas som ett kort meddelande. */ ?>

		<?php if ( $detail_post ) : ?>
			<p class="iuc-news-back">
				<a href="<?php echo esc_url( remove_query_arg( 'nyhet' ) . '#iuc-news' ); ?>">&larr; Tillbaka till nyheter och event</a>
			</p>
			<?php iuc_news_render_card( $detail_post, true ); ?>
		<?php else : ?>
			<p class="iuc-news-lead">
				Nyheter och kommande event
			</p>

			<form class="iuc-news-search" role="search" method="get">
				<?php
				// Keep other query arguments (such as the filter), but start from page 1.
				// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only.
				foreach ( $_GET as $key => $value ) {
					if ( in_array( $key, array( 'sok', 'sida', 'nyhet' ), true ) || ! is_scalar( $value ) ) {
						continue;
					}

					printf(
						'<input type="hidden" name="%s" value="%s">',
						esc_attr( sanitize_key( $key ) ),
						esc_attr( sanitize_text_field( wp_unslash( (string) $value ) ) )
					);
				}
				// phpcs:enable WordPress.Security.NonceVerification.Recommended
				?>
				<label class="iuc-news-sr" for="iuc-news-search-input">Sök bland nyheter och event</label>
				<input
					id="iuc-news-search-input"
					class="iuc-news-search-input"
					type="search"
					name="sok"
					value="<?php echo esc_attr( $search ); ?>"
					placeholder="Sök bland nyheter och event"
					maxlength="100"
				>
				<button type="submit" class="iuc-news-page-link iuc-news-search-btn">Sök</button>
			</form>

			<?php if ( $show_tabs ) : ?>
				<nav class="iuc-news-tabs" aria-label="Filtrera">
					<?php foreach ( $tabs as $key => $label ) : ?>
						<?php
						$tab_url = 'all' === $key
							? remove_query_arg( array( 'visa', 'sida' ) )
							: add_query_arg( 'visa', $key, remove_query_arg( 'sida' ) );
						?>
						<a
							href="<?php echo esc_url( $tab_url . '#iuc-news' ); ?>"
							<?php echo $key === $filter ? 'aria-current="true" class="is-active"' : ''; ?>
						>
							<?php echo esc_html( $label ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>

			<?php if ( '' !== $search ) : ?>
				<p class="iuc-news-result" role="status">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: number of hits, 2: search term */
							_n( '%1$d träff för ”%2$s”', '%1$d träffar för ”%2$s”', $total, 'iuc-portal' ),
							$total,
							$search
						)
					);
					?>
					<a href="<?php echo esc_url( remove_query_arg( array( 'sok', 'sida' ) ) . '#iuc-news' ); ?>">Rensa sökning</a>
				</p>
			<?php endif; ?>

			<?php if ( ! $items ) : ?>
				<p class="iuc-news-empty">
					<?php echo '' !== $search ? 'Inga träffar. Prova ett annat sökord eller byt flik.' : 'Inga nyheter eller event just nu.'; ?>
				</p>
			<?php else : ?>
				<div class="iuc-news-list" aria-live="polite">
					<?php foreach ( $items as $item ) : ?>
						<?php iuc_news_render_card( $item ); ?>
					<?php endforeach; ?>
				</div>

				<?php if ( $pages > 1 ) : ?>
					<nav class="iuc-news-pagination" aria-label="Bläddra bland inlägg">
						<?php if ( $current > 1 ) : ?>
							<a class="iuc-news-page-link" rel="prev" href="<?php echo esc_url( $page_url( $current - 1 ) ); ?>">&larr; Föregående</a>
						<?php else : ?>
							<span class="iuc-news-page-link is-disabled" aria-disabled="true">&larr; Föregående</span>
						<?php endif; ?>

						<span class="iuc-news-page-status">
							Sida <?php echo esc_html( (string) $current ); ?> av <?php echo esc_html( (string) $pages ); ?>
						</span>

						<?php if ( $current < $pages ) : ?>
							<a class="iuc-news-page-link" rel="next" href="<?php echo esc_url( $page_url( $current + 1 ) ); ?>">Nästa &rarr;</a>
						<?php else : ?>
							<span class="iuc-news-page-link is-disabled" aria-disabled="true">Nästa &rarr;</span>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>
	</section>

	<?php
	return ob_get_clean();
}
add_shortcode( 'iuc_news', 'iuc_news_shortcode' );