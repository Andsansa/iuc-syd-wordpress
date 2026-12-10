<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

?>

<!DOCTYPE html>

<html <?php language_attributes(); ?>>

<head>

    <meta charset="<?php bloginfo( 'charset' ); ?>">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <?php wp_head(); ?>

</head>

<body <?php body_class( 'iuc-community-body' ); ?>>

    <?php wp_body_open(); ?>

    <a class="iuc-community__skip-link"
        href="#main-content">

        Hoppa till huvudinnehållet

    </a>

    <?php iuc_layout_render_header(); ?>

    <main id="main-content" class="iuc-community-main" tabindex="-1">

        <?php echo do_shortcode( '[iuc_syd_community]' ); ?>

    </main>

    <?php iuc_layout_render_footer(); ?>

    <?php wp_footer(); ?>

</body>

</html>