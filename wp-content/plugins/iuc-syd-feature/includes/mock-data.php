<?php
/**
 * Test data for the IUC Syd admin page.
 *
 * Loads data/mock-data.json (companies, users, comments) into WordPress and
 * removes it again. Only available outside production (Local reports "local").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const IUC_MOCK_META = 'iuc_mock';

function iuc_mock_available() {
	return 'production' !== wp_get_environment_type();
}

function iuc_mock_load() {
	$path = IUC_PORTAL_FEATURES_PATH . 'data/mock-data.json';

	if ( ! file_exists( $path ) ) {
		return null;
	}

	$data = json_decode( (string) file_get_contents( $path ), true );

	return is_array( $data ) ? $data : null;
}

function iuc_mock_company_id_by_key( $key ) {
	$posts = get_posts(
		array(
			'post_type'      => 'iuc_company',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => 'iuc_mock_key',
			'meta_value'     => $key,
		)
	);

	return $posts ? (int) $posts[0] : 0;
}

/**
 * Remove leftovers from older versions of the test data, so that running the
 * seed always ends with exactly what the JSON file describes: no duplicate
 * companies, no old test users and no old comments or requests.
 *
 * Only test data is touched: companies whose title or key is in the file,
 * and users with an address ending in ".example" (a reserved test domain).
 */
