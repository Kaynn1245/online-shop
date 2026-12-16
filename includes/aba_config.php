<?php
// Sandbox URL (change to https://checkout.payway.com.kh/api/payment-gateway/v1/payments/purchase for live)
define('ABA_PAYWAY_API_URL', 'https://checkout-sandbox.payway.com.kh/api/payment-gateway/v1/payments/purchase');
define('ABA_PAYWAY_MERCHANT_ID', 'ec482044');
define('ABA_PAYWAY_API_KEY', 'CB40C402A55CEF421014A5712AF30F8E40BEE062');

function aba_get_hash(string $str): string {
    return base64_encode(hash_hmac('sha512', $str, ABA_PAYWAY_API_KEY, true));
}