<?php
require_once __DIR__ . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    // Honeypot & rate-limit spam protection
    if (!empty($_POST['website_hp'])) {
        flash('success', 'Thank you! We will get back to you shortly.');
        redirect('contact.php');
    }
    if (!check_login_rate_limit('form_contact', 5, 10)) {
        flash('danger', 'Too many submissions. Please wait a few minutes before trying again.');
        redirect('contact.php');
    }
    record_login_attempt('form_contact', false);
    $type = ($_POST['enquiry_type'] ?? 'contact') === 'callback' ? 'callback' : 'contact';
    $branchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $prefTime = trim($_POST['preferred_time'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name !== '' && $phone !== '') {
        $stmt = db()->prepare('INSERT INTO enquiries (enquiry_type, branch_id, name, email, phone, preferred_time, message) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$type, $branchId, $name, $email, $phone, $prefTime, $message]);
        flash('success', $type === 'callback' ? 'Callback requested! Our concierge will call you shortly.' : 'Enquiry received! Thank you for reaching out.');
        redirect('contact.php');
    }
}

$pageTitle = 'Contact & Locations — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';
$branches = db()->query('SELECT * FROM branches WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Visit Our Sanctuaries</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_contact')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4 mb-5">
      <?php foreach ($branches as $br): ?>
        <div class="col-md-6">
          <div class="luxe-card p-4">
            <img src="<?= e(media_url($br['image'])) ?>" loading="lazy" class="w-100 rounded-4 mb-3" style="height:220px;object-fit:cover;" alt="<?= e(img_alt($br)) ?>">
            <h4 class="font-serif"><?= e(field($br, 'name')) ?></h4>
            <p class="small text-muted mb-2"><i class="bi bi-geo-alt text-rose"></i> <?= e(field($br, 'address')) ?></p>
            <p class="small mb-2"><i class="bi bi-clock text-gold"></i> <?= e(field($br, 'timing')) ?></p>
            <p class="small mb-3"><i class="bi bi-telephone"></i> <a href="tel:<?= e(preg_replace('/\s+/', '', $br['phone'])) ?>" class="text-dark"><?= e($br['phone']) ?></a></p>
            <div class="d-flex flex-wrap gap-2">
              <a href="<?= e(url('book.php?branch_id=' . (int)$br['id'])) ?>" class="btn btn-luxury btn-sm"><?= e(t('nav_book_now')) ?></a>
              <a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $br['whatsapp'])) ?>?text=<?= urlencode('Hello ' . $br['name_en'] . ', I would like to enquire.') ?>" target="_blank" class="btn btn-success btn-sm rounded-pill"><i class="bi bi-whatsapp"></i> WhatsApp</a>
              <a href="<?= e($br['map_link']) ?>" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill"><i class="bi bi-map"></i> Google Maps</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="luxe-card p-4 p-lg-5">
          <h3 class="font-serif mb-3">Send an Enquiry</h3>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="enquiry_type" value="contact">
            <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
            <div class="mb-3">
              <label class="form-label small fw-semibold">Preferred Branch</label>
              <select name="branch_id" class="form-select rounded-3">
                <?php foreach ($branches as $br): ?>
                  <option value="<?= (int)$br['id'] ?>"><?= e(field($br, 'name')) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-md-6"><input type="text" name="name" required class="form-control" placeholder="Your Name"></div>
              <div class="col-md-6"><input type="tel" name="phone" required class="form-control" placeholder="Mobile Number"></div>
            </div>
            <div class="mb-3"><input type="email" name="email" class="form-control" placeholder="Email Address"></div>
            <div class="mb-3"><textarea name="message" rows="3" required class="form-control" placeholder="How can we assist you?"></textarea></div>
            <button type="submit" class="btn btn-luxury px-4">Send Enquiry</button>
          </form>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="luxe-card p-4 p-lg-5 bg-sand">
          <h3 class="font-serif mb-3"><?= e(t('request_callback')) ?></h3>
          <p class="small text-muted mb-4">Prefer speaking with our salon concierge? Leave your number and preferred time.</p>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="enquiry_type" value="callback">
            <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
            <div class="mb-3"><input type="text" name="name" required class="form-control" placeholder="Your Name"></div>
            <div class="mb-3"><input type="tel" name="phone" required class="form-control" placeholder="Mobile Number"></div>
            <div class="mb-3">
              <select name="preferred_time" class="form-select">
                <option value="Morning (10 AM - 1 PM)">Morning (10 AM - 1 PM)</option>
                <option value="Afternoon (1 PM - 5 PM)">Afternoon (1 PM - 5 PM)</option>
                <option value="Evening (5 PM - 8 PM)">Evening (5 PM - 8 PM)</option>
              </select>
            </div>
            <button type="submit" class="btn btn-dark rounded-pill px-4"><?= e(t('request_callback')) ?></button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
