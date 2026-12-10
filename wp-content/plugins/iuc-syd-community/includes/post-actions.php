<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Retrieve a string from submitted form data.
 */
function iuc_community_get_post_field( $data, $key ) {

    if ( ! isset( $data[ $key ] ) ) {
        return '';
    }

    if ( ! is_string( $data[ $key ] ) ) {
        return new WP_Error(
            'iuc_invalid_field',
            'Formuläret innehåller ogiltiga värden.'
        );
    }

    return wp_unslash( $data[ $key ] );
}

/**
 * Normalize submitted topic tags.
 */
function iuc_community_normalize_topics( $raw_topics ) {

    $topics = explode( ',', $raw_topics );

    $normalized_topics = array();

    $existing_topics = array();

    foreach ( $topics as $topic ) {

        $topic = trim(
            sanitize_text_field( $topic )
        );

        if ( $topic === '' ) {
            continue;
        }

        $lowercase_topic = mb_strtolower(
            $topic,
            'UTF-8'
        );

        if ( in_array(
            $lowercase_topic,
            $existing_topics,
            true
        ) ) {
            continue;
        }

        $existing_topics[] = $lowercase_topic;

        $normalized_topics[] = $topic;

    }

    return $normalized_topics;
}

/**
 * Validate and sanitize community post data.
 */
function iuc_community_validate_post_data( $data ) {

    // Retrieve submitted values.

    $type = iuc_community_get_post_field(
        $data,
        'iuc_post_type'
    );

    $title = iuc_community_get_post_field(
        $data,
        'iuc_title'
    );

    $content = iuc_community_get_post_field(
        $data,
        'iuc_content'
    );

    $topics = iuc_community_get_post_field(
        $data,
        'iuc_topics'
    );


    // Reject invalid field structures.

    $fields = array(
        $type,
        $title,
        $content,
        $topics,
    );

    foreach ( $fields as $field ) {

        if ( is_wp_error( $field ) ) {
            return $field;
        }

        if ( ! mb_check_encoding( $field, 'UTF-8' ) ) {

            return new WP_Error(
                'iuc_invalid_encoding',
                'Formuläret innehåller ogiltiga tecken.'
            );

        }

    }


    // Validate post type.

    $allowed_types = iuc_community_post_type_labels();

    if ( ! isset( $allowed_types[ $type ] ) ) {

        return new WP_Error(
            'iuc_invalid_type',
            'Du behöver välja en giltig inläggstyp.'
        );

    }


    // Normalize line endings.

    $content = str_replace(
        array( "\r\n", "\r" ),
        "\n",
        $content
    );


    // Validate maximum lengths.

    if ( mb_strlen( $title, 'UTF-8' ) > 120 ) {

        return new WP_Error(
            'iuc_title_too_long',
            'Rubriken får innehålla högst 120 tecken.'
        );

    }

    if ( mb_strlen( $content, 'UTF-8' ) > 5000 ) {

        return new WP_Error(
            'iuc_content_too_long',
            'Beskrivningen får innehålla högst 5000 tecken.'
        );

    }

    if ( mb_strlen( $topics, 'UTF-8' ) > 250 ) {

        return new WP_Error(
            'iuc_topics_too_long',
            'Ämnen får innehålla högst 250 tecken totalt.'
        );

    }


    // Sanitize submitted content.

    $title = trim(
        sanitize_text_field( $title )
    );

    $content = trim(
        sanitize_textarea_field( $content )
    );


    // Validate required fields after sanitization.

    if ( $title === '' ) {

        return new WP_Error(
            'iuc_title_required',
            'Du behöver ange en rubrik.'
        );

    }

    if ( $content === '' ) {

        return new WP_Error(
            'iuc_content_required',
            'Du behöver ange en beskrivning.'
        );

    }


    // Normalize topic tags.

    $normalized_topics =
        iuc_community_normalize_topics( $topics );


    // Return validated post data.

    return array(
        'type'    => $type,
        'title'   => $title,
        'content' => $content,
        'topics'  => $normalized_topics,
    );

}

/**
 * Handle submitted community post requests.
 */
function iuc_community_handle_create_post() {

    nocache_headers();


    // Only allow POST requests.

    if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) {

        header( 'Allow: POST' );

        wp_send_json_error(
            array(
                'message' => 'Ogiltig anropsmetod.',
            ),
            405
        );

    }


    // Check authentication.

    if ( ! is_user_logged_in() ) {

        wp_send_json_error(
            array(
                'message' => 'Du behöver vara inloggad.',
            ),
            401
        );

    }


    // Check publishing permissions.

    $publish_permission =
        iuc_community_check_publish_permission();

    if ( is_wp_error( $publish_permission ) ) {

        wp_send_json_error(
            array(
                'message' =>
                    $publish_permission->get_error_message(),
            ),
            403
        );

    }


    // Retrieve and verify nonce.

    $nonce = iuc_community_get_post_field(
        $_POST,
        'iuc_create_post_nonce'
    );

    if (
        is_wp_error( $nonce ) ||
        ! wp_verify_nonce(
            sanitize_text_field( $nonce ),
            'iuc_community_create_post'
        )
    ) {

        wp_send_json_error(
            array(
                'message' =>
                    'Säkerhetskontrollen misslyckades. Ladda om sidan och försök igen.',
            ),
            403
        );

    }


    // Validate and sanitize post data.

    $validated_data =
        iuc_community_validate_post_data( $_POST );

    if ( is_wp_error( $validated_data ) ) {

        wp_send_json_error(
            array(
                'code' =>
                    $validated_data->get_error_code(),

                'message' =>
                    $validated_data->get_error_message(),
            ),
            400
        );

    }


    // Retrieve trusted server-side identifiers.

    $validated_data['user_id'] =
        get_current_user_id();

    $validated_data['company_id'] =
        (int) $publish_permission;


   // Temporary protection during local development.

    if (
        ! defined( 'IUC_COMMUNITY_TEST_PUBLISH' ) ||
        IUC_COMMUNITY_TEST_PUBLISH !== true
    ) {

        wp_send_json_error(
            array(
                'message' =>
                    'Publicering är ännu inte aktiverad.',
            ),
            403
        );

    }


    // Store the validated community post.

    $activity_id = iuc_community_create_post(
        $validated_data
    );


    // Handle storage errors.

    if ( is_wp_error( $activity_id ) ) {

        wp_send_json_error(
            array(
                'code' =>
                    $activity_id->get_error_code(),

                'message' =>
                    $activity_id->get_error_message(),
            ),
            500
        );

    }


    // Return successful publication response.

    wp_send_json_success(
        array(
            'message'     => 'Ditt inlägg har publicerats.',
            'activity_id' => $activity_id,
        ),
        201
    );

}

add_action(
    'admin_post_iuc_community_create_post',
    'iuc_community_handle_create_post'
);

add_action(
    'admin_post_nopriv_iuc_community_create_post',
    'iuc_community_handle_create_post'
);

