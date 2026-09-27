<?php
/*
 * Text pages: imprint + privacy policy (admins only, legally relevant).
 *   /admin/pages.php?page=impressum
 */
require __DIR__ . '/../../app/bootstrap.php';

$user = require_admin();
$slug = array_key_exists($_GET['page'] ?? '', LEGAL_PAGES) ? $_GET['page'] : array_key_first(LEGAL_PAGES);
$page = page_find($slug) ?? ['title' => LEGAL_PAGES[$slug], 'body' => '', 'updated_at' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $page['title'] = trim($_POST['title'] ?? '') ?: LEGAL_PAGES[$slug];
    $page['body'] = trim($_POST['body'] ?? '');
    page_save($slug, $page['title'], $page['body']);
    flash('success', "{$page['title']} gespeichert.");
    redirect("/admin/pages.php?page={$slug}");
}

view('admin/head', ['title' => 'Seiten', 'user' => $user, 'section' => 'pages']);
?>
<div class="admin-toolbar">
    <h1>Seiten</h1>
    <nav class="tabs" aria-label="Seite wählen">
<?php foreach (LEGAL_PAGES as $key => $label): ?>
        <a href="?page=<?= $key ?>"<?= $key === $slug ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
    </nav>
</div>

<form class="form" method="post">
    <?= csrf_field() ?>
    <section class="admin-card">
        <label class="field">Titel
            <input type="text" name="title" value="<?= e($page['title']) ?>" maxlength="80">
        </label>
        <label class="field">Text
            <textarea name="body" rows="24" class="textarea-code"><?= e($page['body']) ?></textarea>
        </label>
        <details class="format-help">
            <summary>Formatierung</summary>
            <ul>
                <li><code>## Überschrift</code> – Zwischenüberschrift, <code>### Überschrift</code> – kleinere</li>
                <li><code>- Punkt</code> – Aufzählung</li>
                <li>Leerzeile – neuer Absatz, einfacher Zeilenumbruch bleibt erhalten</li>
                <li>Links (https://…) und E-Mail-Adressen werden automatisch klickbar</li>
            </ul>
        </details>
    </section>
    <div class="form-actions">
        <button class="btn btn--primary" type="submit">Speichern</button>
        <a class="btn btn--ghost" href="/<?= $slug ?>" target="_blank">Ansehen ↗</a>
    </div>
</form>

<?php view('admin/foot'); ?>
