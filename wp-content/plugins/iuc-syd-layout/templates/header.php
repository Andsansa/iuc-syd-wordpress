<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$initials = '';

foreach ( explode( ' ', $data['user_name'] ) as $part ) {
    $initials .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
}

$navigation = array(
    'home' => 'Start',
    'network' => 'Nätverk & Forum',
    'members' => 'Medlemsföretag',
    'news' => 'Nyheter & Event',
    'my_company' => 'Mitt företag',
);

// Keep the existing logo as a fallback until the approved horizontal logo is added.
$logo_file = 'assets/images/iuc-syd-petrol.svg';
$has_petrol_logo = is_readable( IUC_LAYOUT_PATH . $logo_file );

if ( ! $has_petrol_logo ) {
    $logo_file = 'assets/images/iuc-syd-vit.svg';
}

?>

<header class="iuc-topbar">

    <!-- Utility row -->
    <div class="iuc-topbar__utility">
        <div class="iuc-topbar__utility-inner">

            <span class="iuc-logo__portal-label">Medlemsportal</span>

            <div class="iuc-topbar__actions">

                <?php if ( $data['profile_url'] ) : ?>
                    <a href="<?php echo esc_url( $data['profile_url'] ); ?>"
                       class="iuc-user-badge"
                       title="Hantera ditt företag och din profil">
                <?php else : ?>
                    <span class="iuc-user-badge" aria-disabled="true">
                <?php endif; ?>

                    <span class="iuc-avatar" aria-hidden="true">
                        <?php echo esc_html( mb_substr( $initials, 0, 2 ) ); ?>
                    </span>

                    <span class="iuc-user-badge__info">
                        <strong><?php echo esc_html( $data['user_name'] ); ?></strong>
                        <small><?php echo esc_html( $data['company_name'] ); ?></small>
                    </span>

                <?php if ( $data['profile_url'] ) : ?>
                    </a>
                <?php else : ?>
                    </span>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- Main navigation -->
    <div class="iuc-topbar__inner">

        <a href="<?php echo esc_url( $data['urls']['home'] ); ?>"
           class="iuc-logo<?php if ( ! $has_petrol_logo ) echo ' iuc-logo--fallback'; ?>"
           aria-label="Gå till startsidan för IUC Syd Medlemsportal">
            <img src="<?php echo esc_url( IUC_LAYOUT_URL . $logo_file ); ?>"
                 alt="IUC Syd"
                 class="iuc-logo__img">
        </a>

        <nav class="iuc-nav" aria-label="Huvudmeny">
            <?php foreach ( $navigation as $key => $label ) : ?>
                <?php
                $is_active = ! empty( $data['active'][ $key ] );
                $url = $data['urls'][ $key ];
                ?>
                <?php if ( $url ) : ?>
                    <a href="<?php echo esc_url( $url ); ?>"
                       class="iuc-nav__link<?php if ( $is_active ) echo ' is-active'; ?>"
                       <?php if ( $is_active ) echo 'aria-current="page"'; ?>>
                        <?php echo esc_html( $label ); ?>
                    </a>
                <?php else : ?>
                    <span class="iuc-nav__link" aria-disabled="true">
                        <?php echo esc_html( $label ); ?>
                    </span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <!-- Kontakt, notiser, tema och användarprofil -->
        <div class="iuc-topbar__actions">

            <?php if ( function_exists( 'iuc_notices_render_bell' ) ) : ?>
                <?php iuc_notices_render_bell(); ?>
            <?php endif; ?>

            <button type="button"
                    class="iuc-theme-toggle"
                    aria-label="Växla mellan ljust och mörkt tema"
                    aria-pressed="false">

                <span class="iuc-theme-toggle__icon iuc-theme-toggle__icon--sun" aria-hidden="true">&#9728;</span>
                <span class="iuc-theme-toggle__icon iuc-theme-toggle__icon--moon" aria-hidden="true">&#9790;</span>

            </button>

            <?php if ( $data['urls']['contact'] ) : ?>

                <a href="<?php echo esc_url( $data['urls']['contact'] ); ?>"
                   class="iuc-btn iuc-btn--outline-light">

                    Personlig kontakt med IUC

                </a>

            <?php endif; ?>

            <?php if ( $data['profile_url'] ) : ?>

                <a href="<?php echo esc_url( $data['profile_url'] ); ?>"
                   class="iuc-user-badge"
                   title="Hantera ditt företag och din profil">

            <?php else : ?>

                <span class="iuc-user-badge" aria-disabled="true">

            <?php endif; ?>

                <span class="iuc-avatar">
                    <?php echo esc_html( mb_substr( $initials, 0, 2 ) ); ?>
                </span>

                <span class="iuc-user-badge__info">

                    <strong>
                        <?php echo esc_html( $data['user_name'] ); ?>
                    </strong>

                    <small>
                        <?php echo esc_html( $data['company_name'] ); ?>
                    </small>

                </span>

            <?php if ( $data['profile_url'] ) : ?>
                </a>
            <?php else : ?>
                </span>
            <?php endif; ?>

        </div> 
        /**
            kankse är fel
        */
        
        <?php if ( $data['urls']['contact'] ) : ?>
            <a href="<?php echo esc_url( $data['urls']['contact'] ); ?>"
               class="iuc-btn iuc-btn--header-contact">
                Personlig kontakt med IUC
            </a>
        <?php endif; ?>

    </div>

</header>
