<?php
/*
 * FAQ on the landing page (all roles).
 *   /admin/faq.php  |  ?id=3  |  ?id=new
 */
require __DIR__ . '/../../app/bootstrap.php';

$user = require_login();
const FAQ_TABLE = 'faq_items';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['list_action'])) {
    verify_csrf();
    $entry = content_list_action(FAQ_TABLE, $_POST['list_action'], (int) ($_POST['id'] ?? 0));
    if ($entry && $_POST['list_action'] === 'delete') {
        flash('success', "„{$entry['question']}“ wurde gelöscht.");
    }
    redirect('/admin/faq.php');
}

$id = $_GET['id'] ?? null;
$item = $id && $id !== 'new' ? content_find(FAQ_TABLE, (int) $id) : null;
if ($id && $id !== 'new' && !$item) {
    not_found();
}

if (!$id) {
    view('admin/head', ['title' => 'FAQ', 'user' => $user, 'section' => 'faq']);
    ?>
    <div class="admin-toolbar">
        <h1>FAQ</h1>
        <a class="btn btn--primary" href="/admin/faq.php?id=new">+ Neue Frage</a>
    </div>
    <p class="muted">Die Fragen im Bereich „Dinge in denen wir gut sind“ auf der Startseite, die Nummern (01, 02 …) entstehen automatisch.</p>
    <?php
    view('admin/content-list', [
        'items' => array_map(fn($entry) => [
            'id' => $entry['id'], 'title' => $entry['question'],
            'subtitle' => mb_strimwidth($entry['answer'], 0, 90, ' …'), 'visible' => (bool) $entry['is_visible'],
        ], content_list(FAQ_TABLE)),
        'editUrl' => '/admin/faq.php',
        'label' => 'Frage',
    ]);
    view('admin/foot');
    exit;
}

$errors = [];
$input = $item ?? ['question' => '', 'answer' => '', 'is_visible' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $input = array_merge($input, [
        'question' => trim($_POST['question'] ?? ''),
        'answer' => trim($_POST['answer'] ?? ''),
        'is_visible' => isset($_POST['is_visible']) ? 1 : 0,
    ]);
    if ($input['question'] === '') {
        $errors[] = 'Bitte gib eine Frage ein.';
    }
    if (!$errors) {
        content_save(FAQ_TABLE, $input, $item ? (int) $item['id'] : null);
        flash('success', 'Frage gespeichert.');
        redirect('/admin/faq.php');
    }
}

$title = $item ? 'Frage bearbeiten' : 'Neue Frage';
view('admin/head', ['title' => $title, 'user' => $user, 'section' => 'faq']);
?>
<div class="admin-toolbar">
    <h1><?= $title ?></h1>
    <a class="btn btn--ghost" href="/admin/faq.php">← Zurück</a>
</div>

<?php view('admin/errors', ['errors' => $errors]); ?>

<form class="form" method="post">
    <?= csrf_field() ?>
    <section class="admin-card">
        <label class="field">Frage <small>(kurz – passt am besten in eine Zeile)</small>
            <input type="text" name="question" value="<?= e($input['question']) ?>" required maxlength="80">
        </label>
        <label class="field">Antwort <small>(Leerzeile = neuer Absatz)</small>
            <textarea name="answer" rows="6"><?= e($input['answer']) ?></textarea>
        </label>
        <label class="checkbox">
            <input type="checkbox" name="is_visible" value="1" <?= $input['is_visible'] ? 'checked' : '' ?>> Auf der Website anzeigen
        </label>
    </section>
    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Speichern</button>
        <a class="btn btn--ghost" href="/admin/faq.php">Abbrechen</a>
    </div>
</form>

<?php view('admin/foot'); ?>
