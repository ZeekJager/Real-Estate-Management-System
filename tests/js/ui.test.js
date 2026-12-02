import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { beforeEach, describe, expect, it } from "vitest";

// Vitest runs from the project root.
const source = readFileSync(resolve(process.cwd(), "js/ui.js"), "utf8");

/** Renders the given body HTML and runs js/ui.js against it, like a page load. */
function load(html) {
    document.documentElement.className = "no-js";
    document.body.className = "";
    document.body.innerHTML = html;
    new Function(source)();
}

const key = (name) => document.dispatchEvent(new KeyboardEvent("keydown", { key: name }));

beforeEach(() => {
    delete window.IntersectionObserver;
    delete window.SpeechRecognition;
    delete window.webkitSpeechRecognition;
});

describe("page setup", () => {
    it("removes the no-js class", () => {
        load("<main></main>");
        expect(document.documentElement.classList.contains("no-js")).toBe(false);
    });
});

describe("mobile menu", () => {
    const html = '<button data-menu-toggle aria-expanded="false">Menu</button>';

    it("opens and closes with the toggle button", () => {
        load(html);
        const button = document.querySelector("[data-menu-toggle]");

        button.click();
        expect(document.body.classList.contains("nav-open")).toBe(true);
        expect(button.getAttribute("aria-expanded")).toBe("true");

        button.click();
        expect(document.body.classList.contains("nav-open")).toBe(false);
        expect(button.getAttribute("aria-expanded")).toBe("false");
    });

    it("closes on Escape", () => {
        load(html);
        const button = document.querySelector("[data-menu-toggle]");
        button.click();

        key("Escape");
        expect(document.body.classList.contains("nav-open")).toBe(false);
        expect(button.getAttribute("aria-expanded")).toBe("false");
    });
});

describe("scroll reveal", () => {
    it("shows everything when IntersectionObserver is unavailable", () => {
        load('<div data-reveal id="a"></div><div data-stagger><p></p><p></p></div>');
        expect(document.getElementById("a").classList.contains("is-visible")).toBe(true);
        document.querySelectorAll("[data-stagger] > p").forEach((p) => {
            expect(p.hasAttribute("data-reveal")).toBe(true);
            expect(p.classList.contains("is-visible")).toBe(true);
        });
    });

    it("staggers children of [data-stagger]", () => {
        load("<div data-stagger><p></p><p></p><p></p></div>");
        const delays = [...document.querySelectorAll("p")].map((p) => p.style.getPropertyValue("--delay"));
        expect(delays).toEqual(["0s", "0.08s", "0.16s"]);
    });

    it("reveals elements only once they intersect", () => {
        const observed = [];
        let callback;
        window.IntersectionObserver = class {
            constructor(cb) { callback = cb; }
            observe(el) { observed.push(el); }
            unobserve() {}
        };
        load('<div data-reveal id="a"></div>');
        const el = document.getElementById("a");

        expect(el.classList.contains("is-visible")).toBe(false);
        callback([{ isIntersecting: true, target: el }]);
        expect(el.classList.contains("is-visible")).toBe(true);
        expect(observed).toContain(el);
    });
});

describe("password toggle", () => {
    it("switches between hidden and visible text", () => {
        load(`
            <input id="pw" type="password">
            <button data-toggle-password="pw" aria-label="Show password" aria-pressed="false"><i class="fa-solid fa-eye"></i></button>
        `);
        const input = document.getElementById("pw");
        const button = document.querySelector("[data-toggle-password]");

        button.click();
        expect(input.type).toBe("text");
        expect(button.getAttribute("aria-pressed")).toBe("true");
        expect(button.getAttribute("aria-label")).toBe("Hide password");
        expect(button.querySelector("i").classList.contains("fa-eye-slash")).toBe(true);

        button.click();
        expect(input.type).toBe("password");
        expect(button.getAttribute("aria-label")).toBe("Show password");
    });
});

describe("property gallery", () => {
    const html = `
        <div data-gallery>
            <img data-gallery-image src="/a.jpg">
            <span data-gallery-count>1 / 3</span>
            <button data-gallery-prev></button>
            <button data-gallery-next></button>
            <script type="application/json" data-gallery-sources>["/a.jpg","/b.jpg","/c.jpg"]</script>
        </div>`;

    it("moves forward and wraps around", () => {
        load(html);
        const image = document.querySelector("[data-gallery-image]");
        const next = document.querySelector("[data-gallery-next]");

        next.click();
        expect(image.getAttribute("src")).toBe("/b.jpg");
        expect(document.querySelector("[data-gallery-count]").textContent).toBe("2 / 3");
        next.click();
        next.click();
        expect(image.getAttribute("src")).toBe("/a.jpg");
    });

    it("goes back from the first photo to the last", () => {
        load(html);
        document.querySelector("[data-gallery-prev]").click();
        expect(document.querySelector("[data-gallery-image]").getAttribute("src")).toBe("/c.jpg");
        expect(document.querySelector("[data-gallery-count]").textContent).toBe("3 / 3");
    });

    it("supports the arrow keys", () => {
        load(html);
        const gallery = document.querySelector("[data-gallery]");
        gallery.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowRight" }));
        expect(document.querySelector("[data-gallery-image]").getAttribute("src")).toBe("/b.jpg");
        gallery.dispatchEvent(new KeyboardEvent("keydown", { key: "ArrowLeft" }));
        expect(document.querySelector("[data-gallery-image]").getAttribute("src")).toBe("/a.jpg");
    });
});

