<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Check if the current user can access the community.
 */
function iuc_community_can_access() {

    if ( ! is_user_logged_in() ) {
        return false;
    }

    if ( current_user_can( 'manage_options' ) ) {
        return true;
    }

    if ( ! defined( 'IUC_APPROVAL_META' ) ) {
        return false;
    }

    $status = get_user_meta(
        get_current_user_id(),
        IUC_APPROVAL_META,
        true
    );

    return 'approved' === $status;
}

/**
 * Protect the community page.
 */
function iuc_community_protect_page() {

    if ( ! iuc_community_is_page() ) {
        return;
    }

    nocache_headers();

    if ( ! is_user_logged_in() ) {
        auth_redirect();
        return;
    }

    if ( ! iuc_community_can_access() ) {

        wp_die(
            'Du behöver vara godkänd av IUC Syd för att få tillgång till Nätverk & Forum.',
            'Åtkomst nekad',
            array( 'response' => 403 )
        );
    }
}

add_action(
    'template_redirect',
    'iuc_community_protect_page',
    5
);

/**
 * Protect BuddyPress frontend pages.
 */
function iuc_community_protect_buddypress() {

    if ( ! function_exists( 'is_buddypress' ) ) {
        return;
    }

    if ( ! is_buddypress() ) {
        return;
    }

    // Registration and activation must remain accessible.
    if (
        bp_is_register_page() ||
        bp_is_activation_page()
    ) {
        return;
    }

    nocache_headers();

    if ( ! is_user_logged_in() ) {
        auth_redirect();
        return;
    }

    if ( ! iuc_community_can_access() ) {

        wp_die(
            'Du behöver vara godkänd av IUC Syd för att få tillgång till medlemsnätverket.',
            'Åtkomst nekad',
            array( 'response' => 403 )
        );

    }
}

add_action(
    'bp_template_redirect',
    'iuc_community_protect_buddypress',
    0
);

/**
 * Restrict BuddyPress activity REST endpoints.
 */
function iuc_community_protect_rest_api(
    $result,
    $server,
    $request
) {

    $route = $request->get_route();

    if ( ! preg_match(
        '#^/buddypress/v[0-9]+/activity(?:/|$)#',
        $route
    ) ) {
        return $result;
    }

    if ( ! iuc_community_can_access() ) {

        $status = is_user_logged_in() ? 403 : 401;

        return new WP_Error(
            'iuc_community_access_denied',
            'Du har inte behörighet att komma åt medlemsnätverkets inlägg.',
            array( 'status' => $status )
        );

    }

    return $result;
}

add_filter(
    'rest_pre_dispatch',
    'iuc_community_protect_rest_api',
    5,
    3
);

/**
 * Protect BuddyPress activity AJAX actions.
 */
function iuc_community_protect_activity_ajax() {

    if ( ! wp_doing_ajax() ) {
        return;
    }

    if (
        ! isset( $_REQUEST['action'] ) ||
        ! is_string( $_REQUEST['action'] )
    ) {
        return;
    }

    $action = sanitize_key(
        wp_unslash( $_REQUEST['action'] )
    );

    $activity_actions = array(
        'post_update',
        'new_activity_comment',
        'delete_activity',
        'delete_activity_comment',
        'get_single_activity_content',
        'bp_nouveau_get_activity_objects',
        'bp_spam_activity',
    );

    $is_activity_action =
        strpos( $action, 'activity_' ) === 0 ||
        in_array( $action, $activity_actions, true );

    if ( ! $is_activity_action ) {
        return;
    }

    if ( ! iuc_community_can_access() ) {

        wp_send_json_error(
            array(
                'message' => 'Du saknar behörighet.',
            ),
            is_user_logged_in() ? 403 : 401
        );

    }
}

add_action(
    'admin_init',
    'iuc_community_protect_activity_ajax',
    0
);

/**
 * Check whether the current user is allowed
 * to publish a community post.
 */
function iuc_community_check_publish_permission() {

    if ( ! is_user_logged_in() ) {

        return new WP_Error(
            'iuc_not_logged_in',
            'Du behöver vara inloggad för att skapa inlägg.'
        );

    }

    if ( ! iuc_community_can_access() ) {

        return new WP_Error(
            'iuc_access_denied',
            'Du saknar behörighet att publicera inlägg.'
        );

    }

    $company_id = iuc_community_get_current_company_id();

    // IUC Syd's staff publish as IUC Syd and need no member company.
    if ( ! $company_id && current_user_can( 'manage_options' ) ) {
        return 0;
    }

    if ( ! $company_id ) {

        return new WP_Error(
            'iuc_company_required',
            'Du behöver vara kopplad till ett godkänt medlemsföretag för att skapa inlägg.'
        );

    }

    return $company_id;
}


/**
 * Determine whether the current user can publish.
 */
function iuc_community_can_publish() {

    return ! is_wp_error(
        iuc_community_check_publish_permission()
    );

}

/**
* Är publicering aktiverad? 
*
* Aktiverad som standard. För att inaktivera den, till exempel på en testkopia av webbplatsen,
* lägg till define( 'IUC_COMMUNITY_TEST_PUBLISH', false ); i wp-config.php. 
*/
function iuc_community_publishing_enabled() {

    if ( defined( 'IUC_COMMUNITY_TEST_PUBLISH' ) ) {
        return IUC_COMMUNITY_TEST_PUBLISH === true;
    }

    return (bool) apply_filters( 'iuc_community_publishing_enabled', true );
}
