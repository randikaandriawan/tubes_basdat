<?php
declare(strict_types=1);

$user = require_role(['pengurus_hima', 'dosen', 'tendik']);
$allInfo = fetch_informasi_list([], false);
$evaluasiList = fetch_evaluasi_takedown_list();
$revisiList = fetch_riwayat_revisi_list();
$laporanList = fetch_laporan_konten_list();
?>
<div class="mb-2">
  <h1 class="section-title">Moderasi, Evaluasi Dosen &amp; Riwayat Revisi</h1>
  <p class="section-subtitle">Dosen dapat memberi instruksi revisi/takedown; Pengurus HIMA menindaklanjuti dan mencatat riwayat revisi.</p>
</div>

<?php if (!empty($user['id_dosen'])): ?>
  <div class="card card-highlight mb-3">
    <h2 style="margin:0 0 0.8rem; font-size:1.1rem;">Berikan Instruksi Evaluasi / Takedown Konten (Dosen)</h2>
    <form method="POST" action="<?= e(base_url('?page=aksi-evaluasi-konten')) ?>">
      <?= csrf_field() ?>
      <div class="form-grid form-grid-2">
        <div class="form-group">
          <label>Pilih Konten Informasi</label>
          <select name="id_informasi" class="form-control" required>
            <option value="">-- Pilih Konten --</option>
            <?php foreach ($allInfo as $inf): ?>
              <option value="<?= (int) $inf['id_informasi'] ?>">[<?= e(label_status($inf['status_publikasi'])) ?>] <?= e($inf['judul']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Jenis Instruksi</label>
          <select name="jenis_instruksi" class="form-control" required>
            <option value="revisi_minor">Revisi Minor (Tetap/Revisi Cepat)</option>
            <option value="revisi_mayor">Revisi Mayor (Tahan Tayang Hingga Diperbaiki)</option>
            <option value="takedown">Takedown Segera</option>
          </select>
        </div>
      </div>
      <div class="form-group mt-1">
        <label>Catatan Evaluasi Dosen</label>
        <textarea name="catatan_evaluasi" class="form-control" required placeholder="Jelaskan koreksi atau alasan takedown konten..."></textarea>
      </div>
      <button type="submit" class="btn btn-primary mt-2">Kirim Instruksi Evaluasi</button>
    </form>
  </div>
<?php endif; ?>

<div class="card mb-3">
  <h2 style="margin:0 0 0.85rem; font-size:1.1rem;">Daftar Evaluasi &amp; Tindak Lanjut</h2>
  <div class="table-wrap">
    <table class="sipro-table">
      <thead>
        <tr>
          <th>Konten</th>
          <th>Dosen Evaluator</th>
          <th>Instruksi &amp; Catatan</th>
          <th>Status Tindak Lanjut</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($evaluasiList)): ?>
          <tr><td colspan="5" class="muted">Belum ada catatan evaluasi atau takedown.</td></tr>
        <?php endif; ?>
        <?php foreach ($evaluasiList as $ev): ?>
          <tr>
            <td>
              <strong><?= e($ev['judul']) ?></strong><br>
              <span class="badge <?= status_badge_class($ev['status_publikasi']) ?>"><?= e(label_status($ev['status_publikasi'])) ?></span>
            </td>
            <td><?= e($ev['nama_dosen']) ?></td>
            <td>
              <span class="badge <?= status_badge_class($ev['jenis_instruksi'] === 'takedown' ? 'takedown' : 'revisi') ?>">
                <?= e(label_status($ev['jenis_instruksi'])) ?>
              </span>
              <div style="font-size:0.84rem; margin-top:0.25rem;"><?= e($ev['catatan_evaluasi']) ?></div>
            </td>
            <td><span class="badge <?= status_badge_class($ev['status_tindak_lanjut']) ?>"><?= e(label_status($ev['status_tindak_lanjut'])) ?></span></td>
            <td>
              <?php if (has_role('pengurus_hima') && in_array($ev['status_tindak_lanjut'], ['menunggu_hima', 'sedang_direvisi'], true)): ?>
                <div class="flex-gap">
                  <a href="<?= e(base_url('?page=kelola-informasi&edit=' . (int) $ev['id_informasi'])) ?>" class="btn btn-sm btn-primary">Revisi Konten</a>
                  <form method="POST" action="<?= e(base_url('?page=aksi-tindaklanjut-evaluasi')) ?>" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_evaluasi" value="<?= (int) $ev['id_evaluasi'] ?>">
                    <button type="submit" name="aksi" value="takedown" class="btn btn-sm btn-danger">Terapkan Takedown</button>
                  </form>
                </div>
              <?php else: ?>
                <span class="muted" style="font-size:0.8rem;">-</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2 style="margin:0 0 0.8rem; font-size:1.08rem;">Riwayat Revisi Konten</h2>
    <?php if (empty($revisiList)): ?>
      <p class="muted" style="font-size:0.88rem;">Belum ada riwayat revisi tercatat.</p>
    <?php else: ?>
      <?php foreach ($revisiList as $rev): ?>
        <div style="padding:0.7rem 0; border-bottom:1px solid #F1F5F9;">
          <div class="flex-between">
            <span class="badge badge-info">Versi <?= (int) $rev['versi_ke'] ?></span>
            <span class="muted" style="font-size:0.76rem;"><?= e(format_tanggal($rev['created_at'], true)) ?></span>
          </div>
          <div style="font-weight:700; font-size:0.9rem; margin-top:0.25rem;"><?= e($rev['judul_saat_ini']) ?></div>
          <div class="muted" style="font-size:0.82rem;">Oleh <?= e($rev['nama_perevisi']) ?>: <?= e($rev['ringkasan_perubahan']) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2 style="margin:0 0 0.8rem; font-size:1.08rem;">Laporan Konten dari Pengguna</h2>
    <?php if (empty($laporanList)): ?>
      <p class="muted" style="font-size:0.88rem;">Belum ada laporan konten masuk.</p>
    <?php else: ?>
      <?php foreach ($laporanList as $lap): ?>
        <div style="padding:0.7rem 0; border-bottom:1px solid #F1F5F9;">
          <div class="flex-between">
            <span class="badge <?= status_badge_class($lap['status_laporan']) ?>"><?= e(label_status($lap['status_laporan'])) ?></span>
            <span class="muted" style="font-size:0.76rem;"><?= e(format_tanggal($lap['created_at'])) ?></span>
          </div>
          <div style="font-weight:700; font-size:0.9rem; margin-top:0.25rem;"><?= e($lap['judul']) ?></div>
          <div class="muted" style="font-size:0.82rem;">Alasan: <?= e(label_status($lap['alasan_laporan'])) ?> • Pelapor: <?= e($lap['nama_pelapor']) ?></div>
          <p style="margin:0.25rem 0 0.45rem; font-size:0.84rem;"><?= e($lap['detail_laporan']) ?></p>
          <form method="POST" action="<?= e(base_url('?page=aksi-status-laporan')) ?>" class="flex-gap">
            <?= csrf_field() ?>
            <input type="hidden" name="id_laporan" value="<?= (int) $lap['id_laporan'] ?>">
            <button type="submit" name="status_laporan" value="ditindaklanjuti" class="btn btn-sm btn-primary">Tandai Ditindaklanjuti</button>
            <button type="submit" name="status_laporan" value="ditolak" class="btn btn-sm btn-ghost">Tolak</button>
          </form>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
