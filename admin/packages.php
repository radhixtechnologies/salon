<?php
$adminTitle = 'Packages & Offers';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin', 'branch_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        db()->prepare('DELETE FROM packages WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Package deleted.');
    } elseif ($act === 'toggle') {
        db()->prepare('UPDATE packages SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
    } elseif ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $img = handle_upload($_FILES['image_file'] ?? [], 'packages') ?: trim($_POST['image_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '') ?: trim($_POST['title_en']);
        $dEn = sanitize_html($_POST['description_en'] ?? '');
        $dHi = sanitize_html($_POST['description_hi'] ?? '');
        if ($id > 0) {
            if ($img === '') {
                $old = db()->prepare('SELECT image FROM packages WHERE id = ?');
                $old->execute([$id]);
                $img = (string)$old->fetchColumn();
            }
            db()->prepare("UPDATE packages SET title_en=?, title_hi=?, package_type=?, description_en=?, description_hi=?, included_services_en=?, included_services_hi=?, original_price=?, offer_price=?, valid_from=?, valid_to=?, image=?, alt_text=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([trim($_POST['title_en']), trim($_POST['title_hi']), $_POST['package_type'], $dEn, $dHi, trim($_POST['included_en']), trim($_POST['included_hi']), (float)$_POST['original_price'], (float)$_POST['offer_price'], $_POST['valid_from'] ?: null, $_POST['valid_to'] ?: null, $img, $alt, (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0, $id]);
            flash('success', 'Package updated.');
        } else {
            db()->prepare("INSERT INTO packages (title_en, title_hi, slug, package_type, description_en, description_hi, included_services_en, included_services_hi, original_price, offer_price, valid_from, valid_to, image, alt_text, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([trim($_POST['title_en']), trim($_POST['title_hi']), slugify($_POST['title_en']) . '-' . rand(10,99), $_POST['package_type'], $dEn, $dHi, trim($_POST['included_en']), trim($_POST['included_hi']), (float)$_POST['original_price'], (float)$_POST['offer_price'], $_POST['valid_from'] ?: null, $_POST['valid_to'] ?: null, $img, $alt, (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0]);
            flash('success', 'Package created.');
        }
    }
    redirect('admin/packages.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM packages WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$packages = db()->query('SELECT * FROM packages ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <h5 class="mb-3"><?= $edit ? 'Edit Package / Offer' : 'Add Package / Offer' ?></h5>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="col-md-4"><label class="small">Title (EN) *</label><input type="text" name="title_en" required value="<?= e($edit['title_en'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Title (HI) *</label><input type="text" name="title_hi" required value="<?= e($edit['title_hi'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="small">Type</label><select name="package_type" class="form-select form-select-sm"><option value="bridal">Bridal</option><option value="combo" <?= ($edit['package_type']??'')==='combo'?'selected':'' ?>>Combo</option><option value="festival" <?= ($edit['package_type']??'')==='festival'?'selected':'' ?>>Festival</option><option value="offer" <?= ($edit['package_type']??'')==='offer'?'selected':'' ?>>Offer</option></select></div>
    <div class="col-md-2"><label class="small">Sort Order</label><input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Included Services (EN, | separated)</label><input type="text" name="included_en" value="<?= e($edit['included_services_en'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Included Services (HI, | separated)</label><input type="text" name="included_hi" value="<?= e($edit['included_services_hi'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Description (EN)</label><textarea name="description_en" class="ckeditor-field"><?= e($edit['description_en'] ?? '') ?></textarea></div>
    <div class="col-md-6"><label class="small">Description (HI)</label><textarea name="description_hi" class="ckeditor-field"><?= e($edit['description_hi'] ?? '') ?></textarea></div>
    <div class="col-md-3"><label class="small">Original Price *</label><input type="number" name="original_price" required value="<?= e($edit['original_price'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Offer Price *</label><input type="number" name="offer_price" required value="<?= e($edit['offer_price'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Valid From</label><input type="date" name="valid_from" value="<?= e($edit['valid_from'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Valid To</label><input type="date" name="valid_to" value="<?= e($edit['valid_to'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Image Upload</label><input type="file" name="image_file" accept="image/*" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Or Image URL</label><input type="url" name="image_url" value="<?= e($edit['image'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Alt Text *</label><input type="text" name="alt_text" required value="<?= e($edit['alt_text'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-12 d-flex justify-content-between">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>><label class="small">Active</label></div>
      <button class="btn btn-dark btn-sm rounded-pill px-4">Save Package</button>
    </div>
  </form>
</div>

<div class="card border-0 rounded-4 shadow-sm p-4">
  <table class="table table-sm small align-middle">
    <thead><tr><th>Order</th><th>Title</th><th>Type</th><th>Price</th><th>Validity</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($packages as $p): ?>
        <tr>
          <td><?= (int)$p['sort_order'] ?></td>
          <td><?= e($p['title_en']) ?></td><td><?= e($p['package_type']) ?></td>
          <td><?= money($p['offer_price']) ?></td><td><?= e($p['valid_to']) ?></td>
          <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm <?= $p['is_active']?'btn-success':'btn-secondary' ?>"><?= $p['is_active']?'Active':'Inactive' ?></button></form></td>
          <td>
            <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<script>document.querySelectorAll('.ckeditor-field').forEach(el => ClassicEditor.create(el).catch(()=>{}));</script>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
