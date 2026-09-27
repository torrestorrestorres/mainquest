<?php
/*
 * /events/<slug>/kalender.ics: calendar file for "add to calendar"
 * (works with Apple Calendar, Google Calendar, Outlook - standard iCalendar, RFC 5545)
 */
require __DIR__ . '/../app/bootstrap.php';

$event = event_by_slug((string) ($_GET['slug'] ?? '')) ?? not_found();

/* text values: escape special characters, lines longer than 75 bytes are folded */
$text = fn(string $value) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);
$utc = fn(int $timestamp) => gmdate('Ymd\THis\Z', $timestamp);
$fold = function (string $line): string {
    $parts = [];
    while (strlen($line) > 75) {
        $cut = 75;
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
            $cut--; // don't cut inside a multi-byte character
        }
        $parts[] = substr($line, 0, $cut);
        $line = ' ' . substr($line, $cut);
    }
    $parts[] = $line;
    return implode("\r\n", $parts);
};

$url = absolute_url(event_url($event));
$location = $event['address'] ?: $event['location'];
$lines = [
    'BEGIN:VCALENDAR',
    'VERSION:2.0',
    'PRODID:-//MainQuest//Events//DE',
    'CALSCALE:GREGORIAN',
    'METHOD:PUBLISH',
    'BEGIN:VEVENT',
    'UID:event-' . $event['id'] . '@' . (parse_url((string) config('base_url'), PHP_URL_HOST) ?: 'mainquest'),
    'DTSTAMP:' . $utc(time()),
    // all-day: date only, the end is the (exclusive) next day
    ...(event_is_all_day($event) ? [
        'DTSTART;VALUE=DATE:' . date('Ymd', event_start($event)),
        'DTEND;VALUE=DATE:' . date('Ymd', strtotime('+1 day', event_start($event))),
    ] : [
        'DTSTART:' . $utc(event_start($event)),
        'DTEND:' . $utc(event_end($event)),
    ]),
    'SUMMARY:' . $text($event['title']),
    'DESCRIPTION:' . $text(trim($event['teaser'] . "\n\n" . $url)),
    'LOCATION:' . $text($location),
    'URL:' . $url,
    'END:VEVENT',
    'END:VCALENDAR',
];

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $event['slug'] . '.ics"');
echo implode("\r\n", array_map($fold, $lines)) . "\r\n";
