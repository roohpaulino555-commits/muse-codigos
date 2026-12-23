<?php
// Pedido 114 — copia a credencial Pix (mp_access_token) do config.php do
// AcheGrupo para o config.php DESTE site, servidor a servidor.
// O valor NUNCA e exibido: a saida traz so status, tamanho e tipo.
// Protegido por chave de uso unico na URL; o arquivo se apaga ao concluir.
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');

$key = (string)($_GET['k'] ?? '');
if (!hash_equals('28a300ac3570b904ea62e5353a7de358', $key)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}

$out = ['ok' => false];

// ---------- 1) Localizar o config.php do AcheGrupo no mesmo servidor ----------
$candidates = [];
$docroot = __DIR__;
$levels = [$docroot];
$p = $docroot;
for ($i = 0; $i < 5; $i++) {
    $p = dirname($p);
    if ($p === '/' || $p === '.' || $p === '') break;
    $levels[] = $p;
}
foreach ($levels as $base) {
    $candidates[] = $base . '/domains/achegrupo.store/public_html/config.php';
    $candidates[] = $base . '/achegrupo.store/public_html/config.php';
    $candidates[] = $base . '/achegrupo.store/config.php';
    foreach (glob($base . '/*/public_html/config.php') ?: [] as $g) $candidates[] = $g;
    foreach (glob($base . '/*/*/public_html/config.php') ?: [] as $g) $candidates[] = $g;
    foreach (glob($base . '/*/config.php') ?: [] as $g) $candidates[] = $g;
}
$candidates = array_values(array_unique($candidates));

$token = '';
$foundDesc = '';
$scanned = 0;
foreach ($candidates as $file) {
    if (!is_file($file) || !is_readable($file)) continue;
    if (realpath($file) === realpath(__DIR__ . '/config.php')) continue;
    $scanned++;
    try {
        $arr = require $file;
    } catch (Throwable $e) {
        continue;
    }
    if (!is_array($arr)) continue;
    $url = (string)($arr['site_url'] ?? '');
    $tk  = (string)($arr['mp_access_token'] ?? '');
    if ($tk === '') continue;
    // So aceita o config que e do AcheGrupo de verdade.
    if (stripos($url, 'achegrupo') === false) continue;
    $token = $tk;
    $foundDesc = 'config do AcheGrupo localizado no servidor';
    break;
}
$out['candidates_scanned'] = $scanned;
if ($token === '') {
    // Diagnostico sem segredos: nomes das pastas acima deste site.
    $dirs = [];
    foreach ($levels as $lv) {
        $names = @scandir($lv);
        if (is_array($names)) $dirs[] = array_slice(array_values(array_diff($names, ['.', '..'])), 0, 40);
    }
    $out['error'] = 'achegrupo_config_not_found';
    $out['dir_listing'] = $dirs;
    echo json_encode($out);
    exit;
}
$out['source_found'] = true;
$out['token_len'] = strlen($token);
$out['token_kind'] = str_starts_with($token, 'APP_USR-') ? 'production' : (str_starts_with($token, 'TEST-') ? 'test' : 'other');

// ---------- 2) Conferir a credencial na API (sem expor o valor) ----------
$apiOk = false;
$ch = curl_init('https://api.mercadopago.com/users/me');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
$res = curl_exec($ch);
$http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
$me = json_decode((string)$res, true);
if ($http === 200 && is_array($me) && isset($me['id'])) {
    $apiOk = true;
    $out['mp_api_site'] = (string)($me['site_id'] ?? '');
}
$out['mp_api_ok'] = $apiOk;

// ---------- 3) Gravar no config.php DESTE site ----------
$target = __DIR__ . '/config.php';
$cur = null;
if (is_file($target)) {
    try { $cur = require $target; } catch (Throwable $e) { $cur = null; }
}
if (!is_array($cur) && is_file(__DIR__ . '/config.example.php')) {
    try { $cur = require __DIR__ . '/config.example.php'; } catch (Throwable $e) { $cur = null; }
}
if (!is_array($cur)) $cur = [];
$cur['mp_access_token'] = $token;
$content = "<?php\n// Configuracao unica do site (arquivo so do servidor).\nreturn " . var_export($cur, true) . ";\n";
$written = file_put_contents($target, $content, LOCK_EX) !== false;
if ($written) @chmod($target, 0600);
$out['config_written'] = $written;

// ---------- 4) Backup no banco (settings mp_token), como a tela do admin faz ----------
$dbSaved = false;
try {
    $paths = [dirname(__DIR__) . '/muse-codigos-data/musecodigos.sqlite', __DIR__ . '/data/musecodigos.sqlite'];
    foreach ($paths as $dbf) {
        if (is_file($dbf)) {
            $pdo = new PDO('sqlite:' . $dbf);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec("CREATE TABLE IF NOT EXISTS settings (skey TEXT PRIMARY KEY, svalue TEXT NOT NULL DEFAULT '')");
            $st = $pdo->prepare("INSERT INTO settings (skey, svalue) VALUES ('mp_token', ?) ON CONFLICT(skey) DO UPDATE SET svalue = excluded.svalue");
            $st->execute([$token]);
            $dbSaved = true;
            break;
        }
    }
} catch (Throwable $e) {
    $dbSaved = false;
}
$out['db_setting_saved'] = $dbSaved;

// ---------- 5) Verificacao final relendo o config gravado ----------
$verify = false;
if ($written) {
    try {
        $again = require $target;
        $verify = is_array($again) && hash_equals($token, (string)($again['mp_access_token'] ?? ''));
    } catch (Throwable $e) {
        $verify = false;
    }
}
$out['verify_config'] = $verify;
$out['ok'] = $written && $verify;

// ---------- 6) Apaga a si mesmo ----------
@unlink(__FILE__);

echo json_encode($out);
