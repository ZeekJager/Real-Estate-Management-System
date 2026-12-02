/* Shared UI behaviour: header on scroll, mobile menu, scroll reveals, password toggles. */
(function () {
    "use strict";

    document.documentElement.classList.remove("no-js");

    // Header becomes solid once the page scrolls.
    const header = document.querySelector(".site-header");
    if (header) {
        const onScroll = () => header.classList.toggle("is-scrolled", window.scrollY > 24);
        onScroll();
        window.addEventListener("scroll", onScroll, { passive: true });
    }

    // Mobile navigation / sidebar toggle.
    document.querySelectorAll("[data-menu-toggle]").forEach((button) => {
        button.addEventListener("click", () => {
            const open = document.body.classList.toggle("nav-open");
            button.setAttribute("aria-expanded", String(open));
        });
    });
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && document.body.classList.contains("nav-open")) {
            document.body.classList.remove("nav-open");
            document.querySelectorAll("[data-menu-toggle]").forEach((b) => b.setAttribute("aria-expanded", "false"));
        }
    });

    // Reveal elements as they scroll into view; children of [data-stagger] cascade.
    document.querySelectorAll("[data-stagger]").forEach((group) => {
        Array.from(group.children).forEach((child, index) => {
            if (!child.hasAttribute("data-reveal")) {
                child.setAttribute("data-reveal", "");
            }
            child.style.setProperty("--delay", `${Math.min(index, 8) * 0.08}s`);
        });
    });

    const revealables = document.querySelectorAll("[data-reveal]");
    if ("IntersectionObserver" in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    observer.unobserve(entry.target);
                }
            });
        }, { rootMargin: "0px 0px -8% 0px", threshold: 0.08 });
        revealables.forEach((el) => observer.observe(el));
    } else {
        revealables.forEach((el) => el.classList.add("is-visible"));
    }

    // Count-up numbers: <strong data-count="120">0</strong>
    const counters = document.querySelectorAll("[data-count]");
    if (counters.length && "IntersectionObserver" in window) {
        const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        const countObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = Number(el.dataset.count) || 0;
                countObserver.unobserve(el);
                if (reduce) {
                    el.textContent = target.toLocaleString();
                    return;
                }
                const start = performance.now();
                const step = (now) => {
                    const progress = Math.min((now - start) / 1400, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = Math.round(target * eased).toLocaleString();
                    if (progress < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            });
        }, { threshold: 0.4 });
        counters.forEach((el) => countObserver.observe(el));
    }

    // Show / hide password fields.
    document.querySelectorAll("[data-toggle-password]").forEach((button) => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;
        button.addEventListener("click", () => {
            const show = input.type === "password";
            input.type = show ? "text" : "password";
            button.setAttribute("aria-pressed", String(show));
            button.setAttribute("aria-label", show ? "Hide password" : "Show password");
            const icon = button.querySelector("i");
            if (icon) {
                icon.classList.toggle("fa-eye", !show);
                icon.classList.toggle("fa-eye-slash", show);
            }
        });
    });

    // Voice search (Web Speech API) where the browser supports it.
    const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    document.querySelectorAll("[data-voice-search]").forEach((button) => {
        const input = document.getElementById(button.dataset.voiceSearch);
        if (!Recognition || !input) return;
        button.hidden = false;
        button.addEventListener("click", () => {
            const recognition = new Recognition();
            recognition.lang = document.documentElement.lang || "en";
            recognition.interimResults = false;
            button.classList.add("is-listening");
            recognition.addEventListener("result", (event) => {
                input.value = event.results[0][0].transcript;
                if (input.form) input.form.requestSubmit();
            });
            recognition.addEventListener("end", () => button.classList.remove("is-listening"));
            recognition.start();
        });
    });

    // Photo gallery on the property page (buttons and arrow keys).
    document.querySelectorAll("[data-gallery]").forEach((gallery) => {
        const data = gallery.querySelector("[data-gallery-sources]");
        const image = gallery.querySelector("[data-gallery-image]");
        const counter = gallery.querySelector("[data-gallery-count]");
        if (!data || !image) return;
        const sources = JSON.parse(data.textContent);
        let index = 0;
        const show = (next) => {
            index = (next + sources.length) % sources.length;
            image.style.animation = "none";
            void image.offsetWidth;
            image.style.animation = "";
            image.src = sources[index];
            if (counter) counter.textContent = `${index + 1} / ${sources.length}`;
        };
        gallery.querySelector("[data-gallery-prev]").addEventListener("click", () => show(index - 1));
        gallery.querySelector("[data-gallery-next]").addEventListener("click", () => show(index + 1));
        gallery.addEventListener("keydown", (event) => {
            if (event.key === "ArrowLeft") show(index - 1);
            if (event.key === "ArrowRight") show(index + 1);
        });
        sources.slice(1).forEach((src) => { const preload = new Image(); preload.src = src; });
    });

    // Videos that play by themselves (<video data-autoplay>) start only when the visitor
    // has not asked for reduced motion; otherwise they stay on their poster frame.
    const reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const tryPlay = (video) => {
        const playing = video.play();
        if (playing && playing.catch) playing.catch(() => {});
    };
    document.querySelectorAll("video[data-autoplay]").forEach((video) => {
        if (!reduceMotion) tryPlay(video);
    });

    // Play / pause buttons for background video: <button data-video-toggle="#id">.
    document.querySelectorAll("[data-video-toggle]").forEach((button) => {
        const video = document.querySelector(button.dataset.videoToggle);
        if (!video) return;
        const icon = button.querySelector("i");
        const sync = () => {
            const paused = video.paused;
            button.setAttribute("aria-label", paused ? "Play background video" : "Pause background video");
            if (icon) icon.className = paused ? "fa-solid fa-play" : "fa-solid fa-pause";
        };
        button.addEventListener("click", () => {
            if (video.paused) tryPlay(video);
            else video.pause();
        });
        video.addEventListener("play", sync);
        video.addEventListener("pause", sync);
        sync();
    });

    // Preview clips in tour cards play while the card is hovered or has keyboard focus.
    document.querySelectorAll("video[data-preview]").forEach((video) => {
        const card = video.closest("a, [data-preview-card]") || video;
        const start = () => { if (!reduceMotion) tryPlay(video); };
        const stop = () => video.pause();
        card.addEventListener("mouseenter", start);
        card.addEventListener("mouseleave", stop);
        card.addEventListener("focusin", start);
        card.addEventListener("focusout", stop);
    });

    // Show the chosen file name inside .file-drop zones.
    document.querySelectorAll(".file-drop input[type=file]").forEach((input) => {
        const label = input.closest(".file-drop").querySelector("[data-file-name]");
        if (!label) return;
        input.addEventListener("change", () => {
            label.textContent = input.files.length ? input.files[0].name : label.dataset.fileName;
        });
    });
})();
