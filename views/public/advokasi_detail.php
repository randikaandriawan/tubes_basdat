<?php
declare(strict_types=1);

$user = current_user();
$idTiket = (int) ($_GET['id'] ?? 0);
$viewerMhs = ($user && !empty($user['id_mahasiswa'])) ? (int) $user['id_mahasiswa'] : null;
$tiket = fetch_tiket_advokasi_detail($idTiket, $viewerMhs);

if (!$tiket || (!$tiket['is_publik'] && (!$user || (!has_role(['pengurus_hima', 'dosen', 'tendik']) && (int) $tiket['id_akun_pelapor'] !== (int) $user['id_akun'])))) {
    echo '<div class="container section"><div class="alert alert-danger">Tiket advokasi tidak ditemukan atau bersifat rahasia.</div></div>';
    return;
}

$eskalasiTargets = get_eskalasi_targets();
?>
<section class="section">
  <div class="container">
    <div class="mb-2 flex-between">
      <a href="<?= e(base_url($user ? '?page=advokasi' : '?page=advokasi-publik')) ?>" class="btn btn-sm btn-ghost">&larr; Kembali ke Daftar Advokasi</a>
      <?php if ($user && !empty($user['id_mahasiswa'])): ?>
        <form method="POST" action="<?= e(base_url('?page=aksi-upvote-advokasi')) ?>" style="margin:0;">
          <?= csrf_field() ?>
          <input type="hidden" name="id_tiket" value="<?= $idTiket ?>">
          <input type="hidden" name="redirect_to" value="?page=advokasi-detail&id=<?= $idTiket ?>">
          <button type="submit" class="btn btn-sm <?= $tiket['sudah_upvote'] ? 'btn-accent' : 'btn-outline' ?>">
            <?= $tiket['sudah_upvote'] ? 'Didukung' : 'Dukung Aspirasi' ?> (<?= (int) $tiket['total_upvote'] ?>)
          </button>
        </form>
      <?php endif; ?>
    </div>

    <div class="card card-highlight mb-2">
      <div class="card-meta">
        <span class="badge badge-upi"><?= e($tiket['kode_tiket']) ?></span>
        <span class="badge <?= status_badge_class($tiket['tingkat_urgensi']) ?>">Urgensi <?= e(label_status($tiket['tingkat_urgensi'])) ?></span>
        <span class="badge <?= status_badge_class($tiket['status_tiket']) ?>"><?= e(label_status($tiket['status_tiket'])) ?></span>
        <span><?= e($tiket['nama_kategori']) ?></span>
      </div>
      <h1 style="margin:0.4rem 0 0.6rem; font-size:1.5rem;"><?= e($tiket['judul_aspirasi']) ?></h1>
      <div class="muted mb-2" style="font-size:0.84rem;">
        Pelapor: <strong><?= ($tiket['is_anonim'] && !has_role(['pengurus_hima', 'dosen', 'tendik'])) ? 'Mahasiswa (Anonim)' : e($tiket['nama_pelapor'] . ' (' . $tiket['nim'] . ')') ?></strong>
        • Diajukan: <?= e(format_tanggal($tiket['created_at'], true)) ?>
      </div>
      <div style="white-space:pre-line; line-height:1.65; border-top:1px solid var(--border-color); padding-top:0.85rem;">
        <?= e($tiket['uraian_masalah']) ?>
      </div>

      <?php if (!empty($tiket['bukti'])): ?>
        <div class="mt-2" style="padding-top:0.85rem; border-top:1px solid var(--border-color);">
          <strong>Bukti Pendukung:</strong>
          <div class="flex-gap mt-1">
            <?php foreach ($tiket['bukti'] as $b): ?>
              <a href="<?= e(base_url($b['path_file'])) ?>" target="_blank" class="btn btn-sm btn-outline">
                <?= e($b['nama_file_asli']) ?> (<?= round(((int) $b['ukuran_byte']) / 1024) ?> KB)
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="grid grid-2">
      <div class="card">
        <h2 style="margin:0 0 0.8rem; font-size:1.1rem;">Riwayat Eskalasi &amp; Disposisi</h2>
        <?php if (empty($tiket['eskalasi'])): ?>
          <p class="muted" style="font-size:0.88rem;">Tiket ini belum dieskalasikan ke Dosen atau Tendik.</p>
        <?php else: ?>
          <?php foreach ($tiket['eskalasi'] as $esk): ?>
            <div style="padding:0.75rem 0; border-bottom:1px solid #F1F5F9;">
              <div class="flex-between">
                <span class="badge badge-info"><?= e(label_status($esk['level_eskalasi'])) ?></span>
                <span class="muted" style="font-size:0.76rem;"><?= e(format_tanggal($esk['created_at'], true)) ?></span>
              </div>
              <div style="font-size:0.88rem; margin-top:0.35rem;">
                Kepada: <strong><?= e($esk['nama_tujuan']) ?></strong> (dari <?= e($esk['nama_pengeskalasi']) ?>)
              </div>
              <p class="muted" style="margin:0.25rem 0 0; font-size:0.85rem;"><?= e($esk['catatan_disposisi']) ?></p>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($user && has_role('pengurus_hima') && !empty($user['id_pengurus'])): ?>
          <hr style="border:none; border-top:1px solid var(--border-color); margin:1rem 0;">
          <h3 style="margin:0 0 0.6rem; font-size:1rem;">Eskalasi / Disposisi Tiket (Pengurus HIMA)</h3>
          <form method="POST" action="<?= e(base_url('?page=aksi-eskalasi-advokasi')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id_tiket" value="<?= $idTiket ?>">
            <div class="form-grid">
              <div class="form-group">
                <label>Tujuan Eskalasi (Dosen / Tendik)</label>
                <select name="id_akun_tujuan" class="form-control" required>
                  <option value="">-- Pilih Dosen atau Tendik --</option>
                  <?php foreach ($eskalasiTargets as $et): ?>
                    <option value="<?= (int) $et['id_akun'] ?>"><?= e($et['nama_lengkap']) ?> (<?= e($et['daftar_peran']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label>Level Eskalasi</label>
                <select name="level_eskalasi" class="form-control" required>
                  <option value="dosen_pembimbing_akademik">Dosen Pembimbing / Akademik</option>
                  <option value="kaprodi_dosen">Kaprodi / Dosen</option>
                  <option value="tendik_administrasi">Tendik Administrasi Prodi</option>
                  <option value="pimpinan_fakultas">Pimpinan Fakultas</option>
                </select>
              </div>
              <div class="form-group">
                <label>Catatan Disposisi</label>
                <textarea name="catatan_disposisi" class="form-control" required placeholder="Ringkas hasil verifikasi HIMA dan tindak lanjut yang diharapkan..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-sm">Kirim Eskalasi</button>
            </div>
          </form>
        <?php endif; ?>
      </div>

      <div class="card">
        <h2 style="margin:0 0 0.8rem; font-size:1.1rem;">Tanggapan Resmi &amp; Tindak Lanjut</h2>
        <?php if (empty($tiket['tanggapan'])): ?>
          <p class="muted" style="font-size:0.88rem;">Belum ada tanggapan resmi pada tiket ini.</p>
        <?php else: ?>
          <?php foreach ($tiket['tanggapan'] as $tg): ?>
            <div style="padding:0.75rem; border-radius:10px; background:#F8FAFC; border:1px solid var(--border-color); margin-bottom:0.7rem;">
              <div class="flex-between">
                <div>
                  <strong style="font-size:0.88rem;"><?= e($tg['nama_penanggap']) ?></strong>
                  <span class="badge badge-upi" style="margin-left:0.35rem;"><?= e($tg['peran_penanggap'] ?: 'Petugas') ?></span>
                </div>
                <span class="muted" style="font-size:0.75rem;"><?= e(format_tanggal($tg['created_at'], true)) ?></span>
              </div>
              <p style="margin:0.4rem 0 0; font-size:0.89rem;"><?= e($tg['isi_tanggapan']) ?></p>
              <?php if (!empty($tg['status_baru'])): ?>
                <div class="mt-1"><span class="badge <?= status_badge_class($tg['status_baru']) ?>">Status &rarr; <?= e(label_status($tg['status_baru'])) ?></span></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($user && has_role(['pengurus_hima', 'dosen', 'tendik'])): ?>
          <hr style="border:none; border-top:1px solid var(--border-color); margin:1rem 0;">
          <h3 style="margin:0 0 0.6rem; font-size:1rem;">Berikan Tanggapan / Perbarui Status</h3>
          <form method="POST" action="<?= e(base_url('?page=aksi-tanggapan-advokasi')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id_tiket" value="<?= $idTiket ?>">
            <div class="form-grid">
              <div class="form-group">
                <label>Perbarui Status Tiket</label>
                <select name="status_baru" class="form-control">
                  <option value="">-- Pertahankan Status Saat Ini --</option>
                  <?php if (has_role('pengurus_hima')): ?>
                    <option value="verifikasi_hima">Verifikasi HIMA</option>
                  <?php endif; ?>
                  <option value="diproses">Sedang Diproses</option>
                  <option value="selesai">Selesai Ditangani</option>
                  <option value="ditolak">Ditolak</option>
                </select>
              </div>
              <div class="form-group">
                <label>Isi Tanggapan Resmi</label>
                <textarea name="isi_tanggapan" class="form-control" required placeholder="Tuliskan progres penanganan atau solusi administratif/akademik..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-sm">Kirim Tanggapan Resmi</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
