<?php
/* Text pages from the admin: /impressum, /datenschutz */
require __DIR__ . '/../app/bootstrap.php';

$slug = (string) ($_GET['slug'] ?? '');
$page = array_key_exists($slug, LEGAL_PAGES) ? page_find($slug) : null;
$page ?? not_found();

view('partials/head', ['title' => $page['title']]);
?>

<section id="hero" class="hero--compact hero--mini">
    <div class="hero-content">
        <mq-label variant="light">MainQuest</mq-label>
        <h1 class="heading-l"><?= e($page['title']) ?></h1>
    </div>
</section>

<section class="text-page">
    <div class="text-content">
        <?= text_format($page['body']) ?>
    </div>
    <p class="text-page-updated">Stand: <?= e(format_date($page['updated_at'])) ?></p>
</section>

<?php view('partials/foot'); ?>
