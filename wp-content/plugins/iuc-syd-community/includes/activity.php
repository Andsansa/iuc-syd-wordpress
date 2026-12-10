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

    $company = iuc_community_get_company_data(
        $company_id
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

        'discussion_url' => '',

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


    // Determine chronological order.

    $sort = 'DESC';

    if ( $filters['sort'] === 'oldest' ) {

        $sort = 'ASC';

    }


    // Retrieve activities from BuddyPress.

    $result = bp_activity_get(

        array(

            'filter' => $activity_filter,

            'sort' => $sort,

            'page' => 1,

            'per_page' => 20,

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

            if ( $post !== null ) {

                $posts[] = $post;

            }

        }

    }

    return $posts;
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