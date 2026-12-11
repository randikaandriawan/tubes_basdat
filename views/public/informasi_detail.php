<?php
declare(strict_types=1);

$idInfo = (int) ($_GET['id'] ?? 0);
$item = fetch_informasi_detail($idInfo, true);

if (!$item || ($item['status_publikasi'] !== 'terbit' && !has_role(['pengurus_hima', 'dosen', 'tendik']))) {
    echo '<div class="container section"><div class="alert alert-danger">Informasi tidak ditemukan atau sedang tidak ditayangkan.</div></div>';
    return;
}

$user = current_user();
$isBookmarked = ($user && !empty($user['id_mahasiswa'])) ? is_bookmarked_by((int) $user['id_mahasiswa'], $idInfo) : false;
$dosenList = get_all_dosen();
$mhsList = get_all_mahasiswa_aktif();
?>
<section class="section">
  <div class="container">
    <div class="mb-2">
      <a href="<?= e(base_url('?page=informasi')) ?>" class="btn btn-sm btn-ghost">&larr; Kembali ke Katalog</a>
    </div>

    <div class="grid" style="grid-template-columns: 1fr; gap: 1.5rem;">
      <article class="card card-highlight">
        <div class="flex-between mb-1">
          <div class="card-meta" style="margin-bottom:0;">
            <span class="badge badge-upi"><?= e(ucfirst($item['jenis_informasi'])) ?></span>
            <span class="badge <?= status_badge_class($item['status_publikasi']) ?>"><?= e(label_status($item['status_publikasi'])) ?></span>
            <span class="badge <?= status_badge_class($item['prioritas']) ?>"><?= e(label_status($item['prioritas'])) ?></span>
            <span><?= e($item['nama_kategori']) ?></span>
          </div>

          <?php if ($user && !empty($user['id_mahasiswa'])): ?>
            <form method="POST" action="<?= e(base_url('?page=aksi-bookmark')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id_informasi" value="<?= $idInfo ?>">
              <button type="submit" class="btn btn-sm <?= $isBookmarked ? 'btn-accent' : 'btn-outline' ?>">
                <?= $isBookmarked ? 'Tersimpan di Bookmark' : 'Simpan (Bookmark)' ?>
              </button>
            </form>
          <?php endif; ?>
        </div>

        <h1 style="margin:0.5rem 0 0.75rem; font-size:1.65rem; line-height:1.28;"><?= e($item['judul']) ?></h1>

        <div class="muted mb-2" style="font-size:0.85rem;">
          Sumber: <strong><?= e($item['nama_instansi']) ?></strong> •
          Pembuat: <strong><?= e($item['nama_pembuat']) ?></strong>
          <?php if (!empty($item['nama_kurator'])): ?> • Kurator HIMA: <strong><?= e($item['nama_kurator']) ?></strong><?php endif; ?>
          • Terbit: <?= e(format_tanggal($item['tanggal_terbit'], true)) ?>
          • <?= (int) $item['jumlah_dilihat'] ?>x dilihat
        </div>

        <div style="white-space:pre-line; font-size:0.96rem; line-height:1.7; padding-top:0.75rem; border-top:1px solid var(--border-color);">
          <?= e($item['isi_konten']) ?>
        </div>

        <?php if (!empty($item['lampiran'])): ?>
          <div class="mt-3" style="padding-top:1rem; border-top:1px solid var(--border-color);">
            <h3 style="margin:0 0 0.6rem; font-size:1rem;">Lampiran Berkas</h3>
            <div class="flex-gap">
              <?php foreach ($item['lampiran'] as $lamp): ?>
                <a href="<?= e(base_url($lamp['path_file'])) ?>" target="_blank" class="btn btn-sm btn-outline">
                  Unduh <?= e($lamp['nama_file_asli']) ?> (<?= round(((int) $lamp['ukuran_byte']) / 1024) ?> KB)
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </article>

      <?php if ($item['jenis_informasi'] === 'lomba' && !empty($item['id_lomba'])): ?>
        <div class="card card-soft-upi">
          <h2 style="margin:0 0 0.75rem; font-size:1.2rem; color:var(--upi-primary);">Informasi Teknis Perlombaan</h2>
          <div class="grid grid-4">
            <div>
              <div class="muted" style="font-size:0.78rem;">Edisi &amp; Tingkat</div>
              <strong><?= e((string) $item['edisi_tahun']) ?> • <?= e(ucfirst($item['tingkat_lomba'])) ?></strong>
            </div>
            <div>
              <div class="muted" style="font-size:0.78rem;">Mode Kepesertaan</div>
              <strong><?= e(ucfirst($item['mode_kepesertaan'])) ?> (<?= (int) $item['min_anggota'] ?>–<?= (int) $item['max_anggota'] ?> org)</strong>
            </div>
            <div>
              <div class="muted" style="font-size:0.78rem;">Batas Pendaftaran</div>
              <strong><?= e(format_tanggal($item['batas_pendaftaran'], true)) ?></strong>
            </div>
            <div>
              <div class="muted" style="font-size:0.78rem;">Biaya &amp; Lokasi</div>
              <strong><?= $item['biaya_pendaftaran'] > 0 ? e(format_rupiah($item['biaya_pendaftaran'])) : 'Gratis' ?> • <?= e($item['lokasi_pelaksanaan']) ?></strong>
            </div>
          </div>

          <?php if (!empty($item['hadiah'])): ?>
            <div class="mt-2">
              <strong style="font-size:0.9rem;">Rincian Hadiah:</strong>
              <ul style="margin:0.4rem 0 0 1.2rem; padding:0; font-size:0.9rem;">
                <?php foreach ($item['hadiah'] as $hd): ?>
                  <li><strong><?= e($hd['peringkat']) ?>:</strong> <?= e(format_rupiah($hd['nominal_uang'])) ?> <?= $hd['fasilitas_tambahan'] ? '— ' . e($hd['fasilitas_tambahan']) : '' ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <?php if ($user && !empty($user['id_mahasiswa'])): ?>
            <hr style="border:none; border-top:1px solid #F3C6CE; margin:1.25rem 0;">
            <h3 style="margin:0 0 0.75rem; font-size:1.05rem;">Daftar Lomba &amp; Pilih Dosen Pembimbing</h3>
            <div class="grid grid-2">
              <form method="POST" action="<?= e(base_url('?page=aksi-daftar-lomba')) ?>" class="card" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="id_informasi" value="<?= $idInfo ?>">
                <input type="hidden" name="id_lomba" value="<?= (int) $item['id_lomba'] ?>">
                <input type="hidden" name="tipe" value="tim">
                <h4 style="margin:0 0 0.65rem;">Bentuk Tim Lomba Baru</h4>
                <div class="form-grid">
                  <div class="form-group">
                    <label>Nama Tim</label>
                    <input type="text" name="nama_tim" class="form-control" required placeholder="Contoh: Isola AI Squad">
                  </div>
                  <div class="form-group">
                    <label>Judul Karya / Rencana Inovasi</label>
                    <input type="text" name="judul_karya" class="form-control" required placeholder="Judul proposal atau aplikasi">
                  </div>
                  <div class="form-group">
                    <label>Undang Anggota Tim (Opsional)</label>
                    <select name="anggota_ids[]" class="form-control" multiple size="3">
                      <?php foreach ($mhsList as $m): if ((int) $m['id_mahasiswa'] === (int) $user['id_mahasiswa']) continue; ?>
                        <option value="<?= (int) $m['id_mahasiswa'] ?>"><?= e($m['nama_lengkap']) ?> (<?= e($m['nim']) ?>)</option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label>Ajukan Dosen Pembimbing</label>
                    <select name="id_dosen" class="form-control" required>
                      <option value="">-- Pilih Dosen Pembimbing --</option>
                      <?php foreach ($dosenList as $d): ?>
                        <option value="<?= (int) $d['id_dosen'] ?>"><?= e($d['nama_lengkap']) ?> — <?= e($d['bidang_keahlian'] ?? '') ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <button type="submit" class="btn btn-primary">Daftarkan Tim &amp; Ajukan Bimbingan</button>
                </div>
              </form>

              <form method="POST" action="<?= e(base_url('?page=aksi-daftar-lomba')) ?>" class="card" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="id_informasi" value="<?= $idInfo ?>">
                <input type="hidden" name="id_lomba" value="<?= (int) $item['id_lomba'] ?>">
                <input type="hidden" name="tipe" value="individu">
                <h4 style="margin:0 0 0.65rem;">Daftar Sebagai Peserta Individu</h4>
                <div class="form-grid">
                  <div class="form-group">
                    <label>Ajukan Dosen Pembimbing (Opsional)</label>
                    <select name="id_dosen" class="form-control">
                      <option value="">-- Tanpa Pembimbing / Pilih Nanti --</option>
                      <?php foreach ($dosenList as $d): ?>
                        <option value="<?= (int) $d['id_dosen'] ?>"><?= e($d['nama_lengkap']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group">
                    <label>Catatan Kesiapan Peserta</label>
                    <textarea name="catatan_bimbingan" class="form-control" placeholder="Deskripsikan rencana topik atau kesiapan lomba Anda..."></textarea>
                  </div>
                  <button type="submit" class="btn btn-outline">Daftar Lomba Individu</button>
                </div>
              </form>
            </div>
          <?php else: ?>
            <div class="alert alert-info mt-2" style="margin-bottom:0;">
              Masuk sebagai <strong>Mahasiswa</strong> untuk mendaftar lomba, membentuk tim, atau mengajukan dosen pembimbing.
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="grid grid-2">
        <div class="card">
          <h3 style="margin:0 0 0.8rem;">Diskusi &amp; Komentar (<?= count($item['komentar']) ?>)</h3>
          <?php foreach ($item['komentar'] as $kom): ?>
            <div style="padding:0.7rem 0; border-bottom:1px solid #F1F5F9;">
              <div class="flex-between">
                <strong style="font-size:0.88rem;"><?= e($kom['nama_lengkap']) ?></strong>
                <span class="muted" style="font-size:0.76rem;"><?= e(format_tanggal($kom['created_at'], true)) ?></span>
              </div>
              <p style="margin:0.35rem 0 0; font-size:0.9rem;"><?= e($kom['isi_komentar']) ?></p>
            </div>
          <?php endforeach; ?>

          <?php if ($user): ?>
            <form method="POST" action="<?= e(base_url('?page=aksi-komentar')) ?>" class="mt-2">
              <?= csrf_field() ?>
              <input type="hidden" name="id_informasi" value="<?= $idInfo ?>">
              <div class="form-group">
                <label for="isi_komentar">Tulis Komentar atau Pertanyaan</label>
                <textarea id="isi_komentar" name="isi_komentar" class="form-control" required placeholder="Ajukan pertanyaan seputar informasi atau lomba ini..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-sm mt-1">Kirim Komentar</button>
            </form>
          <?php else: ?>
            <p class="muted mt-2" style="font-size:0.86rem;"><a href="<?= e(base_url('?page=login')) ?>">Masuk ke portal</a> untuk menulis komentar.</p>
          <?php endif; ?>
        </div>

        <div class="card">
          <h3 style="margin:0 0 0.8rem;">Laporkan Konten Bermasalah</h3>
          <p class="muted" style="font-size:0.86rem;">Jika informasi ini kedaluwarsa, duplikat, atau memuat tautan tidak valid, kirim laporan untuk ditinjau Pengurus HIMA &amp; Dosen.</p>
          <?php if ($user): ?>
            <form method="POST" action="<?= e(base_url('?page=aksi-lapor-konten')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="id_informasi" value="<?= $idInfo ?>">
              <div class="form-group mb-1">
                <label>Alasan Laporan</label>
                <select name="alasan_laporan" class="form-control" required>
                  <option value="kedaluwarsa">Informasi Kedaluwarsa</option>
                  <option value="informasi_palsu">Indikasi Informasi Palsu / Tidak Valid</option>
                  <option value="duplikat">Konten Duplikat</option>
                  <option value="pelanggaran_aturan">Pelanggaran Aturan Akademik</option>
                  <option value="lainnya">Lainnya</option>
                </select>
              </div>
              <div class="form-group mb-1">
                <label>Detail Keterangan</label>
                <textarea name="detail_laporan" class="form-control" required placeholder="Jelaskan bagian konten yang perlu diperiksa..."></textarea>
              </div>
              <button type="submit" class="btn btn-outline btn-sm">Kirim Laporan Konten</button>
            </form>
          <?php else: ?>
            <p class="muted" style="font-size:0.86rem;"><a href="<?= e(base_url('?page=login')) ?>">Masuk ke portal</a> untuk melaporkan konten.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
