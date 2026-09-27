<?php
/*
 * Texts of the landing page, editable in the admin (Startseite).
 * Stored in the settings table as "home_<key>". The defaults below are used until something is saved.
 *
 * Types:
 *   line  one line of plain text
 *   rich  heading: *word* = highlighted (brown), line break = <br>
 *   text  paragraph: line break = <br>
 * optional = empty hides the element (e.g. a stat), otherwise empty = default text
 */

declare(strict_types=1);

const HOME_TEXTS = [
    'Hero (ganz oben)' => [
        'hero_label' => ['label' => 'Label', 'type' => 'line', 'default' => 'Next Gen Event Agency'],
        'hero_title' => ['label' => 'Überschrift', 'type' => 'rich', 'default' => "Bereit für\ndeine\nnächste MainQuest?"],
        'hero_text' => ['label' => 'Text', 'type' => 'text', 'default' => 'MainQuest steht für kreative Konzepte, außergewöhnliche Experiences und Events, die genauso einzigartig sind wie die Creator und Communities, für die sie entstehen.'],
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
    ],
];

/** @return array<string, array> all fields without the groups */
function home_fields(): array
{
    return array_merge(...array_values(HOME_TEXTS));
}

/* Plain text of a field (saved value or default) */
function home_text(string $key): string
{
    $field = home_fields()[$key];
    $value = setting_value("home_{$key}");
    if ($value === null || ($value === '' && empty($field['optional']))) {
        return $field['default'];
    }
    return $value;
}

/* Field as safe HTML, formatted according to its type */
function home_html(string $key): string
{
    $text = home_text($key);
    return match (home_fields()[$key]['type']) {
        'rich' => rich_text($text),
        'text' => nl2br(e($text), false),
        default => e($text),
    };
}

/* "Die nächste *Story*\nwartet …" -> escaped, *word* highlighted, line breaks as <br> */
function rich_text(string $text): string
{
    $html = e($text);
    $html = preg_replace('/\*(.+?)\*/u', '<span class="highlighted">$1</span>', $html);
    return nl2br($html, false);
}
