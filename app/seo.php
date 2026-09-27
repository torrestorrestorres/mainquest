<?php
/*
 * Structured data for Google (JSON-LD, schema.org).
 * Events can show up as event results in Google search (date, place, image).
 */

declare(strict_types=1);

function json_ld(array $data): string
{
    // JSON_HEX_TAG: a "</script>" inside a text can't end the script tag
    return '<script type="application/ld+json">'
        . json_encode(['@context' => 'https://schema.org'] + $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
        . '</script>';
}

function organization_data(): array
{
    return array_filter([
        '@type' => 'Organization',
        'name' => 'MainQuest',
        'url' => absolute_url('/'),
        'logo' => absolute_url('/imgs/bildlogo.png'),
        'email' => setting('contact_email') ?: null,
        'sameAs' => array_values(array_column(social_links(), 'url')) ?: null,
    ]);
}

function event_data(array $event): array
{
    $place = trim($event['location'] ?: 'MainQuest Event');
    return array_filter([
        '@type' => 'Event',
        'name' => $event['title'],
        'description' => $event['teaser'] ?: null,
        // all-day events: only the date (Google shows no wrong time then)
        'startDate' => event_is_all_day($event) ? date('Y-m-d', event_start($event)) : date('c', event_start($event)),
        'endDate' => event_is_all_day($event) ? null : date('c', event_end($event)),
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        'location' => [
            '@type' => 'Place',
            'name' => $place,
            'address' => $event['address'] ?: $place,
        ],
        'image' => [absolute_url(event_cover($event))],
        'url' => absolute_url(event_url($event)),
        'organizer' => ['@type' => 'Organization', 'name' => 'MainQuest', 'url' => absolute_url('/')],
        'offers' => $event['ticket_url'] ? [
            '@type' => 'Offer',
            'url' => $event['ticket_url'],
            'availability' => 'https://schema.org/InStock',
        ] : null,
    ]);
}
