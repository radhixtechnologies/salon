<?php
require_once __DIR__ . '/../config/app.php';
$admin = require_admin();
$role = $admin['role'];

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="bookings-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Code', 'Guest', 'Phone', 'Branch', 'Stylist', 'Date', 'Start', 'Duration', 'Total', 'Paid', 'Status']);
    $rows = db()->query("SELECT b.booking_code, b.customer_name, b.customer_phone, br.name_en, st.name, b.booking_date, b.start_time, b.total_duration, b.total_amount, b.amount_paid, b.status FROM bookings b JOIN branches br ON b.branch_id=br.id LEFT JOIN stylists st ON b.stylist_id=st.id ORDER BY b.booking_date DESC")->fetchAll();
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

$adminTitle = 'Bookings & Calendar';
require_once __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'update_status') {
        $bid = (int)$_POST['booking_id'];
        $status = $_POST['status'] ?? '';
        if ($bid && in_array($status, ['pending', 'confirmed', 'completed', 'cancelled', 'no-show'], true)) {
            db()->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$status, $bid]);
            if (in_array($status, ['cancelled', 'no-show'], true)) {
                db()->prepare('DELETE FROM booking_slot_locks WHERE booking_id = ?')->execute([$bid]);
            } elseif ($status === 'completed') {
                $b = db()->query("SELECT * FROM bookings WHERE id = $bid")->fetch();
                if ($b && !empty($b['customer_id']) && (float)$b['amount_paid'] <= 0) {
                    $earnRate = (int)get_setting('loyalty_earn_per_100', '5');
                    $pts = (int)floor(((float)$b['total_amount'] / 100) * $earnRate);
                    db()->prepare("UPDATE bookings SET amount_paid = total_amount, payment_status = 'paid' WHERE id = ?")->execute([$bid]);
                    if ($pts > 0) {
                        db()->prepare('UPDATE customers SET loyalty_points = loyalty_points + ? WHERE id = ?')->execute([$pts, $b['customer_id']]);
                        db()->prepare("INSERT INTO loyalty_transactions (customer_id, points, type, reference_type, reference_id, description) VALUES (?, ?, 'earned', 'booking', ?, ?)")
                            ->execute([$b['customer_id'], $pts, $bid, "Completed booking {$b['booking_code']}"]);
                    }
                }
            }
            flash('success', 'Booking status updated.');
        }
    } elseif ($act === 'reschedule') {
        $bid = (int)$_POST['booking_id'];
        $newDate = $_POST['new_date'];
        $newTime = $_POST['new_time'];
        $bk = db()->query("SELECT * FROM bookings WHERE id = $bid")->fetch();
        if ($bk && $newDate && $newTime) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $startTs = strtotime($newDate . ' ' . $newTime);
                $endTs = $startTs + ((int)$bk['total_duration'] * 60);
                $pdo->prepare('DELETE FROM booking_slot_locks WHERE booking_id = ?')->execute([$bid]);
                $pdo->prepare('UPDATE bookings SET booking_date = ?, start_time = ?, end_time = ? WHERE id = ?')
                    ->execute([$newDate, date('H:i:s', $startTs), date('H:i:s', $endTs), $bid]);
                if (!empty($bk['stylist_id'])) {
                    $interval = max(15, (int)get_setting('slot_interval_minutes', '30')) * 60;
                    $lockIns = $pdo->prepare('INSERT INTO booking_slot_locks (booking_id, stylist_id, booking_date, slot_time) VALUES (?, ?, ?, ?)');
                    for ($t = $startTs; $t < $endTs; $t += $interval) {
                        $lockIns->execute([$bid, $bk['stylist_id'], $newDate, date('H:i:s', $t)]);
                    }
                }
                $pdo->commit();
                flash('success', 'Booking rescheduled.');
            } catch (PDOException $e) {
                $pdo->rollBack();
                flash('danger', 'Target slot is already occupied!');
            }
        }
    } elseif ($act === 'manual_booking') {
        $branchId = (int)$_POST['branch_id'];
        $serviceId = (int)$_POST['service_id'];
        $stylistId = (int)$_POST['stylist_id'];
        $date = $_POST['booking_date'];
        $time = $_POST['start_time'];
        $srv = db()->query("SELECT * FROM services WHERE id = $serviceId")->fetch();
        if ($srv && $stylistId) {
            $dur = (int)$srv['duration_minutes'];
            $price = (float)($srv['discount_price'] ?: $srv['price']);
            $startTs = strtotime($date . ' ' . $time);
            $endTs = $startTs + ($dur * 60);
            $code = 'LUM-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare("INSERT INTO bookings (booking_code, branch_id, stylist_id, booking_date, start_time, end_time, total_duration, customer_name, customer_phone, subtotal, total_amount, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pay_at_salon', 'confirmed')")
                    ->execute([$code, $branchId, $stylistId, $date, date('H:i:s', $startTs), date('H:i:s', $endTs), $dur, trim($_POST['customer_name']), trim($_POST['customer_phone']), $price, $price]);
                $bid = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO booking_services (booking_id, service_id, service_name, duration_minutes, price) VALUES (?, ?, ?, ?, ?)')->execute([$bid, $srv['id'], $srv['name_en'], $dur, $price]);
                $interval = max(15, (int)get_setting('slot_interval_minutes', '30')) * 60;
                $lockIns = $pdo->prepare('INSERT INTO booking_slot_locks (booking_id, stylist_id, booking_date, slot_time) VALUES (?, ?, ?, ?)');
                for ($t = $startTs; $t < $endTs; $t += $interval) $lockIns->execute([$bid, $stylistId, $date, date('H:i:s', $t)]);
                $pdo->commit();
                flash('success', "Manual booking $code created!");
            } catch (PDOException $e) {
                $pdo->rollBack();
                flash('danger', 'Slot already booked for this stylist.');
            }
        }
    }
    redirect('admin/bookings.php?view=' . ($_GET['view'] ?? 'list'));
}

