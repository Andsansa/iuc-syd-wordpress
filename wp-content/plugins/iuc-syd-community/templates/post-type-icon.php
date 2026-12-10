<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

?>

<svg width="26"
     height="26"
     viewBox="0 0 24 24"
     fill="none"
     stroke="currentColor"
     stroke-width="1.8"
     stroke-linecap="round"
     stroke-linejoin="round"
     aria-hidden="true">

    <?php switch ( $post_type ) :

        case 'question': ?>

            <circle cx="12" cy="12" r="10"/>

            <path d="M9.1 9a3 3 0 0 1 5.8 1
                     c0 2-3 3-3 3"/>

            <path d="M12 17h.01"/>

            <?php break; ?>

        <?php case 'challenge': ?>

            <circle cx="12" cy="12" r="10"/>
            <circle cx="12" cy="12" r="6"/>
            <circle cx="12" cy="12" r="2"/>

            <?php break; ?>

        <?php case 'experience': ?>

            <path d="M9 18h6"/>
            <path d="M10 22h4"/>

            <path d="M9 18c0-2-3-3-3-7
                     a6 6 0 0 1 12 0
                     c0 4-3 5-3 7"/>

            <?php break; ?>

        <?php case 'collaboration': ?>

            <circle cx="9" cy="7" r="3"/>
            <circle cx="17" cy="8" r="2.5"/>

            <path d="M3 21v-2a6 6 0 0 1 12 0v2"/>
            <path d="M17 14a5 5 0 0 1 5 5v2"/>

            <?php break; ?>

        <?php case 'ask_iuc': ?>

            <path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.5
                     a8.4 8.4 0 0 1-3.8-.9
                     L3 21l1.9-5.7
                     a8.4 8.4 0 0 1-.9-3.8
                     a8.5 8.5 0 0 1 17 0z"/>

            <path d="M8 11h8"/>
            <path d="M8 15h5"/>

            <?php break; ?>

    <?php endswitch; ?>

</svg>