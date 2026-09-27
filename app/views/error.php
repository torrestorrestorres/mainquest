<?php
/* Error page (500). Uses no database - it may be the reason for the error. */
view('partials/head', ['title' => 'Fehler']);
?>

<section id="hero" class="hero--compact">
    <div class="hero-content">
        <mq-label variant="light">Fehler</mq-label>
        <h1 class="heading-xl">Da ist etwas<br> schiefgelaufen.</h1>
    </div>
    <div class="hero-footer">
        <p class="hero-text">
            Unsere Quest ist kurz ins Stolpern geraten. Wir wurden informiert und kümmern uns darum.
            Versuch es gleich nochmal.
        </p>
        <a class="button" href="/">
            <span class="button-label">Zur Startseite</span>
            <span class="button-icon" aria-hidden="true">→</span>
        </a>
    </div>
</section>

<?php view('partials/scripts'); ?>
</body>
</html>
