<?php
declare(strict_types=1);

$user = require_role(['pengurus_hima', 'dosen', 'tendik']);
$lapKonten = report_statistik_konten_lomba();
$lapLomba = report_partisipasi_prestasi_lomba();
$lapAdvokasi = report_kinerja_advokasi();
?>
<div class="mb-2">
  <h1 class="section-title">Laporan Agregat &amp; Analitik Program Studi</h1>
  <p class="section-subtitle">Rekapitulasi multi-tabel (JOIN + COUNT/SUM/GROUP BY) untuk evaluasi publikasi, prestasi lomba, dan kinerja advokasi.</p>
</div>

<div class="card card-highlight mb-3">
  <h2 style="margin:0 0 0.75rem; font-size:1.1rem;">1. Laporan Statistik Konten &amp; Lomba (per Kategori &amp; Sumber Instansi)</h2>
  <div class="table-wrap">
    <table class="sipro-table">
      <thead>
        <tr>
          <th>Kategori Konten</th>
          <th>Sumber Instansi</th>
          <th>Total Konten</th>
          <th>Terbit</th>
          <th>Lomba</th>
          <th>Revisi/Takedown</th>
          <th>Total Tayangan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lapKonten as $r): ?>
          <tr>
            <td><strong><?= e($r['nama_kategori']) ?></strong> <span class="badge badge-info"><?= e($r['jenis_utama']) ?></span></td>
            <td><?= e($r['nama_instansi']) ?> (<?= e($r['tipe_instansi']) ?>)</td>
            <td><strong><?= (int) $r['total_konten'] ?></strong></td>
            <td><?= (int) $r['total_terbit'] ?></td>
            <td><?= (int) $r['total_lomba'] ?></td>
            <td><?= (int) $r['total_moderasi'] ?></td>
            <td><?= (int) $r['total_tayangan'] ?>x</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card card-highlight mb-3">
  <h2 style="margin:0 0 0.75rem; font-size:1.1rem;">2. Laporan Partisipasi &amp; Prestasi Lomba (per Edisi Lomba)</h2>
  <div class="table-wrap">
    <table class="sipro-table">
      <thead>
        <tr>
          <th>Nama Kompetisi &amp; Edisi</th>
          <th>Tingkat</th>
          <th>Jumlah Tim</th>
          <th>Peserta Mahasiswa</th>
          <th>Dosen Pembimbing</th>
          <th>Juara Tercatat</th>
          <th>Total Nominal Hadiah</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lapLomba as $r): ?>
          <tr>
            <td>
              <strong><?= e($r['nama_lomba']) ?></strong><br>
              <span class="muted" style="font-size:0.78rem;">Edisi <?= e((string) $r['edisi_tahun']) ?> • Event: <?= e($r['master_event']) ?></span>
            </td>
            <td><span class="badge badge-gold"><?= e(ucfirst($r['tingkat_lomba'])) ?></span></td>
            <td><?= (int) $r['jumlah_tim'] ?></td>
            <td><?= (int) $r['jumlah_peserta_mahasiswa'] ?></td>
            <td><?= (int) $r['jumlah_dosen_pembimbing'] ?></td>
            <td><strong><?= (int) $r['jumlah_juara_tercatat'] ?></strong></td>
            <td><strong><?= e(format_rupiah($r['total_nominal_hadiah'])) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card card-highlight">
  <h2 style="margin:0 0 0.75rem; font-size:1.1rem;">3. Laporan Kinerja Penanganan Advokasi (Kategori, Urgensi, Upvote &amp; Status)</h2>
  <div class="table-wrap">
    <table class="sipro-table">
      <thead>
        <tr>
          <th>Kategori Advokasi</th>
          <th>Target Unit</th>
          <th>Urgensi</th>
          <th>Status Tiket</th>
          <th>Jumlah Tiket</th>
          <th>Total Upvote</th>
          <th>Total Tanggapan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lapAdvokasi as $r): ?>
          <tr>
            <td><strong><?= e($r['nama_kategori']) ?></strong></td>
            <td><?= e(label_status($r['target_unit_eskalasi'])) ?></td>
            <td><span class="badge <?= status_badge_class($r['tingkat_urgensi']) ?>"><?= e(label_status($r['tingkat_urgensi'])) ?></span></td>
            <td><span class="badge <?= status_badge_class($r['status_tiket']) ?>"><?= e(label_status($r['status_tiket'])) ?></span></td>
            <td><strong><?= (int) $r['jumlah_tiket'] ?></strong></td>
            <td><?= (int) $r['total_dukungan_upvote'] ?></td>
            <td><?= (int) $r['total_tanggapan'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
