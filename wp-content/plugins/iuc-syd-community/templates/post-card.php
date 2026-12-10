<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$status_labels = array(
    'active' => 'Aktuell',
    'resolved' => 'Löst',
);

$reply_count = max(
    0,
    (int) $community_post['reply_count']
);

if ( $reply_count === 0 ) {
    $reply_label = 'Visa diskussion';
} elseif ( $reply_count === 1 ) {
    $reply_label = 'Visa 1 svar';
} else {
    $reply_label = 'Visa ' . $reply_count . ' svar';
}

?>

<article class="iuc-community__post-card"
         aria-labelledby="iuc-post-title-<?php echo esc_attr( $community_post['id'] ); ?>">

    <!-- POST ICON -->

    <div class="iuc-community__post-icon">

        <svg width="26"
             height="26"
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

    </div>

    <!-- POST CONTENT -->

    <div class="iuc-community__post-content">

        <div class="iuc-community__post-meta">

            <span class="iuc-community__post-type">

                <?php echo esc_html(
                    $community_post['type_label']
                ); ?>

            </span>

            <?php if ( ! empty( $community_post['company_url'] ) ) : ?>

                <a class="iuc-community__post-company"
                   href="<?php echo esc_url( $community_post['company_url'] ); ?>">

                    <?php echo esc_html(
                        $community_post['company']
                    ); ?>

                </a>

            <?php else : ?>

                <span class="iuc-community__post-company">

                    <?php echo esc_html(
                        $community_post['company']
                    ); ?>

                </span>

            <?php endif; ?>

            <span class="iuc-community__post-date">

                <?php echo esc_html(
                    $community_post['date']
                ); ?>

            </span>

        </div>

        <!-- POST TITLE -->

        <h3 id="iuc-post-title-<?php echo esc_attr( $community_post['id'] ); ?>"
            class="iuc-community__post-title">

            <?php echo esc_html(
                $community_post['title']
            ); ?>

        </h3>

        <!-- POST DESCRIPTION -->

        <p class="iuc-community__post-description">

            <?php echo esc_html(
                $community_post['content']
            ); ?>

        </p>

        <!-- TOPICS -->

        <?php if ( ! empty( $community_post['topics'] ) ) : ?>

            <ul class="iuc-community__post-topics"
                aria-label="Ämnesområden">

                <?php foreach ( $community_post['topics'] as $topic ) : ?>

                    <li class="iuc-community__topic">

                        <?php echo esc_html( $topic ); ?>

                    </li>

                <?php endforeach; ?>

            </ul>

        <?php endif; ?>

    </div>

    <!-- POST ACTIONS -->

    <div class="iuc-community__post-actions">

        <?php if ( isset( $status_labels[ $community_post['status'] ] ) ) : ?>

            <span class="iuc-community__status iuc-community__status--<?php echo esc_attr( $community_post['status'] ); ?>">

                <?php echo esc_html(
                    $status_labels[ $community_post['status'] ]
                ); ?>

            </span>

        <?php endif; ?>

        <?php if ( ! empty( $community_post['discussion_url'] ) ) : ?>

            <a class="iuc-community__reply-btn"
               href="<?php echo esc_url( $community_post['discussion_url'] ); ?>"
               aria-label="<?php echo esc_attr( $reply_label . ': ' . $community_post['title'] ); ?>">

                <?php echo esc_html( $reply_label ); ?>

                <span aria-hidden="true">&rarr;</span>

            </a>

        <?php else : ?>

            <button type="button"
                    class="iuc-community__reply-btn"
                    disabled>

                <?php echo esc_html( $reply_label ); ?>

                <span aria-hidden="true">&rarr;</span>

            </button>

        <?php endif; ?>

    </div>

</article>