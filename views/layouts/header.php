<?php
declare(strict_types=1);

$user = current_user();
$currentPage = $_GET['page'] ?? 'home';
$unreadNotif = $user ? get_unread_notif_count((int) $user['id_akun']) : 0;
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? APP_NAME . ' — Portal Informasi & Advokasi UPI') ?></title>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/sipro.css')) ?>">
</head>
<body>
<header class="topbar">
  <div class="container topbar-inner">
    <a href="<?= e(base_url('?page=home')) ?>" class="brand">
      <div class="brand-mark">UPI</div>
      <div>
        <div class="brand-title"><?= e(APP_NAME) ?></div>
        <span class="brand-sub">Portal Prodi Ilmu Komputer &amp; PILKOM</span>
      </div>
    </a>

    <nav class="nav-links" aria-label="Navigasi Utama">
      <a href="<?= e(base_url('?page=home')) ?>" class="<?= $currentPage === 'home' ? 'active' : '' ?>">Beranda</a>
      <a href="<?= e(base_url('?page=informasi&jenis=pengumuman')) ?>" class="<?= ($currentPage === 'informasi' && ($_GET['jenis'] ?? '') === 'pengumuman') ? 'active' : '' ?>">Pengumuman</a>
      <a href="<?= e(base_url('?page=informasi&jenis=lomba')) ?>" class="<?= ($currentPage === 'informasi' && ($_GET['jenis'] ?? '') === 'lomba') ? 'active' : '' ?>">Info Lomba</a>
      <a href="<?= e(base_url('?page=hasil-lomba')) ?>" class="<?= $currentPage === 'hasil-lomba' ? 'active' : '' ?>">Papan Juara</a>
      <a href="<?= e(base_url('?page=advokasi-publik')) ?>" class="<?= $currentPage === 'advokasi-publik' ? 'active' : '' ?>">Advokasi Publik</a>
    </nav>

    <div class="nav-actions">
      <?php if ($user): ?>
        <a href="<?= e(base_url('?page=notifikasi')) ?>" class="btn btn-sm btn-light" title="Notifikasi">
          Notifikasi<?php if ($unreadNotif > 0): ?> <span class="badge badge-danger"><?= $unreadNotif ?></span><?php endif; ?>
        </a>
        <a href="<?= e(base_url('?page=dashboard')) ?>" class="btn btn-sm btn-accent">Dashboard</a>
      <?php else: ?>
        <a href="<?= e(base_url('?page=login')) ?>" class="btn btn-sm btn-light">Masuk Portal</a>
      <?php endif; ?>
      <button type="button" id="mobileMenuBtn" class="mobile-menu-btn">Menu</button>
    </div>
  </div>
  <div id="mobileDrawer" class="mobile-drawer">
    <a href="<?= e(base_url('?page=home')) ?>">Beranda</a>
    <a href="<?= e(base_url('?page=informasi&jenis=pengumuman')) ?>">Pengumuman</a>
    <a href="<?= e(base_url('?page=informasi&jenis=lomba')) ?>">Info Lomba</a>
    <a href="<?= e(base_url('?page=hasil-lomba')) ?>">Papan Juara</a>
    <a href="<?= e(base_url('?page=advokasi-publik')) ?>">Advokasi Publik</a>
    <?php if ($user): ?>
      <a href="<?= e(base_url('?page=dashboard')) ?>">Dashboard Saya</a>
      <a href="<?= e(base_url('?page=logout')) ?>">Keluar</a>
    <?php else: ?>
      <a href="<?= e(base_url('?page=login')) ?>">Masuk Portal</a>
    <?php endif; ?>
  </div>
</header>

<?php if (!empty($flashes) && empty($useDashboardShell)): ?>
  <div class="container mt-2">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
