<?php
/*
 * /pitch/<token>: password-protected pitch deck download. Only reachable via the secret link
 * (never linked on the site, not in the sitemap, noindex). Logic + security: app/pitch_decks.php
 *   GET               password form, after unlocking: title + download button
 *   POST              checks the password -> unlock cookie for this link -> back to GET
 *   /download         the PDF (only when unlocked, otherwise back to the form)
 */
require __DIR__ . '/../app/bootstrap.php';

pitch_private_headers();
$deck = pitch_deck_find_by_token((string) ($_GET['token'] ?? '')) ?? not_found();
$status = pitch_deck_status($deck);
$url = '/pitch/' . $deck['token'];

if ($status === 'active' && isset($_GET['download'])) {
    pitch_is_unlocked($deck) ? pitch_deck_send($deck) : redirect($url);
}

$error = null;
if ($status === 'active' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = pitch_unlock_attempt($deck, (string) ($_POST['password'] ?? ''));
    if ($result === true) {
        redirect($url);
    }
    $error = $result;
}

$unlocked = $status === 'active' && pitch_is_unlocked($deck);
if ($status !== 'active') {
    http_response_code(410);   // "gone": deactivated or expired
}

// generic title + description: link previews (WhatsApp, Slack, …) don't reveal anything
view('partials/head', [
    'title' => 'Pitch-Deck',
    'description' => 'Geschützter Download von MainQuest.',
    'noindex' => true,
]);
?>

<section id="hero" class="hero--compact hero--mini">
    <div class="hero-content">
        <mq-label variant="light">Pitch-Deck</mq-label>
        <h1 class="heading-l"><?= $unlocked ? e($deck['title']) : 'Geschützter Download' ?></h1>
    </div>
</section>

<section class="text-page pitch-page">
<?php if ($status !== 'active'): ?>
    <div class="text-content">
        <p>Dieser Link ist nicht mehr gültig.</p>
        <p>Du brauchst das Pitch-Deck noch? <a href="/kontakt">Schreib uns</a>, wir schicken dir gern einen neuen Link.</p>
    </div>
<?php elseif ($unlocked): ?>
    <div class="text-content">
        <p>Danke für dein Interesse an MainQuest! Hier kannst du unser Pitch-Deck herunterladen.</p>
    </div>
    <a class="button button--dark pitch-download" href="<?= e($url) ?>/download" download>
        <span class="button-label">PDF herunterladen · <?= e(format_bytes((int) $deck['file_size'])) ?></span>
        <span class="button-icon" aria-hidden="true">↓</span>
    </a>
    <p class="text-page-updated">Bitte gib das Deck und das Passwort nicht weiter.
        Der Download bleibt auf diesem Gerät <?= PITCH_UNLOCK_MINUTES ?> Minuten freigeschaltet.</p>
<?php else: ?>
    <form class="contact-form pitch-form" method="post" action="<?= e($url) ?>">
        <p>Bitte gib das Passwort ein, das du von uns bekommen hast.</p>
        <label class="form-field">Passwort
            <input type="password" name="password" required maxlength="200" autocomplete="off" autofocus
                   <?= $error ? 'aria-invalid="true" aria-describedby="error-password"' : '' ?>>
<?php if ($error): ?>
            <p class="form-error" id="error-password" role="alert"><?= e($error) ?></p>
<?php endif; ?>
        </label>
        <button class="button button--dark" type="submit">
            <span class="button-label">Entsperren</span>
            <span class="button-icon" aria-hidden="true">→</span>
        </button>
    </form>
<?php endif; ?>
</section>

<?php view('partials/foot'); ?>
