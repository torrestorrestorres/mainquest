/*

Achievements: small "quest" rewards for visitors - a toast when unlocked + a trophy list in the footer.

Privacy: progress is only stored on the device (localStorage) after the visitor agreed
(question in the first toast), the choice can be changed in the trophy list. Nothing is sent anywhere.
Without consent achievements still work, but only until the next page load.

Triggers (data attributes):
    <el data-achievement="id">          -> unlocked when the page is shown (404, contact sent)
    <el data-achievement-click="id">    -> unlocked on click (calendar, share)
Special ones are coded below: all FAQ questions opened, 20 clicks on the logo, Konami code.

    <mq-trophies></mq-trophies>          -> trophy button + list (footer)

*/

{ // block: keeps the names out of the global scope (components.js / effects.js)
    /* secret: shown as "???" in the list until unlocked */
    const ACHIEVEMENTS = {
        "kontakt": { icon: "🏆", title: "Kontakt aufgenommen", text: "Deine Quest hat begonnen.", hint: "Schick uns eine Nachricht." },
        "save-the-date": { icon: "📅", title: "Save the Date", text: "Wir sehen uns!", hint: "Trag ein Event in deinen Kalender ein." },
        "hype": { icon: "📣", title: "Hype-Maschine", text: "Crew wird zusammengestellt.", hint: "Teile ein Event." },
        "wissensdurst": { icon: "📚", title: "Wissensdurst", text: "Keine Fragen mehr offen.", hint: "Öffne alle Fragen auf der Startseite." },
        "verlaufen": { icon: "🌀", title: "Verlaufen", text: "Diese Quest gibt es nicht … oder doch?", hint: "Finde eine Seite, die es nicht gibt." },
        "klick-maniac": { icon: "🖱️", title: "Klick-Maniac", text: "Alles okay bei dir?", secret: true },
        "cheater": { icon: "🎮", title: "Cheater", text: "+30 Leben", secret: true },
    };

    const STORAGE_KEY = "mq-achievements";
    const TOAST_MS = 4500;          // how long a toast stays
    const CONSENT_MS = 12000;       // toast with the storage question stays longer
    const LOGO_CLICKS = 20;         // clicks for "Klick-Maniac" ...
    const LOGO_CLICK_PAUSE = 2000;  // ... a longer pause starts counting again
    const KONAMI = ["arrowup", "arrowup", "arrowdown", "arrowdown", "arrowleft", "arrowright", "arrowleft", "arrowright", "b", "a"];
    const reducedMotion = () => window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    /* ---------- state: consent = "yes" | "no" | null (not asked yet) ---------- */

    const saved = (() => {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
        } catch {
            return {};
        }
    })();
    const state = {
        consent: saved.consent ?? null,
        unlocked: saved.consent === "yes" ? (saved.unlocked ?? {}) : {},
    };

    const save = () => {
        try {
            if (state.consent === "yes") {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({ consent: "yes", unlocked: state.unlocked }));
            } else if (state.consent === "no") {
                // only the "no" is kept, so we don't ask on every page
                localStorage.setItem(STORAGE_KEY, JSON.stringify({ consent: "no" }));
            }
        } catch {
            // storage blocked (private mode) - achievements still work for this page
        }
    };

    const setConsent = (value) => {
        // "no" after "yes" = delete progress (trophy list). "no" in the first toast keeps this page's achievements.
        if (value === "no" && state.consent === "yes") state.unlocked = {};
        state.consent = value;
        save();
        document.dispatchEvent(new CustomEvent("mq-achievements-change"));
    };

    const unlock = (id) => {
        if (!ACHIEVEMENTS[id] || state.unlocked[id]) return;
        state.unlocked[id] = new Date().toISOString();
        save();
        document.dispatchEvent(new CustomEvent("mq-achievements-change"));
        toasts.push(id);
        showNextToast();
    };

    /* ---------- toasts: one at a time, the others wait ---------- */

    const toasts = [];
    let toastVisible = false;
    let region = null;

    const showNextToast = () => {
        if (toastVisible || !toasts.length) return;
        toastVisible = true;

        region ??= document.body.appendChild(Object.assign(document.createElement("div"), { className: "achievement-toasts" }));
        region.setAttribute("aria-live", "polite");

        const achievement = ACHIEVEMENTS[toasts.shift()];
        const askConsent = state.consent === null;
        const toast = document.createElement("div");
        toast.className = "achievement-toast";
        toast.innerHTML = `
            <span class="achievement-icon" aria-hidden="true">${achievement.icon}</span>
            <span class="achievement-text">
                <small>Achievement freigeschaltet</small>
                <strong>${achievement.title}</strong>
                <span>${achievement.text}</span>
            </span>
            ${askConsent ? `
            <span class="achievement-consent">
                <span>Fortschritt auf diesem Gerät speichern?</span>
                <span class="achievement-consent-buttons">
                    <button type="button" data-consent="yes">Ja</button>
                    <button type="button" data-consent="no">Nein</button>
                </span>
            </span>` : ""}
        `;
        region.append(toast);

        const close = () => {
            clearTimeout(timer);
            toast.classList.add("is-leaving");
            toast.addEventListener("animationend", () => {
                toast.remove();
                toastVisible = false;
                showNextToast();
            }, { once: true });
        };
        const timer = setTimeout(close, askConsent ? CONSENT_MS : TOAST_MS);

        toast.addEventListener("click", (event) => {
            const button = event.target.closest("[data-consent]");
            if (!button) return;
            setConsent(button.dataset.consent);
            close();
        });
    };

    /* ---------- confetti (Konami code) ---------- */

    const confetti = () => {
        if (reducedMotion()) return;
        const box = document.createElement("div");
        box.className = "confetti";
        box.setAttribute("aria-hidden", "true");
        for (let i = 0; i < 90; i++) {
            const piece = document.createElement("span");
            piece.style.setProperty("--x", `${Math.random() * 100}vw`);
            piece.style.setProperty("--drift", `${(Math.random() - 0.5) * 30}vw`);
            piece.style.setProperty("--spin", `${(Math.random() - 0.5) * 1440}deg`);
            piece.style.setProperty("--delay", `${Math.random() * 400}ms`);
            piece.style.setProperty("--duration", `${1800 + Math.random() * 1400}ms`);
            box.append(piece);
        }
        document.body.append(box);
        setTimeout(() => box.remove(), 4000);
    };

    /* ---------- triggers ---------- */

    // on page load (after the page transition)
    setTimeout(() => {
        document.querySelectorAll("[data-achievement]").forEach((el) => unlock(el.dataset.achievement));
    }, 700);

    document.addEventListener("click", (event) => {
        const trigger = event.target.closest("[data-achievement-click]");
        if (trigger) unlock(trigger.dataset.achievementClick);
    });

    // all FAQ questions opened ("toggle" doesn't bubble -> capture)
    const faqItems = document.querySelectorAll(".faq-item");
    const openedFaq = new Set();
    document.addEventListener("toggle", (event) => {
        if (!event.target.matches?.(".faq-item") || !event.target.open) return;
        openedFaq.add(event.target);
        if (openedFaq.size === faqItems.length) unlock("wissensdurst");
    }, true);

    // logo: button press feedback on every click, 20 quick clicks = achievement
    let logoClicks = 0;
    let lastLogoClick = 0;
    document.addEventListener("click", (event) => {
        const logo = event.target.closest(".nav-logo");
        if (!logo) return;
        logo.classList.remove("is-pressed");
        void logo.offsetWidth; // restart the animation
        logo.classList.add("is-pressed");

        const now = Date.now();
        logoClicks = now - lastLogoClick < LOGO_CLICK_PAUSE ? logoClicks + 1 : 1;
        lastLogoClick = now;
        if (logoClicks >= LOGO_CLICKS) unlock("klick-maniac");
    });

    // Konami code: ↑ ↑ ↓ ↓ ← → ← → B A (not while typing in a form)
    let keys = [];
    document.addEventListener("keydown", (event) => {
        if (event.target.closest?.("input, textarea, select, [contenteditable]")) return;
        keys = [...keys, event.key.toLowerCase()].slice(-KONAMI.length);
        if (keys.join() !== KONAMI.join()) return;
        keys = [];
        confetti();
        unlock("cheater");
    });

    /* ---------- <mq-trophies>: button "🏆 2/7" (only after the first achievement) + list ---------- */

    class MqTrophies extends HTMLElement {
        connectedCallback() {
            this.innerHTML = `
                <button class="trophy-button" type="button" hidden aria-haspopup="dialog"></button>
                <dialog class="trophy-dialog" aria-labelledby="trophy-title">
                    <div class="trophy-head">
                        <h2 id="trophy-title">Achievements</h2>
                        <button class="trophy-close" type="button" aria-label="Schließen">×</button>
                    </div>
                    <ul class="trophy-list"></ul>
                    <p class="trophy-storage"></p>
                </dialog>
            `;
            this.button = this.querySelector(".trophy-button");
            this.dialog = this.querySelector("dialog");

            this.button.addEventListener("click", () => this.dialog.showModal());
            this.querySelector(".trophy-close").addEventListener("click", () => this.dialog.close());
            // click on the dark backdrop closes the list
            this.dialog.addEventListener("click", (event) => {
                if (event.target === this.dialog) this.dialog.close();
            });
            this.dialog.addEventListener("click", (event) => {
                const button = event.target.closest("[data-consent]");
                if (button) setConsent(button.dataset.consent);
            });

            document.addEventListener("mq-achievements-change", () => this.update());
            this.update();
        }

        update() {
            const ids = Object.keys(ACHIEVEMENTS);
            const count = ids.filter((id) => state.unlocked[id]).length;

            this.button.hidden = count === 0;
            this.button.innerHTML = `<span aria-hidden="true">🏆</span> ${count}/${ids.length}`;
            this.button.setAttribute("aria-label", `Achievements: ${count} von ${ids.length}`);

            this.querySelector(".trophy-list").innerHTML = ids.map((id) => {
                const achievement = ACHIEVEMENTS[id];
                const unlocked = Boolean(state.unlocked[id]);
                const hidden = achievement.secret && !unlocked;
                return `
                    <li class="${unlocked ? "" : "is-locked"}">
                        <span class="achievement-icon" aria-hidden="true">${unlocked ? achievement.icon : "🔒"}</span>
                        <span class="achievement-text">
                            <strong>${hidden ? "???" : achievement.title}</strong>
                            <span>${unlocked ? achievement.text : hidden ? "Geheimes Achievement" : achievement.hint}</span>
                        </span>
                    </li>`;
            }).join("");

            this.querySelector(".trophy-storage").innerHTML = state.consent === "yes"
                ? `Dein Fortschritt wird nur auf diesem Gerät gespeichert.
                   <button type="button" data-consent="no">Fortschritt löschen</button>`
                : `Dein Fortschritt wird nicht gespeichert und ist beim nächsten Seitenwechsel weg.
                   <button type="button" data-consent="yes">Fortschritt speichern</button>`;
        }
    }

    customElements.define("mq-trophies", MqTrophies);
}
