<?php
require_once __DIR__ . '/../config/app.php';
$admin = require_admin_role(['super_admin', 'branch_manager', 'receptionist']);

// CSV Export
if (isset($_GET['export'])) {
    $type = $_GET['export'];
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $type . '-export-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($type === 'bridal') {
        fputcsv($out, ['ID', 'Name', 'Phone', 'Email', 'Event Date', 'Venue', 'Looks', 'Budget', 'Status', 'Notes']);
        foreach (db()->query('SELECT id,name,phone,email,event_date,venue,num_looks,budget,status,admin_notes FROM bridal_enquiries ORDER BY id DESC') as $r) fputcsv($out, $r);
    } else {
        fputcsv($out, ['ID', 'Type', 'Name', 'Phone', 'Email', 'Preferred Time', 'Message', 'Status', 'Notes']);
        foreach (db()->query('SELECT id,enquiry_type,name,phone,email,preferred_time,message,status,admin_notes FROM enquiries ORDER BY id DESC') as $r) fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

$adminTitle = 'Bridal & General Enquiries';
require_once __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    if (isset($_POST['bridal_id'])) {
        db()->prepare('UPDATE bridal_enquiries SET status = ?, admin_notes = ? WHERE id = ?')
            ->execute([$_POST['status'], trim($_POST['admin_notes']), (int)$_POST['bridal_id']]);
        flash('success', 'Bridal enquiry updated.');
    } elseif (isset($_POST['enquiry_id'])) {
        db()->prepare('UPDATE enquiries SET status = ?, admin_notes = ? WHERE id = ?')
            ->execute([$_POST['status'], trim($_POST['admin_notes']), (int)$_POST['enquiry_id']]);
        flash('success', 'Enquiry updated.');
    }
    redirect('admin/enquiries.php');
}

$bridal = db()->query('SELECT * FROM bridal_enquiries ORDER BY id DESC LIMIT 50')->fetchAll();
$enquiries = db()->query('SELECT * FROM enquiries ORDER BY id DESC LIMIT 50')->fetchAll();
?>

<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Bridal Makeup Enquiries</h5>
    <a href="?export=bridal" class="btn btn-sm btn-outline-dark rounded-pill"><i class="bi bi-download me-1"></i> Export CSV</a>
  </div>
  <div class="table-responsive">
    <table class="table table-sm small align-middle">
      <thead><tr><th>Client</th><th>Event &amp; Venue</th><th>Looks / Budget</th><th>Refs</th><th>Status &amp; Notes</th></tr></thead>
      <tbody>
        <?php foreach ($bridal as $br): $refs = json_decode((string)$br['reference_images'], true) ?: []; ?>
          <tr>
            <td><strong><?= e($br['name']) ?></strong><br><?= e($br['phone']) ?></td>
            <td><?= e($br['event_date']) ?><br><span class="text-muted"><?= e($br['venue']) ?></span></td>
            <td><?= (int)$br['num_looks'] ?> looks<br><?= e($br['budget']) ?></td>
            <td><?php foreach ($refs as $r): ?><a href="<?= e(url($r)) ?>" target="_blank" class="me-1">View</a><?php endforeach; ?></td>
            <td>
              <form method="post" class="d-flex gap-1">
                <?= csrf_field() ?><input type="hidden" name="bridal_id" value="<?= (int)$br['id'] ?>">
                <select name="status" class="form-select form-select-sm" style="width:110px;">
                  <?php foreach (['new','contacted','booked','closed'] as $st): ?><option value="<?= $st ?>" <?= $br['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
                </select>
                <input type="text" name="admin_notes" value="<?= e($br['admin_notes'] ?? '') ?>" placeholder="Notes..." class="form-control form-control-sm">
                <button class="btn btn-sm btn-dark">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card border-0 rounded-4 shadow-sm p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Contact &amp; Callback Requests</h5>
    <a href="?export=enquiries" class="btn btn-sm btn-outline-dark rounded-pill"><i class="bi bi-download me-1"></i> Export CSV</a>
  </div>
  <div class="table-responsive">
    <table class="table table-sm small align-middle">
      <thead><tr><th>Type</th><th>Name &amp; Phone</th><th>Message / Time</th><th>Status &amp; Notes</th></tr></thead>
      <tbody>
        <?php foreach ($enquiries as $en): ?>
          <tr>
            <td><span class="badge bg-dark text-uppercase"><?= e($en['enquiry_type']) ?></span></td>
            <td><?= e($en['name']) ?><br><?= e($en['phone']) ?></td>
            <td><?= e($en['preferred_time'] ?: $en['message']) ?></td>
            <td>
              <form method="post" class="d-flex gap-1">
                <?= csrf_field() ?><input type="hidden" name="enquiry_id" value="<?= (int)$en['id'] ?>">
                <select name="status" class="form-select form-select-sm" style="width:115px;">
                  <?php foreach (['new','in_progress','resolved'] as $st): ?><option value="<?= $st ?>" <?= $en['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
                </select>
                <input type="text" name="admin_notes" value="<?= e($en['admin_notes'] ?? '') ?>" placeholder="Notes..." class="form-control form-control-sm">
                <button class="btn btn-sm btn-dark">Save</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
