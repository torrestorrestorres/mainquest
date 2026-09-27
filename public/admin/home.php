<?php
/* Texts of the landing page (all roles). Fields + defaults: app/home.php */
require __DIR__ . '/../../app/bootstrap.php';

$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values = [];
    foreach (array_keys(home_fields()) as $key) {
        $values["home_{$key}"] = str_replace("\r\n", "\n", trim((string) ($_POST[$key] ?? '')));
    }
    settings_save($values);
    flash('success', 'Texte der Startseite gespeichert.');
    redirect('/admin/home.php');
}

view('admin/head', ['title' => 'Startseite', 'user' => $user, 'section' => 'home']);
?>
<div class="admin-toolbar">
    <h1>Startseite</h1>
    <a class="btn btn--ghost" href="/" target="_blank">Ansehen ↗</a>
</div>

<p class="muted">
    In Überschriften wird <code>*Wort*</code> braun hervorgehoben, ein Zeilenumbruch im Feld ist auch auf der Seite ein Umbruch.
    Leere Felder zeigen den Standardtext – außer bei den Zahlen: dort blendet eine leere Zahl den Block aus.
</p>

<form class="form" method="post">
    <?= csrf_field() ?>
<?php foreach (HOME_TEXTS as $group => $fields): ?>
    <section class="admin-card">
        <h2><?= e($group) ?></h2>
<?php foreach ($fields as $key => $field): ?>
<?php $rows = $field['type'] === 'line' ? 0 : max(2, substr_count($field['default'], "\n") + 1 + intdiv(mb_strlen($field['default']), 90)); ?>
        <label class="field"><?= e($field['label']) ?>
<?php if ($field['type'] === 'rich'): ?>
            <small>(*Wort* = braun, Zeilenumbruch = neue Zeile)</small>
<?php endif; ?>
<?php if ($rows): ?>
            <textarea name="<?= $key ?>" rows="<?= $rows ?>" placeholder="<?= e($field['default']) ?>"><?= e(home_text($key)) ?></textarea>
<?php else: ?>
            <input type="text" name="<?= $key ?>" value="<?= e(home_text($key)) ?>" placeholder="<?= e($field['default']) ?>" maxlength="200">
<?php endif; ?>
        </label>
<?php endforeach; ?>
    </section>
<?php endforeach; ?>
    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Speichern</button>
    </div>
</form>

<?php view('admin/foot'); ?>
