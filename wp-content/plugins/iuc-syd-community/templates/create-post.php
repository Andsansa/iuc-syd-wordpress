<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! $can_publish ) {
    return;
}

$publishing_company = iuc_community_get_company_data(
    $publish_permission
);

$post_types = array(

    'question' => array(
        'label' => 'Ställ en fråga',
        'description' => 'Få råd och svar från andra medlemsföretag.',
    ),

    'challenge' => array(
        'label' => 'Beskriv en utmaning',
        'description' => 'Få hjälp med ett problem som ditt företag står inför.',
    ),

    'experience' => array(
        'label' => 'Dela en erfarenhet',
        'description' => 'Dela kunskap, erfarenheter och lärdomar med nätverket.',
    ),

    'collaboration' => array(
        'label' => 'Hitta ett samarbete',
        'description' => 'Hitta företag att utveckla idéer och möjligheter tillsammans med.',
    ),

    'ask_iuc' => array(
        'label' => 'Fråga IUC Syd',
        'description' => 'Ställ en fråga till IUC Syd som även andra medlemmar kan se.',
    ),

);

$test_publish_enabled =
    defined( 'IUC_COMMUNITY_TEST_PUBLISH' ) &&
    IUC_COMMUNITY_TEST_PUBLISH === true;

$return_url = add_query_arg(
    array(
        'iuc_view' => 'mine',
        'iuc_sort' => 'newest',
    ),
    $page_url
);

?>

