<?php
/* /robots.txt: live site open for search engines (except the admin), test sites completely closed */
require __DIR__ . '/../app/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');

if (config('env') !== 'live') {
    echo "User-agent: *\nDisallow: /\n";
    exit;
}

echo "User-agent: *\nDisallow: /admin/\n\nSitemap: " . absolute_url('/sitemap.xml') . "\n";
