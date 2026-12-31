<?php
/**
 * Core Application Bootstrap, Security Hardening, Bilingual Helpers & Utilities
 */
date_default_timezone_set('Asia/Kolkata');
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');

// Base URL auto-detection (works in subdirectory or domain root)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$baseDir = '';
if (strpos($scriptName, '/admin/') !== false) {
    $baseDir = substr($scriptName, 0, strpos($scriptName, '/admin/'));
} elseif (strpos($scriptName, '/api/') !== false) {
    $baseDir = substr($scriptName, 0, strpos($scriptName, '/api/'));
} else {
    $baseDir = str_replace('\\', '/', dirname($scriptName));
}
$baseDir = rtrim($baseDir, '/');
if ($baseDir === '' || $baseDir === '.') {
    $baseDir = '';
}
define('BASE_URL', $baseDir);

require_once __DIR__ . '/database.php';

// Language Selection (en | hi)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'hi'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}
$CURRENT_LANG = $_SESSION['lang'] ?? 'en';
$LANG_STRINGS = require ROOT_PATH . '/lang/' . $CURRENT_LANG . '.php';

function current_lang(): string
{
    global $CURRENT_LANG;
    return $CURRENT_LANG;
}

function t(string $key, ?string $default = null): string
{
    global $LANG_STRINGS;
    return $LANG_STRINGS[$key] ?? ($default ?? $key);
}

function field(array $row, string $baseCol): string
{
    $lang = current_lang();
    $key = $baseCol . '_' . $lang;
    if (!empty($row[$key])) {
        return (string)$row[$key];
    }
    return (string)($row[$baseCol . '_en'] ?? ($row[$baseCol] ?? ''));
}

/**
 * Mandatory Image Alt Text Helper (with fallback to item title/name)
 */
function img_alt(array $row, string $altCol = 'alt_text', string $fallbackCol = 'name'): string
{
    if (!empty($row[$altCol])) {
        return (string)$row[$altCol];
    }
    $fb = field($row, $fallbackCol);
    if ($fb !== '') {
        return $fb;
    }
    return (string)($row['title_en'] ?? $row['name_en'] ?? 'Lumière Luxe Salon');
}

function e(?string $str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize CKEditor HTML: strip dangerous tags/attributes & enforce img alt
 */
function sanitize_html(?string $html): string
{
    $html = (string)$html;
    if ($html === '') return '';
    $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
    $html = preg_replace('/\son\w+\s*=\s*(["\']).*?\1/is', '', $html);
    $html = preg_replace('/javascript\s*:/i', '', $html);
    // Ensure every <img> in CKEditor content has an alt attribute
    $html = preg_replace_callback('/<img\b([^>]*)>/i', function ($m) {
        $attrs = $m[1];
        if (!preg_match('/\balt\s*=\s*(["\'])(.*?)\1/i', $attrs, $am) || trim($am[2]) === '') {
            $attrs .= ' alt="Lumière Luxe Salon editorial image"';
        }
        return '<img loading="lazy"' . $attrs . '>';
    }, $html);
    return $html;
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . ($path !== '' ? '/' . $path : '/');
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function all_settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            $stmt = db()->query('SELECT setting_key, setting_value FROM settings');
            foreach ($stmt->fetchAll() as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {}
    }
    return $cache;
}

function get_setting(string $key, string $default = ''): string
{
    $settings = all_settings();
    return $settings[$key] ?? $default;
}

function money(float|int|string $amount): string
{
    $sym = get_setting('currency_symbol', '₹');
    return $sym . number_format((float)$amount, 0, '.', ',');
}

// CSRF Protection
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Login Rate Limiting (5 attempts per 15 mins per IP)
function check_login_rate_limit(string $scope = 'admin', int $maxAttempts = 5, int $windowMinutes = 15): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND scope = ? AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)");
    $stmt->execute([$ip, $scope, $windowMinutes]);
    return (int)$stmt->fetchColumn() < $maxAttempts;
}

function record_login_attempt(string $scope = 'admin', bool $clear = false): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if ($clear) {
        db()->prepare('DELETE FROM login_attempts WHERE ip_address = ? AND scope = ?')->execute([$ip, $scope]);
        return;
    }
    db()->prepare('INSERT INTO login_attempts (ip_address, scope, attempted_at) VALUES (?, ?, NOW())')->execute([$ip, $scope]);
}

// Flash Messages
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/**
 * Validated Image/Video Upload + Automatic WebP Conversion for JPG/PNG
 */
function handle_upload(array $file, string $subdir = 'general', array $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'mp4'], int $maxBytes = 5242880): ?string
{
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4'];
    if (!in_array($mime, $allowedMimes, true)) {
        return null;
    }

    $dir = UPLOAD_PATH . '/' . trim($subdir, '/');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $baseName = date('Ymd_His_') . bin2hex(random_bytes(4));

    // Convert JPG/PNG to WebP if GD supports it
    if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && function_exists('imagewebp')) {
        $img = $ext === 'png' ? @imagecreatefrompng($file['tmp_name']) : @imagecreatefromjpeg($file['tmp_name']);
        if ($img) {
            if ($ext === 'png') {
                imagepalettetotruecolor($img);
                imagealphablending($img, true);
                imagesavealpha($img, true);
            }
            $webpDest = $dir . '/' . $baseName . '.webp';
            if (imagewebp($img, $webpDest, 84)) {
                imagedestroy($img);
                return 'uploads/' . trim($subdir, '/') . '/' . $baseName . '.webp';
            }
            imagedestroy($img);
        }
    }

    $dest = $dir . '/' . $baseName . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'uploads/' . trim($subdir, '/') . '/' . $baseName . '.' . $ext;
    }
    return null;
}

function media_url(?string $path, string $fallback = 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=800&q=80'): string
{
    if (empty($path)) {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url($path);
}

// Auth Helpers
function current_customer(): ?array
{
    if (empty($_SESSION['customer_id'])) return null;
    static $cust = null;
    if ($cust === null || (int)$cust['id'] !== (int)$_SESSION['customer_id']) {
        $stmt = db()->prepare('SELECT * FROM customers WHERE id = ? AND is_active = 1');
        $stmt->execute([$_SESSION['customer_id']]);
        $cust = $stmt->fetch() ?: null;
    }
    return $cust;
}

function require_customer(): array
{
    $c = current_customer();
    if (!$c) {
        flash('warning', t('login_required'));
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? 'account.php'));
    }
    return $c;
}

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) return null;
    static $adm = null;
    if ($adm === null || (int)$adm['id'] !== (int)$_SESSION['admin_id']) {
        $stmt = db()->prepare('SELECT * FROM admin_users WHERE id = ? AND is_active = 1');
        $stmt->execute([$_SESSION['admin_id']]);
        $adm = $stmt->fetch() ?: null;
    }
    return $adm;
}

function require_admin(): array
{
    $a = current_admin();
    if (!$a) {
        redirect('admin/login.php');
    }
    return $a;
}

function require_admin_role(array $allowedRoles): array
{
    $a = require_admin();
    if (!in_array($a['role'], $allowedRoles, true)) {
        http_response_code(403);
        flash('danger', 'Access denied: your role (' . $a['role'] . ') does not have permission for this module.');
        redirect('admin/index.php');
    }
    return $a;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item-' . time();
}

function cart_count(): int
{
    $cart = $_SESSION['cart'] ?? [];
    $count = 0;
    foreach ($cart as $qty) {
        $count += (int)$qty;
    }
    return $count;
}
