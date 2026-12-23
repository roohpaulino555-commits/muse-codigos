<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
// Webhook (pedido 110, checkout Pix proprio): a confirmacao do Pix chega
// aqui e tambem e consultada pela pagina de pagamento; a ativacao e a
// mesma (mp_activate_order), com conferencia de valor/plano/pedido.
$token = mp_token();
if ($token === '') { http_response_code(503); exit; }
$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
$payId = $data['data']['id'] ?? ($_GET['id'] ?? ($_GET['data.id'] ?? null));
// notificacoes do tipo merchant_order nao trazem pagamento: ignora com 200
if (!$payId && (($data['type'] ?? $_GET['type'] ?? '') !== 'payment')) { http_response_code(200); echo 'ignored'; exit; }
if (!$payId) { http_response_code(400); exit; }
$pay = mp_fetch_payment((string)$payId);
if ($pay === null) { http_response_code(200); echo 'payment not found'; exit; }
if (($pay['status'] ?? '') !== 'approved') { http_response_code(200); echo 'not approved'; exit; }
$ref = (string)($pay['external_reference'] ?? '');
$parts = explode('|', $ref);
$codeText = strtoupper($parts[0] ?? ''); $planId = (int)($parts[1] ?? 0);
$st = db()->prepare("SELECT * FROM payments WHERE code_text = ? AND plan_id = ? AND (status = 'pending' OR status = 'approved') ORDER BY id DESC LIMIT 1");
$st->execute([$codeText, $planId]);
$order = $st->fetch(PDO::FETCH_ASSOC);
if (!$order) { http_response_code(200); echo 'order not found'; exit; }
// confere que o pagamento pertence a este pedido (mesmo id gerado no Pix)
if ((string)($order['mp_payment_id'] ?? '') !== '' && (string)$order['mp_payment_id'] !== (string)$payId) { http_response_code(200); echo 'payment mismatch'; exit; }
$r = mp_activate_order($order, $pay);
http_response_code(200); echo $r;
