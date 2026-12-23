<?php
declare(strict_types=1);
header('Content-Type: text/plain');
$target = __DIR__ . '/config.php';
if (!file_exists($target)) { echo 'FAIL no target config'; @unlink(__FILE__); exit; }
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
$cur = file_get_contents($target);
$new = preg_replace("/'mp_access_token'\s*=>\s*'[^']*'/", "'mp_access_token' => " . var_export($token, true), $cur, 1, $n);
if (!$n || $new === null) { echo 'FAIL target field not found'; @unlink(__FILE__); exit; }
file_put_contents($target, $new);
$check = require $target;
echo (!empty($check['mp_access_token']) && $check['mp_access_token'] === $token) ? 'OK token copied' : 'FAIL verify';
@unlink(__FILE__);
