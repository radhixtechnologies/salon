<?php
require_once __DIR__ . '/config/app.php';
$slug = trim($_GET['slug'] ?? '');
$stmt = db()->prepare('SELECT p.*, c.name_en AS cat_en, c.name_hi AS cat_hi FROM products p JOIN product_categories c ON p.category_id = c.id WHERE p.slug = ? AND p.is_active = 1');
$stmt->execute([$slug]);
$product = $stmt->fetch();
if (!$product) {
    redirect('shop.php');
}
$imgStmt = db()->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC');
$imgStmt->execute([$product['id']]);
$images = $imgStmt->fetchAll();

$pageTitle = field($product, 'name') . ' — Lumière Shop';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-pad">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-6">
        <img id="mainProdImg" src="<?= e(media_url($images[0]['image_path'] ?? '')) ?>" class="img-fluid rounded-4 shadow-lg w-100 mb-3" style="max-height:460px;object-fit:cover;" alt="<?= e($images[0]['alt_text'] ?? field($product, 'name')) ?>">
        <?php if (count($images) > 1): ?>
          <div class="d-flex gap-2">
            <?php foreach ($images as $im): ?>
              <img src="<?= e(media_url($im['image_path'])) ?>" loading="lazy" onclick="document.getElementById('mainProdImg').src=this.src" class="rounded-3 border" style="width:76px;height:76px;object-fit:cover;cursor:pointer;" alt="<?= e($im['alt_text'] ?: field($product, 'name')) ?>">
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="col-lg-6">
        <span class="section-eyebrow"><?= e(current_lang() === 'hi' ? $product['cat_hi'] : $product['cat_en']) ?></span>
        <h1 class="display-5 font-serif mb-2"><?= e(field($product, 'name')) ?></h1>
        <div class="mb-3">
          <?php if (!empty($product['sale_price'])): ?>
            <span class="text-decoration-line-through text-muted fs-5 me-2"><?= money($product['price']) ?></span>
            <span class="fs-2 fw-bold text-rose"><?= money($product['sale_price']) ?></span>
          <?php else: ?>
            <span class="fs-2 fw-bold"><?= money($product['price']) ?></span>
          <?php endif; ?>
        </div>
        <p class="small mb-3">
          <?php if ((int)$product['stock'] > 0): ?>
            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2"><?= e(t('in_stock')) ?> (<?= (int)$product['stock'] ?>)</span>
          <?php else: ?>
            <span class="badge bg-danger px-3 py-2"><?= e(t('out_of_stock')) ?></span>
          <?php endif; ?>
        </p>
        <div class="mb-4"><?= sanitize_html(field($product, 'description')) ?></div>

        <?php if ((int)$product['stock'] > 0): ?>
          <div class="d-flex gap-3 align-items-center">
            <input type="number" id="prodQty" value="1" min="1" max="<?= (int)$product['stock'] ?>" class="form-control" style="width:90px;">
            <button onclick="addToCart(<?= (int)$product['id'] ?>, document.getElementById('prodQty').value)" class="btn btn-luxury btn-lg px-4"><?= e(t('add_to_cart')) ?></button>
            <button onclick="toggleWishlist(<?= (int)$product['id'] ?>, this)" class="btn btn-outline-dark rounded-circle p-3"><i class="bi bi-heart"></i></button>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
