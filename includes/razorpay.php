<?php
/**
 * Razorpay Core PHP Integration (Orders API + Signature & Webhook Verification)
 */

function razorpay_is_configured(): bool
{
    $key = get_setting('razorpay_key_id');
    $sec = get_setting('razorpay_key_secret');
    return !empty($key) && !empty($sec) && !str_contains($key, 'YourKeyHere');
}

function razorpay_create_order(float $amountInr, string $receipt, array $notes = []): array
{
    $keyId = get_setting('razorpay_key_id');
    $keySecret = get_setting('razorpay_key_secret');
    $amountPaise = (int)round($amountInr * 100);

    if (!razorpay_is_configured()) {
        return [
            'id' => 'order_demo_' . bin2hex(random_bytes(6)),
            'amount' => $amountPaise,
            'currency' => 'INR',
            'demo' => true,
        ];
    }

    $payload = json_encode([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => $receipt,
        'notes' => $notes,
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_USERPWD => $keyId . ':' . $keySecret,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode((string)$response, true) ?: [];
    if ($httpCode >= 200 && $httpCode < 300 && !empty($data['id'])) {
        return $data;
    }
    throw new RuntimeException('Razorpay order creation failed: ' . ($data['error']['description'] ?? 'Unknown error'));
}

function razorpay_verify_signature(string $orderId, string $paymentId, string $signature): bool
{
    if (str_starts_with($orderId, 'order_demo_')) {
        return true;
    }
    $keySecret = get_setting('razorpay_key_secret');
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
    return hash_equals($expected, $signature);
}

function razorpay_verify_webhook(string $rawPayload, string $headerSignature): bool
{
    $secret = get_setting('razorpay_webhook_secret');
    if (empty($secret) || empty($headerSignature)) {
        return false;
    }
    $expected = hash_hmac('sha256', $rawPayload, $secret);
    return hash_equals($expected, $headerSignature);
}