describe("voice search", () => {
    const html = '<form><input id="q"><button type="button" data-voice-search="q" hidden></button></form>';

    it("stays hidden when the browser has no speech recognition", () => {
        load(html);
        expect(document.querySelector("[data-voice-search]").hidden).toBe(true);
    });

    it("fills the field with the transcript and submits", () => {
        const listeners = {};
        window.SpeechRecognition = class {
            addEventListener(type, fn) { listeners[type] = fn; }
            start() {}
        };
        load(html);
        const button = document.querySelector("[data-voice-search]");
        const form = document.querySelector("form");
        let submitted = false;
        form.requestSubmit = () => { submitted = true; };

        expect(button.hidden).toBe(false);
        button.click();
        expect(button.classList.contains("is-listening")).toBe(true);
        listeners.result({ results: [[{ transcript: "villa in bole" }]] });
        listeners.end();

        expect(document.getElementById("q").value).toBe("villa in bole");
        expect(submitted).toBe(true);
        expect(button.classList.contains("is-listening")).toBe(false);
    });
});

describe("file drop", () => {
    it("shows the chosen file name and restores the hint when cleared", () => {
        load(`
            <label class="file-drop">
                <span data-file-name="Choose a photo">Choose a photo</span>
                <input type="file">
            </label>`);
        const input = document.querySelector("input[type=file]");
        const label = document.querySelector("[data-file-name]");

        Object.defineProperty(input, "files", { value: [{ name: "villa.jpg" }], configurable: true });
        input.dispatchEvent(new Event("change"));
        expect(label.textContent).toBe("villa.jpg");

        Object.defineProperty(input, "files", { value: [], configurable: true });
        input.dispatchEvent(new Event("change"));
        expect(label.textContent).toBe("Choose a photo");
    });
});

describe("video", () => {
    /** Replaces jsdom's media methods with a small fake that tracks paused state. */
    function fakeMedia(video) {
        let paused = true;
        Object.defineProperty(video, "paused", { get: () => paused, configurable: true });
        video.play = () => { paused = false; video.dispatchEvent(new Event("play")); return Promise.resolve(); };
        video.pause = () => { paused = true; video.dispatchEvent(new Event("pause")); };
        return video;
    }
    function loadWithMedia(html, reduce) {
        window.matchMedia = (query) => ({ matches: reduce && query.includes("reduced-motion") });
        document.documentElement.className = "no-js";
        document.body.innerHTML = html;
        document.querySelectorAll("video").forEach(fakeMedia);
        new Function(source)();
    }
    const hero = `
        <video id="hero-video" data-autoplay></video>
        <button data-video-toggle="#hero-video"><i class="fa-solid fa-pause"></i></button>`;

    it("autoplays data-autoplay videos and labels the pause button", () => {
        loadWithMedia(hero, false);
        const video = document.querySelector("video");
        const button = document.querySelector("button");
        expect(video.paused).toBe(false);
        expect(button.getAttribute("aria-label")).toBe("Pause background video");

        button.click();
        expect(video.paused).toBe(true);
        expect(button.getAttribute("aria-label")).toBe("Play background video");
        expect(button.querySelector("i").className).toBe("fa-solid fa-play");
    });

    it("leaves videos paused when reduced motion is requested", () => {
        loadWithMedia(hero, true);
        expect(document.querySelector("video").paused).toBe(true);
        expect(document.querySelector("button").getAttribute("aria-label")).toBe("Play background video");
    });

    it("plays tour previews on hover and keyboard focus", () => {
        loadWithMedia('<a href="#"><video data-preview></video><span>Tour</span></a>', false);
        const card = document.querySelector("a");
        const video = document.querySelector("video");

        card.dispatchEvent(new FocusEvent("focusin"));
        expect(video.paused).toBe(false);
        card.dispatchEvent(new FocusEvent("focusout"));
        expect(video.paused).toBe(true);
        card.dispatchEvent(new MouseEvent("mouseenter"));
        expect(video.paused).toBe(false);
    });
});
