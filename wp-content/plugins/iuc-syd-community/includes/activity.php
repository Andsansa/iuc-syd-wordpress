<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the custom IUC community activity type.
 */
function iuc_community_register_activity_type() {

    if (
        ! function_exists( 'bp_activity_set_action' ) ||
        ! bp_is_active( 'activity' ) ||
        ! defined( 'IUC_PORTAL_FEATURES_PATH' ) ||
        ! defined( 'IUC_LAYOUT_PATH' )
    ) {
        return;
    }

    bp_activity_set_action(

        'activity',

        'iuc_community_post',

        'Publicerade ett inlägg i Nätverk & Forum',

        false,

        'Foruminlägg',

        array( 'activity', 'member' )

    );
}

add_action(
    'bp_register_activity_actions',
    'iuc_community_register_activity_type'
);

/**
 * Available community post types.
 */
function iuc_community_post_type_labels() {

    return array(
        'question' => 'Fråga',
        'challenge' => 'Utmaning',
        'experience' => 'Erfarenhet',
        'collaboration' => 'Samarbete',
        'ask_iuc' => 'Fråga till IUC Syd',
    );
}

/**
 * Count comments and nested replies.
 */
function iuc_community_count_replies( $comments ) {

    if ( ! is_array( $comments ) ) {
        return 0;
    }

    $count = 0;

    foreach ( $comments as $comment ) {

        if ( ! empty( $comment->is_spam ) ) {
            continue;
        }

        $count++;

        if ( ! empty( $comment->children ) ) {

            $count += iuc_community_count_replies(
                $comment->children
            );

        }
    }

    return $count;
}

/**
 * Convert a BuddyPress activity into a community post.
 */
function iuc_community_format_post( $activity ) {

    if (
        ! is_object( $activity ) ||
        empty( $activity->id ) ||
        $activity->component !== 'activity' ||
        $activity->type !== 'iuc_community_post' ||
        ! empty( $activity->is_spam )
    ) {
        return null;
    }

    $activity_id = (int) $activity->id;

    $type_labels = iuc_community_post_type_labels();


    // Get post title.

    $title = (string) bp_activity_get_meta(
        $activity_id,
        'iuc_title',
        true
    );


    // Get post type.

    $type = (string) bp_activity_get_meta(
        $activity_id,
        'iuc_post_type',
        true
    );

    if (
        trim( $title ) === '' ||
        ! isset( $type_labels[ $type ] )
    ) {
        return null;
    }


    // Get topics.

    $topics = bp_activity_get_meta(
        $activity_id,
        'iuc_topics',
        true
    );

    if ( ! is_array( $topics ) ) {
        $topics = array();
    }


    // Get status.

    $status = (string) bp_activity_get_meta(
        $activity_id,
        'iuc_status',
        true
    );

    if (
        $type === 'experience' ||
        ! in_array(
            $status,
            array( 'active', 'resolved' ),
            true
        )
    ) {
        $status = '';
    }


    // Get company ID.

    $company_id = (int) bp_activity_get_meta(
        $activity_id,
        'iuc_company_id',
        true
    );

    // Get company information.

    $company = iuc_community_get_author_company(
        $company_id,
        (int) $activity->user_id
    );


    // Format publication date.

    $timestamp = strtotime(
        $activity->date_recorded . ' UTC'
    );

    $date = '';

    if ( $timestamp ) {

        $date = wp_date(
            'j M Y',
            $timestamp
        );

    }


    // Count replies.

    $comments = $activity->children ?? array();

    $reply_count = iuc_community_count_replies(
        $comments
    );

    $formatted_comments = iuc_community_format_comments(
        $comments
    );


    // senaste aktivet.

    $last_activity = $timestamp ? $timestamp : 0;

    foreach ( $formatted_comments as $comment ) {
        $last_activity = max( $last_activity, $comment['timestamp'] );
    }

    $author = get_userdata( (int) $activity->user_id );


    // Return the formatted community post.

    return array(

        'id' => $activity_id,

        'user_id' => (int) $activity->user_id,

        'company_id' => $company['id'],

        'type' => $type,

        'type_label' => $type_labels[ $type ],

        'company' => $company['name'],

        'company_url' => $company['url'],

        'date' => $date,

        'title' => $title,

        'content' => wp_strip_all_tags(
            $activity->content
        ),

        'topics' => $topics,

        'status' => $status,

        'reply_count' => $reply_count,

        'comments' => $formatted_comments,

        'author' => $author ? $author->display_name : '',

        'is_iuc' => ! empty( $company['is_iuc'] ),

        'timestamp' => $timestamp ? $timestamp : 0,

        'last_activity' => $last_activity,

        'is_saved' => iuc_community_is_saved( $activity_id ),

        'discussion_url' => iuc_community_post_url( $activity_id ),

    );
}

