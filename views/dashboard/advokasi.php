<?php
declare(strict_types=1);

$user = require_login();
$kategoriList = get_all_kategori_advokasi();

$filters = [];
if (has_role('mahasiswa') && !has_role(['pengurus_hima', 'dosen', 'tendik']) && !empty($user['id_mahasiswa'])) {
    $filters['id_mahasiswa'] = (int) $user['id_mahasiswa'];
}
$tickets = fetch_tiket_advokasi_list($filters, false);
$escalatedToMe = has_role(['dosen', 'tendik']) ? fetch_tiket_advokasi_list(['escalated_to_akun' => (int) $user['id_akun']], false) : [];
?>
<div class="mb-2">
  <h1 class="section-title">Layanan Advokasi Mahasiswa</h1>
  <p class="section-subtitle">Pengajuan tiket advokasi, unggah bukti pendukung (PDF/JPG/PNG), verifikasi HIMA, dan eskalasi ke Dosen/Tendik.</p>
</div>

<?php if (!empty($user['id_mahasiswa'])): ?>
  <div class="card card-highlight mb-3">
    <h2 style="margin:0 0 0.85rem; font-size:1.12rem;">Ajukan Tiket Advokasi Baru</h2>
    <form method="POST" action="<?= e(base_url('?page=aksi-buat-advokasi')) ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-grid form-grid-2">
        <div class="form-group">
          <label>Kategori Advokasi</label>
          <select name="id_kategori_advokasi" class="form-control" required>
            <?php foreach ($kategoriList as $k): ?>
              <option value="<?= (int) $k['id_kategori_advokasi'] ?>"><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Tingkat Urgensi</label>
          <select name="tingkat_urgensi" class="form-control" required>
            <option value="rendah">Rendah</option>
            <option value="sedang" selected>Sedang</option>
            <option value="tinggi">Tinggi</option>
            <option value="darurat">Darurat</option>
          </select>
        </div>
      </div>
      <div class="form-grid mt-1">
        <div class="form-group">
          <label>Judul Aspirasi / Keluhan</label>
          <input type="text" name="judul_aspirasi" class="form-control" required placeholder="Ringkas pokok masalah yang dialami">
        </div>
        <div class="form-group">
          <label>Uraian Masalah Secara Lengkap</label>
          <textarea name="uraian_masalah" class="form-control" required placeholder="Jelaskan kronologi, lokasi/mata kuliah terkait, dan solusi yang diharapkan..."></textarea>
        </div>
      </div>
      <div class="form-grid form-grid-2 mt-1">
        <div class="form-group">
          <label>Unggah Bukti Pendukung (PDF/JPG/PNG, Maks 5 MB)</label>
          <input type="file" name="bukti_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
        </div>
        <div class="form-group">
          <label>Privasi &amp; Visibilitas</label>
          <div class="flex-gap" style="padding-top:0.45rem;">
            <label style="font-weight:600; font-size:0.86rem;"><input type="checkbox" name="is_publik" value="1" checked> Tampilkan di Papan Publik</label>
            <label style="font-weight:600; font-size:0.86rem;"><input type="checkbox" name="is_anonim" value="1"> Samarkan Nama Pelapor</label>
          </div>
        </div>
      </div>
      <button type="submit" class="btn btn-primary mt-2">Kirim Tiket Advokasi</button>
    </form>
  </div>
<?php endif; ?>

<?php if (!empty($escalatedToMe)): ?>
  <div class="card card-soft-upi mb-3">
    <h2 style="margin:0 0 0.8rem; font-size:1.1rem; color:var(--upi-primary);">Tiket Dieskalasikan Kepada Anda (<?= count($escalatedToMe) ?>)</h2>
    <div class="table-wrap">
      <table class="sipro-table">
        <thead>
          <tr>
            <th>Kode &amp; Judul</th>
            <th>Kategori</th>
            <th>Urgensi &amp; Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($escalatedToMe as $et): ?>
            <tr>
              <td><strong><?= e($et['kode_tiket']) ?></strong> — <?= e($et['judul_aspirasi']) ?></td>
              <td><?= e($et['nama_kategori']) ?></td>
              <td>
                <span class="badge <?= status_badge_class($et['tingkat_urgensi']) ?>"><?= e(label_status($et['tingkat_urgensi'])) ?></span>
                <span class="badge <?= status_badge_class($et['status_tiket']) ?>"><?= e(label_status($et['status_tiket'])) ?></span>
              </td>
              <td><a href="<?= e(base_url('?page=advokasi-detail&id=' . (int) $et['id_tiket'])) ?>" class="btn btn-sm btn-primary">Tindak Lanjuti</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <h2 style="margin:0 0 0.85rem; font-size:1.1rem;">
    <?= has_role(['pengurus_hima', 'dosen', 'tendik']) ? 'Seluruh Tiket Advokasi Mahasiswa' : 'Riwayat Tiket Advokasi Anda' ?>
  </h2>
  <div class="table-wrap">
    <table class="sipro-table">
      <thead>
        <tr>
          <th>Kode &amp; Judul</th>
          <th>Pelapor</th>
          <th>Urgensi</th>
          <th>Status</th>
          <th>Dukungan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tickets)): ?>
          <tr><td colspan="6" class="muted">Belum ada tiket advokasi.</td></tr>
        <?php endif; ?>
        <?php foreach ($tickets as $t): ?>
          <tr>
            <td>
              <strong><?= e($t['kode_tiket']) ?></strong><br>
              <span><?= e($t['judul_aspirasi']) ?></span><br>
              <span class="muted" style="font-size:0.78rem;"><?= e($t['nama_kategori']) ?> • <?= e(format_tanggal($t['created_at'])) ?></span>
            </td>
            <td><?= e($t['nama_pelapor']) ?> (<?= e($t['nim']) ?>)</td>
            <td><span class="badge <?= status_badge_class($t['tingkat_urgensi']) ?>"><?= e(label_status($t['tingkat_urgensi'])) ?></span></td>
            <td><span class="badge <?= status_badge_class($t['status_tiket']) ?>"><?= e(label_status($t['status_tiket'])) ?></span></td>
            <td><strong><?= (int) $t['total_upvote'] ?></strong> upvote • <?= (int) $t['total_tanggapan'] ?> respon</td>
            <td><a href="<?= e(base_url('?page=advokasi-detail&id=' . (int) $t['id_tiket'])) ?>" class="btn btn-sm btn-outline">Detail &amp; Eskalasi</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
