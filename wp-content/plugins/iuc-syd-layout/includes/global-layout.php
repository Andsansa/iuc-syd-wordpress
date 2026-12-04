
<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Replace the WordPress theme's header and footer
 * with the shared IUC Syd layout.
 */
function iuc_layout_replace_template_parts( $block_content, $block ) {

    // Do not change the WordPress administration or REST API.
    if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
        return $block_content;
    }

    // The start page already renders our shared layout.
    if (
        function_exists( 'iuc_startsida_is_startsida' ) &&
        iuc_startsida_is_startsida()
    ) {
        return $block_content;
    }

    $slug = $block['attrs']['slug'] ?? '';
    $area = $block['attrs']['area'] ?? '';

    // Find the template part's area if it is not specified.
    if ( ! $area && $slug ) {

        $theme = $block['attrs']['theme'] ?? get_stylesheet();

        $template_part = get_block_template(
            $theme . '//' . $slug,
            'wp_template_part'
        );

        if ( $template_part ) {
            $area = $template_part->area;
        }
    }

    // Replace the theme header.
    if ( 'header' === $area || 'header' === $slug ) {

        ob_start();

        iuc_layout_render_header();

        return ob_get_clean();
    }

    // Replace the theme footer.
    if ( 'footer' === $area || 'footer' === $slug ) {

        ob_start();

        iuc_layout_render_footer();

        return ob_get_clean();
    }

    return $block_content;
}

add_filter(
    'render_block_core/template-part',
    'iuc_layout_replace_template_parts',
    10,
    2
);
