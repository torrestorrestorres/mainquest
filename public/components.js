/*

Web Components (Custom Elements) for MainQuest.

No Shadow DOM: the rendered markup lives in the normal DOM,
so design.css and styles.css style it like any other HTML.

Each component renders once from its attributes + inner content.

    <mq-label variant="light">Text</mq-label>
    <mq-marquee duration="30s" copies="2"> logos </mq-marquee>
    <mq-carousel start="center"> images </mq-carousel>
    <mq-stat value="30+" heading="Title"> text </mq-stat>
    <mq-faq-item heading="Question" open> answer </mq-faq-item>
    <mq-team-member name="Name" role="Role" tagline="*Word* text" img="path.png" shape="1"> text on the back (optional) </mq-team-member>
    <mq-nav></mq-nav>   (links: NAV_LINKS below)
    <mq-nav-toggle controls="nav-links"></mq-nav-toggle>
    <mq-event-card img date location category heading link link-label morph> text </mq-event-card>
    <mq-event-filter for="grid-id"></mq-event-filter>
    <mq-countdown until="2026-10-31T19:00:00+01:00" end="…"></mq-countdown>
    <mq-share url="…" title-text="…" text="…" label="Teilen"></mq-share>

*/

const escapeHtml = (value = "") =>
    String(value).replace(/[&<>"']/g, (char) => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;",
    })[char]);

const prefersReducedMotion = () => window.matchMedia("(prefers-reduced-motion: reduce)").matches;

/* Calls callback once, as soon as the element scrolls into view */
const onceVisible = (element, callback, threshold = 0.3) => {
    const observer = new IntersectionObserver((entries) => {
        if (!entries[0].isIntersecting) return;
        observer.disconnect();
        callback();
    }, { threshold });
    observer.observe(element);
};

/* Position of an element among its siblings of the same tag (0-based) */
const siblingIndex = (element) =>
    [...element.parentElement.children]
        .filter((el) => el.localName === element.localName)
        .indexOf(element);

/* Base class: renders exactly once, passes the original inner HTML to render() */
class MqElement extends HTMLElement {
    #rendered = false;

    connectedCallback() {
        if (this.#rendered) return;
        this.#rendered = true;
        this.innerHTML = this.render(this.innerHTML.trim());
        this.afterRender?.();
    }

    attr(name, fallback = "") {
        return escapeHtml(this.getAttribute(name) ?? fallback);
    }
}

/* Exclamation icon + text. variant="light" = white icon for dark backgrounds */
const LABEL_ICONS = {
    dark: "/imgs/exclamationBrown.png",
    light: "/imgs/exclamationWhite.png",
};

class MqLabel extends MqElement {
    render(content) {
        const variant = this.getAttribute("variant") ?? "dark";
        const icon = this.getAttribute("icon") ?? LABEL_ICONS[variant] ?? LABEL_ICONS.dark;

        return `
            <img class="label-icon" src="${escapeHtml(icon)}" alt="">
            <span class="label-text">${content}</span>
        `;
    }
}

/* Endless scrolling row. Content is repeated `copies` times, the copies are hidden for screen readers */
class MqMarquee extends MqElement {
    render(content) {
        const duration = this.getAttribute("duration");
        if (duration) this.style.setProperty("--marquee-duration", duration);

        const copies = Math.max(2, Number(this.getAttribute("copies")) || 2);

        return Array.from({ length: copies }, (_, index) => `
            <div class="marquee-group"${index > 0 ? ' aria-hidden="true"' : ""}>${content}</div>
        `).join("");
    }

    // links in the copies can't be reached with the tab key (they are only decoration)
    afterRender() {
        this.querySelectorAll(".marquee-group[aria-hidden] a").forEach((link) => { link.tabIndex = -1; });
    }
}

/* Horizontal scroller: native scroll for touch/trackpad + drag with the mouse.
   start="center" scrolls to the middle initially, so both edges are cut off. */
class MqCarousel extends MqElement {
    render(content) {
        return content;
    }

    afterRender() {
        if (!this.hasAttribute("tabindex")) this.tabIndex = 0;

        if (this.getAttribute("start") === "center") {
            this.scrollLeft = (this.scrollWidth - this.clientWidth) / 2;
        }

        this.#enableMouseDrag();
    }

    #enableMouseDrag() {
        let startX = 0;
        let startScroll = 0;
        let moved = false;

