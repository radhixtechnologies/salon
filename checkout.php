<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/razorpay.php';

if (empty($_SESSION['cart'])) {
    redirect('shop.php');
}

$cust = current_customer();
$ids = array_keys($_SESSION['cart']);
$in = implode(',', array_fill(0, count($ids), '?'));
$stmt = db()->prepare("SELECT * FROM products WHERE id IN ($in)");
$stmt->execute($ids);
$products = $stmt->fetchAll();

$subtotal = 0.0;
foreach ($products as $p) {
    $qty = min((int)$p['stock'], (int)$_SESSION['cart'][$p['id']]);
    $subtotal += (float)($p['sale_price'] ?: $p['price']) * $qty;
}
$freeAbove = (float)get_setting('free_shipping_above', '1499');
$shipping = $subtotal >= $freeAbove ? 0.0 : (float)get_setting('shipping_fee', '99');
$taxPercent = (float)get_setting('tax_percent', '18');
$taxAmount = round($subtotal * ($taxPercent / 100), 2);
$total = round($subtotal + $taxAmount + $shipping, 2);

// Razorpay signature verification callback for Shop Order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_order_payment') {
    header('Content-Type: application/json');
    $orderId = (int)($_POST['order_id'] ?? 0);
    $rzpOrderId = trim($_POST['razorpay_order_id'] ?? '');
    $rzpPayId = trim($_POST['razorpay_payment_id'] ?? '');
    $rzpSig = trim($_POST['razorpay_signature'] ?? '');
    if (razorpay_verify_signature($rzpOrderId, $rzpPayId, $rzpSig)) {
        $ord = db()->prepare('SELECT * FROM orders WHERE id = ?');
        $ord->execute([$orderId]);
        if ($oRow = $ord->fetch()) {
            db()->prepare("UPDATE orders SET payment_status = 'paid', razorpay_payment_id = ? WHERE id = ?")->execute([$rzpPayId, $orderId]);
            db()->prepare("INSERT INTO payments (order_id, customer_id, amount, payment_method, razorpay_order_id, razorpay_payment_id, status) VALUES (?, ?, ?, 'razorpay', ?, ?, 'captured')")
                ->execute([$orderId, $oRow['customer_id'], $oRow['total_amount'], $rzpOrderId, $rzpPayId]);
            unset($_SESSION['cart']);
            echo json_encode(['ok' => true, 'redirect' => url('order-tracking.php?order=' . $oRow['order_number'])]);
            exit;
        }
    }
    echo json_encode(['ok' => false, 'message' => 'Payment verification failed']);
    exit;
}

$pendingRzp = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    $email = trim($_POST['customer_email'] ?? '');
    $addr = trim($_POST['shipping_address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pin = trim($_POST['pincode'] ?? '');
    $couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $giftCardCode = strtoupper(trim($_POST['gift_card_code'] ?? ''));
    $method = ($_POST['payment_method'] ?? 'cod') === 'razorpay' ? 'razorpay' : 'cod';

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

    $giftUsed = 0.0;
    if ($giftCardCode !== '') {
        $gcStmt = db()->prepare("SELECT * FROM gift_cards WHERE code = ? AND is_active = 1 AND payment_status = 'paid' AND balance > 0");
        $gcStmt->execute([$giftCardCode]);
        if ($gc = $gcStmt->fetch()) {
            $rem = max(0, $total - $couponDisc);
            $giftUsed = min($rem, (float)$gc['balance']);
            db()->prepare('UPDATE gift_cards SET balance = balance - ? WHERE id = ?')->execute([$giftUsed, $gc['id']]);
        }
    }

    $finalTotal = max(0, round($total - $couponDisc - $giftUsed, 2));

    if ($name && $phone && $addr && $city && $pin) {
        $orderNo = 'ORD-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare("INSERT INTO orders (order_number, customer_id, customer_name, customer_email, customer_phone, shipping_address, city, state, pincode, subtotal, tax_amount, coupon_code, coupon_discount, gift_card_code, gift_card_used, shipping_fee, total_amount, payment_method, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $ins->execute([$orderNo, $cust['id'] ?? null, $name, $email, $phone, $addr, $city, $state, $pin, $subtotal, $taxAmount, $couponCode ?: null, $couponDisc, $giftCardCode ?: null, $giftUsed, $shipping, $finalTotal, $method]);
            $orderId = (int)$pdo->lastInsertId();

            $itemIns = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)');
            $stockUpd = $pdo->prepare('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?');
            foreach ($products as $p) {
                $qty = min((int)$p['stock'], (int)$_SESSION['cart'][$p['id']]);
                $up = (float)($p['sale_price'] ?: $p['price']);
                $itemIns->execute([$orderId, $p['id'], field($p, 'name'), $qty, $up, $up * $qty]);
                $stockUpd->execute([$qty, $p['id']]);
            }
            $pdo->commit();

            if ($method === 'razorpay' && $finalTotal > 0) {
                $rzp = razorpay_create_order($finalTotal, $orderNo);
                db()->prepare('UPDATE orders SET razorpay_order_id = ? WHERE id = ?')->execute([$rzp['id'], $orderId]);
                $pendingRzp = [
                    'order_id' => $orderId,
                    'order_no' => $orderNo,
                    'rzp_order_id' => $rzp['id'],
                    'amount_paise' => $rzp['amount'],
                    'key' => get_setting('razorpay_key_id'),
                    'demo' => !empty($rzp['demo']),
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                ];
            } else {
                unset($_SESSION['cart']);
                flash('success', "Order {$orderNo} placed successfully!");
                redirect('order-tracking.php?order=' . $orderNo);
            }
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('danger', 'Could not place order.');
        }
    }
}

