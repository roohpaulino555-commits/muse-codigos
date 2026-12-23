<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Content-Type: application/xml; charset=UTF-8');
$base = site_url();
$pages = ['/', '/?p=divulgue', '/?p=guia-como-usar', '/?p=guia-48-horas', '/?p=guia-como-conseguir'];
$today = date('Y-m-d');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
foreach ($pages as $pg) {
    echo '<url><loc>' . htmlspecialchars($base . $pg) . '</loc><lastmod>' . $today . '</lastmod><changefreq>' . ($pg === '/' ? 'hourly' : 'weekly') . '</changefreq><priority>' . ($pg === '/' ? '1.0' : '0.8') . '</priority></url>';
}
echo '</urlset>';
