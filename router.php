<?php
/**
 * Router for PHP built-in server: php -S localhost:8000 router.php
 * Mirrors .htaccess SEO-friendly URLs locally.
 */
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$fullPath = __DIR__ . $uri;

// Serve static files directly
if ($uri !== '/' && file_exists($fullPath) && !is_dir($fullPath)) {
    return false;
}

// SEO-friendly routes
if (preg_match('#^/branch/([a-z0-9-]+)$#i', $uri, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/branch.php';
    exit;
}
if (preg_match('#^/service/([a-z0-9-]+)$#i', $uri, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/service.php';
    exit;
}
if (preg_match('#^/blog/([a-z0-9-]+)$#i', $uri, $m)) {
    $_GET['slug'] = $m[1];
    require __DIR__ . '/blog-detail.php';
    exit;
}
if ($uri === '/sitemap.xml') {
    require __DIR__ . '/sitemap.php';
    exit;
}

// Fallback to index.php if root
if ($uri === '/' || $uri === '') {
    require __DIR__ . '/index.php';
    exit;
}

// Direct PHP file resolution
if (file_exists($fullPath . '.php')) {
    require $fullPath . '.php';
    exit;
}

http_response_code(404);
require __DIR__ . '/index.php';
