document.addEventListener("DOMContentLoaded", () => {
  const topicChips = document.querySelectorAll(".iuc-chip");
  const clearFiltersBtn = document.getElementById("iuc-clear-filters");
  const forumPosts = document.querySelectorAll(".iuc-post-card");
  const eventItems = document.querySelectorAll(".iuc-event-item");
  const searchInput = document.getElementById("iuc-global-search-input");
  const searchBtn = document.getElementById("iuc-global-search-btn");
  const toast = document.getElementById("iuc-toast");

  function showToast(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.hidden = false;
    setTimeout(() => {
      toast.hidden = true;
    }, 4000);
  }

  // 1. Ämnesfiltrering + Rensa filter (Samirs feedback)
  function applyTopicFilter(selectedTopic) {
    topicChips.forEach((chip) => {
      chip.classList.toggle(
        "is-active",
        chip.dataset.filterTopic === selectedTopic,
      );
    });

    forumPosts.forEach((post) => {
      const match =
        selectedTopic === "all" || post.dataset.topic === selectedTopic;
      post.style.display = match ? "" : "none";
    });

    eventItems.forEach((item) => {
      const match =
        selectedTopic === "all" || item.dataset.topic === selectedTopic;
      item.style.display = match ? "" : "none";
    });

    if (clearFiltersBtn) {
      clearFiltersBtn.hidden = selectedTopic === "all";
    }
  }

  topicChips.forEach((chip) => {
    chip.addEventListener("click", () => {
      applyTopicFilter(chip.dataset.filterTopic);
    });
  });

  if (clearFiltersBtn) {
    clearFiltersBtn.addEventListener("click", () => {
      applyTopicFilter("all");
      if (searchInput) searchInput.value = "";
      showToast("Alla filter har rensats.");
    });
  }

  // 2. Global snabbsök på startsidan (Kosovars feedback)
  function handleSearch() {
    const term = (searchInput?.value || "").trim().toLowerCase();
    if (!term) {
      applyTopicFilter("all");
      return;
    }

    let hits = 0;
    forumPosts.forEach((post) => {
      const visible = post.textContent.toLowerCase().includes(term);
      post.style.display = visible ? "" : "none";
      if (visible) hits++;
    });

    if (clearFiltersBtn) clearFiltersBtn.hidden = false;
    showToast(`Visar ${hits} träffar för "${term}".`);
  }

  if (searchBtn) searchBtn.addEventListener("click", handleSearch);
  if (searchInput) {
    searchInput.addEventListener("keydown", (e) => {
      if (e.key === "Enter") handleSearch();
    });
  }

  // 3. Hopfällbara kommentarer + eget kommentarsfält
  function commentLabel(count, expanded) {
    if (expanded) return "Dölj kommentarer";
    if (count === 0) return "Kommentera";
    return `Visa ${count} ${count === 1 ? "kommentar" : "kommentarer"}`;
  }

  function currentUser() {
    const name = document.querySelector(".iuc-user-badge__info strong");
    const company = document.querySelector(".iuc-user-badge__info small");
    return {
      name: (name?.textContent || "Du").trim(),
      company: (company?.textContent || "").trim(),
    };
  }

  function buildCommentForm(listId) {
    const form = document.createElement("form");
    form.className = "iuc-comment-form";
    form.innerHTML = `
			<label for="${listId}-input">Skriv en kommentar</label>
			<textarea id="${listId}-input" rows="3" required placeholder="Dela era erfarenheter eller svara på inlägget..."></textarea>
			<div class="iuc-comment-form__footer">
				<small>Syns för alla godkända medlemsföretag och IUC Syd.</small>
				<button type="submit" class="iuc-btn iuc-btn--small-petrol">Skicka kommentar</button>
			</div>
		`;
    return form;
  }

  function setupComments(btn) {
    const list = document.getElementById(btn.dataset.target);
    if (!list || list.dataset.ready) return;
    list.dataset.ready = "1";

    // Kommentarerna ligger i en egen scrollruta. Formuläret ligger utanför
    // den, så textfältet står kvar på samma ställe när man scrollar.
    const scroller = document.createElement("div");
    scroller.className = "iuc-comments-scroll";
    list
      .querySelectorAll(".iuc-comment")
      .forEach((c) => scroller.appendChild(c));
    list.appendChild(scroller);

    const form = buildCommentForm(list.id);
    list.appendChild(form);

    const MAX_VISIBLE = 3;
    const count = () => scroller.querySelectorAll(".iuc-comment").length;

    // Visa högst tre kommentarer åt gången; resten nås genom att scrolla.
    function fitScroller() {
      const items = scroller.querySelectorAll(".iuc-comment");
      if (items.length <= MAX_VISIBLE) {
        scroller.style.maxHeight = "";
        return;
      }
      const third = items[MAX_VISIBLE - 1];
      scroller.style.maxHeight = third.offsetTop + third.offsetHeight + "px";
    }
    const refresh = () => {
      btn.textContent = commentLabel(
        count(),
        btn.getAttribute("aria-expanded") === "true",
      );
    };

    refresh();

    btn.addEventListener("click", () => {
      const expanded = btn.getAttribute("aria-expanded") === "true";
      btn.setAttribute("aria-expanded", String(!expanded));
      list.hidden = expanded;
      refresh();
      if (!expanded) fitScroller();
      if (!expanded && count() === 0) {
        form.querySelector("textarea").focus();
      }
    });

    form.addEventListener("submit", (e) => {
      e.preventDefault();
      const textarea = form.querySelector("textarea");
      const text = textarea.value.trim();
      if (!text) return;

      const user = currentUser();
      const comment = document.createElement("div");
      comment.className = "iuc-comment";
      comment.innerHTML = `
				<div class="iuc-comment__head">
					<strong></strong>
					<span></span>
				</div>
				<p></p>
			`;
      comment.querySelector("strong").textContent = user.name;
      comment.querySelector("span").textContent = user.company
        ? `· ${user.company}`
        : "";
      comment.querySelector("p").textContent = text;

      scroller.appendChild(comment);
      textarea.value = "";
      refresh();
      fitScroller();
      scroller.scrollTop = scroller.scrollHeight;
      showToast("Din kommentar har publicerats!");
    });
  }

  document.querySelectorAll(".iuc-toggle-comments").forEach(setupComments);

  // 4. Modal för att skapa nytt inlägg
  const modal = document.getElementById("iuc-new-post-modal");
  document.querySelectorAll("[data-open-modal]").forEach((trigger) => {
    trigger.addEventListener("click", () => {
      if (modal) modal.hidden = false;
    });
  });

  document.querySelectorAll("[data-close-modal]").forEach((closer) => {
    closer.addEventListener("click", () => {
      if (modal) modal.hidden = true;
    });
  });

  // 5. Förhandsvisning vid publicering av nytt inlägg i skalet
  const newPostForm = document.getElementById("iuc-new-post-form");
  const forumFeed = document.getElementById("iuc-forum-feed");

  if (newPostForm && forumFeed) {
    newPostForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const postType = document.getElementById("iuc-post-type").value;
      const topic = document.getElementById("iuc-post-topic").value;
      const content = document.getElementById("iuc-post-content").value.trim();

      if (!content) return;

      const article = document.createElement("article");
      article.className = "iuc-post-card";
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
				<div class="iuc-comments-section">
					<button type="button" class="iuc-toggle-comments" aria-expanded="false"></button>
					<div class="iuc-comments-list" hidden></div>
				</div>
			`;
      article.querySelector(".iuc-tag--type").textContent = postType;
      article.querySelector(".iuc-tag--topic").textContent = topic;
      article.querySelector(".iuc-post-card__body").textContent = content;

      const newId = "comments-new-" + Date.now();
      article.querySelector(".iuc-toggle-comments").dataset.target = newId;
      article.querySelector(".iuc-comments-list").id = newId;

      forumFeed.prepend(article);
      setupComments(article.querySelector(".iuc-toggle-comments"));
      newPostForm.reset();
      if (modal) modal.hidden = true;
      showToast("Ditt inlägg har publicerats i Nätverk & Forum!");
    });
  }
});
