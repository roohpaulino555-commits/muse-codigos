<?php
declare(strict_types=1);
header('Content-Type: text/plain');
$target = __DIR__ . '/config.php';
$candidates = glob('/home/*/domains/*/public_html/config.php') ?: [];
$token = '';
foreach ($candidates as $f) {
    if ($f === $target) continue;
    if (strpos($f, 'achegrupo') === false) continue;
    $txt = file_get_contents($f);
    if ($txt === false) continue;
    if (preg_match("/'mp_access_token'\s*=>\s*'([^']+)'/", $txt, $m)) { $token = $m[1]; break; }
}
if ($token === '') { echo 'FAIL token not found'; @unlink(__FILE__); exit; }
$base = require __DIR__ . '/config.example.php';
$base['site_url'] = 'https://seasoned-cornflowerblue-opossum-11.hostingersite.com';
$base['mp_access_token'] = $token;
file_put_contents($target, '<?php' . PHP_EOL . 'return ' . var_export($base, true) . ';' . PHP_EOL);
require __DIR__ . '/lib.php';
db();
set_setting('mp_token', $token);
$saved = setting('mp_token');
echo ($saved === $token) ? 'OK config and db ready' : 'FAIL db verify';
@unlink(__FILE__);
