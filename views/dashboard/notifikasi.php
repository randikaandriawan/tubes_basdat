<?php
declare(strict_types=1);

$user = require_login();
$notifs = get_user_notifications((int) $user['id_akun'], 50);
$logs = has_role(['pengurus_hima', 'dosen', 'tendik'])
    ? get_recent_activity_logs(50, null)
    : get_recent_activity_logs(30, (int) $user['id_akun']);
?>
<div class="flex-between mb-2">
  <div>
    <h1 class="section-title">Notifikasi &amp; Jejak Aktivitas (Audit Trail)</h1>
    <p class="section-subtitle">Pemberitahuan otomatis sistem dan catatan aktivitas pengguna.</p>
  </div>
  <form method="POST" action="<?= e(base_url('?page=aksi-baca-notifikasi')) ?>" style="margin:0;">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-sm btn-outline">Tandai Semua Dibaca</button>
  </form>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2 style="margin:0 0 0.8rem; font-size:1.08rem;">Kotak Masuk Notifikasi</h2>
    <?php if (empty($notifs)): ?>
      <p class="muted" style="font-size:0.88rem;">Belum ada notifikasi untuk akun Anda.</p>
    <?php else: ?>
      <?php foreach ($notifs as $n): ?>
        <div style="padding:0.75rem; border-radius:10px; margin-bottom:0.65rem; border:1px solid var(--border-color); background:<?= $n['is_dibaca'] ? '#FFFFFF' : 'var(--upi-primary-soft)' ?>;">
          <div class="flex-between">
            <span class="badge badge-upi"><?= e(ucfirst($n['tipe_notifikasi'])) ?></span>
            <span class="muted" style="font-size:0.75rem;"><?= e(format_tanggal($n['created_at'], true)) ?></span>
          </div>
          <div style="font-weight:700; font-size:0.92rem; margin-top:0.35rem;"><?= e($n['judul_notifikasi']) ?></div>
          <p class="muted" style="margin:0.25rem 0 0.45rem; font-size:0.84rem;"><?= e($n['pesan']) ?></p>
          <?php if (!empty($n['tautan_tujuan'])): ?>
            <a href="<?= e(base_url($n['tautan_tujuan'])) ?>" class="btn btn-sm btn-ghost">Buka Tautan</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2 style="margin:0 0 0.8rem; font-size:1.08rem;">Log Aktivitas Sistem</h2>
    <div class="table-wrap">
      <table class="sipro-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Pelaku</th>
            <th>Aksi &amp; Deskripsi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $lg): ?>
            <tr>
              <td style="white-space:nowrap; font-size:0.78rem;"><?= e(format_tanggal($lg['created_at'], true)) ?></td>
              <td style="font-size:0.82rem;"><strong><?= e($lg['nama_lengkap'] ?: 'Sistem') ?></strong></td>
              <td style="font-size:0.82rem;">
                <span class="badge badge-info"><?= e($lg['aksi']) ?></span><br>
                <?= e($lg['deskripsi_aktivitas']) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
