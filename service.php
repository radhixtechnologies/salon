<?php
require_once __DIR__ . '/config/app.php';
$slug = trim($_GET['slug'] ?? '');
$stmt = db()->prepare('SELECT s.*, c.name_en AS cat_en, c.name_hi AS cat_hi, c.slug AS cat_slug FROM services s JOIN service_categories c ON s.category_id = c.id WHERE s.slug = ? AND s.is_active = 1');
$stmt->execute([$slug]);
$service = $stmt->fetch();
if (!$service) {
    redirect('services.php');
}
$pageTitle = field($service, 'name') . ' — Lumière Luxe Salon';
$metaDesc = field($service, 'short_desc') ?: field($service, 'name');
$ogImage = media_url($service['image']);
require_once __DIR__ . '/includes/header.php';

$benefits = array_filter(explode('|', field($service, 'benefits')));
$faqs = json_decode((string)$service['faqs_json'], true) ?: [];
?>

<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'name' => $service['name_en'],
    'description' => $service['short_desc_en'],
    'provider' => ['@type' => 'BeautySalon', 'name' => 'Lumière Luxe Salon & Spa'],
    'offers' => ['@type' => 'Offer', 'priceCurrency' => 'INR', 'price' => (float)($service['discount_price'] ?: $service['price'])],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
</script>

<section class="section-pad">
  <div class="container">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('services.php')) ?>"><?= e(t('nav_services')) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('services.php?category=' . $service['cat_slug'])) ?>"><?= e(current_lang() === 'hi' ? $service['cat_hi'] : $service['cat_en']) ?></a></li>
        <li class="breadcrumb-item active"><?= e(field($service, 'name')) ?></li>
      </ol>
    </nav>

    <div class="row g-5 align-items-start">
      <div class="col-lg-6">
        <img src="<?= e(media_url($service['image'])) ?>" loading="lazy" class="img-fluid rounded-4 shadow-lg w-100" style="max-height:480px;object-fit:cover;" alt="<?= e(img_alt($service)) ?>">
      </div>
      <div class="col-lg-6">
        <span class="section-eyebrow"><?= e(current_lang() === 'hi' ? $service['cat_hi'] : $service['cat_en']) ?></span>
        <h1 class="display-5 font-serif mb-3"><?= e(field($service, 'name')) ?></h1>

        <div class="d-flex flex-wrap gap-3 mb-4">
          <div class="bg-sand px-4 py-2 rounded-pill">
            <small class="text-muted d-block"><?= e(t('duration')) ?></small>
            <strong><?= (int)$service['duration_minutes'] ?> <?= e(t('mins')) ?></strong>
          </div>
          <div class="bg-sand px-4 py-2 rounded-pill">
            <small class="text-muted d-block"><?= e(t('price')) ?></small>
            <strong class="text-rose fs-5"><?= money($service['discount_price'] ?: $service['price']) ?></strong>
          </div>
        </div>

        <div class="mb-4"><?= sanitize_html(field($service, 'description')) ?></div>

        <?php if ($benefits): ?>
          <h5 class="font-serif mb-2"><?= e(t('benefits')) ?></h5>
          <ul class="list-unstyled d-grid gap-2 mb-4">
            <?php foreach ($benefits as $b): ?>
              <li><i class="bi bi-check-circle-fill text-gold me-2"></i><?= e(trim($b)) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <a href="<?= e(url('book.php?service_id=' . (int)$service['id'])) ?>" class="btn btn-luxury btn-lg px-5">
          <i class="bi bi-calendar2-check me-2"></i><?= e(t('book_this_service')) ?>
        </a>
      </div>
    </div>

    <?php if ($faqs): ?>
      <div class="mt-5 pt-4 border-top">
        <h3 class="font-serif mb-3"><?= e(t('faqs')) ?></h3>
        <div class="accordion" id="srvFaq">
          <?php foreach ($faqs as $i => $fq): ?>
            <div class="accordion-item rounded-3 mb-2 border">
              <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sf<?= $i ?>"><?= e($fq['q'] ?? '') ?></button>
              </h2>
              <div id="sf<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#srvFaq">
                <div class="accordion-body"><?= e($fq['a'] ?? '') ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
