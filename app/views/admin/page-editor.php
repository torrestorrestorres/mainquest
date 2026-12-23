<?php
/**
 * Editor for the texts + images of a fixed page (Startseite, Collabs), all roles.
 * Saves on POST and redirects, otherwise shows the form. Fields: app/home.php, app/collabs.php
 * @var string $page  key in pages() (app/page_content.php)
 * @var array  $user
 */
$config = page_config($page);
$adminUrl = "/admin/{$page}.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    page_texts_save($page, $_POST);
    $errors = page_images_save($page, $_POST);
    foreach ($errors as $error) {
        flash('error', $error);
    }
    flash('success', $errors ? 'Texte gespeichert, einige Bilder nicht (siehe oben).' : "{$config['title']} gespeichert.");
    redirect($adminUrl);
}

view('admin/head', ['title' => $config['title'], 'user' => $user, 'section' => $page]);
?>
<div class="admin-toolbar">
    <h1><?= e($config['title']) ?></h1>
    <a class="btn btn--ghost" href="<?= e($config['url']) ?>" target="_blank">Ansehen ↗</a>
</div>

<p class="muted">
    In Überschriften wird <code>*Wort*</code> braun hervorgehoben, ein Zeilenumbruch im Feld ist auch auf der Seite ein Umbruch.
    Leere Felder zeigen den Standardtext<?= $page === 'home' ? ' – außer bei den Zahlen: dort blendet eine leere Zahl den Block aus' : '' ?>.
</p>

<form class="form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

<?php foreach ($config['texts'] as $group => $fields): ?>
    <section class="admin-card">
        <h2><?= e($group) ?></h2>
<?php foreach ($fields as $key => $field): ?>
<?php $rows = $field['type'] === 'line' ? 0 : max(2, substr_count($field['default'], "\n") + 1 + intdiv(mb_strlen($field['default']), 90)); ?>
        <label class="field"><?= e($field['label']) ?>
<?php if ($field['type'] === 'rich'): ?>
            <small>(*Wort* = braun, Zeilenumbruch = neue Zeile)</small>
<?php endif; ?>
<?php if ($rows): ?>
            <textarea name="<?= $key ?>" rows="<?= $rows ?>" placeholder="<?= e($field['default']) ?>"><?= e(page_text($page, $key)) ?></textarea>
<?php else: ?>
            <input type="text" name="<?= $key ?>" value="<?= e(page_text($page, $key)) ?>" placeholder="<?= e($field['default']) ?>" maxlength="200">
<?php endif; ?>
        </label>
<?php endforeach; ?>
    </section>
<?php endforeach; ?>

<?php foreach ($config['images'] as $group => $slots): ?>
    <section class="admin-card">
        <h2>Bilder: <?= e($group) ?></h2>
<?php foreach ($slots as $key => $slot): ?>
<?php
    $image = page_image($page, $key);
    $hidden = $image === null;
?>
        <div class="cover-field page-image-field">
            <img class="cover-preview<?= $hidden ? ' is-hidden' : '' ?>" src="<?= e($image['src'] ?? $slot['default']) ?>" alt="" data-preview="img_<?= $key ?>">
            <div class="cover-inputs">
                <h3><?= e($slot['label']) ?> <small class="muted"><?= $hidden ? '(ausgeblendet)' : ($image['custom'] ? '(eigenes Bild)' : '(Standardbild)') ?></small></h3>
                <label class="field">Neues Bild hochladen
                    <input type="file" name="img_<?= $key ?>" accept="image/jpeg,image/png,image/webp,image/avif" data-preview-target="img_<?= $key ?>">
                </label>
                <label class="field">Bildbeschreibung <small>(für Screenreader und Google<?= ($slot['alt'] ?? '') === '' ? ', leer lassen bei reiner Deko' : '' ?>)</small>
                    <input type="text" name="img_<?= $key ?>_alt" value="<?= e(setting_value("{$page}_img_{$key}_alt") ?? ($slot['alt'] ?? '')) ?>" maxlength="160">
                </label>
<?php if ($image['custom'] ?? false): ?>
                <label class="checkbox">
                    <input type="checkbox" name="img_<?= $key ?>_reset" value="1"> Eigenes Bild löschen (Standardbild verwenden)
                </label>
<?php endif; ?>
<?php if (!empty($slot['optional'])): ?>
                <label class="checkbox">
                    <input type="checkbox" name="img_<?= $key ?>_hide" value="1" <?= $hidden ? 'checked' : '' ?>> Bild ausblenden
                </label>
<?php endif; ?>
            </div>
        </div>
<?php endforeach; ?>
        <p class="muted small">Bilder werden automatisch verkleinert und optimiert – du kannst Fotos direkt vom Handy oder der Kamera hochladen.</p>
    </section>
<?php endforeach; ?>

    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Speichern</button>
    </div>
</form>

<?php view('admin/foot'); ?>