function iuc_mock_cleanup_stale( array $data ) {
	require_once ABSPATH . 'wp-admin/includes/user.php';

	$logins = array();
	foreach ( $data['users'] as $user ) {
		$logins[] = $user['login'];
	}

	// 0. The same login can exist twice (WordPress does not enforce unique
	//    logins in the database). Keep the oldest row, remove the others.
	global $wpdb;
	if ( $logins ) {
		$placeholders = implode( ',', array_fill( 0, count( $logins ), '%s' ) );
		$rows         = $wpdb->get_results(
			$wpdb->prepare( "SELECT ID, user_login FROM {$wpdb->users} WHERE user_login IN ($placeholders) ORDER BY ID ASC", $logins ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		$kept = array();
		foreach ( (array) $rows as $row ) {
			if ( isset( $kept[ $row->user_login ] ) ) {
				wp_delete_user( (int) $row->ID );
			} else {
				$kept[ $row->user_login ] = (int) $row->ID;
			}
		}
	}

	// 1. Test users that are not in the file (older logins, duplicates).
	$stale_users = array();
	foreach ( get_users( array( 'search' => '*.example', 'search_columns' => array( 'user_email' ), 'fields' => 'all' ) ) as $user ) {
		if ( ! in_array( $user->user_login, $logins, true ) && ! user_can( $user, 'manage_options' ) ) {
			$stale_users[] = (int) $user->ID;
		}
	}

	// 2. Their comments and requests go first, so nothing is left without an owner.
	$stale_comments = get_comments(
		array(
			'status' => 'all',
			'fields' => 'ids',
			'search' => '.example',
		)
	);
	foreach ( get_comments( array( 'status' => 'all', 'meta_key' => IUC_MOCK_META, 'fields' => 'ids' ) ) as $comment_id ) {
		$stale_comments[] = (int) $comment_id;
	}
	foreach ( array_unique( $stale_comments ) as $comment_id ) {
		$email = (string) get_comment_author_email( $comment_id );
		if ( '' === $email || '.example' === substr( $email, -8 ) || get_comment_meta( $comment_id, IUC_MOCK_META, true ) ) {
			wp_delete_comment( (int) $comment_id, true );
		}
	}

	if ( $stale_users ) {
		foreach ( get_posts(
			array(
				'post_type'      => 'iuc_private_request',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'author__in'     => $stale_users,
			)
		) as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		foreach ( $stale_users as $user_id ) {
			wp_delete_user( $user_id );
		}
	}

	// 3. Duplicate companies: keep one per key / title, remove the rest.
	$by_key = array();
	foreach ( $data['companies'] as $company ) {
		$by_key[ $company['key'] ] = $company['name'];
	}

	$companies = get_posts(
		array(
			'post_type'      => 'iuc_company',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => 'ID',
			'order'          => 'ASC',
		)
	);

	$seen = array();
	foreach ( $companies as $post ) {
		$key = (string) get_post_meta( $post->ID, 'iuc_mock_key', true );

		if ( '' === $key ) {
			$found = array_search( $post->post_title, $by_key, true );
			$key   = false === $found ? '' : (string) $found;
		}

		if ( '' === $key ) {
			// Not part of the test data. A company flagged as test data that the
			// file no longer contains is removed; everything else stays.
			if ( get_post_meta( $post->ID, IUC_MOCK_META, true ) ) {
				wp_delete_post( $post->ID, true );
			}
			continue;
		}

		if ( ! isset( $by_key[ $key ] ) ) {
			wp_delete_post( $post->ID, true );
			continue;
		}

		if ( isset( $seen[ $key ] ) ) {
			wp_delete_post( $post->ID, true );
			continue;
		}

		$seen[ $key ] = $post->ID;
		update_post_meta( $post->ID, 'iuc_mock_key', $key );
		update_post_meta( $post->ID, IUC_MOCK_META, 1 );
	}
}

/**
 * Create or update companies, users and comments from the JSON file.
 *
 * Running it again refreshes details and brings back anything that was
 * deleted, but keeps the approval status you have changed while testing.
 * Comments, requests, news and event sign-ups are recreated every time.
 */
function iuc_mock_seed() {
	$data = iuc_mock_load();

	if ( ! $data ) {
		return false;
	}

	iuc_mock_cleanup_stale( $data );

	$company_ids = array();

	foreach ( $data['companies'] as $company ) {
		$post_id = iuc_mock_company_id_by_key( $company['key'] );

		if ( ! $post_id ) {
			$created = gmdate(
				'Y-m-d H:i:s',
				time() - ( isset( $company['created_days_ago'] ) ? (int) $company['created_days_ago'] : 30 ) * DAY_IN_SECONDS
			);

			$post_id = wp_insert_post(
				array(
					'post_type'     => 'iuc_company',
					'post_status'   => $company['status'],
					'post_title'    => $company['name'],
					'post_date'     => get_date_from_gmt( $created ),
					'post_date_gmt' => $created,
				)
			);

			if ( ! $post_id || is_wp_error( $post_id ) ) {
				continue;
			}

			update_post_meta( $post_id, 'iuc_mock_key', $company['key'] );
			update_post_meta( $post_id, IUC_MOCK_META, 1 );
		}

		$company_ids[ $company['key'] ] = (int) $post_id;

		// Companies made by an older seed have no GMT date (0000-00-00).
		$existing_post = get_post( $post_id );
		if ( $existing_post && 0 === strpos( (string) $existing_post->post_date_gmt, '0000' ) ) {
			$created = gmdate(
				'Y-m-d H:i:s',
				time() - ( isset( $company['created_days_ago'] ) ? (int) $company['created_days_ago'] : 30 ) * DAY_IN_SECONDS
			);
			global $wpdb;
			$wpdb->update(
				$wpdb->posts,
				array(
					'post_date'     => get_date_from_gmt( $created ),
					'post_date_gmt' => $created,
				),
				array( 'ID' => $post_id )
			);
			clean_post_cache( $post_id );
		}

		// Dates for the statistics: when it was created, and when it was approved.
		if ( isset( $company['created_days_ago'] ) ) {
			$created = time() - (int) $company['created_days_ago'] * DAY_IN_SECONDS;

			global $wpdb;
			$wpdb->update(
				$wpdb->posts,
				array(
					'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $created ) ),
					'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $created ),
				),
				array( 'ID' => $post_id )
			);
			clean_post_cache( $post_id );

			if ( 'publish' === $company['status'] && isset( $company['approved_after_days'] ) ) {
				update_post_meta( $post_id, IUC_APPROVED_AT_META, $created + (int) $company['approved_after_days'] * DAY_IN_SECONDS );
			} else {
				delete_post_meta( $post_id, IUC_APPROVED_AT_META );
			}
		}

		$meta = array(
			'iuc_org_nr'      => $company['org_nr'],
			'iuc_kommun'      => $company['kommun'],
			'iuc_city'        => $company['city'],
			'iuc_industry'    => $company['industry'],
			'iuc_address'     => $company['address'],
			'iuc_postcode'    => $company['postcode'],
			'iuc_contact_phone' => $company['phone'],
			'iuc_website'     => $company['website'],
			'iuc_employees'   => (string) $company['employees'],
			'iuc_description' => $company['description'],
			'iuc_notes'       => $company['notes'],
		);

		foreach ( $meta as $key => $value ) {
			if ( '' === (string) $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}

		update_post_meta( $post_id, 'iuc_needs', $company['needs'] );
		update_post_meta( $post_id, 'iuc_participation', $company['participation'] );
	}

	$user_ids = array();

	foreach ( $data['users'] as $user ) {
		$company_id = isset( $company_ids[ $user['company'] ] ) ? $company_ids[ $user['company'] ] : 0;
		$existing   = get_user_by( 'login', $user['login'] );

		if ( $existing ) {
			$user_id = (int) $existing->ID;
		} else {
			$user_id = wp_insert_user(
				array(
					'user_login'      => $user['login'],
					'user_pass'       => $data['password'],
					'user_email'      => $user['email'],
					'display_name'    => $user['name'],
					'first_name'      => strtok( $user['name'], ' ' ),
					'role'            => 'subscriber',
					'user_registered' => gmdate(
						'Y-m-d H:i:s',
						time() - (int) $user['registered_days_ago'] * DAY_IN_SECONDS
					),
				)
			);

			if ( is_wp_error( $user_id ) ) {
				continue;
			}

			// Only on creation: the user_register hook has already set a default,
			// and later runs must not undo approvals made while testing.
			update_user_meta( $user_id, IUC_APPROVAL_META, $user['status'] );
			update_user_meta( $user_id, IUC_MOCK_META, 1 );
		}

		$user_ids[ $user['login'] ] = (int) $user_id;

		// Older seeds saved only the first name as display name.
		if ( $existing && get_userdata( $user_id )->display_name !== $user['name'] ) {
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $user['name'],
					'first_name'   => strtok( $user['name'], ' ' ),
					'last_name'    => trim( strstr( $user['name'], ' ' ) ),
				)
			);
		}

		update_user_meta( $user_id, 'iuc_company_id', $company_id );
		update_user_meta( $user_id, 'iuc_company', $company_id ? get_the_title( $company_id ) : '' );
		update_user_meta( $user_id, 'iuc_job_title', $user['title'] );
		update_user_meta( $user_id, 'iuc_consent', ! empty( $user['consent'] ) ? 1 : 0 );
		update_user_meta( $user_id, 'iuc_phone', $user['phone'] );
		update_user_meta( $user_id, 'iuc_company_consent', ! empty( $user['company_consent'] ) ? '1' : '0' );
	}

	// Main contact: link the user and copy name, e-mail and phone to the company.
	foreach ( $data['companies'] as $company ) {
		if ( empty( $company_ids[ $company['key'] ] ) || empty( $user_ids[ $company['main'] ] ) ) {
			continue;
		}

		$post_id = $company_ids[ $company['key'] ];
		$main    = get_userdata( $user_ids[ $company['main'] ] );

		update_post_meta( $post_id, 'iuc_main_user_id', (int) $main->ID );
		update_post_meta( $post_id, 'iuc_contact_name', $main->display_name );
		update_post_meta( $post_id, 'iuc_contact_email', $main->user_email );
	}

	// Pending invitations to companies (made by a company's main contact in Mitt företag).
	foreach ( isset( $data['invites'] ) ? $data['invites'] : array() as $invite ) {
		$uid = isset( $user_ids[ $invite['user'] ] ) ? $user_ids[ $invite['user'] ] : 0;
		$cid = isset( $company_ids[ $invite['company'] ] ) ? $company_ids[ $invite['company'] ] : 0;

		if ( $uid && $cid && ! get_user_meta( $uid, 'iuc_company_id', true ) && ! in_array( $cid, array_map( 'intval', get_user_meta( $uid, 'iuc_company_invite', false ) ), true ) ) {
			add_user_meta( $uid, 'iuc_company_invite', $cid );
		}
	}

	iuc_mock_seed_comments( $data['comments'], $user_ids );
	iuc_mock_seed_requests( isset( $data['requests'] ) ? $data['requests'] : array(), $user_ids );
	iuc_mock_seed_news( isset( $data['news'] ) ? $data['news'] : array(), $company_ids );
	iuc_mock_seed_pages();

	return true;
}

function iuc_mock_seed_comments( array $items, array $user_ids ) {
	foreach ( get_comments( array( 'meta_key' => IUC_MOCK_META, 'status' => 'all', 'fields' => 'ids' ) ) as $comment_id ) {
		wp_delete_comment( $comment_id, true );
	}

	// Comments need a post to hang on.
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	if ( $posts ) {
		$post_id = (int) $posts[0];
	} else {
		$post_id = (int) wp_insert_post(
			array(
				'post_title'   => 'Community: testinlägg',
				'post_content' => 'Testinlägg för moderering.',
				'post_status'  => 'publish',
			)
		);
		update_post_meta( $post_id, IUC_MOCK_META, 1 );
	}

	if ( ! $post_id ) {
		return;
	}

	foreach ( $items as $item ) {
		$author_id = isset( $user_ids[ $item['author'] ] ) ? $user_ids[ $item['author'] ] : 0;
		$author    = $author_id ? get_userdata( $author_id ) : false;

		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'      => $post_id,
				'comment_content'      => $item['text'],
				'user_id'              => $author_id,
				'comment_author'       => $author ? $author->display_name : $item['author'],
				'comment_author_email' => $author ? $author->user_email : '',
				'comment_approved'     => in_array( $item['status'], array( 'reported', 'published' ), true ) ? 1 : 0,
			)
		);

		if ( ! $comment_id ) {
			continue;
		}

		update_comment_meta( $comment_id, IUC_MOCK_META, 1 );

		if ( 'reported' === $item['status'] ) {
			update_comment_meta( $comment_id, IUC_REPORTED_META, 1 );
		}
	}
}

