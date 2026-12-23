<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
// Webhook do Mercado Pago: confere pagamento, valor, plano e pedido ANTES de ativar.
$token = cfg()['mp_access_token'];
if ($token === '') { http_response_code(503); exit; }
$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
$payId = $data['data']['id'] ?? ($_GET['id'] ?? ($_GET['data.id'] ?? null));
if (!$payId) { http_response_code(400); exit; }
$ch = curl_init('https://api.mercadopago.com/v1/payments/' . urlencode((string)$payId));
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
$res = curl_exec($ch); curl_close($ch);
$pay = json_decode((string)$res, true);
if (!isset($pay['status']) || $pay['status'] !== 'approved') { http_response_code(200); echo 'not approved'; exit; }
$prefId = $pay['order']['id'] ?? '';
// localiza o pedido pendente pelo valor + referencia externa
$ref = (string)($pay['external_reference'] ?? '');
$parts = explode('|', $ref);
$codeText = strtoupper($parts[0] ?? ''); $planId = (int)($parts[1] ?? 0);
$st = db()->prepare("SELECT * FROM payments WHERE code_text = ? AND plan_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1");
$st->execute([$codeText, $planId]);
$order = $st->fetch(PDO::FETCH_ASSOC);
if (!$order) { http_response_code(200); echo 'order not found'; exit; }
if (abs((float)$pay['transaction_amount'] - (float)$order['amount']) > 0.009) { http_response_code(200); echo 'amount mismatch'; exit; }
$planSt = db()->prepare("SELECT * FROM plans WHERE id = ?");
$planSt->execute([$planId]);
$plan = $planSt->fetch(PDO::FETCH_ASSOC);
if (!$plan) { http_response_code(200); echo 'plan not found'; exit; }
// duracao gravada no pedido (horas) vale pelo que foi comprado
$hours = (int)$order['duration_hours'];
$expires = date('Y-m-d H:i:s', time() + $hours * 3600);
db()->prepare("UPDATE payments SET status='approved', mp_payment_id=?, paid_at=datetime('now') WHERE id=?")->execute([(string)$payId, (int)$order['id']]);
$pinTop = !empty($order['pin_top']) ? 1 : 0;
$exists = db()->prepare("SELECT id, char_file FROM codes WHERE code = ?");
$exists->execute([$codeText]);
$rowEx = $exists->fetch(PDO::FETCH_ASSOC);
if ($rowEx) {
    $cid = (int)$rowEx['id'];
    if ($pinTop) db()->prepare("UPDATE codes SET status='active', expires_at=?, source='paid', plan_id=?, pinned=1, pinned_at=datetime('now') WHERE id=?")->execute([$expires, $planId, $cid]);
    else db()->prepare("UPDATE codes SET status='active', expires_at=?, source='paid', plan_id=? WHERE id=?")->execute([$expires, $planId, $cid]);
    if (empty($rowEx['char_file'])) assign_new_character($codeText);
} else {
    db()->prepare("INSERT INTO codes (code, source, plan_id, status, expires_at, char_variant, pinned, pinned_at) VALUES (?, 'paid', ?, 'active', ?, ?, ?, CASE WHEN ? = 1 THEN datetime('now') ELSE NULL END)")->execute([$codeText, $planId, $expires, crc32($codeText) % 1000, $pinTop, $pinTop]);
    // Pedido 84 (item 5): cadastro novo confirmado ganha um personagem novo,
    // so dele, gravado em codes.char_file.
    assign_new_character($codeText);
}
http_response_code(200); echo 'ok';
