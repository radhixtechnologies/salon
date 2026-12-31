<?php
$adminTitle = 'Shop Products & Orders';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin', 'branch_manager', 'receptionist']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'save_product' && $can(['super_admin', 'branch_manager'])) {
        $id = (int)($_POST['id'] ?? 0);
        $img = handle_upload($_FILES['image_file'] ?? [], 'products') ?: trim($_POST['image_url'] ?? '');
        $alt = trim($_POST['alt_text'] ?? '') ?: trim($_POST['name_en']);
        $descEn = sanitize_html($_POST['desc_en'] ?? '');
        $descHi = sanitize_html($_POST['desc_hi'] ?? '');

        if ($id > 0) {
            db()->prepare("UPDATE products SET category_id=?, name_en=?, name_hi=?, sku=?, short_desc_en=?, short_desc_hi=?, description_en=?, description_hi=?, price=?, sale_price=?, stock=?, low_stock_threshold=?, sort_order=?, is_active=? WHERE id=?")
                ->execute([(int)$_POST['category_id'], trim($_POST['name_en']), trim($_POST['name_hi']), trim($_POST['sku']), trim($_POST['short_en']), trim($_POST['short_hi']), $descEn, $descHi, (float)$_POST['price'], $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null, (int)$_POST['stock'], (int)$_POST['low_stock'], (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0, $id]);
            if ($img !== '') {
                db()->prepare('DELETE FROM product_images WHERE product_id = ? AND is_primary = 1')->execute([$id]);
                db()->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary) VALUES (?, ?, ?, 1)')->execute([$id, $img, $alt]);
            }
            flash('success', 'Product updated!');
        } else {
            db()->prepare("INSERT INTO products (category_id, name_en, name_hi, slug, sku, short_desc_en, short_desc_hi, description_en, description_hi, price, sale_price, stock, low_stock_threshold, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([(int)$_POST['category_id'], trim($_POST['name_en']), trim($_POST['name_hi']), slugify($_POST['name_en']) . '-' . rand(10,99), trim($_POST['sku']), trim($_POST['short_en']), trim($_POST['short_hi']), $descEn, $descHi, (float)$_POST['price'], $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null, (int)$_POST['stock'], (int)$_POST['low_stock'], (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0]);
            $pid = (int)db()->lastInsertId();
            if ($img !== '') {
                db()->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary) VALUES (?, ?, ?, 1)')->execute([$pid, $img, $alt]);
            }
            flash('success', 'Product added!');
        }
    } elseif ($act === 'toggle_product' && $can(['super_admin', 'branch_manager'])) {
        db()->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['id']]);
    } elseif ($act === 'delete_product' && $can(['super_admin', 'branch_manager'])) {
        db()->prepare('DELETE FROM products WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Product deleted.');
    } elseif ($act === 'update_order') {
        db()->prepare('UPDATE orders SET order_status = ?, tracking_note = ? WHERE id = ?')
            ->execute([$_POST['order_status'], trim($_POST['tracking_note']), (int)$_POST['order_id']]);
        flash('success', 'Order updated!');
    }
    redirect('admin/shop.php');
}

$edit = null;
$editImg = null;
if (isset($_GET['edit']) && $can(['super_admin', 'branch_manager'])) {
    $st = db()->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $edit = $st->fetch();
    if ($edit) {
        $im = db()->prepare('SELECT image_path, alt_text FROM product_images WHERE product_id = ? ORDER BY is_primary DESC LIMIT 1');
        $im->execute([$edit['id']]);
        $editImg = $im->fetch();
    }
}

$cats = db()->query('SELECT * FROM product_categories')->fetchAll();
$products = db()->query('SELECT * FROM products ORDER BY sort_order ASC, id DESC')->fetchAll();
$orders = db()->query('SELECT * FROM orders ORDER BY id DESC LIMIT 50')->fetchAll();
?>

