<?php
/* /sitemap.xml: all public pages + published events, so Google finds everything */
require __DIR__ . '/../app/bootstrap.php';

$urls = [
    ['loc' => '/', 'priority' => '1.0'],
    ['loc' => '/events', 'priority' => '0.9'],
    ['loc' => '/collabs', 'priority' => '0.8'],
    ['loc' => '/kontakt', 'priority' => '0.7'],
];
foreach (array_merge(events_upcoming(), events_past()) as $event) {
    $urls[] = ['loc' => event_url($event), 'lastmod' => date('Y-m-d', strtotime($event['updated_at'])), 'priority' => '0.8'];
}
foreach (array_keys(LEGAL_PAGES) as $slug) {
    $urls[] = ['loc' => "/{$slug}", 'priority' => '0.2'];
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $url): ?>
    <url>
        <loc><?= e(absolute_url($url['loc'])) ?></loc>
<?php if (isset($url['lastmod'])): ?>
        <lastmod><?= $url['lastmod'] ?></lastmod>
<?php endif; ?>
        <priority><?= $url['priority'] ?></priority>
    </url>
<?php endforeach; ?>
</urlset>
