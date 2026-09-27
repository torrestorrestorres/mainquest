<?php
/*
 * Partner logos in the scrolling band on the landing page (all roles).
 *   /admin/partners.php  |  ?id=3  |  ?id=new
 */
require __DIR__ . '/../../app/bootstrap.php';

$user = require_login();
const PARTNER_TABLE = 'partners';
const PARTNER_LOGO_SIDE = 600;   // logos are shown at max 240 x 100 px

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['list_action'])) {
    verify_csrf();
    $entry = content_list_action(PARTNER_TABLE, $_POST['list_action'], (int) ($_POST['id'] ?? 0));
    if ($entry && $_POST['list_action'] === 'delete') {
        image_delete($entry['logo']);
        flash('success', "{$entry['name']} wurde entfernt.");
    }
    redirect('/admin/partners.php');
}

$id = $_GET['id'] ?? null;
$partner = $id && $id !== 'new' ? content_find(PARTNER_TABLE, (int) $id) : null;
if ($id && $id !== 'new' && !$partner) {
    not_found();
}

if (!$id) {
    view('admin/head', ['title' => 'Partner', 'user' => $user, 'section' => 'partners']);
    ?>
    <div class="admin-toolbar">
        <h1>Partner</h1>
        <a class="btn btn--primary" href="/admin/partners.php?id=new">+ Neuer Partner</a>
    </div>
    <p class="muted">Die Logos laufen in dieser Reihenfolge durch das Band auf der Startseite.</p>
    <?php
    view('admin/content-list', [
        'items' => array_map(fn($entry) => [
            'id' => $entry['id'], 'title' => $entry['name'], 'subtitle' => $entry['url'] ?? '',
            'image' => $entry['logo'], 'visible' => (bool) $entry['is_visible'],
        ], content_list(PARTNER_TABLE)),
        'editUrl' => '/admin/partners.php',
        'label' => 'Partner',
    ]);
    view('admin/foot');
    exit;
}

$errors = [];
$input = $partner ?? ['name' => '', 'logo' => null, 'url' => '', 'is_visible' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $input = array_merge($input, [
        'name' => trim($_POST['name'] ?? ''),
        'url' => trim($_POST['url'] ?? ''),
        'is_visible' => isset($_POST['is_visible']) ? 1 : 0,
    ]);
    $files = uploaded_files('logo');

    if ($input['name'] === '') {
        $errors[] = 'Bitte gib den Namen des Partners ein (wird für Screenreader und Google gebraucht).';
    }
    if ($input['url'] !== '' && !is_http_url($input['url'])) {
        $errors[] = 'Link: Bitte die vollständige Adresse mit https:// angeben.';
    }
    if (!$input['logo'] && !$files) {
        $errors[] = 'Bitte lade ein Logo hoch.';
    }

    if (!$errors) {
        try {
            foreach ($files as $file) {
                $path = image_store_upload($file, 'partners', PARTNER_LOGO_SIDE);
                image_delete($partner['logo'] ?? null);
                $input['logo'] = $path;
            }
            $input['url'] = $input['url'] ?: null;
            content_save(PARTNER_TABLE, $input, $partner ? (int) $partner['id'] : null);
            flash('success', "{$input['name']} wurde gespeichert.");
            redirect('/admin/partners.php');
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}

$title = $partner ? $partner['name'] : 'Neuer Partner';
view('admin/head', ['title' => $title, 'user' => $user, 'section' => 'partners']);
?>
<div class="admin-toolbar">
    <h1><?= e($title) ?></h1>
    <a class="btn btn--ghost" href="/admin/partners.php">← Zurück</a>
</div>

<?php view('admin/errors', ['errors' => $errors]); ?>

<form class="form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <section class="admin-card">
        <div class="field-row">
            <label class="field">Name
                <input type="text" name="name" value="<?= e($input['name']) ?>" required maxlength="80">
            </label>
            <label class="field">Link <small>(optional, Logo wird klickbar)</small>
                <input type="url" name="url" value="<?= e($input['url']) ?>" placeholder="https://…">
            </label>
        </div>
        <div class="cover-field">
            <span class="logo-preview"><img src="<?= e($input['logo'] ?: EVENT_DEFAULT_COVER) ?>" alt="" data-preview="logo"></span>
            <div class="cover-inputs">
                <label class="field"><?= $input['logo'] ? 'Neues Logo hochladen' : 'Logo hochladen' ?>
                    <input type="file" name="logo" accept="image/png,image/webp,image/jpeg" data-preview-target="logo" <?= $input['logo'] ? '' : 'required' ?>>
                </label>
                <p class="muted small">Am besten ein PNG mit transparentem Hintergrund und möglichst wenig Rand.
                    Weiße Hintergründe werden auf der Website automatisch ausgeblendet.</p>
            </div>
        </div>
        <label class="checkbox">
            <input type="checkbox" name="is_visible" value="1" <?= $input['is_visible'] ? 'checked' : '' ?>> Auf der Website anzeigen
        </label>
    </section>
    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Speichern</button>
        <a class="btn btn--ghost" href="/admin/partners.php">Abbrechen</a>
    </div>
</form>

<?php view('admin/foot'); ?>
