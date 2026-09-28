<?php
/*
 * Content-Security-Policy: tells the browser where scripts, styles, images … may come from.
 * If code is ever injected into a page, the browser refuses to run it.
 * Sent from PHP (not .htaccess), so it also applies locally.
 *
 * Adding external content later (e.g. a YouTube embed) needs an entry here, e.g.
 * 'frame-src' => "https://www.youtube-nocookie.com".
 */

declare(strict_types=1);

const CONTENT_SECURITY_POLICY = [
    'default-src' => "'self'",
    'script-src' => "'self'",                   // only our own .js files, no inline scripts
    'style-src' => "'self'",
    'style-src-attr' => "'unsafe-inline'",      // style="" attributes (hero image, CSS variables) - can't run code
    'img-src' => "'self' blob:",                // blob: = image preview before upload (admin)
    'font-src' => "'self'",
    'connect-src' => "'self'",
    'media-src' => "'self'",
    'object-src' => "'none'",
    'frame-src' => "'none'",
    'frame-ancestors' => "'self'",              // the site can't be embedded by others (clickjacking)
    'base-uri' => "'self'",
    'form-action' => "'self'",                  // forms only send to our own server
];

function send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    $policy = CONTENT_SECURITY_POLICY;
    if (str_starts_with((string) config('base_url'), 'https://')) {
        $policy['upgrade-insecure-requests'] = '';
    }
    header('Content-Security-Policy: ' . implode('; ', array_map(
        fn($directive, $value) => trim("{$directive} {$value}"),
        array_keys($policy),
        $policy
    )));
}