/**
 * Private requests from members. Recreated on every run.
 */
function iuc_mock_seed_requests( array $items, array $user_ids ) {
	$old = get_posts(
		array(
			'post_type'      => 'iuc_private_request',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => IUC_MOCK_META,
		)
	);

	foreach ( $old as $post_id ) {
		wp_delete_post( $post_id, true );
	}

	foreach ( $items as $item ) {
		if ( empty( $user_ids[ $item['author'] ] ) ) {
			continue;
		}

		$user_id    = $user_ids[ $item['author'] ];
		$company_id = (int) get_user_meta( $user_id, 'iuc_company_id', true );
		$date       = gmdate( 'Y-m-d H:i:s', time() - (int) $item['days_ago'] * DAY_IN_SECONDS );

		$post_id = wp_insert_post(
			array(
				'post_type'     => 'iuc_private_request',
				'post_status'   => 'private',
				'post_author'   => $user_id,
				'post_title'    => $item['subject'],
				'post_content'  => $item['message'],
				'post_date_gmt' => $date,
				'post_date'     => get_date_from_gmt( $date ),
				'meta_input'    => array(
					'iuc_request_type'       => $item['type'],
					'iuc_request_company'    => $company_id ? get_the_title( $company_id ) : '',
					'iuc_request_company_id' => $company_id,
					'iuc_request_status'     => $item['status'],
					IUC_MOCK_META            => 1,
				),
			)
		);
	}
}

