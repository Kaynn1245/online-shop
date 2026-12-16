<?php
require_once 'includes/functions.php';
require_once 'includes/aba_config.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['paid' => false, 'error' => 'Unauthorized']);
    exit;
}

$order_id = (int)($_GET['order_id'] ?? 0);
$order = fetch_one('SELECT * FROM orders WHERE id = ? AND user_id = ?', 'ii', [$order_id, $_SESSION['user_id']]);

if (!$order || empty($order['tran_id'])) {
    http_response_code(404);
    echo json_encode(['paid' => false, 'error' => 'Order not found']);
    exit;
}

// If already marked paid (e.g., via callback or an earlier poll), redirect immediately
if (($order['payment_status'] ?? '') === 'paid') {
    echo json_encode([
        'paid'         => true,
        'redirect_url' => url('order_success.php?id=' . $order_id),
    ]);
    exit;
}

$checkUrl = str_contains(ABA_PAYWAY_API_URL, 'sandbox')
    ? 'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/check-transaction-2'
    : 'https://checkout.payway.com.kh/api/payment-gateway/v1/payments/check-transaction-2';

$req_time    = gmdate('YmdHis');
$merchant_id = trim(ABA_PAYWAY_MERCHANT_ID);
$tran_id     = trim((string)$order['tran_id']);
$hash        = aba_get_hash($req_time . $merchant_id . $tran_id);

$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);

$ch = curl_init($checkUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode([
        'req_time'    => $req_time,
        'merchant_id' => $merchant_id,
        'tran_id'     => $tran_id,
        'hash'        => $hash,
    ]),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_SSL_VERIFYPEER => !$isLocal,
    CURLOPT_SSL_VERIFYHOST => $isLocal ? 0 : 2,
]);
$raw = curl_exec($ch);
curl_close($ch);

$res = $raw ? json_decode($raw, true) : [];

// Check common ABA check-transaction response shapes for paid/approved status
$statusCode   = (string)($res['status']['code'] ?? '');
$paymentStatus = strtoupper((string)($res['payment_status'] ?? ($res['data']['payment_status'] ?? '')));
$apv          = $res['apv'] ?? ($res['data']['apv'] ?? '');

$isPaid = in_array($paymentStatus, ['APPROVED', 'PAID', 'SUCCESS'], true)
    || ($statusCode === '00' && $apv !== '');

if ($isPaid) {
    run('UPDATE orders SET payment_status = ? WHERE id = ? AND user_id = ?', 'sii', ['paid', $order_id, $_SESSION['user_id']]);
    echo json_encode([
        'paid'         => true,
        'redirect_url' => url('order_success.php?id=' . $order_id),
    ]);
    exit;
}

echo json_encode([
    'paid'           => false,
    'payment_status' => $paymentStatus ?: 'PENDING',
]);