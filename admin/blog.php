<?php
$adminTitle = 'Blog & CMS Pages';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin', 'branch_manager']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'save_post') {
        $img = handle_upload($_FILES['image_file'] ?? [], 'blog') ?: trim($_POST['image_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '') ?: trim($_POST['title_en']);
        db()->prepare("INSERT INTO blog_posts (category_id, title_en, title_hi, slug, excerpt_en, excerpt_hi, content_en, content_hi, image, alt_text, meta_title_en, meta_desc_en, published_at, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([(int)$_POST['category_id'], trim($_POST['title_en']), trim($_POST['title_hi']), slugify($_POST['title_en']) . '-' . rand(10,99), trim($_POST['excerpt_en']), trim($_POST['excerpt_hi']), sanitize_html($_POST['content_en']), sanitize_html($_POST['content_hi']), $img, $alt, trim($_POST['meta_title_en']), trim($_POST['meta_desc_en']), date('Y-m-d'), (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0]);
        flash('success', 'Blog post published!');
    } elseif ($act === 'toggle_post') {
        db()->prepare('UPDATE blog_posts SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
    } elseif ($act === 'delete_post') {
        db()->prepare('DELETE FROM blog_posts WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Blog post deleted.');
    } elseif ($act === 'save_cms') {
        db()->prepare("UPDATE cms_pages SET title_en = ?, title_hi = ?, content_en = ?, content_hi = ?, meta_title_en = ?, meta_desc_en = ? WHERE page_key = ?")
            ->execute([trim($_POST['title_en']), trim($_POST['title_hi']), sanitize_html($_POST['content_en']), sanitize_html($_POST['content_hi']), trim($_POST['meta_title_en'] ?? ''), trim($_POST['meta_desc_en'] ?? ''), $_POST['page_key']]);
        flash('success', 'CMS page updated!');
    }
    redirect('admin/blog.php');
}

$cats = db()->query('SELECT * FROM blog_categories')->fetchAll();
$posts = db()->query('SELECT * FROM blog_posts ORDER BY sort_order ASC, id DESC')->fetchAll();
$cmsPages = db()->query('SELECT * FROM cms_pages')->fetchAll();
?>

<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <h5>Publish Blog Post (CKEditor 5)</h5>
  <form method="post" enctype="multipart/form-data" class="row g-3" id="blogForm">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_post">
    <div class="col-md-3"><select name="category_id" class="form-select form-select-sm"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name_en']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><input type="text" name="title_en" required placeholder="Title (EN) *" class="form-control form-control-sm"></div>
    <div class="col-md-4"><input type="text" name="title_hi" required placeholder="Title (HI) *" class="form-control form-control-sm"></div>
    <div class="col-md-1"><input type="number" name="sort_order" value="0" placeholder="Sort" class="form-control form-control-sm"></div>
    <div class="col-md-6"><input type="text" name="excerpt_en" placeholder="Excerpt (EN)" class="form-control form-control-sm"></div>
    <div class="col-md-6"><input type="text" name="excerpt_hi" placeholder="Excerpt (HI)" class="form-control form-control-sm"></div>
    <div class="col-md-6"><label class="small">Content (EN)</label><textarea name="content_en" class="ckeditor-field"></textarea></div>
    <div class="col-md-6"><label class="small">Content (HI)</label><textarea name="content_hi" class="ckeditor-field"></textarea></div>
    <div class="col-md-4"><input type="file" name="image_file" accept="image/*" class="form-control form-control-sm"></div>
    <div class="col-md-4"><input type="url" name="image_url" placeholder="Or Image URL" class="form-control form-control-sm"></div>
    <div class="col-md-4"><input type="text" name="alt_text" required placeholder="Image Alt Text *" class="form-control form-control-sm"></div>
    <div class="col-md-6"><input type="text" name="meta_title_en" placeholder="SEO Meta Title" class="form-control form-control-sm"></div>
    <div class="col-md-6"><input type="text" name="meta_desc_en" placeholder="SEO Meta Description" class="form-control form-control-sm"></div>
    <div class="col-12 d-flex justify-content-between">
      <div class="form-check"><input type="checkbox" name="is_active" value="1" checked class="form-check-input"><label class="small">Active</label></div>
      <button class="btn btn-dark btn-sm rounded-pill px-4">Publish Post</button>
    </div>
  </form>
</div>

<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <h6>All Blog Posts</h6>
  <table class="table table-sm small align-middle">
    <thead><tr><th>Title</th><th>Alt Text</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($posts as $p): ?>
        <tr>
          <td><?= e($p['title_en']) ?></td><td><?= e(img_alt($p, 'alt_text', 'title')) ?></td>
          <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_post"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm <?= $p['is_active']?'btn-success':'btn-secondary' ?>"><?= $p['is_active']?'Active':'Off' ?></button></form></td>
          <td><form method="post" onsubmit="return confirm('Delete?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_post"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card border-0 rounded-4 shadow-sm p-4">
  <h5 class="mb-3">Edit About Us CMS Sections</h5>
  <?php foreach ($cmsPages as $cp): ?>
    <form method="post" class="border rounded-4 p-3 mb-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_cms"><input type="hidden" name="page_key" value="<?= e($cp['page_key']) ?>">
      <div class="row g-2 mb-2">
        <div class="col-md-6"><input type="text" name="title_en" value="<?= e($cp['title_en']) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-6"><input type="text" name="title_hi" value="<?= e($cp['title_hi']) ?>" class="form-control form-control-sm"></div>
        <div class="col-md-6"><textarea name="content_en" class="ckeditor-field"><?= e($cp['content_en']) ?></textarea></div>
        <div class="col-md-6"><textarea name="content_hi" class="ckeditor-field"><?= e($cp['content_hi']) ?></textarea></div>
        <div class="col-md-6"><input type="text" name="meta_title_en" value="<?= e($cp['meta_title_en'] ?? '') ?>" placeholder="Meta Title" class="form-control form-control-sm"></div>
        <div class="col-md-6"><input type="text" name="meta_desc_en" value="<?= e($cp['meta_desc_en'] ?? '') ?>" placeholder="Meta Description" class="form-control form-control-sm"></div>
      </div>
      <button class="btn btn-sm btn-dark rounded-pill">Save <?= e($cp['page_key']) ?></button>
    </form>
  <?php endforeach; ?>
</div>

<script>
const ckList = [];
document.querySelectorAll('.ckeditor-field').forEach(el => ClassicEditor.create(el).then(ed => ckList.push(ed)).catch(()=>{}));
document.getElementById('blogForm').addEventListener('submit', (e) => {
  for (const ed of ckList) {
    const doc = new DOMParser().parseFromString(ed.getData(), 'text/html');
    for (const img of doc.querySelectorAll('img')) {
      if (!img.getAttribute('alt') || !img.getAttribute('alt').trim()) {
        e.preventDefault();
        alert('CKEditor images require an Alt Text before saving.');
        return;
      }
    }
  }
});
</script>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
