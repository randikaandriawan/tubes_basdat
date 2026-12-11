<?php
declare(strict_types=1);

$user = current_user();
$kategoriList = get_all_kategori_advokasi();
$filters = [
    'kategori' => $_GET['kategori'] ?? '',
    'status' => $_GET['status'] ?? '',
    'urgensi' => $_GET['urgensi'] ?? '',
];
$tickets = fetch_tiket_advokasi_list($filters, true);
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">Papan Aspirasi &amp; Advokasi Mahasiswa</h1>
        <p class="section-subtitle">Pantau perkembangan tiket advokasi publik dan berikan dukungan (upvote) pada aspirasi yang relevan.</p>
      </div>
      <?php if ($user): ?>
        <a href="<?= e(base_url('?page=advokasi')) ?>" class="btn btn-primary">Ajukan / Kelola Tiket Saya</a>
      <?php else: ?>
        <a href="<?= e(base_url('?page=login')) ?>" class="btn btn-primary">Masuk untuk Ajukan Advokasi</a>
      <?php endif; ?>
    </div>

    <form class="card mb-2" method="GET" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="advokasi-publik">
      <div class="form-grid form-grid-2">
        <div class="form-group">
          <label>Kategori Advokasi</label>
          <select name="kategori" class="form-control">
            <option value="">Semua Kategori</option>
            <?php foreach ($kategoriList as $k): ?>
              <option value="<?= (int) $k['id_kategori_advokasi'] ?>" <?= (string) $filters['kategori'] === (string) $k['id_kategori_advokasi'] ? 'selected' : '' ?>>
                <?= e($k['nama_kategori']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Status Tiket</label>
          <select name="status" class="form-control">
            <option value="">Semua Status</option>
            <?php foreach (['diajukan','verifikasi_hima','dieskalasikan','diproses','selesai'] as $st): ?>
              <option value="<?= $st ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(label_status($st)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="flex-gap mt-2">
        <button type="submit" class="btn btn-primary btn-sm">Filter Aspirasi</button>
        <a href="<?= e(base_url('?page=advokasi-publik')) ?>" class="btn btn-ghost btn-sm">Reset</a>
      </div>
    </form>

    <div class="grid">
      <?php if (empty($tickets)): ?>
        <div class="card muted">Belum ada tiket advokasi publik sesuai filter.</div>
      <?php endif; ?>
      <?php foreach ($tickets as $t): ?>
        <div class="card">
          <div class="flex-between">
            <div class="card-meta" style="margin-bottom:0;">
              <span class="badge badge-upi"><?= e($t['kode_tiket']) ?></span>
              <span class="badge <?= status_badge_class($t['tingkat_urgensi']) ?>">Urgensi <?= e(label_status($t['tingkat_urgensi'])) ?></span>
              <span class="badge <?= status_badge_class($t['status_tiket']) ?>"><?= e(label_status($t['status_tiket'])) ?></span>
              <span><?= e($t['nama_kategori']) ?></span>
            </div>
            <span class="muted" style="font-size:0.8rem;"><?= e(format_tanggal($t['created_at'])) ?></span>
          </div>

          <h2 class="card-title mt-1">
            <a href="<?= e(base_url('?page=advokasi-detail&id=' . (int) $t['id_tiket'])) ?>"><?= e($t['judul_aspirasi']) ?></a>
          </h2>
          <p class="card-excerpt"><?= e(mb_substr(strip_tags($t['uraian_masalah']), 0, 180)) ?>...</p>

          <div class="flex-between">
            <div class="muted" style="font-size:0.82rem;">
              Pelapor: <strong><?= $t['is_anonim'] ? 'Mahasiswa (Anonim)' : e($t['nama_pelapor']) ?></strong>
              • <?= (int) $t['total_tanggapan'] ?> tanggapan resmi
            </div>
            <div class="flex-gap">
              <?php if ($user && !empty($user['id_mahasiswa'])): ?>
                <form method="POST" action="<?= e(base_url('?page=aksi-upvote-advokasi')) ?>" style="margin:0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id_tiket" value="<?= (int) $t['id_tiket'] ?>">
                  <input type="hidden" name="redirect_to" value="?page=advokasi-publik">
                  <button type="submit" class="btn btn-sm btn-outline">Dukung (<?= (int) $t['total_upvote'] ?>)</button>
                </form>
              <?php else: ?>
                <span class="badge badge-gold"><?= (int) $t['total_upvote'] ?> Dukungan</span>
              <?php endif; ?>
              <a href="<?= e(base_url('?page=advokasi-detail&id=' . (int) $t['id_tiket'])) ?>" class="btn btn-sm btn-primary">Lihat Progres</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
