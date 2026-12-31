<?php
$pageTitle = 'Video Gallery & Reels — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$videos = db()->query("SELECT * FROM gallery_items WHERE is_active = 1 AND media_type = 'video' ORDER BY id DESC")->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Reels &amp; Tutorials</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_videos')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($videos as $vid): ?>
        <div class="col-md-6">
          <div class="luxe-card overflow-hidden">
            <div class="ratio ratio-16x9 bg-dark">
              <?php if ($vid['video_source'] === 'upload'): ?>
                <video controls src="<?= e(media_url($vid['video_url'])) ?>"></video>
              <?php else: ?>
                <iframe src="<?= e($vid['video_url']) ?>" allowfullscreen loading="lazy"></iframe>
              <?php endif; ?>
            </div>
            <div class="p-3 d-flex justify-content-between align-items-center">
              <h5 class="font-serif mb-0"><?= e(field($vid, 'title')) ?></h5>
              <span class="badge bg-sand text-dark text-uppercase"><?= e($vid['category']) ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
