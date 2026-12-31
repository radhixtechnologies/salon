<?php
$adminTitle = 'Branches & Holidays';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin', 'branch_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'save_branch') {
        $id = (int)($_POST['id'] ?? 0);
        $img = handle_upload($_FILES['image_file'] ?? [], 'branches') ?: trim($_POST['image_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '') ?: trim($_POST['name_en']);
        if ($id > 0) {
            if ($img === '') {
                $old = db()->prepare('SELECT image FROM branches WHERE id = ?');
                $old->execute([$id]);
                $img = (string)$old->fetchColumn();
            }
            db()->prepare("UPDATE branches SET name_en=?, name_hi=?, address_en=?, address_hi=?, phone=?, whatsapp=?, email=?, open_time=?, close_time=?, timing_en=?, timing_hi=?, map_link=?, image=?, alt_text=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([trim($_POST['name_en']), trim($_POST['name_hi']), trim($_POST['address_en']), trim($_POST['address_hi']), trim($_POST['phone']), trim($_POST['whatsapp']), trim($_POST['email']), $_POST['open_time'], $_POST['close_time'], trim($_POST['timing_en']), trim($_POST['timing_hi']), trim($_POST['map_link']), $img, $alt, (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0, $id]);
            flash('success', 'Branch updated.');
        } else {
            db()->prepare("INSERT INTO branches (name_en, name_hi, slug, address_en, address_hi, phone, whatsapp, email, open_time, close_time, timing_en, timing_hi, map_link, image, alt_text, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([trim($_POST['name_en']), trim($_POST['name_hi']), slugify($_POST['name_en']) . '-' . rand(10,99), trim($_POST['address_en']), trim($_POST['address_hi']), trim($_POST['phone']), trim($_POST['whatsapp']), trim($_POST['email']), $_POST['open_time'], $_POST['close_time'], trim($_POST['timing_en']), trim($_POST['timing_hi']), trim($_POST['map_link']), $img, $alt, (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0]);
            flash('success', 'Branch added.');
        }
    } elseif ($act === 'toggle_branch') {
        db()->prepare('UPDATE branches SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
    } elseif ($act === 'add_holiday') {
        db()->prepare('INSERT INTO branch_holidays (branch_id, holiday_date, reason_en, reason_hi) VALUES (?, ?, ?, ?)')
            ->execute([$_POST['branch_id'] ?: null, $_POST['holiday_date'], trim($_POST['reason_en']), trim($_POST['reason_hi'])]);
        flash('success', 'Holiday added.');
    }
    redirect('admin/branches.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM branches WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$branches = db()->query('SELECT * FROM branches ORDER BY sort_order ASC, id ASC')->fetchAll();
$holidays = db()->query('SELECT h.*, b.name_en AS branch_name FROM branch_holidays h LEFT JOIN branches b ON h.branch_id = b.id ORDER BY h.holiday_date DESC')->fetchAll();
?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
      <h5><?= $edit ? 'Edit Branch' : 'Add Branch' ?></h5>
      <form method="post" enctype="multipart/form-data" class="row g-2">
        <?= csrf_field() ?><input type="hidden" name="action" value="save_branch"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="col-6"><input type="text" name="name_en" required value="<?= e($edit['name_en'] ?? '') ?>" placeholder="Branch Name (EN)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="name_hi" required value="<?= e($edit['name_hi'] ?? '') ?>" placeholder="Branch Name (HI)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="address_en" required value="<?= e($edit['address_en'] ?? '') ?>" placeholder="Address (EN)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="address_hi" required value="<?= e($edit['address_hi'] ?? '') ?>" placeholder="Address (HI)" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="phone" required value="<?= e($edit['phone'] ?? '') ?>" placeholder="Phone" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="whatsapp" required value="<?= e($edit['whatsapp'] ?? '') ?>" placeholder="WhatsApp" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="email" name="email" value="<?= e($edit['email'] ?? '') ?>" placeholder="Email" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="time" name="open_time" value="<?= e($edit['open_time'] ?? '10:00') ?>" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="time" name="close_time" value="<?= e($edit['close_time'] ?? '20:00') ?>" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="text" name="timing_en" value="<?= e($edit['timing_en'] ?? 'Mon-Sun: 10 AM - 8 PM') ?>" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="text" name="timing_hi" value="<?= e($edit['timing_hi'] ?? 'सोम-रवि: 10 AM - 8 PM') ?>" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="url" name="map_link" value="<?= e($edit['map_link'] ?? '') ?>" placeholder="Google Map URL" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="url" name="image_url" value="<?= e($edit['image'] ?? '') ?>" placeholder="Image URL" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="alt_text" required value="<?= e($edit['alt_text'] ?? '') ?>" placeholder="Alt Text *" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="file" name="image_file" accept="image/*" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>" placeholder="Sort Order" class="form-control form-control-sm"></div>
        <div class="col-4 d-flex align-items-center"><div class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>><label class="small">Active</label></div></div>
        <div class="col-12 mt-2"><button class="btn btn-dark btn-sm rounded-pill px-4">Save Branch</button></div>
      </form>
    </div>
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <table class="table table-sm small align-middle">
        <thead><tr><th>Order</th><th>Branch</th><th>Phone</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($branches as $b): ?>
            <tr>
              <td><?= (int)$b['sort_order'] ?></td>
              <td><strong><?= e($b['name_en']) ?></strong><br><span class="text-muted">/branch/<?= e($b['slug']) ?></span></td>
              <td><?= e($b['phone']) ?></td>
              <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_branch"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-sm <?= $b['is_active']?'btn-success':'btn-secondary' ?>"><?= $b['is_active']?'Active':'Off' ?></button></form></td>
              <td><a href="?edit=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-pencil"></i></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>Schedule Holiday</h5>
      <form method="post" class="row g-2 mb-4">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_holiday">
        <div class="col-12"><select name="branch_id" class="form-select form-select-sm"><option value="">All Branches</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name_en']) ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><input type="date" name="holiday_date" required class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="reason_en" required placeholder="Reason (EN)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="reason_hi" required placeholder="Reason (HI)" class="form-control form-control-sm"></div>
        <div class="col-12"><button class="btn btn-dark btn-sm rounded-pill">Add Holiday</button></div>
      </form>
      <ul class="list-group list-group-flush small">
        <?php foreach ($holidays as $h): ?>
          <li class="list-group-item"><?= e($h['holiday_date']) ?> &mdash; <?= e($h['reason_en']) ?> (<?= e($h['branch_name'] ?: 'All') ?>)</li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
