<?php
/**
 * Medlemsföretag: kort över de godkända företagen, för inloggade medlemmar.
 *
 * - Ett klick på kortet öppnar företaget (?foretag=ID). Där visas samma
 *   företagskort som på Mitt företag (my-company.php), i den vy som andra
 *   medlemmar ska se: företagsuppgifterna och de kontaktpersoner som har
 *   samtycke från både företaget och personen.
 * - Organisationsnummer, antal anställda och interna anteckningar visas aldrig
 *   här. Det ser bara IUC Syd.
 *
 * Usage: [iuc_member_companies]  [iuc_member_companies limit="12"]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Hämta data
 * ------------------------------------------------------------------ */

/**
 * ID för alla godkända företag, nyaste först.
 */
function iuc_mem_company_ids() {
	$ids = get_posts(
		array(
			'post_type'      => 'iuc_company',
			'post_status'    => 'publish',
			'posts_per_page' => 1000,
			// ÄNDRAT: nyaste företaget först (tidigare namnordning).
			'orderby'        => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	if ( $ids ) {
		update_meta_cache( 'post', $ids );
	}

	return array_map( 'intval', $ids );
}

/**
 * De uppgifter om ett företag som får visas för andra medlemmar. Inga andra
 * uppgifter lämnas ut härifrån.
 */
function iuc_mem_public_fields( $company_id ) {
	$get = static function ( $key ) use ( $company_id ) {
		return trim( (string) get_post_meta( $company_id, $key, true ) );
	};

	$address = trim( $get( 'iuc_address' ) . ', ' . trim( $get( 'iuc_postcode' ) . ' ' . $get( 'iuc_city' ) ), ', ' );

	return array(
		'name'     => get_the_title( $company_id ),
		'kommun'   => $get( 'iuc_kommun' ),
		'address'  => $address,
		'website'  => $get( 'iuc_website' ),
		'industry' => $get( 'iuc_industry' ),
	);
}

/**
 * Initialer till runda märket på kortet.
 */
function iuc_mem_initials( $name ) {
	$initials = '';

	foreach ( array_slice( preg_split( '/\s+/', trim( $name ) ), 0, 2 ) as $part ) {
		$initials .= mb_strtoupper( mb_substr( $part, 0, 1 ) );
	}

	return $initials;
}

/**
 * Färgvariant (0-2) för märket, så att korten inte ser likadana ut.
 */
function iuc_mem_tone( $company_id ) {
	return (int) $company_id % 3;
}

function iuc_mem_detail_url( $company_id ) {
	return add_query_arg( 'foretag', (int) $company_id, remove_query_arg( 'foretag' ) ) . '#iuc-members';
}

/**
 * Stämmer företaget med sökordet? Alla ord måste finnas någonstans i namn,
 * kommun, adress eller bransch.
 */
function iuc_mem_matches( $company_id, array $terms ) {
	$f   = iuc_mem_public_fields( $company_id );
	$hay = mb_strtolower( implode( ' ', array( $f['name'], $f['kommun'], $f['address'], $f['industry'] ) ) );

	foreach ( $terms as $term ) {
		if ( false === mb_strpos( $hay, $term ) ) {
			return false;
		}
	}

	return true;
}

/* ------------------------------------------------------------------
 * Vy: ett företag
 * ------------------------------------------------------------------ */

function iuc_mem_render_detail( $company ) {
	$back = remove_query_arg( 'foretag' ) . '#iuc-members';

	// Samma kort och samma CSS som Mitt företag, så att det bara finns ett
	// företagskort i portalen.
	$path = IUC_PORTAL_FEATURES_PATH . 'assets/my-company.css';

	wp_enqueue_style(
		'iuc-my-company',
		IUC_PORTAL_FEATURES_URL . 'assets/my-company.css',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1.0.0'
	);

	// Bara kontaktpersoner som IUC Syd har godkänt och som har samtycke från
	// både företaget och personen.
	$contact_persons = array_filter(
		iuc_mc_get_contact_persons( $company->ID ),
		'iuc_mc_is_visible_to_members'
	);

	ob_start();
	?>
	<section id="iuc-members" class="mf-page alignwide" aria-label="<?php echo esc_attr( $company->post_title ); ?>">
		<div class="mf-container">
			<header class="mf-page-header">
				<div>
					<h1 class="mf-page-title">Företagskort</h1>
					<p class="mf-page-intro">
						Företagsuppgifterna och de kontaktpersoner som har samtycke från både företaget och personen.
					</p>
				</div>
				<a class="mf-button-quiet" href="<?php echo esc_url( $back ); ?>">Tillbaka till medlemsföretag</a>
			</header>

			<div class="mf-preview">
				<?php iuc_mc_render_company_card( $company, false ); ?>
				<?php iuc_mc_render_member_preview( $contact_persons ); ?>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/* ------------------------------------------------------------------
 * Vy: kortlistan
 * ------------------------------------------------------------------ */

function iuc_member_companies_shortcode( $atts ) {
	if ( ! is_user_logged_in() ) {
		return sprintf(
			'<p><a href="%s">%s</a></p>',
			esc_url( wp_login_url( get_permalink() ) ),
			esc_html__( 'Logga in för att se medlemsföretagen.', 'iuc-portal' )
		);
	}

	$atts     = shortcode_atts( array( 'limit' => 12 ), $atts, 'iuc_member_companies' );
	$per_page = max( 1, min( 48, absint( $atts['limit'] ) ) );

	$path = IUC_PORTAL_FEATURES_PATH . 'assets/member-companies.css';

	wp_enqueue_style(
		'iuc-syd-members',
		IUC_PORTAL_FEATURES_URL . 'assets/member-companies.css',
		array(),
		file_exists( $path ) ? (string) filemtime( $path ) : '1.0.0'
	);

	// ÄNDRAT: laddar fler företag automatiskt när medlemmen scrollar. Skriptet är
	// inbäddat här, så ingen separat JS-fil behöver laddas upp.
	wp_register_script( 'iuc-syd-members-scroll', false, array(), '1.1.0', true );
	wp_enqueue_script( 'iuc-syd-members-scroll' );
	wp_add_inline_script(
		'iuc-syd-members-scroll',
		<<<'JS'
(function () {
  var root = document.getElementById("iuc-members");
  var list = root && root.querySelector(".iuc-members-grid");
  if (!list || !("IntersectionObserver" in window)) return;

  var next = list.getAttribute("data-next");
  if (!next) return;

  var loading = false;

  var sentinel = document.createElement("div");
  sentinel.className = "iuc-members-more";
  sentinel.innerHTML = '<span class="iuc-members-spinner" hidden></span>';
  list.after(sentinel);
  var spinner = sentinel.querySelector(".iuc-members-spinner");

  var observer = new IntersectionObserver(
    function (entries) {
      if (entries.some(function (e) { return e.isIntersecting; })) loadMore();
    },
    { rootMargin: "600px 0px" }
  );

  function recheck() {
    observer.unobserve(sentinel);
    observer.observe(sentinel);
  }

  function loadMore() {
    if (loading || !next) return;
    loading = true;
    spinner.hidden = false;

    fetch(next, { credentials: "same-origin" })
      .then(function (res) {
        if (!res.ok) throw new Error(res.status);
        return res.text();
      })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, "text/html");
        var newList = doc.querySelector("#iuc-members .iuc-members-grid");
        if (!newList) throw new Error("no list");

        Array.prototype.slice.call(newList.children).forEach(function (card, i) {
          card.classList.add("is-new");
          card.style.animationDelay = i * 60 + "ms";
          list.appendChild(card);
        });

        next = newList.getAttribute("data-next");
        spinner.hidden = true;
        loading = false;

        if (next) {
          recheck();
        } else {
          observer.disconnect();
          sentinel.remove();
        }
      })
      .catch(function () {
        spinner.hidden = true;
        loading = false;
        setTimeout(recheck, 3000);
      });
  }

  observer.observe(sentinel);
})();
JS
	);

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only search, filter and paging.
	$detail_id = isset( $_GET['foretag'] ) ? absint( $_GET['foretag'] ) : 0;
	$bransch   = isset( $_GET['bransch'] ) ? sanitize_text_field( wp_unslash( $_GET['bransch'] ) ) : '';
	$sok       = isset( $_GET['sok'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['sok'] ) ), 0, 100 ) : '';
	$requested = isset( $_GET['sida'] ) ? absint( $_GET['sida'] ) : 1;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	// One company on its own. Only approved companies can be opened.
	if ( $detail_id ) {
		$company = get_post( $detail_id );

		if ( $company && 'iuc_company' === $company->post_type && 'publish' === $company->post_status ) {
			return iuc_mem_render_detail( $company );
		}
	}

	// Industries to filter on, and the industry of every company.
	$ids        = iuc_mem_company_ids();
	$industries = array();
	$by_company = array();

	foreach ( $ids as $id ) {
		$industry = trim( (string) get_post_meta( $id, 'iuc_industry', true ) );
		$key      = mb_strtolower( $industry );

		if ( '' !== $industry && ! isset( $industries[ $key ] ) ) {
			$industries[ $key ] = $industry;
		}

		$by_company[ $id ] = $key;
	}

	natcasesort( $industries );

	$selected = mb_strtolower( $bransch );

	if ( ! isset( $industries[ $selected ] ) ) {
		$selected = '';
	}

	if ( '' !== $selected ) {
		$ids = array_keys(
			array_filter(
				$by_company,
				static function ( $key ) use ( $selected ) {
					return $key === $selected;
				}
			)
		);
	}

	// Search.
	$terms = preg_split( '/\s+/', mb_strtolower( $sok ), -1, PREG_SPLIT_NO_EMPTY );

	if ( $terms ) {
		$ids = array_values(
			array_filter(
				$ids,
				static function ( $id ) use ( $terms ) {
					return iuc_mem_matches( $id, $terms );
				}
			)
		);
	}

	$total   = count( $ids );
	$pages   = max( 1, (int) ceil( $total / $per_page ) );
	$current = max( 1, min( $pages, $requested ) );
	$items   = array_slice( $ids, ( $current - 1 ) * $per_page, $per_page );

	$all_url   = remove_query_arg( array( 'bransch', 'sida', 'foretag' ) ) . '#iuc-members';
	$clear_url = remove_query_arg( array( 'sok', 'sida', 'foretag' ) ) . '#iuc-members';
	$reset_url = remove_query_arg( array( 'sok', 'bransch', 'sida', 'foretag' ) ) . '#iuc-members';
	$page_url  = static function ( $page ) {
		$url = remove_query_arg( array( 'sida', 'foretag' ) );

		if ( $page > 1 ) {
			$url = add_query_arg( 'sida', $page, $url );
		}

		return $url . '#iuc-members';
	};

	if ( 1 === $total ) {
		$count_text = '1 företag';
	} else {
		$count_text = $total . ' företag';
	}

	if ( '' !== $sok ) {
		$count_text .= ' för ”' . $sok . '”';
	}

	ob_start();
	?>
	<section id="iuc-members" class="iuc-members alignwide" aria-label="Medlemsföretag"><?php /* ÄNDRAT: alignwide, som Nyheter & event. */ ?>
		<p class="iuc-members-lead">
			Företagen som är medlemmar i IUC Syd. Sök eller välj ett kort för att se mer om företaget.
		</p>

		<div class="iuc-members-toolbar">
			<form class="iuc-members-search" method="get" action="<?php echo esc_url( get_permalink() . '#iuc-members' ); ?>" role="search">
				<?php if ( ! get_option( 'permalink_structure' ) && get_the_ID() ) : ?>
					<input type="hidden" name="page_id" value="<?php echo esc_attr( (string) get_the_ID() ); ?>">
				<?php endif; ?>
				<?php if ( '' !== $selected ) : ?>
					<input type="hidden" name="bransch" value="<?php echo esc_attr( $industries[ $selected ] ); ?>">
				<?php endif; ?>

				<label class="iuc-members-visually-hidden" for="iuc-members-sok">Sök medlemsföretag</label>
				<span class="iuc-members-search__field">
					<svg class="iuc-members-search__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M15.5 15.5 21 21" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
					<input id="iuc-members-sok" type="search" name="sok" value="<?php echo esc_attr( $sok ); ?>" placeholder="Sök på namn, kommun eller bransch" maxlength="100" autocomplete="off">
				</span>
				<button type="submit" class="iuc-members-search__button">Sök</button>
			</form>

			<?php if ( $industries ) : ?>
				<nav class="iuc-members-filter" aria-label="Filtrera på bransch">
					<a href="<?php echo esc_url( $all_url ); ?>" <?php echo '' === $selected ? 'aria-current="true" class="is-active"' : ''; ?>>Alla branscher</a>
					<?php foreach ( $industries as $key => $label ) : ?>
						<a
							href="<?php echo esc_url( add_query_arg( 'bransch', $label, remove_query_arg( array( 'sida', 'foretag' ) ) ) . '#iuc-members' ); ?>"
							<?php echo (string) $key === $selected ? 'aria-current="true" class="is-active"' : ''; ?>
						><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>

		<p class="iuc-members-count" role="status">
			<?php echo esc_html( $count_text ); ?>
			<?php if ( '' !== $sok || '' !== $selected ) : ?>
				<a class="iuc-members-reset" href="<?php echo esc_url( $reset_url ); ?>">Rensa sökning och filter</a>
			<?php endif; ?>
		</p>

		<?php if ( ! $items ) : ?>
			<div class="iuc-members-empty">
				<p><strong>Inga företag matchar.</strong></p>
				<p>
					Prova ett annat sökord
					<?php if ( '' !== $selected ) : ?>
						eller <a href="<?php echo esc_url( $all_url ); ?>">visa alla branscher</a>.
					<?php elseif ( '' !== $sok ) : ?>
						eller <a href="<?php echo esc_url( $clear_url ); ?>">visa alla företag</a>.
					<?php else : ?>
						senare. Det finns inga godkända företag ännu.
					<?php endif; ?>
				</p>
			</div>
		<?php else : ?>
			<?php /* ÄNDRAT: data-next pekar på nästa sida. Skriptet använder den för att ladda fler företag. */ ?>
			<ul class="iuc-members-grid" aria-live="polite"<?php echo $current < $pages ? ' data-next="' . esc_url( add_query_arg( 'sida', $current + 1, remove_query_arg( array( 'sida', 'foretag' ) ) ) ) . '"' : ''; ?>>
				<?php foreach ( $items as $id ) : ?>
					<?php $fields = iuc_mem_public_fields( $id ); ?>
					<li class="iuc-members-card">
						<span class="iuc-members-avatar iuc-members-avatar--<?php echo esc_attr( (string) iuc_mem_tone( $id ) ); ?>" aria-hidden="true"><?php echo esc_html( iuc_mem_initials( $fields['name'] ) ); ?></span>
						<h2>
							<a class="iuc-members-card__link" href="<?php echo esc_url( iuc_mem_detail_url( $id ) ); ?>"><?php echo esc_html( $fields['name'] ); ?></a>
						</h2>
						<?php if ( '' !== $fields['kommun'] ) : ?>
							<p class="iuc-members-card__place"><?php echo esc_html( $fields['kommun'] ); ?></p>
						<?php endif; ?>
						<div class="iuc-members-card__foot">
							<?php if ( '' !== $fields['industry'] ) : ?>
								<span class="iuc-members-tag"><?php echo esc_html( $fields['industry'] ); ?></span>
							<?php endif; ?>
							<span class="iuc-members-card__more" aria-hidden="true">Visa företag</span>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $current < $pages ) : ?>
				<?php /* ÄNDRAT: ingen sidnumrering. Bara en länk för den som har JavaScript avstängt. */ ?>
				<noscript>
					<p><a class="iuc-members-page-link" rel="next" href="<?php echo esc_url( $page_url( $current + 1 ) ); ?>">Visa fler företag</a></p>
				</noscript>
			<?php endif; ?>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'iuc_member_companies', 'iuc_member_companies_shortcode' );