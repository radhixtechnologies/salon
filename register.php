<?php
require_once __DIR__ . '/config/app.php';
if (current_customer()) redirect('account.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($name && $phone && strlen($pass) >= 6) {
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            db()->prepare('INSERT INTO customers (name, email, phone, password_hash) VALUES (?, ?, ?, ?)')
                ->execute([$name, $email ?: null, $phone, $hash]);
            $_SESSION['customer_id'] = (int)db()->lastInsertId();
            flash('success', 'Welcome to Lumière Luxe Salon!');
            redirect('account.php');
        } catch (Throwable $e) {
            flash('danger', 'An account with this email or mobile already exists.');
        }
    } else {
        flash('danger', 'Please fill all fields (password min 6 chars).');
    }
}

$pageTitle = 'Register — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-pad">
  <div class="container" style="max-width:520px;">
    <div class="luxe-card p-4 p-lg-5">
      <h2 class="font-serif text-center mb-4">Create Your Account</h2>
      <form method="post">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label small fw-semibold">Full Name *</label><input type="text" name="name" required class="form-control"></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Mobile Number *</label><input type="tel" name="phone" required class="form-control"></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control"></div>
        <div class="mb-4"><label class="form-label small fw-semibold">Password *</label><input type="password" name="password" minlength="6" required class="form-control"></div>
        <button type="submit" class="btn btn-luxury w-100">Register</button>
      </form>
      <div class="text-center mt-3 small">Already registered? <a href="<?= e(url('login.php')) ?>" class="text-rose fw-semibold">Login</a></div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
