<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=UTF-8');
if (($_GET['k'] ?? '') !== 'diag114-7f3k9x') { http_response_code(403); echo json_encode(['ok' => false]); exit; }
require __DIR__ . '/lib.php';
$tok = mp_token();
echo json_encode(['ok' => true, 'token_present' => $tok !== '', 'token_len' => strlen($tok), 'mp_last_error' => setting('mp_last_error', '')]);
@unlink(__FILE__);
