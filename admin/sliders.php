<?php
$adminTitle = 'Hero Sliders';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin', 'branch_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        db()->prepare('DELETE FROM sliders WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Slider deleted.');
    } elseif ($act === 'toggle') {
        db()->prepare('UPDATE sliders SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Slider status updated.');
    } elseif ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $img = handle_upload($_FILES['image_file'] ?? [], 'sliders') ?: trim($_POST['image_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '');
        if ($alt === '') $alt = trim($_POST['title_en']);
        if ($id > 0) {
            $old = db()->prepare('SELECT image FROM sliders WHERE id = ?');
            $old->execute([$id]);
            if ($img === '') $img = (string)$old->fetchColumn();
            db()->prepare("UPDATE sliders SET badge_en=?, badge_hi=?, title_en=?, title_hi=?, subtitle_en=?, subtitle_hi=?, image=?, alt_text=?, button_text_en=?, button_text_hi=?, button_link=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([trim($_POST['badge_en']), trim($_POST['badge_hi']), trim($_POST['title_en']), trim($_POST['title_hi']), trim($_POST['subtitle_en']), trim($_POST['subtitle_hi']), $img, $alt, trim($_POST['button_text_en']), trim($_POST['button_text_hi']), trim($_POST['button_link']), (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0, $id]);
            flash('success', 'Slider updated.');
        } else {
            db()->prepare("INSERT INTO sliders (badge_en, badge_hi, title_en, title_hi, subtitle_en, subtitle_hi, image, alt_text, button_text_en, button_text_hi, button_link, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([trim($_POST['badge_en']), trim($_POST['badge_hi']), trim($_POST['title_en']), trim($_POST['title_hi']), trim($_POST['subtitle_en']), trim($_POST['subtitle_hi']), $img, $alt, trim($_POST['button_text_en']), trim($_POST['button_text_hi']), trim($_POST['button_link']), (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0]);
            flash('success', 'Slider added.');
        }
    }
    redirect('admin/sliders.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM sliders WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
}
$sliders = db()->query('SELECT * FROM sliders ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <h5 class="mb-3"><?= $edit ? 'Edit Slider' : 'Add Hero Slider' ?></h5>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="col-md-3"><label class="small">Badge (EN)</label><input type="text" name="badge_en" value="<?= e($edit['badge_en'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Badge (HI)</label><input type="text" name="badge_hi" value="<?= e($edit['badge_hi'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Title (EN) *</label><input type="text" name="title_en" required value="<?= e($edit['title_en'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Title (HI) *</label><input type="text" name="title_hi" required value="<?= e($edit['title_hi'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Subtitle (EN)</label><input type="text" name="subtitle_en" value="<?= e($edit['subtitle_en'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Subtitle (HI)</label><input type="text" name="subtitle_hi" value="<?= e($edit['subtitle_hi'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Button Text (EN)</label><input type="text" name="button_text_en" value="<?= e($edit['button_text_en'] ?? 'Book Now') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Button Text (HI)</label><input type="text" name="button_text_hi" value="<?= e($edit['button_text_hi'] ?? 'अभी बुक करें') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Button Link</label><input type="text" name="button_link" value="<?= e($edit['button_link'] ?? 'book.php') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Sort Order</label><input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Upload Image (WebP auto)</label><input type="file" name="image_file" accept="image/*" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Or Image URL</label><input type="url" name="image_url" value="<?= e($edit['image'] ?? '') ?>" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Image Alt Text *</label><input type="text" name="alt_text" required value="<?= e($edit['alt_text'] ?? '') ?>" placeholder="Describe image for SEO & accessibility" class="form-control form-control-sm"></div>
    <div class="col-12 d-flex justify-content-between align-items-center">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>><label class="small">Active</label></div>
      <div>
        <?php if ($edit): ?><a href="sliders.php" class="btn btn-sm btn-outline-secondary rounded-pill me-2">Cancel</a><?php endif; ?>
        <button class="btn btn-dark btn-sm rounded-pill px-4">Save Slider</button>
      </div>
    </div>
  </form>
</div>

<div class="card border-0 rounded-4 shadow-sm p-4">
  <table class="table table-sm align-middle small">
    <thead><tr><th>Order</th><th>Image</th><th>Title</th><th>Alt Text</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($sliders as $sl): ?>
        <tr>
          <td><?= (int)$sl['sort_order'] ?></td>
          <td><img src="<?= e(media_url($sl['image'])) ?>" alt="<?= e(img_alt($sl, 'alt_text', 'title')) ?>" style="width:70px;height:42px;object-fit:cover;border-radius:6px;"></td>
          <td><strong><?= e($sl['title_en']) ?></strong><br><span class="text-muted"><?= e($sl['title_hi']) ?></span></td>
          <td><?= e($sl['alt_text']) ?></td>
          <td>
            <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$sl['id'] ?>">
              <button class="btn btn-xs btn-sm <?= $sl['is_active'] ? 'btn-success' : 'btn-secondary' ?>"><?= $sl['is_active'] ? 'Active' : 'Inactive' ?></button>
            </form>
          </td>
          <td>
            <a href="?edit=<?= (int)$sl['id'] ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete slider?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$sl['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
