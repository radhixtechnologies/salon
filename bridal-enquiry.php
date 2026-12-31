<?php
require_once __DIR__ . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    if (!empty($_POST['website_hp'])) {
        flash('success', 'Thank you! Bridal enquiry received.');
        redirect('bridal-enquiry.php');
    }
    if (!check_login_rate_limit('form_bridal', 5, 10)) {
        flash('danger', 'Too many submissions. Please wait a few minutes.');
        redirect('bridal-enquiry.php');
    }
    record_login_attempt('form_bridal', false);
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $branchId = !empty($_POST['branch_id']) ? (int)$_POST['branch_id'] : null;
    $eventDate = $_POST['event_date'] ?? date('Y-m-d');
    $venue = trim($_POST['venue'] ?? '');
    $numLooks = max(1, (int)($_POST['num_looks'] ?? 1));
    $budget = trim($_POST['budget'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    $uploadedRefs = [];
    if (!empty($_FILES['reference_images']['name'][0])) {
        foreach ($_FILES['reference_images']['name'] as $idx => $origName) {
            $single = [
                'name' => $origName,
                'tmp_name' => $_FILES['reference_images']['tmp_name'][$idx],
                'error' => $_FILES['reference_images']['error'][$idx],
            ];
            $path = handle_upload($single, 'bridal', ['jpg', 'jpeg', 'png', 'webp']);
            if ($path) {
                $uploadedRefs[] = $path;
            }
        }
    }

    if ($name !== '' && $phone !== '' && $venue !== '') {
        $stmt = db()->prepare('INSERT INTO bridal_enquiries (name, email, phone, branch_id, event_date, venue, num_looks, budget, notes, reference_images) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $phone, $branchId, $eventDate, $venue, $numLooks, $budget, $notes, json_encode($uploadedRefs)]);
        flash('success', 'Your Bridal Makeup Enquiry has been received! Our Lead Bridal Artist will contact you within 24 hours.');
        redirect('bridal-enquiry.php');
    }
}

$pageTitle = 'Bridal Makeup Enquiry — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';
$branches = db()->query('SELECT id, name_en, name_hi FROM branches WHERE is_active = 1')->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Couture Bridal Suite</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_bridal_enquiry')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container" style="max-width:780px;">
    <div class="luxe-card p-4 p-lg-5">
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="text" name="website_hp" style="display:none" tabindex="-1" autocomplete="off">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Bride / Client Name *</label>
            <input type="text" name="name" required class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Mobile / WhatsApp *</label>
            <input type="tel" name="phone" required class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Preferred Studio Branch</label>
            <select name="branch_id" class="form-select">
              <?php foreach ($branches as $br): ?>
                <option value="<?= (int)$br['id'] ?>"><?= e(field($br, 'name')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Event Date *</label>
            <input type="date" name="event_date" required min="<?= date('Y-m-d') ?>" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Number of Looks *</label>
            <input type="number" name="num_looks" min="1" max="10" value="2" required class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Event Venue / City *</label>
            <input type="text" name="venue" required class="form-control" placeholder="e.g. Taj Palace, New Delhi">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Estimated Budget *</label>
            <select name="budget" class="form-select" required>
              <option value="₹25,000 - ₹45,000">₹25,000 - ₹45,000</option>
              <option value="₹45,000 - ₹80,000">₹45,000 - ₹80,000</option>
              <option value="₹80,000+">₹80,000+ (Destination / Multi-Day)</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Upload Reference Looks (Optional, multiple)</label>
            <input type="file" name="reference_images[]" multiple accept="image/*" class="form-control">
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Notes / Outfit &amp; Jewelry Details</label>
            <textarea name="notes" rows="3" class="form-control"></textarea>
          </div>
          <div class="col-12 mt-4">
            <button type="submit" class="btn btn-luxury btn-lg w-100">Submit Bridal Enquiry</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
