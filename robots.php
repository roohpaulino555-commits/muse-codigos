<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Content-Type: text/plain; charset=UTF-8');
$base = site_url();
echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /?p=admin\n";
echo "Disallow: /?p=admin-setup\n";
echo "Disallow: /?p=admin-recover\n";
echo "Disallow: /?p=votar\n";
echo "Disallow: /?p=track-copy\n";
echo "Disallow: /data/\n";
echo "Disallow: /config.php\n";
echo "Disallow: /webhook.php\n";
echo "\nSitemap: " . $base . "/sitemap.xml\n";
