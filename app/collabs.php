<?php
/*
 * Texts + images of the page /collabs ("Collabs": one page for brands AND creators), editable in the admin (Collabs).
 * How fields work (types, optional, storage): app/page_content.php
 */

declare(strict_types=1);

const COLLABS_FEATURE_TEXT = 'MainQuest steht für kreative Konzepte, außergewöhnliche Experiences und Events, die genauso einzigartig sind.';

const COLLABS_TEXTS = [
    'Hero (ganz oben)' => [
        'hero_label' => ['label' => 'Label', 'type' => 'line', 'default' => 'Für Brands & Creator'],
        'hero_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => "Bring deine Brand\nins Spiel."],
        'hero_text' => ['label' => 'Text', 'type' => 'text', 'default' => 'MainQuest ist angetreten, um mit Brands und Creators eine bessere, wertgestützte deutsche Social Media Szene zu etablieren.'],
        'hero_button' => ['label' => 'Button (scrollt nach unten)', 'type' => 'line', 'default' => 'Starte Quest'],
    ],
    'Einleitung' => [
        'intro_title' => ['label' => 'Überschrift (mit < > drumherum)', 'type' => 'rich', 'default' => "Hier beginnt, was später\nechte Emotionen schafft."],
    ],
    'Block 1 (Text links, Bild rechts)' => [
        'feature1_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => 'Connect people.'],
        'feature1_text' => ['label' => 'Text', 'type' => 'text', 'default' => COLLABS_FEATURE_TEXT],
    ],
    'Block 2 (Bild links, Text rechts)' => [
        'feature2_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => 'Make space.'],
        'feature2_text' => ['label' => 'Text', 'type' => 'text', 'default' => COLLABS_FEATURE_TEXT],
    ],
    'Block 3 (Text links, Bild rechts)' => [
        'feature3_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => 'Create experiences.'],
        'feature3_text' => ['label' => 'Text', 'type' => 'text', 'default' => COLLABS_FEATURE_TEXT],
    ],
    'Main Stage (Bildcollage)' => [
        'stage_title' => ['label' => 'Überschrift (mit < > drumherum)', 'type' => 'rich', 'default' => "Deine Brand auf der\nMain Stage."],
        'stage_word' => ['label' => 'Großes Wort hinter den Bildern', 'type' => 'line', 'default' => 'Platzierungen'],
        'stage_text' => ['label' => 'Text', 'type' => 'rich', 'default' => 'Deine *Brand* verdient mehr als einen Logo-Platz. Wir bringen sie dorthin, wo *Creator* und *Community* zusammenkommen: mitten ins Event. Mit *Platzierungen*, die auffallen, und *Momenten*, über die man spricht.'],
        'stage_button' => ['label' => 'Button (führt zum Kontaktformular)', 'type' => 'line', 'default' => 'Quest starten'],
    ],
];

const COLLABS_IMAGES = [
    'Hero' => [
        'hero' => ['label' => 'Hintergrundbild', 'default' => '/imgs/vibes/header-web.jpg', 'alt' => ''],
    ],
    'Blöcke' => [
        'feature1' => ['label' => 'Block 1 – Connect people', 'default' => '/imgs/vibes/party-web.jpg', 'alt' => 'Publikum vor einer beleuchteten Bühne'],
        'feature2' => ['label' => 'Block 2 – Make space', 'default' => '/imgs/vibes/nightclub-web.jpg', 'alt' => 'Club in rotem Licht'],
        'feature3' => ['label' => 'Block 3 – Create experiences', 'default' => '/imgs/vibes/dj-web.jpg', 'alt' => 'DJ-Mischpult in buntem Licht'],
    ],
    'Main Stage (Collage, von links nach rechts)' => [
        'stage1' => ['label' => 'Collage 1 (ganz links, angeschnitten)', 'default' => '/imgs/vibes/nightclub-web.jpg', 'alt' => '', 'optional' => true],
        'stage2' => ['label' => 'Collage 2 (klein, oben)', 'default' => '/imgs/vibes/ferriswheel-web.jpg', 'alt' => '', 'optional' => true],
        'stage3' => ['label' => 'Collage 3 (hoch)', 'default' => '/imgs/vibes/party-web.jpg', 'alt' => '', 'optional' => true],
        'stage4' => ['label' => 'Collage 4 (hoch, oben)', 'default' => '/imgs/vibes/dj-web.jpg', 'alt' => '', 'optional' => true],
        'stage5' => ['label' => 'Collage 5 (groß, rechts angeschnitten)', 'default' => '/imgs/vibes/header-web.jpg', 'alt' => '', 'optional' => true],
    ],
];

/* Short forms for the collabs page */
function collabs_text(string $key): string
{
    return page_text('collabs', $key);
}

function collabs_html(string $key): string
{
    return page_html('collabs', $key);
}
