<?php
$pageTitle = 'Book Appointment — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$branches = db()->query('SELECT * FROM branches WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$services = db()->query('SELECT s.*, c.name_en AS cat_en, c.name_hi AS cat_hi FROM services s JOIN service_categories c ON s.category_id = c.id WHERE s.is_active = 1 ORDER BY c.sort_order ASC, s.sort_order ASC')->fetchAll();
$stylists = db()->query('SELECT * FROM stylists WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();

$preBranch = (int)($_GET['branch_id'] ?? ($branches[0]['id'] ?? 1));
$preService = (int)($_GET['service_id'] ?? 0);
$preStylist = (int)($_GET['stylist_id'] ?? 0);
$cust = current_customer();
$globalAdvType = get_setting('global_advance_type', 'percent');
$globalAdvVal = (float)get_setting('global_advance_value', '25');
?>

<section class="py-4 bg-sand text-center">
  <div class="container">
    <h1 class="font-serif display-5 mb-1"><?= e(t('book_title')) ?></h1>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3" id="wizardPills">
      <span class="wizard-step-pill active" data-pill="1">1. <?= e(t('step_branch')) ?></span>
      <span class="wizard-step-pill" data-pill="2">2. <?= e(t('step_services')) ?></span>
      <span class="wizard-step-pill" data-pill="3">3. <?= e(t('step_stylist')) ?></span>
      <span class="wizard-step-pill" data-pill="4">4. <?= e(t('step_datetime')) ?></span>
      <span class="wizard-step-pill" data-pill="5">5. <?= e(t('step_details')) ?></span>
      <span class="wizard-step-pill" data-pill="6">6. <?= e(t('step_payment')) ?></span>
    </div>
  </div>
</section>

<section class="section-pad py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8">
        <form id="bookingWizardForm" class="luxe-card p-4 p-lg-5" novalidate>
          <?= csrf_field() ?>

          <!-- STEP 1: BRANCH -->
          <div class="wizard-pane" data-step="1">
            <h3 class="font-serif mb-3"><?= e(t('step_branch')) ?></h3>
            <div class="row g-3">
              <?php foreach ($branches as $br): ?>
                <div class="col-md-6">
                  <label class="luxe-card p-3 selectable-card d-block <?= (int)$br['id'] === $preBranch ? 'selected' : '' ?>">
                    <input type="radio" name="branch_id" value="<?= (int)$br['id'] ?>" class="d-none branch-radio" <?= (int)$br['id'] === $preBranch ? 'checked' : '' ?>>
                    <h5 class="font-serif mb-1"><?= e(field($br, 'name')) ?></h5>
                    <p class="small text-muted mb-1"><?= e(field($br, 'address')) ?></p>
                    <small class="text-gold fw-semibold"><?= e(field($br, 'timing')) ?></small>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="mt-4 text-end">
              <button type="button" class="btn btn-luxury next-step" data-next="2">Next &rarr;</button>
            </div>
          </div>

          <!-- STEP 2: SERVICES (MULTI-SELECT) -->
          <div class="wizard-pane d-none" data-step="2">
            <h3 class="font-serif mb-3"><?= e(t('step_services')) ?></h3>
            <div class="row g-3" style="max-height:460px;overflow-y:auto;">
              <?php foreach ($services as $srv):
                $effPrice = (float)($srv['discount_price'] ?: $srv['price']);
                $advAmt = $srv['advance_type'] === 'fixed' ? (float)$srv['advance_value']
                        : ($srv['advance_type'] === 'percent' ? ($effPrice * (float)$srv['advance_value'] / 100)
                        : ($globalAdvType === 'fixed' ? $globalAdvVal : ($effPrice * $globalAdvVal / 100)));
              ?>
                <div class="col-md-6">
                  <label class="luxe-card p-3 selectable-card d-flex justify-content-between align-items-center <?= (int)$srv['id'] === $preService ? 'selected' : '' ?>">
                    <input type="checkbox" name="service_ids[]" value="<?= (int)$srv['id'] ?>"
                           class="d-none service-check"
                           data-name="<?= e(field($srv, 'name')) ?>"
                           data-price="<?= $effPrice ?>"
                           data-duration="<?= (int)$srv['duration_minutes'] ?>"
                           data-advance="<?= round($advAmt, 2) ?>"
                           <?= (int)$srv['id'] === $preService ? 'checked' : '' ?>>
                    <div>
                      <span class="small text-rose fw-semibold d-block"><?= e(current_lang() === 'hi' ? $srv['cat_hi'] : $srv['cat_en']) ?></span>
                      <strong class="d-block"><?= e(field($srv, 'name')) ?></strong>
                      <small class="text-muted"><?= (int)$srv['duration_minutes'] ?> <?= e(t('mins')) ?></small>
                    </div>
                    <span class="fw-bold text-nowrap ms-2"><?= money($effPrice) ?></span>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-dark rounded-pill prev-step" data-prev="1">&larr; Back</button>
              <button type="button" class="btn btn-luxury next-step" data-next="3">Next &rarr;</button>
            </div>
          </div>

          <!-- STEP 3: STYLIST -->
          <div class="wizard-pane d-none" data-step="3">
            <h3 class="font-serif mb-3"><?= e(t('step_stylist')) ?></h3>
            <div class="row g-3" id="stylistGrid">
              <div class="col-md-6">
                <label class="luxe-card p-3 selectable-card d-flex align-items-center gap-3 <?= $preStylist === 0 ? 'selected' : '' ?>">
                  <input type="radio" name="stylist_id" value="0" class="d-none stylist-radio" <?= $preStylist === 0 ? 'checked' : '' ?>>
                  <div class="rounded-circle bg-sand d-flex align-items-center justify-content-center" style="width:54px;height:54px;"><i class="bi bi-stars fs-4 text-gold"></i></div>
                  <div>
                    <strong><?= e(t('any_available_stylist')) ?></strong>
                    <small class="d-block text-muted">Fastest slot availability</small>
                  </div>
                </label>
              </div>
              <?php foreach ($stylists as $st): ?>
                <div class="col-md-6 stylist-item" data-branch="<?= (int)$st['branch_id'] ?>">
                  <label class="luxe-card p-3 selectable-card d-flex align-items-center gap-3 <?= (int)$st['id'] === $preStylist ? 'selected' : '' ?>">
                    <input type="radio" name="stylist_id" value="<?= (int)$st['id'] ?>" class="d-none stylist-radio" <?= (int)$st['id'] === $preStylist ? 'checked' : '' ?>>
                    <img src="<?= e(media_url($st['photo'])) ?>" class="rounded-circle" style="width:54px;height:54px;object-fit:cover;" alt="">
                    <div>
                      <strong><?= e($st['name']) ?></strong>
                      <small class="d-block text-rose"><?= e(field($st, 'role')) ?></small>
                    </div>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-dark rounded-pill prev-step" data-prev="2">&larr; Back</button>
              <button type="button" class="btn btn-luxury next-step" data-next="4">Next &rarr;</button>
            </div>
          </div>

          <!-- STEP 4: DATE & TIME SLOT -->
          <div class="wizard-pane d-none" data-step="4">
            <h3 class="font-serif mb-3"><?= e(t('step_datetime')) ?></h3>
            <div class="mb-4" style="max-width:300px;">
              <label class="form-label small fw-semibold"><?= e(t('select_date')) ?></label>
              <input type="date" name="booking_date" id="bookingDateInput" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
            </div>
            <label class="form-label small fw-semibold"><?= e(t('available_slots')) ?></label>
            <input type="hidden" name="start_time" id="selectedTimeInput">
            <div id="slotsContainer" class="d-flex flex-wrap gap-2"></div>
            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-dark rounded-pill prev-step" data-prev="3">&larr; Back</button>
              <button type="button" class="btn btn-luxury next-step" data-next="5">Next &rarr;</button>
            </div>
          </div>

          <!-- STEP 5: CUSTOMER DETAILS & OFFERS -->
          <div class="wizard-pane d-none" data-step="5">
            <h3 class="font-serif mb-3"><?= e(t('step_details')) ?></h3>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Full Name *</label>
                <input type="text" name="customer_name" required class="form-control" value="<?= e($cust['name'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Mobile Number *</label>
                <input type="tel" name="customer_phone" required class="form-control" value="<?= e($cust['phone'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Email</label>
                <input type="email" name="customer_email" class="form-control" value="<?= e($cust['email'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Special Requests / Notes</label>
                <input type="text" name="notes" class="form-control">
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold"><?= e(t('coupon_code')) ?></label>
                <div class="input-group">
                  <input type="text" name="coupon_code" id="couponInput" class="form-control text-uppercase" placeholder="e.g. WELCOME15">
                  <button type="button" class="btn btn-outline-dark" id="applyCouponBtn"><?= e(t('apply')) ?></button>
                </div>
                <small id="couponFeedback" class="d-block mt-1"></small>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold"><?= e(t('gift_card_code')) ?></label>
                <div class="input-group">
                  <input type="text" name="gift_card_code" id="giftCardInput" class="form-control text-uppercase" placeholder="e.g. LUM-GIFT-2026">
                  <button type="button" class="btn btn-outline-dark" id="applyGiftCardBtn"><?= e(t('apply')) ?></button>
                </div>
                <small id="giftCardFeedback" class="d-block mt-1"></small>
              </div>
            </div>

            <?php if ($cust && (int)$cust['loyalty_points'] > 0): ?>
              <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="use_loyalty" value="1" id="useLoyaltyCheck">
                <label class="form-check-label small fw-semibold" for="useLoyaltyCheck">
                  <?= e(t('redeem_loyalty')) ?> (Available: <?= (int)$cust['loyalty_points'] ?> pts)
                </label>
              </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-outline-dark rounded-pill prev-step" data-prev="4">&larr; Back</button>
              <button type="button" class="btn btn-luxury next-step" data-next="6">Next &rarr;</button>
            </div>
          </div>

          <!-- STEP 6: PAYMENT -->
          <div class="wizard-pane d-none" data-step="6">
            <h3 class="font-serif mb-3"><?= e(t('step_payment')) ?></h3>
            <div class="d-grid gap-3 mb-4">
              <label class="luxe-card p-3 selectable-card selected">
                <input type="radio" name="payment_method" value="razorpay" checked class="form-check-input me-2">
                <strong><?= e(t('pay_online_razorpay')) ?></strong>
                <small class="d-block text-muted ms-4">Pay advance amount (<span id="advAmountLabel">₹0</span>) securely now.</small>
              </label>
              <label class="luxe-card p-3 selectable-card">
                <input type="radio" name="payment_method" value="pay_at_salon" class="form-check-input me-2">
                <strong><?= e(t('pay_at_salon')) ?></strong>
                <small class="d-block text-muted ms-4">Reserve your slot now and pay at the studio desk.</small>
              </label>
            </div>
            <div id="bookingErrorBox" class="alert alert-danger d-none"></div>
            <div class="d-flex justify-content-between">
              <button type="button" class="btn btn-outline-dark rounded-pill prev-step" data-prev="5">&larr; Back</button>
              <button type="submit" class="btn btn-luxury btn-lg px-5" id="submitBookingBtn"><?= e(t('confirm_booking')) ?></button>
            </div>
          </div>
        </form>
      </div>

      <!-- LIVE SUMMARY SIDEBAR -->
      <div class="col-lg-4">
        <div class="luxe-card p-4 position-sticky" style="top:90px;">
          <h4 class="font-serif border-bottom pb-2 mb-3">Appointment Summary</h4>
          <div id="summaryServicesList" class="small text-muted mb-3">No services selected yet.</div>
          <div class="d-flex justify-content-between small mb-1"><span>Duration</span><strong id="summaryDuration">0 mins</strong></div>
          <div class="d-flex justify-content-between small mb-1"><span>Slot</span><strong id="summarySlot">—</strong></div>
          <div class="d-flex justify-content-between small mb-1"><span>Subtotal</span><strong id="summarySubtotal">₹0</strong></div>
          <div class="d-flex justify-content-between small text-success mb-1"><span>Discounts / Gift Card</span><strong id="summaryDiscount">-₹0</strong></div>
          <hr>
          <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span class="text-rose" id="summaryTotal">₹0</span></div>
          <div class="d-flex justify-content-between small text-muted mt-1"><span>Advance Payable Online</span><strong id="summaryAdvance">₹0</strong></div>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script src="<?= e(url('assets/js/booking.js')) ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
