<?php
/**
 * Page start: <head> incl. share preview (Open Graph) + navigation.
 * @var string      $title        page title (without " · Main Quest")
 * @var string|null $description  text for Google / share previews
 * @var string|null $image        URL path of the share image
 * @var array|null  $structured   structured data for Google (see app/seo.php)
 * @var bool|null   $noindex      true = never in search engines (e.g. secret pitch deck links)
 */
$pageTitle = isset($title) && $title !== '' ? "{$title} · Main Quest" : 'Main Quest';
$description ??= 'MainQuest ist angetreten, um mit Brands und Creators eine bessere, wertgestützte deutsche Social Media Szene zu etablieren.';
$image ??= '/imgs/vibes/header-web.jpg';
$structured ??= null;
$noindex ??= false;
// canonical = the address without ?parameters, so Google doesn't count variants as duplicates
$canonical = absolute_url(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($description) ?>">
<?php if (config('env') !== 'live' || $noindex): ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Main Quest">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:image" content="<?= e(absolute_url($image)) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="<?= e($canonical) ?>">
<?php if ($structured): ?>
    <?= json_ld($structured) ?>
<?php endif; ?>

    <link rel="stylesheet" href="<?= asset('design.css') ?>">
    <link rel="stylesheet" href="<?= asset('styles.css') ?>">
    <!-- first paint waits until the components are rendered (scripts at the end of the page, see partials/scripts):
         no flash of empty components + page transitions capture the finished page -->
    <link rel="expect" href="#page-ready" blocking="render">
    <!-- tiny + blocking: its "pagereveal" listener has to exist before the first paint -->
    <script src="<?= asset('transitions.js') ?>"></script>
</head>
<body>

<mq-nav></mq-nav>
