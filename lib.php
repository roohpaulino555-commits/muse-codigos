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

// Pedido 87 (bug: preco do plano nao salvava): o banco SQLite ficava em
// data/ DENTRO da pasta do site, e a publicacao da hospedagem substitui
// essa pasta — o arquivo do banco era apagado e o site renascia do zero
// (precos padrao, senha do dono e votos sumiam). Agora o banco vive um
// nivel ACIMA da pasta do site, onde a publicacao nao mexe, com migracao
// automatica do arquivo antigo na primeira leitura. Se o nivel acima nao
// for gravavel, cai pro comportamento antigo (data/ dentro do site).
function sqlite_path(): string {
    $outside = dirname(__DIR__) . '/muse-codigos-data';
    if (!is_dir($outside)) { @mkdir($outside, 0775, true); }
    if (is_dir($outside) && is_writable($outside)) {
        $new = $outside . '/musecodigos.sqlite';
        $old = __DIR__ . '/data/musecodigos.sqlite';
        if (!file_exists($new) && file_exists($old)) { @copy($old, $new); }
        if (file_exists($new) ? is_writable($new) : true) return $new;
    }
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    return $dir . '/musecodigos.sqlite';
}
// Preco digitado pelo dono em qualquer formato brasileiro: "7", "7,5",
// "7,50", "7.50", "R$ 7,50", "1.234,56" — sempre vira o numero certo.
function parse_price(string $s): float {
    $s = trim(str_replace(['R$', ' '], '', $s));
    if (str_contains($s, ',')) $s = str_replace('.', '', $s);
    $s = str_replace(',', '.', $s);
    return (float)$s;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $c = cfg();
    if (!empty($c['db_name'])) {
        $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    } else {
        $pdo = new PDO('sqlite:' . sqlite_path(), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }
    $ai = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? 'INT PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (skey TEXT PRIMARY KEY, svalue TEXT NOT NULL DEFAULT '')");
    $pdo->exec("CREATE TABLE IF NOT EXISTS plans (id $ai, name TEXT NOT NULL, price REAL NOT NULL, duration_value INTEGER NOT NULL, duration_unit TEXT NOT NULL DEFAULT 'days', active INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS codes (id $ai, code TEXT UNIQUE NOT NULL, source TEXT NOT NULL DEFAULT 'seed', plan_id INTEGER DEFAULT NULL, status TEXT NOT NULL DEFAULT 'active', expires_at TEXT DEFAULT NULL, votes_ok INTEGER NOT NULL DEFAULT 0, votes_bad INTEGER NOT NULL DEFAULT 0, char_variant INTEGER NOT NULL DEFAULT 0, pinned INTEGER NOT NULL DEFAULT 0, pinned_at TEXT DEFAULT NULL, char_file TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS votes (id $ai, code_id INTEGER NOT NULL, vote TEXT NOT NULL, voter_hash TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (id $ai, code_text TEXT NOT NULL, plan_id INTEGER NOT NULL, amount REAL NOT NULL, duration_hours INTEGER NOT NULL, mp_preference_id TEXT DEFAULT '', mp_payment_id TEXT DEFAULT '', mp_order_id TEXT DEFAULT '', status TEXT NOT NULL DEFAULT 'pending', pin_top INTEGER NOT NULL DEFAULT 0, pin_price REAL NOT NULL DEFAULT 0, pix_qr TEXT DEFAULT '', pix_copy TEXT DEFAULT '', pix_expires TEXT DEFAULT NULL, access_token TEXT DEFAULT '', payer_email TEXT DEFAULT '', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, paid_at TEXT DEFAULT NULL)");
    ensure_columns($pdo);
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_guard (guard_key TEXT PRIMARY KEY, fails INTEGER NOT NULL DEFAULT 0, locked_until TEXT DEFAULT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_sessions (token_hash TEXT PRIMARY KEY, expires_at TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, last_seen TEXT DEFAULT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS banners (id $ai, image TEXT NOT NULL, link TEXT NOT NULL DEFAULT '', active INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS events (id $ai, type TEXT NOT NULL DEFAULT '', code_text TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    seed_banners($pdo);
    seed_defaults($pdo);
    backfill_char_files($pdo);
    return $pdo;
}

// Bancos ja no ar (criados antes do pedido 84) ganham as colunas novas sem
// perder nada: codes.pinned/pinned_at/char_file e payments.pin_top/pin_price.
function ensure_columns(PDO $pdo): void {
    $isMysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $cols = function (string $table) use ($pdo, $isMysql): array {
        if ($isMysql) {
            $rows = $pdo->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_ASSOC);
            return array_map(fn($r) => $r['Field'], $rows);
        }
        $rows = $pdo->query("PRAGMA table_info($table)")->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($r) => $r['name'], $rows);
    };
    $add = function (string $table, string $col, string $def) use ($pdo, $cols): void {
        if (!in_array($col, $cols($table), true)) {
            try { $pdo->exec("ALTER TABLE $table ADD COLUMN $col $def"); } catch (Throwable $e) {}
        }
    };
    $add('codes', 'pinned', "INTEGER NOT NULL DEFAULT 0");
    $add('codes', 'pinned_at', "TEXT DEFAULT NULL");
    $add('codes', 'char_file', "TEXT NOT NULL DEFAULT ''");
    $add('payments', 'pin_top', "INTEGER NOT NULL DEFAULT 0");
    $add('payments', 'pin_price', "REAL NOT NULL DEFAULT 0");
    // Pedido 110 (checkout Pix proprio): dados do Pix gerado e chave de acesso da pagina de pagamento.
    $add('payments', 'pix_qr', "TEXT DEFAULT ''");
    $add('payments', 'pix_copy', "TEXT DEFAULT ''");
    $add('payments', 'pix_expires', "TEXT DEFAULT NULL");
    $add('payments', 'access_token', "TEXT DEFAULT ''");
    $add('payments', 'payer_email', "TEXT DEFAULT ''");
    // Pedido 112 (Checkout Transparente via Orders API): id da order do MP.
    $add('payments', 'mp_order_id', "TEXT DEFAULT ''");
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
    // Extra "Fixar no topo" (pedido 84): valor padrao R$ 10, editavel no admin.
    $st = $pdo->prepare("INSERT OR IGNORE INTO settings (skey, svalue) VALUES ('pin_top_price', '10')");
    $st->execute();
}

// Indicadores do painel (pedido 85): visitas da inicial e cliques em copiar
// passam a ser contados de verdade em events; antes nao havia contagem (0).
function track_event(string $type, string $codeText = ''): void {
    try { db()->prepare("INSERT INTO events (type, code_text) VALUES (?,?)")->execute([$type, strtoupper(trim($codeText))]); } catch (Throwable $e) {}
}
function count_events(string $type, int $days = 30): int {
    if ($days > 0) {
        $st = db()->prepare("SELECT COUNT(*) FROM events WHERE type = ? AND created_at >= datetime('now', ?)");
        $st->execute([$type, '-' . $days . ' days']);
        return (int)$st->fetchColumn();
    }
    $st = db()->prepare("SELECT COUNT(*) FROM events WHERE type = ?");
    $st->execute([$type]);
    return (int)$st->fetchColumn();
}
function pin_top_price(): float {
    $v = (float)setting('pin_top_price', '10');
    return $v > 0 ? $v : 10.0;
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
    try {
        $st = db()->prepare("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON CONFLICT(skey) DO UPDATE SET svalue = excluded.svalue");
        $st->execute([$k, $v]);
    } catch (Throwable $e) {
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

// Personagem proprio e diferente por codigo (pedido 83, correcao do dono
// 2026-12-23): cada codigo usa o BONEQUINHO PELUDINHO DO MUSE de verdade,
// gerado a partir da foto de referencia do dono, com cor/acessorio/pose
// diferentes por codigo. Arquivos reais em assets/personagens/personagem-NN.webp
// (512x512). Mapa codigo->arquivo em assets/personagens/mapa-codigos-personagens.md.
// NENHUM codigo usa ilustracao generica/SVG desenhado por codigo.
function char_map(): array {
    return [
        'SYFUAP' => 1, 'AM4EKZ' => 2, 'JTBH5A' => 3, 'SEXUBK' => 4,
        'AT4H0M' => 5, 'L2DMKL' => 6, 'TCNHQJ' => 7, 'UPDKPO' => 8,
        'Y9C9T0' => 9, '7WBN4Y' => 10, '9S5I2D' => 11, '8ZT6IK' => 12,
        'UNZZFG' => 13, '1J3ZRZ' => 14, 'XKFFVG' => 15, '2ZNPUS' => 16,
        'RMN0OG' => 17, 'PG7SP8' => 18, '1OF17Q' => 19, 'YX3DGP' => 20,
        'YX6RQ3' => 21,
    ];
}
function char_pool_size(): int { return 25; } // 01-21 iniciais + 22-25 gerados no pedido 84
function char_file_for(string $code, int $variant = 0, string $stored = ''): string {
    if ($stored !== '') return $stored;
    $code = strtoupper(trim($code));
    $map = char_map();
    if (isset($map[$code])) return sprintf('personagem-%02d.webp', $map[$code]);
    // Codigo novo (fora do mapa inicial): escolha deterministica e estavel
    // por codigo entre as variacoes reais ja geradas, nunca desenho generico.
    // Quando o pagamento confirma, o webhook grava em codes.char_file o
    // personagem NOVO e exclusivo daquele codigo (assign_new_character).
    $idx = (abs(crc32($code)) % char_pool_size()) + 1;
    return sprintf('personagem-%02d.webp', $idx);
}
function char_img(string $code, int $variant = 0, int $size = 84, string $stored = ''): string {
    $file = char_file_for($code, $variant, $stored);
    return '<img src="' . site_url() . '/assets/personagens/' . $file . '" width="' . $size . '" height="' . $size . '" alt="Bonequinho do Muse do código de convite ' . h(strtoupper(trim($code))) . '" loading="lazy" decoding="async" class="personagem-img">';
}
function char_img_row(array $c, int $size = 84): string {
    return char_img((string)$c['code'], (int)($c['char_variant'] ?? 0), $size, (string)($c['char_file'] ?? ''));
}
// Aplica a imagem gerada de cada codigo a TODOS os codigos ja no ar
// (pedidos 83/84): preenche codes.char_file dos codigos iniciais pelo mapa.
function backfill_char_files(PDO $pdo): void {
    try {
        $map = char_map();
        $st = $pdo->prepare("UPDATE codes SET char_file = ? WHERE code = ? AND (char_file = '' OR char_file IS NULL)");
        foreach ($map as $code => $n) $st->execute([sprintf('personagem-%02d.webp', $n), $code]);
    } catch (Throwable $e) {}
}
// Pedido 84 (item 5): pagamento confirmado de cadastro novo gera UM
// personagem novo so daquele codigo — o proximo arquivo do pool ainda nao
// usado por nenhum outro codigo — e grava em codes.char_file. Os demais
// codigos nao sao tocados.
function assign_new_character(string $code): string {
    $code = strtoupper(trim($code));
    $used = [];
    foreach (db()->query("SELECT char_file FROM codes WHERE char_file != ''")->fetchAll(PDO::FETCH_COLUMN) as $f) $used[(string)$f] = true;
    foreach (char_map() as $n) $used[sprintf('personagem-%02d.webp', $n)] = true;
    $file = '';
    for ($i = 1; $i <= char_pool_size(); $i++) {
        $cand = sprintf('personagem-%02d.webp', $i);
        if (!isset($used[$cand])) { $file = $cand; break; }
    }
    if ($file === '') $file = char_file_for($code); // pool esgotado: cai na escolha estavel
    db()->prepare("UPDATE codes SET char_file = ? WHERE code = ?")->execute([$file, $code]);
    return $file;
}
function pinned_codes(): array {
    process_expiry();
    return db()->query("SELECT * FROM codes WHERE status = 'active' AND pinned = 1 ORDER BY pinned_at ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
}
function char_destaque_img(int $size = 120): string {
    // Destaque do dono: foto oficial de referencia do bonequinho do Muse.
    $hgt = (int)round($size * 840 / 752);
    return '<img src="' . site_url() . '/assets/personagens/personagem-destaque.jpg" width="' . $size . '" height="' . $hgt . '" alt="Bonequinho do Muse segurando um cupom dourado — código em destaque" loading="eager" fetchpriority="high" decoding="async" class="personagem-img destaque-img">';
}
// Compatibilidade: chamadas antigas a char_svg nunca mais retornam SVG
// generico — devolvem a imagem real do bonequinho.
function char_svg(string $seed, int $size = 84): string {
    return char_img($seed, 0, $size);
}

function mp_token(): string {
    $token = (string)(cfg()['mp_access_token'] ?? '');
    if ($token === '') { try { $token = (string)setting('mp_token'); } catch (Throwable $e) { $token = ''; } }
    return $token;
}

// Pedido 110 — CHECKOUT PROPRIO COM PIX (ordem do dono 2026-12-23):
// a pagina de pagamento e DO SITE, com o design do site. O servico de
// pagamentos e so o motor por tras da API: NADA de nome, logo ou
// redirecionamento pra tela de terceiro pro comprador. O Pix nasce na
// hora (QR Code + copia e cola) via API, a confirmacao chega pelo
// webhook e pela consulta de status, e o codigo ativa sozinho.
//
// Pedido 112 — CHECKOUT TRANSPARENTE VIA ORDERS API (complemento do 110,
// pesquisa confirmada na documentacao do Mercado Pago em 2026-12-23):
// o "checkout invisivel" e o Checkout Transparente. No Brasil ele e
// servido pela Orders API: POST /v1/orders (type=online,
// processing_mode=automatic) com payment_method id=pix /
// type=bank_transfer devolve o QR Code (qr_code_base64) e o copia e
// cola (qr_code) em transactions.payments[0].payment_method, que a
// pagina de pagamento DO SITE exibe. Pago = order com
// status=processed e status_detail=accredited (GET /v1/orders/{id}).
// A Orders API NAO aceita notification_url no corpo: a confirmacao
// chega pelo webhook configurado na aplicacao do Mercado Pago
// (topico "order") apontando pra webhook.php deste site, e a pagina
// de pagamento tambem consulta o status sozinha (mp_check_payment).
// Requisitos de producao: Access Token de PRODUCAO no config (o do
// pedido 108) e CHAVE PIX cadastrada na conta do Mercado Pago — sem
// chave Pix a API recusa a order e o erro fica gravado em
// mp_last_error pro admin, com o passo exato pro dono resolver.
function mp_create_pix(array $plan, string $codeText, bool $pinTop, string $payerEmail): ?array {
    $token = mp_token();
    if ($token === '') { $GLOBALS['mp_last_error'] = 'credencial de pagamento nao configurada no servidor'; return null; }
    $pinPrice = $pinTop ? pin_top_price() : 0.0;
    $total = round((float)$plan['price'] + $pinPrice, 2);
    $totalStr = number_format($total, 2, '.', '');
    $tz = new DateTimeZone('America/Fortaleza');
    $exp = (new DateTime('+30 minutes', $tz))->format('Y-m-d\TH:i:s.vP');
    $body = [
        'type' => 'online',
        'processing_mode' => 'automatic',
        'total_amount' => $totalStr,
        // Orders API: external_reference so aceita letras, numeros, "-" e "_".
        'external_reference' => $codeText . '-' . (int)$plan['id'] . '-' . ($pinTop ? '1' : '0'),
        'description' => 'Divulgacao de codigo Muse - ' . plan_label($plan) . ($pinTop ? ' + Fixar no topo' : ''),
        'payer' => ['email' => $payerEmail, 'first_name' => 'Cliente'],
        'transactions' => ['payments' => [[
            'amount' => $totalStr,
            'payment_method' => ['id' => 'pix', 'type' => 'bank_transfer'],
        'expiration_time' => 'PT30M',
        ]]],
    ];
    $ch = curl_init('https://api.mercadopago.com/v1/orders');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token, 'X-Idempotency-Key: ' . bin2hex(random_bytes(16))],
        CURLOPT_POSTFIELDS => json_encode($body)]);
    $res = curl_exec($ch); $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $curlErr = curl_error($ch); curl_close($ch);
    $j = json_decode((string)$res, true);
    $txPay = $j['transactions']['payments'][0] ?? null;
    $pm = is_array($txPay) ? ($txPay['payment_method'] ?? null) : null;
    if (!isset($j['id']) || !is_array($pm) || empty($pm['qr_code'])) {
        // Diagnostico (pedidos 110/112): guarda o motivo real da recusa
        // pra pagina mostrar e o admin conferir — sem expor credencial.
        $errTxt = '';
        if (isset($j['errors']) && is_array($j['errors'])) {
            $parts = [];
            foreach ($j['errors'] as $e) $parts[] = (string)($e['code'] ?? '') . ': ' . (string)($e['message'] ?? '');
            $errTxt = implode(' | ', $parts);
        }
        $det = $curlErr !== '' ? $curlErr : ('HTTP ' . $httpCode . ' ' . (string)($j['message'] ?? $j['error'] ?? '') . ' ' . $errTxt);
        $det = trim((string)preg_replace('/\s+/', ' ', $det));
        // Sem chave Pix na conta, a Orders API recusa o Pix: o passo
        // exato pro dono e cadastrar uma chave Pix na conta do
        // Mercado Pago (app/site do MP > Pix > Minhas chaves).
        // Pedido 112: a deteccao e ampla de proposito — qualquer recusa
        // da order que mencione Pix (codigo ou mensagem do erro) recebe
        // o passo exato da chave Pix, pra o admin nunca ficar no escuro.
        if (stripos($det, 'pix') !== false) {
            $det .= ' | ACAO DO DONO: verificar/cadastrar uma CHAVE PIX na conta do Mercado Pago (app do Mercado Pago > Pix > Minhas chaves > Cadastrar chave Pix — pode ser e-mail, celular, CPF ou chave aleatoria, na MESMA conta do Access Token de producao) e gerar um novo Pix na pagina Divulgue.';
        }
        $GLOBALS['mp_last_error'] = $det;
        try { set_setting('mp_last_error', substr($det, 0, 400)); } catch (Throwable $e) {}
        return null;
    }
    $access = bin2hex(random_bytes(16));
    $st = db()->prepare("INSERT INTO payments (code_text, plan_id, amount, duration_hours, mp_payment_id, mp_order_id, pin_top, pin_price, pix_qr, pix_copy, pix_expires, access_token, payer_email) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $st->execute([$codeText, (int)$plan['id'], $total, plan_hours($plan), (string)($txPay['id'] ?? ''), (string)$j['id'], $pinTop ? 1 : 0, $pinPrice, (string)($pm['qr_code_base64'] ?? ''), (string)$pm['qr_code'], $exp, $access, $payerEmail]);
    return ['id' => (int)db()->lastInsertId(), 'token' => $access, 'qr' => (string)($pm['qr_code_base64'] ?? ''), 'copy' => (string)$pm['qr_code'], 'amount' => $total, 'expires' => $exp];
}

function mp_fetch_order(string $orderId): ?array {
    $token = mp_token();
    if ($token === '' || $orderId === '') return null;
    $ch = curl_init('https://api.mercadopago.com/v1/orders/' . urlencode($orderId));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
    $res = curl_exec($ch); curl_close($ch);
    $j = json_decode((string)$res, true);
    return is_array($j) && isset($j['status']) ? $j : null;
}

// Order paga no Checkout Transparente: status=processed +
// status_detail=accredited. Devolve o valor pago pra conferencia.
function mp_order_paid_amount(array $order): float {
    if (isset($order['total_paid_amount']) && (float)$order['total_paid_amount'] > 0) return (float)$order['total_paid_amount'];
    $p = $order['transactions']['payments'][0] ?? null;
    if (is_array($p) && isset($p['paid_amount'])) return (float)$p['paid_amount'];
    return (float)($order['total_amount'] ?? 0);
}
function mp_order_is_paid(array $order): bool {
    return (string)($order['status'] ?? '') === 'processed' && (string)($order['status_detail'] ?? '') === 'accredited';
}
// Converte a order confirmada pro formato que mp_activate_order ja
// confere (status/valor) e ativa — uma ativacao so, idempotente.
function mp_activate_from_order(array $localOrder, array $mpOrder): string {
    if (!mp_order_is_paid($mpOrder)) return 'not_approved';
    $payTx = $mpOrder['transactions']['payments'][0] ?? [];
    $pay = [
        'status' => 'approved',
        'transaction_amount' => mp_order_paid_amount($mpOrder),
        'id' => (string)($payTx['id'] ?? ($localOrder['mp_payment_id'] ?? '')),
    ];
    return mp_activate_order($localOrder, $pay);
}


function mp_last_error(): string { return (string)($GLOBALS['mp_last_error'] ?? ''); }

function mp_fetch_payment(string $payId): ?array {
    $token = mp_token();
    if ($token === '' || $payId === '') return null;
    $ch = curl_init('https://api.mercadopago.com/v1/payments/' . urlencode($payId));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
    $res = curl_exec($ch); curl_close($ch);
    $j = json_decode((string)$res, true);
    return is_array($j) && isset($j['status']) ? $j : null;
}

// Ativacao compartilhada (webhook + consulta de status da pagina de
// pagamento): confere status, valor, plano e pedido ANTES de ativar.
// Idempotente: pagamento ja ativado nao ativa de novo.
function mp_activate_order(array $order, array $pay): string {
    if (($pay['status'] ?? '') !== 'approved') return 'not_approved';
    if (($order['status'] ?? '') === 'approved') return 'ok';
    if (abs((float)($pay['transaction_amount'] ?? 0) - (float)$order['amount']) > 0.009) return 'amount_mismatch';
    $planSt = db()->prepare("SELECT * FROM plans WHERE id = ?");
    $planSt->execute([(int)$order['plan_id']]);
    $plan = $planSt->fetch(PDO::FETCH_ASSOC);
    if (!$plan) return 'plan_not_found';
    $codeText = strtoupper((string)$order['code_text']);
    $hours = (int)$order['duration_hours'];
    $expires = date('Y-m-d H:i:s', time() + $hours * 3600);
    db()->prepare("UPDATE payments SET status='approved', mp_payment_id=?, paid_at=datetime('now') WHERE id=?")->execute([(string)($pay['id'] ?? $order['mp_payment_id']), (int)$order['id']]);
    $pinTop = !empty($order['pin_top']) ? 1 : 0;
    $exists = db()->prepare("SELECT id, char_file FROM codes WHERE code = ?");
    $exists->execute([$codeText]);
    $rowEx = $exists->fetch(PDO::FETCH_ASSOC);
    if ($rowEx) {
        $cid = (int)$rowEx['id'];
        if ($pinTop) db()->prepare("UPDATE codes SET status='active', expires_at=?, source='paid', plan_id=?, pinned=1, pinned_at=datetime('now') WHERE id=?")->execute([$expires, (int)$order['plan_id'], $cid]);
        else db()->prepare("UPDATE codes SET status='active', expires_at=?, source='paid', plan_id=? WHERE id=?")->execute([$expires, (int)$order['plan_id'], $cid]);
        if (empty($rowEx['char_file'])) assign_new_character($codeText);
    } else {
        db()->prepare("INSERT INTO codes (code, source, plan_id, status, expires_at, char_variant, pinned, pinned_at) VALUES (?, 'paid', ?, 'active', ?, ?, ?, CASE WHEN ? = 1 THEN datetime('now') ELSE NULL END)")->execute([$codeText, (int)$order['plan_id'], $expires, crc32($codeText) % 1000, $pinTop, $pinTop]);
        assign_new_character($codeText);
    }
    return 'ok';
}

// Consulta o status real do pagamento e ativa se ja foi aprovado.
// Usado pela pagina de pagamento (polling) como reforco do webhook.
// Pedido 112: pedidos novos sao Orders API (mp_order_id); pedidos
// antigos da API /v1/payments seguem pelo caminho legado.
function mp_check_payment(array $order): string {
    if (($order['status'] ?? '') === 'approved') return 'approved';
    if (!empty($order['mp_order_id'])) {
        $ord = mp_fetch_order((string)$order['mp_order_id']);
        if ($ord === null) return (string)($order['status'] ?? 'pending');
        if (mp_order_is_paid($ord)) {
            return mp_activate_from_order($order, $ord) === 'ok' ? 'approved' : (string)$order['status'];
        }
        $ost = (string)($ord['status'] ?? '');
        if (in_array($ost, ['canceled', 'cancelled', 'expired', 'refunded'], true)) {
            $local = $ost === 'expired' ? 'cancelled' : $ost;
            db()->prepare("UPDATE payments SET status=? WHERE id=? AND status='pending'")->execute([$local, (int)$order['id']]);
            return $local;
        }
        return 'pending';
    }
    $pay = mp_fetch_payment((string)($order['mp_payment_id'] ?? ''));
    if ($pay === null) return (string)($order['status'] ?? 'pending');
    if (($pay['status'] ?? '') === 'approved') {
        return mp_activate_order($order, $pay) === 'ok' ? 'approved' : (string)$order['status'];
    }
    $st = (string)$pay['status'];
    if (in_array($st, ['rejected', 'cancelled', 'refunded', 'charged_back'], true)) {
        db()->prepare("UPDATE payments SET status=? WHERE id=? AND status='pending'")->execute([$st, (int)$order['id']]);
        return $st;
    }
    return 'pending';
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


// ---------- Sessao persistente do admin (pedido 107) ----------
const ADMIN_REMEMBER_COOKIE = 'mc_admin_remember';
const ADMIN_REMEMBER_DAYS = 30;
function admin_remember_cookie_options(int $expires): array {
    return ['expires' => $expires, 'path' => '/', 'secure' => str_starts_with(site_url(), 'https://'), 'httponly' => true, 'samesite' => 'Lax'];
}
function admin_remember_create(): void {
    $token = bin2hex(random_bytes(32));
    $exp = time() + ADMIN_REMEMBER_DAYS * 86400;
    db()->prepare("INSERT INTO admin_sessions (token_hash, expires_at, last_seen) VALUES (?, ?, ?)")
        ->execute([hash('sha256', $token), date('Y-m-d H:i:s', $exp), date('Y-m-d H:i:s')]);
    db()->prepare("DELETE FROM admin_sessions WHERE expires_at <= ?")->execute([date('Y-m-d H:i:s')]);
    setcookie(ADMIN_REMEMBER_COOKIE, $token, admin_remember_cookie_options($exp));
    $_COOKIE[ADMIN_REMEMBER_COOKIE] = $token;
}
function admin_remember_check(): bool {
    $token = (string)($_COOKIE[ADMIN_REMEMBER_COOKIE] ?? '');
    if ($token === '' || !preg_match('/^[a-f0-9]{64}$/', $token)) return false;
    $st = db()->prepare("SELECT expires_at FROM admin_sessions WHERE token_hash = ?");
    $st->execute([hash('sha256', $token)]);
    $exp = $st->fetchColumn();
    if ($exp === false || strtotime((string)$exp) <= time()) {
        if ($exp !== false) admin_remember_destroy();
        return false;
    }
    db()->prepare("DELETE FROM admin_sessions WHERE token_hash = ?")->execute([hash('sha256', $token)]);
    admin_remember_create();
    return true;
}
function admin_remember_destroy(): void {
    $token = (string)($_COOKIE[ADMIN_REMEMBER_COOKIE] ?? '');
    if ($token !== '') {
        try { db()->prepare("DELETE FROM admin_sessions WHERE token_hash = ?")->execute([hash('sha256', $token)]); } catch (Throwable $e) {}
    }
    setcookie(ADMIN_REMEMBER_COOKIE, '', admin_remember_cookie_options(time() - 3600));
    unset($_COOKIE[ADMIN_REMEMBER_COOKIE]);
}
function admin_remember_revoke_all(): void {
    try { db()->exec("DELETE FROM admin_sessions"); } catch (Throwable $e) {}
    setcookie(ADMIN_REMEMBER_COOKIE, '', admin_remember_cookie_options(time() - 3600));
    unset($_COOKIE[ADMIN_REMEMBER_COOKIE]);
}
