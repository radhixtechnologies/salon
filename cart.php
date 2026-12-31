<?php
require_once __DIR__ . '/config/app.php';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['remove_id'])) {
        unset($_SESSION['cart'][(int)$_POST['remove_id']]);
    } elseif (isset($_POST['qty']) && is_array($_POST['qty'])) {
        foreach ($_POST['qty'] as $pid => $q) {
            $q = (int)$q;
            if ($q <= 0) unset($_SESSION['cart'][(int)$pid]);
            else $_SESSION['cart'][(int)$pid] = $q;
        }
    }
    redirect('cart.php');
}

$pageTitle = 'Shopping Bag — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';

$cartItems = [];
$subtotal = 0.0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT p.*, (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS img FROM products p WHERE p.id IN ($in)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $p) {
        $qty = min((int)$p['stock'], (int)$_SESSION['cart'][$p['id']]);
        $price = (float)($p['sale_price'] ?: $p['price']);
        $lineTotal = $price * $qty;
        $subtotal += $lineTotal;
        $cartItems[] = ['product' => $p, 'qty' => $qty, 'price' => $price, 'total' => $lineTotal];
    }
}
?>

<section class="section-pad">
  <div class="container">
    <h1 class="font-serif mb-4"><?= e(t('nav_cart')) ?></h1>
    <?php if (empty($cartItems)): ?>
      <div class="luxe-card p-5 text-center">
        <p class="text-muted mb-3">Your shopping bag is currently empty.</p>
        <a href="<?= e(url('shop.php')) ?>" class="btn btn-luxury"><?= e(t('nav_shop')) ?></a>
      </div>
    <?php else: ?>
      <form method="post" class="row g-4">
        <div class="col-lg-8">
          <div class="luxe-card p-4">
            <table class="table align-middle">
              <thead><tr><th>Product</th><th>Price</th><th style="width:110px;">Qty</th><th>Total</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($cartItems as $ci): $p = $ci['product']; ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-3">
                        <img src="<?= e(media_url($p['img'])) ?>" loading="lazy" class="rounded-3" style="width:60px;height:60px;object-fit:cover;" alt="<?= e(img_alt($p)) ?>">
                        <strong><?= e(field($p, 'name')) ?></strong>
                      </div>
                    </td>
                    <td><?= money($ci['price']) ?></td>
                    <td><input type="number" name="qty[<?= (int)$p['id'] ?>]" value="<?= $ci['qty'] ?>" min="1" max="<?= (int)$p['stock'] ?>" class="form-control form-control-sm"></td>
                    <td class="fw-bold"><?= money($ci['total']) ?></td>
                    <td><button type="submit" name="remove_id" value="<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <button type="submit" class="btn btn-outline-dark btn-sm rounded-pill">Update Bag</button>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="luxe-card p-4">
            <h4 class="font-serif mb-3">Order Summary</h4>
            <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
            <div class="d-flex justify-content-between mb-3 small text-muted"><span>Shipping</span><span>Calculated at checkout</span></div>
            <a href="<?= e(url('checkout.php')) ?>" class="btn btn-luxury w-100"><?= e(t('checkout')) ?></a>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
