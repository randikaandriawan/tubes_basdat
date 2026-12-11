<?php
declare(strict_types=1);

$user = require_login();
$kpis = fetch_dashboard_kpis();
$recentNotifs = get_user_notifications((int) $user['id_akun'], 5);
$latestInfo = fetch_informasi_list(['limit' => 5], false);
?>
<div class="flex-between mb-2">
  <div>
    <h1 class="section-title">Dashboard SIPRO-INFO</h1>
    <p class="section-subtitle">Selamat datang kembali, <strong><?= e($user['nama_lengkap']) ?></strong>.</p>
  </div>
  <div class="flex-gap">
    <?php if (has_role(['pengurus_hima', 'dosen', 'tendik'])): ?>
      <a href="<?= e(base_url('?page=kelola-informasi')) ?>" class="btn btn-primary btn-sm">+ Buat Pengumuman / Lomba</a>
    <?php endif; ?>
    <?php if (has_role('mahasiswa')): ?>
      <a href="<?= e(base_url('?page=advokasi')) ?>" class="btn btn-outline btn-sm">+ Ajukan Tiket Advokasi</a>
    <?php endif; ?>
  </div>
</div>

<div class="grid grid-4 mb-2">
  <div class="kpi-card">
    <div class="kpi-value"><?= $kpis['total_informasi_terbit'] ?></div>
    <div class="kpi-label">Konten Resmi Terbit</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-value"><?= $kpis['total_lomba_aktif'] ?></div>
    <div class="kpi-label">Lomba Aktif</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-value"><?= $kpis['total_tim_lomba'] ?></div>
    <div class="kpi-label">Tim Lomba Terbentuk</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-value"><?= $kpis['total_tiket_terbuka'] ?></div>
    <div class="kpi-label">Tiket Advokasi Aktif</div>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="flex-between mb-1">
      <h2 style="margin:0; font-size:1.08rem;">Status Publikasi &amp; Kurasi Konten</h2>
      <a href="<?= e(base_url('?page=informasi')) ?>" style="font-size:0.82rem; font-weight:700;">Lihat Portal</a>
    </div>
    <div class="table-wrap">
      <table class="sipro-table">
        <thead>
          <tr>
            <th>Judul</th>
            <th>Jenis</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($latestInfo as $info): ?>
            <tr>
              <td>
                <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $info['id_informasi'])) ?>" style="font-weight:600; color:var(--text-main);">
                  <?= e($info['judul']) ?>
                </a>
              </td>
              <td><span class="badge badge-upi"><?= e(ucfirst($info['jenis_informasi'])) ?></span></td>
              <td><span class="badge <?= status_badge_class($info['status_publikasi']) ?>"><?= e(label_status($info['status_publikasi'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="flex-between mb-1">
      <h2 style="margin:0; font-size:1.08rem;">Notifikasi Terbaru Anda</h2>
      <a href="<?= e(base_url('?page=notifikasi')) ?>" style="font-size:0.82rem; font-weight:700;">Semua Notifikasi</a>
    </div>
    <?php if (empty($recentNotifs)): ?>
      <p class="muted" style="font-size:0.88rem;">Belum ada notifikasi.</p>
    <?php else: ?>
      <?php foreach ($recentNotifs as $n): ?>
        <div style="padding:0.65rem 0; border-bottom:1px solid #F1F5F9;">
          <div class="flex-between">
            <strong style="font-size:0.88rem;"><?= e($n['judul_notifikasi']) ?></strong>
            <?php if (!$n['is_dibaca']): ?><span class="badge badge-danger">Baru</span><?php endif; ?>
          </div>
          <p class="muted" style="margin:0.25rem 0 0; font-size:0.83rem;"><?= e($n['pesan']) ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
