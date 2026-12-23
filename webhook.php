<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
// Webhook do Checkout Transparente (pedidos 110/112): a confirmacao do
// Pix chega aqui e tambem e consultada pela pagina de pagamento; a
// ativacao e a mesma (mp_activate_order / mp_activate_from_order), com
// conferencia de valor/plano/pedido antes de ativar.
//
// Pedido 112 (Orders API): o topico novo e "order" (data.id = ORD...),
// configurado na aplicacao do Mercado Pago apontando pra esta URL —
// a Orders API nao aceita notification_url no corpo da order.
// O topico legado "payment" (pedidos ate o 110, /v1/payments) segue
// aceito pra nao perder confirmacao de Pix antigo ainda pendente.
$token = mp_token();
if ($token === '') { http_response_code(503); exit; }
$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
$type = (string)($data['type'] ?? $data['topic'] ?? ($_GET['type'] ?? $_GET['topic'] ?? ''));
$hookId = $data['data']['id'] ?? ($_GET['id'] ?? ($_GET['data.id'] ?? null));

// ---- Topico "order" (Orders API / Checkout Transparente) ----
if ($type === 'order' || (is_string($hookId) && str_starts_with($hookId, 'ORD'))) {
    if (!$hookId) { http_response_code(400); exit; }
    $ord = mp_fetch_order((string)$hookId);
    if ($ord === null) { http_response_code(200); echo 'order not found'; exit; }
    if (!mp_order_is_paid($ord)) { http_response_code(200); echo 'not accredited'; exit; }
    $st = db()->prepare("SELECT * FROM payments WHERE mp_order_id = ? ORDER BY id DESC LIMIT 1");
    $st->execute([(string)$hookId]);
    $order = $st->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        // Reforco: localiza pelo external_reference CODE-PLANID-PIN.
        $ref = (string)($ord['external_reference'] ?? '');
        $parts = explode('-', $ref);
        if (count($parts) >= 2) {
            $st = db()->prepare("SELECT * FROM payments WHERE code_text = ? AND plan_id = ? AND (status = 'pending' OR status = 'approved') ORDER BY id DESC LIMIT 1");
            $st->execute([strtoupper($parts[0]), (int)$parts[1]]);
            $order = $st->fetch(PDO::FETCH_ASSOC);
        }
    }
    if (!$order) { http_response_code(200); echo 'local order not found'; exit; }
    $r = mp_activate_from_order($order, $ord);
    http_response_code(200); echo $r; exit;
}

// ---- Topico legado "payment" (/v1/payments) ----
$payId = $hookId;
// notificacoes do tipo merchant_order nao trazem pagamento: ignora com 200
if (!$payId && $type !== 'payment') { http_response_code(200); echo 'ignored'; exit; }
if (!$payId) { http_response_code(400); exit; }
$pay = mp_fetch_payment((string)$payId);
if ($pay === null) { http_response_code(200); echo 'payment not found'; exit; }
if (($pay['status'] ?? '') !== 'approved') { http_response_code(200); echo 'not approved'; exit; }
$ref = (string)($pay['external_reference'] ?? '');
$parts = explode('|', $ref);
if (count($parts) < 2) $parts = explode('-', $ref);
$codeText = strtoupper($parts[0] ?? ''); $planId = (int)($parts[1] ?? 0);
$st = db()->prepare("SELECT * FROM payments WHERE code_text = ? AND plan_id = ? AND (status = 'pending' OR status = 'approved') ORDER BY id DESC LIMIT 1");
$st->execute([$codeText, $planId]);
$order = $st->fetch(PDO::FETCH_ASSOC);
if (!$order) { http_response_code(200); echo 'order not found'; exit; }
// confere que o pagamento pertence a este pedido (mesmo id gerado no Pix)
if ((string)($order['mp_payment_id'] ?? '') !== '' && (string)$order['mp_payment_id'] !== (string)$payId) { http_response_code(200); echo 'payment mismatch'; exit; }
$r = mp_activate_order($order, $pay);
http_response_code(200); echo $r;
