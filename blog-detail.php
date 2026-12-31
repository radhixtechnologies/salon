<?php
require_once __DIR__ . '/config/app.php';
$slug = trim($_GET['slug'] ?? '');
$stmt = db()->prepare('SELECT p.*, c.name_en AS cat_en, c.name_hi AS cat_hi FROM blog_posts p JOIN blog_categories c ON p.category_id = c.id WHERE p.slug = ? AND p.is_active = 1');
$stmt->execute([$slug]);
$post = $stmt->fetch();
if (!$post) {
    redirect('blog.php');
}
$pageTitle = field($post, 'title') . ' — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-pad">
  <div class="container" style="max-width:860px;">
    <a href="<?= e(url('blog.php')) ?>" class="text-decoration-none text-muted small">&larr; Back to Journal</a>
    <div class="mt-3 mb-4">
      <span class="badge bg-sand text-dark"><?= e(current_lang() === 'hi' ? $post['cat_hi'] : $post['cat_en']) ?></span>
      <span class="text-muted small ms-2"><?= e($post['published_at']) ?> &bull; <?= e($post['author']) ?></span>
    </div>
    <h1 class="display-5 font-serif mb-4"><?= e(field($post, 'title')) ?></h1>
    <img src="<?= e(media_url($post['image'])) ?>" loading="lazy" class="img-fluid rounded-4 shadow mb-4 w-100" style="max-height:420px;object-fit:cover;" alt="<?= e(img_alt($post, 'alt_text', 'title')) ?>">
    <div class="fs-6 lh-lg"><?= sanitize_html(field($post, 'content')) ?></div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
