<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newsletter_email']) && empty($_POST['nl_hp'])) {
    $nlEmail = filter_var(trim($_POST['newsletter_email']), FILTER_VALIDATE_EMAIL);
    if ($nlEmail) {
        try {
            db()->prepare('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)')->execute([$nlEmail]);
            echo "<script>document.addEventListener('DOMContentLoaded',()=>showToast('Thank you for joining the Lumière Inner Circle!'));</script>";
        } catch (Throwable $e) {}
    }
}
$igUrl = get_setting('social_instagram', '#');
$fbUrl = get_setting('social_facebook', '#');
$ytUrl = get_setting('social_youtube', '#');
$footerAbout = get_setting('footer_about_' . current_lang(), get_setting('tagline_' . current_lang()));
?>

<div class="modal fade" id="galleryLightboxModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-dark border-0 rounded-4 overflow-hidden">
      <div class="modal-header border-0 text-white">
        <h5 class="modal-title font-serif" id="lightboxTitle"></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-0 text-center">
        <img id="lightboxImg" src="" class="img-fluid w-100" style="max-height:78vh;object-fit:contain;" alt="Gallery preview">
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/popup-offer.php'; ?>

<footer class="salon-footer">
  <div class="container">
    <div class="row g-4 pb-5 border-bottom border-secondary border-opacity-25">
      <div class="col-lg-4">
        <a class="brand-logo text-white mb-3" href="<?= e(url('index.php')) ?>">
          <i class="bi bi-stars text-gold"></i> Lumière <span>Luxe</span>
        </a>
        <p class="small text-secondary mb-3"><?= e($footerAbout) ?></p>
        <div class="d-flex gap-3 fs-5">
          <a href="<?= e($igUrl) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="<?= e($fbUrl) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
          <a href="<?= e($ytUrl) ?>" target="_blank" rel="noopener" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
        </div>
      </div>

      <div class="col-6 col-lg-2">
        <h6 class="text-white text-uppercase small fw-bold mb-3">Explore</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(url('about.php')) ?>"><?= e(t('nav_about')) ?></a></li>
          <li><a href="<?= e(url('services.php')) ?>"><?= e(t('nav_services')) ?></a></li>
          <li><a href="<?= e(url('packages.php')) ?>"><?= e(t('nav_packages')) ?></a></li>
          <li><a href="<?= e(url('beauty-quiz.php')) ?>"><?= e(t('nav_beauty_quiz')) ?></a></li>
          <li><a href="<?= e(url('bridal-enquiry.php')) ?>"><?= e(t('nav_bridal_enquiry')) ?></a></li>
        </ul>
      </div>

      <div class="col-6 col-lg-2">
        <h6 class="text-white text-uppercase small fw-bold mb-3">Client Care</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(url('shop.php')) ?>"><?= e(t('nav_shop')) ?></a></li>
          <li><a href="<?= e(url('order-tracking.php')) ?>"><?= e(t('order_tracking')) ?></a></li>
          <li><a href="<?= e(url('membership-giftcards.php')) ?>"><?= e(t('nav_membership')) ?></a></li>
          <li><a href="<?= e(url('faqs.php')) ?>"><?= e(t('nav_faqs')) ?></a></li>
          <li><a href="<?= e(url('contact.php')) ?>"><?= e(t('nav_contact')) ?></a></li>
        </ul>
      </div>

      <div class="col-lg-4">
        <h6 class="text-white text-uppercase small fw-bold mb-2"><?= e(t('newsletter_title')) ?></h6>
        <p class="small text-secondary mb-3"><?= e(t('newsletter_sub')) ?></p>
        <form method="post" class="d-flex gap-2">
          <input type="text" name="nl_hp" style="display:none" tabindex="-1" autocomplete="off">
          <input type="email" name="newsletter_email" required class="form-control rounded-pill bg-dark text-white border-secondary" placeholder="you@example.com">
          <button type="submit" class="btn btn-luxury btn-sm px-4"><?= e(t('subscribe')) ?></button>
        </form>
      </div>
    </div>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-4 small text-secondary">
      <div>&copy; <?= date('Y') ?> <?= e(get_setting('site_name_' . current_lang(), 'Lumière Luxe Salon & Spa')) ?>. <?= e(t('footer_rights')) ?></div>
      <div><a href="<?= e(url('admin/login.php')) ?>" class="text-secondary">Admin Portal</a></div>
    </div>
  </div>
</footer>

<?php
$waNumber = preg_replace('/\D+/', '', $primaryBranch['whatsapp'] ?? '919810012345');
$waMsg = urlencode('Hello Lumière Luxe Salon! I would like to enquire about an appointment.');
?>
<a href="https://wa.me/<?= e($waNumber) ?>?text=<?= $waMsg ?>" target="_blank" rel="noopener" class="floating-whatsapp" title="<?= e(t('whatsapp_us')) ?>" aria-label="Chat on WhatsApp">
  <i class="bi bi-whatsapp"></i>
</a>

<div class="mobile-sticky-bar">
  <a href="tel:<?= e(preg_replace('/\s+/', '', $primaryBranch['phone'] ?? '+919810012345')) ?>" class="btn btn-outline-light rounded-pill flex-fill fw-semibold">
    <i class="bi bi-telephone me-1"></i> <?= e(t('call_now')) ?>
  </a>
  <a href="<?= e(url('book.php')) ?>" class="btn btn-luxury flex-fill">
    <i class="bi bi-calendar-check me-1"></i> <?= e(t('nav_book_now')) ?>
  </a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
