<?php
/**
 * Booking Validation, Transactional Slot Locks, Pricing & Razorpay Order API
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/razorpay.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json');
$action = $_POST['action'] ?? '';

if ($action === 'validate_offer') {
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $type = $_POST['type'] ?? 'coupon';
    $subtotal = (float)($_POST['subtotal'] ?? 0);
    $today = date('Y-m-d');

    if ($type === 'coupon') {
        $stmt = db()->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (valid_from IS NULL OR valid_from <= ?) AND (valid_to IS NULL OR valid_to >= ?)");
        $stmt->execute([$code, $today, $today]);
        $c = $stmt->fetch();
        if (!$c) {
            echo json_encode(['ok' => false, 'message' => 'Invalid or expired coupon code.']);
            exit;
        }
        if ($c['usage_limit'] !== null && (int)$c['used_count'] >= (int)$c['usage_limit']) {
            echo json_encode(['ok' => false, 'message' => 'Coupon usage limit reached.']);
            exit;
        }
        if ($subtotal < (float)$c['min_amount']) {
            echo json_encode(['ok' => false, 'message' => 'Minimum order amount is ₹' . number_format((float)$c['min_amount'], 0)]);
            exit;
        }
        $disc = $c['discount_type'] === 'percent' ? ($subtotal * (float)$c['discount_value'] / 100) : (float)$c['discount_value'];
        if (!empty($c['max_discount'])) {
            $disc = min($disc, (float)$c['max_discount']);
        }
        echo json_encode(['ok' => true, 'discount' => round($disc, 2), 'message' => 'Coupon applied: -₹' . number_format($disc, 0)]);
        exit;
    }

    if ($type === 'gift_card') {
        $stmt = db()->prepare("SELECT * FROM gift_cards WHERE code = ? AND is_active = 1 AND payment_status = 'paid' AND balance > 0 AND (expires_at IS NULL OR expires_at >= ?)");
        $stmt->execute([$code, $today]);
        $gc = $stmt->fetch();
        if (!$gc) {
            echo json_encode(['ok' => false, 'message' => 'Invalid or empty gift card.']);
            exit;
        }
        echo json_encode(['ok' => true, 'balance' => (float)$gc['balance'], 'message' => 'Gift card valid! Available balance: ₹' . number_format((float)$gc['balance'], 0)]);
        exit;
    }
}

if ($action === 'create_booking') {
    if (!verify_csrf()) {
        echo json_encode(['ok' => false, 'message' => 'Security token expired. Please refresh.']);
        exit;
    }

    $branchId = (int)($_POST['branch_id'] ?? 0);
    $serviceIds = array_values(array_filter(array_map('intval', (array)($_POST['service_ids'] ?? []))));
    $stylistId = (int)($_POST['stylist_id'] ?? 0);
    $date = trim($_POST['booking_date'] ?? '');
    $startTime = trim($_POST['start_time'] ?? '');
    $custName = trim($_POST['customer_name'] ?? '');
    $custPhone = trim($_POST['customer_phone'] ?? '');
    $custEmail = trim($_POST['customer_email'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $paymentMethod = ($_POST['payment_method'] ?? 'pay_at_salon') === 'razorpay' ? 'razorpay' : 'pay_at_salon';
    $couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $giftCardCode = strtoupper(trim($_POST['gift_card_code'] ?? ''));
    $useLoyalty = !empty($_POST['use_loyalty']);

    if (!$branchId || empty($serviceIds) || !$date || !$startTime || $custName === '' || $custPhone === '') {
        echo json_encode(['ok' => false, 'message' => 'Please complete all required booking fields.']);
        exit;
    }

    $in = implode(',', array_fill(0, count($serviceIds), '?'));
    $sStmt = db()->prepare("SELECT * FROM services WHERE id IN ($in) AND is_active = 1");
    $sStmt->execute($serviceIds);
    $services = $sStmt->fetchAll();
    if (empty($services)) {
        echo json_encode(['ok' => false, 'message' => 'Selected services not found.']);
        exit;
    }

    $subtotal = 0.0;
    $totalDuration = 0;
    $advanceRequired = 0.0;
    $globalAdvType = get_setting('global_advance_type', 'percent');
    $globalAdvVal = (float)get_setting('global_advance_value', '25');

    foreach ($services as $srv) {
        $price = (float)($srv['discount_price'] ?: $srv['price']);
        $subtotal += $price;
        $totalDuration += (int)$srv['duration_minutes'];
        if ($srv['advance_type'] === 'fixed') {
            $advanceRequired += (float)$srv['advance_value'];
        } elseif ($srv['advance_type'] === 'percent') {
            $advanceRequired += ($price * (float)$srv['advance_value'] / 100);
        } else {
            $advanceRequired += ($globalAdvType === 'fixed' ? $globalAdvVal : ($price * $globalAdvVal / 100));
        }
    }

    $startTs = strtotime($date . ' ' . $startTime);
    $endTs = $startTs + ($totalDuration * 60);
    $endTime = date('H:i:s', $endTs);
    $startTimeFull = date('H:i:s', $startTs);

    // Resolve "any available" stylist if 0
    if ($stylistId <= 0) {
        $stList = db()->prepare('SELECT id FROM stylists WHERE branch_id = ? AND is_active = 1');
        $stList->execute([$branchId]);
        foreach ($stList->fetchAll() as $cand) {
            $chk = db()->prepare("SELECT id FROM bookings WHERE branch_id = ? AND booking_date = ? AND stylist_id = ? AND status NOT IN ('cancelled','no-show') AND start_time < ? AND end_time > ?");
            $chk->execute([$branchId, $date, $cand['id'], $endTime, $startTimeFull]);
            if (!$chk->fetch()) {
                $stylistId = (int)$cand['id'];
                break;
            }
        }
    }

    if ($stylistId <= 0) {
        echo json_encode(['ok' => false, 'message' => 'No stylist available for this time slot.']);
        exit;
    }

    $cust = current_customer();
    $customerId = $cust['id'] ?? null;

    // Membership discount
    $membershipDisc = 0.0;
    if ($customerId) {
        $mStmt = db()->prepare("SELECT m.discount_percent FROM customer_memberships cm JOIN memberships m ON cm.membership_id = m.id WHERE cm.customer_id = ? AND cm.status = 'active' AND cm.end_date >= CURDATE() ORDER BY m.discount_percent DESC LIMIT 1");
        $mStmt->execute([$customerId]);
        if ($mRow = $mStmt->fetch()) {
            $membershipDisc = round($subtotal * (float)$mRow['discount_percent'] / 100, 2);
        }
    }

    // Coupon discount
    $couponDisc = 0.0;
    if ($couponCode !== '') {
        $cStmt = db()->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1");
        $cStmt->execute([$couponCode]);
        if ($c = $cStmt->fetch()) {
            if ($subtotal >= (float)$c['min_amount']) {
                $couponDisc = $c['discount_type'] === 'percent' ? ($subtotal * (float)$c['discount_value'] / 100) : (float)$c['discount_value'];
                if (!empty($c['max_discount'])) $couponDisc = min($couponDisc, (float)$c['max_discount']);
                $couponDisc = round($couponDisc, 2);
                db()->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?')->execute([$c['id']]);
            }
        }
    }

    // Loyalty redemption
    $loyaltyUsed = 0;
    $loyaltyDisc = 0.0;
    if ($cust && $useLoyalty && (int)$cust['loyalty_points'] > 0) {
        $ptVal = (float)get_setting('loyalty_point_value_inr', '1');
        $maxDisc = max(0, $subtotal - $membershipDisc - $couponDisc);
        $possibleDisc = (int)$cust['loyalty_points'] * $ptVal;
        $loyaltyDisc = min($maxDisc, $possibleDisc);
        $loyaltyUsed = (int)floor($loyaltyDisc / $ptVal);
        $loyaltyDisc = $loyaltyUsed * $ptVal;
    }

    // Gift card redemption
    $giftCardUsed = 0.0;
    if ($giftCardCode !== '') {
        $gcStmt = db()->prepare("SELECT * FROM gift_cards WHERE code = ? AND is_active = 1 AND payment_status = 'paid' AND balance > 0");
        $gcStmt->execute([$giftCardCode]);
        if ($gc = $gcStmt->fetch()) {
            $rem = max(0, $subtotal - $membershipDisc - $couponDisc - $loyaltyDisc);
            $giftCardUsed = min($rem, (float)$gc['balance']);
            db()->prepare('UPDATE gift_cards SET balance = balance - ? WHERE id = ?')->execute([$giftCardUsed, $gc['id']]);
        }
    }

    $afterDisc = max(0, $subtotal - $membershipDisc - $couponDisc - $loyaltyDisc - $giftCardUsed);
    $taxPercent = (float)get_setting('tax_percent', '18');
    $taxAmount = round($afterDisc * ($taxPercent / 100), 2);
    $totalAmount = round($afterDisc + $taxAmount, 2);
    $advanceRequired = min($totalAmount, round($advanceRequired, 2));
    $bookingCode = 'LUM-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $status = $paymentMethod === 'pay_at_salon' ? 'confirmed' : 'pending';
        $ins = $pdo->prepare("INSERT INTO bookings (booking_code, customer_id, branch_id, stylist_id, booking_date, start_time, end_time, total_duration, customer_name, customer_email, customer_phone, notes, subtotal, tax_amount, coupon_code, coupon_discount, gift_card_code, gift_card_used, loyalty_points_used, loyalty_discount, membership_discount, total_amount, advance_required, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([
            $bookingCode, $customerId, $branchId, $stylistId, $date, $startTimeFull, $endTime, $totalDuration,
            $custName, $custEmail, $custPhone, $notes, $subtotal, $taxAmount, $couponCode ?: null, $couponDisc,
            $giftCardCode ?: null, $giftCardUsed, $loyaltyUsed, $loyaltyDisc, $membershipDisc,
            $totalAmount, $advanceRequired, $paymentMethod, $status
        ]);
        $bookingId = (int)$pdo->lastInsertId();

        // Insert normalized booking_services
        $itemIns = $pdo->prepare('INSERT INTO booking_services (booking_id, service_id, service_name, duration_minutes, price) VALUES (?, ?, ?, ?, ?)');
        foreach ($services as $srv) {
            $itemIns->execute([$bookingId, $srv['id'], field($srv, 'name'), $srv['duration_minutes'], $srv['discount_price'] ?: $srv['price']]);
        }

        // Insert unique slot locks (prevents race-condition double booking)
        $interval = max(15, (int)get_setting('slot_interval_minutes', '30')) * 60;
        $lockIns = $pdo->prepare('INSERT INTO booking_slot_locks (booking_id, stylist_id, booking_date, slot_time) VALUES (?, ?, ?, ?)');
        for ($t = $startTs; $t < $endTs; $t += $interval) {
            $lockIns->execute([$bookingId, $stylistId, $date, date('H:i:s', $t)]);
        }

        if ($customerId && $loyaltyUsed > 0) {
            $pdo->prepare('UPDATE customers SET loyalty_points = loyalty_points - ? WHERE id = ?')->execute([$loyaltyUsed, $customerId]);
            $pdo->prepare("INSERT INTO loyalty_transactions (customer_id, points, type, reference_type, reference_id, description) VALUES (?, ?, 'redeemed', 'booking', ?, ?)")
                ->execute([$customerId, -$loyaltyUsed, $bookingId, "Redeemed on booking $bookingCode"]);
        }

        $pdo->commit();

        if ($paymentMethod === 'razorpay' && $advanceRequired > 0) {
            $rzpOrder = razorpay_create_order($advanceRequired, $bookingCode);
            $pdo->prepare('UPDATE bookings SET razorpay_order_id = ? WHERE id = ?')->execute([$rzpOrder['id'], $bookingId]);
            echo json_encode([
                'ok' => true,
                'requires_payment' => true,
                'booking_id' => $bookingId,
                'booking_code' => $bookingCode,
                'razorpay_order_id' => $rzpOrder['id'],
                'razorpay_key' => get_setting('razorpay_key_id'),
                'amount_paise' => $rzpOrder['amount'],
                'demo' => !empty($rzpOrder['demo']),
            ]);
            exit;
        }

        $bkRow = $pdo->prepare('SELECT * FROM bookings WHERE id = ?');
        $bkRow->execute([$bookingId]);
        notify_booking_confirmed($bkRow->fetch());

        echo json_encode([
            'ok' => true,
            'requires_payment' => false,
            'redirect' => url('booking-confirmation.php?code=' . $bookingCode),
        ]);
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ((int)$e->getCode() === 23000) {
            echo json_encode(['ok' => false, 'message' => 'This stylist slot was just reserved by another guest. Please select another time.']);
        } else {
            echo json_encode(['ok' => false, 'message' => 'Could not save booking.']);
        }
    }
    exit;
}

if ($action === 'verify_razorpay') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $orderId = trim($_POST['razorpay_order_id'] ?? '');
    $paymentId = trim($_POST['razorpay_payment_id'] ?? ('pay_demo_' . bin2hex(random_bytes(4))));
    $signature = trim($_POST['razorpay_signature'] ?? '');

    if (razorpay_verify_signature($orderId, $paymentId, $signature)) {
        $stmt = db()->prepare('SELECT * FROM bookings WHERE id = ?');
        $stmt->execute([$bookingId]);
        $bk = $stmt->fetch();
        if ($bk) {
            $paid = (float)$bk['advance_required'];
            $payStatus = $paid >= (float)$bk['total_amount'] ? 'paid' : 'partial';
            db()->prepare("UPDATE bookings SET payment_status = ?, razorpay_payment_id = ?, amount_paid = ?, status = 'confirmed' WHERE id = ?")
                ->execute([$payStatus, $paymentId, $paid, $bookingId]);

            db()->prepare("INSERT INTO payments (booking_id, customer_id, amount, payment_method, razorpay_order_id, razorpay_payment_id, status) VALUES (?, ?, ?, 'razorpay', ?, ?, 'captured')")
                ->execute([$bookingId, $bk['customer_id'], $paid, $orderId, $paymentId]);

            if (!empty($bk['customer_id'])) {
                $earnRate = (int)get_setting('loyalty_earn_per_100', '5');
                $pts = (int)floor(($paid / 100) * $earnRate);
                if ($pts > 0) {
                    db()->prepare('UPDATE customers SET loyalty_points = loyalty_points + ? WHERE id = ?')->execute([$pts, $bk['customer_id']]);
                    db()->prepare("INSERT INTO loyalty_transactions (customer_id, points, type, reference_type, reference_id, description) VALUES (?, ?, 'earned', 'booking', ?, ?)")
                        ->execute([$bk['customer_id'], $pts, $bookingId, "Earned on booking {$bk['booking_code']}"]);
                }
            }
            notify_booking_confirmed($bk);
            echo json_encode(['ok' => true, 'redirect' => url('booking-confirmation.php?code=' . $bk['booking_code'])]);
            exit;
        }
    }
    echo json_encode(['ok' => false, 'message' => 'Payment verification failed']);
    exit;
}

echo json_encode(['ok' => false, 'message' => 'Unknown action']);
