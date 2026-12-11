<?php
declare(strict_types=1);

$user = require_role('tendik');
$prodis = get_all_prodi();
$sumbers = get_all_sumber_instansi();
$katKontens = get_all_kategori_konten();
$katAdvos = get_all_kategori_advokasi();
?>
<div class="mb-2">
  <h1 class="section-title">Kelola Data Master Akademik (Tendik)</h1>
  <p class="section-subtitle">Pengelolaan referensi Program Studi, Sumber Instansi, Kategori Konten, dan Kategori Advokasi.</p>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2 style="margin:0 0 0.7rem; font-size:1.05rem;">Program Studi (<?= count($prodis) ?>)</h2>
    <form method="POST" action="<?= e(base_url('?page=aksi-simpan-master')) ?>" class="form-grid mb-2">
      <?= csrf_field() ?>
      <input type="hidden" name="master_type" value="program_studi">
      <div class="form-grid form-grid-2">
        <input type="text" name="kode_prodi" class="form-control" required placeholder="Kode (cth: RPL-S1)">
        <select name="jenjang" class="form-control"><option value="S1">S1</option><option value="S2">S2</option><option value="S3">S3</option><option value="D4">D4</option></select>
      </div>
      <input type="text" name="nama_prodi" class="form-control" required placeholder="Nama Program Studi">
      <input type="text" name="fakultas" class="form-control" required value="FPMIPA" placeholder="Fakultas">
      <button type="submit" class="btn btn-primary btn-sm">Tambah Prodi</button>
    </form>
    <ul style="margin:0; padding-left:1.1rem; font-size:0.86rem;">
      <?php foreach ($prodis as $p): ?>
        <li><strong><?= e($p['kode_prodi']) ?></strong> — <?= e($p['jenjang'] . ' ' . $p['nama_prodi']) ?> (<?= e($p['fakultas']) ?>)</li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="card">
    <h2 style="margin:0 0 0.7rem; font-size:1.05rem;">Sumber Instansi (<?= count($sumbers) ?>)</h2>
    <form method="POST" action="<?= e(base_url('?page=aksi-simpan-master')) ?>" class="form-grid mb-2">
      <?= csrf_field() ?>
      <input type="hidden" name="master_type" value="sumber_instansi">
      <input type="text" name="nama_instansi" class="form-control" required placeholder="Nama Instansi Resmi">
      <div class="form-grid form-grid-2">
        <select name="tipe_instansi" class="form-control">
          <option value="prodi">Prodi</option><option value="fakultas">Fakultas</option><option value="universitas">Universitas</option><option value="kementerian">Kementerian</option><option value="eksternal">Eksternal</option>
        </select>
        <input type="text" name="kontak_resmi" class="form-control" placeholder="Email / Kontak">
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Tambah Sumber Instansi</button>
    </form>
    <ul style="margin:0; padding-left:1.1rem; font-size:0.86rem;">
      <?php foreach ($sumbers as $s): ?>
        <li><strong><?= e($s['nama_instansi']) ?></strong> (<?= e($s['tipe_instansi']) ?>)</li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="card">
    <h2 style="margin:0 0 0.7rem; font-size:1.05rem;">Kategori Konten (<?= count($katKontens) ?>)</h2>
    <form method="POST" action="<?= e(base_url('?page=aksi-simpan-master')) ?>" class="form-grid mb-2">
      <?= csrf_field() ?>
      <input type="hidden" name="master_type" value="kategori_konten">
      <div class="form-grid form-grid-2">
        <input type="text" name="kode_kategori" class="form-control" required placeholder="Kode (cth: KARIER)">
        <select name="jenis_utama" class="form-control"><option value="pengumuman">Pengumuman</option><option value="lomba">Lomba</option><option value="beasiswa">Beasiswa</option><option value="akademik">Akademik</option></select>
      </div>
      <input type="text" name="nama_kategori" class="form-control" required placeholder="Nama Kategori Konten">
      <button type="submit" class="btn btn-primary btn-sm">Tambah Kategori Konten</button>
    </form>
    <ul style="margin:0; padding-left:1.1rem; font-size:0.86rem;">
      <?php foreach ($katKontens as $kk): ?>
        <li><strong><?= e($kk['kode_kategori']) ?></strong> — <?= e($kk['nama_kategori']) ?> (<?= e($kk['jenis_utama']) ?>)</li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="card">
    <h2 style="margin:0 0 0.7rem; font-size:1.05rem;">Kategori Advokasi (<?= count($katAdvos) ?>)</h2>
    <form method="POST" action="<?= e(base_url('?page=aksi-simpan-master')) ?>" class="form-grid mb-2">
      <?= csrf_field() ?>
      <input type="hidden" name="master_type" value="kategori_advokasi">
      <div class="form-grid form-grid-2">
        <input type="text" name="kode_kategori" class="form-control" required placeholder="Kode (cth: KESEHATAN)">
        <select name="target_unit_eskalasi" class="form-control"><option value="hima">HIMA</option><option value="dosen">Dosen</option><option value="tendik">Tendik</option><option value="prodi_fakultas">Prodi/Fakultas</option></select>
      </div>
      <input type="text" name="nama_kategori" class="form-control" required placeholder="Nama Kategori Advokasi">
      <button type="submit" class="btn btn-primary btn-sm">Tambah Kategori Advokasi</button>
    </form>
    <ul style="margin:0; padding-left:1.1rem; font-size:0.86rem;">
      <?php foreach ($katAdvos as $ka): ?>
        <li><strong><?= e($ka['kode_kategori']) ?></strong> — <?= e($ka['nama_kategori']) ?> (Target: <?= e($ka['target_unit_eskalasi']) ?>)</li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
