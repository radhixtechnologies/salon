<?php
$pageTitle = 'Order Tracking — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$orderNo = strtoupper(trim($_GET['order'] ?? ''));
$order = null;
$items = [];
if ($orderNo !== '') {
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_number = ?');
    $stmt->execute([$orderNo]);
    $order = $stmt->fetch();
    if ($order) {
        $iStmt = db()->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $iStmt->execute([$order['id']]);
        $items = $iStmt->fetchAll();
    }
}
?>

<section class="section-pad">
  <div class="container" style="max-width:700px;">
    <h1 class="font-serif text-center mb-4"><?= e(t('order_tracking')) ?></h1>
    <form method="get" class="d-flex gap-2 mb-4">
      <input type="text" name="order" value="<?= e($orderNo) ?>" class="form-control rounded-pill" placeholder="Enter Order Number (e.g. ORD-...)" required>
      <button type="submit" class="btn btn-luxury px-4">Track</button>
    </form>

    <?php if ($order): ?>
      <div class="luxe-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h4 class="font-serif mb-0"><?= e($order['order_number']) ?></h4>
          <span class="badge bg-dark text-uppercase px-3 py-2"><?= e($order['order_status']) ?></span>
        </div>
        <p class="small text-muted mb-3">Recipient: <?= e($order['customer_name']) ?> &bull; <?= e($order['city']) ?>, <?= e($order['pincode']) ?></p>
        <?php if (!empty($order['tracking_note'])): ?>
          <div class="alert alert-info small"><?= e($order['tracking_note']) ?></div>
        <?php endif; ?>
        <table class="table table-sm">
          <thead><tr><th>Item</th><th>Qty</th><th class="text-end">Total</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr><td><?= e($it['product_name']) ?></td><td><?= (int)$it['quantity'] ?></td><td class="text-end"><?= money($it['total_price']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot><tr><th colspan="2">Total Paid / Due</th><th class="text-end text-rose"><?= money($order['total_amount']) ?></th></tr></tfoot>
        </table>
      </div>
    <?php elseif ($orderNo !== ''): ?>
      <div class="alert alert-warning">Order not found.</div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
