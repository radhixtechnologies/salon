<?php
/**
 * Razorpay Webhook Endpoint (payment.captured, payment.failed, refund.processed)
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/razorpay.php';

$rawBody = file_get_contents('php://input') ?: '';
$sig = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

if (!razorpay_verify_webhook($rawBody, $sig)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid webhook signature']);
    exit;
}

$event = json_decode($rawBody, true);
$eventType = $event['event'] ?? '';
$payment = $event['payload']['payment']['entity'] ?? [];
$orderId = $payment['order_id'] ?? '';
$paymentId = $payment['id'] ?? '';
$amountInr = isset($payment['amount']) ? ((float)$payment['amount'] / 100) : 0.0;

if ($eventType === 'payment.captured' && $orderId !== '') {
    $bk = db()->prepare('SELECT * FROM bookings WHERE razorpay_order_id = ?');
    $bk->execute([$orderId]);
    if ($row = $bk->fetch()) {
        $payStatus = $amountInr >= (float)$row['total_amount'] ? 'paid' : 'partial';
        db()->prepare("UPDATE bookings SET payment_status = ?, razorpay_payment_id = ?, amount_paid = ?, status = 'confirmed' WHERE id = ?")
            ->execute([$payStatus, $paymentId, $amountInr, $row['id']]);
        db()->prepare("INSERT IGNORE INTO payments (booking_id, customer_id, amount, payment_method, razorpay_order_id, razorpay_payment_id, status) VALUES (?, ?, ?, 'razorpay', ?, ?, 'captured')")
            ->execute([$row['id'], $row['customer_id'], $amountInr, $orderId, $paymentId]);
    }

    $ord = db()->prepare('SELECT * FROM orders WHERE razorpay_order_id = ?');
    $ord->execute([$orderId]);
    if ($oRow = $ord->fetch()) {
        db()->prepare("UPDATE orders SET payment_status = 'paid', razorpay_payment_id = ? WHERE id = ?")->execute([$paymentId, $oRow['id']]);
        db()->prepare("INSERT IGNORE INTO payments (order_id, customer_id, amount, payment_method, razorpay_order_id, razorpay_payment_id, status) VALUES (?, ?, ?, 'razorpay', ?, ?, 'captured')")
            ->execute([$oRow['id'], $oRow['customer_id'], $amountInr, $orderId, $paymentId]);
    }
} elseif ($eventType === 'payment.failed' && $paymentId !== '') {
    db()->prepare("UPDATE payments SET status = 'failed' WHERE razorpay_payment_id = ?")->execute([$paymentId]);
} elseif ($eventType === 'refund.processed' && $paymentId !== '') {
    db()->prepare("UPDATE payments SET status = 'refunded' WHERE razorpay_payment_id = ?")->execute([$paymentId]);
}

http_response_code(200);
echo json_encode(['ok' => true]);