/**
 * Remove everything iuc_mock_seed() created.
 */
/**
 * News and events with company sign-ups (company keys from the JSON file).
 */
function iuc_mock_seed_news( array $items, array $company_ids ) {
	if ( ! post_type_exists( 'iuc_news' ) ) {
		return;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'iuc_news',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => IUC_MOCK_META,
		)
	);

	foreach ( $existing as $post_id ) {
		wp_delete_post( $post_id, true );
	}

	foreach ( $items as $item ) {
		$days     = (int) $item['days'];
		$is_event = 'event' === $item['type'];
		$stamp    = strtotime( ( $days >= 0 ? '+' : '' ) . $days . ' days', current_time( 'timestamp' ) );
		$time     = ! empty( $item['time'] ) ? $item['time'] : '09:00';

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'iuc_news',
				'post_status'  => $item['status'],
				'post_title'   => $item['title'],
				'post_content' => $item['text'],
				// News is dated by publishing date; events keep their own date in meta.
				'post_date'    => gmdate( 'Y-m-d H:i:s', $is_event ? current_time( 'timestamp' ) - DAY_IN_SECONDS : min( $stamp, current_time( 'timestamp' ) ) ),
			)
		);

		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}

		update_post_meta( $post_id, IUC_MOCK_META, 1 );
		update_post_meta( $post_id, IUC_NEWS_TYPE_META, $item['type'] );

		if ( $is_event ) {
			update_post_meta( $post_id, IUC_NEWS_DATE_META, gmdate( 'Y-m-d', $stamp ) . 'T' . $time );
			update_post_meta( $post_id, IUC_NEWS_LOCATION_META, $item['location'] );
		}

		foreach ( $item['signups'] as $key ) {
			if ( ! empty( $company_ids[ $key ] ) ) {
				add_post_meta( $post_id, IUC_SIGNUP_META, (string) (int) $company_ids[ $key ] );
			}
		}
	}
}

