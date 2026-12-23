<?php
/* /events/<slug>: detail page. Upcoming -> info + tickets, past -> recap + aftermovie */
require __DIR__ . '/../app/bootstrap.php';

// logged-in users (admin) also see drafts, as a preview
$event = event_by_slug((string) ($_GET['slug'] ?? ''), current_user() !== null) ?? not_found();
$upcoming = event_is_upcoming($event);
$images = event_images((int) $event['id']);
$moreEvents = events_past(3, (int) $event['id']);
$cover = css_url(event_cover($event));

$time = date('H:i', event_start($event));
$meta = array_filter([format_date($event['starts_at']), $time !== '00:00' ? "{$time} Uhr" : null, $event['location'], $event['category']]);

view('partials/head', [
    'title' => $event['title'],
    'description' => $event['teaser'],
    'image' => event_cover($event),
    'structured' => $event['is_published'] ? event_data($event) : null,
]);
$mapsUrl = event_maps_url($event);
?>

<section id="hero" class="hero--compact"<?= $cover ? " style=\"--hero-image: url('{$cover}')\"" : '' ?>>
    <div class="hero-media" data-morph="<?= e($event['slug']) ?>"></div>
    <div class="hero-content">
        <mq-label variant="light"><?= $event['is_published'] ? ($upcoming ? 'Next Quest' : 'Recap') : 'Entwurf · nur für eingeloggte Benutzer sichtbar' ?></mq-label>
        <h1 class="heading-xl"><?= e($event['title']) ?></h1>
    </div>
    <div class="hero-footer">
        <p class="hero-text event-hero-meta"><?= e(implode(' · ', $meta)) ?></p>
<?php if ($upcoming && $event['ticket_url']): ?>
        <a class="button" href="<?= e($event['ticket_url']) ?>" target="_blank" rel="noopener">
            <span class="button-label">Tickets sichern</span>
            <span class="button-icon" aria-hidden="true">→</span>
        </a>
<?php elseif (!$upcoming && $event['recap_url']): ?>
        <a class="button" href="<?= e($event['recap_url']) ?>" target="_blank" rel="noopener">
            <span class="button-label">Aftermovie ansehen</span>
            <span class="button-icon" aria-hidden="true">→</span>
        </a>
<?php endif; ?>
    </div>
</section>

<section class="event-actions" aria-label="Aktionen">
<?php if ($upcoming): ?>
    <div class="event-countdown">
        <span class="event-countdown-label">Noch</span>
        <mq-countdown until="<?= e(date('c', event_start($event))) ?>" end="<?= e(date('c', event_end($event))) ?>"
                      label="Zeit bis zum Event"></mq-countdown>
    </div>
<?php endif; ?>
    <div class="event-action-links">
<?php if ($upcoming): ?>
        <a class="link-arrow link-arrow--small dashed-line" href="<?= e(event_url($event)) ?>/kalender.ics" download data-achievement-click="save-the-date">
            <span aria-hidden="true">→</span> Zum Kalender hinzufügen
        </a>
<?php endif; ?>
        <mq-share data-achievement-click="hype" url="<?= e(absolute_url(event_url($event))) ?>" title-text="<?= e($event['title']) ?>" text="<?= e($event['teaser']) ?>"></mq-share>
<?php if ($mapsUrl): ?>
        <a class="link-arrow link-arrow--small dashed-line" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener">
            <span aria-hidden="true">→</span> <?= $upcoming ? 'Route planen' : 'Auf der Karte' ?>
        </a>
<?php endif; ?>
    </div>
</section>

<section id="event-details" class="event-details">
    <mq-label><?= $upcoming ? 'Das erwartet dich' : 'So war die Quest' ?></mq-label>
    <div class="event-body">
        <?= paragraphs($event['body'] !== '' ? $event['body'] : $event['teaser']) ?>
    </div>
</section>

<?php if ($images): ?>
<section id="event-gallery" class="event-gallery">
    <mq-carousel class="gallery" start="center" role="region" aria-label="Bilder von <?= e($event['title']) ?>">
<?php foreach ($images as $image): ?>
        <img src="<?= e($image['path']) ?>" alt="<?= e($image['alt']) ?>" loading="lazy">
<?php endforeach; ?>
    </mq-carousel>
</section>
<?php endif; ?>

<?php if ($moreEvents): ?>
<section id="more-events" class="events-section">
    <div class="events-head">
        <div class="events-title">
            <mq-label>Weitere Quests</mq-label>
            <h2 class="heading-l">Das haben wir<br> auch <span class="highlighted">erlebt.</span></h2>
        </div>
        <a class="link-arrow dashed-line" href="/events">
            <span aria-hidden="true">→</span> Alle Events
        </a>
    </div>
    <div class="events-grid">
<?php foreach ($moreEvents as $moreEvent): ?>
        <?php view('partials/event-card', ['event' => $moreEvent]); ?>
<?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php view('partials/cta'); ?>

<?php view('partials/foot'); ?>
