<?php
/*
 * Pitch decks: PDF + password -> secret link /pitch/<token> (admins only, see app/pitch_decks.php)
 *   /admin/pitch-decks.php  |  ?id=3  |  ?id=new
 */
require __DIR__ . '/../../app/bootstrap.php';

$user = require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['list_action'] ?? '') === 'delete') {
    verify_csrf();
    $deck = pitch_deck_find((int) ($_POST['id'] ?? 0));
    if ($deck) {
        pitch_deck_delete($deck);
        flash('success', "„{$deck['title']}“ wurde gelöscht. Der Link funktioniert nicht mehr.");
    }
    redirect('/admin/pitch-decks.php');
}

$id = $_GET['id'] ?? null;
$deck = $id && $id !== 'new' ? pitch_deck_find((int) $id) : null;
if ($id && $id !== 'new' && !$deck) {
    not_found();
}

/* ---------- list ---------- */

if (!$id) {
    $decks = pitch_decks();
    view('admin/head', ['title' => 'Pitch-Decks', 'user' => $user, 'section' => 'pitch']);
    ?>
    <div class="admin-toolbar">
        <h1>Pitch-Decks</h1>
        <a class="btn btn--primary" href="/admin/pitch-decks.php?id=new">+ Neues Pitch-Deck</a>
    </div>
    <p class="muted">Jedes Pitch-Deck bekommt einen eigenen, geheimen Link und ein eigenes Passwort.
        Die Seite ist nirgends auf der Website verlinkt. Wer den Link öffnet, muss das Passwort eingeben, um das PDF herunterzuladen.</p>

<?php if (!$decks): ?>
    <p class="muted">Noch keine Pitch-Decks.</p>
<?php else: ?>
    <ul class="event-list">
<?php foreach ($decks as $entry):
        $status = pitch_deck_status($entry); ?>
        <li class="event-row pitch-row<?= $status === 'active' ? '' : ' event-row--hidden' ?>">
            <div class="event-row-info">
                <a class="event-row-title" href="/admin/pitch-decks.php?id=<?= (int) $entry['id'] ?>"><?= e($entry['title']) ?></a>
                <span class="muted small">
                    <?= $entry['recipient'] !== '' ? 'Für ' . e($entry['recipient']) . ' · ' : '' ?>
                    PDF <?= e(format_bytes((int) $entry['file_size'])) ?>
                    · <?= $entry['download_count'] ? (int) $entry['download_count'] . '× heruntergeladen, zuletzt ' . e(date('d.m.Y H:i', strtotime($entry['last_download_at']))) : 'noch nicht heruntergeladen' ?>
                    <?= $entry['expires_at'] ? ' · gültig bis ' . e(format_date($entry['expires_at'])) : '' ?>
                </span>
                <div class="copy-field pitch-link">
                    <input type="text" value="<?= e(pitch_deck_url($entry)) ?>" readonly aria-label="Link zu „<?= e($entry['title']) ?>“">
                    <button class="btn btn--small" type="button" data-copy>Link kopieren</button>
                </div>
            </div>
            <span class="status status--<?= $status === 'active' ? 'published' : 'draft' ?>"><?= PITCH_STATUS[$status] ?></span>
            <div class="event-row-actions">
                <a class="btn btn--small" href="/admin/pitch-decks.php?id=<?= (int) $entry['id'] ?>">Bearbeiten</a>
                <form method="post" data-confirm="Pitch-Deck „<?= e($entry['title']) ?>“ wirklich löschen? Der Link funktioniert danach nicht mehr.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                    <button class="btn btn--small btn--danger" name="list_action" value="delete">Löschen</button>
                </form>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
    <?php
    view('admin/foot');
    exit;
}

/* ---------- edit / new ---------- */