        this.addEventListener("pointerdown", (event) => {
            if (event.pointerType !== "mouse" || event.button !== 0) return;
            startX = event.clientX;
            startScroll = this.scrollLeft;
            moved = false;
            this.setPointerCapture(event.pointerId);
            this.classList.add("is-dragging");
        });

        this.addEventListener("pointermove", (event) => {
            if (!this.classList.contains("is-dragging")) return;
            const distance = event.clientX - startX;
            if (Math.abs(distance) > 3) moved = true;
            this.scrollLeft = startScroll - distance;
        });

        const stopDrag = () => this.classList.remove("is-dragging");
        this.addEventListener("pointerup", stopDrag);
        this.addEventListener("pointercancel", stopDrag);

        // no native image dragging, no click after a drag
        this.addEventListener("dragstart", (event) => event.preventDefault());
        this.addEventListener("click", (event) => {
            if (!moved) return;
            event.preventDefault();
            event.stopPropagation();
            moved = false;
        }, true);
    }
}

/* Big number with dashed line, heading and text.
   When scrolled into view, the first number in `value` counts up (e.g. "16,4M Leute" -> 0,0 … 16,4)
   and the dashed line draws itself. `no-count` disables counting, `duration` sets the time in ms. */
class MqStat extends MqElement {
    #count = null;

    render(content) {
        const value = this.getAttribute("value") ?? "";
        const counts = !this.hasAttribute("no-count") && !prefersReducedMotion();
        this.#count = counts ? parseCount(value) : null;

        return `
            <p class="stat-value dashed-line">
                <span class="visually-hidden">${escapeHtml(value)}</span>
                <span class="stat-number" aria-hidden="true">${escapeHtml(this.#count ? this.#count.format(0) : value)}</span>
            </p>
            <p class="stat-heading">${this.attr("heading")}</p>
            <p class="stat-text">${content}</p>
        `;
    }

    afterRender() {
        onceVisible(this, () => {
            this.classList.add("is-visible");
            if (this.#count) this.#countUp();
        }, 0.5);
    }

    #countUp() {
        const output = this.querySelector(".stat-number");
        const duration = Number(this.getAttribute("duration")) || 1500;
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3); // ease-out
            output.textContent = this.#count.format(this.#count.target * eased);
            if (progress < 1) requestAnimationFrame(tick);
        };

        requestAnimationFrame(tick);
    }
}

/* "16,4M Leute" -> { target: 16.4, format(n) -> "<n>M Leute" } (German decimal comma) */
const parseCount = (value) => {
    const match = value.match(/\d+(?:,\d+)?/);
    if (!match) return null;

    const prefix = value.slice(0, match.index);
    const suffix = value.slice(match.index + match[0].length);
    const decimals = match[0].split(",")[1]?.length ?? 0;
    const target = Number(match[0].replace(",", "."));

    const format = (number) => prefix + number.toLocaleString("de-DE", {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
        useGrouping: false,
    }) + suffix;

    return { target, format };
};

/* Accordion entry. Number is generated from the position unless `number` is set.
   All items with the same `group` (default "faq") are exclusive: only one is open.
   The answer repeats number + heading, only shown in the desktop panel (styles.css). */
const FAQ_ICON = "/imgs/accordionPlus.svg";

class MqFaqItem extends MqElement {
    render(content) {
        const number = this.getAttribute("number") ?? String(siblingIndex(this) + 1).padStart(2, "0");
        const open = this.hasAttribute("open") ? " open" : "";

        return `
            <details class="faq-item" name="${this.attr("group", "faq")}"${open}>
                <summary class="faq-summary">
                    <span class="faq-number">${escapeHtml(number)}</span>
                    <span class="faq-question">${this.attr("heading")}</span>
                    <img class="faq-icon" src="${this.attr("icon", FAQ_ICON)}" alt="">
                </summary>
                <div class="faq-answer">
                    <p class="faq-answer-heading" aria-hidden="true">
                        <span class="faq-answer-number">${escapeHtml(number)}</span>
                        ${this.attr("heading")}
                    </p>
                    <div class="faq-answer-text">${content}</div>
                </div>
            </details>
        `;
    }
}

/* Team card: role + name on top, slanted photo in the middle, slogan + "approved." at the bottom.
   With inner content the image becomes a button: click / tap flips it, the back shows the content
   (same silhouette as the photo). A small icon that wiggles once shows that it can be flipped.
   Tilts into place when scrolled into view (--i = position, used for the stagger in CSS).
   On devices with a mouse the image tilts towards the cursor, `tilt` = max angle in deg. */
