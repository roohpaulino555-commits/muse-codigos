<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');
$base = site_url();
$today = date('Y-m-d');
$guiasMod = '2027-01-01';
$pages = [
    ['/', 'hourly', '1.0', $today, [['loc' => $base . '/assets/banners/banner-ganhe-1-bilhao.webp', 'title' => 'Ganhe tokens no Muse com código de convite', 'caption' => 'Banner do Muse Códigos: códigos de convite do Muse funcionando'], ['loc' => $base . '/assets/logo.webp', 'title' => 'Muse Códigos', 'caption' => 'Logo do Muse Códigos — códigos de convite do Muse']]],
    ['/?p=divulgue', 'weekly', '0.9', $today, []],
    ['/?p=guia-como-usar', 'monthly', '0.8', $guiasMod, []],
    ['/?p=guia-48-horas', 'monthly', '0.8', $guiasMod, []],
    ['/?p=guia-como-conseguir', 'monthly', '0.8', $guiasMod, []],
    ['/?p=guia-quantos-tokens', 'monthly', '0.8', $guiasMod, []],
    ['/?p=guia-divulgar-codigo', 'monthly', '0.8', $today, []],
    ['/?p=guia-codigo-funcionando', 'monthly', '0.8', $today, []],
    ['/?p=guia-passou-48-horas', 'monthly', '0.8', $today, []],
    ['/?p=guia-tokens-acabando', 'monthly', '0.8', $today, []],
];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
foreach ($pages as [$pg, $freq, $prio, $mod, $imgs]) {
    echo '<url><loc>' . htmlspecialchars($base . $pg) . '</loc><lastmod>' . $mod . '</lastmod><changefreq>' . $freq . '</changefreq><priority>' . $prio . '</priority>';
    foreach ($imgs as $im) {
        echo '<image:image><image:loc>' . htmlspecialchars($im['loc']) . '</image:loc><image:title>' . htmlspecialchars($im['title']) . '</image:title><image:caption>' . htmlspecialchars($im['caption']) . '</image:caption></image:image>';
    }
    echo '</url>';
}
echo '</urlset>';
