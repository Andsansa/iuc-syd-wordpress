<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$contact_id = iuc_layout_page_id(
    'iuc_private_request_form'
);

$contact_url = iuc_layout_page_url( $contact_id );

$filters = iuc_community_get_filters();

$filter_options = iuc_community_filter_options();

$page_url = get_permalink(
    get_queried_object_id()
);

// Retrieve community posts from BuddyPress.
$community_posts = iuc_community_get_posts( $filters );

// Check publishing permissions.
$publish_permission = iuc_community_check_publish_permission();

$can_publish = ! is_wp_error( $publish_permission );

?>

<div class="iuc-community">

    <!-- PAGE HEADER -->

    <section class="iuc-community__header"
             aria-labelledby="community-heading">

        <div class="iuc-community__heading">

            <h1 id="community-heading">
                Nätverk &amp; Forum
            </h1>

            <p class="iuc-community__intro">
                Ställ frågor, dela erfarenheter
                och hitta samarbeten.
            </p>

            <p class="iuc-community__visibility">

                <svg width="16"
                     height="16"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2"
                     aria-hidden="true">

                    <rect x="3" y="11"
                          width="18" height="11"
                          rx="2"/>

                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>

                </svg>

                Synligt för godkända medlemmar

            </p>

        </div>

       <div class="iuc-community__create-action">

            <button type="button"
                    class="iuc-community__create-btn"
                    data-iuc-open-create
                    aria-haspopup="dialog"
                    <?php if ( $can_publish ) : ?>
                        aria-controls="iuc-create-post-dialog"
                    <?php endif; ?>
                    <?php disabled( ! $can_publish ); ?>>

                <span aria-hidden="true">+</span>

                Skapa inlägg

            </button>

            <?php if ( ! $can_publish ) : ?>

                <p class="iuc-community__publish-notice">

                    <?php echo esc_html(
                        $publish_permission->get_error_message()
                    ); ?>

                </p>

            <?php endif; ?>

        </div>

    </section>

    <!-- PRIVATE CONTACT -->

    <?php if ( $contact_url ) : ?>

        <aside class="iuc-community__private-contact"
            aria-label="Privat kontakt med IUC Syd">

            <div class="iuc-community__contact-info">

                <svg width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true">

                    <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8
                            8.5 8.5 0 0 1-7.6 4.7
                            8.4 8.4 0 0 1-3.8-.9
                            L3 21l1.9-5.7
                            a8.4 8.4 0 0 1-.9-3.8
                            8.5 8.5 0 0 1 4.7-7.6
                            8.4 8.4 0 0 1 3.8-.9h.5
                            a8.5 8.5 0 0 1 8 8v.5z"/>

                </svg>

                <div>

                    <h2>Vill du bara kontakta IUC Syd?</h2>

                    <p>Ditt ärende visas inte i forumet.</p>

                </div>

            </div>

            <a class="iuc-community__contact-link"
            href="<?php echo esc_url( $contact_url ); ?>">

                Kontakta IUC Syd privat

                <span aria-hidden="true">&rarr;</span>

            </a>

        </aside>

    <?php endif; ?>

    <!-- COMMUNITY NAVIGATION -->

    <nav class="iuc-community__tabs"
        aria-label="Visa foruminlägg">

        <?php foreach ( $filter_options['view'] as $value => $label ) : ?>

            <?php

            $is_active = $filters['view'] === $value;

            $tab_url = iuc_community_filter_url(
                $filters,
                $value
            );

            ?>

            <a href="<?php echo esc_url( $tab_url ); ?>"
            class="iuc-community__tab<?php echo $is_active ? ' is-active' : ''; ?>"
            <?php if ( $is_active ) : ?>
                aria-current="page"
            <?php endif; ?>>

                <?php echo esc_html( $label ); ?>

            </a>

        <?php endforeach; ?>

    </nav>

        <!-- COMMUNITY FILTERS -->

    <form class="iuc-community__filters"
        method="get"
        action="<?php echo esc_url( $page_url ); ?>"
        role="search"
        aria-label="Sök och filtrera foruminlägg">

        <?php if ( ! get_option( 'permalink_structure' ) ) : ?>

            <input type="hidden"
                name="page_id"
                value="<?php echo esc_attr( get_queried_object_id() ); ?>">

        <?php endif; ?>

        <input type="hidden"
            name="iuc_view"
            value="<?php echo esc_attr( $filters['view'] ); ?>">

        <div class="iuc-community__filter-grid">

            <!-- SEARCH -->

            <div class="iuc-community__field">

                <label for="iuc-community-search">
                    Sök bland inlägg
                </label>

                <div class="iuc-community__search-wrapper">

                    <svg width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true">

                        <circle cx="11" cy="11" r="7"/>

                        <path d="m20 20-4-4"/>

                    </svg>

                    <input type="search"
                        id="iuc-community-search"
                        name="iuc_q"
                        placeholder="Sök efter inlägg eller ämnen..."
                        value="<?php echo esc_attr( $filters['search'] ); ?>"
                        >

                </div>

            </div>

            <!-- FILTER OPTIONS -->

            <?php

            $field_labels = array(
                'type' => 'Inläggstyp',
                'status' => 'Status',
                'sort' => 'Sortera efter',
            );

            ?>

            <?php foreach ( $field_labels as $key => $label ) : ?>

                <div class="iuc-community__field">

                    <label for="iuc-community-<?php echo esc_attr( $key ); ?>">

                        <?php echo esc_html( $label ); ?>

                    </label>

                    <select
                        id="iuc-community-<?php echo esc_attr( $key ); ?>"
                        name="iuc_<?php echo esc_attr( $key ); ?>">

                        <?php foreach ( $filter_options[ $key ] as $value => $option_label ) : ?>

                            <option
                                value="<?php echo esc_attr( $value ); ?>"
                                <?php selected( $filters[ $key ], $value ); ?>>

                                <?php echo esc_html( $option_label ); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            <?php endforeach; ?>

        </div>

            <!-- FILTER ACTIONS -->

            <div class="iuc-community__filter-actions">

                <a class="iuc-community__reset"
                href="<?php echo esc_url(
                    add_query_arg(
                        'iuc_view',
                        $filters['view'],
                        $page_url
                    )
                ); ?>">

                    Rensa filter

                </a>

                <button type="submit"
                        class="iuc-community__filter-btn">

                    Sök och filtrera

                </button>

            </div>

        </form>

        <!-- COMMUNITY FEED -->

        <!-- PUBLICATION SUCCESS -->

        <div id="iuc-publication-success"
            class="iuc-community__publication-success"
            role="status"
            tabindex="-1"
            hidden>

            <svg width="26"
                height="26"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true">

                <circle cx="12" cy="12" r="10"/>

                <path d="m8 12 3 3 5-6"/>

            </svg>

            <div class="iuc-community__success-content">

                <strong>Ditt inlägg har publicerats</strong>

                <p>
                    Du hittar nu ditt inlägg i Nätverk &amp; Forum.
                </p>

            </div>

            <button type="button"
                    id="iuc-dismiss-success"
                    class="iuc-community__feedback-close"
                    aria-label="Stäng publiceringsbekräftelsen">

                &times;

            </button>

        </div>

        <section class="iuc-community__feed"
                aria-labelledby="community-feed-heading">

            <div class="iuc-community__feed-header">

                <h2 id="community-feed-heading">

                    <?php echo esc_html(
                        $filter_options['view'][ $filters['view'] ]
                    ); ?>

                </h2>

                <span class="iuc-community__result-count">

                    Visar <?php echo esc_html(
                        count( $community_posts )
                    ); ?> inlägg

                </span>

            </div>

            <?php if ( ! empty( $community_posts ) ) : ?>

                <div class="iuc-community__post-list">

                    <?php foreach ( $community_posts as $community_post ) : ?>

                        <?php include IUC_COMMUNITY_PATH . 'templates/post-card.php'; ?>

                    <?php endforeach; ?>

                </div>

            <?php else : ?>

                <div class="iuc-community__empty-state">

                    <svg width="40"
                        height="40"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true">

                        <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8
                                8.5 8.5 0 0 1-7.6 4.7
                                8.4 8.4 0 0 1-3.8-.9
                                L3 21l1.9-5.7
                                a8.4 8.4 0 0 1-.9-3.8
                                8.5 8.5 0 0 1 4.7-7.6
                                8.4 8.4 0 0 1 3.8-.9h.5
                                a8.5 8.5 0 0 1 8 8v.5z"/>

                    </svg>

                    <?php if ( $filters['view'] === 'mine' ) : ?>

                        <h3>Du har inga inlägg att visa</h3>

                        <p>
                            Här samlas de inlägg som du själv publicerar
                            i Nätverk &amp; Forum.
                        </p>

                    <?php else : ?>

                        <h3>Inga inlägg att visa ännu</h3>

                        <p>
                            Här samlas medlemsföretagens frågor,
                            utmaningar, erfarenheter och samarbeten.
                        </p>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </section>

        <!-- CREATE POST DIALOG -->

        <?php if ( $can_publish ) : ?>

            <?php include IUC_COMMUNITY_PATH . 'templates/create-post.php'; ?>

        <?php endif; ?>
            
</div>