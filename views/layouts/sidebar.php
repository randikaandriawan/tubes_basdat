<?php
declare(strict_types=1);

$user = current_user();
$currentPage = $_GET['page'] ?? 'dashboard';
$unreadNotif = $user ? get_unread_notif_count((int) $user['id_akun']) : 0;
$flashes = $flashes ?? [];
?>
<div class="dash-shell">
  <aside class="dash-sidebar">
    <div class="sidebar-profile">
      <div class="sidebar-profile-name"><?= e($user['nama_lengkap']) ?></div>
      <div class="sidebar-profile-sub">
        <?php foreach ($user['role_labels'] as $kode => $label): ?>
          <span class="badge badge-upi"><?= e($label) ?></span>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($user['hima_jabatan'])): ?>
        <div class="sidebar-profile-sub mt-1"><?= e($user['hima_jabatan']) ?> • <?= e($user['nama_divisi']) ?></div>
      <?php endif; ?>
    </div>

    <nav class="sidebar-nav" aria-label="Menu Dashboard">
      <a class="sidebar-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="<?= e(base_url('?page=dashboard')) ?>">
        <span>Dashboard Ringkasan</span>
      </a>

      <?php if (has_role(['pengurus_hima', 'dosen', 'tendik'])): ?>
        <div class="sidebar-group-label">Publikasi &amp; Lomba</div>
        <a class="sidebar-link <?= $currentPage === 'kelola-informasi' ? 'active' : '' ?>" href="<?= e(base_url('?page=kelola-informasi')) ?>">
          <span>Kelola Pengumuman &amp; Lomba</span>
        </a>
        <a class="sidebar-link <?= $currentPage === 'kelola-hasil' ? 'active' : '' ?>" href="<?= e(base_url('?page=kelola-hasil')) ?>">
          <span>Input Hasil Lomba</span>
        </a>
      <?php endif; ?>

      <?php if (has_role(['mahasiswa', 'dosen', 'pengurus_hima'])): ?>
        <div class="sidebar-group-label">Kompetisi &amp; Bimbingan</div>
        <a class="sidebar-link <?= $currentPage === 'tim-lomba' ? 'active' : '' ?>" href="<?= e(base_url('?page=tim-lomba')) ?>">
          <span>Tim &amp; Bimbingan Lomba</span>
        </a>
      <?php endif; ?>

      <?php if (has_role('mahasiswa')): ?>
        <a class="sidebar-link <?= $currentPage === 'bookmark' ? 'active' : '' ?>" href="<?= e(base_url('?page=bookmark')) ?>">
          <span>Informasi Tersimpan</span>
        </a>
      <?php endif; ?>

      <?php if (has_role(['pengurus_hima', 'dosen', 'tendik'])): ?>
        <div class="sidebar-group-label">Kurasi &amp; Moderasi</div>
        <a class="sidebar-link <?= $currentPage === 'moderasi' ? 'active' : '' ?>" href="<?= e(base_url('?page=moderasi')) ?>">
          <span>Moderasi, Evaluasi &amp; Revisi</span>
        </a>
      <?php endif; ?>

      <div class="sidebar-group-label">Layanan &amp; Analitik</div>
      <a class="sidebar-link <?= $currentPage === 'advokasi' ? 'active' : '' ?>" href="<?= e(base_url('?page=advokasi')) ?>">
        <span>Layanan Advokasi</span>
      </a>

      <?php if (has_role(['pengurus_hima', 'dosen', 'tendik'])): ?>
        <a class="sidebar-link <?= $currentPage === 'laporan' ? 'active' : '' ?>" href="<?= e(base_url('?page=laporan')) ?>">
          <span>Laporan Agregat</span>
        </a>
      <?php endif; ?>

      <?php if (has_role('tendik')): ?>
        <a class="sidebar-link <?= $currentPage === 'master' ? 'active' : '' ?>" href="<?= e(base_url('?page=master')) ?>">
          <span>Data Master Akademik</span>
        </a>
      <?php endif; ?>

      <div class="sidebar-group-label">Akun</div>
      <a class="sidebar-link <?= $currentPage === 'notifikasi' ? 'active' : '' ?>" href="<?= e(base_url('?page=notifikasi')) ?>">
        <span>Notifikasi &amp; Log</span>
        <?php if ($unreadNotif > 0): ?><span class="badge badge-danger"><?= $unreadNotif ?></span><?php endif; ?>
      </a>
      <a class="sidebar-link" href="<?= e(base_url('?page=logout')) ?>">
        <span>Keluar</span>
      </a>
    </nav>
  </aside>

  <main class="dash-main">
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
