<?php
/*
 * Texts + images of the landing page, editable in the admin (Startseite).
 * How fields work (types, optional, storage): app/page_content.php
 */

declare(strict_types=1);

const HOME_TEXTS = [
    'Hero (ganz oben)' => [
        'hero_label' => ['label' => 'Label', 'type' => 'line', 'default' => 'Next Gen Event Agency'],
        'hero_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => "Bereit für\ndeine\nnächste MainQuest?"],
        'hero_text' => ['label' => 'Text', 'type' => 'text', 'default' => 'MainQuest ist angetreten, um mit Brands und Creators eine bessere, wertgestützte deutsche Social Media Szene zu etablieren.'],
        'hero_button' => ['label' => 'Button', 'type' => 'line', 'default' => 'Starte Quest'],
    ],
    'Partner-Zeile (neben dem Logo)' => [
        'partners_text' => ['label' => 'Text', 'type' => 'rich', 'default' => "Wir konnten durch\nunsere Projekte schon\n*16,4M* Leute erreichen"],
    ],
    'Was ist MainQuest?' => [
        'whatis_label' => ['label' => 'Label', 'type' => 'line', 'default' => 'Was ist MainQuest?'],
        'whatis_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => "Die nächste *Story*\nwartet nicht im Feed.\nMach dich bereit für\ndie nächste *MainQuest.*"],
        'whatis_link' => ['label' => 'Link-Text (führt zum nächsten Event)', 'type' => 'line', 'default' => 'Zur Next Quest'],
    ],
    'Zahlen' => [
        'numbers_label' => ['label' => 'Label', 'type' => 'line', 'default' => 'Unsere Zahlen'],
        'stat1_value' => ['label' => 'Zahl 1', 'type' => 'line', 'optional' => true, 'default' => '16,4M Leute'],
        'stat1_heading' => ['label' => 'Zahl 1 – Überschrift', 'type' => 'line', 'optional' => true, 'default' => 'Klingt viel, wa?'],
        'stat1_text' => ['label' => 'Zahl 1 – Text', 'type' => 'text', 'optional' => true, 'default' => 'Von exklusiven Creator-Events über Community Experiences bis hin zu außergewöhnlichen Brand Activations: Wir schaffen die Bühne für deine nächste Story.'],
        'stat2_value' => ['label' => 'Zahl 2', 'type' => 'line', 'optional' => true, 'default' => '30+'],
        'stat2_heading' => ['label' => 'Zahl 2 – Überschrift', 'type' => 'line', 'optional' => true, 'default' => 'So viele sind schon glücklich!'],
        'stat2_text' => ['label' => 'Zahl 2 – Text', 'type' => 'text', 'optional' => true, 'default' => 'MainQuest verwandelt Begegnungen in Erlebnisse, Erlebnisse in Geschichten und Geschichten in Content.'],
        'stat3_value' => ['label' => 'Zahl 3', 'type' => 'line', 'optional' => true, 'default' => '100%'],
        'stat3_heading' => ['label' => 'Zahl 3 – Überschrift', 'type' => 'line', 'optional' => true, 'default' => 'Das ist unsere Überzeugung.'],
        'stat3_text' => ['label' => 'Zahl 3 – Text', 'type' => 'text', 'optional' => true, 'default' => 'MainQuest ist die Event-Company für die nächste Generation von Content Creatorn. Von der ersten Idee bis zum fertigen Content schaffen wir Events, die Creator erleben, Communities verbinden und Geschichten erzählen.'],
    ],
    'FAQ' => [
        'faq_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => "Dinge in denen wir\ngut sind"],
    ],
    'Team' => [
        'team_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => 'Grüzi vom Team'],
        'team_intro' => ['label' => 'Text auf der ersten Karte (über dem Stadtbild)', 'type' => 'line', 'default' => 'Das Team'],
    ],
];

/* Image slots of the landing page (see app/page_content.php) */
const HOME_IMAGES = [
    'Team' => [
        'team_intro' => ['label' => 'Erste Karte (Stadtbild hinter „Das Team“)', 'default' => '/imgs/vibes/header-web.jpg', 'alt' => ''],
    ],
];

/* Short forms for the landing page */
function home_text(string $key): string
{
    return page_text('home', $key);
}

function home_html(string $key): string
{
    return page_html('home', $key);
}
