<?php
$seoPageKey = 'home';
require_once __DIR__ . '/includes/header.php';

$sliders = db()->query('SELECT * FROM sliders WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
$packages = db()->query('SELECT * FROM packages WHERE is_active = 1 AND is_featured = 1 ORDER BY sort_order ASC, id DESC LIMIT 3')->fetchAll();
$popularServices = db()->query('SELECT s.*, c.name_en AS cat_en, c.name_hi AS cat_hi FROM services s JOIN service_categories c ON s.category_id = c.id WHERE s.is_active = 1 AND s.is_popular = 1 ORDER BY s.sort_order ASC, s.id ASC LIMIT 6')->fetchAll();
$team = db()->query('SELECT st.*, b.name_en AS branch_en, b.name_hi AS branch_hi FROM stylists st JOIN branches b ON st.branch_id = b.id WHERE st.is_active = 1 ORDER BY st.sort_order ASC LIMIT 4')->fetchAll();
$beforeAfter = db()->query("SELECT * FROM gallery_items WHERE is_active = 1 AND category = 'before_after' AND before_image IS NOT NULL LIMIT 1")->fetch();
$testimonials = db()->query('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY sort_order ASC, id DESC LIMIT 3')->fetchAll();
$posts = db()->query('SELECT p.*, c.name_en AS cat_en, c.name_hi AS cat_hi FROM blog_posts p JOIN blog_categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.published_at DESC LIMIT 3')->fetchAll();
$faqs = db()->query('SELECT * FROM faqs WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 4')->fetchAll();
$branches = db()->query('SELECT * FROM branches WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$igImgs = array_filter(explode('|', get_setting('instagram_feed_images')));
$igHandle = get_setting('instagram_handle', '@LumiereLuxe');
?>

<!-- 1. DYNAMIC HERO SLIDER -->
<section class="hero-section">
  <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">
    <div class="carousel-inner">
      <?php foreach ($sliders as $idx => $sl): ?>
        <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
          <div class="hero-slide" style="background-image:url('<?= e(media_url($sl['image'])) ?>')" role="img" aria-label="<?= e(img_alt($sl, 'alt_text', 'title')) ?>">
            <div class="container">
              <div class="hero-content">
                <?php if (!empty(field($sl, 'badge'))): ?>
                  <span class="hero-badge"><?= e(field($sl, 'badge')) ?></span>
                <?php endif; ?>
                <h1 class="hero-title font-serif"><?= e(field($sl, 'title')) ?></h1>
                <p class="lead opacity-90 mb-4"><?= e(field($sl, 'subtitle')) ?></p>
                <div class="d-flex flex-wrap gap-3">
                  <a href="<?= e(url($sl['button_link'] ?: 'book.php')) ?>" class="btn btn-luxury btn-lg px-4"><?= e(field($sl, 'button_text')) ?></a>
                  <a href="<?= e(url('services.php')) ?>" class="btn btn-outline-light rounded-pill btn-lg px-4"><?= e(t('view_all_services')) ?></a>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" aria-label="Previous Slide"><span class="carousel-control-prev-icon"></span></button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" aria-label="Next Slide"><span class="carousel-control-next-icon"></span></button>
  </div>
</section>

<!-- 2. CURRENT OFFERS & PACKAGES -->
<section class="section-pad">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4" data-reveal>
      <div>
        <span class="section-eyebrow">Curated Indulgences</span>
        <h2 class="section-heading font-serif mb-0"><?= e(t('current_offers')) ?></h2>
      </div>
      <a href="<?= e(url('packages.php')) ?>" class="btn btn-outline-luxury btn-sm d-none d-md-inline-block"><?= e(t('nav_packages')) ?></a>
    </div>
    <div class="row g-4">
      <?php foreach ($packages as $pkg): ?>
        <div class="col-md-4" data-reveal>
          <div class="luxe-card d-flex flex-column">
            <img src="<?= e(media_url($pkg['image'])) ?>" loading="lazy" class="card-img-top" alt="<?= e(img_alt($pkg, 'alt_text', 'title')) ?>">
            <div class="p-4 d-flex flex-column flex-grow-1">
              <span class="badge bg-sand text-dark align-self-start mb-2 text-uppercase"><?= e($pkg['package_type']) ?></span>
              <h4 class="font-serif"><?= e(field($pkg, 'title')) ?></h4>
              <p class="small text-muted flex-grow-1"><?= e(str_replace('|', ' • ', field($pkg, 'included_services'))) ?></p>
              <div class="d-flex align-items-center justify-content-between mt-3">
                <div>
                  <span class="text-decoration-line-through text-muted small me-1"><?= money($pkg['original_price']) ?></span>
                  <span class="fs-5 fw-bold text-rose"><?= money($pkg['offer_price']) ?></span>
                </div>
                <a href="<?= e(url('book.php')) ?>" class="btn btn-luxury btn-sm"><?= e(t('nav_book_now')) ?></a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 3. POPULAR SERVICES -->
<section class="section-pad bg-sand">
  <div class="container">
    <div class="text-center mb-5" data-reveal>
      <span class="section-eyebrow">Signature Menu</span>
      <h2 class="section-heading font-serif"><?= e(t('popular_services')) ?></h2>
    </div>
    <div class="row g-4">
      <?php foreach ($popularServices as $srv): ?>
        <div class="col-md-6 col-lg-4" data-reveal>
          <div class="luxe-card d-flex flex-column">
            <img src="<?= e(media_url($srv['image'])) ?>" loading="lazy" class="card-img-top" alt="<?= e(img_alt($srv)) ?>">
            <div class="p-4 d-flex flex-column flex-grow-1">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-rose fw-semibold text-uppercase"><?= e(current_lang() === 'hi' ? $srv['cat_hi'] : $srv['cat_en']) ?></span>
                <span class="small text-muted"><i class="bi bi-clock"></i> <?= (int)$srv['duration_minutes'] ?> <?= e(t('mins')) ?></span>
              </div>
              <h4 class="font-serif"><a href="<?= e(url('service/' . $srv['slug'])) ?>" class="text-dark text-decoration-none"><?= e(field($srv, 'name')) ?></a></h4>
              <p class="small text-muted flex-grow-1"><?= e(field($srv, 'short_desc')) ?></p>
              <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                <span class="fw-bold fs-5"><?= money($srv['discount_price'] ?: $srv['price']) ?></span>
                <a href="<?= e(url('book.php?service_id=' . (int)$srv['id'])) ?>" class="btn btn-outline-luxury btn-sm"><?= e(t('book_this_service')) ?></a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-5">
      <a href="<?= e(url('services.php')) ?>" class="btn btn-luxury px-5"><?= e(t('view_all_services')) ?></a>
    </div>
  </div>
</section>

<!-- 4. BEFORE / AFTER SLIDER -->
<?php if ($beforeAfter): ?>
<section class="section-pad">
  <div class="container">
    <div class="text-center mb-4" data-reveal>
      <span class="section-eyebrow">Visible Artistry</span>
      <h2 class="section-heading font-serif"><?= e(t('before_after_title')) ?></h2>
      <p class="text-muted"><?= e(t('before_after_sub')) ?></p>
    </div>
    <div class="ba-container" data-reveal>
      <img src="<?= e(media_url($beforeAfter['before_image'])) ?>" loading="lazy" alt="<?= e($beforeAfter['before_alt'] ?: 'Before treatment') ?>">
      <img src="<?= e(media_url($beforeAfter['image_path'])) ?>" loading="lazy" class="ba-after" alt="<?= e(img_alt($beforeAfter, 'alt_text', 'title')) ?>">
      <span class="ba-label before">Before</span>
      <span class="ba-label after">After</span>
      <div class="ba-handle"><div class="ba-knob"><i class="bi bi-arrows-expand-vertical" style="transform:rotate(90deg);"></i></div></div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 5. TEAM PREVIEW -->
<section class="section-pad bg-sand">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4" data-reveal>
      <div>
        <span class="section-eyebrow">Master Artisans</span>
        <h2 class="section-heading font-serif mb-0"><?= e(t('meet_team')) ?></h2>
      </div>
      <a href="<?= e(url('team.php')) ?>" class="btn btn-outline-luxury btn-sm"><?= e(t('nav_team')) ?></a>
    </div>
    <div class="row g-4">
      <?php foreach ($team as $st): ?>
        <div class="col-sm-6 col-lg-3" data-reveal>
          <div class="luxe-card text-center p-3">
            <img src="<?= e(media_url($st['photo'])) ?>" loading="lazy" class="rounded-4 w-100 mb-3" style="height:260px;object-fit:cover;" alt="<?= e(img_alt($st)) ?>">
            <h5 class="font-serif mb-1"><?= e($st['name']) ?></h5>
            <p class="small text-rose fw-semibold mb-1"><?= e(field($st, 'role')) ?></p>
            <p class="small text-muted mb-3"><?= (int)$st['experience_years'] ?>+ <?= e(t('years')) ?> &bull; <?= e(current_lang() === 'hi' ? $st['branch_hi'] : $st['branch_en']) ?></p>
            <a href="<?= e(url('book.php?stylist_id=' . (int)$st['id'] . '&branch_id=' . (int)$st['branch_id'])) ?>" class="btn btn-outline-luxury btn-sm w-100"><?= e(t('book_with_stylist')) ?></a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 6. BEAUTY QUIZ BANNER -->
<section class="py-5 bg-espresso text-white">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-8">
        <span class="section-eyebrow text-gold">Personalized Consultation</span>
        <h2 class="font-serif display-6 mb-2"><?= e(t('quiz_banner_title')) ?></h2>
        <p class="text-secondary mb-0"><?= e(t('quiz_banner_sub')) ?></p>
      </div>
      <div class="col-lg-4 text-lg-end">
        <a href="<?= e(url('beauty-quiz.php')) ?>" class="btn btn-luxury btn-lg px-4"><?= e(t('take_quiz')) ?> <i class="bi bi-arrow-right ms-1"></i></a>
      </div>
    </div>
  </div>
</section>

<!-- 7. TESTIMONIALS & GOOGLE REVIEWS -->
<section class="section-pad">
  <div class="container">
    <div class="text-center mb-5" data-reveal>
      <span class="badge bg-sand text-dark rounded-pill px-3 py-2 mb-2"><?= e(t('google_reviews_badge')) ?></span>
      <h2 class="section-heading font-serif"><?= e(t('testimonials_title')) ?></h2>
    </div>
    <div class="row g-4">
      <?php foreach ($testimonials as $tm): ?>
        <div class="col-md-4" data-reveal>
          <div class="luxe-card p-4">
            <div class="text-gold mb-2"><?= str_repeat('★', (int)$tm['rating']) ?></div>
            <p class="fst-italic mb-3">"<?= e(field($tm, 'review')) ?>"</p>
            <div class="d-flex justify-content-between align-items-center small">
              <strong><?= e($tm['customer_name']) ?></strong>
              <span class="text-muted text-uppercase"><?= e($tm['source']) ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 8. INSTAGRAM FEED & BLOG -->
<section class="section-pad bg-sand">
  <div class="container">
    <div class="text-center mb-4" data-reveal>
      <span class="section-eyebrow">Social &amp; Editorial</span>
      <h2 class="section-heading font-serif"><?= e($igHandle) ?></h2>
    </div>
    <div class="row g-3 mb-5">
      <?php foreach ($igImgs as $idx => $ig): ?>
        <div class="col-6 col-md-3" data-reveal>
          <a href="<?= e(url('gallery.php')) ?>" class="d-block overflow-hidden rounded-4 shadow-sm">
            <img src="<?= e(trim($ig)) ?>" loading="lazy" class="w-100" style="height:220px;object-fit:cover;" alt="Lumière Luxe Instagram look <?= $idx + 1 ?>">
          </a>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-between align-items-end mb-4" data-reveal>
      <h3 class="font-serif mb-0"><?= e(t('blog_title')) ?></h3>
      <a href="<?= e(url('blog.php')) ?>" class="btn btn-outline-luxury btn-sm">Read All</a>
    </div>
    <div class="row g-4">
      <?php foreach ($posts as $post): ?>
        <div class="col-md-4" data-reveal>
          <div class="luxe-card">
            <img src="<?= e(media_url($post['image'])) ?>" loading="lazy" class="card-img-top" alt="<?= e(img_alt($post, 'alt_text', 'title')) ?>">
            <div class="p-4">
              <span class="small text-rose fw-semibold"><?= e(current_lang() === 'hi' ? $post['cat_hi'] : $post['cat_en']) ?></span>
              <h5 class="font-serif mt-1"><a href="<?= e(url('blog/' . $post['slug'])) ?>" class="text-dark text-decoration-none"><?= e(field($post, 'title')) ?></a></h5>
              <p class="small text-muted mb-0"><?= e(field($post, 'excerpt')) ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 9. FAQS & BRANCHES -->
<section class="section-pad">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6" data-reveal>
        <span class="section-eyebrow">Good to Know</span>
        <h2 class="section-heading font-serif mb-4"><?= e(t('faqs')) ?></h2>
        <div class="accordion" id="homeFaqAcc">
          <?php foreach ($faqs as $idx => $fq): ?>
            <div class="accordion-item border-0 mb-3 rounded-4 shadow-sm overflow-hidden">
              <h2 class="accordion-header">
                <button class="accordion-button <?= $idx > 0 ? 'collapsed' : '' ?> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#hfq<?= $idx ?>">
                  <?= e(field($fq, 'question')) ?>
                </button>
              </h2>
              <div id="hfq<?= $idx ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#homeFaqAcc">
                <div class="accordion-body text-muted small"><?= e(field($fq, 'answer')) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="col-lg-6" data-reveal>
        <span class="section-eyebrow">Visit Us</span>
        <h2 class="section-heading font-serif mb-4"><?= e(t('branches_title')) ?></h2>
        <div class="d-grid gap-3">
          <?php foreach ($branches as $br): ?>
            <div class="luxe-card p-4">
              <h5 class="font-serif mb-1"><a href="<?= e(url('branch/' . $br['slug'])) ?>" class="text-dark text-decoration-none"><?= e(field($br, 'name')) ?></a></h5>
              <p class="small text-muted mb-2"><i class="bi bi-geo-alt text-rose"></i> <?= e(field($br, 'address')) ?></p>
              <p class="small mb-3"><i class="bi bi-clock text-gold"></i> <?= e(field($br, 'timing')) ?></p>
              <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('book.php?branch_id=' . (int)$br['id'])) ?>" class="btn btn-luxury btn-sm"><?= e(t('nav_book_now')) ?></a>
                <a href="<?= e(url('branch/' . $br['slug'])) ?>" class="btn btn-outline-dark btn-sm rounded-pill">Studio Page</a>
                <a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $br['whatsapp'])) ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-pill"><i class="bi bi-whatsapp"></i> WhatsApp</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 10. FINAL CTA -->
<section class="py-5 bg-sand text-center">
  <div class="container py-3" data-reveal>
    <h2 class="section-heading font-serif"><?= e(t('cta_title')) ?></h2>
    <p class="text-muted mb-4"><?= e(t('cta_sub')) ?></p>
    <a href="<?= e(url('book.php')) ?>" class="btn btn-luxury btn-lg px-5"><?= e(t('nav_book_now')) ?></a>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