const FLIP_ICON = `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
    stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 3v6h-6"/></svg>`;

class MqTeamMember extends MqElement {
    render(content) {
        const name = this.getAttribute("name") ?? "";
        const img = this.getAttribute("img") ?? "";

        // shape="1"…"5": slanted shape via CSS (normal photo). Without: the PNG is already cut out.
        const shape = this.getAttribute("shape") ?? "";
        if (/^\d$/.test(shape)) this.classList.add("team-shaped", `team-shape-${shape}`);

        const faces = `
            <span class="team-tilt">
                <span class="team-flip-inner">
                    <span class="team-face team-face--front">
                        <img class="team-image" src="${escapeHtml(img)}" alt="${this.attr("alt", `Portrait von ${name}`)}" loading="lazy">
                    </span>
                    ${content ? `
                    <span class="team-face team-face--back" aria-hidden="true">
                        <span class="team-back-shape"><span class="team-back-text">${content}</span></span>
                    </span>` : ""}
                </span>
            </span>
        `;

        // cut-out PNG: the back uses the photo as mask -> same silhouette (only harmless paths inside url())
        const mask = !shape && /^[\w\/.\-]+$/.test(img) ? ` style="--team-mask: url('${img}')"` : "";

        const media = content
            ? `<button class="team-flip" type="button" aria-pressed="false" aria-label="${escapeHtml(name)}: Bild umdrehen"${mask}>
                    ${faces}
                    <span class="team-flip-hint" aria-hidden="true">${FLIP_ICON}</span>
               </button>
               <p class="visually-hidden">${content}</p>`
            : `<div class="team-flip">${faces}</div>`;

        // slogan: *word* = highlighted (same rule as the rich texts in app/home.php)
        const tagline = escapeHtml(this.getAttribute("tagline") ?? "")
            .replace(/\*(.+?)\*/g, '<span class="highlighted">$1</span>');

        return `
            <div class="team-card">
                <div class="team-head">
                    <p class="team-role">${this.attr("role")}</p>
                    <h3 class="team-name">${escapeHtml(name)}</h3>
                </div>
                <div class="team-media">${media}</div>
                <div class="team-foot">
                    <p class="team-tagline">${tagline}</p>
                    <span class="team-approved"><img src="/imgs/q-icon-dark.svg" alt="" width="114" height="111">approved.</span>
                </div>
            </div>
        `;
    }

    afterRender() {
        this.style.setProperty("--i", siblingIndex(this));
        onceVisible(this, () => this.classList.add("is-visible"), 0.25);

        const button = this.querySelector("button.team-flip");
        button?.addEventListener("click", () => {
            const flipped = this.classList.toggle("is-flipped");
            button.setAttribute("aria-pressed", String(flipped));
            this.classList.add("has-interacted"); // no more wiggle hint after the first click
        });

        const canHover = window.matchMedia("(hover: hover) and (pointer: fine)").matches;
        if (canHover && !prefersReducedMotion()) this.#enableHoverTilt();
    }

    #enableHoverTilt() {
        const area = this.querySelector(".team-flip");
        const tilt = this.querySelector(".team-tilt");
        const maxTilt = Number(this.getAttribute("tilt")) || 8;

        area.addEventListener("pointermove", (event) => {
            const rect = area.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            tilt.style.setProperty("--tilt-x", `${(-y * maxTilt).toFixed(2)}deg`);
            tilt.style.setProperty("--tilt-y", `${(x * maxTilt).toFixed(2)}deg`);
        });

        area.addEventListener("pointerleave", () => {
            tilt.style.removeProperty("--tilt-x");
            tilt.style.removeProperty("--tilt-y");
        });
    }
}

/* Main navigation, shared by all pages -> edit the links only here.
   On the landing page, links to its sections become plain anchors (/#team -> #team).
   The link of the current page (or its sub pages, /events/…) gets aria-current="page". */
const NAV_LINKS = [
    { label: "Unsere Events", href: "/events", badge: "!" },
    { label: "Collabs", href: "/collabs" },
    { label: "Über Uns", href: "/#team" },
    { label: "Kontakt", href: "/kontakt" },
];

