<?php
$seoPageKey = 'about';
require_once __DIR__ . '/includes/header.php';

$rows = db()->query('SELECT * FROM cms_pages')->fetchAll();
$cms = [];
foreach ($rows as $r) {
    $cms[$r['page_key']] = $r;
}
$story = $cms['about_story'] ?? ['title_en' => 'Our Story', 'title_hi' => 'हमारी कहानी', 'content_en' => '', 'content_hi' => ''];
$owner = $cms['about_owner'] ?? ['title_en' => 'Founder Message', 'title_hi' => 'संस्थापक का संदेश', 'content_en' => '', 'content_hi' => ''];
$mission = $cms['about_mission'] ?? ['title_en' => 'Mission & Vision', 'title_hi' => 'मिशन और विज़न', 'content_en' => '', 'content_hi' => ''];
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Est. 2016</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_about')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row align-items-center g-5 mb-5">
      <div class="col-lg-6">
        <img src="https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=900&q=80" loading="lazy" class="img-fluid rounded-4 shadow-lg" alt="Lumière Luxe Salon & Spa interior studio">
      </div>
      <div class="col-lg-6">
        <span class="section-eyebrow">Heritage</span>
        <h2 class="font-serif display-6 mb-3"><?= e(field($story, 'title')) ?></h2>
        <div class="text-muted"><?= sanitize_html(field($story, 'content')) ?></div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-md-6">
        <div class="luxe-card p-4 p-lg-5">
          <span class="section-eyebrow">Leadership</span>
          <h3 class="font-serif mb-3"><?= e(field($owner, 'title')) ?></h3>
          <div><?= sanitize_html(field($owner, 'content')) ?></div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="luxe-card p-4 p-lg-5 bg-sand">
          <span class="section-eyebrow">Purpose</span>
          <h3 class="font-serif mb-3"><?= e(field($mission, 'title')) ?></h3>
          <div><?= sanitize_html(field($mission, 'content')) ?></div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
