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
				

				<!-- Snabbsök bland inlägg i nätverket -->
				<form class="iuc-global-search" role="search" onsubmit="return false;">

					<label for="iuc-global-search-input" class="screen-reader-text">
						Sök bland inlägg i nätverket
					</label>

					<input
						type="search"
						id="iuc-global-search-input"
						class="iuc-global-search__input"
						placeholder="Sök bland inlägg i nätverket..."
					>

					<button type="button" id="iuc-global-search-btn" class="iuc-btn iuc-btn--drivkraft">
						Sök
					</button>

				</form>
			</div>

		</div>
	</section>

	<!-- HUVUDINNEHÅLL: TYDLIG TVÅSPALTS-STRUKTUR -->
	<main class="iuc-container iuc-main-grid">
				<!-- Snabbgenvägar till medlemsportalens centrala funktioner -->
		<nav class="iuc-quick-actions" aria-label="Snabbgenvägar">

			<h2 class="iuc-quick-actions__heading">
				Snabbgenvägar
			</h2>

			<div class="iuc-quick-actions__grid">

				<button
					type="button"
					class="iuc-quick-action"
					data-open-modal="iuc-new-post-modal"
				>
					<span class="iuc-quick-action__title">
						Skapa inlägg
					</span>
					<span class="iuc-quick-action__description">
						Dela en fråga, erfarenhet eller utmaning.
					</span>
				</button>

				<a href="#medlemsforetag" class="iuc-quick-action">
					<span class="iuc-quick-action__title">
						Medlemsföretag
					</span>
					<span class="iuc-quick-action__description">
						Upptäck företag i medlemsnätverket.
					</span>
				</a>

				<a href="#aktuellt-event" class="iuc-quick-action">
					<span class="iuc-quick-action__title">
						Kommande event
					</span>
					<span class="iuc-quick-action__description">
						Hitta aktuella aktiviteter från IUC Syd.
					</span>
				</a>

				<a href="#personlig-kontakt" class="iuc-quick-action">
					<span class="iuc-quick-action__title">
						Privat kontakt
					</span>
					<span class="iuc-quick-action__description">
						Kontakta IUC Syd utan att dela frågan med nätverket.
					</span>
				</a>
			</div>
		</nav>

		<!-- VÄNSTER SPALT: FRÅN IUC SYD (Officiell avsändare i Petrol & Syre) -->
		<section class="iuc-col-iuc" aria-labelledby="heading-fran-iuc">
			<div class="iuc-section-banner iuc-section-banner--iuc">
				<div>
					<span class="iuc-sender-tag iuc-sender-tag--iuc">OFFICIELL INFORMATION</span>
					<h2 id="heading-fran-iuc">Från IUC Syd</h2>
				</div>
				<span class="iuc-section-banner__sub">
					Nyheter, event och medlemsförmåner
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
							<a href="<?php echo esc_url( $event['url'] ); ?>" class="iuc-btn iuc-btn--small-petrol">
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

			<!-- Stöd och erbjudanden -->
			<div class="iuc-card iuc-card--syre">
				<span class="iuc-badge iuc-badge--outline">MEDLEMSFÖRMÅN</span>
				<h3>Förtur i utvecklingsprojekt &amp; rådgivning</h3>
				<p>Som medlem i IUC Syd har ni förtur till behovsanalyser, coachning och samverkansprojekt inom produktion och omställning.</p>
				<a href="#stod-erbjudanden" class="iuc-text-link">Se ert medlemserbjudande &rarr;</a>
			</div>
		</section>

		
		<!-- HÖGER SPALT: COMMUNITY, MEDLEMSFÖRETAG OCH PRIVAT KONTAKT -->
		<div class="iuc-dashboard-side">

			<section class="iuc-col-network" id="natverk-forum" aria-labelledby="heading-natverk">
				<div class="iuc-section-banner iuc-section-banner--network">
					<div>
						<span class="iuc-sender-tag iuc-sender-tag--member">
							INNEHÅLL FRÅN MEDLEMMAR
						</span>
						<h2 id="heading-natverk">Nätverk &amp; Forum</h2>
					</div>

					<button type="button" class="iuc-btn iuc-btn--petrol-drivkraft" data-open-modal="iuc-new-post-modal">
						+ Skriv inlägg
					</button>
				</div>

				<p class="iuc-section-description">
					Här kan medlemsföretag utbyta erfarenheter,
					ställa frågor och hitta nya samarbeten.
				</p>

			<!-- Filter och ämnesval med "Rensa filter" (Samirs feedback) -->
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
						<button type="button" class="iuc-chip" data-filter-topic="<?php echo esc_attr( $amne ); ?>"
							aria-pressed="false">

							<?php echo esc_html( $amne ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			</div>

			<p
				id="iuc-search-results"
				class="iuc-search-results"
				role="status"
				aria-live="polite"
			></p>

			<!-- Flöde med inlägg från medlemsföretag -->
			<div class="iuc-feed" id="iuc-forum-feed">
				<?php foreach ( $data['forum_posts'] as $post ) : ?>
					<article class="iuc-post-card" data-topic="<?php echo esc_attr( $post['topic'] ); ?>">
						<header class="iuc-post-card__header">
							<div class="iuc-post-author">
								<span class="iuc-avatar iuc-avatar--petrol"><?php echo esc_html( $post['initials'] ); ?></span>
								<div>
									<strong><?php echo esc_html( $post['author'] ); ?></strong>
									<!-- Klickbar länk direkt till företagskortet (Kosovars feedback) -->
									<a href="<?php echo esc_url( $post['company_url'] ); ?>" class="iuc-company-link">
										<?php echo esc_html( $post['company'] ); ?>
									</a>
								</div>
							</div>
							<span class="iuc-post-time"><?php echo esc_html( $post['time'] ); ?></span>
						</header>

						<div class="iuc-post-tags">
							<span class="iuc-tag iuc-tag--type"><?php echo esc_html( $post['post_type'] ); ?></span>
							<span class="iuc-tag iuc-tag--topic"><?php echo esc_html( $post['topic'] ); ?></span>
							<?php if ( $post['is_iuc_reply'] ) : ?>
								<span class="iuc-tag iuc-tag--iuc-answered">Besvarad av IUC Syd</span>
							<?php endif; ?>
						</div>

						<p class="iuc-post-card__body"><?php echo esc_html( $post['body'] ); ?></p>

						<!-- Hopfällbara kommentarer som standard (Samirs feedback) -->
						<?php if ( ! empty( $post['comments'] ) ) : ?>

							<div class="iuc-comments-section">
								<button
									type="button"
									class="iuc-toggle-comments"
									aria-expanded="false"
									aria-controls="comments-<?php echo esc_attr( $post['id'] ); ?>"
									data-target="comments-<?php echo esc_attr( $post['id'] ); ?>"
								>
									Visa <?php echo count( $post['comments'] ); ?> kommentarer
								</button>

								<div id="comments-<?php echo esc_attr( $post['id'] ); ?>" class="iuc-comments-list" hidden>
									<?php foreach ( $post['comments'] as $comment ) : ?>

										<div class="iuc-comment <?php echo $comment['is_iuc'] ? 'is-iuc-comment' : ''; ?>">
											<div class="iuc-comment__head">
												<strong><?php echo esc_html( $comment['author'] ); ?></strong>
												<span>· <?php echo esc_html( $comment['company'] ); ?></span>
											</div>
											<p><?php echo esc_html( $comment['text'] ); ?></p>
										</div>

									<?php endforeach; ?>
								</div>
							</div>

						<?php else : ?>

							<p class="iuc-muted">
								Inga kommentarer ännu.
							</p>

						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>

			</section>
			
			<!-- Välkomna nya medlemsföretag (Kristines feedback) -->
			<section
				class="iuc-card iuc-card--platina"
				id="medlemsforetag"
				aria-labelledby="heading-medlemsforetag"
				>
			
				<div class="iuc-card__header">
					<h2 id="heading-medlemsforetag" class="iuc-standalone-heading">
						Nya medlemsföretag
					</h2>
					<a href="#alla-medlemmar" class="iuc-text-link">Alla medlemsföretag &rarr;</a>
				</div>
				<ul class="iuc-member-list">
					<?php if ( empty( $data['new_members'] ) ) : ?>
						<li class="iuc-empty-state">
							Det finns inga nya medlemsföretag att visa just nu.
						</li>
					<?php endif; ?>
					<?php foreach ( $data['new_members'] as $member ) : ?>
						<li class="iuc-member-item">
							<div>
								<strong><?php echo esc_html( $member['name'] ); ?></strong>
								<?php if ( $member['city'] || $member['industry'] ) : ?><span class="iuc-muted"> · <?php echo esc_html( $member['city'] ); ?><?php echo ( $member['city'] && $member['industry'] ) ? ' (' . esc_html( $member['industry'] ) . ')' : esc_html( $member['industry'] ); ?></span><?php endif; ?>
							</div>
							<a href="<?php echo esc_url( $member['url'] ); ?>" class="iuc-text-link">Visa kort &rarr;</a>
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
						class="iuc-btn iuc-btn--petrol-drivkraft"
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

	</main>

	<?php
	if ( function_exists( 'iuc_layout_render_footer' ) ) {
		iuc_layout_render_footer();
	}
	?>
	
	<!-- MODAL FÖR ATT SKAPA INLÄGG (Lindas feedback om tydlig pop-up & synlighetsinfo) -->
	<div id="iuc-new-post-modal" class="iuc-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" hidden>
		<div class="iuc-modal__backdrop" data-close-modal></div>
		<div class="iuc-modal__dialog">
			<header class="iuc-modal__header">
				<h2 id="modal-title">Skapa inlägg i Nätverk &amp; Forum</h2>
				<button type="button" class="iuc-modal__close" data-close-modal aria-label="Stäng fönster">&times;</button>
			</header>

			<form id="iuc-new-post-form" class="iuc-modal__body">
				<div class="iuc-form-row">
					<label for="iuc-post-type">Vad vill ni göra?</label>
					<select id="iuc-post-type" name="post_type" required>
						<option value="Fråga till nätverket">Ställa en fråga / få råd från andra företag</option>
						<option value="Söker samarbete">Söka samarbetspartner kring en utmaning</option>
						<option value="Fråga till IUC Syd">Ställa en öppen fråga till IUC Syd</option>
					</select>
				</div>

				<div class="iuc-form-row">
					<label for="iuc-post-topic">Ämnesområde</label>
					<select id="iuc-post-topic" name="topic" required>
						<?php foreach ( $data['amnen'] as $amne ) : ?>
							<option value="<?php echo esc_attr( $amne ); ?>"><?php echo esc_html( $amne ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="iuc-form-row">
					<label for="iuc-post-content">Beskriv er fråga eller ert behov</label>
					<textarea id="iuc-post-content" name="content" rows="4" required placeholder="Beskriv kort vad ni arbetar med och vilken typ av erfarenhet eller samarbete ni söker..."></textarea>
				</div>

				<!-- Tydlig synlighetsförklaring (efterfrågat av Linda & Pia Jape) -->
				<div class="iuc-visibility-notice">
					<strong>Vem ser inlägget?</strong> Alla godkända medlemsföretag och IUC Syd kan läsa och kommentera. Vill ni bara nå IUC Syd, använd <em>Personlig kontakt med IUC Syd</em>.
				</div>

				<footer class="iuc-modal__footer">
					<button type="button" class="iuc-btn iuc-btn--outline-petrol" data-close-modal>Avbryt</button>
					<button type="submit" class="iuc-btn iuc-btn--petrol-drivkraft">Publicera i nätverket</button>
				</footer>
			</form>
		</div>
	</div>

	<!-- SYSTEMFEEDBACK / TOAST (efterfrågat i användartesterna) -->
	<div id="iuc-toast" class="iuc-toast" role="status" aria-live="polite" hidden></div>

</div>

