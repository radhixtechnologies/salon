<?php
$adminTitle = 'Dashboard & Analytics';
require_once __DIR__ . '/includes/layout.php';

$whereScope = '1=1';
$scopeParams = [];
if ($role === 'branch_manager' && !empty($admin['branch_id'])) {
    $whereScope = 'b.branch_id = ?';
    $scopeParams[] = (int)$admin['branch_id'];
} elseif ($role === 'stylist' && !empty($admin['stylist_id'])) {
    $whereScope = 'b.stylist_id = ?';
    $scopeParams[] = (int)$admin['stylist_id'];
}

$stmtToday = db()->prepare("SELECT COUNT(*) FROM bookings b WHERE $whereScope AND b.booking_date = CURDATE()");
$stmtToday->execute($scopeParams);
$todayBookings = (int)$stmtToday->fetchColumn();

$stmtRev = db()->prepare("SELECT COALESCE(SUM(b.amount_paid),0) FROM bookings b WHERE $whereScope AND b.status != 'cancelled'");
$stmtRev->execute($scopeParams);
$bookingRev = (float)$stmtRev->fetchColumn();
$orderRev = ($role === 'stylist') ? 0.0 : (float)db()->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE order_status != 'cancelled'")->fetchColumn();
$totalRevenue = $bookingRev + $orderRev;

$newEnquiries = (int)db()->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn()
              + (int)db()->query("SELECT COUNT(*) FROM bridal_enquiries WHERE status = 'new'")->fetchColumn();

$lowStock = db()->query("SELECT name_en, stock, low_stock_threshold FROM products WHERE stock <= low_stock_threshold AND is_active = 1")->fetchAll();

// Popular Services (from booking_services or fallback to popular flag)
$popServices = db()->query("SELECT s.name_en, COUNT(bs.id) AS cnt FROM services s LEFT JOIN booking_services bs ON bs.service_id = s.id WHERE s.is_active = 1 GROUP BY s.id ORDER BY cnt DESC, s.is_popular DESC LIMIT 5")->fetchAll();

// Upcoming Appointments
$upStmt = db()->prepare("SELECT b.*, br.name_en AS branch_name, st.name AS stylist_name FROM bookings b JOIN branches br ON b.branch_id = br.id LEFT JOIN stylists st ON b.stylist_id = st.id WHERE $whereScope AND b.booking_date >= CURDATE() AND b.status IN ('pending','confirmed') ORDER BY b.booking_date ASC, b.start_time ASC LIMIT 8");
$upStmt->execute($scopeParams);
$upcoming = $upStmt->fetchAll();

// 7-day chart data
$chartLabels = [];
$chartCounts = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('d M', strtotime($d));
    $cStmt = db()->prepare("SELECT COUNT(*) FROM bookings b WHERE $whereScope AND b.booking_date = ?");
    $cStmt->execute(array_merge($scopeParams, [$d]));
    $chartCounts[] = (int)$cStmt->fetchColumn();
}
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="card border-0 rounded-4 shadow-sm p-3"><small class="text-muted">Today's Bookings</small><h2 class="mb-0"><?= $todayBookings ?></h2></div></div>
  <div class="col-6 col-xl-3"><div class="card border-0 rounded-4 shadow-sm p-3"><small class="text-muted">Total Revenue</small><h2 class="mb-0 text-success"><?= money($totalRevenue) ?></h2></div></div>
  <div class="col-6 col-xl-3"><div class="card border-0 rounded-4 shadow-sm p-3"><small class="text-muted">New Enquiries</small><h2 class="mb-0 text-primary"><?= $newEnquiries ?></h2></div></div>
  <div class="col-6 col-xl-3"><div class="card border-0 rounded-4 shadow-sm p-3"><small class="text-muted">Low Stock Alerts</small><h2 class="mb-0 text-danger"><?= count($lowStock) ?></h2></div></div>
</div>

<?php if ($lowStock && $role !== 'stylist'): ?>
  <div class="alert alert-warning rounded-4 mb-4">
    <strong><i class="bi bi-exclamation-triangle me-1"></i> Low Stock Alert:</strong>
    <?php foreach ($lowStock as $ls): ?>
      <span class="badge bg-danger ms-2"><?= e($ls['name_en']) ?> (<?= (int)$ls['stock'] ?> left)</span>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="card border-0 rounded-4 shadow-sm p-4 h-100">
      <h6 class="fw-bold mb-3">7-Day Appointment Trend</h6>
      <canvas id="bookingsTrendChart" height="110"></canvas>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card border-0 rounded-4 shadow-sm p-4 h-100">
      <h6 class="fw-bold mb-3">Popular Services</h6>
      <ul class="list-group list-group-flush small">
        <?php foreach ($popServices as $ps): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <span><?= e($ps['name_en']) ?></span>
            <span class="badge bg-dark rounded-pill"><?= (int)$ps['cnt'] ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<div class="card border-0 rounded-4 shadow-sm p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Upcoming Appointments</h5>
    <a href="<?= e(url('admin/bookings.php')) ?>" class="btn btn-sm btn-outline-dark rounded-pill">View All / Calendar</a>
  </div>
  <?php if (empty($upcoming)): ?>
    <p class="text-muted small mb-0">No upcoming appointments scheduled yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead><tr><th>Code</th><th>Guest</th><th>Branch</th><th>Stylist</th><th>Date &amp; Time</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($upcoming as $b): ?>
            <tr>
              <td class="fw-bold"><?= e($b['booking_code']) ?></td>
              <td><?= e($b['customer_name']) ?> <small class="text-muted">(<?= e($b['customer_phone']) ?>)</small></td>
              <td><?= e($b['branch_name']) ?></td>
              <td><?= e($b['stylist_name'] ?: 'Any') ?></td>
              <td><?= e($b['booking_date']) ?> @ <?= e(substr($b['start_time'], 0, 5)) ?></td>
              <td><?= money($b['total_amount']) ?></td>
              <td><span class="badge bg-dark text-uppercase"><?= e($b['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
new Chart(document.getElementById('bookingsTrendChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($chartLabels) ?>,
    datasets: [{
      label: 'Bookings',
      data: <?= json_encode($chartCounts) ?>,
      borderColor: '#B76E79',
      backgroundColor: 'rgba(197, 155, 109, 0.2)',
      fill: true,
      tension: 0.35
    }]
  },
  options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
</script>

  </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