$errors = [];
$isNew = $deck === null;
$input = $deck ?? ['title' => '', 'recipient' => '', 'is_active' => 1, 'expires_at' => null, 'file' => null];
$password = $isNew ? pitch_password_suggestion() : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $line = fn(string $key) => trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST[$key] ?? '')));
    $input = array_merge($input, [
        'title' => $line('title'),
        'recipient' => $line('recipient'),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'expires_at' => trim((string) ($_POST['expires_at'] ?? '')) ?: null,
    ]);
    $password = trim((string) ($_POST['password'] ?? ''));
    $newLink = !$isNew && isset($_POST['new_link']);
    $files = uploaded_files('pdf');

    if ($input['title'] === '') {
        $errors[] = 'Bitte gib einen Titel ein (z. B. „MainQuest Pitch-Deck 2026“).';
    } elseif (mb_strlen($input['title']) > 120) {
        $errors[] = 'Der Titel ist zu lang (max. 120 Zeichen).';
    }
    if (mb_strlen($input['recipient']) > 120) {
        $errors[] = '„Für wen?“ ist zu lang (max. 120 Zeichen).';
    }
    if ($isNew && $password === '') {
        $errors[] = 'Bitte vergib ein Passwort.';
    } elseif ($password !== '' && mb_strlen($password) < PITCH_PASSWORD_MIN_LENGTH) {
        $errors[] = 'Das Passwort muss mindestens ' . PITCH_PASSWORD_MIN_LENGTH . ' Zeichen lang sein.';
    } elseif (mb_strlen($password) > 200) {
        $errors[] = 'Das Passwort ist zu lang (max. 200 Zeichen).';
    }
    if ($input['expires_at'] !== null) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $input['expires_at']);
        if (!$date || $date->format('Y-m-d') !== $input['expires_at']) {
            $errors[] = '„Gültig bis“ ist kein gültiges Datum.';
        } elseif ($input['expires_at'] < date('Y-m-d') && $input['expires_at'] !== ($deck['expires_at'] ?? null)) {
            $errors[] = '„Gültig bis“ liegt in der Vergangenheit.';
        }
    }
    if ($isNew && !$files) {
        $errors[] = 'Bitte lade das Pitch-Deck als PDF hoch.';
    }

    if (!$errors) {
        $upload = null;
        try {
            if ($files) {
                $upload = pitch_deck_store_upload($files[0]);
                $input = array_merge($input, $upload);
            }
            if ($password !== '') {
                $input['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
            if ($isNew || $newLink) {
                $input['token'] = pitch_deck_new_token();
            }
            $savedId = pitch_deck_save($input, $isNew ? null : (int) $deck['id']);
            if ($upload && !$isNew) {
                pitch_deck_delete_file($deck['file']);   // replaced: the old PDF is gone
            }

            $saved = pitch_deck_find($savedId);
            $message = "„{$saved['title']}“ wurde gespeichert.";
            if ($password !== '') {
                $message .= " Passwort: {$password} – wird nur jetzt angezeigt. Am besten getrennt vom Link verschicken (z. B. Link per Mail, Passwort per Messenger).";
            }
            if ($newLink) {
                $message .= ' Neuer Link – der alte funktioniert nicht mehr.';
            }
            flash('success', $message, pitch_deck_url($saved));
            redirect('/admin/pitch-decks.php');
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        } catch (Throwable $error) {
            if ($upload) {
                pitch_deck_delete_file($upload['file']);   // don't leave an orphaned file behind
            }
            throw $error;
        }
    }
}

$title = $isNew ? 'Neues Pitch-Deck' : $deck['title'];
$limit = format_bytes(pitch_deck_upload_limit());
view('admin/head', ['title' => $title, 'user' => $user, 'section' => 'pitch']);
?>
<div class="admin-toolbar">
    <h1><?= e($title) ?></h1>
    <a class="btn btn--ghost" href="/admin/pitch-decks.php">← Zurück</a>
</div>

<?php view('admin/errors', ['errors' => $errors]); ?>

<form class="form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <section class="admin-card">
        <div class="field-row">
            <label class="field">Titel <small>(sieht man nach dem Entsperren, ist auch der Dateiname)</small>
                <input type="text" name="title" value="<?= e($input['title']) ?>" required maxlength="120" placeholder="MainQuest Pitch-Deck 2026">
            </label>
            <label class="field">Für wen? <small>(optional, nur intern)</small>
                <input type="text" name="recipient" value="<?= e($input['recipient']) ?>" maxlength="120" placeholder="z. B. Investor X, Brand Y">
            </label>
        </div>

        <label class="field"><?= $isNew ? 'PDF' : 'Neues PDF hochladen' ?>
            <small>(max. <?= e($limit) ?><?= $isNew ? '' : ', leer lassen = bleibt gleich, der Link bleibt derselbe' ?>)</small>
            <input type="file" name="pdf" accept="application/pdf,.pdf" <?= $isNew ? 'required' : '' ?>>
        </label>
<?php if (!$isNew): ?>
        <p class="muted small">Aktuell: <?= e($deck['original_name'] ?: 'pitch-deck.pdf') ?> (<?= e(format_bytes((int) $deck['file_size'])) ?>),
            hochgeladen am <?= e(format_date($deck['updated_at'])) ?> ·
            <?= (int) $deck['download_count'] ?>× heruntergeladen</p>
<?php endif; ?>

        <div class="field-row">
            <label class="field"><?= $isNew ? 'Passwort' : 'Neues Passwort' ?>
                <small>(<?= $isNew ? 'Vorschlag, gern ändern' : 'leer lassen = bleibt gleich' ?>, mind. <?= PITCH_PASSWORD_MIN_LENGTH ?> Zeichen)</small>
                <input type="text" name="password" value="<?= e($password) ?>" <?= $isNew ? 'required' : '' ?>
                       minlength="<?= PITCH_PASSWORD_MIN_LENGTH ?>" maxlength="200" autocomplete="new-password" spellcheck="false"
                       <?= $isNew ? '' : 'placeholder="z. B. ' . e(pitch_password_suggestion()) . '"' ?>>
            </label>
            <label class="field field--small">Gültig bis <small>(optional)</small>
                <input type="date" name="expires_at" value="<?= e($input['expires_at'] ?? '') ?>">
            </label>
        </div>
        <p class="muted small">Das Passwort wird nur verschlüsselt gespeichert und nach dem Speichern noch einmal angezeigt –
            danach kann es niemand mehr nachsehen (bei Bedarf einfach ein neues vergeben).
            Nach <?= PITCH_LIMIT_PER_IP ?> falschen Versuchen wird für <?= PITCH_LIMIT_MINUTES ?> Minuten gesperrt.</p>

        <label class="checkbox">
            <input type="checkbox" name="is_active" value="1" <?= $input['is_active'] ? 'checked' : '' ?>> Aktiv (Link funktioniert)
        </label>
<?php if (!$isNew): ?>
        <label class="checkbox checkbox--danger">
            <input type="checkbox" name="new_link" value="1"> Neuen Link erzeugen – der bisherige Link funktioniert dann nicht mehr
        </label>
<?php endif; ?>
    </section>

<?php if (!$isNew): ?>
    <section class="admin-card">
        <h2>Link</h2>
        <div class="copy-field">
            <input type="text" value="<?= e(pitch_deck_url($deck)) ?>" readonly aria-label="Link">
            <button class="btn btn--small" type="button" data-copy>Link kopieren</button>
        </div>
        <p class="muted small">Status: <?= PITCH_STATUS[pitch_deck_status($deck)] ?><?= $deck['expires_at'] ? ' · gültig bis einschließlich ' . e(format_date($deck['expires_at'])) : '' ?></p>
    </section>
<?php endif; ?>

    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Speichern</button>
        <a class="btn btn--ghost" href="/admin/pitch-decks.php">Abbrechen</a>
    </div>
</form>

<?php view('admin/foot'); ?>