$view = $_GET['view'] ?? 'list';
$filterStatus = $_GET['status'] ?? '';
$where = '1=1';
$params = [];
if ($role === 'branch_manager' && !empty($admin['branch_id'])) { $where .= ' AND b.branch_id = ?'; $params[] = $admin['branch_id']; }
if ($role === 'stylist' && !empty($admin['stylist_id'])) { $where .= ' AND b.stylist_id = ?'; $params[] = $admin['stylist_id']; }
if ($filterStatus !== '') { $where .= ' AND b.status = ?'; $params[] = $filterStatus; }

$stmt = db()->prepare("SELECT b.*, br.name_en AS branch_name, st.name AS stylist_name FROM bookings b JOIN branches br ON b.branch_id = br.id LEFT JOIN stylists st ON b.stylist_id = st.id WHERE $where ORDER BY b.booking_date DESC, b.start_time DESC LIMIT 120");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$branches = db()->query('SELECT id, name_en FROM branches WHERE is_active = 1')->fetchAll();
$services = db()->query('SELECT id, name_en, price FROM services WHERE is_active = 1')->fetchAll();
$stylists = db()->query('SELECT id, name FROM stylists WHERE is_active = 1')->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div class="d-flex flex-wrap gap-1">
    <a href="?view=list" class="btn btn-sm <?= $view==='list'?'btn-dark':'btn-outline-dark' ?>">List View</a>
    <a href="?view=calendar" class="btn btn-sm <?= $view==='calendar'?'btn-dark':'btn-outline-dark' ?>"><i class="bi bi-calendar3 me-1"></i> Calendar View</a>
    <a href="?export=csv" class="btn btn-sm btn-outline-success"><i class="bi bi-download me-1"></i> Export CSV</a>
  </div>
  <?php if ($role !== 'stylist'): ?>
    <button class="btn btn-sm btn-dark rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#manualBookingModal">+ Manual Booking</button>
  <?php endif; ?>
</div>

<?php if ($view === 'calendar'):
  $month = $_GET['month'] ?? date('Y-m');
  $firstDay = strtotime($month . '-01');
  $daysInMonth = (int)date('t', $firstDay);
  $startPad = (int)date('w', $firstDay);
  $byDate = [];
  foreach ($bookings as $bk) $byDate[$bk['booking_date']][] = $bk;
?>
  <div class="card border-0 rounded-4 shadow-sm p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h5 class="mb-0"><?= date('F Y', $firstDay) ?></h5>
      <div class="d-flex gap-2">
        <a href="?view=calendar&month=<?= date('Y-m', strtotime('-1 month', $firstDay)) ?>" class="btn btn-sm btn-outline-dark">&larr; Prev</a>
        <a href="?view=calendar&month=<?= date('Y-m', strtotime('+1 month', $firstDay)) ?>" class="btn btn-sm btn-outline-dark">Next &rarr;</a>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered small" style="table-layout:fixed;">
        <thead class="table-light text-center"><tr><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr></thead>
        <tbody>
          <tr>
          <?php
          for ($i = 0; $i < $startPad; $i++) echo '<td class="bg-light"></td>';
          for ($d = 1; $d <= $daysInMonth; $d++):
            $dateStr = $month . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
            if (($d + $startPad - 1) % 7 === 0 && $d > 1) echo '</tr><tr>';
          ?>
            <td style="height:105px;vertical-align:top;">
              <strong class="d-block mb-1"><?= $d ?></strong>
              <?php foreach ($byDate[$dateStr] ?? [] as $ev): ?>
                <div class="badge bg-dark text-wrap d-block text-start mb-1" style="font-size:0.7rem;">
                  <?= e(substr($ev['start_time'],0,5)) ?> <?= e($ev['customer_name']) ?> (<?= e($ev['status']) ?>)
                </div>
              <?php endforeach; ?>
            </td>
          <?php endfor; ?>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
