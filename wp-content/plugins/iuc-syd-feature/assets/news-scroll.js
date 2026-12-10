(function () {
  const root = document.getElementById("iuc-news");
  const list = root && root.querySelector(".iuc-news-list");
  const pager = root && root.querySelector(".iuc-news-pagination");
  if (!list || !pager || !("IntersectionObserver" in window)) return;

  const findNext = (scope) =>
    scope.querySelector('a.iuc-news-page-link[rel="next"]');

  let next = findNext(pager);
  if (!next) return;

  let loading = false;
  root.classList.add("has-infinite");

  // Osynlig vaktpost efter listan + en liten laddningsindikator.
  const sentinel = document.createElement("div");
  sentinel.className = "iuc-news-more";
  sentinel.innerHTML = '<span class="iuc-news-spinner" hidden></span>';
  list.after(sentinel);
  const spinner = sentinel.querySelector(".iuc-news-spinner");

  const observer = new IntersectionObserver(
    (entries) => {
      if (entries.some((e) => e.isIntersecting)) loadMore();
    },
    { rootMargin: "600px 0px" }, // börja hämta långt innan man nått botten
  );

  async function loadMore() {
    if (loading || !next) return;
    loading = true;
    spinner.hidden = false;

    try {
      const res = await fetch(next.href, { credentials: "same-origin" });
      if (!res.ok) throw new Error(res.status);

      const doc = new DOMParser().parseFromString(
        await res.text(),
        "text/html",
      );
      const newList = doc.querySelector("#iuc-news .iuc-news-list");
      if (!newList) throw new Error("no list");

      [...newList.children].forEach((card, i) => {
        card.classList.add("is-new");
        card.style.animationDelay = i * 60 + "ms";
        list.appendChild(card);
      });

      const newPager = doc.querySelector("#iuc-news .iuc-news-pagination");
      next = newPager ? findNext(newPager) : null;
    } catch (e) {
      // Misslyckades: försök igen strax.
      spinner.hidden = true;
      loading = false;
      setTimeout(recheck, 3000);
      return;
    }

    spinner.hidden = true;
    loading = false;

    if (next) {
      recheck();
    } else {
      observer.disconnect();
      sentinel.remove();
    }
  }

  // Får observern att rapportera igen om vaktposten fortfarande syns.
  function recheck() {
    observer.unobserve(sentinel);
    observer.observe(sentinel);
  }

  observer.observe(sentinel);
})();
