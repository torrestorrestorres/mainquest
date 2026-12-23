<?php
/* /collabs: page for brands + creators who want to work with MainQuest. Texts + images: admin -> Collabs (fields in app/collabs.php) */
require __DIR__ . '/../app/bootstrap.php';

$hero = page_image('collabs', 'hero');

view('partials/head', [
    'title' => 'Collabs',
    'description' => 'Collabs mit MainQuest: Platzierungen, Brand Activations und Kooperationen für Brands und Creator – mitten in unseren Events.',
    'image' => $hero['src'] ?? null,
]);

/* "< text" / "text >": brown angle brackets around a heading, decorative only */
$open = '<span class="bracket" aria-hidden="true">&lt;</span> ';
$close = ' <span class="bracket" aria-hidden="true">&gt;</span>';
?>

<section id="hero"<?= $hero ? ' style="--hero-image: url(\'' . e(css_url($hero['src'])) . '\')"' : '' ?>>
    <div class="hero-content" data-reveal="left">
        <mq-label variant="light"><?= collabs_html('hero_label') ?></mq-label>
        <h1 class="heading-xl"><?= collabs_html('hero_title') ?></h1>
    </div>
    <div class="hero-footer">
        <p class="hero-text" data-reveal="left"><?= collabs_html('hero_text') ?></p>
        <a class="button" href="#collabs-intro" data-reveal="right">
            <span class="button-label"><?= collabs_html('hero_button') ?></span>
            <span class="button-icon" aria-hidden="true">→</span>
        </a>
    </div>
</section>

<section id="collabs-intro" class="collabs-heading">
    <h2 class="heading-m" data-reveal="up"><?= $open . collabs_html('intro_title') . $close ?></h2>
</section>

<section class="collabs-features">
<?php foreach ([1, 2, 3] as $i): ?>
<?php $reverse = $i % 2 === 0; ?>
    <div class="collabs-feature<?= $reverse ? ' collabs-feature--reverse' : '' ?>">
        <div class="collabs-feature-text" data-reveal="<?= $reverse ? 'right' : 'left' ?>">
            <h2 class="heading-m"><?= $reverse ? collabs_html("feature{$i}_title") . $close : $open . collabs_html("feature{$i}_title") ?></h2>
            <p><?= collabs_html("feature{$i}_text") ?></p>
        </div>
        <?= page_image_tag('collabs', "feature{$i}", 'class="collabs-feature-image" loading="lazy"') ?>
    </div>
<?php endforeach; ?>
</section>

<section id="collabs-stage">
    <div class="collabs-heading">
        <h2 class="heading-m" data-reveal="up"><?= $open . collabs_html('stage_title') . $close ?></h2>
    </div>
    <div class="stage-collage">
        <p class="stage-word" aria-hidden="true" data-reveal="left"><?= collabs_html('stage_word') ?></p>
<?php foreach ([1, 2, 3, 4, 5] as $i): ?>
        <?= page_image_tag('collabs', "stage{$i}", 'class="stage-image stage-image--' . $i . '" loading="lazy" style="--i: ' . $i . '"') ?>

<?php endforeach; ?>
    </div>
    <div class="stage-footer">
        <p class="stage-text" data-reveal="left"><?= collabs_html('stage_text') ?></p>
        <a class="pill-button" href="/kontakt?anliegen=brand" data-reveal="right">
            <span class="pill-button-icon" aria-hidden="true">⇢</span>
            <span class="pill-button-label"><?= collabs_html('stage_button') ?></span>
        </a>
    </div>
</section>

<?php view('partials/foot'); ?>
