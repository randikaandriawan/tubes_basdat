<?php
declare(strict_types=1);

$user = require_role(['pengurus_hima', 'dosen', 'tendik']);
$categories = get_all_kategori_konten();
$sources = get_all_sumber_instansi();
$prodis = get_all_prodi();
$masterLombas = get_all_master_lomba();

$editId = !empty($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editItem = $editId > 0 ? fetch_informasi_detail($editId, false) : null;
$allItems = fetch_informasi_list([], false);
?>
<div class="flex-between mb-2">
  <div>
    <h1 class="section-title">Kelola Pengumuman &amp; Informasi Lomba</h1>
    <p class="section-subtitle">Input konten resmi, unggah lampiran PDF/JPG/PNG, dan kurasi publikasi.</p>
  </div>
  <?php if ($editItem): ?>
    <a href="<?= e(base_url('?page=kelola-informasi')) ?>" class="btn btn-sm btn-ghost">+ Buat Konten Baru</a>
  <?php endif; ?>
</div>

<div class="card card-highlight mb-3">
  <h2 style="margin:0 0 0.85rem; font-size:1.15rem;">
    <?= $editItem ? 'Perbarui / Revisi Konten: ' . e($editItem['judul']) : 'Buat Pengumuman atau Informasi Lomba Baru' ?>
  </h2>
  <form method="POST" action="<?= e(base_url('?page=aksi-simpan-informasi')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <?php if ($editItem): ?>
      <input type="hidden" name="id_informasi" value="<?= (int) $editItem['id_informasi'] ?>">
    <?php endif; ?>

    <div class="form-grid form-grid-2">
      <div class="form-group">
        <label>Jenis Informasi</label>
        <select id="jenis_informasi_select" name="jenis_informasi" class="form-control" required <?= $editItem ? 'disabled' : '' ?>>
          <option value="pengumuman" <?= ($editItem['jenis_informasi'] ?? '') === 'pengumuman' ? 'selected' : '' ?>>Pengumuman Resmi</option>
          <option value="lomba" <?= ($editItem['jenis_informasi'] ?? '') === 'lomba' ? 'selected' : '' ?>>Informasi Perlombaan</option>
        </select>
        <?php if ($editItem): ?>
          <input type="hidden" name="jenis_informasi" value="<?= e($editItem['jenis_informasi']) ?>">
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label>Kategori Konten</label>
        <select name="id_kategori" class="form-control" required>
          <?php foreach ($categories as $k): ?>
            <option value="<?= (int) $k['id_kategori'] ?>" <?= (string) ($editItem['id_kategori'] ?? '') === (string) $k['id_kategori'] ? 'selected' : '' ?>>
              <?= e($k['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Sumber Instansi</label>
        <select name="id_sumber" class="form-control" required>
          <?php foreach ($sources as $s): ?>
            <option value="<?= (int) $s['id_sumber'] ?>" <?= (string) ($editItem['id_sumber'] ?? '') === (string) $s['id_sumber'] ? 'selected' : '' ?>>
              <?= e($s['nama_instansi']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Program Studi Sasaran (Opsional)</label>
        <select name="id_prodi" class="form-control">
          <option value="">Seluruh Prodi / Umum</option>
          <?php foreach ($prodis as $p): ?>
            <option value="<?= (int) $p['id_prodi'] ?>" <?= (string) ($editItem['id_prodi'] ?? '') === (string) $p['id_prodi'] ? 'selected' : '' ?>>
              <?= e($p['jenjang'] . ' ' . $p['nama_prodi']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-grid mt-1">
      <div class="form-group">
        <label>Judul Pengumuman / Lomba</label>
        <input type="text" name="judul" class="form-control" required value="<?= e($editItem['judul'] ?? '') ?>" placeholder="Tuliskan judul yang jelas dan informatif">
      </div>
      <div class="form-group">
        <label>Ringkasan Singkat</label>
        <input type="text" name="ringkasan" class="form-control" maxlength="340" value="<?= e($editItem['ringkasan'] ?? '') ?>" placeholder="1-2 kalimat sorotan untuk kartu portal">
      </div>
      <div class="form-group">
        <label>Isi Konten Lengkap</label>
        <textarea name="isi_konten" class="form-control" required style="min-height:140px;"><?= e($editItem['isi_konten'] ?? '') ?></textarea>
      </div>
    </div>

    <div class="form-grid form-grid-2 mt-1">
      <div class="form-group">
        <label>Status Publikasi</label>
        <select name="status_publikasi" class="form-control">
          <option value="terbit" <?= ($editItem['status_publikasi'] ?? 'terbit') === 'terbit' ? 'selected' : '' ?>>Terbit (Tayang di Portal)</option>
          <option value="menunggu_kurasi" <?= ($editItem['status_publikasi'] ?? '') === 'menunggu_kurasi' ? 'selected' : '' ?>>Menunggu Kurasi HIMA</option>
          <option value="draft" <?= ($editItem['status_publikasi'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
          <option value="arsip" <?= ($editItem['status_publikasi'] ?? '') === 'arsip' ? 'selected' : '' ?>>Arsip</option>
        </select>
      </div>
      <div class="form-group">
        <label>Prioritas &amp; Sematkan</label>
        <div class="flex-gap">
          <select name="prioritas" class="form-control" style="flex:1;">
            <option value="normal" <?= ($editItem['prioritas'] ?? '') === 'normal' ? 'selected' : '' ?>>Normal</option>
            <option value="penting" <?= ($editItem['prioritas'] ?? '') === 'penting' ? 'selected' : '' ?>>Penting</option>
            <option value="mendesak" <?= ($editItem['prioritas'] ?? '') === 'mendesak' ? 'selected' : '' ?>>Mendesak</option>
          </select>
          <label style="display:flex; align-items:center; gap:0.35rem; font-weight:600; font-size:0.85rem;">
            <input type="checkbox" name="is_pinned" value="1" <?= !empty($editItem['is_pinned']) ? 'checked' : '' ?>> Sematkan
          </label>
        </div>
      </div>
    </div>

    <div id="detail_lomba_fields" class="card card-soft-upi mt-2" style="display:<?= ($editItem['jenis_informasi'] ?? '') === 'lomba' ? 'block' : 'none' ?>;">
      <h3 style="margin:0 0 0.7rem; font-size:1rem; color:var(--upi-primary);">Detail Teknis Lomba</h3>
      <div class="form-grid form-grid-2">
        <div class="form-group">
          <label>Acuan Master Lomba Tahunan (Opsional)</label>
          <select name="id_master_lomba" class="form-control">
            <option value="">-- Lomba Baru / Mandiri --</option>
            <?php foreach ($masterLombas as $ml): ?>
              <option value="<?= (int) $ml['id_master_lomba'] ?>" <?= (string) ($editItem['id_master_lomba'] ?? '') === (string) $ml['id_master_lomba'] ? 'selected' : '' ?>>
                <?= e($ml['nama_event']) ?> (<?= e($ml['penyelenggara_tetap']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Edisi Tahun</label>
          <input type="number" name="edisi_tahun" class="form-control" value="<?= e((string) ($editItem['edisi_tahun'] ?? date('Y'))) ?>">
        </div>
        <div class="form-group">
          <label>Tingkat Lomba</label>
          <select name="tingkat_lomba" class="form-control">
            <?php foreach (['prodi','universitas','regional','nasional','internasional'] as $tl): ?>
              <option value="<?= $tl ?>" <?= ($editItem['tingkat_lomba'] ?? 'nasional') === $tl ? 'selected' : '' ?>><?= e(ucfirst($tl)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Mode Kepesertaan</label>
          <select name="mode_kepesertaan" class="form-control">
            <?php foreach (['tim','individu','keduanya'] as $mk): ?>
              <option value="<?= $mk ?>" <?= ($editItem['mode_kepesertaan'] ?? 'tim') === $mk ? 'selected' : '' ?>><?= e(ucfirst($mk)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Batas Pendaftaran</label>
          <input type="datetime-local" name="batas_pendaftaran" class="form-control" value="<?= !empty($editItem['batas_pendaftaran']) ? date('Y-m-d\TH:i', strtotime($editItem['batas_pendaftaran'])) : date('Y-m-d\T23:59', strtotime('+21 days')) ?>">
        </div>
        <div class="form-group">
          <label>Tanggal Pelaksanaan</label>
          <input type="date" name="tanggal_pelaksanaan" class="form-control" value="<?= e($editItem['tanggal_pelaksanaan'] ?? date('Y-m-d', strtotime('+35 days'))) ?>">
        </div>
        <div class="form-group">
          <label>Biaya Pendaftaran (Rp)</label>
          <input type="number" name="biaya_pendaftaran" class="form-control" min="0" step="1000" value="<?= e((string) ($editItem['biaya_pendaftaran'] ?? '0')) ?>">
        </div>
        <div class="form-group">
          <label>Lokasi Pelaksanaan</label>
          <input type="text" name="lokasi_pelaksanaan" class="form-control" value="<?= e($editItem['lokasi_pelaksanaan'] ?? 'Daring / Kampus UPI Bandung') ?>">
        </div>
        <?php if (!$editItem): ?>
          <div class="form-group">
            <label>Nominal Hadiah Utama (Rp, Opsional)</label>
            <input type="number" name="hadiah_nominal" class="form-control" min="0" step="50000" placeholder="Contoh: 5000000">
          </div>
          <div class="form-group">
            <label>Keterangan Hadiah Utama</label>
            <input type="text" name="hadiah_peringkat" class="form-control" value="Juara 1" placeholder="Juara 1">
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="form-grid form-grid-2 mt-2">
      <div class="form-group">
        <label>Lampiran Berkas (PDF/JPG/PNG, Maks 5 MB)</label>
        <input type="file" name="lampiran_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
      </div>
      <?php if ($editItem): ?>
        <div class="form-group">
          <label>Ringkasan Perubahan (Dicatat di Riwayat Revisi)</label>
          <input type="text" name="ringkasan_perubahan" class="form-control" required placeholder="Contoh: Memperbarui jadwal pendaftaran dan menindaklanjuti catatan dosen">
        </div>
      <?php endif; ?>
    </div>

    <div class="flex-gap mt-2">
      <button type="submit" class="btn btn-primary"><?= $editItem ? 'Simpan Revisi Konten' : 'Simpan &amp; Publikasikan' ?></button>
    </div>
  </form>
</div>

<div class="card">
  <h2 style="margin:0 0 0.85rem; font-size:1.1rem;">Daftar Seluruh Konten Informasi</h2>
  <div class="table-wrap">
    <table class="sipro-table">
      <thead>
        <tr>
          <th>Judul &amp; Kategori</th>
          <th>Jenis</th>
          <th>Status</th>
          <th>Kurator HIMA</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($allItems as $row): ?>
          <tr>
            <td>
              <strong><?= e($row['judul']) ?></strong><br>
              <span class="muted" style="font-size:0.78rem;"><?= e($row['nama_kategori']) ?> • <?= e($row['nama_instansi']) ?></span>
            </td>
            <td><span class="badge badge-upi"><?= e(ucfirst($row['jenis_informasi'])) ?></span></td>
            <td><span class="badge <?= status_badge_class($row['status_publikasi']) ?>"><?= e(label_status($row['status_publikasi'])) ?></span></td>
            <td><?= e($row['nama_kurator'] ?: '-') ?></td>
            <td>
              <div class="flex-gap">
                <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $row['id_informasi'])) ?>" class="btn btn-sm btn-ghost">Lihat</a>
                <a href="<?= e(base_url('?page=kelola-informasi&edit=' . (int) $row['id_informasi'])) ?>" class="btn btn-sm btn-outline">Edit / Revisi</a>
                <?php if (has_role('pengurus_hima') && $row['status_publikasi'] === 'menunggu_kurasi'): ?>
                  <form method="POST" action="<?= e(base_url('?page=aksi-kurasi-informasi')) ?>" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_informasi" value="<?= (int) $row['id_informasi'] ?>">
                    <button type="submit" class="btn btn-sm btn-primary">Kurasi &amp; Terbitkan</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