<?php else: ?>
  <div class="mb-3 d-flex flex-wrap gap-1">
    <a href="bookings.php" class="btn btn-sm <?= $filterStatus===''?'btn-dark':'btn-outline-dark' ?>">All</a>
    <?php foreach (['pending','confirmed','completed','cancelled','no-show'] as $st): ?>
      <a href="?status=<?= $st ?>" class="btn btn-sm <?= $filterStatus===$st?'btn-dark':'btn-outline-dark' ?> text-capitalize"><?= $st ?></a>
    <?php endforeach; ?>
  </div>
  <div class="card border-0 rounded-4 shadow-sm p-4">
    <div class="table-responsive">
      <table class="table table-sm align-middle small">
        <thead><tr><th>Code</th><th>Guest</th><th>Branch &amp; Stylist</th><th>Date &amp; Time</th><th>Amount</th><th>Status</th><th>Reschedule / Update</th></tr></thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td class="fw-bold"><?= e($b['booking_code']) ?></td>
              <td><?= e($b['customer_name']) ?><br><span class="text-muted"><?= e($b['customer_phone']) ?></span></td>
              <td><?= e($b['branch_name']) ?><br><span class="text-muted"><?= e($b['stylist_name'] ?: 'Any') ?></span></td>
              <td><?= e($b['booking_date']) ?><br><?= e(substr($b['start_time'], 0, 5)) ?> (<?= (int)$b['total_duration'] ?>m)</td>
              <td><?= money($b['total_amount']) ?><br><span class="text-success">Paid: <?= money($b['amount_paid']) ?></span></td>
              <td><span class="badge bg-secondary text-uppercase"><?= e($b['status']) ?></span></td>
              <td>
                <form method="post" class="d-flex gap-1 mb-1">
                  <?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                  <select name="status" class="form-select form-select-sm" style="width:115px;">
                    <?php foreach (['pending','confirmed','completed','cancelled','no-show'] as $st): ?>
                      <option value="<?= $st ?>" <?= $b['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-dark">Save</button>
                </form>
                <form method="post" class="d-flex gap-1">
                  <?= csrf_field() ?><input type="hidden" name="action" value="reschedule"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                  <input type="date" name="new_date" value="<?= e($b['booking_date']) ?>" class="form-control form-control-sm" style="width:120px;">
                  <input type="time" name="new_time" value="<?= e(substr($b['start_time'],0,5)) ?>" class="form-control form-control-sm" style="width:90px;">
                  <button class="btn btn-sm btn-outline-dark">Move</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="modal fade" id="manualBookingModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content rounded-4">
      <?= csrf_field() ?><input type="hidden" name="action" value="manual_booking">
      <div class="modal-header"><h5 class="modal-title">Create Manual Booking</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body row g-2">
        <div class="col-12"><label class="small">Branch</label><select name="branch_id" class="form-select form-select-sm"><?php foreach ($branches as $br): ?><option value="<?= (int)$br['id'] ?>"><?= e($br['name_en']) ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><label class="small">Service</label><select name="service_id" class="form-select form-select-sm"><?php foreach ($services as $sr): ?><option value="<?= (int)$sr['id'] ?>"><?= e($sr['name_en']) ?> (<?= money($sr['price']) ?>)</option><?php endforeach; ?></select></div>
        <div class="col-12"><label class="small">Stylist</label><select name="stylist_id" class="form-select form-select-sm"><?php foreach ($stylists as $st): ?><option value="<?= (int)$st['id'] ?>"><?= e($st['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><label class="small">Date</label><input type="date" name="booking_date" value="<?= date('Y-m-d') ?>" required class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Time</label><input type="time" name="start_time" value="11:00" required class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Guest Name</label><input type="text" name="customer_name" required class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Guest Phone</label><input type="tel" name="customer_phone" required class="form-control form-control-sm"></div>
      </div>
      <div class="modal-footer"><button class="btn btn-dark rounded-pill px-4">Save Booking</button></div>
    </form>
  </div>
</div>

  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
