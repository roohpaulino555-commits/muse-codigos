<?php
declare(strict_types=1);

function cfg(): array {
    static $c = null;
    if ($c === null) {
        $f = __DIR__ . '/config.php';
        $c = file_exists($f) ? require $f : require __DIR__ . '/config.example.php';
    }
    return $c;
}
function site_url(): string { return rtrim(cfg()['site_url'], '/'); }
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $c = cfg();
    if (!empty($c['db_name'])) {
        $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    } else {
        $dir = __DIR__ . '/data';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $pdo = new PDO('sqlite:' . $dir . '/musecodigos.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
    $ai = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? 'INT PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (skey TEXT PRIMARY KEY, svalue TEXT NOT NULL DEFAULT '')");
    $pdo->exec("CREATE TABLE IF NOT EXISTS plans (id $ai, name TEXT NOT NULL, price REAL NOT NULL, duration_value INTEGER NOT NULL, duration_unit TEXT NOT NULL DEFAULT 'days', active INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS codes (id $ai, code TEXT UNIQUE NOT NULL, source TEXT NOT NULL DEFAULT 'seed', plan_id INTEGER DEFAULT NULL, status TEXT NOT NULL DEFAULT 'active', expires_at TEXT DEFAULT NULL, votes_ok INTEGER NOT NULL DEFAULT 0, votes_bad INTEGER NOT NULL DEFAULT 0, char_variant INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS votes (id $ai, code_id INTEGER NOT NULL, vote TEXT NOT NULL, voter_hash TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (id $ai, code_text TEXT NOT NULL, plan_id INTEGER NOT NULL, amount REAL NOT NULL, duration_hours INTEGER NOT NULL, mp_preference_id TEXT DEFAULT '', mp_payment_id TEXT DEFAULT '', status TEXT NOT NULL DEFAULT 'pending', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, paid_at TEXT DEFAULT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_guard (guard_key TEXT PRIMARY KEY, fails INTEGER NOT NULL DEFAULT 0, locked_until TEXT DEFAULT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS banners (id $ai, image TEXT NOT NULL, link TEXT NOT NULL DEFAULT '', active INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    seed_banners($pdo);
    seed_defaults($pdo);
    return $pdo;
}

function seed_defaults(PDO $pdo): void {
    $n = (int)$pdo->query("SELECT COUNT(*) FROM plans")->fetchColumn();
    if ($n === 0) {
        $st = $pdo->prepare("INSERT INTO plans (name, price, duration_value, duration_unit, active) VALUES (?,?,?, 'days', 1)");
        $st->execute(['1 dia no ar', 5.00, 1]);
        $st->execute(['10 dias no ar', 10.00, 10]);
        $st->execute(['20 dias no ar', 20.00, 20]);
    }
    $n = (int)$pdo->query("SELECT COUNT(*) FROM codes")->fetchColumn();
    if ($n === 0) {
        $codes = ['SYFUAP','AM4EKZ','JTBH5A','SEXUBK','AT4H0M','L2DMKL','TCNHQJ','UPDKPO','Y9C9T0','7WBN4Y','9S5I2D','8ZT6IK','UNZZFG','1J3ZRZ','XKFFVG','2ZNPUS','RMN0OG','PG7SP8','1OF17Q','YX3DGP','YX6RQ3'];
        $st = $pdo->prepare("INSERT INTO codes (code, source, status, char_variant) VALUES (?, 'seed', 'active', ?)");
        foreach ($codes as $i => $code) $st->execute([$code, $i]);
    }
    $st = $pdo->prepare("INSERT OR IGNORE INTO settings (skey, svalue) VALUES ('featured_code', ?)");
    $st->execute([cfg()['featured_code']]);
}

function seed_banners(PDO $pdo): void {
    $n = (int)$pdo->query("SELECT COUNT(*) FROM banners")->fetchColumn();
    if ($n === 0) {
        // Banner aprovado pelo dono em 2026-12-23 (pedido 82): entra ativo no carrossel.
        $pdo->prepare("INSERT INTO banners (image, link, active, sort_order) VALUES ('banner-ganhe-1-bilhao.webp', '', 1, 0)")->execute();
    }
}
function active_banners(): array {
    return db()->query("SELECT * FROM banners WHERE active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
}
function all_banners(): array {
    return db()->query("SELECT * FROM banners ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
}

function setting(string $k, string $def = ''): string {
    $st = db()->prepare("SELECT svalue FROM settings WHERE skey = ?");
    $st->execute([$k]);
    $v = $st->fetchColumn();
    return $v === false ? $def : (string)$v;
}
function set_setting(string $k, string $v): void {
    $st = db()->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON CONFLICT(skey) DO UPDATE SET svalue = excluded.svalue");
    try { $st->execute([$k, $v]); } catch (PDOException $e) {
        $st = db()->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)");
        $st->execute([$k, $v]);
    }
}
function featured_code(): string { return setting('featured_code', cfg()['featured_code']); }

function plan_hours(array $p): int {
    return $p['duration_unit'] === 'hours' ? (int)$p['duration_value'] : (int)$p['duration_value'] * 24;
}
function plan_label(array $p): string {
    $v = (int)$p['duration_value'];
    if ($p['duration_unit'] === 'hours') return $v === 1 ? '1 hora' : $v . ' horas';
    return $v === 1 ? '1 dia' : $v . ' dias';
}
function active_plans(): array {
    return db()->query("SELECT * FROM plans WHERE active = 1 ORDER BY price ASC")->fetchAll(PDO::FETCH_ASSOC);
}
function process_expiry(): void {
    db()->exec("UPDATE codes SET status = 'expired' WHERE status = 'active' AND expires_at IS NOT NULL AND expires_at <= datetime('now') AND source = 'paid'");
    // codigos muito votados como nao funcionando saem da lista
    db()->exec("UPDATE codes SET status = 'hidden_votes' WHERE status = 'active' AND votes_bad >= 10 AND votes_bad > votes_ok + 5");
}
function active_codes(): array {
    process_expiry();
    return db()->query("SELECT * FROM codes WHERE status = 'active' ORDER BY created_at ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
}

// Personagem proprio e diferente por codigo: variacao GERADA do bonequinho
// oficial (cor do pelo, acessorio e pose mudam conforme a semente do codigo).
function char_svg(string $seed, int $size = 84): string {
    $n = crc32($seed);
    $furs = ['#57b6f0','#7cc7ff','#4aa3e8','#8fd0ff','#5eb2ea','#6fc3f7'];
    $fur = $furs[$n % count($furs)];
    $accs = ['star','heart','cap','glasses','bow','crown'];
    $acc = $accs[($n >> 4) % count($accs)];
    $tilt = (($n >> 8) % 11) - 5;
    $accHtml = '';
    if ($acc === 'star') $accHtml = '<path d="M60 6l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z" fill="#ffc93c"/>';
    if ($acc === 'heart') $accHtml = '<path d="M60 4c-3-4-12-2-12 4 0 5 6 8 12 13 6-5 12-8 12-13 0-6-9-8-12-4z" fill="#ff7aa8"/>';
    if ($acc === 'cap') $accHtml = '<path d="M38 22a22 12 0 0 1 44 0z" fill="#ff9f43"/><rect x="34" y="20" width="52" height="5" rx="2.5" fill="#ff8f2e"/>';
    if ($acc === 'glasses') $accHtml = '<circle cx="48" cy="46" r="8" fill="none" stroke="#345" stroke-width="3"/><circle cx="72" cy="46" r="8" fill="none" stroke="#345" stroke-width="3"/><path d="M56 46h8" stroke="#345" stroke-width="3"/>';
    if ($acc === 'bow') $accHtml = '<path d="M78 14l12-6v14zM78 14L66 8v14z" fill="#ff7aa8"/><circle cx="78" cy="14" r="4" fill="#ff5f96"/>';
    if ($acc === 'crown') $accHtml = '<path d="M44 16l6-8 5 6 5-9 5 9 5-6 6 8z" fill="#ffc93c"/>';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 120 120" role="img" aria-label="Bonequinho do Muse" loading="lazy" style="transform:rotate(' . $tilt . 'deg)">'
        . '<ellipse cx="60" cy="62" rx="34" ry="36" fill="' . $fur . '"/>'
        . '<ellipse cx="38" cy="40" rx="9" ry="12" fill="' . $fur . '"/><ellipse cx="82" cy="40" rx="9" ry="12" fill="' . $fur . '"/>'
        . $accHtml
        . '<circle cx="48" cy="52" r="5" fill="#17324f"/><circle cx="72" cy="52" r="5" fill="#17324f"/>'
        . '<circle cx="50" cy="50" r="1.8" fill="#fff"/><circle cx="74" cy="50" r="1.8" fill="#fff"/>'
        . '<ellipse cx="60" cy="66" rx="7" ry="5" fill="#fff" opacity=".85"/>'
        . '<path d="M54 64q6 5 12 0" stroke="#17324f" stroke-width="2.5" fill="none" stroke-linecap="round"/>'
        . '<circle cx="40" cy="62" r="5" fill="#ffb3c9" opacity=".8"/><circle cx="80" cy="62" r="5" fill="#ffb3c9" opacity=".8"/>'
        . '<rect x="42" y="88" width="36" height="20" rx="4" fill="#f5b921" stroke="#d99a06" stroke-width="2"/>'
        . '<path d="M48 98h24M60 92v12" stroke="#fff" stroke-width="2.5"/></svg>';
}

function mp_create_checkout(array $plan, string $codeText): ?string {
    $token = cfg()['mp_access_token']; 
    if ($token === '') { try { $token = setting('mp_token'); } catch (Throwable $e) { $token = ''; } }
    if ($token === '') return null;
    $body = [
        'items' => [['title' => 'Divulgacao de codigo Muse - ' . plan_label($plan), 'quantity' => 1, 'unit_price' => (float)$plan['price'], 'currency_id' => 'BRL']],
        'external_reference' => $codeText . '|' . $plan['id'],
        'back_urls' => ['success' => site_url() . '/?p=divulgue&ok=1', 'failure' => site_url() . '/?p=divulgue&erro=1', 'pending' => site_url() . '/?p=divulgue&pendente=1'],
        'auto_return' => 'approved',
        'notification_url' => site_url() . '/webhook.php',
    ];
    $ch = curl_init('https://api.mercadopago.com/checkout/preferences');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token], CURLOPT_POSTFIELDS => json_encode($body)]);
    $res = curl_exec($ch); curl_close($ch);
    $j = json_decode((string)$res, true);
    if (!isset($j['id'], $j['init_point'])) return null;
    $st = db()->prepare("INSERT INTO payments (code_text, plan_id, amount, duration_hours, mp_preference_id) VALUES (?,?,?,?,?)");
    $st->execute([$codeText, (int)$plan['id'], (float)$plan['price'], plan_hours($plan), $j['id']]);
    return $j['init_point'];
}

function login_locked(): bool {
    $st = db()->prepare("SELECT locked_until FROM login_guard WHERE guard_key = 'admin'");
    $st->execute(); $v = $st->fetchColumn();
    return $v && strtotime((string)$v) > time();
}
function login_fail(): void {
    $st = db()->prepare("SELECT fails FROM login_guard WHERE guard_key = 'admin'");
    $st->execute(); $f = (int)($st->fetchColumn() ?: 0) + 1;
    $lock = $f >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
    $st = db()->prepare("INSERT INTO login_guard (guard_key, fails, locked_until) VALUES ('admin', ?, ?) ON CONFLICT(guard_key) DO UPDATE SET fails = excluded.fails, locked_until = excluded.locked_until");
    try { $st->execute([$f, $lock]); } catch (PDOException $e) {
        $st = db()->prepare("INSERT INTO login_guard (guard_key, fails, locked_until) VALUES ('admin', ?, ?) ON DUPLICATE KEY UPDATE fails = VALUES(fails), locked_until = VALUES(locked_until)");
        $st->execute([$f, $lock]);
    }
}
function login_ok_reset(): void { db()->exec("DELETE FROM login_guard WHERE guard_key = 'admin'"); }
