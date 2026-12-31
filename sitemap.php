<?php
require_once __DIR__ . '/config/app.php';
header('Content-Type: application/xml; charset=utf-8');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$base = $scheme . '://' . $host . BASE_URL;

$urls = [
    $base . '/',
    $base . '/about.php',
    $base . '/services.php',
    $base . '/packages.php',
    $base . '/team.php',
    $base . '/gallery.php',
    $base . '/videos.php',
    $base . '/shop.php',
    $base . '/blog.php',
    $base . '/membership-giftcards.php',
    $base . '/faqs.php',
    $base . '/contact.php',
    $base . '/bridal-enquiry.php',
    $base . '/beauty-quiz.php',
    $base . '/book.php',
];

foreach (db()->query('SELECT slug FROM branches WHERE is_active = 1')->fetchAll() as $b) {
    $urls[] = $base . '/branch/' . $b['slug'];
}
foreach (db()->query('SELECT slug FROM services WHERE is_active = 1')->fetchAll() as $s) {
    $urls[] = $base . '/service/' . $s['slug'];
}
foreach (db()->query('SELECT slug FROM blog_posts WHERE is_active = 1')->fetchAll() as $p) {
    $urls[] = $base . '/blog/' . $p['slug'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo "  <url><loc>" . htmlspecialchars($u, ENT_XML1, 'UTF-8') . "</loc><changefreq>weekly</changefreq></url>\n";
}
echo "</urlset>\n";
