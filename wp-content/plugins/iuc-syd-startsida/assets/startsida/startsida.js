document.addEventListener("DOMContentLoaded", () => {
  const topicChips = document.querySelectorAll(".iuc-chip");
  const clearFiltersBtn = document.getElementById("iuc-clear-filters");
  const forumPosts = document.querySelectorAll(".iuc-post-card");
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
      const active = chip.dataset.filterTopic === selectedTopic;
      chip.classList.toggle("is-active", active);
      chip.setAttribute("aria-pressed", String(active));
    });

    forumPosts.forEach((post) => {
      const topics = (post.dataset.topics || "").split("|");
      const match = selectedTopic === "all" || topics.includes(selectedTopic);
      post.style.display = match ? "" : "none";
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
      showToast("Alla filter har rensats.");
    });
  }

  // 2. Snabbsöket i hero-sektionen skickas till Nätverk & Forum (vanligt formulär).

  // 3. Hopfällbara kommentarer som standard
  document.querySelectorAll(".iuc-toggle-comments").forEach((btn) => {
    btn.addEventListener("click", () => {
      const target = document.getElementById(btn.dataset.target);
      if (!target) return;
      const isExpanded = btn.getAttribute("aria-expanded") === "true";
      btn.setAttribute("aria-expanded", String(!isExpanded));
      target.hidden = isExpanded;
      btn.textContent = isExpanded
        ? btn.textContent.replace("Dölj", "Visa")
        : btn.textContent.replace("Visa", "Dölj");
    });
  });
});
