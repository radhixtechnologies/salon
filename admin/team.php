<?php
$adminTitle = 'Team, Schedules & Leaves';
require_once __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'save_stylist' && $can(['super_admin', 'branch_manager'])) {
        $id = (int)($_POST['id'] ?? 0);
        $photo = handle_upload($_FILES['photo_file'] ?? [], 'team') ?: trim($_POST['photo_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '') ?: trim($_POST['name']);
        if ($id > 0) {
            if ($photo === '') {
                $old = db()->prepare('SELECT photo FROM stylists WHERE id = ?');
                $old->execute([$id]);
                $photo = (string)$old->fetchColumn();
            }
            db()->prepare("UPDATE stylists SET branch_id=?, name=?, role_en=?, role_hi=?, speciality_en=?, speciality_hi=?, experience_years=?, photo=?, alt_text=?, work_start=?, work_end=?, weekly_off=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([(int)$_POST['branch_id'], trim($_POST['name']), trim($_POST['role_en']), trim($_POST['role_hi']), trim($_POST['spec_en']), trim($_POST['spec_hi']), (int)$_POST['experience_years'], $photo, $alt, $_POST['work_start'], $_POST['work_end'], $_POST['weekly_off'], (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0, $id]);
            flash('success', 'Stylist updated.');
        } else {
            db()->prepare("INSERT INTO stylists (branch_id, name, role_en, role_hi, speciality_en, speciality_hi, experience_years, photo, alt_text, work_start, work_end, weekly_off, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([(int)$_POST['branch_id'], trim($_POST['name']), trim($_POST['role_en']), trim($_POST['role_hi']), trim($_POST['spec_en']), trim($_POST['spec_hi']), (int)$_POST['experience_years'], $photo, $alt, $_POST['work_start'], $_POST['work_end'], $_POST['weekly_off'], (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0]);
            $id = (int)db()->lastInsertId();
            flash('success', 'Stylist added.');
        }
        // Update assigned services
        db()->prepare('DELETE FROM stylist_services WHERE stylist_id = ?')->execute([$id]);
        $insSrv = db()->prepare('INSERT INTO stylist_services (stylist_id, service_id) VALUES (?, ?)');
        foreach ((array)($_POST['service_ids'] ?? []) as $sid) {
            $insSrv->execute([$id, (int)$sid]);
        }
    } elseif ($act === 'toggle_stylist' && $can(['super_admin', 'branch_manager'])) {
        db()->prepare('UPDATE stylists SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
    } elseif ($act === 'add_leave') {
        $sid = ($role === 'stylist' && !empty($admin['stylist_id'])) ? (int)$admin['stylist_id'] : (int)$_POST['stylist_id'];
        db()->prepare('INSERT INTO stylist_leaves (stylist_id, leave_date, reason) VALUES (?, ?, ?)')
            ->execute([$sid, $_POST['leave_date'], trim($_POST['reason'])]);
        flash('success', 'Leave recorded.');
    }
    redirect('admin/team.php');
}

$edit = null;
$editServices = [];
if (isset($_GET['edit']) && $can(['super_admin', 'branch_manager'])) {
    $st = db()->prepare('SELECT * FROM stylists WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
    if ($edit) {
        $es = db()->prepare('SELECT service_id FROM stylist_services WHERE stylist_id = ?');
        $es->execute([$edit['id']]);
        $editServices = array_column($es->fetchAll(), 'service_id');
    }
}

$branches = db()->query('SELECT id, name_en FROM branches')->fetchAll();
$allServices = db()->query('SELECT id, name_en FROM services WHERE is_active = 1')->fetchAll();
$stylists = db()->query('SELECT s.*, b.name_en AS branch_name FROM stylists s JOIN branches b ON s.branch_id = b.id ORDER BY s.sort_order ASC, s.id DESC')->fetchAll();
$leaves = db()->query('SELECT l.*, s.name FROM stylist_leaves l JOIN stylists s ON l.stylist_id = s.id ORDER BY l.leave_date DESC')->fetchAll();
?>

<div class="row g-4">
  <div class="col-lg-7">
    <?php if ($can(['super_admin', 'branch_manager'])): ?>
    <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
      <h5><?= $edit ? 'Edit Team Member' : 'Add Team Member' ?></h5>
      <form method="post" enctype="multipart/form-data" class="row g-2">
        <?= csrf_field() ?><input type="hidden" name="action" value="save_stylist"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="col-6"><input type="text" name="name" required value="<?= e($edit['name'] ?? '') ?>" placeholder="Full Name" class="form-control form-control-sm"></div>
        <div class="col-6"><select name="branch_id" class="form-select form-select-sm"><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= ($edit['branch_id']??0)==$b['id']?'selected':'' ?>><?= e($b['name_en']) ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><input type="text" name="role_en" required value="<?= e($edit['role_en'] ?? '') ?>" placeholder="Role (EN)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="role_hi" required value="<?= e($edit['role_hi'] ?? '') ?>" placeholder="Role (HI)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="spec_en" required value="<?= e($edit['speciality_en'] ?? '') ?>" placeholder="Speciality (EN)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="spec_hi" required value="<?= e($edit['speciality_hi'] ?? '') ?>" placeholder="Speciality (HI)" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="number" name="experience_years" value="<?= (int)($edit['experience_years'] ?? 5) ?>" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="time" name="work_start" value="<?= e($edit['work_start'] ?? '10:00') ?>" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="time" name="work_end" value="<?= e($edit['work_end'] ?? '19:30') ?>" class="form-control form-control-sm"></div>
        <div class="col-3"><select name="weekly_off" class="form-select form-select-sm"><?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?><option <?= ($edit['weekly_off']??'Tuesday')===$d?'selected':'' ?>><?= $d ?></option><?php endforeach; ?></select></div>
        <div class="col-4"><input type="file" name="photo_file" accept="image/*" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="url" name="photo_url" value="<?= e($edit['photo'] ?? '') ?>" placeholder="Or Photo URL" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="alt_text" required value="<?= e($edit['alt_text'] ?? '') ?>" placeholder="Photo Alt Text *" class="form-control form-control-sm"></div>
        <div class="col-12 mt-2">
          <label class="small fw-semibold d-block">Assigned Services:</label>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($allServices as $srv): ?>
              <label class="small border rounded px-2 py-1"><input type="checkbox" name="service_ids[]" value="<?= (int)$srv['id'] ?>" <?= in_array($srv['id'], $editServices) ? 'checked' : '' ?>> <?= e($srv['name_en']) ?></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="col-6 mt-2"><input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>" placeholder="Sort Order" class="form-control form-control-sm"></div>
        <div class="col-6 mt-2 d-flex align-items-center justify-content-between">
          <div class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>><label class="small">Active</label></div>
          <button class="btn btn-dark btn-sm rounded-pill px-4">Save Stylist</button>
        </div>
      </form>
    </div>
    <?php endif; ?>

    <div class="card border-0 rounded-4 shadow-sm p-4">
      <table class="table table-sm small align-middle">
        <thead><tr><th>Order</th><th>Name</th><th>Branch</th><th>Hours</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($stylists as $s): ?>
            <tr>
              <td><?= (int)$s['sort_order'] ?></td>
              <td><strong><?= e($s['name']) ?></strong><br><span class="text-muted"><?= e($s['role_en']) ?></span></td>
              <td><?= e($s['branch_name']) ?></td>
              <td><?= e(substr($s['work_start'],0,5)) ?>-<?= e(substr($s['work_end'],0,5)) ?> (Off: <?= e($s['weekly_off']) ?>)</td>
              <td>
                <?php if ($can(['super_admin', 'branch_manager'])): ?>
                  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_stylist"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-sm <?= $s['is_active']?'btn-success':'btn-secondary' ?>"><?= $s['is_active']?'Active':'Off' ?></button></form>
                <?php endif; ?>
              </td>
              <td><?php if ($can(['super_admin', 'branch_manager'])): ?><a href="?edit=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-pencil"></i></a><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>Mark Stylist Leave</h5>
      <form method="post" class="row g-2 mb-3">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_leave">
        <?php if ($role !== 'stylist'): ?>
          <div class="col-12"><select name="stylist_id" class="form-select form-select-sm"><?php foreach ($stylists as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <?php endif; ?>
        <div class="col-6"><input type="date" name="leave_date" required class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="reason" placeholder="Reason" class="form-control form-control-sm"></div>
        <div class="col-12"><button class="btn btn-dark btn-sm rounded-pill">Add Leave</button></div>
      </form>
      <ul class="list-group list-group-flush small">
        <?php foreach ($leaves as $lv): ?>
          <li class="list-group-item"><?= e($lv['leave_date']) ?> &mdash; <?= e($lv['name']) ?> (<?= e($lv['reason']) ?>)</li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
