(() => {
    const header = document.querySelector(".site-header");
    const menuToggle = document.querySelector(".menu-toggle");
    const navigation = document.querySelector("#primary-nav");
    const backToTop = document.querySelector(".back-to-top");

    const updateScrollState = () => {
        const isScrolled = window.scrollY > 24;
        header?.classList.toggle("is-scrolled", isScrolled);
        backToTop?.classList.toggle("is-visible", window.scrollY > 520);
    };
    window.addEventListener("scroll", updateScrollState, { passive: true });
    updateScrollState();

    menuToggle?.addEventListener("click", () => {
        const isOpen = menuToggle.getAttribute("aria-expanded") === "true";
        menuToggle.setAttribute("aria-expanded", String(!isOpen));
        menuToggle.setAttribute("aria-label", isOpen ? "Open navigation" : "Close navigation");
        navigation?.classList.toggle("is-open", !isOpen);
    });
    navigation?.querySelectorAll("a").forEach((link) => {
        link.addEventListener("click", () => {
            navigation.classList.remove("is-open");
            menuToggle?.setAttribute("aria-expanded", "false");
            menuToggle?.setAttribute("aria-label", "Open navigation");
        });
    });

    const revealItems = document.querySelectorAll(".reveal");
    if ("IntersectionObserver" in window && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealItems.forEach((item) => revealObserver.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add("is-visible"));
    }

    const filters = document.querySelectorAll(".filter-button");
    const projectCards = document.querySelectorAll(".project-card");
    filters.forEach((button) => {
        button.addEventListener("click", () => {
            const filter = button.dataset.filter;
            filters.forEach((item) => {
                const active = item === button;
                item.classList.toggle("is-active", active);
                item.setAttribute("aria-pressed", String(active));
            });
            projectCards.forEach((card) => {
                card.hidden = filter !== "all" && card.dataset.category !== filter;
            });
        });
    });

    const dialog = document.querySelector("#project-dialog");
    const dialogTitle = dialog?.querySelector("#dialog-title");
    const dialogCategory = dialog?.querySelector(".dialog-category");
    const dialogDescription = dialog?.querySelector(".dialog-description");
    const dialogImage = dialog?.querySelector(".dialog-image");
    document.querySelectorAll(".project-open").forEach((button) => {
        button.addEventListener("click", () => {
            if (!dialog || typeof dialog.showModal !== "function") return;
            dialogTitle.textContent = button.dataset.projectTitle || "";
            dialogCategory.textContent = button.dataset.projectCategory || "";
            dialogDescription.textContent = button.dataset.projectDescription || "";
            const image = button.dataset.projectImage || "";
            dialogImage.hidden = !image;
            if (image) {
                dialogImage.src = image;
                dialogImage.alt = `${button.dataset.projectTitle || "Project"} artwork`;
            } else {
                dialogImage.removeAttribute("src");
                dialogImage.alt = "";
            }
            dialog.showModal();
        });
    });
    dialog?.addEventListener("click", (event) => {
        if (event.target === dialog) dialog.close();
    });

    document.querySelectorAll(".faq-list details").forEach((item) => {
        item.addEventListener("toggle", () => {
            if (!item.open) return;
            document.querySelectorAll(".faq-list details").forEach((other) => {
                if (other !== item) other.open = false;
            });
        });
    });

    const contactForm = document.querySelector("#contact-form");
    const feedback = document.querySelector("#form-feedback");
    contactForm?.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!contactForm.reportValidity()) return;

        const submitButton = contactForm.querySelector('button[type="submit"]');
        const submitLabel = contactForm.querySelector(".submit-label");
        const originalLabel = submitLabel.textContent;
        feedback.textContent = "";
        feedback.classList.remove("is-error");
        contactForm.classList.add("is-loading");
        submitButton.disabled = true;
        submitLabel.textContent = "Sending";

        try {
            const response = await fetch(contactForm.action, {
                method: "POST",
                body: new FormData(contactForm),
                headers: { Accept: "application/json" },
            });
            const result = await response.json();
            feedback.textContent = result.message || "We couldn't send that just now. Please try WhatsApp or email.";
            if (!response.ok || !result.ok) {
                feedback.classList.add("is-error");
            } else {
                contactForm.reset();
                const csrfField = contactForm.querySelector('[name="csrf_token"]');
                if (result.csrf_token && csrfField) csrfField.value = result.csrf_token;
            }
        } catch {
            feedback.textContent = "We couldn't reach the form service. Please try WhatsApp or email us directly.";
            feedback.classList.add("is-error");
        } finally {
            contactForm.classList.remove("is-loading");
            submitButton.disabled = false;
            submitLabel.textContent = originalLabel;
        }
    });

    backToTop?.addEventListener("click", () => {
        window.scrollTo({ top: 0, behavior: "smooth" });
    });
})();
