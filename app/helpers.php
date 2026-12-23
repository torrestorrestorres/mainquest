<?php
/*
 * Small helpers used in pages and views.
 */

declare(strict_types=1);

/* Creates a folder (if needed) with a .htaccess that blocks all web access - safety net for data/
   in case the domain points to the project folder instead of public/ by mistake */
function protected_dir(string $directory): void
{
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
    if (!is_file("{$directory}/.htaccess")) {
        @file_put_contents("{$directory}/.htaccess", "# Created automatically: never reachable from the web\nRequire all denied\n");
    }
}

/* Escape for HTML output. Use for EVERY value that comes from the database or the user. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* URL of a file in public/ with a version parameter, so browsers load changed files right away */
function asset(string $path): string
{
    $path = '/' . ltrim($path, '/');
    $file = PUBLIC_PATH . $path;
    return is_file($file) ? $path . '?v=' . filemtime($file) : $path;
}

/* Full URL (share previews need absolute URLs) */
function absolute_url(string $path): string
{
    return rtrim((string) config('base_url'), '/') . '/' . ltrim($path, '/');
}

/* Image path for use inside CSS url('…'): only harmless characters are allowed */
function css_url(?string $path): string
{
    return ($path && preg_match('#^/[A-Za-z0-9/_.\-]+$#', $path)) ? $path : '';
}

/* Renders app/views/<name>.php with the given variables */
function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_PATH . "/views/{$name}.php";
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    view('404');
    exit;
}

/* "2026-10-31 19:00" -> "31.10.2026" */
function format_date(string $dateTime): string
{
    return date('d.m.Y', strtotime($dateTime));
}

/* Plain text -> escaped paragraphs (blank line = new paragraph, line break = <br>) */
function paragraphs(?string $text): string
{
    $blocks = preg_split('/\R{2,}/', trim($text ?? '')) ?: [];
    return implode('', array_map(
        fn($block) => '<p>' . nl2br(e(trim($block))) . '</p>',
        array_filter($blocks, fn($block) => trim($block) !== '')
    ));
}

/* 3456789 -> "3,3 MB" */
function format_bytes(int $bytes): string
{
    if ($bytes < 1024 * 1024) {
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
    return number_format($bytes / 1024 / 1024, 1, ',', '.') . ' MB';
}

/* Only complete http(s) links (no javascript:, no relative paths) */
function is_http_url(string $url): bool
{
    return (bool) preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/* "Halloween Creator Night 2025" -> "halloween-creator-night-2025" */
function slugify(string $text): string
{
    $text = strtr(mb_strtolower($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}
