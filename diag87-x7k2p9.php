<?php
declare(strict_types=1);
// Diagnostico TEMPORARIO do pedido 87 (bug: preco do plano nao salva).
// Remover logo apos o uso. Protegido por chave; sem a chave, 403.
if (($_GET['k'] ?? '') !== 'mc87diag') { http_response_code(403); exit; }
require __DIR__ . '/lib.php';
header('Content-Type: text/plain; charset=utf-8');
try {
$out = [];
$out[] = 'dir=' . __DIR__;
$out[] = 'php=' . PHP_VERSION;
$out[] = 'config_php_exists=' . (file_exists(__DIR__ . '/config.php') ? 'yes' : 'no');
$c = cfg();
$out[] = 'db_configured=' . (!empty($c['db_name']) ? 'mysql' : 'sqlite');
$out[] = 'site_url=' . site_url();
$pdo = db();
$out[] = 'driver=' . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
    $f = __DIR__ . '/data/musecodigos.sqlite';
    $out[] = 'sqlite_exists=' . (file_exists($f) ? 'yes' : 'no');
    if (file_exists($f)) {
        $out[] = 'sqlite_size=' . filesize($f);
        $out[] = 'sqlite_mtime=' . date('Y-m-d H:i:s', filemtime($f));
        $out[] = 'sqlite_writable=' . (is_writable($f) ? 'yes' : 'no');
        $out[] = 'data_dir_writable=' . (is_writable(__DIR__ . '/data') ? 'yes' : 'no');
    }
}
$out[] = 'index_mtime=' . date('Y-m-d H:i:s', filemtime(__DIR__ . '/index.php'));
$out[] = 'lib_mtime=' . date('Y-m-d H:i:s', filemtime(__DIR__ . '/lib.php'));
$out[] = 'owner_pass_set=' . (setting('owner_pass_hash') !== '' ? 'yes' : 'no');
$out[] = 'mp_token_set=' . ((cfg()['mp_access_token'] ?? '') !== '' || setting('mp_token') !== '' ? 'yes' : 'no');
$out[] = 'pin_top_price=' . setting('pin_top_price', '(none)');
$out[] = 'featured=' . setting('featured_code', '(none)');
$plans = $pdo->query("SELECT id,name,price,duration_value,duration_unit,active FROM plans ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$out[] = 'plans=' . json_encode($plans);
$step = $_GET['step'] ?? 'info';
if ($step === 'write') {
    $pdo->prepare("DELETE FROM plans WHERE name='DIAG87'")->execute();
    $pdo->prepare("INSERT INTO plans (name, price, duration_value, duration_unit, active) VALUES ('DIAG87', 99.99, 1, 'days', 0)")->execute();
    $out[] = 'wrote_diag87_id=' . $pdo->lastInsertId();
}
if ($step === 'update') {
    $pdo->prepare("UPDATE plans SET price=88.88 WHERE name='DIAG87'")->execute();
    $out[] = 'diag87_price_after_update_same_request=' . var_export($pdo->query("SELECT price FROM plans WHERE name='DIAG87'")->fetchColumn(), true);
}
if ($step === 'clean') {
    $pdo->prepare("DELETE FROM plans WHERE name='DIAG87'")->execute();
    $out[] = 'diag87_cleaned=1';
}
if ($step === 'read' || $step === 'write' || $step === 'update') {
    $r = $pdo->query("SELECT id,price,active FROM plans WHERE name='DIAG87'")->fetch(PDO::FETCH_ASSOC);
    $out[] = 'diag87_row=' . json_encode($r);
}
echo implode("\n", $out) . "\n";
} catch (Throwable $e) {
    echo 'DIAG_ERROR: ' . $e->getMessage() . "\n";
}
