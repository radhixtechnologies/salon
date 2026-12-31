<?php
require_once __DIR__ . '/../config/app.php';
if (current_admin()) {
    redirect('admin/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    if (!check_login_rate_limit('admin', 5, 15)) {
        flash('danger', 'Too many failed login attempts. Please wait 15 minutes before trying again.');
        redirect('admin/login.php');
    }

    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT * FROM admin_users WHERE email = ? AND is_active = 1');
    $stmt->execute([$email]);
    $adm = $stmt->fetch();

    if ($adm && password_verify($pass, $adm['password_hash'])) {
        session_regenerate_id(true);
        record_login_attempt('admin', true);
        $_SESSION['admin_id'] = (int)$adm['id'];
        $_SESSION['admin_role'] = $adm['role'];
        db()->prepare('UPDATE admin_users SET last_login = NOW() WHERE id = ?')->execute([$adm['id']]);
        redirect('admin/index.php');
    } else {
        record_login_attempt('admin', false);
        flash('danger', 'Invalid admin email or password.');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — Lumière Luxe Salon</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3" style="background:#1F1B18;">
  <div class="card border-0 rounded-4 shadow-lg p-4 p-md-5" style="width:100%;max-width:440px;background:#FAF7F2;">
    <div class="text-center mb-3">
      <i class="bi bi-stars fs-2" style="color:#C59B6D;"></i>
      <h3 class="mb-1" style="font-family:Georgia,serif;">Lumière Luxe Admin</h3>
      <p class="text-muted small mb-0">Role-Based Salon Management Portal</p>
    </div>

    <?php foreach (get_flashes() as $fl): ?>
      <div class="alert alert-<?= e($fl['type']) ?> small"><?= e($fl['message']) ?></div>
    <?php endforeach; ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Email Address</label>
        <input type="email" name="email" required class="form-control" value="admin@lumiere.salon">
      </div>
      <div class="mb-4">
        <label class="form-label small fw-semibold">Password</label>
        <input type="password" name="password" required class="form-control" placeholder="Admin@123">
      </div>
      <button type="submit" class="btn btn-dark w-100 rounded-pill py-2 fw-semibold">Sign In</button>
    </form>

    <div class="mt-4 p-3 rounded-3 bg-white border small text-muted">
      <strong class="d-block text-dark mb-1">Demo Role Logins (Pass: <code>Admin@123</code>):</strong>
      <div>Super Admin: <code>admin@lumiere.salon</code></div>
      <div>Branch Manager: <code>manager@lumiere.salon</code></div>
      <div>Receptionist: <code>desk@lumiere.salon</code></div>
      <div>Stylist: <code>rhea@lumiere.salon</code></div>
    </div>

    <div class="text-center mt-3">
      <a href="<?= e(url('index.php')) ?>" class="small text-muted text-decoration-none">&larr; Back to Website</a>
    </div>
  </div>
</body>
</html>
