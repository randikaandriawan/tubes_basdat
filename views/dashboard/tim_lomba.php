<?php
declare(strict_types=1);

$user = require_role(['mahasiswa', 'dosen', 'pengurus_hima']);
$mhsData = !empty($user['id_mahasiswa']) ? fetch_mahasiswa_teams_and_registrations((int) $user['id_mahasiswa']) : ['teams' => [], 'registrations' => []];
$bimbinganList = [];
if (!empty($user['id_dosen'])) {
    $bimbinganList = fetch_dosen_bimbingan_requests((int) $user['id_dosen']);
} elseif (has_role('pengurus_hima')) {
    $bimbinganList = fetch_dosen_bimbingan_requests(null);
}
?>
<div class="mb-2">
  <h1 class="section-title">Tim Lomba &amp; Bimbingan Dosen</h1>
  <p class="section-subtitle">Kelola undangan anggota tim lomba, pendaftaran kompetisi, dan persetujuan dosen pembimbing.</p>
</div>

<?php if (!empty($user['id_mahasiswa'])): ?>
  <div class="card mb-3">
    <div class="flex-between mb-1">
      <h2 style="margin:0; font-size:1.1rem;">Tim Lomba &amp; Undangan Anggota</h2>
      <a href="<?= e(base_url('?page=informasi&jenis=lomba')) ?>" class="btn btn-sm btn-primary">+ Cari &amp; Daftar Lomba</a>
    </div>
    <?php if (empty($mhsData['teams'])): ?>
      <p class="muted" style="font-size:0.9rem;">Anda belum tergabung dalam tim lomba manapun.</p>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($mhsData['teams'] as $tim): ?>
          <div class="card card-soft-upi">
            <div class="flex-between">
              <div>
                <span class="badge badge-upi">Edisi <?= e((string) $tim['edisi_tahun']) ?></span>
                <span class="badge <?= status_badge_class($tim['status_tim']) ?>"><?= e(label_status($tim['status_tim'])) ?></span>
                <span class="badge <?= status_badge_class($tim['status_undangan']) ?>">Status Anda: <?= e(label_status($tim['status_undangan'])) ?></span>
              </div>
              <?php if ($tim['status_undangan'] === 'diundang'): ?>
                <div class="flex-gap">
                  <form method="POST" action="<?= e(base_url('?page=aksi-respon-undangan-tim')) ?>" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_tim" value="<?= (int) $tim['id_tim'] ?>">
                    <input type="hidden" name="keputusan" value="diterima">
                    <button type="submit" class="btn btn-sm btn-primary">Terima Undangan</button>
                  </form>
                  <form method="POST" action="<?= e(base_url('?page=aksi-respon-undangan-tim')) ?>" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_tim" value="<?= (int) $tim['id_tim'] ?>">
                    <input type="hidden" name="keputusan" value="ditolak">
                    <button type="submit" class="btn btn-sm btn-ghost">Tolak</button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
            <h3 style="margin:0.5rem 0 0.25rem; font-size:1.05rem;">Tim <?= e($tim['nama_tim']) ?> — <?= e($tim['judul_karya'] ?: '-') ?></h3>
            <div class="muted" style="font-size:0.84rem;">
              Lomba: <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $tim['id_informasi'])) ?>"><?= e($tim['judul_lomba']) ?></a> •
              Pembimbing: <strong><?= e($tim['nama_dosen_pembimbing'] ?: 'Belum ditentukan') ?></strong>
              <?php if ($tim['status_bimbingan']): ?>
                <span class="badge <?= status_badge_class($tim['status_bimbingan']) ?>"><?= e(label_status($tim['status_bimbingan'])) ?></span>
              <?php endif; ?>
            </div>
            <div class="mt-1" style="font-size:0.83rem;">
              <strong>Anggota:</strong>
              <?php foreach ($tim['anggota'] as $idx => $ag): ?>
                <?= $idx > 0 ? ', ' : '' ?><?= e($ag['nama_lengkap']) ?> (<?= e($ag['peran_dalam_tim']) ?>: <?= e($ag['status_undangan']) ?>)
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if (!empty($user['id_dosen']) || has_role('pengurus_hima')): ?>
  <div class="card">
    <h2 style="margin:0 0 0.85rem; font-size:1.1rem;">
      <?= !empty($user['id_dosen']) ? 'Permohonan Bimbingan Lomba Masuk (Dosen Pembimbing)' : 'Monitoring Bimbingan Lomba Mahasiswa' ?>
    </h2>
    <div class="table-wrap">
      <table class="sipro-table">
        <thead>
          <tr>
            <th>Kompetisi &amp; Tim</th>
            <th>Mahasiswa Pemohon</th>
            <th>Dosen Pembimbing</th>
            <th>Status &amp; Catatan</th>
            <?php if (!empty($user['id_dosen'])): ?><th>Tindakan Dosen</th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($bimbinganList)): ?>
            <tr><td colspan="5" class="muted">Belum ada permohonan bimbingan lomba.</td></tr>
          <?php endif; ?>
          <?php foreach ($bimbinganList as $b): ?>
            <tr>
              <td>
                <strong><?= e($b['judul_lomba']) ?></strong><br>
                <span class="muted" style="font-size:0.8rem;"><?= $b['nama_tim'] ? 'Tim: ' . e($b['nama_tim']) : 'Peserta Individu' ?></span>
              </td>
              <td><?= e($b['nama_pemohon']) ?> (<?= e($b['nim']) ?>)</td>
              <td><?= e($b['nama_dosen']) ?></td>
              <td>
                <span class="badge <?= status_badge_class($b['status_bimbingan']) ?>"><?= e(label_status($b['status_bimbingan'])) ?></span><br>
                <span class="muted" style="font-size:0.8rem;"><?= e($b['catatan_bimbingan'] ?: '-') ?></span>
              </td>
              <?php if (!empty($user['id_dosen'])): ?>
                <td>
                  <form method="POST" action="<?= e(base_url('?page=aksi-respon-bimbingan')) ?>" class="form-grid" style="min-width:210px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_lomba" value="<?= (int) $b['id_lomba'] ?>">
                    <input type="hidden" name="id_mahasiswa_pemohon" value="<?= (int) $b['id_mahasiswa_pemohon'] ?>">
                    <input type="text" name="catatan_bimbingan" class="form-control" placeholder="Catatan bimbingan..." value="<?= e($b['catatan_bimbingan'] ?? '') ?>">
                    <div class="flex-gap">
                      <button type="submit" name="status_bimbingan" value="disetujui" class="btn btn-sm btn-primary">Setujui</button>
                      <button type="submit" name="status_bimbingan" value="selesai" class="btn btn-sm btn-outline">Selesai</button>
                      <button type="submit" name="status_bimbingan" value="ditolak" class="btn btn-sm btn-ghost">Tolak</button>
                    </div>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
