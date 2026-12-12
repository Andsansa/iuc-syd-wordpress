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
    $reply_label = 'Svara';
} elseif ( $reply_count === 1 ) {
    $reply_label = '1 svar';
} else {
    $reply_label = $reply_count . ' svar';
}

$post_id = (int) $community_post['id'];

$action_url = admin_url( 'admin-post.php' );

// Open the replies straight away when the member has just replied here.
$open_replies = (int) iuc_community_get_parameter( 'iuc_open', '0' ) === $post_id;

$is_saved = ! empty( $community_post['is_saved'] );

?>

<article id="iuc-post-<?php echo esc_attr( $post_id ); ?>"
         class="iuc-community__post-card<?php echo ! empty( $community_post['is_iuc'] ) ? ' is-from-iuc' : ''; ?>"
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

            <?php if ( ! empty( $community_post['author'] ) ) : ?>

                <span class="iuc-community__post-author">

                    <?php echo esc_html( $community_post['author'] ); ?>

                </span>

            <?php endif; ?>

            <?php if ( ! empty( $community_post['company_url'] ) ) : ?>

                <a class="iuc-community__post-company"
                   href="<?php echo esc_url( $community_post['company_url'] ); ?>"
                   title="Visa företagskortet för <?php echo esc_attr( $community_post['company'] ); ?>">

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

        <?php // No whitespace inside the paragraph: it keeps line breaks (white-space: pre-line). ?>
        <p class="iuc-community__post-description"><?php echo esc_html( $community_post['content'] ); ?></p>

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

        <form class="iuc-community__save-form"
              method="post"
              action="<?php echo esc_url( $action_url ); ?>">

            <input type="hidden" name="action" value="iuc_community_toggle_save">
            <input type="hidden" name="iuc_activity_id" value="<?php echo esc_attr( $post_id ); ?>">
            <input type="hidden" name="iuc_save_nonce" value="<?php echo esc_attr( wp_create_nonce( 'iuc_community_save_' . $post_id ) ); ?>">
            <?php wp_referer_field(); ?>

            <button type="submit"
                    class="iuc-community__save-btn<?php echo $is_saved ? ' is-saved' : ''; ?>"
                    aria-pressed="<?php echo $is_saved ? 'true' : 'false'; ?>">

                <svg width="18" height="18" viewBox="0 0 24 24"
                     fill="<?php echo $is_saved ? 'currentColor' : 'none'; ?>"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                </svg>

                <?php echo $is_saved ? 'Sparat' : 'Spara'; ?>

            </button>

        </form>

    </div>

    <!-- Repliker -->

    <details class="iuc-community__replies"<?php echo $open_replies ? ' open' : ''; ?>>

        <summary class="iuc-community__reply-btn">

            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round"
                 aria-hidden="true">
                <path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 1 1 16.1-3.8z"/>
            </svg>

            <span class="iuc-community__reply-label">
                <?php echo esc_html( $reply_label ); ?>
            </span>

            <span class="screen-reader-text">
                till <?php echo esc_html( $community_post['title'] ); ?>
            </span>

        </summary>

        <div class="iuc-community__replies-body">

            <?php if ( ! empty( $community_post['comments'] ) ) : ?>

                <ol class="iuc-community__comment-list">

                    <?php foreach ( $community_post['comments'] as $comment ) : ?>

                        <li class="iuc-community__comment<?php echo $comment['is_iuc'] ? ' is-iuc' : ''; ?><?php echo $comment['depth'] > 0 ? ' is-nested' : ''; ?>"
                            id="iuc-comment-<?php echo esc_attr( $comment['id'] ); ?>">

                            <div class="iuc-community__comment-head">

                                <strong><?php echo esc_html( $comment['author'] ); ?></strong>

                                <?php if ( ! empty( $comment['company_url'] ) ) : ?>

                                    <a href="<?php echo esc_url( $comment['company_url'] ); ?>">
                                        <?php echo esc_html( $comment['company'] ); ?>
                                    </a>

                                <?php elseif ( $comment['company'] !== '' ) : ?>

                                    <span><?php echo esc_html( $comment['company'] ); ?></span>

                                <?php endif; ?>

                                <time><?php echo esc_html( $comment['date'] ); ?></time>

                            </div>

                            <p><?php echo nl2br( esc_html( $comment['text'] ) ); ?></p>

                        </li>

                    <?php endforeach; ?>

                </ol>

            <?php else : ?>

                <p class="iuc-community__no-replies">
                    Inga svar ännu. Bli först att svara.
                </p>

            <?php endif; ?>

            <form class="iuc-community__comment-form"
                  method="post"
                  action="<?php echo esc_url( $action_url ); ?>">

                <input type="hidden" name="action" value="iuc_community_add_comment">
                <input type="hidden" name="iuc_activity_id" value="<?php echo esc_attr( $post_id ); ?>">
                <input type="hidden" name="iuc_comment_nonce" value="<?php echo esc_attr( wp_create_nonce( 'iuc_community_comment_' . $post_id ) ); ?>">
                <?php wp_referer_field(); ?>

                <label for="iuc-comment-<?php echo esc_attr( $post_id ); ?>-text">
                    Skriv ett svar
                </label>

                <textarea id="iuc-comment-<?php echo esc_attr( $post_id ); ?>-text"
                          name="iuc_comment"
                          rows="3"
                          maxlength="3000"
                          required
                          placeholder="Dela en erfarenhet, ställ en följdfråga eller föreslå ett samarbete..."></textarea>

                <div class="iuc-community__comment-actions">

                    <span class="iuc-community__comment-help">
                        Svaret visas för alla godkända medlemmar.
                    </span>

                    <button type="submit" class="iuc-community__comment-submit">
                        Publicera svar
                    </button>

                </div>

            </form>

        </div>

    </details>

</article>