$pageTitle = 'Checkout — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-pad">
  <div class="container" style="max-width:920px;">
    <h1 class="font-serif mb-4"><?= e(t('checkout')) ?></h1>
    <form method="post" class="row g-4">
      <?= csrf_field() ?>
      <div class="col-lg-7">
        <div class="luxe-card p-4">
          <h5 class="font-serif mb-3">Shipping Details</h5>
          <div class="row g-3">
            <div class="col-md-6"><input type="text" name="customer_name" required class="form-control" placeholder="Full Name" value="<?= e($cust['name'] ?? '') ?>"></div>
            <div class="col-md-6"><input type="tel" name="customer_phone" required class="form-control" placeholder="Mobile Number" value="<?= e($cust['phone'] ?? '') ?>"></div>
            <div class="col-12"><input type="email" name="customer_email" class="form-control" placeholder="Email" value="<?= e($cust['email'] ?? '') ?>"></div>
            <div class="col-12"><textarea name="shipping_address" rows="2" required class="form-control" placeholder="Street Address / Apartment"></textarea></div>
            <div class="col-md-4"><input type="text" name="city" required class="form-control" placeholder="City"></div>
            <div class="col-md-4"><input type="text" name="state" required class="form-control" placeholder="State"></div>
            <div class="col-md-4"><input type="text" name="pincode" required class="form-control" placeholder="PIN Code"></div>
          </div>

          <div class="row g-2 mt-3">
            <div class="col-md-6"><input type="text" name="coupon_code" class="form-control text-uppercase" placeholder="Coupon Code (Optional)"></div>
            <div class="col-md-6"><input type="text" name="gift_card_code" class="form-control text-uppercase" placeholder="Gift Card Code (Optional)"></div>
          </div>

          <h5 class="font-serif mt-4 mb-3">Payment Method</h5>
          <div class="d-grid gap-2">
            <label class="p-3 border rounded-3"><input type="radio" name="payment_method" value="razorpay" checked class="me-2"> <?= e(t('pay_online_razorpay')) ?></label>
            <label class="p-3 border rounded-3"><input type="radio" name="payment_method" value="cod" class="me-2"> <?= e(t('cod')) ?></label>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="luxe-card p-4">
          <h5 class="font-serif mb-3">Order Total</h5>
          <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
          <div class="d-flex justify-content-between mb-2"><span>GST (<?= (int)$taxPercent ?>%)</span><strong><?= money($taxAmount) ?></strong></div>
          <div class="d-flex justify-content-between mb-2"><span>Shipping</span><strong><?= $shipping > 0 ? money($shipping) : 'Free' ?></strong></div>
          <hr>
          <div class="d-flex justify-content-between fs-5 fw-bold mb-4"><span>Total</span><span class="text-rose"><?= money($total) ?></span></div>
          <button type="submit" class="btn btn-luxury btn-lg w-100">Place Order</button>
        </div>
      </div>
    </form>
  </div>
</section>

<?php if ($pendingRzp): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function(){
  const verify = async (pid, sig) => {
    const fd = new FormData();
    fd.append('action', 'verify_order_payment');
    fd.append('order_id', <?= (int)$pendingRzp['order_id'] ?>);
    fd.append('razorpay_order_id', <?= json_encode($pendingRzp['rzp_order_id']) ?>);
    fd.append('razorpay_payment_id', pid);
    fd.append('razorpay_signature', sig);
    const r = await fetch('checkout.php', { method: 'POST', body: fd });
    const d = await r.json();
    if (d.ok) window.location.href = d.redirect;
  };
  if (<?= $pendingRzp['demo'] ? 'true' : 'false' ?> || typeof Razorpay === 'undefined') {
    verify('pay_demo_' + Date.now(), 'demo');
  } else {
    new Razorpay({
      key: <?= json_encode($pendingRzp['key']) ?>,
      amount: <?= (int)$pendingRzp['amount_paise'] ?>,
      currency: 'INR',
      name: 'Lumière Luxe Shop',
      description: 'Order ' + <?= json_encode($pendingRzp['order_no']) ?>,
      order_id: <?= json_encode($pendingRzp['rzp_order_id']) ?>,
      prefill: { name: <?= json_encode($pendingRzp['name']) ?>, email: <?= json_encode($pendingRzp['email']) ?>, contact: <?= json_encode($pendingRzp['phone']) ?> },
      handler: (res) => verify(res.razorpay_payment_id, res.razorpay_signature)
    }).open();
  }
})();
</script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
