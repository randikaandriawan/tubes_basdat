<?php
declare(strict_types=1);

$tahun = !empty($_GET['tahun']) ? (int) $_GET['tahun'] : null;
$hasilList = fetch_hasil_lomba($tahun);
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">Papan Prestasi &amp; Hasil Pengumuman Lomba</h1>
        <p class="section-subtitle">Daftar capaian kejuaraan mahasiswa Program Studi yang diinput oleh HIMA, Dosen, atau Tendik.</p>
      </div>
      <form method="GET" action="<?= e(base_url('index.php')) ?>" class="flex-gap">
        <input type="hidden" name="page" value="hasil-lomba">
        <input type="number" name="tahun" class="form-control" style="width:130px;" placeholder="Tahun..." value="<?= $tahun ?: '' ?>">
        <button type="submit" class="btn btn-primary btn-sm">Filter Tahun</button>
      </form>
    </div>

    <div class="table-wrap">
      <table class="sipro-table">
        <thead>
          <tr>
            <th>Kompetisi &amp; Edisi</th>
            <th>Peringkat &amp; Kategori</th>
            <th>Pemenang / Tim</th>
            <th>Skor &amp; Catatan</th>
            <th>Sertifikat &amp; Penginput</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($hasilList)): ?>
            <tr><td colspan="5" class="muted">Belum ada data hasil lomba pada tahun yang dipilih.</td></tr>
          <?php endif; ?>
          <?php foreach ($hasilList as $h): ?>
            <tr>
              <td>
                <strong><a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $h['id_informasi'])) ?>"><?= e($h['judul_lomba']) ?></a></strong><br>
                <span class="badge badge-upi">Edisi <?= e((string) $h['edisi_tahun']) ?></span>
                <span class="badge badge-info"><?= e(ucfirst($h['tingkat_lomba'])) ?></span>
              </td>
              <td>
                <span class="badge badge-gold"><?= e($h['peringkat_juara']) ?></span><br>
                <span class="muted" style="font-size:0.8rem;"><?= e($h['kategori_kejuaraan'] ?: '-') ?></span>
              </td>
              <td>
                <?php if ($h['nama_tim']): ?>
                  <strong>Tim <?= e($h['nama_tim']) ?></strong><br>
                  <span class="muted" style="font-size:0.8rem;"><?= e($h['judul_karya'] ?: '') ?></span>
                <?php else: ?>
                  <strong><?= e($h['nama_mahasiswa'] ?? '-') ?></strong><br>
                  <span class="muted" style="font-size:0.8rem;">NIM: <?= e($h['nim'] ?? '-') ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?= $h['skor_nilai'] !== null ? '<strong>Nilai: ' . e((string) $h['skor_nilai']) . '</strong><br>' : '' ?>
                <span style="font-size:0.83rem;"><?= e($h['catatan_prestasi'] ?: '-') ?></span>
              </td>
              <td>
                <?php if (!empty($h['file_sertifikat'])): ?>
                  <a href="<?= e(base_url($h['file_sertifikat'])) ?>" target="_blank" class="btn btn-sm btn-outline">Lihat Sertifikat</a><br>
                <?php else: ?>
                  <span class="muted" style="font-size:0.8rem;">Belum ada file sertifikat</span><br>
                <?php endif; ?>
                <span class="muted" style="font-size:0.75rem;">Diinput: <?= e($h['nama_penginput']) ?> • <?= e(format_tanggal($h['tanggal_diumumkan'])) ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