/**
 * Retrieve IUC community posts from BuddyPress.
 */
function iuc_community_get_posts( $filters = array() ) {

    // Check access before retrieving member data.

    if (
        ! function_exists( 'iuc_community_can_access' ) ||
        ! iuc_community_can_access()
    ) {
        return array();
    }


    // Check that BuddyPress Activity is available.

    if (
        ! function_exists( 'bp_activity_get' ) ||
        ! bp_is_active( 'activity' )
    ) {
        return array();
    }


    // Default filter values.

    $filters = wp_parse_args(
        $filters,
        array(
            'view' => 'all',
            'sort' => 'newest',
        )
    );


    // Only retrieve IUC community activities.

    $activity_filter = array(

        'object' => 'activity',

        'action' => 'iuc_community_post',

    );


    // Only retrieve the current user's own posts.

    if ( $filters['view'] === 'mine' ) {

        $activity_filter['user_id'] =
            get_current_user_id();

    }

    // sparar inlägg user har sparad.
    $saved_ids = array();

    if ( $filters['view'] === 'saved' ) {

        $saved_ids = iuc_community_get_saved_ids();

        if ( empty( $saved_ids ) ) {
            return array();
        }

    }

    // Determine chronological order.

    $sort = 'DESC';

    if ( $filters['sort'] === 'oldest' ) {

        $sort = 'ASC';

    }


    // Retrieve activities from BuddyPress.

    $result = bp_activity_get(

        array(

            'in' => $saved_ids ? $saved_ids : false,

            'filter' => $activity_filter,

            'sort' => $sort,

            'page' => 1,

            'per_page' => 100,

            'display_comments' => 'threaded',

            'show_hidden' => true,

            'spam' => 'ham_only',

        )

    );


    // Convert activities into community posts.

    $posts = array();

    if ( ! empty( $result['activities'] ) ) {

        foreach ( $result['activities'] as $activity ) {

            $post = iuc_community_format_post(
                $activity
            );

            if (
                $post !== null &&
                iuc_community_post_matches( $post, $filters )
            ) {

                $posts[] = $post;

            }

        }

    }

    // "Senaste aktivitet"

    if ( $filters['sort'] === 'latest' ) {

        usort(
            $posts,
            static function ( $a, $b ) {
                return $b['last_activity'] <=> $a['last_activity'];
            }
        );

    }

    return $posts;
}

/**
 * Does a post match the search, type and status filters?
 */
