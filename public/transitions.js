/*

Page transitions: which element morphs (the transitions themselves are CSS: @view-transition in styles.css).
Loaded in <head> (tiny, blocking) - the listeners must exist before the first paint, when "pagereveal" fires.

    <el data-morph="slug">   -> image of an event (card / next quest), morphs into the image layer of the detail hero

While the image morphs, <html> carries a class (CSS in styles.css):
    .morph-in    new page, until the image has arrived -> hero image sharp + without overlay like the card,
                 afterwards blur + darkening fade in
    .morph-out   page we leave -> same, so the image that flies back to the card is sharp too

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

    const root = document.documentElement;

    const setMorph = (slug, viewTransition, stateClass) => {
        document.querySelectorAll("[data-morph]").forEach((el) => { el.style.viewTransitionName = ""; });
        const target = slug && document.querySelector(`[data-morph="${CSS.escape(slug)}"]`);
        if (!target) return;
        target.style.viewTransitionName = MORPH_NAME;
        root.classList.add(stateClass);
        viewTransition.finished.finally(() => {
            target.style.viewTransitionName = "";
            root.classList.remove("morph-in");
        });
    };

    // pagereveal also fires when a page comes back from the back/forward cache,
    // it then still has the state of the moment we left it
    const resetMorphState = () => root.classList.remove("morph-in", "morph-out");

    // browsers without the Navigation API don't tell pageswap where we go -> remember the clicked link
    let clickedUrl = null;
    document.addEventListener("click", (event) => {
        clickedUrl = event.target.closest("a[href]")?.href ?? null;
    }, true);

    window.addEventListener("pageswap", (event) => {
        storage.set("mq-last-page", location.href);
        if (!event.viewTransition) return;
        const destination = event.activation?.entry?.url ?? clickedUrl;
        setMorph(eventSlug(destination) ?? eventSlug(location.href), event.viewTransition, "morph-out");
    });

    window.addEventListener("pagereveal", (event) => {
        resetMorphState();
        if (!event.viewTransition) return;
        const from = window.navigation?.activation?.from?.url ?? storage.get("mq-last-page");
        setMorph(eventSlug(location.href) ?? eventSlug(from), event.viewTransition, "morph-in");
    });
}
