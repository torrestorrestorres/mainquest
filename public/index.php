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
        <mq-label variant="light">Next Gen Event Agency</mq-label>
        <h1 class="heading-xl">Bereit für<br> deine<br> nächste MainQuest?</h1>
    </div>
    <div class="hero-footer">
        <p class="hero-text">
            MainQuest steht für kreative Konzepte, außergewöhnliche Experiences und Events,
            die genauso einzigartig sind wie die Creator und Communities, für die sie entstehen.
        </p>
        <a class="button" href="#whatIs">
            <span class="button-label">Starte Quest</span>
            <span class="button-icon" aria-hidden="true">→</span>
        </a>
    </div>
</section>

<section id="partners">
    <div class="logo-and-text">
        <img src="/imgs/bildlogo.png" alt="" width="152" height="48">
        <p>
            Wir konnten durch<br> unsere Projekte schon<br>
            <strong class="highlighted">16,4M</strong> Leute erreichen
        </p>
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
        <mq-label>Was ist MainQuest?</mq-label>
        <div class="whatis-row">
            <h2 class="heading-l">
                Die nächste <span class="highlighted">Story</span><br>
                wartet nicht im Feed.<br>
                Mach dich bereit für<br>
                die nächste <span class="highlighted">MainQuest.</span>
            </h2>
            <a class="link-arrow dashed-line" href="<?= e($next ? event_url($next) : '/events') ?>">
                <span aria-hidden="true">→</span> Zur Next Quest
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
    <mq-label>Unsere Zahlen</mq-label>
    <div class="stats">
        <mq-stat value="16,4M Leute" heading="Klingt viel, wa?">
            Von exklusiven Creator-Events über Community Experiences bis hin zu
            außergewöhnlichen Brand Activations: Wir schaffen die Bühne für deine nächste Story.
        </mq-stat>
        <mq-stat value="30+" heading="So viele sind schon glücklich!">
            MainQuest verwandelt Begegnungen in Erlebnisse, Erlebnisse in Geschichten
            und Geschichten in Content.
        </mq-stat>
        <mq-stat value="100%" heading="Das ist unsere Überzeugung.">
            MainQuest ist die Event-Company für die nächste Generation von Content Creatorn.
            Von der ersten Idee bis zum fertigen Content schaffen wir Events, die Creator erleben,
            Communities verbinden und Geschichten erzählen.
        </mq-stat>
    </div>
</section>

<section id="faq">
    <div class="faq-content">
        <h2 class="heading-m">
            Dinge in denen wir<br> gut sind
        </h2>
        <div class="accordion">
<?php foreach ($faqItems as $item): ?>
            <mq-faq-item heading="<?= e($item['question']) ?>"><?= paragraphs($item['answer']) ?></mq-faq-item>
<?php endforeach; ?>
        </div>
    </div>
    <img class="faq-image" src="/imgs/vibes/accordionParty.png" alt="Feiernde Menschen auf einem Event" width="720" height="865" loading="lazy">
</section>

<section id="team">
    <h2 class="heading-xl highlighted">Grüzi vom Team</h2>
    <div class="team-grid">
<?php foreach ($team as $member): ?>
        <mq-team-member name="<?= e($member['name']) ?>" role="<?= e($member['role']) ?>"
            img="<?= e($member['image']) ?>" alt="<?= e($member['image_alt']) ?>"<?= $member['shape'] !== '' ? ' shape="' . e($member['shape']) . '"' : '' ?>><?= e($member['back_text']) ?></mq-team-member>
<?php endforeach; ?>
    </div>
</section>

<?php view('partials/foot'); ?>
