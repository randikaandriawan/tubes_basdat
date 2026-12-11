<?php
declare(strict_types=1);

$user = require_role(['pengurus_hima', 'dosen', 'tendik']);
$lombaList = fetch_active_competitions();
$teams = fetch_all_teams_summary();
$mhsList = get_all_mahasiswa_aktif();
$hasilList = fetch_hasil_lomba(null);
?>
<div class="mb-2">
  <h1 class="section-title">Input Hasil Pengumuman Lomba</h1>
  <p class="section-subtitle">Pengurus HIMA, Dosen, dan Tendik dapat mengumumkan pemenang lomba dan mengunggah sertifikat (PDF/JPG/PNG).</p>
</div>

<div class="card card-highlight mb-3">
  <h2 style="margin:0 0 0.85rem; font-size:1.12rem;">Tambah Hasil Kejuaraan Baru</h2>
  <form method="POST" action="<?= e(base_url('?page=aksi-simpan-hasil-lomba')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="form-grid form-grid-2">
      <div class="form-group">
        <label>Kompetisi</label>
        <select name="id_lomba" class="form-control" required>
          <option value="">-- Pilih Lomba --</option>
          <?php foreach ($lombaList as $l): ?>
            <option value="<?= (int) $l['id_lomba'] ?>"><?= e($l['judul']) ?> (Edisi <?= e((string) $l['edisi_tahun']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Peringkat Juara</label>
        <input type="text" name="peringkat_juara" class="form-control" required placeholder="Contoh: Juara 1 Nasional / Best Innovation">
      </div>
      <div class="form-group">
        <label>Tim Pemenang (Jika Lomba Tim)</label>
        <select name="id_tim" class="form-control">
          <option value="">-- Opsional: Pilih Tim --</option>
          <?php foreach ($teams as $t): ?>
            <option value="<?= (int) $t['id_tim'] ?>"><?= e($t['nama_tim']) ?> — <?= e($t['judul_lomba']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Mahasiswa Pemenang / Perwakilan (Opsional)</label>
        <select name="id_mahasiswa" class="form-control">
          <option value="">-- Opsional: Pilih Mahasiswa --</option>
          <?php foreach ($mhsList as $m): ?>
            <option value="<?= (int) $m['id_mahasiswa'] ?>"><?= e($m['nama_lengkap']) ?> (<?= e($m['nim']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Cabang / Kategori Kejuaraan</label>
        <input type="text" name="kategori_kejuaraan" class="form-control" placeholder="Contoh: Pengembangan Perangkat Lunak">
      </div>
      <div class="form-group">
        <label>Skor Nilai (Opsional)</label>
        <input type="number" name="skor_nilai" class="form-control" step="0.01" min="0" max="100" placeholder="92.50">
      </div>
      <div class="form-group">
        <label>Unggah Sertifikat / SK Juara (PDF/JPG/PNG, Maks 5 MB)</label>
        <input type="file" name="file_sertifikat" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
      </div>
      <div class="form-group">
        <label>Catatan Prestasi</label>
        <input type="text" name="catatan_prestasi" class="form-control" placeholder="Keterangan tambahan pencapaian tim/mahasiswa">
      </div>
    </div>
    <button type="submit" class="btn btn-primary mt-2">Publikasikan Hasil Lomba</button>
  </form>
</div>

<div class="card">
  <h2 style="margin:0 0 0.85rem; font-size:1.1rem;">Rekap Hasil Lomba Terdaftar</h2>
  <div class="table-wrap">
    <table class="sipro-table">
      <thead>
        <tr>
          <th>Lomba</th>
          <th>Peringkat</th>
          <th>Tim / Mahasiswa</th>
          <th>Sertifikat</th>
          <th>Tanggal Diumumkan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($hasilList as $h): ?>
          <tr>
            <td><strong><?= e($h['judul_lomba']) ?></strong> (<?= e((string) $h['edisi_tahun']) ?>)</td>
            <td><span class="badge badge-gold"><?= e($h['peringkat_juara']) ?></span></td>
            <td><?= e($h['nama_tim'] ? 'Tim ' . $h['nama_tim'] : ($h['nama_mahasiswa'] ?? '-')) ?></td>
            <td>
              <?php if (!empty($h['file_sertifikat'])): ?>
                <a href="<?= e(base_url($h['file_sertifikat'])) ?>" target="_blank" class="btn btn-sm btn-outline">Buka Berkas</a>
              <?php else: ?>
                <span class="muted">-</span>
              <?php endif; ?>
            </td>
            <td><?= e(format_tanggal($h['tanggal_diumumkan'], true)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
