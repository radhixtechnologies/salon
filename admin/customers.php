<?php
$adminTitle = 'Customers, Payments & Refunds';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin', 'branch_manager', 'receptionist']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf() && isset($_POST['refund_payment_id'])) {
    $pid = (int)$_POST['refund_payment_id'];
    $amt = (float)$_POST['refund_amount'];
    $reason = trim($_POST['refund_reason'] ?? 'Customer request');
    db()->prepare("UPDATE payments SET refund_amount = ?, status = 'refunded', refund_reason = ? WHERE id = ?")->execute([$amt, $reason, $pid]);
    flash('success', 'Refund recorded.');
    redirect('admin/customers.php');
}

$customers = db()->query('SELECT * FROM customers ORDER BY id DESC LIMIT 100')->fetchAll();
$payments = db()->query('SELECT p.*, b.booking_code FROM payments p LEFT JOIN bookings b ON p.booking_id = b.id ORDER BY p.id DESC LIMIT 100')->fetchAll();
?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>Customers</h5>
      <div class="table-responsive">
        <table class="table table-sm small">
          <thead><tr><th>Name</th><th>Phone &amp; Email</th><th>Loyalty</th></tr></thead>
          <tbody>
            <?php foreach ($customers as $c): ?>
              <tr>
                <td><strong><?= e($c['name']) ?></strong></td>
                <td><?= e($c['phone']) ?><br><span class="text-muted"><?= e($c['email']) ?></span></td>
                <td><span class="badge bg-warning text-dark"><?= (int)$c['loyalty_points'] ?> pts</span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>Payments &amp; Refunds</h5>
      <div class="table-responsive">
        <table class="table table-sm small align-middle">
          <thead><tr><th>Ref</th><th>Method</th><th>Amount</th><th>Status</th><th>Refund</th></tr></thead>
          <tbody>
            <?php foreach ($payments as $p): ?>
              <tr>
                <td><?= e($p['booking_code'] ?: ('Order #' . $p['order_id'])) ?></td>
                <td><?= e($p['payment_method']) ?></td>
                <td><?= money($p['amount']) ?></td>
                <td><span class="badge bg-dark"><?= e($p['status']) ?></span></td>
                <td>
                  <?php if ($p['status'] === 'captured'): ?>
                    <form method="post" class="d-flex gap-1">
                      <?= csrf_field() ?><input type="hidden" name="refund_payment_id" value="<?= (int)$p['id'] ?>">
                      <input type="number" name="refund_amount" value="<?= (float)$p['amount'] ?>" class="form-control form-control-sm" style="width:80px;">
                      <button class="btn btn-sm btn-outline-danger">Refund</button>
                    </form>
                  <?php else: ?>
                    <span class="text-muted"><?= $p['refund_amount'] > 0 ? money($p['refund_amount']) : '—' ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
