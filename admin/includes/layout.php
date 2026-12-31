<?php
require_once __DIR__ . '/../../config/app.php';
$admin = require_admin();
$role = $admin['role'];
$currentPage = basename($_SERVER['SCRIPT_NAME']);

$roleLabels = [
    'super_admin' => 'Super Admin',
    'branch_manager' => 'Branch Manager',
    'receptionist' => 'Receptionist',
    'stylist' => 'Stylist',
];
$can = function (array $roles) use ($role): bool {
    return in_array($role, $roles, true);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($adminTitle ?? 'Admin Panel') ?> — Lumière Luxe Salon</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <style>
    body { background:#FAF7F2; font-family: system-ui, sans-serif; }
    .admin-sidebar { width:260px; min-height:100vh; background:#1F1B18; color:#E5DCD3; flex-shrink:0; transition: width 0.25s ease, padding 0.25s ease; overflow:hidden; }
    .admin-sidebar.collapsed { width:0 !important; padding:0 !important; }
    .admin-sidebar a, .mobile-admin-nav a { color:#D5C8BC; text-decoration:none; padding:0.55rem 0.9rem; border-radius:10px; display:flex; align-items:center; gap:0.6rem; font-size:0.88rem; white-space:nowrap; }
    .admin-sidebar a:hover, .admin-sidebar a.active, .mobile-admin-nav a:hover, .mobile-admin-nav a.active { background:rgba(197,155,109,0.2); color:#C59B6D; }
    .ck-editor__editable { min-height: 150px; }
  </style>
</head>
<body>
<?php
$renderNavLinks = function () use ($currentPage, $can) {
    ob_start(); ?>
      <a href="<?= e(url('admin/index.php')) ?>" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <a href="<?= e(url('admin/bookings.php')) ?>" class="<?= $currentPage === 'bookings.php' ? 'active' : '' ?>"><i class="bi bi-calendar-check"></i> Bookings &amp; Calendar</a>

      <?php if ($can(['super_admin', 'branch_manager'])): ?>
        <a href="<?= e(url('admin/sliders.php')) ?>" class="<?= $currentPage === 'sliders.php' ? 'active' : '' ?>"><i class="bi bi-sliders"></i> Hero Sliders</a>
        <a href="<?= e(url('admin/services.php')) ?>" class="<?= $currentPage === 'services.php' ? 'active' : '' ?>"><i class="bi bi-scissors"></i> Services &amp; Categories</a>
        <a href="<?= e(url('admin/packages.php')) ?>" class="<?= $currentPage === 'packages.php' ? 'active' : '' ?>"><i class="bi bi-gift"></i> Packages &amp; Offers</a>
        <a href="<?= e(url('admin/branches.php')) ?>" class="<?= $currentPage === 'branches.php' ? 'active' : '' ?>"><i class="bi bi-geo-alt"></i> Branches &amp; Holidays</a>
      <?php endif; ?>

      <a href="<?= e(url('admin/team.php')) ?>" class="<?= $currentPage === 'team.php' ? 'active' : '' ?>"><i class="bi bi-people"></i> Team &amp; Schedules</a>

      <?php if ($can(['super_admin', 'branch_manager'])): ?>
        <a href="<?= e(url('admin/gallery.php')) ?>" class="<?= $currentPage === 'gallery.php' ? 'active' : '' ?>"><i class="bi bi-images"></i> Gallery &amp; Videos</a>
        <a href="<?= e(url('admin/blog.php')) ?>" class="<?= $currentPage === 'blog.php' ? 'active' : '' ?>"><i class="bi bi-journal-richtext"></i> Blog &amp; CMS Pages</a>
      <?php endif; ?>

      <?php if ($can(['super_admin', 'branch_manager', 'receptionist'])): ?>
        <a href="<?= e(url('admin/shop.php')) ?>" class="<?= $currentPage === 'shop.php' ? 'active' : '' ?>"><i class="bi bi-bag"></i> Shop &amp; Orders</a>
        <a href="<?= e(url('admin/customers.php')) ?>" class="<?= $currentPage === 'customers.php' ? 'active' : '' ?>"><i class="bi bi-person-badge"></i> Customers &amp; Payments</a>
        <a href="<?= e(url('admin/enquiries.php')) ?>" class="<?= $currentPage === 'enquiries.php' ? 'active' : '' ?>"><i class="bi bi-envelope"></i> Bridal &amp; Enquiries</a>
      <?php endif; ?>

      <?php if ($can(['super_admin'])): ?>
        <a href="<?= e(url('admin/marketing.php')) ?>" class="<?= $currentPage === 'marketing.php' ? 'active' : '' ?>"><i class="bi bi-megaphone"></i> Coupons, Quiz &amp; Popup</a>
        <a href="<?= e(url('admin/seo-lang.php')) ?>" class="<?= $currentPage === 'seo-lang.php' ? 'active' : '' ?>"><i class="bi bi-globe"></i> SEO &amp; Languages</a>
        <a href="<?= e(url('admin/settings.php')) ?>" class="<?= $currentPage === 'settings.php' ? 'active' : '' ?>"><i class="bi bi-gear"></i> Site Settings</a>
      <?php endif; ?>
    <?php return ob_get_clean();
};
?>
<div class="d-flex">
  <aside id="desktopAdminSidebar" class="admin-sidebar p-3 d-none d-lg-flex flex-column">
    <div class="px-2 mb-3">
      <h5 class="text-white mb-0" style="font-family:Georgia,serif;"><i class="bi bi-stars text-warning"></i> Lumière Admin</h5>
      <span class="badge bg-warning text-dark mt-1"><?= e($roleLabels[$role] ?? $role) ?></span>
    </div>
    <nav class="d-flex flex-column gap-1"><?= $renderNavLinks() ?></nav>
    <div class="pt-3 border-top border-secondary mt-3">
      <a href="<?= e(url('index.php')) ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i> View Website</a>
      <a href="<?= e(url('admin/logout.php')) ?>" class="text-danger"><i class="bi bi-power"></i> Logout</a>
    </div>
  </aside>

  <!-- Mobile Offcanvas Sidebar -->
  <div class="offcanvas offcanvas-start text-bg-dark mobile-admin-nav" tabindex="-1" id="mobileAdminNav" style="background:#1F1B18 !important;width:270px;">
    <div class="offcanvas-header border-bottom border-secondary">
      <div>
        <h5 class="offcanvas-title text-white mb-0" style="font-family:Georgia,serif;"><i class="bi bi-stars text-warning"></i> Lumière Admin</h5>
        <span class="badge bg-warning text-dark mt-1"><?= e($roleLabels[$role] ?? $role) ?></span>
      </div>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-3">
      <nav class="d-flex flex-column gap-1"><?= $renderNavLinks() ?></nav>
      <div class="pt-3 border-top border-secondary mt-3">
        <a href="<?= e(url('index.php')) ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i> View Website</a>
        <a href="<?= e(url('admin/logout.php')) ?>" class="text-danger"><i class="bi bi-power"></i> Logout</a>
      </div>
    </div>
  </div>

  <main class="flex-grow-1 p-3 p-lg-4" style="min-width:0;overflow-x:hidden;">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-outline-dark d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileAdminNav" aria-label="Toggle Menu"><i class="bi bi-list fs-5"></i></button>
        <button class="btn btn-sm btn-outline-dark d-none d-lg-inline-flex align-items-center" type="button" id="sidebarToggleBtn" title="Toggle Sidebar"><i class="bi bi-layout-sidebar-inset"></i></button>
        <h4 class="mb-0" style="font-family:Georgia,serif;"><?= e($adminTitle ?? 'Dashboard') ?></h4>
      </div>
      <div class="small text-muted">
        <strong><?= e($admin['name']) ?></strong>
        <span class="badge bg-dark ms-1"><?= e($roleLabels[$role] ?? $role) ?></span>
      </div>
    </div>
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const sb = document.getElementById('desktopAdminSidebar');
        const btn = document.getElementById('sidebarToggleBtn');
        if (sb && btn) {
          if (localStorage.getItem('lumiere_admin_sb') === 'collapsed') sb.classList.add('collapsed');
          btn.addEventListener('click', () => {
            sb.classList.toggle('collapsed');
            localStorage.setItem('lumiere_admin_sb', sb.classList.contains('collapsed') ? 'collapsed' : 'open');
          });
        }
      });
    </script>

    <?php foreach (get_flashes() as $fl): ?>
      <div class="alert alert-<?= e($fl['type']) ?> alert-dismissible fade show"><?= e($fl['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endforeach; ?>
