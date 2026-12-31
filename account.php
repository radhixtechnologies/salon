<?php
require_once __DIR__ . '/config/app.php';
$cust = require_customer();
$cancelWindowHours = (int)get_setting('cancellation_window_hours', '6');

// Handle customer actions (cancel, reschedule, profile update, add address)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'cancel_booking') {
        $bid = (int)$_POST['booking_id'];
        $stmt = db()->prepare("SELECT * FROM bookings WHERE id = ? AND customer_id = ? AND status IN ('pending','confirmed')");
        $stmt->execute([$bid, $cust['id']]);
        if ($bk = $stmt->fetch()) {
            $apptTs = strtotime($bk['booking_date'] . ' ' . $bk['start_time']);
            if (($apptTs - time()) >= ($cancelWindowHours * 3600)) {
                db()->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$bid]);
                db()->prepare('DELETE FROM booking_slot_locks WHERE booking_id = ?')->execute([$bid]);
                flash('success', "Booking {$bk['booking_code']} cancelled.");
            } else {
                flash('danger', "Cancellations must be made at least {$cancelWindowHours} hours prior.");
            }
        }
        redirect('account.php');
    } elseif ($act === 'reschedule_booking') {
        $bid = (int)$_POST['booking_id'];
        $newDate = $_POST['new_date'] ?? '';
        $newTime = $_POST['new_time'] ?? '';
        $stmt = db()->prepare("SELECT * FROM bookings WHERE id = ? AND customer_id = ? AND status IN ('pending','confirmed')");
        $stmt->execute([$bid, $cust['id']]);
        if (($bk = $stmt->fetch()) && $newDate && $newTime) {
            $apptTs = strtotime($bk['booking_date'] . ' ' . $bk['start_time']);
            if (($apptTs - time()) < ($cancelWindowHours * 3600)) {
                flash('danger', "Reschedules must be made at least {$cancelWindowHours} hours prior.");
                redirect('account.php');
            }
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
                flash('success', 'Booking rescheduled!');
            } catch (PDOException $e) {
                $pdo->rollBack();
                flash('danger', 'That time slot is already booked. Please choose another.');
            }
        }
        redirect('account.php');
    } elseif ($act === 'update_profile') {
        db()->prepare('UPDATE customers SET name = ?, email = ?, dob = ? WHERE id = ?')
            ->execute([trim($_POST['name']), trim($_POST['email']) ?: null, $_POST['dob'] ?: null, $cust['id']]);
        flash('success', 'Profile updated.');
        redirect('account.php');
    } elseif ($act === 'add_address') {
        db()->prepare('INSERT INTO customer_addresses (customer_id, label, recipient_name, phone, address_line, city, state, pincode) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$cust['id'], trim($_POST['label']), trim($_POST['recipient_name']), trim($_POST['phone']), trim($_POST['address_line']), trim($_POST['city']), trim($_POST['state']), trim($_POST['pincode'])]);
        flash('success', 'Address saved.');
        redirect('account.php');
    }
}

$bookings = db()->prepare('SELECT b.*, br.name_en AS branch_name FROM bookings b JOIN branches br ON b.branch_id = br.id WHERE b.customer_id = ? ORDER BY b.booking_date DESC, b.start_time DESC');
$bookings->execute([$cust['id']]);
$bookings = $bookings->fetchAll();

$orders = db()->prepare('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC');
$orders->execute([$cust['id']]);
$orders = $orders->fetchAll();

$loyaltyLogs = db()->prepare('SELECT * FROM loyalty_transactions WHERE customer_id = ? ORDER BY id DESC LIMIT 20');
$loyaltyLogs->execute([$cust['id']]);
$loyaltyLogs = $loyaltyLogs->fetchAll();

$memberships = db()->prepare("SELECT cm.*, m.name_en FROM customer_memberships cm JOIN memberships m ON cm.membership_id = m.id WHERE cm.customer_id = ? ORDER BY cm.id DESC");
$memberships->execute([$cust['id']]);
$memberships = $memberships->fetchAll();

$giftCards = db()->prepare('SELECT * FROM gift_cards WHERE purchaser_customer_id = ? OR recipient_email = ? ORDER BY id DESC');
$giftCards->execute([$cust['id'], $cust['email']]);
$giftCards = $giftCards->fetchAll();

$addresses = db()->prepare('SELECT * FROM customer_addresses WHERE customer_id = ?');
$addresses->execute([$cust['id']]);
$addresses = $addresses->fetchAll();

$wishlist = db()->prepare("SELECT p.*, (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img FROM wishlists w JOIN products p ON w.product_id = p.id WHERE w.customer_id = ?");
$wishlist->execute([$cust['id']]);
$wishlist = $wishlist->fetchAll();

$pageTitle = 'My Account — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';
?>

