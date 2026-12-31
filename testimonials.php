<?php
$pageTitle = 'Testimonials & Google Reviews — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$testimonials = db()->query('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY sort_order ASC, id DESC')->fetchAll();
$reviewSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'BeautySalon',
    'name' => 'Lumière Luxe Salon & Spa',
    'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => '4.9', 'reviewCount' => max(1, count($testimonials))],
    'review' => array_map(fn($tm) => [
        '@type' => 'Review',
        'author' => ['@type' => 'Person', 'name' => $tm['customer_name']],
        'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$tm['rating'], 'bestRating' => 5],
        'reviewBody' => field($tm, 'review'),
    ], $testimonials),
];
?>
<script type="application/ld+json"><?= json_encode($reviewSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="badge bg-white text-dark rounded-pill px-3 py-2 mb-2 shadow-sm"><?= e(t('google_reviews_badge')) ?></span>
    <h1 class="display-4 font-serif"><?= e(t('testimonials_title')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($testimonials as $tm): ?>
        <div class="col-md-4">
          <div class="luxe-card p-4">
            <div class="text-gold mb-2"><?= str_repeat('★', (int)$tm['rating']) ?></div>
            <p class="fst-italic mb-3">"<?= e(field($tm, 'review')) ?>"</p>
            <div class="border-top pt-3 d-flex justify-content-between align-items-center small">
              <div>
                <strong class="d-block"><?= e($tm['customer_name']) ?></strong>
                <span class="text-muted"><?= e($tm['service_name']) ?></span>
              </div>
              <span class="badge bg-sand text-dark text-uppercase"><?= e($tm['source']) ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