<?php if ($can(['super_admin', 'branch_manager'])): ?>
<div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
  <h5><?= $edit ? 'Edit Product' : 'Add Product' ?></h5>
  <form method="post" enctype="multipart/form-data" class="row g-2">
    <?= csrf_field() ?><input type="hidden" name="action" value="save_product"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="col-md-3"><select name="category_id" class="form-select form-select-sm"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ($edit['category_id']??0)==$c['id']?'selected':'' ?>><?= e($c['name_en']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><input type="text" name="name_en" required value="<?= e($edit['name_en'] ?? '') ?>" placeholder="Name (EN) *" class="form-control form-control-sm"></div>
    <div class="col-md-3"><input type="text" name="name_hi" required value="<?= e($edit['name_hi'] ?? '') ?>" placeholder="Name (HI) *" class="form-control form-control-sm"></div>
    <div class="col-md-2"><input type="text" name="sku" value="<?= e($edit['sku'] ?? '') ?>" placeholder="SKU" class="form-control form-control-sm"></div>
    <div class="col-md-1"><input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>" placeholder="Sort" class="form-control form-control-sm"></div>
    <div class="col-md-6"><input type="text" name="short_en" value="<?= e($edit['short_desc_en'] ?? '') ?>" placeholder="Short Desc (EN)" class="form-control form-control-sm"></div>
    <div class="col-md-6"><input type="text" name="short_hi" value="<?= e($edit['short_desc_hi'] ?? '') ?>" placeholder="Short Desc (HI)" class="form-control form-control-sm"></div>
    <div class="col-md-6"><textarea name="desc_en" placeholder="Description (EN)" class="form-control form-control-sm"><?= e($edit['description_en'] ?? '') ?></textarea></div>
    <div class="col-md-6"><textarea name="desc_hi" placeholder="Description (HI)" class="form-control form-control-sm"><?= e($edit['description_hi'] ?? '') ?></textarea></div>
    <div class="col-md-2"><input type="number" name="price" required value="<?= e($edit['price'] ?? '') ?>" placeholder="Price ₹" class="form-control form-control-sm"></div>
    <div class="col-md-2"><input type="number" name="sale_price" value="<?= e($edit['sale_price'] ?? '') ?>" placeholder="Sale Price" class="form-control form-control-sm"></div>
    <div class="col-md-1"><input type="number" name="stock" value="<?= (int)($edit['stock'] ?? 15) ?>" placeholder="Stock" class="form-control form-control-sm"></div>
    <div class="col-md-1"><input type="number" name="low_stock" value="<?= (int)($edit['low_stock_threshold'] ?? 5) ?>" placeholder="Alert" class="form-control form-control-sm"></div>
    <div class="col-md-2"><input type="file" name="image_file" accept="image/*" class="form-control form-control-sm"></div>
    <div class="col-md-2"><input type="url" name="image_url" value="<?= e($editImg['image_path'] ?? '') ?>" placeholder="Image URL" class="form-control form-control-sm"></div>
    <div class="col-md-2"><input type="text" name="alt_text" required value="<?= e($editImg['alt_text'] ?? '') ?>" placeholder="Alt Text *" class="form-control form-control-sm"></div>
    <div class="col-12 d-flex justify-content-between align-items-center mt-2">
      <div class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" <?= !isset($edit) || !empty($edit['is_active']) ? 'checked' : '' ?>><label class="small">Active</label></div>
      <div>
        <?php if ($edit): ?><a href="shop.php" class="btn btn-sm btn-outline-secondary rounded-pill me-2">Cancel</a><?php endif; ?>
        <button class="btn btn-dark btn-sm rounded-pill px-4">Save Product</button>
      </div>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h6>Inventory</h6>
      <div class="table-responsive">
        <table class="table table-sm small align-middle">
          <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td><?= e($p['name_en']) ?></td>
                <td><?= money($p['sale_price'] ?: $p['price']) ?></td>
                <td><span class="badge <?= $p['stock'] <= $p['low_stock_threshold'] ? 'bg-danger' : 'bg-success' ?>"><?= (int)$p['stock'] ?></span></td>
                <td>
                  <?php if ($can(['super_admin', 'branch_manager'])): ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_product"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm <?= $p['is_active']?'btn-success':'btn-secondary' ?>"><?= $p['is_active']?'On':'Off' ?></button></form>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($can(['super_admin', 'branch_manager'])): ?>
                    <a href="?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-dark"><i class="bi bi-pencil"></i></a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete product?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_product"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h6>Customer Orders</h6>
      <div class="table-responsive">
        <table class="table table-sm small align-middle">
          <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Update</th></tr></thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td class="fw-bold"><?= e($o['order_number']) ?></td>
                <td><?= e($o['customer_name']) ?><br><small><?= e($o['customer_phone']) ?></small></td>
                <td><?= money($o['total_amount']) ?></td>
                <td><span class="badge bg-dark"><?= e($o['order_status']) ?></span></td>
                <td>
                  <form method="post" class="d-flex gap-1">
                    <?= csrf_field() ?><input type="hidden" name="action" value="update_order"><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                    <select name="order_status" class="form-select form-select-sm">
                      <?php foreach (['placed','processing','shipped','delivered','cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $o['order_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input type="text" name="tracking_note" value="<?= e($o['tracking_note']) ?>" placeholder="Tracking..." class="form-control form-control-sm">
                    <button class="btn btn-sm btn-dark">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
