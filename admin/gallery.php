<?php
$adminTitle = 'Gallery & Videos';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin', 'branch_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'delete') {
        db()->prepare('DELETE FROM gallery_items WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Item removed.');
    } elseif ($act === 'toggle') {
        db()->prepare('UPDATE gallery_items SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
    } elseif ($act === 'save') {
        $img = handle_upload($_FILES['image_file'] ?? [], 'gallery') ?: trim($_POST['image_url'] ?? '');
        $beforeImg = handle_upload($_FILES['before_file'] ?? [], 'gallery') ?: trim($_POST['before_url'] ?? '');
        $vidUrl = handle_upload($_FILES['video_file'] ?? [], 'videos', ['mp4']) ?: trim($_POST['video_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '') ?: trim($_POST['title_en']);
        $beforeAlt = trim($_POST['before_alt'] ?? '') ?: 'Before ' . trim($_POST['title_en']);

        db()->prepare("INSERT INTO gallery_items (media_type, category, title_en, title_hi, image_path, alt_text, before_image, before_alt, video_source, video_url, sort_order, is_featured, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)")
            ->execute([$_POST['media_type'], $_POST['category'], trim($_POST['title_en']), trim($_POST['title_hi']), $img ?: null, $alt, $beforeImg ?: null, $beforeAlt, $_POST['video_source'] ?: null, $vidUrl ?: null, (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0]);
        flash('success', 'Media item added!');
    }
    redirect('admin/gallery.php');
}
$items = db()->query('SELECT * FROM gallery_items ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <h5>Add Photo or Video</h5>
  <form method="post" enctype="multipart/form-data" class="row g-3">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <div class="col-md-2"><label class="small">Type</label><select name="media_type" class="form-select form-select-sm"><option value="photo">Photo</option><option value="video">Video</option></select></div>
    <div class="col-md-2"><label class="small">Category</label><select name="category" class="form-select form-select-sm"><option value="bridal">Bridal</option><option value="before_after">Before/After</option><option value="hair">Hair</option><option value="nails">Nails</option><option value="skin">Skin</option><option value="makeup">Makeup</option><option value="reel">Reel</option><option value="tutorial">Tutorial</option></select></div>
    <div class="col-md-3"><label class="small">Title (EN) *</label><input type="text" name="title_en" required class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="small">Title (HI) *</label><input type="text" name="title_hi" required class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="small">Sort Order</label><input type="number" name="sort_order" value="0" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="small">Main Image (Upload or URL)</label><input type="file" name="image_file" accept="image/*" class="form-control form-control-sm mb-1"><input type="url" name="image_url" placeholder="https://..." class="form-control form-control-sm"><input type="text" name="alt_text" required placeholder="Image Alt Text *" class="form-control form-control-sm mt-1"></div>
    <div class="col-md-4"><label class="small">Before Image (for Before/After)</label><input type="file" name="before_file" accept="image/*" class="form-control form-control-sm mb-1"><input type="url" name="before_url" placeholder="https://..." class="form-control form-control-sm"><input type="text" name="before_alt" placeholder="Before Image Alt Text" class="form-control form-control-sm mt-1"></div>
    <div class="col-md-4"><label class="small">Video (Source + Embed URL or MP4)</label><select name="video_source" class="form-select form-select-sm mb-1"><option value="">None</option><option value="youtube">YouTube Embed</option><option value="instagram">Instagram</option><option value="upload">MP4 Upload</option></select><input type="url" name="video_url" placeholder="Embed URL" class="form-control form-control-sm mb-1"><input type="file" name="video_file" accept="video/mp4" class="form-control form-control-sm"></div>
    <div class="col-12 d-flex justify-content-between">
      <div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked><label class="small">Active</label></div>
      <button class="btn btn-dark btn-sm rounded-pill px-4">Add Media</button>
    </div>
  </form>
</div>

<div class="card border-0 rounded-4 shadow-sm p-4">
  <table class="table table-sm small align-middle">
    <thead><tr><th>Order</th><th>Type</th><th>Category</th><th>Title</th><th>Alt Text</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= (int)$it['sort_order'] ?></td>
          <td><?= e($it['media_type']) ?></td><td><?= e($it['category']) ?></td>
          <td><?= e($it['title_en']) ?></td><td><?= e(img_alt($it, 'alt_text', 'title')) ?></td>
          <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>"><button class="btn btn-sm <?= $it['is_active']?'btn-success':'btn-secondary' ?>"><?= $it['is_active']?'Active':'Off' ?></button></form></td>
          <td><form method="post" onsubmit="return confirm('Delete?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$it['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
