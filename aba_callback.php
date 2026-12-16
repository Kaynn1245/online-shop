<?php
require_once 'includes/functions.php';

$payload = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$tran_id = $payload['tran_id'] ?? '';
$status  = (int)($payload['status'] ?? -1); // 0 = Approved in ABA PayWay

if ($tran_id !== '' && $status === 0) {
    run('UPDATE orders SET payment_status = ? WHERE tran_id = ?', 'ss', ['paid', $tran_id]);
}
http_response_code(200);
echo json_encode(['status' => 'ok']);