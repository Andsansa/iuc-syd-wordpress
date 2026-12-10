<?php
/**
 * Medlemsföretag: kort över de godkända företagen, för inloggade medlemmar.
 *
 * - [iuc_member_companies] visar ett kort per godkänt företag. Det går att
 *   söka (namn, kommun, adress, bransch) och filtrera på bransch.
 * - Ett klick på kortet öppnar företaget (?foretag=ID). Där visas bara
 *   företagsnamn, kommun, adress, webbplats och bransch.
 * - Allt annat om företaget (kontaktpersoner, organisationsnummer, telefon,
 *   e-post, antal anställda, beskrivning och interna anteckningar) visas aldrig
 *   här. Det ser bara företaget självt (Mitt företag) och IUC Syd.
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
 * ID för alla godkända företag, i namnordning.
 */
function iuc_mem_company_ids() {
	$ids = get_posts(
		array(
			'post_type'      => 'iuc_company',
			'post_status'    => 'publish',
			'posts_per_page' => 1000,
			'orderby'        => 'title',
			'order'          => 'ASC',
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
	$fields = iuc_mem_public_fields( $company->ID );
	$back   = remove_query_arg( 'foretag' ) . '#iuc-members';
	$host   = $fields['website'] ? wp_parse_url( $fields['website'], PHP_URL_HOST ) : '';

	ob_start();
	?>
	<section id="iuc-members" class="iuc-members" aria-label="<?php echo esc_attr( $fields['name'] ); ?>">
		<p class="iuc-members-back">
			<a href="<?php echo esc_url( $back ); ?>">&larr; Tillbaka till medlemsföretag</a>
		</p>

		<article class="iuc-members-detail">
			<header>
				<span class="iuc-members-avatar iuc-members-avatar--<?php echo esc_attr( (string) iuc_mem_tone( $company->ID ) ); ?>" aria-hidden="true"><?php echo esc_html( iuc_mem_initials( $fields['name'] ) ); ?></span>
				<div>
					<h2><?php echo esc_html( $fields['name'] ); ?></h2>
					<?php if ( '' !== $fields['industry'] ) : ?>
						<span class="iuc-members-tag"><?php echo esc_html( $fields['industry'] ); ?></span>
					<?php endif; ?>
				</div>
			</header>

			<dl class="iuc-members-facts">
				<dt>Företagsnamn</dt>
				<dd><?php echo esc_html( $fields['name'] ); ?></dd>

				<dt>Kommun</dt>
				<dd><?php echo '' !== $fields['kommun'] ? esc_html( $fields['kommun'] ) : '–'; ?></dd>

				<dt>Adress</dt>
				<dd><?php echo '' !== $fields['address'] ? esc_html( $fields['address'] ) : '–'; ?></dd>

				<dt>Webbplats</dt>
				<dd>
					<?php if ( '' !== $fields['website'] ) : ?>
						<a href="<?php echo esc_url( $fields['website'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $host ? $host : $fields['website'] ); ?></a>
					<?php else : ?>
						–
					<?php endif; ?>
				</dd>

				<dt>Bransch</dt>
				<dd><?php echo '' !== $fields['industry'] ? esc_html( $fields['industry'] ) : '–'; ?></dd>
			</dl>
		</article>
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
	<section id="iuc-members" class="iuc-members" aria-label="Medlemsföretag">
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
			<ul class="iuc-members-grid">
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

			<?php if ( $pages > 1 ) : ?>
				<nav class="iuc-members-pagination" aria-label="Bläddra bland företag">
					<?php if ( $current > 1 ) : ?>
						<a class="iuc-members-page-link" rel="prev" href="<?php echo esc_url( $page_url( $current - 1 ) ); ?>">&larr; Föregående</a>
					<?php else : ?>
						<span class="iuc-members-page-link is-disabled" aria-disabled="true">&larr; Föregående</span>
					<?php endif; ?>

					<span class="iuc-members-page-status">
						Sida <?php echo esc_html( (string) $current ); ?> av <?php echo esc_html( (string) $pages ); ?>
					</span>

					<?php if ( $current < $pages ) : ?>
						<a class="iuc-members-page-link" rel="next" href="<?php echo esc_url( $page_url( $current + 1 ) ); ?>">Nästa &rarr;</a>
					<?php else : ?>
						<span class="iuc-members-page-link is-disabled" aria-disabled="true">Nästa &rarr;</span>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'iuc_member_companies', 'iuc_member_companies_shortcode' );