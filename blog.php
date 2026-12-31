<?php
$pageTitle = 'Beauty Journal & Blog — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$catSlug = trim($_GET['category'] ?? '');
$cats = db()->query('SELECT * FROM blog_categories ORDER BY id ASC')->fetchAll();

if ($catSlug !== '') {
    $stmt = db()->prepare('SELECT p.*, c.name_en AS cat_en, c.name_hi AS cat_hi FROM blog_posts p JOIN blog_categories c ON p.category_id = c.id WHERE p.is_active = 1 AND c.slug = ? ORDER BY p.published_at DESC');
    $stmt->execute([$catSlug]);
} else {
    $stmt = db()->query('SELECT p.*, c.name_en AS cat_en, c.name_hi AS cat_hi FROM blog_posts p JOIN blog_categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.published_at DESC');
}
$posts = $stmt->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Editorial Tips</span>
    <h1 class="display-4 font-serif"><?= e(t('blog_title')) ?></h1>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
      <a href="<?= e(url('blog.php')) ?>" class="btn btn-sm rounded-pill <?= $catSlug === '' ? 'btn-luxury' : 'btn-outline-dark' ?>">All</a>
      <?php foreach ($cats as $c): ?>
        <a href="<?= e(url('blog.php?category=' . $c['slug'])) ?>" class="btn btn-sm rounded-pill <?= $catSlug === $c['slug'] ? 'btn-luxury' : 'btn-outline-dark' ?>"><?= e(field($c, 'name')) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($posts as $post): ?>
        <div class="col-md-4">
          <div class="luxe-card d-flex flex-column">
            <img src="<?= e(media_url($post['image'])) ?>" loading="lazy" class="card-img-top" alt="<?= e(img_alt($post, 'alt_text', 'title')) ?>">
            <div class="p-4 d-flex flex-column flex-grow-1">
              <span class="small text-rose fw-semibold"><?= e(current_lang() === 'hi' ? $post['cat_hi'] : $post['cat_en']) ?> &bull; <?= e($post['published_at']) ?></span>
              <h4 class="font-serif mt-2"><a href="<?= e(url('blog/' . $post['slug'])) ?>" class="text-dark text-decoration-none"><?= e(field($post, 'title')) ?></a></h4>
              <p class="small text-muted flex-grow-1"><?= e(field($post, 'excerpt')) ?></p>
              <a href="<?= e(url('blog/' . $post['slug'])) ?>" class="btn btn-outline-luxury btn-sm align-self-start">Read More</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
