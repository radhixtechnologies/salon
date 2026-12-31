<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/notifications.php';

if (current_customer()) {
    redirect('account.php');
}

$otpSent = false;
$otpPhone = $_SESSION['otp_phone'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $mode = $_POST['mode'] ?? 'password';

    if ($mode === 'password') {
        if (!check_login_rate_limit('customer', 5, 15)) {
            flash('danger', 'Too many failed login attempts. Please wait 15 minutes.');
            redirect('login.php');
        }
        $ident = trim($_POST['identifier'] ?? '');
        $pass = $_POST['password'] ?? '';
        $stmt = db()->prepare('SELECT * FROM customers WHERE (email = ? OR phone = ?) AND is_active = 1');
        $stmt->execute([$ident, $ident]);
        $cust = $stmt->fetch();
        if ($cust && !empty($cust['password_hash']) && password_verify($pass, $cust['password_hash'])) {
            session_regenerate_id(true);
            record_login_attempt('customer', true);
            $_SESSION['customer_id'] = (int)$cust['id'];
            flash('success', 'Welcome back, ' . $cust['name'] . '!');
            redirect($_GET['next'] ?? 'account.php');
        } else {
            record_login_attempt('customer', false);
            flash('danger', 'Invalid email/mobile or password.');
        }
    } elseif ($mode === 'send_otp') {
        $phone = trim($_POST['phone'] ?? '');
        $stmt = db()->prepare('SELECT * FROM customers WHERE phone = ? AND is_active = 1');
        $stmt->execute([$phone]);
        $cust = $stmt->fetch();
        if (!$cust) {
            // Auto-create lightweight guest account for seamless OTP onboarding
            db()->prepare('INSERT INTO customers (name, phone) VALUES (?, ?)')->execute(['Guest ' . substr($phone, -4), $phone]);
            $cid = (int)db()->lastInsertId();
        } else {
            $cid = (int)$cust['id'];
        }
        $otp = (string)random_int(100000, 999999);
        $exp = date('Y-m-d H:i:s', time() + 600);
        db()->prepare('UPDATE customers SET otp_code = ?, otp_expires_at = ? WHERE id = ?')->execute([$otp, $exp, $cid]);
        send_salon_sms($phone, "Your Lumiere Salon login OTP is {$otp}. Valid for 10 minutes.");
        $_SESSION['otp_phone'] = $phone;
        $_SESSION['demo_otp'] = $otp; // Helpful for local testing when SMS gateway isn't configured
        $otpSent = true;
        $otpPhone = $phone;
        flash('info', "OTP sent to {$phone}. (Demo OTP: {$otp})");
    } elseif ($mode === 'verify_otp') {
        $phone = trim($_POST['phone'] ?? ($_SESSION['otp_phone'] ?? ''));
        $otp = trim($_POST['otp_code'] ?? '');
        $stmt = db()->prepare('SELECT * FROM customers WHERE phone = ? AND otp_code = ? AND otp_expires_at >= NOW() AND is_active = 1');
        $stmt->execute([$phone, $otp]);
        $cust = $stmt->fetch();
        if ($cust) {
            db()->prepare('UPDATE customers SET otp_code = NULL, otp_expires_at = NULL WHERE id = ?')->execute([$cust['id']]);
            unset($_SESSION['otp_phone'], $_SESSION['demo_otp']);
            $_SESSION['customer_id'] = (int)$cust['id'];
            flash('success', 'Logged in successfully!');
            redirect($_GET['next'] ?? 'account.php');
        } else {
            $otpSent = true;
            flash('danger', 'Invalid or expired OTP.');
        }
    }
}

$pageTitle = 'Customer Login — Lumière Luxe Salon';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section-pad">
  <div class="container" style="max-width:520px;">
    <div class="luxe-card p-4 p-lg-5">
      <h2 class="font-serif text-center mb-4"><?= e(t('nav_login')) ?></h2>

      <ul class="nav nav-pills nav-fill mb-4 bg-sand p-1 rounded-pill" role="tablist">
        <li class="nav-item"><button class="nav-link active rounded-pill" data-bs-toggle="pill" data-bs-target="#tabPass">Password</button></li>
        <li class="nav-item"><button class="nav-link rounded-pill <?= $otpSent ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tabOtp">Mobile OTP</button></li>
      </ul>

      <div class="tab-content">
        <div class="tab-pane fade <?= $otpSent ? '' : 'show active' ?>" id="tabPass">
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="password">
            <div class="mb-3">
              <label class="form-label small fw-semibold"><?= e(t('email_or_mobile')) ?></label>
              <input type="text" name="identifier" required class="form-control">
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold"><?= e(t('password')) ?></label>
              <input type="password" name="password" required class="form-control">
            </div>
            <button type="submit" class="btn btn-luxury w-100"><?= e(t('nav_login')) ?></button>
          </form>
        </div>

        <div class="tab-pane fade <?= $otpSent ? 'show active' : '' ?>" id="tabOtp">
          <form method="post" class="mb-3">
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="send_otp">
            <div class="input-group">
              <input type="tel" name="phone" required class="form-control" placeholder="10-digit mobile number" value="<?= e($otpPhone) ?>">
              <button type="submit" class="btn btn-outline-dark"><?= e(t('send_otp')) ?></button>
            </div>
          </form>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="verify_otp">
            <input type="hidden" name="phone" value="<?= e($otpPhone) ?>">
            <div class="mb-3">
              <input type="text" name="otp_code" required class="form-control" placeholder="Enter 6-digit OTP">
            </div>
            <button type="submit" class="btn btn-luxury w-100"><?= e(t('verify_otp')) ?></button>
          </form>
        </div>
      </div>

      <div class="text-center mt-4 small">
        New to Lumière? <a href="<?= e(url('register.php')) ?>" class="text-rose fw-semibold">Create an Account</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
