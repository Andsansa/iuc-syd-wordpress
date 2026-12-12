<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<div class="iuc-portal-wrapper">

	<?php
	if ( function_exists( 'iuc_layout_render_header' ) ) {
		iuc_layout_render_header();
	}
	?>


	<!-- HERO / VÄLKOMST- & SNABBSÖKSSEKTION -->
	<section class="iuc-hero">
		<div class="iuc-container iuc-hero__grid">
			<div class="iuc-hero__content">
				<span class="iuc-eyebrow">VÄLKOMMEN TILLBAKA, <?php echo esc_html( mb_strtoupper( $data['first_name'] ) ); ?></span>
				<h1 class="iuc-hero__title">
					Välkommen till medlemsportalen
				</h1>

				<p class="iuc-hero__lead">
					Ta del av nyheter och aktiviteter från IUC Syd,
					utbyt erfarenheter och hitta nya samarbeten
					med andra medlemsföretag.
				</p>

				<!-- Snabbsök bland inlägg i nätverket: söker i hela forumet -->
				<?php if ( ! empty( $data['urls']['network'] ) ) : ?>
					<form class="iuc-global-search" role="search" method="get" action="<?php echo esc_url( $data['urls']['network'] ); ?>">
						<?php if ( ! get_option( 'permalink_structure' ) ) : ?>
							<input type="hidden" name="page_id" value="<?php echo esc_attr( (string) url_to_postid( $data['urls']['network'] ) ); ?>">
						<?php endif; ?>

						<label for="iuc-global-search-input" class="screen-reader-text">
							Sök bland inlägg i nätverket
						</label>

						<input
							type="search"
							id="iuc-global-search-input"
							name="iuc_q"
							class="iuc-global-search__input"
							placeholder="Sök bland inlägg i nätverket..."
						>

						<button type="submit" class="iuc-btn iuc-btn--light">
							Sök
						</button>
					</form>
				<?php endif; ?>
			</div>

		</div>
	</section>

	<!-- HUVUDINNEHÅLL: inläggen först, sedan nyheter, event och resten -->
	<main class="iuc-container iuc-home">

		<!-- 1. NÄTVERK & FORUM -->
		<section class="iuc-col-network iuc-home__forum" id="natverk-forum" aria-labelledby="heading-natverk">
			<div class="iuc-section-banner iuc-section-banner--network">
				<div>
					<span class="iuc-sender-tag iuc-sender-tag--member">INNEHÅLL FRÅN MEDLEMMAR</span>
					<h2 id="heading-natverk">Senaste i Nätverk &amp; Forum</h2>
				</div>

				<?php if ( $data['can_publish'] && ! empty( $data['urls']['new_post'] ) ) : ?>
					<a href="<?php echo esc_url( $data['urls']['new_post'] ); ?>" class="iuc-btn iuc-btn--petrol-drivkraft">
						+ Skriv inlägg
					</a>
				<?php endif; ?>
			</div>

			<p class="iuc-section-description">
				Här kan medlemsföretag utbyta erfarenheter, ställa frågor och hitta nya samarbeten.
			</p>

			<?php if ( ! empty( $data['amnen'] ) ) : ?>
				<div class="iuc-filter-bar" aria-label="Filtrera inlägg efter ämne">
					<div class="iuc-filter-bar__top">
						<span class="iuc-filter-label">Filtrera på ämne:</span>
						<button type="button" id="iuc-clear-filters" class="iuc-clear-btn" hidden>
							Rensa filter &times;
						</button>
					</div>
					<div class="iuc-chip-group">
						<button type="button" class="iuc-chip is-active" data-filter-topic="all" aria-pressed="true">Alla ämnen</button>
						<?php foreach ( $data['amnen'] as $amne ) : ?>
							<button type="button" class="iuc-chip" data-filter-topic="<?php echo esc_attr( mb_strtolower( $amne ) ); ?>" aria-pressed="false">
								<?php echo esc_html( $amne ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<p id="iuc-search-results" class="iuc-search-results" role="status" aria-live="polite"></p>

			<?php if ( empty( $data['forum_posts'] ) ) : ?>
				<div class="iuc-empty-state">
					<p><strong>Inga inlägg ännu.</strong></p>
					<p>Bli först att ställa en fråga eller dela en erfarenhet med de andra medlemsföretagen.</p>
				</div>
			<?php else : ?>
				<div class="iuc-feed" id="iuc-forum-feed">
					<?php foreach ( $data['forum_posts'] as $post ) : ?>
						<?php
						$iuc_reply = false;

						foreach ( $post['comments'] as $comment ) {
							$iuc_reply = $iuc_reply || $comment['is_iuc'];
						}

						$post_url = $post['discussion_url'];

						if ( $post_url ) {
							$post_url = add_query_arg( 'iuc_open', (int) $post['id'], strtok( $post_url, '#' ) ) . '#iuc-post-' . (int) $post['id'];
						}
						?>
						<article class="iuc-post-card" data-topics="<?php echo esc_attr( implode( '|', array_map( 'mb_strtolower', $post['topics'] ) ) ); ?>">
							<header class="iuc-post-card__header">
								<div class="iuc-post-author">
									<span class="iuc-avatar iuc-avatar--petrol" aria-hidden="true"><?php echo esc_html( $post['initials'] ); ?></span>
									<div>
										<?php if ( $post['author'] !== '' ) : ?>
											<strong><?php echo esc_html( $post['author'] ); ?></strong>
										<?php endif; ?>
										<?php if ( ! empty( $post['company_url'] ) ) : ?>
											<!-- Klickbar länk direkt till företagskortet -->
											<a href="<?php echo esc_url( $post['company_url'] ); ?>" class="iuc-company-link" title="Visa företagskortet">
												<?php echo esc_html( $post['company'] ); ?>
											</a>
										<?php else : ?>
											<span class="iuc-company-name"><?php echo esc_html( $post['company'] ); ?></span>
										<?php endif; ?>
									</div>
								</div>
								<span class="iuc-post-time"><?php echo esc_html( $post['date'] ); ?></span>
							</header>

							<div class="iuc-post-tags">
								<span class="iuc-tag iuc-tag--type"><?php echo esc_html( $post['type_label'] ); ?></span>
								<?php foreach ( $post['topics'] as $topic ) : ?>
									<span class="iuc-tag iuc-tag--topic"><?php echo esc_html( $topic ); ?></span>
								<?php endforeach; ?>
								<?php if ( $iuc_reply ) : ?>
									<span class="iuc-tag iuc-tag--iuc-answered">Besvarad av IUC Syd</span>
								<?php endif; ?>
							</div>

							<h3 class="iuc-post-card__title">
								<?php if ( $post_url ) : ?>
									<a href="<?php echo esc_url( $post_url ); ?>"><?php echo esc_html( $post['title'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $post['title'] ); ?>
								<?php endif; ?>
							</h3>

							<p class="iuc-post-card__body"><?php echo esc_html( wp_trim_words( $post['content'], 40 ) ); ?></p>

							<div class="iuc-comments-section">
								<?php if ( ! empty( $post['comments'] ) ) : ?>
									<button
										type="button"
										class="iuc-toggle-comments"
										aria-expanded="false"
										aria-controls="comments-<?php echo esc_attr( $post['id'] ); ?>"
										data-target="comments-<?php echo esc_attr( $post['id'] ); ?>"
									>
										Visa <?php echo (int) $post['reply_count']; ?> <?php echo 1 === (int) $post['reply_count'] ? 'kommentar' : 'kommentarer'; ?>
									</button>

									<div id="comments-<?php echo esc_attr( $post['id'] ); ?>" class="iuc-comments-list" hidden>
										<?php foreach ( $post['comments'] as $comment ) : ?>
											<div class="iuc-comment <?php echo $comment['is_iuc'] ? 'is-iuc-comment' : ''; ?>">
												<div class="iuc-comment__head">
													<strong><?php echo esc_html( $comment['author'] ); ?></strong>
													<?php if ( $comment['company'] !== '' ) : ?>
														<span>· <?php echo esc_html( $comment['company'] ); ?></span>
													<?php endif; ?>
												</div>
												<p><?php echo esc_html( wp_trim_words( $comment['text'], 40 ) ); ?></p>
											</div>
										<?php endforeach; ?>
									</div>
								<?php else : ?>
									<span class="iuc-muted">Inga kommentarer ännu.</span>
								<?php endif; ?>

								<?php if ( $post_url ) : ?>
									<a class="iuc-text-link iuc-post-card__reply" href="<?php echo esc_url( $post_url ); ?>">
										Läs och kommentera &rarr;
									</a>
								<?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $data['urls']['network'] ) ) : ?>
				<p class="iuc-home__more">
					<a href="<?php echo esc_url( $data['urls']['network'] ); ?>" class="iuc-btn iuc-btn--outline-petrol">
						Visa alla inlägg i Nätverk &amp; Forum &rarr;
					</a>
				</p>
			<?php endif; ?>
		</section>

		<!-- 2. FRÅN IUC SYD, NYA MEDLEMSFÖRETAG OCH PRIVAT KONTAKT -->
		<div class="iuc-main-grid">

			<!-- VÄNSTER SPALT: FRÅN IUC SYD (Officiell avsändare i Petrol & Syre) -->
			<section class="iuc-col-iuc" aria-labelledby="heading-fran-iuc">
				<div class="iuc-section-banner iuc-section-banner--iuc">
					<div>
						<span class="iuc-sender-tag iuc-sender-tag--iuc">OFFICIELL INFORMATION</span>
						<h2 id="heading-fran-iuc">Från IUC Syd</h2>
					</div>
					<span class="iuc-section-banner__sub">
						Nyheter och event
					</span>
				</div>

				<p class="iuc-section-description">
					Här publicerar IUC Syd officiell information,
					aktuella aktiviteter och möjligheter för ert medlemsföretag.
				</p>

				<!-- Fäst överst -->
				<article class="iuc-card iuc-card--featured">
					<?php if ( ! empty( $data['featured_iuc']['image'] ) ) : ?>
						<div class="iuc-card__media">
							<img
								src="<?php echo esc_url( $data['featured_iuc']['image'] ); ?>"
								alt="<?php echo esc_attr( $data['featured_iuc']['title'] ); ?>"
								class="iuc-card__image"
								loading="lazy"
							>
						</div>
					<?php endif; ?>

					<div class="iuc-card__meta">
						<span class="iuc-badge iuc-badge--petrol"><?php echo esc_html( $data['featured_iuc']['badge'] ); ?></span>
						<?php if ( $data['featured_iuc']['deadline'] ) : ?>
							<span class="iuc-deadline"><?php echo esc_html( $data['featured_iuc']['deadline'] ); ?></span>
						<?php endif; ?>
					</div>
					<h3><?php echo esc_html( $data['featured_iuc']['title'] ); ?></h3>
					<p><?php echo esc_html( $data['featured_iuc']['excerpt'] ); ?></p>
					<a href="<?php echo esc_url( $data['featured_iuc']['cta_url'] ); ?>" class="iuc-btn iuc-btn--petrol-drivkraft">
						<?php echo esc_html( $data['featured_iuc']['cta_text'] ); ?>
					</a>
				</article>

				<!-- Aktuellt & Event -->
				<div class="iuc-card iuc-card--syre" id="aktuellt-event">
					<div class="iuc-card__header">
						<h3>Fler kommande event</h3>
						<a href="<?php echo esc_url( $data['urls']['news'] ); ?>" class="iuc-text-link">Alla event &rarr;</a>
					</div>
					<ul class="iuc-event-list">
						<?php if ( empty( $data['events'] ) ) : ?>
							<li class="iuc-muted">
								Inga ytterligare event att visa just nu.
							</li>
						<?php endif; ?>
						<?php foreach ( $data['events'] as $event ) : ?>
							<li class="iuc-event-item" data-topic="<?php echo esc_attr( $event['topic'] ); ?>">
								<div class="iuc-date-box" aria-hidden="true">
									<strong><?php echo esc_html( $event['day'] ); ?></strong>
									<span><?php echo esc_html( $event['month'] ); ?></span>
								</div>
								<div class="iuc-event-item__info">
									<?php if ( $event['topic'] ) : ?><span class="iuc-topic-pill"><?php echo esc_html( $event['topic'] ); ?></span><?php endif; ?>
									<h4><?php echo esc_html( $event['title'] ); ?></h4>
									<p class="iuc-muted">
										<?php if ( ! empty( $event['location'] ) ) : ?>
											<?php echo esc_html( $event['location'] ); ?>
										<?php else : ?>
											Plats meddelas senare.
										<?php endif; ?>
									</p>
								</div>
								<a href="<?php echo esc_url( $event['url'] ); ?>" class="iuc-btn iuc-btn--petrol-drivkraft iuc-btn--small">
									Anmäl
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>

				<!-- Medlemsnyheter -->
				<div class="iuc-card">
					<div class="iuc-card__header">
						<h3>Senaste nyheter från IUC Syd</h3>
						<a href="<?php echo esc_url( $data['urls']['news'] ); ?>" class="iuc-text-link">Alla nyheter &rarr;</a>
					</div>
					<ul class="iuc-news-list">
						<?php if ( empty( $data['news_items'] ) ) : ?>
							<li class="iuc-muted">
								Det finns inga publicerade nyheter just nu.
							</li>
						<?php endif; ?>

						<?php foreach ( $data['news_items'] as $news ) : ?>
							<li class="iuc-news-item">
								<time class="iuc-news-item__date"><?php echo esc_html( $news['date'] ); ?></time>
								<div>
									<h4><a href="<?php echo esc_url( $news['url'] ); ?>"><?php echo esc_html( $news['title'] ); ?></a></h4>
									<p><?php echo esc_html( $news['excerpt'] ); ?></p>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>


			<!-- HÖGER SPALT: NYA MEDLEMSFÖRETAG OCH PRIVAT KONTAKT -->
			<div class="iuc-dashboard-side">

				<!-- Välkomna nya medlemsföretag -->
				<section
					class="iuc-card iuc-card--syre"
					id="medlemsforetag"
					aria-labelledby="heading-medlemsforetag"
				>
					<div class="iuc-card__header">
						<h2 id="heading-medlemsforetag" class="iuc-standalone-heading">
							Nya medlemsföretag
						</h2>
						<a href="<?php echo esc_url( $data['urls']['members'] ); ?>" class="iuc-text-link">Alla medlemsföretag &rarr;</a>
					</div>
					<ul class="iuc-member-list">
						<?php if ( empty( $data['new_members'] ) ) : ?>
							<li class="iuc-empty-state">
								Det finns inga nya medlemsföretag att visa just nu.
							</li>
						<?php endif; ?>
						<?php foreach ( $data['new_members'] as $member ) : ?>
							<li class="iuc-member-item<?php echo '#' !== $member['url'] ? ' is-clickable' : ''; ?>">
								<span class="iuc-avatar iuc-avatar--petrol" aria-hidden="true"><?php echo esc_html( $member['initials'] ); ?></span>
								<div class="iuc-member-item__info">
									<?php if ( '#' !== $member['url'] ) : ?>
										<!-- Länken täcker hela raden, så att hela företaget är klickbart -->
										<a href="<?php echo esc_url( $member['url'] ); ?>" class="iuc-member-item__link">
											<?php echo esc_html( $member['name'] ); ?>
										</a>
									<?php else : ?>
										<strong><?php echo esc_html( $member['name'] ); ?></strong>
									<?php endif; ?>
									<?php if ( $member['city'] || $member['industry'] ) : ?>
										<span class="iuc-muted"><?php echo esc_html( implode( ' · ', array_filter( array( $member['city'], $member['industry'] ) ) ) ); ?></span>
									<?php endif; ?>
								</div>
								<?php if ( '#' !== $member['url'] ) : ?>
									<span class="iuc-member-item__more" aria-hidden="true">Visa kort &rarr;</span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>

				<!-- Personlig kontakt med IUC Syd -->
				<section
					class="iuc-card iuc-card--syre"
					id="personlig-kontakt"
					aria-labelledby="heading-personlig-kontakt"
				>
					<h2 id="heading-personlig-kontakt" class="iuc-standalone-heading">
						Privat kontakt med IUC Syd
					</h2>

					<p>
						Vill ni diskutera en utmaning konfidentiellt innan ni delar den öppet?
						Skicka ett personligt ärende – endast IUC Syds rådgivare ser meddelandet.
					</p>

					<?php if (
						! empty( $data['urls']['contact'] ) &&
						$data['urls']['contact'] !== '#'
					) : ?>

						<a
							href="<?php echo esc_url( $data['urls']['contact'] ); ?>"
							class="iuc-btn iuc-btn--petrol"
						>
							Skicka personligt meddelande till IUC Syd
						</a>

					<?php else : ?>

						<p class="iuc-empty-state">
							Funktionen för privat kontakt är inte tillgänglig just nu.
						</p>

					<?php endif; ?>
				</section>
			</div>
		</div>

	</main>

	<?php
	if ( function_exists( 'iuc_layout_render_footer' ) ) {
		iuc_layout_render_footer();
	}
	?>

	<!-- SYSTEMFEEDBACK / TOAST (efterfrågat i användartesterna) -->
	<div id="iuc-toast" class="iuc-toast" role="status" aria-live="polite" hidden></div>

</div>