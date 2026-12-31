<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/razorpay.php';

$cust = current_customer();
$purchasedCard = null;
$pendingRzp = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'verify_mgc_payment') {
    header('Content-Type: application/json');
    $type = $_POST['item_type'] ?? '';
    $itemId = (int)($_POST['item_id'] ?? 0);
    $rzpOrderId = trim($_POST['razorpay_order_id'] ?? '');
    $rzpPayId = trim($_POST['razorpay_payment_id'] ?? '');
    $rzpSig = trim($_POST['razorpay_signature'] ?? '');

    if ($cust && razorpay_verify_signature($rzpOrderId, $rzpPayId, $rzpSig)) {
        if ($type === 'membership') {
            $mem = db()->prepare('SELECT * FROM memberships WHERE id = ?');
            $mem->execute([$itemId]);
            if ($m = $mem->fetch()) {
                $start = date('Y-m-d');
                $end = date('Y-m-d', strtotime('+' . (int)$m['duration_days'] . ' days'));
                db()->prepare("INSERT INTO customer_memberships (customer_id, membership_id, start_date, end_date, amount_paid, razorpay_payment_id, status) VALUES (?, ?, ?, ?, ?, ?, 'active')")
                    ->execute([$cust['id'], $m['id'], $start, $end, $m['price'], $rzpPayId]);
                db()->prepare("INSERT INTO payments (customer_id, amount, payment_method, razorpay_order_id, razorpay_payment_id, status) VALUES (?, ?, 'razorpay', ?, ?, 'captured')")
                    ->execute([$cust['id'], $m['price'], $rzpOrderId, $rzpPayId]);
                echo json_encode(['ok' => true, 'redirect' => url('account.php')]);
                exit;
            }
        } elseif ($type === 'gift_card') {
            db()->prepare("UPDATE gift_cards SET payment_status = 'paid', razorpay_payment_id = ? WHERE id = ?")->execute([$rzpPayId, $itemId]);
            $gc = db()->prepare('SELECT * FROM gift_cards WHERE id = ?');
            $gc->execute([$itemId]);
            if ($gRow = $gc->fetch()) {
                db()->prepare("INSERT INTO payments (customer_id, amount, payment_method, razorpay_order_id, razorpay_payment_id, status) VALUES (?, ?, 'razorpay', ?, ?, 'captured')")
                    ->execute([$cust['id'], $gRow['initial_amount'], $rzpOrderId, $rzpPayId]);
                echo json_encode(['ok' => true, 'redirect' => url('membership-giftcards.php?gc=' . $gRow['code'])]);
                exit;
            }
        }
    }
    echo json_encode(['ok' => false, 'message' => 'Payment verification failed']);
    exit;
}

