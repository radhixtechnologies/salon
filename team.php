<?php
$pageTitle = 'Our Team — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$stylists = db()->query('SELECT st.*, b.name_en AS branch_en, b.name_hi AS branch_hi FROM stylists st JOIN branches b ON st.branch_id = b.id WHERE st.is_active = 1 ORDER BY st.sort_order ASC')->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Master Artisans</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_team')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($stylists as $st): ?>
        <div class="col-md-6 col-lg-3">
          <div class="luxe-card d-flex flex-column p-3 text-center">
            <img src="<?= e(media_url($st['photo'])) ?>" loading="lazy" class="rounded-4 w-100 mb-3" style="height:280px;object-fit:cover;" alt="<?= e(img_alt($st)) ?>">
            <h4 class="font-serif mb-1"><?= e($st['name']) ?></h4>
            <p class="small text-rose fw-semibold mb-2"><?= e(field($st, 'role')) ?></p>
            <p class="small mb-1"><strong><?= e(t('experience')) ?>:</strong> <?= (int)$st['experience_years'] ?>+ <?= e(t('years')) ?></p>
            <p class="small mb-1"><strong><?= e(t('speciality')) ?>:</strong> <?= e(field($st, 'speciality')) ?></p>
            <p class="small text-muted mb-3"><strong><?= e(t('branch')) ?>:</strong> <?= e(current_lang() === 'hi' ? $st['branch_hi'] : $st['branch_en']) ?></p>
            <p class="small text-muted flex-grow-1"><?= e(field($st, 'bio')) ?></p>
            <a href="<?= e(url('book.php?stylist_id=' . (int)$st['id'] . '&branch_id=' . (int)$st['branch_id'])) ?>" class="btn btn-luxury btn-sm w-100 mt-2">
              <?= e(t('book_with_stylist')) ?>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