/**
 * Member pages for the shortcodes, so the features can be tried right away.
 */
function iuc_mock_seed_pages() {
	$pages = array(
		'startsida'         => array( 'Startsida', '[iuc_syd_startsida]', '[iuc_syd_startsida' ),
		'mitt-foretag'      => array( 'Mitt företag', '[iuc_my_company]', '[iuc_my_company' ),
		'nyheter'           => array( 'Nyheter & event', '[iuc_news]', '[iuc_news' ),
		'personlig-kontakt' => array( 'Personlig kontakt', '[iuc_private_request_form]', '[iuc_private_request_form' ),
	);

	foreach ( $pages as $slug => $page ) {
		// A page with the shortcode may already exist (made by the team). Then it
		// is used as it is, and a copy made by an earlier test run is removed.
		$existing = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				's'              => $page[2],
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);

		$real = 0;
		foreach ( $existing as $found ) {
			if ( false !== strpos( $found->post_content, $page[2] ) && ! get_post_meta( $found->ID, IUC_MOCK_META, true ) ) {
				$real = (int) $found->ID;
				break;
			}
		}

		// The front page the site already uses is the start page, with or without
		// the shortcode in its content (the full-screen template shows it).
		if ( ! $real && 'startsida' === $slug ) {
			$front = (int) get_option( 'page_on_front' );
			if ( 'page' === get_option( 'show_on_front' ) && $front && ! get_post_meta( $front, IUC_MOCK_META, true ) ) {
				$real = $front;
			}
		}

		if ( $real ) {
			foreach ( $existing as $found ) {
				if ( get_post_meta( $found->ID, IUC_MOCK_META, true ) && false !== strpos( $found->post_content, $page[2] ) ) {
					wp_delete_post( $found->ID, true );
				}
			}
			continue;
		}

		if ( get_page_by_path( $slug ) ) {
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $page[0],
				'post_content' => $page[1],
			)
		);

		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, IUC_MOCK_META, 1 );
		}
	}

	// Use the start page as the site's front page (only if none is set yet).
	$start_id = iuc_find_page_with_shortcode( '[iuc_syd_startsida' );

	if ( $start_id && ( 'page' !== get_option( 'show_on_front' ) || ! (int) get_option( 'page_on_front' ) ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $start_id );
	}
}

