<?php
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$productId = (int)($_POST['product_id'] ?? 0);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'add' && $productId > 0) {
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    $stmt = db()->prepare('SELECT id, stock FROM products WHERE id = ? AND is_active = 1');
    $stmt->execute([$productId]);
    $prod = $stmt->fetch();
    if (!$prod || (int)$prod['stock'] <= 0) {
        echo json_encode(['ok' => false, 'message' => t('out_of_stock')]);
        exit;
    }
    $_SESSION['cart'][$productId] = min((int)$prod['stock'], ($_SESSION['cart'][$productId] ?? 0) + $qty);
    echo json_encode(['ok' => true, 'cart_count' => cart_count(), 'message' => 'Added to shopping bag!']);
    exit;
}

if ($action === 'wishlist' && $productId > 0) {
    $cust = current_customer();
    if (!$cust) {
        echo json_encode(['ok' => false, 'redirect' => url('login.php')]);
        exit;
    }
    $chk = db()->prepare('SELECT id FROM wishlists WHERE customer_id = ? AND product_id = ?');
    $chk->execute([$cust['id'], $productId]);
    if ($chk->fetch()) {
        db()->prepare('DELETE FROM wishlists WHERE customer_id = ? AND product_id = ?')->execute([$cust['id'], $productId]);
        echo json_encode(['ok' => true, 'wishlisted' => false, 'message' => 'Removed from wishlist']);
    } else {
        db()->prepare('INSERT INTO wishlists (customer_id, product_id) VALUES (?, ?)')->execute([$cust['id'], $productId]);
        echo json_encode(['ok' => true, 'wishlisted' => true, 'message' => 'Saved to wishlist!']);
    }
    exit;
}

echo json_encode(['ok' => false, 'message' => 'Invalid request']);
