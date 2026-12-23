<?php
/*
 * Editable texts + images of the fixed pages (Startseite, Collabs), edited in the admin.
 * The fields of a page are defined next to it: app/home.php, app/collabs.php -> registered in pages() below.
 *
 * Stored in the settings table:
 *   <page>_<key>            text (no entry yet = default text)
 *   <page>_img_<key>        image: '' = default image, PAGE_IMAGE_HIDDEN = hidden, /uploads/… = uploaded
 *   <page>_img_<key>_alt    image description
 *
 * Text types:
 *   line  one line of plain text
 *   rich  heading: *word* = highlighted (brown), line break = <br>
 *   text  paragraph: line break = <br>
 * optional = empty hides the element (e.g. a stat), otherwise empty = default text
 *
 * Images: default = path in /imgs (used until something is uploaded),
 *         optional = can be hidden in the admin, the page then leaves it out
 */

declare(strict_types=1);

const PAGE_IMAGE_HIDDEN = 'none';
const PAGE_IMAGE_SIDE = 2000;   // longest side of uploaded page images (px)

/** @return array<string, array{title: string, url: string, texts: array, images: array}> */
function pages(): array
{
    return [
        'home' => ['title' => 'Startseite', 'url' => '/', 'texts' => HOME_TEXTS, 'images' => HOME_IMAGES],
        'collabs' => ['title' => 'Collabs (Brands & Creator)', 'url' => '/collabs', 'texts' => COLLABS_TEXTS, 'images' => COLLABS_IMAGES],
    ];
}

function page_config(string $page): array
{
    return pages()[$page] ?? throw new InvalidArgumentException("Unknown page {$page}");
}

/** @return array<string, array> all text fields of a page without the groups */
function page_fields(string $page): array
{
    return array_merge(...array_values(page_config($page)['texts']));
}

/** @return array<string, array> all image slots of a page without the groups */
function page_image_slots(string $page): array
{
    $images = page_config($page)['images'];
    return $images ? array_merge(...array_values($images)) : [];
}

/* Plain text of a field (saved value or default) */
function page_text(string $page, string $key): string
{
    $field = page_fields($page)[$key];
    $value = setting_value("{$page}_{$key}");
    if ($value === null || ($value === '' && empty($field['optional']))) {
        return $field['default'];
    }
    return $value;
}

/* Field as safe HTML, formatted according to its type */
function page_html(string $page, string $key): string
{
    $text = page_text($page, $key);
    return match (page_fields($page)[$key]['type']) {
        'rich' => rich_text($text),
        'text' => nl2br(e($text), false),
        default => e($text),
    };
}

/** @return array{src: string, alt: string, custom: bool}|null  null = hidden in the admin */
function page_image(string $page, string $key): ?array
{
    $slot = page_image_slots($page)[$key];
    $value = (string) setting_value("{$page}_img_{$key}");
    if ($value === PAGE_IMAGE_HIDDEN) {
        return null;
    }
    $custom = $value !== '';
    return [
        'src' => $custom ? $value : $slot['default'],
        'alt' => setting("{$page}_img_{$key}_alt", $slot['alt'] ?? ''),
        'custom' => $custom,
    ];
}

/* <img> of a slot ('' if hidden). $attributes: extra HTML attributes, e.g. 'class="x" loading="lazy"' */
function page_image_tag(string $page, string $key, string $attributes = ''): string
{
    $image = page_image($page, $key);
    if (!$image) {
        return '';
    }
    return '<img src="' . e($image['src']) . '" alt="' . e($image['alt']) . '"' . ($attributes !== '' ? " {$attributes}" : '') . '>';
}

/* Saves the posted texts of a page */
function page_texts_save(string $page, array $post): void
{
    $values = [];
    foreach (array_keys(page_fields($page)) as $key) {
        $values["{$page}_{$key}"] = str_replace("\r\n", "\n", trim((string) ($post[$key] ?? '')));
    }
    settings_save($values);
}

/* Saves descriptions, uploads, "back to default" and "hide" of all image slots.
   @return string[] error messages (the other slots are saved anyway) */
function page_images_save(string $page, array $post): array
{
    $errors = [];
    foreach (page_image_slots($page) as $key => $slot) {
        $setting = "{$page}_img_{$key}";
        $current = (string) setting_value($setting);
        $values = ["{$setting}_alt" => trim((string) ($post["img_{$key}_alt"] ?? ''))];

        try {
            $files = uploaded_files("img_{$key}");
            if ($files) {
                $values[$setting] = image_store_upload($files[0], "pages/{$page}", PAGE_IMAGE_SIDE);
                image_delete($current);
            } elseif (!empty($slot['optional']) && isset($post["img_{$key}_hide"])) {
                $values[$setting] = PAGE_IMAGE_HIDDEN;
                image_delete($current);
            } elseif (isset($post["img_{$key}_reset"]) || ($current === PAGE_IMAGE_HIDDEN && !isset($post["img_{$key}_hide"]))) {
                $values[$setting] = '';
                image_delete($current);
            }
        } catch (RuntimeException $error) {
            $errors[] = "{$slot['label']}: {$error->getMessage()}";
        }
        settings_save($values);
    }
    return $errors;
}

/* "Die nächste *Story*\nwartet …" -> escaped, *word* highlighted, line breaks as <br> */
function rich_text(string $text): string
{
    $html = e($text);
    $html = preg_replace('/\*(.+?)\*/u', '<span class="highlighted">$1</span>', $html);
    return nl2br($html, false);
}