function iuc_mock_remove() {
	require_once ABSPATH . 'wp-admin/includes/user.php';

	$comments = get_comments(
		array(
			'meta_key' => IUC_MOCK_META,
			'status'   => 'all',
			'fields'   => 'ids',
		)
	);

	foreach ( $comments as $comment_id ) {
		wp_delete_comment( $comment_id, true );
	}

	// Give the front page back if it was the test start page.
	$front = (int) get_option( 'page_on_front' );
	if ( $front && get_post_meta( $front, IUC_MOCK_META, true ) ) {
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
	}

	$posts = get_posts(
		array(
			'post_type'      => array( 'iuc_company', 'iuc_private_request', 'iuc_news', 'page', 'post' ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => IUC_MOCK_META,
		)
	);

	foreach ( $posts as $post_id ) {
		wp_delete_post( $post_id, true );
	}

	$users = get_users(
		array(
			'meta_key'   => IUC_MOCK_META,
			'meta_value' => 1,
			'fields'     => 'ID',
		)
	);

	foreach ( $users as $user_id ) {
		wp_delete_user( (int) $user_id );
	}
}

function iuc_mock_handle_action() {
	if ( ! current_user_can( 'manage_options' ) || ! iuc_mock_available() ) {
		wp_die( 'Du har inte behörighet.', '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'iuc_mock_action', 'iuc_mock_nonce' );

	$do     = isset( $_POST['iuc_do'] ) ? sanitize_key( wp_unslash( $_POST['iuc_do'] ) ) : '';
	$notice = 'error';

	if ( 'seed' === $do && iuc_mock_seed() ) {
		$notice = 'mock_seeded';
	} elseif ( 'remove' === $do ) {
		iuc_mock_remove();
		$notice = 'mock_removed';
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'       => IUC_ADMIN_PAGE,
				'iuc_notice' => $notice,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_post_iuc_mock_action', 'iuc_mock_handle_action' );

/**
 * Card at the bottom of the overview page.
 */
function iuc_mock_render_card() {
	if ( ! iuc_mock_available() ) {
		return;
	}

	$data = iuc_mock_load();
	?>
	<section class="iuc-card iuc-mock" aria-labelledby="iuc-mock-title">
		<div class="iuc-card-head">
			<h2 id="iuc-mock-title">Testdata</h2>
			<span>Visas bara i test- och utvecklingsmiljö</span>
		</div>
		<p class="iuc-meta">
			Läser in <?php echo $data ? esc_html( (string) count( $data['companies'] ) ) : '0'; ?> företag,
			<?php echo $data ? esc_html( (string) count( $data['users'] ) ) : '0'; ?> användare och
			<?php echo $data ? esc_html( (string) count( $data['comments'] ) ) : '0'; ?> kommentarer och
			<?php echo $data && isset( $data['requests'] ) ? esc_html( (string) count( $data['requests'] ) ) : '0'; ?> förfrågningar,
			<?php echo $data && isset( $data['news'] ) ? esc_html( (string) count( $data['news'] ) ) : '0'; ?> nyheter och event samt sidorna Startsida (som sajtens förstasida), Mitt företag, Nyheter &amp; event och Personlig kontakt från <code>data/mock-data.json</code>.
			Körs den igen uppdateras uppgifterna, men godkännanden du gjort behålls.
			<?php if ( $data ) : ?>
				Testanvändarna loggar in med sitt användarnamn (till exempel <code>sara.holm</code>)
				och lösenordet <code><?php echo esc_html( $data['password'] ); ?></code>.
			<?php endif; ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="iuc-actions">
			<input type="hidden" name="action" value="iuc_mock_action">
			<?php wp_nonce_field( 'iuc_mock_action', 'iuc_mock_nonce' ); ?>
			<button type="submit" name="iuc_do" value="seed" class="iuc-btn iuc-btn-primary">Lägg in testdata</button>
			<button type="submit" name="iuc_do" value="remove" class="iuc-btn iuc-btn-danger">Ta bort testdata</button>
		</form>
	</section>
	<?php
}
add_action( 'iuc_admin_after_dashboard', 'iuc_mock_render_card' );
