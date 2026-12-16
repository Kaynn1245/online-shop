<?php
require_once 'includes/functions.php';
require_once 'includes/aba_config.php';

if (!is_logged_in()) {
    redirect(url('login.php'));
}

$order_id = (int)($_GET['order_id'] ?? 0);
$order = fetch_one('SELECT * FROM orders WHERE id = ? AND user_id = ?', 'ii', [$order_id, $_SESSION['user_id']]);

if (!$order || $order['payment_method'] !== 'aba') {
    redirect(url('cart.php'));
}

if (($order['payment_status'] ?? '') === 'paid') {
    redirect(url('order_success.php?id=' . $order_id));
}

$qrApiUrl = str_contains(ABA_PAYWAY_API_URL, 'sandbox')
    ? 'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/generate-qr'
    : 'https://checkout.payway.com.kh/api/payment-gateway/v1/payments/generate-qr';

$nameParts  = preg_split('/\s+/', trim((string)$order['customer_name']), 2);
$first_name = $nameParts[0] ?? 'Customer';
$last_name  = $nameParts[1] ?? '';

$req_time          = gmdate('YmdHis');
$merchant_id       = trim(ABA_PAYWAY_MERCHANT_ID);
$tran_id           = trim((string)$order['tran_id']);
$amount            = number_format((float)$order['total'], 2, '.', '');
$items             = '';
$email             = trim((string)$order['email']);
$phone             = preg_replace('/\s+/', '', (string)$order['phone']);
$purchase_type     = 'purchase';
$payment_option    = 'abapay_khqr';
$callback_url      = base64_encode(url('aba_callback.php'));
$return_deeplink   = '';
$currency          = 'USD'; // Change to 'KHR' if using Riel
$custom_fields     = '';
$return_params     = '';
$payout            = '';
$lifetime          = 15;
$qr_image_template = 'template3_color';

$hash_string = $req_time
    . $merchant_id
    . $tran_id
    . $amount
    . $items
    . $first_name
    . $last_name
    . $email
    . $phone
    . $purchase_type
    . $payment_option
    . $callback_url
    . $return_deeplink
    . $currency
    . $custom_fields
    . $return_params
    . $payout
    . $lifetime
    . $qr_image_template;

$hash = aba_get_hash($hash_string);

$payload = array_filter([
    'req_time'          => $req_time,
    'merchant_id'       => $merchant_id,
    'tran_id'           => $tran_id,
    'amount'            => $amount,
    'items'             => $items !== '' ? $items : null,
    'first_name'        => $first_name !== '' ? $first_name : null,
    'last_name'         => $last_name !== '' ? $last_name : null,
    'email'             => $email !== '' ? $email : null,
    'phone'             => $phone !== '' ? $phone : null,
    'purchase_type'     => $purchase_type,
    'payment_option'    => $payment_option,
    'callback_url'      => $callback_url,
    'return_deeplink'   => $return_deeplink !== '' ? $return_deeplink : null,
    'currency'          => $currency,
    'custom_fields'     => $custom_fields !== '' ? $custom_fields : null,
    'return_params'     => $return_params !== '' ? $return_params : null,
    'payout'            => $payout !== '' ? $payout : null,
    'lifetime'          => $lifetime,
    'qr_image_template' => $qr_image_template,
    'hash'              => $hash,
], static fn($v) => $v !== null);

$isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);

$ch = curl_init($qrApiUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_SSL_VERIFYPEER => !$isLocal,
    CURLOPT_SSL_VERIFYHOST => $isLocal ? 0 : 2,
]);
$responseJson = curl_exec($ch);
$curlError    = curl_error($ch);
curl_close($ch);

$data     = $responseJson ? json_decode($responseJson, true) : null;
$qrImage  = $data['qrImage'] ?? '';
$deeplink = $data['abapay_deeplink'] ?? '';
$code     = (string)($data['status']['code'] ?? '');
$apiMsg   = $data['status']['message'] ?? ($curlError ?: 'Unable to connect to ABA PayWay.');

$page_title = 'Scan ABA KHQR';
require 'includes/header.php';
?>
<div class="container" style="max-width:540px; margin:12px auto 24px; text-align:center;">
    <?php if (($code === '00' || $code === '0') && $qrImage !== ''): ?>
        <div class="form-card" style="padding:18px 24px;">
            <h3 style="margin:0 0 4px;">Scan KHQR with ABA Mobile</h3>
            <p class="muted" style="margin:0 0 6px;">Order #<?= (int)$order_id ?> &middot; Ref: <?= e($tran_id) ?></p>
            <p style="margin:0 0 8px;"><strong>Total: <?= money($order['total']) ?></strong></p>
            <img src="<?= e($qrImage) ?>" alt="ABA KHQR Code" style="width:320px; max-width:100%; height:auto; display:block; margin:8px auto 12px; border-radius:10px;">
            <?php if ($deeplink !== ''): ?>
                <a class="btn btn-primary btn-block" href="<?= e($deeplink) ?>">Open in ABA Mobile</a>
            <?php endif; ?>
            <p id="pay-status-text" class="muted" style="margin-top:10px; margin-bottom:0;">Waiting for payment confirmation...</p>
        </div>
        <script>
        (function () {
            const statusUrl = <?= json_encode(url('aba_check_status.php?order_id=' . $order_id)) ?>;
            const statusEl  = document.getElementById('pay-status-text');
            let attempts = 0;
            const maxAttempts = 300; // ~15 minutes at 3s intervals

            const timer = setInterval(async () => {
                attempts++;
                if (attempts > maxAttempts) {
                    clearInterval(timer);
                    if (statusEl) statusEl.textContent = 'QR session timed out. Please refresh or return to checkout.';
                    return;
                }
                try {
                    const res = await fetch(statusUrl, { cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.paid && data.redirect_url) {
                        clearInterval(timer);
                        if (statusEl) statusEl.textContent = 'Payment confirmed! Redirecting...';
                        window.location.href = data.redirect_url;
                    }
                } catch (_) {
                    // Ignore transient network hiccups and retry on next tick
                }
            }, 3000);
        })();
        </script>
    <?php else: ?>
        <div class="alert alert-error"><?= e($apiMsg) ?></div>
        <?php if ($isLocal): ?>
            <pre style="text-align:left; font-size:12px; background:#f5f5f5; padding:12px; overflow:auto;">Hash string: <?= e($hash_string) ?></pre>
        <?php endif; ?>
        <a class="btn btn-ghost" href="<?= url('checkout.php') ?>">Back to Checkout</a>
    <?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>