if (!empty($_GET['gc'])) {
    $gcStmt = db()->prepare("SELECT * FROM gift_cards WHERE code = ? AND payment_status = 'paid'");
    $gcStmt->execute([trim($_GET['gc'])]);
    if ($g = $gcStmt->fetch()) {
        $purchasedCard = ['code' => $g['code'], 'amount' => $g['initial_amount'], 'expires_at' => $g['expires_at']];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    if (!$cust) {
        flash('warning', t('login_required'));
        redirect('login.php?next=membership-giftcards.php');
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'buy_membership') {
        $memId = (int)$_POST['membership_id'];
        $stmt = db()->prepare('SELECT * FROM memberships WHERE id = ? AND is_active = 1');
        $stmt->execute([$memId]);
        if ($mem = $stmt->fetch()) {
            $rzp = razorpay_create_order((float)$mem['price'], 'MEM-' . $cust['id'] . '-' . time());
            $pendingRzp = ['item_type' => 'membership', 'item_id' => $mem['id'], 'rzp_order_id' => $rzp['id'], 'amount_paise' => $rzp['amount'], 'key' => get_setting('razorpay_key_id'), 'demo' => !empty($rzp['demo']), 'title' => field($mem, 'name')];
        }
    } elseif ($action === 'buy_gift_card') {
        $amount = max(500, (float)($_POST['amount'] ?? 2000));
        $recName = trim($_POST['recipient_name'] ?? 'Valued Guest');
        $recEmail = trim($_POST['recipient_email'] ?? '');
        $msg = trim($_POST['message'] ?? '');
        $code = 'LUM-' . strtoupper(bin2hex(random_bytes(3))) . '-' . date('y');
        $exp = date('Y-m-d', strtotime('+1 year'));

        db()->prepare("INSERT INTO gift_cards (code, purchaser_customer_id, recipient_name, recipient_email, message, initial_amount, balance, expires_at, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')")
            ->execute([$code, $cust['id'], $recName, $recEmail, $msg, $amount, $amount, $exp]);
        $gcId = (int)db()->lastInsertId();
        $rzp = razorpay_create_order($amount, $code);
        $pendingRzp = ['item_type' => 'gift_card', 'item_id' => $gcId, 'rzp_order_id' => $rzp['id'], 'amount_paise' => $rzp['amount'], 'key' => get_setting('razorpay_key_id'), 'demo' => !empty($rzp['demo']), 'title' => 'Gift Card ' . $code];
    }
}

$pageTitle = 'Membership & Gift Cards — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';
$memberships = db()->query('SELECT * FROM memberships WHERE is_active = 1')->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Privileges &amp; Gifting</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_membership')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <?php if ($purchasedCard): ?>
      <div class="alert alert-success rounded-4 p-4 mb-5 text-center shadow-sm">
        <h4 class="font-serif">Gift Card Purchased!</h4>
        <p class="mb-1">Share this unique code with your recipient:</p>
        <div class="fs-3 fw-bold text-rose my-2"><?= e($purchasedCard['code']) ?></div>
        <small>Balance: <?= money($purchasedCard['amount']) ?> &bull; Valid till <?= e($purchasedCard['expires_at']) ?></small>
      </div>
    <?php endif; ?>

    <h2 class="font-serif text-center mb-4">VIP Membership Plans</h2>
    <div class="row g-4 justify-content-center mb-5">
      <?php foreach ($memberships as $mem): ?>
        <div class="col-md-5">
          <div class="luxe-card p-4 p-lg-5 d-flex flex-column">
            <span class="badge bg-sand text-dark align-self-start text-uppercase mb-2"><?= e($mem['duration_type']) ?></span>
            <h3 class="font-serif"><?= e(field($mem, 'name')) ?></h3>
            <div class="fs-2 fw-bold text-rose my-2"><?= money($mem['price']) ?></div>
            <ul class="list-unstyled small d-grid gap-2 my-3 flex-grow-1">
              <?php foreach (array_filter(explode('|', field($mem, 'benefits'))) as $b): ?>
                <li><i class="bi bi-stars text-gold me-2"></i><?= e(trim($b)) ?></li>
              <?php endforeach; ?>
            </ul>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="buy_membership">
              <input type="hidden" name="membership_id" value="<?= (int)$mem['id'] ?>">
              <button type="submit" class="btn btn-luxury w-100">Join Membership (Razorpay)</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="luxe-card p-4 p-lg-5 bg-sand mx-auto" style="max-width:720px;">
      <h2 class="font-serif text-center mb-3">Purchase a Luxury Gift Card</h2>
      <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="buy_gift_card">
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Amount (₹)</label>
          <select name="amount" class="form-select">
            <option value="2000">₹2,000</option>
            <option value="5000" selected>₹5,000</option>
            <option value="10000">₹10,000</option>
            <option value="25000">₹25,000</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Recipient Name</label>
          <input type="text" name="recipient_name" required class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Recipient Email</label>
          <input type="email" name="recipient_email" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Personal Message</label>
          <input type="text" name="message" class="form-control" placeholder="Enjoy a day of pampering!">
        </div>
        <div class="col-12 mt-3">
          <button type="submit" class="btn btn-luxury btn-lg w-100">Buy Gift Card Online</button>
        </div>
      </form>
    </div>
  </div>
</section>

<?php if ($pendingRzp): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function(){
  const verify = async (pid, sig) => {
    const fd = new FormData();
    fd.append('action', 'verify_mgc_payment');
    fd.append('item_type', <?= json_encode($pendingRzp['item_type']) ?>);
    fd.append('item_id', <?= (int)$pendingRzp['item_id'] ?>);
    fd.append('razorpay_order_id', <?= json_encode($pendingRzp['rzp_order_id']) ?>);
    fd.append('razorpay_payment_id', pid);
    fd.append('razorpay_signature', sig);
    const r = await fetch('membership-giftcards.php', { method: 'POST', body: fd });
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
      name: 'Lumière Luxe Salon',
      description: <?= json_encode($pendingRzp['title']) ?>,
      order_id: <?= json_encode($pendingRzp['rzp_order_id']) ?>,
      handler: (res) => verify(res.razorpay_payment_id, res.razorpay_signature)
    }).open();
  }
})();
</script>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
