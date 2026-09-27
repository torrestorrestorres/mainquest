/*

Page transitions: which element morphs (the transitions themselves are CSS: @view-transition in styles.css).
Loaded in <head> (tiny, blocking) - the listeners must exist before the first paint, when "pagereveal" fires.

    <el data-morph="slug">   -> image of an event, morphs into the detail hero

*/

{ // block: keeps the names out of the global scope (components.js / effects.js)
    /* Only ONE element per page may carry the name, otherwise all cards would fly around:
         leaving a page:   the element of the event we go to, or (going back) of the event we are on
         entering a page:  the element of the event we are on, or (coming back) of the event we came from
       No transition (reduced motion, unsupported browser) -> event.viewTransition is null -> nothing happens. */
    const MORPH_NAME = "event-morph";
    const eventSlug = (url) => {
        try {
            return new URL(url, location.href).pathname.match(/^\/events\/([a-z0-9-]+)\/?$/)?.[1] ?? null;
        } catch {
            return null;
        }
    };
    const storage = {
        get: (key) => { try { return sessionStorage.getItem(key); } catch { return null; } },
        set: (key, value) => { try { sessionStorage.setItem(key, value); } catch { /* private mode */ } },
    };

    const setMorph = (slug, viewTransition) => {
        document.querySelectorAll("[data-morph]").forEach((el) => { el.style.viewTransitionName = ""; });
        const target = slug && document.querySelector(`[data-morph="${CSS.escape(slug)}"]`);
        if (!target) return;
        target.style.viewTransitionName = MORPH_NAME;
        viewTransition.finished.finally(() => { target.style.viewTransitionName = ""; });
    };

    // browsers without the Navigation API don't tell pageswap where we go -> remember the clicked link
    let clickedUrl = null;
    document.addEventListener("click", (event) => {
        clickedUrl = event.target.closest("a[href]")?.href ?? null;
    }, true);

    window.addEventListener("pageswap", (event) => {
        storage.set("mq-last-page", location.href);
        if (!event.viewTransition) return;
        const destination = event.activation?.entry?.url ?? clickedUrl;
        setMorph(eventSlug(destination) ?? eventSlug(location.href), event.viewTransition);
    });

    window.addEventListener("pagereveal", (event) => {
        if (!event.viewTransition) return;
        const from = window.navigation?.activation?.from?.url ?? storage.get("mq-last-page");
        setMorph(eventSlug(location.href) ?? eventSlug(from), event.viewTransition);
    });
}
