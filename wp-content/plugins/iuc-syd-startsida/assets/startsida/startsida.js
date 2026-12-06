document.addEventListener('DOMContentLoaded', () => {
	const topicChips = document.querySelectorAll('.iuc-chip');
	const clearFiltersBtn = document.getElementById('iuc-clear-filters');
	const searchResults = document.getElementById('iuc-search-results');
	let selectedTopic = 'all';
	let searchTerm = '';
	const searchInput = document.getElementById('iuc-global-search-input');
	const searchBtn = document.getElementById('iuc-global-search-btn');
	const toast = document.getElementById('iuc-toast');

	function showToast(message) {
		if (!toast) return;
		toast.textContent = message;
		toast.hidden = false;
		setTimeout(() => {
			toast.hidden = true;
		}, 4000);
	}

	// 1. Gemensam sökning och ämnesfiltrering

	function applyFilters() {

		const forumPosts = document.querySelectorAll('.iuc-post-card');
		let hits = 0;

		topicChips.forEach((chip) => {

			const isActive = chip.dataset.filterTopic === selectedTopic;

			chip.classList.toggle('is-active', isActive);
			chip.setAttribute('aria-pressed', String(isActive));

		});

		forumPosts.forEach((post) => {

			const matchesTopic =
				selectedTopic === 'all' ||
				post.dataset.topic === selectedTopic;

			const matchesSearch =
				searchTerm === '' ||
				post.textContent.toLowerCase().includes(searchTerm);

			const visible = matchesTopic && matchesSearch;

			post.style.display = visible ? '' : 'none';

			if (visible) {
				hits++;
			}

		});

		// Visa resultat direkt ovanför communityflödet.

		if (searchResults) {

			if (forumPosts.length === 0) {

				searchResults.textContent =
					'Det finns inga inlägg i nätverket ännu. Bli först med att starta en diskussion!';

				searchResults.classList.add('is-empty');

			} else if (hits === 0) {

				searchResults.textContent =
					'Inga matchande inlägg. Prova en annan sökning eller ändra dina filter.';

				searchResults.classList.add('is-empty');

			} else {

				searchResults.textContent =
					`Visar ${hits} av ${forumPosts.length} inlägg.`;

				searchResults.classList.remove('is-empty');

			}

		}

		// Visa Rensa filter när sökning eller ämnesfilter används.

		if (clearFiltersBtn) {

			clearFiltersBtn.hidden =
				selectedTopic === 'all' && searchTerm === '';

		}

	}

	// Ämnesfiltrering

	topicChips.forEach((chip) => {

		chip.addEventListener('click', () => {

			selectedTopic = chip.dataset.filterTopic;

			applyFilters();

		});

	});

	// Återställ samtliga filter

	if (clearFiltersBtn) {

		clearFiltersBtn.addEventListener('click', () => {

			selectedTopic = 'all';
			searchTerm = '';

			if (searchInput) {
				searchInput.value = '';
			}

			applyFilters();

		});

	}

	// 2. Sökning bland communityinlägg

	function handleSearch() {

		searchTerm = (searchInput?.value || '')
			.trim()
			.toLowerCase();

		applyFilters();

		const networkSection = document.getElementById('natverk-forum');

		if (networkSection) {

			networkSection.scrollIntoView({
				block: 'start'
			});

		}

	}

	if (searchBtn) {

		searchBtn.addEventListener('click', handleSearch);

	}

	if (searchInput) {

		searchInput.addEventListener('keydown', (event) => {

			if (event.key === 'Enter') {

				event.preventDefault();
				handleSearch();

			}

		});

	}

	// Visa ursprungligt antal inlägg när sidan laddas.

	applyFilters();

	// 3. Hopfällbara kommentarer som standard
	document.querySelectorAll('.iuc-toggle-comments').forEach((btn) => {
		btn.addEventListener('click', () => {
			const target = document.getElementById(btn.dataset.target);
			if (!target) return;
			const isExpanded = btn.getAttribute('aria-expanded') === 'true';
			btn.setAttribute('aria-expanded', String(!isExpanded));
			target.hidden = isExpanded;
			btn.textContent = isExpanded
				? btn.textContent.replace('Dölj', 'Visa')
				: btn.textContent.replace('Visa', 'Dölj');
		});
	});

	// 4. Tillgänglig modal för att skapa nytt inlägg

	const modal = document.getElementById('iuc-new-post-modal');

	let previousFocus = null;

	function openModal(trigger) {

		if (!modal) return;

		previousFocus = trigger;

		modal.hidden = false;

		const firstField = document.getElementById('iuc-post-type');

		if (firstField) {
			firstField.focus();
		}

	}

	function closeModal() {

		if (!modal) return;

		modal.hidden = true;

		if (previousFocus && previousFocus.isConnected) {
			previousFocus.focus();
		}

		previousFocus = null;

	}

	// Öppna modalen

	document.querySelectorAll('[data-open-modal]').forEach((trigger) => {

		trigger.addEventListener('click', () => {

			openModal(trigger);

		});

	});

	// Stäng modalen

	document.querySelectorAll('[data-close-modal]').forEach((closer) => {

		closer.addEventListener('click', () => {

			closeModal();

		});

	});

	// Tangentbordsnavigering i modalen

	document.addEventListener('keydown', (event) => {

		if (!modal || modal.hidden) return;

		// Stäng modalen med Escape

		if (event.key === 'Escape') {

			event.preventDefault();

			closeModal();

			return;

		}

		// Behåll fokus inuti modalen

		if (event.key === 'Tab') {

			const focusableElements = Array.from(
				modal.querySelectorAll(
					'button, a[href], input, select, textarea, [tabindex]'
				)
			).filter((element) => {

				return !element.disabled &&
					element.tabIndex >= 0 &&
					element.getClientRects().length > 0;

			});

			if (focusableElements.length === 0) return;

			const firstElement = focusableElements[0];

			const lastElement =
				focusableElements[focusableElements.length - 1];

			if (!modal.contains(document.activeElement)) {

				event.preventDefault();
				firstElement.focus();

			} else if (
				event.shiftKey &&
				document.activeElement === firstElement
			) {

				event.preventDefault();
				lastElement.focus();

			} else if (
				!event.shiftKey &&
				document.activeElement === lastElement
			) {

				event.preventDefault();
				firstElement.focus();

			}

		}

	});

	// 5. Förhandsvisning vid publicering av nytt inlägg i skalet
	const newPostForm = document.getElementById('iuc-new-post-form');
	const forumFeed = document.getElementById('iuc-forum-feed');

	if (newPostForm && forumFeed) {
		newPostForm.addEventListener('submit', (e) => {
			e.preventDefault();
			const postType = document.getElementById('iuc-post-type').value;
			const topic = document.getElementById('iuc-post-topic').value;
			const content = document.getElementById('iuc-post-content').value.trim();

			if (!content) return;

			const article = document.createElement('article');
			article.className = 'iuc-post-card';
			article.dataset.topic = topic;
			article.innerHTML = `
				<header class="iuc-post-card__header">
					<div class="iuc-post-author">
						<span class="iuc-avatar iuc-avatar--petrol">DU</span>
						<div>
							<strong>Ditt företag</strong>
							<a href="#mitt-foretag" class="iuc-company-link">Höglunds Verkstad AB</a>
						</div>
					</div>
					<span class="iuc-post-time">Just nu</span>
				</header>
				<div class="iuc-post-tags">
					<span class="iuc-tag iuc-tag--type"></span>
					<span class="iuc-tag iuc-tag--topic"></span>
				</div>
				<p class="iuc-post-card__body"></p>
			`;
			article.querySelector('.iuc-tag--type').textContent = postType;
			article.querySelector('.iuc-tag--topic').textContent = topic;
			article.querySelector('.iuc-post-card__body').textContent = content;

			forumFeed.prepend(article);
			applyFilters();
			newPostForm.reset();
			closeModal();
			showToast('Ditt inlägg har publicerats i Nätverk & Forum!');
		});
	}
});