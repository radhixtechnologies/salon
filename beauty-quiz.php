<?php
$pageTitle = 'Beauty Quiz — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$questions = db()->query('SELECT * FROM quiz_questions WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
$options = db()->query('SELECT * FROM quiz_options ORDER BY id ASC')->fetchAll();
$optByQ = [];
foreach ($options as $o) {
    $optByQ[$o['question_id']][] = $o;
}

$resultData = null;
$recServices = [];
$recProducts = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['answers'])) {
    $counts = [];
    foreach ((array)$_POST['answers'] as $tag) {
        $tag = preg_replace('/[^a-z0-9_]/i', '', (string)$tag);
        $counts[$tag] = ($counts[$tag] ?? 0) + 1;
    }
    arsort($counts);
    $topTag = array_key_first($counts) ?: 'hydration';

    $stmt = db()->prepare('SELECT * FROM quiz_results WHERE profile_tag = ?');
    $stmt->execute([$topTag]);
    $resultData = $stmt->fetch();

    if ($resultData) {
        if (!empty($resultData['recommended_service_ids'])) {
            $ids = array_map('intval', explode(',', $resultData['recommended_service_ids']));
            $in = implode(',', array_fill(0, count($ids), '?'));
            $sStmt = db()->prepare("SELECT * FROM services WHERE id IN ($in) AND is_active = 1");
            $sStmt->execute($ids);
            $recServices = $sStmt->fetchAll();
        }
        if (!empty($resultData['recommended_product_ids'])) {
            $ids = array_map('intval', explode(',', $resultData['recommended_product_ids']));
            $in = implode(',', array_fill(0, count($ids), '?'));
            $pStmt = db()->prepare("SELECT p.*, (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img FROM products p WHERE p.id IN ($in) AND p.is_active = 1");
            $pStmt->execute($ids);
            $recProducts = $pStmt->fetchAll();
        }
    }
}
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Personalized Consultation</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_beauty_quiz')) ?></h1>
  </div>
</section>

<section class="section-pad">
  <div class="container" style="max-width:850px;">
    <?php if ($resultData): ?>
      <div class="luxe-card p-4 p-lg-5 text-center mb-5">
        <span class="section-eyebrow">Your Ritual Profile</span>
        <h2 class="font-serif display-6 mb-3"><?= e(field($resultData, 'title')) ?></h2>
        <p class="text-muted mb-4"><?= e(field($resultData, 'description')) ?></p>
        <a href="<?= e(url('beauty-quiz.php')) ?>" class="btn btn-outline-luxury btn-sm">Retake Quiz</a>
      </div>

      <?php if ($recServices): ?>
        <h4 class="font-serif mb-3">Recommended Services</h4>
        <div class="row g-4 mb-5">
          <?php foreach ($recServices as $srv): ?>
            <div class="col-md-6">
              <div class="luxe-card p-3 d-flex flex-row gap-3 align-items-center">
                <img src="<?= e(media_url($srv['image'])) ?>" loading="lazy" class="rounded-3" style="width:90px;height:90px;object-fit:cover;" alt="<?= e(img_alt($srv)) ?>">
                <div class="flex-grow-1">
                  <h6 class="font-serif mb-1"><?= e(field($srv, 'name')) ?></h6>
                  <div class="small text-rose fw-bold mb-2"><?= money($srv['discount_price'] ?: $srv['price']) ?></div>
                  <a href="<?= e(url('book.php?service_id=' . (int)$srv['id'])) ?>" class="btn btn-luxury btn-sm"><?= e(t('book_this_service')) ?></a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($recProducts): ?>
        <h4 class="font-serif mb-3">Recommended Products</h4>
        <div class="row g-4">
          <?php foreach ($recProducts as $prod): ?>
            <div class="col-md-6">
              <div class="luxe-card p-3 d-flex flex-row gap-3 align-items-center">
                <img src="<?= e(media_url($prod['img'])) ?>" loading="lazy" class="rounded-3" style="width:90px;height:90px;object-fit:cover;" alt="<?= e(img_alt($prod)) ?>">
                <div class="flex-grow-1">
                  <h6 class="font-serif mb-1"><?= e(field($prod, 'name')) ?></h6>
                  <div class="small fw-bold mb-2"><?= money($prod['sale_price'] ?: $prod['price']) ?></div>
                  <button onclick="addToCart(<?= (int)$prod['id'] ?>)" class="btn btn-outline-luxury btn-sm"><?= e(t('add_to_cart')) ?></button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <form method="post" class="luxe-card p-4 p-lg-5">
        <?php foreach ($questions as $idx => $q): ?>
          <div class="mb-4">
            <h5 class="font-serif mb-3"><?= ($idx + 1) . '. ' . e(field($q, 'question')) ?></h5>
            <div class="d-grid gap-2">
              <?php foreach ($optByQ[$q['id']] ?? [] as $opt): ?>
                <label class="p-3 border rounded-3 d-flex align-items-center gap-3" style="cursor:pointer;">
                  <input type="radio" name="answers[<?= (int)$q['id'] ?>]" value="<?= e($opt['profile_tag']) ?>" required class="form-check-input mt-0">
                  <span><?= e(field($opt, 'option')) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-luxury btn-lg w-100">Reveal My Recommendations</button>
      </form>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
