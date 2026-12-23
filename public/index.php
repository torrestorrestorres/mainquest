<?php
/* Landing page */
require __DIR__ . '/../app/bootstrap.php';

$next = event_next();
$partners = content_list('partners', true);
$faqItems = content_list('faq_items', true);
$team = content_list('team_members', true);

view('partials/head', ['title' => '', 'structured' => organization_data()]);
?>

<section id="hero">
    <div class="hero-content">
        <mq-label variant="light"><?= home_html('hero_label') ?></mq-label>
        <h1 class="heading-xl"><?= home_html('hero_title') ?></h1>
    </div>
    <div class="hero-footer">
        <p class="hero-text"><?= home_html('hero_text') ?></p>
        <a class="button" href="#whatIs">
            <span class="button-label"><?= home_html('hero_button') ?></span>
            <span class="button-icon" aria-hidden="true">→</span>
        </a>
    </div>
</section>

<section id="partners">
    <div class="logo-and-text">
        <img src="/imgs/bildlogo.png" alt="" width="152" height="48">
        <p><?= home_html('partners_text') ?></p>
    </div>
    <div class="scrolling-partner-img-display">
        <mq-marquee duration="30s">
<?php foreach ($partners as $partner): ?>
<?php if ($partner['url']): ?>
            <a href="<?= e($partner['url']) ?>" target="_blank" rel="noopener"><img src="<?= e($partner['logo']) ?>" alt="<?= e($partner['name']) ?>"></a>
<?php else: ?>
            <img src="<?= e($partner['logo']) ?>" alt="<?= e($partner['name']) ?>">
<?php endif; ?>
<?php endforeach; ?>
        </mq-marquee>
    </div>
</section>

<section id="whatIs">
    <div class="whatis-head">
        <mq-label><?= home_html('whatis_label') ?></mq-label>
        <div class="whatis-row">
            <h2 class="heading-l"><?= home_html('whatis_title') ?></h2>
            <a class="link-arrow dashed-line" href="<?= e($next ? event_url($next) : '/events') ?>">
                <span aria-hidden="true">→</span> <?= home_html('whatis_link') ?>
            </a>
        </div>
    </div>
    <mq-carousel class="gallery" start="center" role="region" aria-label="Eindrücke von unseren Events">
        <img src="/imgs/vibes/dj-web.jpg" alt="DJ-Mischpult in blauem Licht" loading="lazy">
        <img src="/imgs/vibes/party-web.jpg" alt="Menschenmenge vor einer beleuchteten Bühne" loading="lazy">
        <img src="/imgs/vibes/ferriswheel-web.jpg" alt="Beleuchtetes Riesenrad bei Nacht" loading="lazy">
        <img src="/imgs/vibes/nightclub-web.jpg" alt="Club mit Leinwand „Imagine Every Thing“" loading="lazy">
    </mq-carousel>
</section>

<section id="numbers">
    <mq-label><?= home_html('numbers_label') ?></mq-label>
    <div class="stats">
<?php foreach ([1, 2, 3] as $i): ?>
<?php if (home_text("stat{$i}_value") !== ''): ?>
        <mq-stat value="<?= e(home_text("stat{$i}_value")) ?>" heading="<?= e(home_text("stat{$i}_heading")) ?>"><?= home_html("stat{$i}_text") ?></mq-stat>
<?php endif; ?>
<?php endforeach; ?>
    </div>
</section>

<section id="faq">
    <div class="faq-content">
        <h2 class="heading-m"><?= home_html('faq_title') ?></h2>
        <div class="accordion">
<?php foreach ($faqItems as $item): ?>
            <mq-faq-item heading="<?= e($item['question']) ?>"><?= paragraphs($item['answer']) ?></mq-faq-item>
<?php endforeach; ?>
        </div>
    </div>
    <img class="faq-image" src="/imgs/vibes/accordionParty.png" alt="Feiernde Menschen auf einem Event" width="720" height="865" loading="lazy">
</section>

<section id="team">
    <h2 class="heading-xl highlighted"><?= home_html('team_title') ?></h2>
    <div class="team-grid" style="--team-count: <?= count($team) + 1 ?>">
        <div class="team-intro">
            <?= page_image_tag('home', 'team_intro', 'class="team-intro-photo" loading="lazy"') ?>
            <img class="team-intro-logo" src="/imgs/q-icon.svg" alt="" width="114" height="111">
            <p><?= home_html('team_intro') ?></p>
        </div>
<?php foreach ($team as $member): ?>
        <mq-team-member name="<?= e($member['name']) ?>" role="<?= e($member['role']) ?>" tagline="<?= e($member['tagline']) ?>"
            img="<?= e($member['image']) ?>" alt="<?= e($member['image_alt']) ?>"<?= $member['shape'] !== '' ? ' shape="' . e($member['shape']) . '"' : '' ?>><?= e($member['back_text']) ?></mq-team-member>
<?php endforeach; ?>
    </div>
</section>

<?php view('partials/foot'); ?>
