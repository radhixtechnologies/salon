<?php
$adminTitle = 'Coupons, Gift Cards, Memberships, Reviews, Quiz & Popup';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'save_popup') {
        $img = handle_upload($_FILES['popup_image'] ?? [], 'offers') ?: trim($_POST['image_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '') ?: trim($_POST['title_en']);
        db()->prepare("UPDATE popup_offers SET title_en=?, title_hi=?, text_en=?, text_hi=?, image=?, alt_text=?, button_link=?, start_date=?, end_date=?, show_once_per_session=?, is_active=? WHERE id=1")
            ->execute([trim($_POST['title_en']), trim($_POST['title_hi']), trim($_POST['text_en']), trim($_POST['text_hi']), $img, $alt, trim($_POST['button_link']), $_POST['start_date'] ?: null, $_POST['end_date'] ?: null, isset($_POST['show_once']) ? 1 : 0, isset($_POST['is_active']) ? 1 : 0]);
        flash('success', 'Pop-up offer updated!');
    } elseif ($act === 'add_coupon') {
        db()->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_amount, valid_from, valid_to) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([strtoupper(trim($_POST['code'])), $_POST['discount_type'], (float)$_POST['discount_value'], (float)$_POST['min_amount'], $_POST['valid_from'] ?: null, $_POST['valid_to'] ?: null]);
        flash('success', 'Coupon created!');
    } elseif ($act === 'add_testimonial') {
        db()->prepare("INSERT INTO testimonials (customer_name, service_name, rating, source, review_en, review_hi, avatar_alt) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([trim($_POST['customer_name']), trim($_POST['service_name']), (int)$_POST['rating'], $_POST['source'], trim($_POST['review_en']), trim($_POST['review_hi']), trim($_POST['customer_name'])]);
        flash('success', 'Review added!');
    } elseif ($act === 'add_faq') {
        db()->prepare("INSERT INTO faqs (category, question_en, question_hi, answer_en, answer_hi, sort_order) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([trim($_POST['category']), trim($_POST['q_en']), trim($_POST['q_hi']), trim($_POST['a_en']), trim($_POST['a_hi']), (int)$_POST['sort_order']]);
        flash('success', 'FAQ added!');
    }
    redirect('admin/marketing.php');
}

$popup = db()->query('SELECT * FROM popup_offers LIMIT 1')->fetch();
$coupons = db()->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
$giftCards = db()->query('SELECT * FROM gift_cards ORDER BY id DESC LIMIT 20')->fetchAll();
$memberships = db()->query('SELECT * FROM memberships')->fetchAll();
$testimonials = db()->query('SELECT * FROM testimonials ORDER BY id DESC LIMIT 20')->fetchAll();
$faqs = db()->query('SELECT * FROM faqs ORDER BY sort_order ASC, id DESC')->fetchAll();
?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
      <h5>Pop-up Offer Control</h5>
      <?php if ($popup): ?>
      <form method="post" enctype="multipart/form-data" class="row g-2">
        <?= csrf_field() ?><input type="hidden" name="action" value="save_popup">
        <div class="col-6"><input type="text" name="title_en" value="<?= e($popup['title_en']) ?>" class="form-control form-control-sm" placeholder="Title EN"></div>
        <div class="col-6"><input type="text" name="title_hi" value="<?= e($popup['title_hi']) ?>" class="form-control form-control-sm" placeholder="Title HI"></div>
        <div class="col-6"><textarea name="text_en" class="form-control form-control-sm"><?= e($popup['text_en']) ?></textarea></div>
        <div class="col-6"><textarea name="text_hi" class="form-control form-control-sm"><?= e($popup['text_hi']) ?></textarea></div>
        <div class="col-4"><input type="text" name="image_url" value="<?= e($popup['image']) ?>" class="form-control form-control-sm" placeholder="Image URL"></div>
        <div class="col-4"><input type="file" name="popup_image" accept="image/*" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="alt_text" required value="<?= e($popup['alt_text'] ?? '') ?>" placeholder="Alt Text *" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="button_link" value="<?= e($popup['button_link']) ?>" class="form-control form-control-sm" placeholder="Button Link"></div>
        <div class="col-4"><input type="date" name="start_date" value="<?= e($popup['start_date']) ?>" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="date" name="end_date" value="<?= e($popup['end_date']) ?>" class="form-control form-control-sm"></div>
        <div class="col-6 form-check ms-2"><input type="checkbox" name="show_once" class="form-check-input" <?= $popup['show_once_per_session'] ? 'checked' : '' ?>><label class="small">Show once per session</label></div>
        <div class="col-5 form-check"><input type="checkbox" name="is_active" class="form-check-input" <?= $popup['is_active'] ? 'checked' : '' ?>><label class="small">Active</label></div>
        <div class="col-12"><button class="btn btn-dark btn-sm rounded-pill">Save Pop-up</button></div>
      </form>
      <?php endif; ?>
    </div>

    <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
      <h5>Coupons &amp; Gift Cards</h5>
      <form method="post" class="row g-2 mb-3">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_coupon">
        <div class="col-3"><input type="text" name="code" required placeholder="CODE" class="form-control form-control-sm"></div>
        <div class="col-3"><select name="discount_type" class="form-select form-select-sm"><option value="percent">%</option><option value="flat">Flat ₹</option></select></div>
        <div class="col-3"><input type="number" name="discount_value" required placeholder="Val" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="number" name="min_amount" value="0" placeholder="Min ₹" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="date" name="valid_from" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="date" name="valid_to" class="form-control form-control-sm"></div>
        <div class="col-12"><button class="btn btn-dark btn-sm rounded-pill">Create Coupon</button></div>
      </form>
      <ul class="list-group list-group-flush small mb-3">
        <?php foreach ($coupons as $c): ?>
          <li class="list-group-item"><strong><?= e($c['code']) ?></strong> &bull; <?= e($c['discount_value']) ?> (<?= e($c['discount_type']) ?>) &bull; Used: <?= (int)$c['used_count'] ?></li>
        <?php endforeach; ?>
      </ul>
      <h6>Recent Gift Cards</h6>
      <ul class="list-group list-group-flush small">
        <?php foreach ($giftCards as $gc): ?>
          <li class="list-group-item"><strong><?= e($gc['code']) ?></strong> &bull; Bal: <?= money($gc['balance']) ?> / <?= money($gc['initial_amount']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
      <h5>Testimonials &amp; Google Reviews</h5>
      <form method="post" class="row g-2 mb-3">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_testimonial">
        <div class="col-5"><input type="text" name="customer_name" required placeholder="Guest Name" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="service_name" placeholder="Service" class="form-control form-control-sm"></div>
        <div class="col-3"><select name="source" class="form-select form-select-sm"><option value="google">Google</option><option value="website">Website</option></select></div>
        <div class="col-3"><input type="number" name="rating" value="5" min="1" max="5" class="form-control form-control-sm"></div>
        <div class="col-9"><input type="text" name="review_en" required placeholder="Review (EN)" class="form-control form-control-sm"></div>
        <div class="col-12"><input type="text" name="review_hi" required placeholder="Review (HI)" class="form-control form-control-sm"></div>
        <div class="col-12"><button class="btn btn-dark btn-sm rounded-pill">Add Review</button></div>
      </form>
      <ul class="list-group list-group-flush small">
        <?php foreach ($testimonials as $tm): ?>
          <li class="list-group-item"><strong><?= e($tm['customer_name']) ?></strong> (<?= (int)$tm['rating'] ?>★ <?= e($tm['source']) ?>) &mdash; <?= e($tm['review_en']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>FAQs</h5>
      <form method="post" class="row g-2 mb-3">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_faq">
        <div class="col-8"><input type="text" name="category" value="Booking" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="number" name="sort_order" value="0" placeholder="Sort" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="q_en" required placeholder="Question (EN)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="q_hi" required placeholder="Question (HI)" class="form-control form-control-sm"></div>
        <div class="col-6"><textarea name="a_en" required placeholder="Answer (EN)" class="form-control form-control-sm"></textarea></div>
        <div class="col-6"><textarea name="a_hi" required placeholder="Answer (HI)" class="form-control form-control-sm"></textarea></div>
        <div class="col-12"><button class="btn btn-dark btn-sm rounded-pill">Add FAQ</button></div>
      </form>
      <ul class="list-group list-group-flush small">
        <?php foreach ($faqs as $f): ?>
          <li class="list-group-item"><strong><?= e($f['question_en']) ?></strong></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
