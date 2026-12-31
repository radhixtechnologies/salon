<?php
$seoPageKey = 'services';
require_once __DIR__ . '/includes/header.php';

$catSlug = trim($_GET['category'] ?? '');
$categories = db()->query('SELECT * FROM service_categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

if ($catSlug !== '') {
    $stmt = db()->prepare('SELECT s.*, c.name_en AS cat_en, c.name_hi AS cat_hi, c.slug AS cat_slug FROM services s JOIN service_categories c ON s.category_id = c.id WHERE s.is_active = 1 AND c.slug = ? ORDER BY s.sort_order ASC, s.id ASC');
    $stmt->execute([$catSlug]);
} else {
    $stmt = db()->query('SELECT s.*, c.name_en AS cat_en, c.name_hi AS cat_hi, c.slug AS cat_slug FROM services s JOIN service_categories c ON s.category_id = c.id WHERE s.is_active = 1 ORDER BY c.sort_order ASC, s.sort_order ASC');
}
$services = $stmt->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Bespoke Rituals</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_services')) ?></h1>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
      <a href="<?= e(url('services.php')) ?>" class="btn btn-sm rounded-pill <?= $catSlug === '' ? 'btn-luxury' : 'btn-outline-dark' ?>">All</a>
      <?php foreach ($categories as $cat): ?>
        <a href="<?= e(url('services.php?category=' . $cat['slug'])) ?>" class="btn btn-sm rounded-pill <?= $catSlug === $cat['slug'] ? 'btn-luxury' : 'btn-outline-dark' ?>">
          <?= e(field($cat, 'name')) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($services as $srv): ?>
        <div class="col-md-6 col-lg-4">
          <div class="luxe-card d-flex flex-column">
            <img src="<?= e(media_url($srv['image'])) ?>" loading="lazy" class="card-img-top" alt="<?= e(img_alt($srv)) ?>">
            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="d-flex justify-content-between small mb-1">
                <span class="text-rose fw-semibold"><?= e(current_lang() === 'hi' ? $srv['cat_hi'] : $srv['cat_en']) ?></span>
                <span class="text-muted"><i class="bi bi-clock"></i> <?= (int)$srv['duration_minutes'] ?> <?= e(t('mins')) ?></span>
              </div>
              <h4 class="font-serif"><a href="<?= e(url('service.php?slug=' . $srv['slug'])) ?>" class="text-dark text-decoration-none"><?= e(field($srv, 'name')) ?></a></h4>
              <p class="small text-muted flex-grow-1"><?= e(field($srv, 'short_desc')) ?></p>
              <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <div>
                  <?php if (!empty($srv['discount_price'])): ?>
                    <span class="text-decoration-line-through text-muted small me-1"><?= money($srv['price']) ?></span>
                    <span class="fw-bold fs-5 text-rose"><?= money($srv['discount_price']) ?></span>
                  <?php else: ?>
                    <span class="fw-bold fs-5"><?= money($srv['price']) ?></span>
                  <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                  <a href="<?= e(url('service.php?slug=' . $srv['slug'])) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Details</a>
                  <a href="<?= e(url('book.php?service_id=' . (int)$srv['id'])) ?>" class="btn btn-luxury btn-sm"><?= e(t('nav_book_now')) ?></a>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