class MqNav extends MqElement {
    render() {
        const path = location.pathname.replace(/\/index\.php$/, "/");
        const isHome = path === "/";
        const resolve = (href) => isHome && href.startsWith("/#") ? href.slice(1) : href;
        const isCurrent = (href) => href.startsWith("/") && !href.includes("#")
            && (path === href || path.startsWith(`${href}/`));

        const links = NAV_LINKS.map(({ label, href, badge }) => {
            const current = isCurrent(href) ? ' aria-current="page"' : "";
            const badgeAttr = badge ? ` data-badge="${escapeHtml(badge)}"` : "";
            return `<li><a href="${escapeHtml(resolve(href))}"${current}${badgeAttr}>${escapeHtml(label)}</a></li>`;
        }).join("");

        return `
            <nav class="main-nav" data-sticky aria-label="Hauptnavigation">
                <a class="nav-logo" href="${isHome ? "#hero" : "/"}">
                    <img src="/imgs/wortlogo.png" alt="MainQuest" width="166" height="52">
                </a>
                <mq-nav-toggle controls="nav-links"></mq-nav-toggle>
                <ul class="nav-links" id="nav-links">${links}</ul>
            </nav>
        `;
    }
}

/* Event card: image, category, date + location, heading, short text, link.
   date as ISO (2025-10-31) -> shown as 31.10.2025. External links open in a new tab.
   The whole card is clickable: the heading is the link, its ::after covers the card (styles.css).
   The "Zum Recap" arrow is only the visible hint (hidden for screen readers, they get the heading link).
   Fades in when scrolled into view (--i = position, used for the stagger in CSS). */
class MqEventCard extends MqElement {
    render(content) {
        const heading = this.getAttribute("heading") ?? "";
        const date = this.getAttribute("date");
        const category = this.getAttribute("category");
        const link = this.getAttribute("link");
        const external = /^https?:\/\//.test(link ?? "");

        const target = external ? ' target="_blank" rel="noopener"' : "";

        const meta = [
            date && `<time datetime="${escapeHtml(date)}">${formatDate(date)}</time>`,
            this.getAttribute("location") && this.attr("location"),
        ].filter(Boolean).join(" · ");

        return `
            <article class="event-card">
                <div class="event-media">
                    <img class="event-image" src="${this.attr("img")}" alt="${this.attr("alt")}" loading="lazy"${this.getAttribute("morph") ? ` data-morph="${this.attr("morph")}"` : ""}>
                    ${category ? `<span class="event-category">${escapeHtml(category)}</span>` : ""}
                </div>
                ${meta ? `<p class="event-meta">${meta}</p>` : ""}
                <h3 class="event-title">${link
                    ? `<a class="event-card-link" href="${escapeHtml(link)}"${target}>${escapeHtml(heading)}</a>`
                    : escapeHtml(heading)}</h3>
                ${content ? `<p class="event-text">${content}</p>` : ""}
                ${link ? `
                    <span class="link-arrow link-arrow--small dashed-line" aria-hidden="true">
                        <span>→</span> ${this.attr("link-label", "Zum Recap")}
                    </span>` : ""}
            </article>
        `;
    }

    afterRender() {
        this.style.setProperty("--i", siblingIndex(this));
        onceVisible(this, () => this.classList.add("is-visible"), 0.2);
    }
}

const formatDate = (iso) => new Date(iso).toLocaleDateString("de-DE", {
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
    timeZone: "UTC",
});

/* Filter chips for event cards. The chips are generated from the `category`
   attributes of the cards inside the element with id `for`. */
class MqEventFilter extends MqElement {
    #grid = null;

    render() {
        this.#grid = document.getElementById(this.getAttribute("for"));
        const cards = [...this.#grid.querySelectorAll("mq-event-card[category]")];
        const categories = [...new Set(cards.map((card) => card.getAttribute("category")))];

        const chip = (label, value, pressed) =>
            `<button class="filter-chip" type="button" data-value="${escapeHtml(value)}" aria-pressed="${pressed}">${escapeHtml(label)}</button>`;

        return `
            <div class="filter-chips" role="group" aria-label="${this.attr("label", "Events filtern")}">
                ${chip(this.getAttribute("all-label") ?? "Alle", "", true)}
                ${categories.map((category) => chip(category, category, false)).join("")}
            </div>
        `;
    }

    afterRender() {
        this.addEventListener("click", (event) => {
            const selected = event.target.closest(".filter-chip");
            if (!selected) return;

            const value = selected.dataset.value;
            this.querySelectorAll(".filter-chip").forEach((chip) =>
                chip.setAttribute("aria-pressed", String(chip === selected)));
            this.#grid.querySelectorAll("mq-event-card").forEach((card) => {
                card.hidden = value !== "" && card.getAttribute("category") !== value;
            });
        });
    }
}