<section class="py-4 bg-sand">
  <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <h1 class="font-serif mb-0">Welcome, <?= e($cust['name']) ?></h1>
      <small class="text-muted"><?= e($cust['phone']) ?> <?= $cust['email'] ? '&bull; ' . e($cust['email']) : '' ?></small>
    </div>
    <div class="d-flex align-items-center gap-3">
      <div class="bg-white px-3 py-2 rounded-pill shadow-sm small">
        <i class="bi bi-stars text-gold"></i> <strong><?= (int)$cust['loyalty_points'] ?></strong> <?= e(t('loyalty_points')) ?>
      </div>
      <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline-dark btn-sm rounded-pill"><?= e(t('logout')) ?></a>
    </div>
  </div>
</section>

<section class="section-pad py-5">
  <div class="container">
    <ul class="nav nav-pills mb-4 gap-2" role="tablist">
      <li class="nav-item"><button class="nav-link active rounded-pill" data-bs-toggle="pill" data-bs-target="#accBookings"><?= e(t('my_bookings')) ?></button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#accOrders"><?= e(t('my_orders')) ?></button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#accLoyalty"><?= e(t('loyalty_points')) ?></button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#accWallet"><?= e(t('wallet_gift_cards')) ?></button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#accWishlist"><?= e(t('wishlist')) ?></button></li>
      <li class="nav-item"><button class="nav-link rounded-pill" data-bs-toggle="pill" data-bs-target="#accProfile">Profile &amp; <?= e(t('saved_addresses')) ?></button></li>
    </ul>

    <div class="tab-content">
      <!-- BOOKINGS -->
      <div class="tab-pane fade show active" id="accBookings">
        <div class="luxe-card p-4">
          <?php if (empty($bookings)): ?>
            <p class="text-muted mb-0">No bookings yet. <a href="<?= e(url('book.php')) ?>">Book your first ritual!</a></p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table align-middle small">
                <thead><tr><th>Code</th><th>Branch</th><th>Date &amp; Time</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($bookings as $bk):
                    $canModify = in_array($bk['status'], ['pending', 'confirmed'], true) && (strtotime($bk['booking_date'] . ' ' . $bk['start_time']) - time()) >= ($cancelWindowHours * 3600);
                  ?>
                    <tr>
                      <td><a href="<?= e(url('booking-confirmation.php?code=' . $bk['booking_code'])) ?>" class="fw-bold text-rose"><?= e($bk['booking_code']) ?></a></td>
                      <td><?= e($bk['branch_name']) ?></td>
                      <td><?= e($bk['booking_date']) ?> @ <?= e(substr($bk['start_time'], 0, 5)) ?></td>
                      <td><?= money($bk['total_amount']) ?></td>
                      <td><span class="badge bg-dark text-uppercase"><?= e($bk['status']) ?></span></td>
                      <td>
                        <?php if ($canModify): ?>
                          <button type="button" class="btn btn-sm btn-outline-dark rounded-pill me-1" data-bs-toggle="collapse" data-bs-target="#resched<?= (int)$bk['id'] ?>"><?= e(t('reschedule')) ?></button>
                          <form method="post" class="d-inline" onsubmit="return confirm('Cancel this booking?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="cancel_booking">
                            <input type="hidden" name="booking_id" value="<?= (int)$bk['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger rounded-pill"><?= e(t('cancel_booking')) ?></button>
                          </form>
                          <div class="collapse mt-2" id="resched<?= (int)$bk['id'] ?>">
                            <form method="post" class="d-flex flex-wrap gap-1 align-items-center">
                              <?= csrf_field() ?>
                              <input type="hidden" name="action" value="reschedule_booking">
                              <input type="hidden" name="booking_id" value="<?= (int)$bk['id'] ?>">
                              <input type="date" name="new_date" min="<?= date('Y-m-d') ?>" value="<?= e($bk['booking_date']) ?>" required class="form-control form-control-sm" style="width:135px;">
                              <input type="time" name="new_time" value="<?= e(substr($bk['start_time'], 0, 5)) ?>" required class="form-control form-control-sm" style="width:105px;">
                              <button class="btn btn-sm btn-dark rounded-pill">Save</button>
                            </form>
                          </div>
                        <?php else: ?>
                          <span class="text-muted">—</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- ORDERS -->
      <div class="tab-pane fade" id="accOrders">
        <div class="luxe-card p-4">
          <?php if (empty($orders)): ?>
            <p class="text-muted mb-0">No shop orders yet.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table small">
                <thead><tr><th>Order #</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                  <?php foreach ($orders as $ord): ?>
                    <tr>
                      <td class="fw-bold"><?= e($ord['order_number']) ?></td>
                      <td><?= e(substr($ord['created_at'], 0, 10)) ?></td>
                      <td><?= money($ord['total_amount']) ?></td>
                      <td><span class="badge bg-dark text-uppercase"><?= e($ord['order_status']) ?></span></td>
                      <td><a href="<?= e(url('order-tracking.php?order=' . $ord['order_number'])) ?>" class="btn btn-sm btn-outline-dark rounded-pill">Track</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- LOYALTY -->
      <div class="tab-pane fade" id="accLoyalty">
        <div class="luxe-card p-4">
          <h5>Current Balance: <span class="text-rose"><?= (int)$cust['loyalty_points'] ?> Points</span></h5>
          <div class="table-responsive">
            <table class="table table-sm small mt-3">
              <thead><tr><th>Date</th><th>Type</th><th>Points</th><th>Description</th></tr></thead>
              <tbody>
                <?php foreach ($loyaltyLogs as $lg): ?>
                  <tr><td><?= e(substr($lg['created_at'], 0, 10)) ?></td><td><?= e($lg['type']) ?></td><td class="fw-bold"><?= (int)$lg['points'] ?></td><td><?= e($lg['description']) ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- WALLET / GIFT CARDS / MEMBERSHIPS -->
      <div class="tab-pane fade" id="accWallet">
        <div class="row g-4">
          <div class="col-md-6">
            <div class="luxe-card p-4">
              <h5 class="font-serif">Active Memberships</h5>
              <?php foreach ($memberships as $m): ?>
                <div class="border rounded-3 p-3 mb-2 small">
                  <strong><?= e($m['name_en']) ?></strong> &bull; Valid till <?= e($m['end_date']) ?>
                  <span class="badge bg-success ms-2"><?= e($m['status']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="col-md-6">
            <div class="luxe-card p-4">
              <h5 class="font-serif">Your Gift Cards</h5>
              <?php foreach ($giftCards as $gc): ?>
                <div class="border rounded-3 p-3 mb-2 small">
                  <strong class="text-rose"><?= e($gc['code']) ?></strong> &bull; Balance: <?= money($gc['balance']) ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- WISHLIST -->
      <div class="tab-pane fade" id="accWishlist">
        <div class="row g-3">
          <?php foreach ($wishlist as $wp): ?>
            <div class="col-md-3">
              <div class="luxe-card p-3">
                <img src="<?= e(media_url($wp['img'])) ?>" loading="lazy" class="w-100 rounded-3 mb-2" style="height:160px;object-fit:cover;" alt="<?= e(img_alt($wp)) ?>">
                <h6 class="font-serif"><?= e(field($wp, 'name')) ?></h6>
                <button onclick="addToCart(<?= (int)$wp['id'] ?>)" class="btn btn-luxury btn-sm w-100"><?= e(t('add_to_cart')) ?></button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- PROFILE & ADDRESSES -->
      <div class="tab-pane fade" id="accProfile">
        <div class="row g-4">
          <div class="col-md-6">
            <form method="post" class="luxe-card p-4">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update_profile">
              <h5 class="font-serif mb-3">Update Profile</h5>
              <div class="mb-2"><label class="small">Name</label><input type="text" name="name" value="<?= e($cust['name']) ?>" class="form-control"></div>
              <div class="mb-2"><label class="small">Email</label><input type="email" name="email" value="<?= e($cust['email']) ?>" class="form-control"></div>
              <div class="mb-3"><label class="small">Date of Birth</label><input type="date" name="dob" value="<?= e($cust['dob']) ?>" class="form-control"></div>
              <button type="submit" class="btn btn-luxury btn-sm">Save Profile</button>
            </form>
          </div>
          <div class="col-md-6">
            <div class="luxe-card p-4">
              <h5 class="font-serif mb-3"><?= e(t('saved_addresses')) ?></h5>
              <?php foreach ($addresses as $ad): ?>
                <div class="border rounded-3 p-2 mb-2 small">
                  <strong><?= e($ad['label']) ?>:</strong> <?= e($ad['address_line']) ?>, <?= e($ad['city']) ?> - <?= e($ad['pincode']) ?>
                </div>
              <?php endforeach; ?>
              <form method="post" class="mt-3 row g-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_address">
                <div class="col-4"><input type="text" name="label" placeholder="Home/Work" required class="form-control form-control-sm"></div>
                <div class="col-4"><input type="text" name="recipient_name" placeholder="Name" required class="form-control form-control-sm"></div>
                <div class="col-4"><input type="text" name="phone" placeholder="Phone" required class="form-control form-control-sm"></div>
                <div class="col-12"><input type="text" name="address_line" placeholder="Address" required class="form-control form-control-sm"></div>
                <div class="col-4"><input type="text" name="city" placeholder="City" required class="form-control form-control-sm"></div>
                <div class="col-4"><input type="text" name="state" placeholder="State" required class="form-control form-control-sm"></div>
                <div class="col-4"><input type="text" name="pincode" placeholder="PIN" required class="form-control form-control-sm"></div>
                <div class="col-12"><button class="btn btn-outline-dark btn-sm rounded-pill">Add Address</button></div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
