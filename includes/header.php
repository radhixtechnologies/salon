<?php
require_once __DIR__ . '/../config/app.php';

$seoKey = $seoPageKey ?? 'home';
$seoRow = null;
try {
    $sStmt = db()->prepare('SELECT * FROM seo_meta WHERE page_key = ?');
    $sStmt->execute([$seoKey]);
    $seoRow = $sStmt->fetch();
} catch (Throwable $e) {}

$pageTitle = $pageTitle ?? ($seoRow ? field($seoRow, 'meta_title') : get_setting('site_name_' . current_lang(), 'Lumière Luxe Salon & Spa'));
$metaDesc = $metaDesc ?? ($seoRow ? field($seoRow, 'meta_desc') : get_setting('tagline_' . current_lang(), 'Luxury Hair, Skin, Bridal & Spa'));
$ogImage = $ogImage ?? (!empty($seoRow['og_image']) ? media_url($seoRow['og_image']) : 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=1200&q=80');

$siteLogo = get_setting('site_logo');
$siteFavicon = get_setting('site_favicon');
$primaryColor = get_setting('primary_color', '#C59B6D');
$accentColor = get_setting('accent_color', '#B76E79');
$darkColor = get_setting('dark_color', '#1F1B18');

$navCategories = [];
$navBranches = [];
try {
    $navCategories = db()->query('SELECT id, name_en, name_hi, slug FROM service_categories WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
    $navBranches = db()->query('SELECT id, name_en, name_hi, slug, phone, whatsapp, address_en FROM branches WHERE is_active = 1 ORDER BY sort_order ASC')->fetchAll();
} catch (Throwable $e) {}
$primaryBranch = $navBranches[0] ?? ['phone' => get_setting('contact_phone', '+919810012345'), 'whatsapp' => '919810012345', 'address_en' => 'New Delhi'];
$cust = current_customer();
$cartCount = cart_count();
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$langSwitchUrl = function(string $targetLang) use ($currentUri): string {
    $clean = preg_replace('/([&?])lang=(en|hi)/', '', $currentUri);
    $sep = str_contains($clean, '?') ? '&' : '?';
    return $clean . $sep . 'lang=' . $targetLang;
};
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($metaDesc) ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta property="og:type" content="website">
  <?php if ($siteFavicon): ?>
    <link rel="icon" href="<?= e(media_url($siteFavicon)) ?>">
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
  <style>:root{--gold:<?= e($primaryColor) ?>;--rose:<?= e($accentColor) ?>;--text-dark:<?= e($darkColor) ?>;}</style>
  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'BeautySalon',
      'name' => get_setting('site_name_en', 'Lumière Luxe Salon & Spa'),
      'description' => $metaDesc,
      'telephone' => $primaryBranch['phone'],
      'address' => ['@type' => 'PostalAddress', 'streetAddress' => $primaryBranch['address_en'], 'addressCountry' => 'IN'],
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
  </script>
  <script>window.SALON_BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>

<nav class="navbar navbar-expand-xxl sticky-top salon-navbar">
  <div class="container-fluid px-3 px-lg-4">
    <a class="brand-logo" href="<?= e(url('index.php')) ?>">
      <?php if ($siteLogo): ?>
        <img src="<?= e(media_url($siteLogo)) ?>" alt="<?= e(get_setting('site_name_en', 'Lumière Luxe Salon')) ?>" style="height:36px;width:auto;">
      <?php else: ?>
        <i class="bi bi-stars text-gold"></i> Lumière <span>Luxe</span>
      <?php endif; ?>
    </a>

    <div class="d-flex align-items-center gap-2 d-xxl-none">
      <a href="<?= e(url('cart.php')) ?>" class="btn btn-sm btn-outline-dark rounded-pill position-relative" aria-label="Cart">
        <i class="bi bi-bag"></i>
        <span class="badge bg-danger rounded-pill cart-badge-count <?= $cartCount > 0 ? '' : 'd-none' ?>"><?= $cartCount ?></span>
      </a>
      <a href="<?= e(url('book.php')) ?>" class="btn btn-sm btn-luxury d-none d-sm-inline-block"><?= e(t('nav_book_now')) ?></a>
      <button class="navbar-toggler border-0 p-1" type="button" data-bs-toggle="collapse" data-bs-target="#mainSalonNav" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse" id="mainSalonNav">
      <ul class="navbar-nav mx-auto align-items-xxl-center">
        <li class="nav-item"><a class="nav-link" href="<?= e(url('index.php')) ?>"><?= e(t('nav_home')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('about.php')) ?>"><?= e(t('nav_about')) ?></a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="<?= e(url('services.php')) ?>" data-bs-toggle="dropdown"><?= e(t('nav_services')) ?></a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item fw-semibold" href="<?= e(url('services.php')) ?>"><?= e(t('view_all_services')) ?></a></li>
            <li><hr class="dropdown-divider"></li>
            <?php foreach ($navCategories as $cat): ?>
              <li><a class="dropdown-item" href="<?= e(url('services.php?category=' . $cat['slug'])) ?>"><?= e(field($cat, 'name')) ?></a></li>
            <?php endforeach; ?>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-rose" href="<?= e(url('bridal-enquiry.php')) ?>"><i class="bi bi-heart me-1"></i> <?= e(t('nav_bridal_enquiry')) ?></a></li>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('packages.php')) ?>"><?= e(t('nav_packages')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('team.php')) ?>"><?= e(t('nav_team')) ?></a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="<?= e(url('gallery.php')) ?>" data-bs-toggle="dropdown"><?= e(t('nav_gallery')) ?></a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= e(url('gallery.php')) ?>"><i class="bi bi-images me-1"></i> <?= e(t('nav_photos')) ?></a></li>
            <li><a class="dropdown-item" href="<?= e(url('videos.php')) ?>"><i class="bi bi-play-circle me-1"></i> <?= e(t('nav_videos')) ?></a></li>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('shop.php')) ?>"><?= e(t('nav_shop')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('blog.php')) ?>"><?= e(t('nav_blog')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('membership-giftcards.php')) ?>"><?= e(t('nav_membership')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('faqs.php')) ?>"><?= e(t('nav_faqs')) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(url('contact.php')) ?>"><?= e(t('nav_contact')) ?></a></li>
      </ul>

      <div class="d-flex flex-wrap align-items-center gap-2 mt-3 mt-xxl-0 pt-2 pt-xxl-0 border-top border-xxl-0 flex-shrink-0">
        <div class="btn-group btn-group-sm" role="group">
          <a href="<?= e($langSwitchUrl('en')) ?>" class="btn <?= current_lang() === 'en' ? 'btn-dark' : 'btn-outline-secondary' ?>">EN</a>
          <a href="<?= e($langSwitchUrl('hi')) ?>" class="btn <?= current_lang() === 'hi' ? 'btn-dark' : 'btn-outline-secondary' ?>">हिंदी</a>
        </div>
        <a href="<?= e(url($cust ? 'account.php' : 'login.php')) ?>" class="btn btn-sm btn-outline-dark rounded-pill" title="<?= e(t($cust ? 'nav_account' : 'nav_login')) ?>">
          <i class="bi bi-person-circle"></i>
          <span class="d-xxl-none ms-1"><?= e(t($cust ? 'nav_account' : 'nav_login')) ?></span>
        </a>
        <a href="<?= e(url('cart.php')) ?>" class="btn btn-sm btn-outline-dark rounded-pill position-relative d-none d-xxl-inline-flex align-items-center" title="<?= e(t('nav_cart')) ?>">
          <i class="bi bi-bag"></i>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger cart-badge-count <?= $cartCount > 0 ? '' : 'd-none' ?>"><?= $cartCount ?></span>
        </a>
        <a href="<?= e(url('book.php')) ?>" class="btn btn-luxury btn-sm d-none d-xxl-inline-block text-nowrap"><?= e(t('nav_book_now')) ?></a>
        <?php if (current_admin()): ?>
          <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-sm btn-dark rounded-pill text-nowrap" title="Admin Dashboard"><i class="bi bi-speedometer2 me-1"></i>Admin</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<?php foreach (get_flashes() as $fl): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($fl['type']) ?> alert-dismissible fade show rounded-4 shadow-sm" role="alert">
      <?= e($fl['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  </div>
<?php endforeach; ?>
