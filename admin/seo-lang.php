<?php
$adminTitle = 'SEO Meta & Language Texts';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'save_seo') {
        $ogImg = handle_upload($_FILES['og_file'] ?? [], 'seo') ?: trim($_POST['og_image'] ?? '');
        db()->prepare("INSERT INTO seo_meta (page_key, meta_title_en, meta_title_hi, meta_desc_en, meta_desc_hi, og_image, schema_type) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE meta_title_en=VALUES(meta_title_en), meta_title_hi=VALUES(meta_title_hi), meta_desc_en=VALUES(meta_desc_en), meta_desc_hi=VALUES(meta_desc_hi), og_image=VALUES(og_image), schema_type=VALUES(schema_type)")
            ->execute([trim($_POST['page_key']), trim($_POST['meta_title_en']), trim($_POST['meta_title_hi']), trim($_POST['meta_desc_en']), trim($_POST['meta_desc_hi']), $ogImg, trim($_POST['schema_type'])]);
        flash('success', 'SEO meta saved.');
    } elseif ($act === 'save_lang') {
        $enStrings = require ROOT_PATH . '/lang/en.php';
        $hiStrings = require ROOT_PATH . '/lang/hi.php';
        foreach ((array)($_POST['en'] ?? []) as $k => $v) {
            if (isset($enStrings[$k])) $enStrings[$k] = (string)$v;
        }
        foreach ((array)($_POST['hi'] ?? []) as $k => $v) {
            if (isset($hiStrings[$k])) $hiStrings[$k] = (string)$v;
        }
        file_put_contents(ROOT_PATH . '/lang/en.php', "<?php\nreturn " . var_export($enStrings, true) . ";\n");
        file_put_contents(ROOT_PATH . '/lang/hi.php', "<?php\nreturn " . var_export($hiStrings, true) . ";\n");
        flash('success', 'Language texts updated!');
    }
    redirect('admin/seo-lang.php');
}

$seoRows = db()->query('SELECT * FROM seo_meta ORDER BY id ASC')->fetchAll();
$enStrings = require ROOT_PATH . '/lang/en.php';
$hiStrings = require ROOT_PATH . '/lang/hi.php';
?>

<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <h5>SEO Meta &amp; Open Graph per Page</h5>
  <?php foreach ($seoRows as $sr): ?>
    <form method="post" enctype="multipart/form-data" class="border rounded-3 p-3 mb-3 row g-2">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_seo"><input type="hidden" name="page_key" value="<?= e($sr['page_key']) ?>">
      <div class="col-12"><strong>Page: <code><?= e($sr['page_key']) ?></code></strong></div>
      <div class="col-md-6"><input type="text" name="meta_title_en" value="<?= e($sr['meta_title_en']) ?>" placeholder="Meta Title EN" class="form-control form-control-sm"></div>
      <div class="col-md-6"><input type="text" name="meta_title_hi" value="<?= e($sr['meta_title_hi']) ?>" placeholder="Meta Title HI" class="form-control form-control-sm"></div>
      <div class="col-md-6"><input type="text" name="meta_desc_en" value="<?= e($sr['meta_desc_en']) ?>" placeholder="Meta Desc EN" class="form-control form-control-sm"></div>
      <div class="col-md-6"><input type="text" name="meta_desc_hi" value="<?= e($sr['meta_desc_hi']) ?>" placeholder="Meta Desc HI" class="form-control form-control-sm"></div>
      <div class="col-md-4"><input type="text" name="og_image" value="<?= e($sr['og_image'] ?? '') ?>" placeholder="OG Image URL" class="form-control form-control-sm"></div>
      <div class="col-md-4"><input type="file" name="og_file" accept="image/*" class="form-control form-control-sm"></div>
      <div class="col-md-2"><input type="text" name="schema_type" value="<?= e($sr['schema_type']) ?>" class="form-control form-control-sm"></div>
      <div class="col-md-2"><button class="btn btn-dark btn-sm w-100">Save SEO</button></div>
    </form>
  <?php endforeach; ?>
</div>

<div class="card border-0 rounded-4 shadow-sm p-4">
  <h5>Language Texts Editor (EN / हिंदी)</h5>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_lang">
    <div style="max-height:420px;overflow-y:auto;">
      <table class="table table-sm small">
        <thead><tr><th>Key</th><th>English</th><th>Hindi</th></tr></thead>
        <tbody>
          <?php foreach ($enStrings as $k => $v): ?>
            <tr>
              <td><code><?= e($k) ?></code></td>
              <td><input type="text" name="en[<?= e($k) ?>]" value="<?= e($v) ?>" class="form-control form-control-sm"></td>
              <td><input type="text" name="hi[<?= e($k) ?>]" value="<?= e($hiStrings[$k] ?? '') ?>" class="form-control form-control-sm"></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <button class="btn btn-dark btn-sm rounded-pill px-4 mt-3">Save Language Files</button>
  </form>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
