<?php
require_once __DIR__ . '/config/app.php';
$slug = trim($_GET['slug'] ?? '');
$stmt = db()->prepare('SELECT * FROM branches WHERE slug = ? AND is_active = 1');
$stmt->execute([$slug]);
$branch = $stmt->fetch();
if (!$branch) {
    redirect('contact.php');
}

$pageTitle = ($branch['meta_title_en'] ?: field($branch, 'name')) . ' — Lumière Luxe Salon';
$metaDesc = $branch['meta_desc_en'] ?: ('Visit Lumière Luxe Salon at ' . field($branch, 'address') . '. Book hair, skin, bridal & spa appointments online.');
$ogImage = media_url($branch['image']);
require_once __DIR__ . '/includes/header.php';

$stylists = db()->prepare('SELECT * FROM stylists WHERE branch_id = ? AND is_active = 1 ORDER BY sort_order ASC');
$stylists->execute([$branch['id']]);
$stylists = $stylists->fetchAll();

$services = db()->query('SELECT * FROM services WHERE is_active = 1 AND is_popular = 1 ORDER BY sort_order ASC LIMIT 6')->fetchAll();
?>

<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'LocalBusiness',
    'name' => $branch['name_en'],
    'image' => media_url($branch['image']),
    'telephone' => $branch['phone'],
    'email' => $branch['email'],
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $branch['address_en'], 'addressCountry' => 'IN'],
    'openingHours' => $branch['timing_en'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
</script>

<section class="py-5 bg-sand">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-6">
        <span class="section-eyebrow">Luxury Studio</span>
        <h1 class="display-5 font-serif mb-3"><?= e(field($branch, 'name')) ?></h1>
        <p class="text-muted mb-2"><i class="bi bi-geo-alt text-rose me-1"></i> <?= e(field($branch, 'address')) ?></p>
        <p class="mb-2"><i class="bi bi-clock text-gold me-1"></i> <?= e(field($branch, 'timing')) ?></p>
        <p class="mb-4"><i class="bi bi-telephone me-1"></i> <a href="tel:<?= e(preg_replace('/\s+/', '', $branch['phone'])) ?>" class="text-dark fw-semibold"><?= e($branch['phone']) ?></a></p>
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= e(url('book.php?branch_id=' . (int)$branch['id'])) ?>" class="btn btn-luxury px-4"><?= e(t('nav_book_now')) ?></a>
          <a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $branch['whatsapp'])) ?>?text=<?= urlencode('Hello ' . $branch['name_en'] . ', I would like to book an appointment.') ?>" target="_blank" class="btn btn-success rounded-pill px-4"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a>
          <?php if (!empty($branch['map_link'])): ?>
            <a href="<?= e($branch['map_link']) ?>" target="_blank" class="btn btn-outline-dark rounded-pill px-4"><i class="bi bi-map me-1"></i> Directions</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-6">
        <img src="<?= e(media_url($branch['image'])) ?>" loading="lazy" class="img-fluid rounded-4 shadow-lg w-100" style="max-height:380px;object-fit:cover;" alt="<?= e(img_alt($branch)) ?>">
      </div>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <h2 class="font-serif mb-4">Stylists at This Studio</h2>
    <div class="row g-4 mb-5">
      <?php foreach ($stylists as $st): ?>
        <div class="col-md-3 col-sm-6">
          <div class="luxe-card p-3 text-center">
            <img src="<?= e(media_url($st['photo'])) ?>" loading="lazy" class="rounded-4 w-100 mb-3" style="height:240px;object-fit:cover;" alt="<?= e(img_alt($st)) ?>">
            <h5 class="font-serif mb-1"><?= e($st['name']) ?></h5>
            <p class="small text-rose mb-2"><?= e(field($st, 'role')) ?></p>
            <a href="<?= e(url('book.php?branch_id=' . (int)$branch['id'] . '&stylist_id=' . (int)$st['id'])) ?>" class="btn btn-outline-luxury btn-sm w-100"><?= e(t('book_with_stylist')) ?></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <h2 class="font-serif mb-4">Popular Services Available</h2>
    <div class="row g-4">
      <?php foreach ($services as $srv): ?>
        <div class="col-md-4">
          <div class="luxe-card p-4">
            <h5 class="font-serif"><?= e(field($srv, 'name')) ?></h5>
            <p class="small text-muted"><?= e(field($srv, 'short_desc')) ?></p>
            <div class="d-flex justify-content-between align-items-center">
              <strong class="text-rose"><?= money($srv['discount_price'] ?: $srv['price']) ?></strong>
              <a href="<?= e(url('book.php?branch_id=' . (int)$branch['id'] . '&service_id=' . (int)$srv['id'])) ?>" class="btn btn-luxury btn-sm"><?= e(t('nav_book_now')) ?></a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