function iuc_community_post_matches( $post, $filters ) {

    if (
        ! empty( $filters['type'] ) &&
        $filters['type'] !== 'all' &&
        $post['type'] !== $filters['type']
    ) {
        return false;
    }

    if (
        ! empty( $filters['status'] ) &&
        $filters['status'] !== 'all' &&
        $post['status'] !== $filters['status']
    ) {
        return false;
    }

    $search = isset( $filters['search'] )
        ? trim( (string) $filters['search'] )
        : '';

    if ( $search === '' ) {
        return true;
    }

    $haystack = mb_strtolower(
        implode(
            ' ',
            array_merge(
                array(
                    $post['title'],
                    $post['content'],
                    $post['company'],
                    $post['author'],
                    $post['type_label'],
                ),
                $post['topics']
            )
        ),
        'UTF-8'
    );

    $terms = preg_split(
        '/\s+/u',
        mb_strtolower( $search, 'UTF-8' ),
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    foreach ( $terms as $term ) {

        if ( mb_strpos( $haystack, $term ) === false ) {
            return false;
        }

    }

    return true;
}

function iuc_community_format_comments( $comments, $depth = 0 ) {

    $formatted = array();

    if ( ! is_array( $comments ) ) {
        return $formatted;
    }

    foreach ( $comments as $comment ) {

        if ( ! empty( $comment->is_spam ) ) {
            continue;
        }

        $user_id = (int) $comment->user_id;

        $author = get_userdata( $user_id );

        $company = iuc_community_get_author_company(
            0,
            $user_id
        );

        $timestamp = strtotime(
            $comment->date_recorded . ' UTC'
        );

        $formatted[] = array(
            'id' => (int) $comment->id,
            'user_id' => $user_id,
            'author' => $author ? $author->display_name : 'Okänd användare',
            'company' => ( $company['id'] || ! empty( $company['is_iuc'] ) ) ? $company['name'] : '',
            'company_url' => $company['url'],
            'is_iuc' => ! empty( $company['is_iuc'] ),
            'text' => wp_strip_all_tags( $comment->content ),
            'date' => $timestamp ? wp_date( 'j M Y H:i', $timestamp ) : '',
            'timestamp' => $timestamp ? $timestamp : 0,
            'depth' => $depth,
        );

        if ( ! empty( $comment->children ) ) {

            $formatted = array_merge(
                $formatted,
                iuc_community_format_comments(
                    $comment->children,
                    $depth + 1
                )
            );

        }
    }

    return $formatted;
}

function iuc_community_post_url( $activity_id ) {

    $page_id = function_exists( 'iuc_layout_page_id' )
        ? iuc_layout_page_id( 'iuc_syd_community' )
        : 0;

    if ( ! $page_id ) {
        return '';
    }

    return get_permalink( $page_id ) . '#iuc-post-' . (int) $activity_id;
}

function iuc_community_get_saved_ids( $user_id = 0 ) {

    $user_id = $user_id ? (int) $user_id : get_current_user_id();

    if ( ! $user_id ) {
        return array();
    }

    $saved = get_user_meta( $user_id, 'iuc_saved_posts', true );

    if ( ! is_array( $saved ) ) {
        return array();
    }

    return array_values( array_unique( array_filter( array_map( 'absint', $saved ) ) ) );
}

function iuc_community_is_saved( $activity_id ) {

    return in_array(
        (int) $activity_id,
        iuc_community_get_saved_ids(),
        true
    );
}

/**
 * Store a validated community post in BuddyPress.
 */
function iuc_community_create_post( $data ) {

    // Check that BuddyPress Activity is available.

    if (
        ! function_exists( 'bp_activity_add' ) ||
        ! function_exists( 'bp_activity_update_meta' ) ||
        ! function_exists( 'bp_activity_delete' ) ||
        ! bp_is_active( 'activity' )
    ) {

        return new WP_Error(
            'iuc_activity_unavailable',
            'Publiceringsfunktionen är för närvarande inte tillgänglig.'
        );

    }


    // Recheck publishing permissions.

    $company_id = iuc_community_check_publish_permission();

    if ( is_wp_error( $company_id ) ) {
        return $company_id;
    }

    $user_id = get_current_user_id();


    // Create the BuddyPress activity.

    $activity_id = bp_activity_add(
        array(
            'user_id'       => $user_id,
            'component'     => 'activity',
            'type'          => 'iuc_community_post',
            'action'        => 'Publicerade ett inlägg i Nätverk & Forum',
            'content'       => $data['content'],
            'hide_sitewide' => true,
            'error_type'    => 'wp_error',
        )
    );


    // Check whether the activity was created.

    if ( is_wp_error( $activity_id ) || ! $activity_id ) {

        return new WP_Error(
            'iuc_activity_create_failed',
            'Inlägget kunde inte sparas. Försök igen.'
        );

    }


    // Prepare community-specific metadata.

    $metadata = array(
        'iuc_post_type'  => $data['type'],
        'iuc_company_id' => (int) $company_id,
        'iuc_topics'     => $data['topics'],
    );


    // Set initial status for applicable post types.

    if ( $data['type'] !== 'experience' ) {

        $metadata['iuc_status'] = 'active';

    }


    // Store the title last.

    $metadata['iuc_title'] = $data['title'];


    // Save activity metadata.

    foreach ( $metadata as $key => $value ) {

        $saved = bp_activity_update_meta(
            $activity_id,
            $key,
            wp_slash( $value )
        );

        if ( ! $saved ) {

            // Attempt to remove an incomplete activity.

            $deleted = bp_activity_delete(
                array(
                    'id' => $activity_id,
                )
            );

            if ( ! $deleted ) {

                error_log(
                    'IUC Community: Failed to remove incomplete activity ' .
                    $activity_id
                );

            }

            return new WP_Error(
                'iuc_activity_meta_failed',
                'Inlägget kunde inte sparas fullständigt. Försök igen.'
            );

        }

    }


    return (int) $activity_id;

}