<dialog id="iuc-create-post-dialog"
        class="iuc-community__dialog"
        aria-labelledby="iuc-create-post-heading">

    <!-- DIALOG HEADER -->

    <header class="iuc-community__dialog-header">

        <div>

            <p class="iuc-community__dialog-eyebrow">
                Nätverk &amp; Forum
            </p>

            <h2 id="iuc-create-post-heading">
                Skapa inlägg
            </h2>

            <p class="iuc-community__dialog-intro">
                Dela kunskap, hitta lösningar
                och utvecklas tillsammans.
            </p>

        </div>

        <button type="button"
                class="iuc-community__dialog-close"
                data-iuc-close-create
                aria-label="Stäng formuläret">

            <svg width="24"
                 height="24"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 aria-hidden="true">

                <path d="M18 6 6 18"/>
                <path d="m6 6 12 12"/>

            </svg>

        </button>

    </header>

    <!-- CREATE POST FORM -->

   <form id="iuc-create-post-form"
        class="iuc-community__create-form"
        method="post"
        action="<?php echo esc_url(
            admin_url( 'admin-post.php' )
        ); ?>"
        data-return-url="<?php echo esc_url( $return_url ); ?>">


        <input type="hidden"
            name="action"
            value="iuc_community_create_post">

        <?php wp_nonce_field(
            'iuc_community_create_post',
            'iuc_create_post_nonce',
            false
        ); ?>

    <!-- PUBLISHING COMPANY -->



        <!-- PUBLISHING COMPANY -->

        <div class="iuc-community__publishing-company">

            <svg width="24"
                 height="24"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <rect x="4" y="3"
                      width="16" height="18"
                      rx="2"/>

                <path d="M9 21v-4h6v4"/>
                <path d="M9 7h.01"/>
                <path d="M15 7h.01"/>
                <path d="M9 11h.01"/>
                <path d="M15 11h.01"/>

            </svg>

            <div>

                <span>Publicerar som</span>

                <strong>

                    <?php echo esc_html(
                        $publishing_company['name']
                    ); ?>

                </strong>

            </div>

        </div>

        <!-- POST TYPE -->

        <fieldset class="iuc-community__post-types">

            <legend>
                Vad vill du dela? *
            </legend>

            <p class="iuc-community__type-help"
            id="iuc-post-type-help">

                Välj det alternativ som bäst beskriver ditt inlägg.

            </p>

            <?php foreach ( $post_types as $post_type => $type ) : ?>

                <label class="iuc-community__type-option">

                    <span class="iuc-community__type-icon">

                        <?php include IUC_COMMUNITY_PATH . 'templates/post-type-icon.php'; ?>

                    </span>

                    <span class="iuc-community__type-content">

                        <strong>

                            <?php echo esc_html(
                                $type['label']
                            ); ?>

                        </strong>

                        <span class="iuc-community__type-description">

                            <?php echo esc_html(
                                $type['description']
                            ); ?>

                        </span>

                    </span>

                    <input type="radio"
                        name="iuc_post_type"
                        value="<?php echo esc_attr( $post_type ); ?>"
                        aria-describedby="iuc-post-type-help"
                        required>

                </label>

            <?php endforeach; ?>

        </fieldset>

        <!-- TITLE -->
         <div class="iuc-community__form-section-heading">

            <h3>Beskriv ditt inlägg</h3>

            <p>Fält markerade med * är obligatoriska.</p>

        </div>

        <div class="iuc-community__form-field">

            <label for="iuc-post-title">
                Rubrik *
            </label>

            <input type="text"
                id="iuc-post-title"
                name="iuc_title"
                maxlength="120"
                placeholder="Vad handlar ditt inlägg om?"
                aria-describedby="iuc-title-help iuc-title-count"
                required>

            <div class="iuc-community__field-footer">

                <p id="iuc-title-help"
                class="iuc-community__field-help">

                    En kort och tydlig rubrik.

                </p>

                <span id="iuc-title-count"
                    class="iuc-community__character-count">

                    0 / 120

                </span>

            </div>

        </div>

        <!-- CONTENT -->
         <div class="iuc-community__form-field">

            <label for="iuc-post-content">
                Beskrivning *
            </label>

            <textarea id="iuc-post-content"
                    name="iuc_content"
                    rows="6"
                    maxlength="5000"
                    placeholder="Beskriv vad du vill dela, diskutera eller få hjälp med..."
                    aria-describedby="iuc-content-help iuc-content-count"
                    required></textarea>

            <div class="iuc-community__field-footer">

                <p id="iuc-content-help"
                class="iuc-community__field-help">

                    Ge nätverket tillräckligt med information
                    för att förstå ditt behov.

                </p>

                <span id="iuc-content-count"
                    class="iuc-community__character-count">

                    0 / 5000

                </span>

            </div>

        </div>

        <!-- TOPICS -->
         <div class="iuc-community__form-field">

            <label for="iuc-post-topics">
                Ämnen (valfritt)
            </label>

            <input type="text"
                id="iuc-post-topics"
                name="iuc_topics"
                maxlength="250"
                placeholder="Automation, digitalisering, hållbarhet"
                aria-describedby="iuc-topics-help">

            <p id="iuc-topics-help"
            class="iuc-community__field-help">

                Separera ämnen med kommatecken.
                Det hjälper andra medlemsföretag
                att hitta ditt inlägg.

            </p>

            <ul id="iuc-topics-preview"
                class="iuc-community__topics-preview"
                aria-label="Förhandsvisning av ämnen"
                hidden>
            </ul>

        </div>

        <!-- VISIBILITY INFORMATION -->
         <aside class="iuc-community__form-visibility"
            aria-labelledby="iuc-form-visibility-heading">

            <div class="iuc-community__visibility-row">

                <svg width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true">

                    <rect x="3" y="11"
                        width="18" height="11"
                        rx="2"/>

                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>

                </svg>

                <div class="iuc-community__visibility-content">

                    <h3 id="iuc-form-visibility-heading">
                        Vem kan se ditt inlägg?
                    </h3>

                    <p>
                        Ditt inlägg visas för godkända medlemmar
                        och behöriga administratörer i medlemsportalen.
                        Ditt företagsnamn visas tillsammans med inlägget.
                    </p>

                    <div id="iuc-visibility-dynamic"
                        aria-live="polite">

                        <p id="iuc-ask-iuc-notice"
                        class="iuc-community__ask-iuc-notice"
                        hidden>

                            Din fråga riktas till IUC Syd,
                            men andra godkända medlemmar kan
                            också läsa och svara på den.

                        </p>

                    </div>

                </div>

            </div>

            <?php if ( $contact_url ) : ?>

                <div class="iuc-community__visibility-divider"></div>

                <div class="iuc-community__visibility-row">

                    <svg width="24"
                        height="24"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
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

                    <div class="iuc-community__visibility-content">

                        <h3>Vill du bara kontakta IUC Syd?</h3>

                        <p>
                            Använd privat kontakt om ditt ärende
                            inte ska visas i forumet.
                        </p>

                        <a class="iuc-community__private-contact-link"
                        href="<?php echo esc_url( $contact_url ); ?>">

                            Kontakta IUC Syd privat

                            <span aria-hidden="true">&rarr;</span>

                        </a>

                    </div>

                </div>

            <?php endif; ?>

        </aside>

        <!-- PUBLICATION ERROR -->

        <div id="iuc-publication-error"
            class="iuc-community__publication-error"
            role="alert"
            tabindex="-1"
            hidden>

            <strong>Inlägget kunde inte publiceras</strong>

            <p id="iuc-publication-error-message"></p>

        </div>

        <!-- FORM ACTIONS -->

        <div class="iuc-community__form-actions">

            <button type="button"
                    class="iuc-community__cancel-btn"
                    data-iuc-close-create>

                Avbryt

            </button>

            <button type="submit"
                    id="iuc-publish-button"
                    class="iuc-community__publish-btn"
                    <?php disabled( ! $test_publish_enabled ); ?>>

                <span id="iuc-publish-button-label">
                    Publicera inlägg
                </span>

            </button>
        </div>

        <?php if ( ! $test_publish_enabled ) : ?>

            <p class="iuc-community__field-help">
                Publicering är ännu inte aktiverad.
            </p>

        <?php endif; ?>
        
    </form>

</dialog>