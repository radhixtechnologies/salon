<?php
$adminTitle = 'Services & Categories';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin', 'branch_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'save_cat') {
        $img = handle_upload($_FILES['cat_img'] ?? [], 'categories') ?: trim($_POST['cat_img_url'] ?? '');
        $alt = trim($_POST['cat_alt'] ?? '') ?: trim($_POST['cat_name_en']);
        db()->prepare("INSERT INTO service_categories (name_en, name_hi, slug, image, alt_text, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)")
            ->execute([trim($_POST['cat_name_en']), trim($_POST['cat_name_hi']), slugify($_POST['cat_name_en']) . '-' . rand(10,99), $img, $alt, trim($_POST['cat_icon'] ?? 'bi-stars'), (int)$_POST['cat_sort']]);
        flash('success', 'Category added.');
    } elseif ($act === 'toggle_cat') {
        db()->prepare('UPDATE service_categories SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
    } elseif ($act === 'delete_service') {
        db()->prepare('DELETE FROM services WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Service deleted.');
    } elseif ($act === 'toggle_service') {
        db()->prepare('UPDATE services SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
    } elseif ($act === 'save_service') {
        $id = (int)($_POST['id'] ?? 0);
        $img = handle_upload($_FILES['image_file'] ?? [], 'services') ?: trim($_POST['image_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '') ?: trim($_POST['name_en']);
        $descEn = sanitize_html($_POST['description_en'] ?? '');
        $descHi = sanitize_html($_POST['description_hi'] ?? '');
        if ($id > 0) {
            if ($img === '') {
                $old = db()->prepare('SELECT image FROM services WHERE id = ?');
                $old->execute([$id]);
                $img = (string)$old->fetchColumn();
            }
            db()->prepare("UPDATE services SET category_id=?, name_en=?, name_hi=?, short_desc_en=?, short_desc_hi=?, description_en=?, description_hi=?, duration_minutes=?, price=?, discount_price=?, advance_type=?, advance_value=?, image=?, alt_text=?, is_popular=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([(int)$_POST['category_id'], trim($_POST['name_en']), trim($_POST['name_hi']), trim($_POST['short_desc_en']), trim($_POST['short_desc_hi']), $descEn, $descHi, (int)$_POST['duration_minutes'], (float)$_POST['price'], $_POST['discount_price'] !== '' ? (float)$_POST['discount_price'] : null, $_POST['advance_type'], (float)$_POST['advance_value'], $img, $alt, isset($_POST['is_popular']) ? 1 : 0, (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0, $id]);
            flash('success', 'Service updated.');
        } else {
            db()->prepare("INSERT INTO services (category_id, name_en, name_hi, slug, short_desc_en, short_desc_hi, description_en, description_hi, duration_minutes, price, discount_price, advance_type, advance_value, image, alt_text, is_popular, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([(int)$_POST['category_id'], trim($_POST['name_en']), trim($_POST['name_hi']), slugify($_POST['name_en']) . '-' . rand(10,99), trim($_POST['short_desc_en']), trim($_POST['short_desc_hi']), $descEn, $descHi, (int)$_POST['duration_minutes'], (float)$_POST['price'], $_POST['discount_price'] !== '' ? (float)$_POST['discount_price'] : null, $_POST['advance_type'], (float)$_POST['advance_value'], $img, $alt, isset($_POST['is_popular']) ? 1 : 0, (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0]);
            flash('success', 'Service added.');
        }
    }
    redirect('admin/services.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM services WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$cats = db()->query('SELECT * FROM service_categories ORDER BY sort_order ASC')->fetchAll();
$services = db()->query('SELECT s.*, c.name_en AS cat_name FROM services s JOIN service_categories c ON s.category_id = c.id ORDER BY s.sort_order ASC, s.id DESC')->fetchAll();
?>

<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <h5 class="mb-3"><?= $edit ? 'Edit Service' : 'Add Service' ?></h5>
  <form method="post" enctype="multipart/form-data" class="row g-3" id="serviceForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_service">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="col-md-3">
      <label class="small">Category</label>
      <select name="category_id" class="form-select form-select-sm">
        <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ($edit['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name_en']) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3"><label class="small">Name (EN) *</label><input type="text" name="name_en" required value="<?= e($edit['name_en'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Name (HI) *</label><input type="text" name="name_hi" required value="<?= e($edit['name_hi'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Sort Order</label><input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Short Desc (EN)</label><input type="text" name="short_desc_en" value="<?= e($edit['short_desc_en'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Short Desc (HI)</label><input type="text" name="short_desc_hi" value="<?= e($edit['short_desc_hi'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Description (EN - CKEditor 5)</label><textarea name="description_en" class="ckeditor-field"><?= e($edit['description_en'] ?? '') ?></textarea></div>
    <div class="col-md-6"><label class="small">Description (HI - CKEditor 5)</label><textarea name="description_hi" class="ckeditor-field"><?= e($edit['description_hi'] ?? '') ?></textarea></div>
    <div class="col-md-2"><label class="small">Duration (min)</label><input type="number" name="duration_minutes" value="<?= (int)($edit['duration_minutes'] ?? 60) ?>" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="small">Price (₹)</label><input type="number" name="price" required value="<?= e($edit['price'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="small">Offer Price</label><input type="number" name="discount_price" value="<?= e($edit['discount_price'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="small">Advance Type</label><select name="advance_type" class="form-select form-select-sm"><option value="global">Global</option><option value="percent" <?= ($edit['advance_type']??'')==='percent'?'selected':'' ?>>Percent</option><option value="fixed" <?= ($edit['advance_type']??'')==='fixed'?'selected':'' ?>>Fixed</option></select></div>
    <div class="col-md-2"><label class="small">Advance Val</label><input type="number" name="advance_value" value="<?= e($edit['advance_value'] ?? '0') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-2 d-flex align-items-end gap-3">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_popular" value="1" <?= !empty($edit['is_popular']) ? 'checked' : '' ?>><label class="small">Popular</label></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>><label class="small">Active</label></div>
    </div>
    <div class="col-md-4"><label class="small">Image Upload</label><input type="file" name="image_file" accept="image/*" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Or Image URL</label><input type="url" name="image_url" value="<?= e($edit['image'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Image Alt Text *</label><input type="text" name="alt_text" required value="<?= e($edit['alt_text'] ?? '') ?>" placeholder="Meaningful image alt text" class="form-control form-control-sm"></div>
    <div class="col-12"><button class="btn btn-dark btn-sm rounded-pill px-4">Save Service</button></div>
  </form>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h6>Service Categories</h6>
      <form method="post" enctype="multipart/form-data" class="row g-2 mb-3">
        <?= csrf_field() ?><input type="hidden" name="action" value="save_cat">
        <div class="col-6"><input type="text" name="cat_name_en" required placeholder="Name EN" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="cat_name_hi" required placeholder="Name HI" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="cat_alt" required placeholder="Alt Text *" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="number" name="cat_sort" value="0" placeholder="Sort" class="form-control form-control-sm"></div>
        <div class="col-3"><button class="btn btn-dark btn-sm w-100">Add</button></div>
      </form>
      <ul class="list-group list-group-flush small">
        <?php foreach ($cats as $c): ?>
          <li class="list-group-item d-flex justify-content-between align-items-center px-0">
            <span><?= e($c['name_en']) ?> (<?= (int)$c['sort_order'] ?>)</span>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_cat"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm <?= $c['is_active']?'btn-success':'btn-secondary' ?>"><?= $c['is_active']?'On':'Off' ?></button></form>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <table class="table table-sm align-middle small">
        <thead><tr><th>Order</th><th>Service</th><th>Alt Text</th><th>Price</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($services as $s): ?>
            <tr>
              <td><?= (int)$s['sort_order'] ?></td>
              <td><strong><?= e($s['name_en']) ?></strong><br><span class="text-muted"><?= e($s['cat_name']) ?></span></td>
              <td><?= e(img_alt($s)) ?></td>
              <td><?= money($s['discount_price'] ?: $s['price']) ?></td>
              <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-sm <?= $s['is_active']?'btn-success':'btn-secondary' ?>"><?= $s['is_active']?'Active':'Inactive' ?></button></form></td>
              <td>
                <a href="?edit=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-pencil"></i></a>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_service"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
const ckInstances = [];
document.querySelectorAll('.ckeditor-field').forEach(el => ClassicEditor.create(el).then(ed => ckInstances.push(ed)).catch(()=>{}));
document.getElementById('serviceForm').addEventListener('submit', (e) => {
  for (const ed of ckInstances) {
    const html = ed.getData();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    for (const img of doc.querySelectorAll('img')) {
      if (!img.getAttribute('alt') || !img.getAttribute('alt').trim()) {
        e.preventDefault();
        alert('Every image inside CKEditor content must have an Alt Text before saving.');
        return;
      }
    }
  }
});
</script>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
