<?php
/*
 * Team (all roles).
 *   /admin/team.php          -> list (order, show / hide, delete)
 *   /admin/team.php?id=3     -> edit person 3
 *   /admin/team.php?id=new   -> new person
 */
require __DIR__ . '/../../app/bootstrap.php';

$user = require_login();
const TEAM_TABLE = 'team_members';
const TEAM_IMAGE_SIDE = 1000;   // photos are shown at max ~440px, 1000px is sharp on retina displays

// ---------- list actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['list_action'])) {
    verify_csrf();
    $entry = content_list_action(TEAM_TABLE, $_POST['list_action'], (int) ($_POST['id'] ?? 0));
    if ($entry && $_POST['list_action'] === 'delete') {
        image_delete($entry['image']);
        flash('success', "{$entry['name']} wurde entfernt.");
    }
    redirect('/admin/team.php');
}

$id = $_GET['id'] ?? null;
$member = $id && $id !== 'new' ? content_find(TEAM_TABLE, (int) $id) : null;
if ($id && $id !== 'new' && !$member) {
    not_found();
}

// ---------- list ----------
if (!$id) {
    view('admin/head', ['title' => 'Team', 'user' => $user, 'section' => 'team']);
    ?>
    <div class="admin-toolbar">
        <h1>Team</h1>
        <a class="btn btn--primary" href="/admin/team.php?id=new">+ Neue Person</a>
    </div>
    <p class="muted">Reihenfolge wie auf der Startseite. Ausgeblendete Personen sind nicht öffentlich sichtbar.</p>
    <?php
    view('admin/content-list', [
        'items' => array_map(fn($entry) => [
            'id' => $entry['id'], 'title' => $entry['name'], 'subtitle' => $entry['role'],
            'image' => $entry['image'], 'visible' => (bool) $entry['is_visible'],
        ], content_list(TEAM_TABLE)),
        'editUrl' => '/admin/team.php',
        'label' => 'Person',
    ]);
    view('admin/foot');
    exit;
}

// ---------- edit / new ----------
$errors = [];
$input = $member ?? ['name' => '', 'role' => '', 'image' => null, 'image_alt' => '', 'shape' => '1', 'tagline' => '', 'back_text' => '', 'is_visible' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $input = array_merge($input, [
        'name' => trim($_POST['name'] ?? ''),
        'role' => trim($_POST['role'] ?? ''),
        'image_alt' => trim($_POST['image_alt'] ?? ''),
        'shape' => array_key_exists($_POST['shape'] ?? '', TEAM_SHAPES) ? $_POST['shape'] : '',
        'tagline' => trim($_POST['tagline'] ?? ''),
        'back_text' => trim($_POST['back_text'] ?? ''),
        'is_visible' => isset($_POST['is_visible']) ? 1 : 0,
    ]);
    $files = uploaded_files('image');

    if ($input['name'] === '') {
        $errors[] = 'Bitte gib einen Namen ein.';
    }
    if (!$input['image'] && !$files) {
        $errors[] = 'Bitte lade ein Foto hoch.';
    }

    if (!$errors) {
        try {
            foreach ($files as $file) {
                $path = image_store_upload($file, 'team', TEAM_IMAGE_SIDE);
                image_delete($member['image'] ?? null);
                $input['image'] = $path;
            }
            if ($input['image_alt'] === '') {
                $input['image_alt'] = "Portrait von {$input['name']}";
            }
            content_save(TEAM_TABLE, $input, $member ? (int) $member['id'] : null);
            flash('success', "{$input['name']} wurde gespeichert.");
            redirect('/admin/team.php');
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}

$title = $member ? $member['name'] : 'Neue Person';
$previewImage = $input['image'] ?: EVENT_DEFAULT_COVER;
view('admin/head', ['title' => $title, 'user' => $user, 'section' => 'team']);
?>
<div class="admin-toolbar">
    <h1><?= e($title) ?></h1>
    <a class="btn btn--ghost" href="/admin/team.php">← Zurück</a>
</div>

<?php view('admin/errors', ['errors' => $errors]); ?>

<form class="form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <section class="admin-card">
        <div class="field-row">
            <label class="field">Name
                <input type="text" name="name" value="<?= e($input['name']) ?>" required maxlength="60">
            </label>
            <label class="field">Rolle
                <input type="text" name="role" value="<?= e($input['role']) ?>" maxlength="80" placeholder="z. B. Creative Designer">
            </label>
        </div>
        <label class="field">Slogan <small>(unten auf der Karte. *Wort* = braun hervorgehoben, z. B. „*Tutorials* skippen.“ Max. 60 Zeichen)</small>
            <input type="text" name="tagline" value="<?= e($input['tagline']) ?>" maxlength="60">
        </label>
        <label class="field">Text auf der Rückseite <small>(erscheint beim Umdrehen des Fotos. Leer = Foto lässt sich nicht umdrehen. Max. 220 Zeichen)</small>
            <textarea name="back_text" rows="3" maxlength="220"><?= e($input['back_text']) ?></textarea>
        </label>
        <label class="checkbox">
            <input type="checkbox" name="is_visible" value="1" <?= $input['is_visible'] ? 'checked' : '' ?>> Auf der Website anzeigen
        </label>
    </section>

    <section class="admin-card">
        <h2>Foto</h2>
        <div class="field-row">
            <label class="field"><?= $input['image'] ? 'Neues Foto hochladen' : 'Foto hochladen' ?>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/avif" data-preview-target="team" <?= $input['image'] ? '' : 'required' ?>>
            </label>
            <label class="field">Bildbeschreibung <small>(leer = „Portrait von …“)</small>
                <input type="text" name="image_alt" value="<?= e($input['image_alt']) ?>" maxlength="160">
            </label>
        </div>

        <fieldset class="shape-picker">
            <legend>Form</legend>
<?php foreach (TEAM_SHAPES as $shape => $label): ?>
            <label class="shape-option">
                <input type="radio" name="shape" value="<?= e($shape) ?>" <?= (string) $input['shape'] === (string) $shape ? 'checked' : '' ?>>
                <span class="shape-preview<?= $shape !== '' ? " team-shape-{$shape}" : '' ?>">
                    <img src="<?= e($previewImage) ?>" alt="" data-preview="team">
                </span>
                <span class="shape-label"><?= e($label) ?></span>
            </label>
<?php endforeach; ?>
        </fieldset>
        <p class="muted small">Normale Fotos: eine der Formen wählen, sie wird automatisch zugeschnitten.
            Fotos, die schon freigestellt sind (PNG mit transparentem Hintergrund): „Keine“ wählen.</p>
    </section>

    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Speichern</button>
        <a class="btn btn--ghost" href="/admin/team.php">Abbrechen</a>
    </div>
</form>

<?php view('admin/foot'); ?>
