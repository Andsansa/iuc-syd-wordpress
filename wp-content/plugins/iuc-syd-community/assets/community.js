document.addEventListener("DOMContentLoaded", function () {


    const dialog = document.getElementById(
        "iuc-create-post-dialog"
    );

    const openButton = document.querySelector(
        "[data-iuc-open-create]"
    );

    const closeButtons = document.querySelectorAll(
        "[data-iuc-close-create]"
    );

    const form = document.getElementById(
        "iuc-create-post-form"
    );

    if (!dialog || !openButton || !form) {
        return;
    }

    // Open the create post dialog.

    openButton.addEventListener("click", function () {

        if (!dialog.open) {

            dialog.showModal();

        }

    });

    // Öppnar dialog direkt när man kommer Skriv inlägg på start page.
    try {

        const params = new URLSearchParams(window.location.search);

        if (params.get("iuc_create") === "1" && !openButton.disabled) {

            dialog.showModal();

            params.delete("iuc_create");

            const query = params.toString();

            window.history.replaceState(
                null,
                "",
                window.location.pathname + (query ? "?" + query : "") + window.location.hash
            );

        }

    } catch (urlError) {}

    // Close the dialog.

    for (let i = 0; i < closeButtons.length; i++) {

        closeButtons[i].addEventListener("click", function () {

            dialog.close();

        });

    }

    // Restore keyboard focus when the dialog closes.

    dialog.addEventListener("close", function () {

        openButton.focus();

    });


    // Character counters.

    const titleInput = document.getElementById(
        "iuc-post-title"
    );

    const titleCount = document.getElementById(
        "iuc-title-count"
    );

    const contentInput = document.getElementById(
        "iuc-post-content"
    );

    const contentCount = document.getElementById(
        "iuc-content-count"
    );


    function updateCharacterCount(input, counter) {

        const currentLength = input.value.length;
        const maxLength = input.maxLength;

        counter.textContent =
            currentLength + " / " + maxLength;

        if (currentLength >= maxLength) {

            counter.classList.add("is-limit-reached");

        } else {

            counter.classList.remove("is-limit-reached");

        }

    }


    if (titleInput && titleCount) {

        titleInput.addEventListener("input", function () {

            updateCharacterCount(titleInput, titleCount);

        });

        updateCharacterCount(titleInput, titleCount);

    }


    if (contentInput && contentCount) {

        contentInput.addEventListener("input", function () {

            updateCharacterCount(contentInput, contentCount);

        });

        updateCharacterCount(contentInput, contentCount);

    }

    // Topics preview.

    const topicsInput = document.getElementById(
        "iuc-post-topics"
    );

    const topicsPreview = document.getElementById(
        "iuc-topics-preview"
    );


    function updateTopicsPreview() {

        const topics = topicsInput.value.split(",");

        const uniqueTopics = [];

        topicsPreview.replaceChildren();

        for (let i = 0; i < topics.length; i++) {

            const topic = topics[i].trim();

            if (topic === "") {
                continue;
            }

            const normalizedTopic = topic.toLowerCase();

            if (uniqueTopics.includes(normalizedTopic)) {
                continue;
            }

            uniqueTopics.push(normalizedTopic);

            const topicElement = document.createElement("li");

            topicElement.classList.add(
                "iuc-community__topic"
            );

            topicElement.textContent = topic;

            topicsPreview.appendChild(topicElement);

        }

        topicsPreview.hidden =
            uniqueTopics.length === 0;

    }


    if (topicsInput && topicsPreview) {

        topicsInput.addEventListener("input", function () {

            updateTopicsPreview();

        });

        updateTopicsPreview();

    }

    // Dynamic visibility information.

    const postTypeInputs = form.querySelectorAll(
        'input[name="iuc_post_type"]'
    );

    const askIucNotice = document.getElementById(
        "iuc-ask-iuc-notice"
    );


    function updateVisibilityInformation() {

        const selectedType = form.querySelector(
            'input[name="iuc_post_type"]:checked'
        );

        if (selectedType && selectedType.value === "ask_iuc") {

            askIucNotice.hidden = false;

        } else {

            askIucNotice.hidden = true;

        }

    }


    if (askIucNotice) {

        for (let i = 0; i < postTypeInputs.length; i++) {

            postTypeInputs[i].addEventListener(
                "change",
                updateVisibilityInformation
            );

        }

        updateVisibilityInformation();

    }

    // Prevent accidental loss of an unfinished post.

    const privateContactLink = form.querySelector(
        ".iuc-community__private-contact-link"
    );

    if (privateContactLink) {

        privateContactLink.addEventListener("click", function (event) {

            if (isPublishing) {

                event.preventDefault();

                return;

            }

            const hasContent =
                (titleInput && titleInput.value.trim() !== "") ||
                (contentInput && contentInput.value.trim() !== "") ||
                (topicsInput && topicsInput.value.trim() !== "");

            if (hasContent) {

                const confirmed = window.confirm(
                    "Du har ett påbörjat inlägg som inte är sparat. " +
                    "Vill du lämna formuläret och kontakta IUC Syd privat?"
                );

                if (!confirmed) {

                    event.preventDefault();

                }

            }

        });

    }

    
    // ========================================
    // COMMUNITY POST PUBLICATION
    // ========================================

    const publishButton = document.getElementById(
        "iuc-publish-button"
    );

    const publishButtonLabel = document.getElementById(
        "iuc-publish-button-label"
    );

    const publicationError = document.getElementById(
        "iuc-publication-error"
    );

    const publicationErrorMessage = document.getElementById(
        "iuc-publication-error-message"
    );

    const publicationSuccess = document.getElementById(
        "iuc-publication-success"
    );

    const dismissSuccess = document.getElementById(
        "iuc-dismiss-success"
    );

    let isPublishing = false;
    let publicationUncertain = false;

    const publicationEnabled =
        publishButton && !publishButton.disabled;

     
    // Update publication state.

    function setPublishingState(publishing) {

        isPublishing = publishing;

        publishButton.disabled =
            publishing ||
            !publicationEnabled ||
            publicationUncertain;

        publishButtonLabel.textContent =
            publishing ? "Publicerar..." : "Publicera inlägg";

        if (publishing) {

            publishButton.classList.add("is-publishing");

        } else {

            publishButton.classList.remove("is-publishing");

        }

        for (let i = 0; i < closeButtons.length; i++) {

            closeButtons[i].disabled = publishing;

        }

    }


    // Show publication error.

    function showPublicationError(message) {

        publicationErrorMessage.textContent = message;

        publicationError.hidden = false;

        publicationError.focus();

    }


    // Hide previous publication error.

    function hidePublicationError() {

        publicationError.hidden = true;

        publicationErrorMessage.textContent = "";

    } 
    
        dialog.addEventListener("cancel", function (event) {

        if (isPublishing) {

            event.preventDefault();

        }

    });

    // Submit community post.

    form.addEventListener("submit", async function (event) {

        event.preventDefault();

        if (
            !publicationEnabled ||
            isPublishing ||
            publicationUncertain
        ) {

            return;

        }

        if (!form.reportValidity()) {

            return;

        }

        hidePublicationError();

        const formData = new FormData(form);

        setPublishingState(true);

        try {

            const response = await fetch(
                form.getAttribute("action"),
                {
                    method: "POST",
                    body: formData,
                    credentials: "same-origin"
                }
            );

            if (response.redirected) {

                throw new Error("Unexpected redirect");

            }

            const result = await response.json();

            // Handle confirmed server-side errors.

            if (
                !response.ok ||
                result.success !== true
            ) {

                if (response.status >= 500) {

                    publicationUncertain = true;

                }

                let message =
                    "Inlägget kunde inte publiceras. Försök igen.";

                if (result.data && result.data.message) {

                    message = result.data.message;

                }

                if (publicationUncertain) {

                    message +=
                        " Kontrollera Mina inlägg innan du försöker igen.";

                }

                showPublicationError(message);

                setPublishingState(false);

                return;

            }

            // Verify successful publication.

            if (
                response.status !== 201 ||
                !result.data ||
                !Number.isInteger(result.data.activity_id) ||
                result.data.activity_id <= 0
            ) {

                throw new Error("Unexpected publication response");

            }

            // Store temporary publication confirmation.

            try {

                sessionStorage.setItem(
                    "iuc-community-publication-success",
                    "true"
                );

            } catch (storageError) {

                console.warn(
                    "Publication confirmation could not be stored."
                );

            }

            // Navigate to the updated feed.

            window.location.assign(
                form.getAttribute("data-return-url")
            );

        } catch (error) {

            publicationUncertain = true;

            showPublicationError(
                "Publiceringen kunde inte bekräftas. " +
                "Kontrollera Mina inlägg innan du försöker igen."
            );

            setPublishingState(false);

            console.error(
                "IUC Community publication error:",
                error
            );

        }

    });

    // Display publication confirmation after navigation.

    if (publicationSuccess) {

        try {

            const success = sessionStorage.getItem(
                "iuc-community-publication-success"
            );

            if (success === "true") {

                sessionStorage.removeItem(
                    "iuc-community-publication-success"
                );

                publicationSuccess.hidden = false;

                publicationSuccess.focus();

            }

        } catch (storageError) {

            console.warn(
                "Publication confirmation could not be retrieved."
            );

        }

    }


    // Dismiss publication confirmation.

    if (dismissSuccess && publicationSuccess) {

        dismissSuccess.addEventListener("click", function () {

            publicationSuccess.hidden = true;

            const feedHeading = document.getElementById(
                "community-feed-heading"
            );

            if (feedHeading) {

                feedHeading.setAttribute("tabindex", "-1");

                feedHeading.focus();

            }

        });

    }

});