/* Countdown to an event: "34 Tage 05 Std 12 Min" (seconds on the last day).
   until = start (ISO with time zone), end = optional end -> "Die Quest läuft!" in between, hidden afterwards. */
class MqCountdown extends MqElement {
    #timer = null;

    render() {
        return `<span class="countdown" role="timer" aria-label="${this.attr("label", "Countdown")}"></span>`;
    }

    afterRender() {
        this.#update();
        this.#timer = setInterval(() => this.#update(), 1000);
    }

    disconnectedCallback() {
        clearInterval(this.#timer);
    }

    #update() {
        const now = Date.now();
        const start = Date.parse(this.getAttribute("until"));
        const end = Date.parse(this.getAttribute("end") ?? "") || start;
        const output = this.querySelector(".countdown");

        if (Number.isNaN(start) || now > end) {
            this.hidden = true;
            clearInterval(this.#timer);
            return;
        }
        if (now >= start) {
            output.innerHTML = `<span class="countdown-live">Die Quest läuft!</span>`;
            return;
        }

        const seconds = Math.floor((start - now) / 1000);
        const days = Math.floor(seconds / 86400);
        const parts = [
            [days, days === 1 ? "Tag" : "Tage"],
            [Math.floor(seconds / 3600) % 24, "Std"],
            [Math.floor(seconds / 60) % 60, "Min"],
        ];
        if (days === 0) parts.push([seconds % 60, "Sek"]);

        output.innerHTML = parts.map(([value, unit]) => `
            <span class="countdown-part">
                <span class="countdown-value">${String(value).padStart(2, "0")}</span>
                <span class="countdown-unit">${unit}</span>
            </span>`).join("");
    }
}

/* Share button: native share sheet on phones (WhatsApp, Instagram …), otherwise copies the link */
class MqShare extends MqElement {
    render() {
        return `
            <button class="link-arrow link-arrow--small dashed-line share-button" type="button">
                <span aria-hidden="true">→</span> <span class="share-label">${this.attr("label", "Teilen")}</span>
            </button>
        `;
    }

    afterRender() {
        const button = this.querySelector("button");
        const label = this.querySelector(".share-label");
        const data = {
            title: this.getAttribute("title-text") ?? document.title,
            text: this.getAttribute("text") ?? "",
            url: this.getAttribute("url") ?? location.href,
        };

        button.addEventListener("click", async () => {
            if (navigator.share) {
                try {
                    await navigator.share(data);
                } catch {
                    // closed the share sheet - nothing to do
                }
                return;
            }
            try {
                await navigator.clipboard.writeText(data.url);
                label.textContent = "Link kopiert ✓";
            } catch {
                label.textContent = data.url;
            }
            setTimeout(() => { label.textContent = this.getAttribute("label") ?? "Teilen"; }, 2500);
        });
    }
}

/* Burger button: toggles .is-open on the surrounding <nav> */
class MqNavToggle extends MqElement {
    render() {
        return `
            <button class="nav-toggle-button" type="button" aria-expanded="false"
                    aria-controls="${this.attr("controls")}" aria-label="${this.attr("label", "Menü")}">
                <span class="nav-toggle-bar"></span>
                <span class="nav-toggle-bar"></span>
                <span class="nav-toggle-bar"></span>
            </button>
        `;
    }

    afterRender() {
        const nav = this.closest("nav");
        const button = this.querySelector("button");

        const setOpen = (open) => {
            nav.classList.toggle("is-open", open);
            button.setAttribute("aria-expanded", String(open));
        };

        button.addEventListener("click", () => setOpen(!nav.classList.contains("is-open")));
        nav.addEventListener("click", (event) => {
            if (event.target.closest("a")) setOpen(false);
        });
    }
}

customElements.define("mq-label", MqLabel);
customElements.define("mq-marquee", MqMarquee);
customElements.define("mq-carousel", MqCarousel);
customElements.define("mq-stat", MqStat);
customElements.define("mq-faq-item", MqFaqItem);
customElements.define("mq-team-member", MqTeamMember);
customElements.define("mq-nav-toggle", MqNavToggle);
customElements.define("mq-nav", MqNav);
customElements.define("mq-event-card", MqEventCard);
customElements.define("mq-event-filter", MqEventFilter);
customElements.define("mq-countdown", MqCountdown);
customElements.define("mq-share", MqShare);
