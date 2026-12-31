<?php
require_once __DIR__ . '/config/app.php';
$code = trim($_GET['code'] ?? '');
$stmt = db()->prepare('SELECT b.*, br.name_en AS branch_en, br.name_hi AS branch_hi, br.address_en AS addr_en, st.name AS stylist_name FROM bookings b JOIN branches br ON b.branch_id = br.id LEFT JOIN stylists st ON b.stylist_id = st.id WHERE b.booking_code = ?');
$stmt->execute([$code]);
$booking = $stmt->fetch();

if (!$booking) {
    redirect('index.php');
}

// Downloadable .ics Calendar File
if (isset($_GET['ics'])) {
    $dtStart = date('Ymd\THis', strtotime($booking['booking_date'] . ' ' . $booking['start_time']));
    $dtEnd = date('Ymd\THis', strtotime($booking['booking_date'] . ' ' . $booking['end_time']));
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="lumiere-booking-' . $booking['booking_code'] . '.ics"');
    echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Lumiere Luxe Salon//EN\r\nBEGIN:VEVENT\r\n";
    echo "UID:" . $booking['booking_code'] . "@lumieresalon.in\r\n";
    echo "DTSTART:" . $dtStart . "\r\n";
    echo "DTEND:" . $dtEnd . "\r\n";
    echo "SUMMARY:Lumiere Salon Appointment (" . $booking['booking_code'] . ")\r\n";
    echo "LOCATION:" . $booking['branch_en'] . " - " . $booking['addr_en'] . "\r\n";
    echo "END:VEVENT\r\nEND:VCALENDAR\r\n";
    exit;
}

$itemsStmt = db()->prepare('SELECT * FROM booking_services WHERE booking_id = ?');
$itemsStmt->execute([$booking['id']]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Booking Confirmed — ' . $booking['booking_code'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-pad">
  <div class="container" style="max-width:760px;">
    <div class="luxe-card p-4 p-lg-5" id="printableReceipt">
      <div class="text-center mb-4">
        <div class="rounded-circle bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center mb-3" style="width:72px;height:72px;">
          <i class="bi bi-check2-circle fs-1"></i>
        </div>
        <h1 class="font-serif"><?= e(t('booking_confirmed')) ?></h1>
        <p class="text-muted mb-0">Booking ID: <strong class="text-dark"><?= e($booking['booking_code']) ?></strong></p>
        <?php if ($gst = get_setting('gst_number')): ?>
          <small class="text-muted">GSTIN: <?= e($gst) ?></small>
        <?php endif; ?>
      </div>

      <div class="row g-3 bg-sand p-3 rounded-4 mb-4 small">
        <div class="col-6"><strong>Branch:</strong> <?= e(current_lang() === 'hi' ? $booking['branch_hi'] : $booking['branch_en']) ?></div>
        <div class="col-6"><strong>Stylist:</strong> <?= e($booking['stylist_name'] ?: 'Assigned Master Stylist') ?></div>
        <div class="col-6"><strong>Date:</strong> <?= e($booking['booking_date']) ?></div>
        <div class="col-6"><strong>Time:</strong> <?= e(date('h:i A', strtotime($booking['start_time']))) ?> (<?= (int)$booking['total_duration'] ?> mins)</div>
        <div class="col-6"><strong>Guest:</strong> <?= e($booking['customer_name']) ?></div>
        <div class="col-6"><strong>Status:</strong> <span class="badge bg-dark text-uppercase"><?= e($booking['status']) ?></span></div>
      </div>

      <div class="table-responsive">
        <table class="table table-sm mb-4">
          <thead><tr><th>Service</th><th class="text-end">Price</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= e($it['service_name']) ?> (<?= (int)$it['duration_minutes'] ?>m)</td>
                <td class="text-end"><?= money($it['price']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr><td>Subtotal</td><td class="text-end"><?= money($booking['subtotal']) ?></td></tr>
            <?php if ((float)$booking['tax_amount'] > 0): ?>
              <tr><td>GST / Tax</td><td class="text-end"><?= money($booking['tax_amount']) ?></td></tr>
            <?php endif; ?>
            <tr><th>Total</th><th class="text-end text-rose"><?= money($booking['total_amount']) ?></th></tr>
            <tr><td>Amount Paid</td><td class="text-end"><?= money($booking['amount_paid']) ?></td></tr>
            <tr><td>Balance Due at Salon</td><td class="text-end"><?= money(max(0, $booking['total_amount'] - $booking['amount_paid'])) ?></td></tr>
          </tfoot>
        </table>
      </div>

      <p class="small text-muted text-center mb-4"><?= e(get_setting('invoice_footer', 'Thank you for choosing Lumière Luxe Salon & Spa.')) ?></p>

      <div class="d-flex flex-wrap justify-content-center gap-3 d-print-none">
        <button onclick="window.print()" class="btn btn-outline-dark rounded-pill px-4"><i class="bi bi-printer me-1"></i> <?= e(t('download_receipt')) ?></button>
        <a href="<?= e(url('booking-confirmation.php?code=' . $booking['booking_code'] . '&ics=1')) ?>" class="btn btn-luxury px-4"><i class="bi bi-calendar-plus me-1"></i> <?= e(t('add_to_calendar')) ?></a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
