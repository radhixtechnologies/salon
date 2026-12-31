<?php
$pageTitle = 'Photo Gallery — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$photos = db()->query("SELECT * FROM gallery_items WHERE is_active = 1 AND media_type = 'photo' ORDER BY id DESC")->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Visual Portfolio</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_photos')) ?></h1>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
      <button class="btn btn-sm rounded-pill btn-luxury active" data-gallery-filter="all">All</button>
      <button class="btn btn-sm rounded-pill btn-outline-dark" data-gallery-filter="before_after">Before / After</button>
      <button class="btn btn-sm rounded-pill btn-outline-dark" data-gallery-filter="bridal">Bridal Looks</button>
      <button class="btn btn-sm rounded-pill btn-outline-dark" data-gallery-filter="hair">Hair Styles</button>
      <button class="btn btn-sm rounded-pill btn-outline-dark" data-gallery-filter="nails">Nails &amp; Skin</button>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($photos as $item): ?>
        <div class="col-sm-6 col-lg-4" data-gallery-cat="<?= e($item['category']) ?>">
          <div class="luxe-card">
            <a href="#" data-lightbox-src="<?= e(media_url($item['image_path'])) ?>" data-lightbox-title="<?= e(field($item, 'title')) ?>">
              <img src="<?= e(media_url($item['image_path'])) ?>" loading="lazy" class="w-100" style="height:290px;object-fit:cover;" alt="<?= e(img_alt($item, 'alt_text', 'title')) ?>">
            </a>
            <div class="p-3 d-flex justify-content-between align-items-center">
              <span class="fw-semibold small"><?= e(field($item, 'title')) ?></span>
              <span class="badge bg-sand text-dark text-uppercase"><?= e(str_replace('_', ' ', $item['category'])) ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
