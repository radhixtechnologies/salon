<?php
$pageTitle = 'Luxury Hair & Skin Shop — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$catSlug = trim($_GET['category'] ?? '');
$cats = db()->query('SELECT * FROM product_categories WHERE is_active = 1')->fetchAll();

if ($catSlug !== '') {
    $stmt = db()->prepare("SELECT p.*, c.name_en AS cat_en, c.name_hi AS cat_hi, (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS img FROM products p JOIN product_categories c ON p.category_id = c.id WHERE p.is_active = 1 AND c.slug = ? ORDER BY p.id DESC");
    $stmt->execute([$catSlug]);
} else {
    $stmt = db()->query("SELECT p.*, c.name_en AS cat_en, c.name_hi AS cat_hi, (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, sort_order ASC LIMIT 1) AS img FROM products p JOIN product_categories c ON p.category_id = c.id WHERE p.is_active = 1 ORDER BY p.id DESC");
}
$products = $stmt->fetchAll();
?>

<section class="py-5 bg-sand text-center">
  <div class="container">
    <span class="section-eyebrow">Homecare Rituals</span>
    <h1 class="display-4 font-serif"><?= e(t('nav_shop')) ?></h1>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
      <a href="<?= e(url('shop.php')) ?>" class="btn btn-sm rounded-pill <?= $catSlug === '' ? 'btn-luxury' : 'btn-outline-dark' ?>">All</a>
      <?php foreach ($cats as $c): ?>
        <a href="<?= e(url('shop.php?category=' . $c['slug'])) ?>" class="btn btn-sm rounded-pill <?= $catSlug === $c['slug'] ? 'btn-luxury' : 'btn-outline-dark' ?>"><?= e(field($c, 'name')) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <?php foreach ($products as $prod): ?>
        <div class="col-sm-6 col-lg-3">
          <div class="luxe-card d-flex flex-column">
            <div class="position-relative">
              <a href="<?= e(url('product.php?slug=' . $prod['slug'])) ?>">
                <img src="<?= e(media_url($prod['img'])) ?>" loading="lazy" class="card-img-top" alt="<?= e(img_alt($prod)) ?>">
              </a>
              <button onclick="toggleWishlist(<?= (int)$prod['id'] ?>, this)" class="btn btn-light btn-sm rounded-circle position-absolute top-0 end-0 m-2 shadow-sm" title="Wishlist">
                <i class="bi bi-heart"></i>
              </button>
            </div>
            <div class="p-3 d-flex flex-column flex-grow-1">
              <span class="small text-rose fw-semibold"><?= e(current_lang() === 'hi' ? $prod['cat_hi'] : $prod['cat_en']) ?></span>
              <h5 class="font-serif mt-1"><a href="<?= e(url('product.php?slug=' . $prod['slug'])) ?>" class="text-dark text-decoration-none"><?= e(field($prod, 'name')) ?></a></h5>
              <p class="small text-muted flex-grow-1"><?= e(field($prod, 'short_desc')) ?></p>
              <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                <div>
                  <?php if (!empty($prod['sale_price'])): ?>
                    <span class="text-decoration-line-through text-muted small me-1"><?= money($prod['price']) ?></span>
                    <span class="fw-bold text-rose"><?= money($prod['sale_price']) ?></span>
                  <?php else: ?>
                    <span class="fw-bold"><?= money($prod['price']) ?></span>
                  <?php endif; ?>
                </div>
                <?php if ((int)$prod['stock'] > 0): ?>
                  <button onclick="addToCart(<?= (int)$prod['id'] ?>)" class="btn btn-luxury btn-sm"><i class="bi bi-bag-plus"></i></button>
                <?php else: ?>
                  <span class="badge bg-secondary"><?= e(t('out_of_stock')) ?></span>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
