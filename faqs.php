<?php
$pageTitle = 'FAQs — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$faqs = db()->query('SELECT * FROM faqs WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$faqSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(fn($f) => [
        '@type' => 'Question',
        'name' => field($f, 'question'),
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => field($f, 'answer')],
    ], $faqs),
];
?>
<script type="application/ld+json"><?= json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Good to Know</span>
    <h1 class="display-4 font-serif"><?= e(t('faqs')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container" style="max-width:850px;">
    <div class="accordion" id="faqPageAcc">
      <?php foreach ($faqs as $idx => $fq): ?>
        <div class="accordion-item border-0 mb-3 rounded-4 shadow-sm overflow-hidden">
          <h2 class="accordion-header">
            <button class="accordion-button <?= $idx > 0 ? 'collapsed' : '' ?> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#fq<?= $idx ?>">
              <span class="badge bg-sand text-dark me-3"><?= e($fq['category']) ?></span>
              <?= e(field($fq, 'question')) ?>
            </button>
          </h2>
          <div id="fq<?= $idx ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#faqPageAcc">
            <div class="accordion-body text-muted"><?= e(field($fq, 'answer')) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
