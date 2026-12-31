<?php
$pageTitle = 'Packages & Offers — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$type = trim($_GET['type'] ?? '');
if (in_array($type, ['bridal', 'combo', 'festival'], true)) {
    $stmt = db()->prepare('SELECT * FROM packages WHERE is_active = 1 AND package_type = ? ORDER BY id DESC');
    $stmt->execute([$type]);
} else {
    $stmt = db()->query('SELECT * FROM packages WHERE is_active = 1 ORDER BY id DESC');
}
$packages = $stmt->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Curated Savings</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_packages')) ?></h1>
    <div class="d-flex justify-content-center gap-2 mt-4">
      <a href="<?= e(url('packages.php')) ?>" class="btn btn-sm rounded-pill <?= $type === '' ? 'btn-luxury' : 'btn-outline-dark' ?>">All</a>
      <a href="<?= e(url('packages.php?type=bridal')) ?>" class="btn btn-sm rounded-pill <?= $type === 'bridal' ? 'btn-luxury' : 'btn-outline-dark' ?>">Bridal</a>
      <a href="<?= e(url('packages.php?type=combo')) ?>" class="btn btn-sm rounded-pill <?= $type === 'combo' ? 'btn-luxury' : 'btn-outline-dark' ?>">Combo Deals</a>
      <a href="<?= e(url('packages.php?type=festival')) ?>" class="btn btn-sm rounded-pill <?= $type === 'festival' ? 'btn-luxury' : 'btn-outline-dark' ?>">Festival Offers</a>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($packages as $pkg): ?>
        <div class="col-lg-4 col-md-6">
          <div class="luxe-card d-flex flex-column">
            <img src="<?= e(media_url($pkg['image'])) ?>" loading="lazy" class="card-img-top" alt="<?= e(img_alt($pkg, 'alt_text', 'title')) ?>">
            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-sand text-dark text-uppercase"><?= e($pkg['package_type']) ?></span>
                <?php if (!empty($pkg['valid_to'])): ?>
                  <small class="text-muted"><?= e(t('valid_till')) ?>: <?= e($pkg['valid_to']) ?></small>
                <?php endif; ?>
              </div>
              <h4 class="font-serif"><?= e(field($pkg, 'title')) ?></h4>
              <div class="small text-muted mb-3"><?= field($pkg, 'description') ?></div>
              <ul class="list-unstyled small mb-4 flex-grow-1">
                <?php foreach (array_filter(explode('|', field($pkg, 'included_services'))) as $inc): ?>
                  <li><i class="bi bi-check2 text-gold me-1"></i> <?= e(trim($inc)) ?></li>
                <?php endforeach; ?>
              </ul>
              <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <div>
                  <span class="text-decoration-line-through text-muted small d-block"><?= money($pkg['original_price']) ?></span>
                  <span class="fs-4 fw-bold text-rose"><?= money($pkg['offer_price']) ?></span>
                </div>
                <a href="<?= e(url('book.php')) ?>" class="btn btn-luxury"><?= e(t('nav_book_now')) ?></a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
