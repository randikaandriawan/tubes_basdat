<?php
declare(strict_types=1);

$user = require_role('mahasiswa');
$items = fetch_informasi_list(['bookmarked_by' => (int) $user['id_mahasiswa']], true);
?>
<div class="mb-2">
  <h1 class="section-title">Informasi Tersimpan (Bookmark)</h1>
  <p class="section-subtitle">Kumpulan pengumuman dan perlombaan yang Anda tandai untuk dipantau kembali.</p>
</div>

<?php if (empty($items)): ?>
  <div class="card">
    <p class="muted" style="margin:0;">Anda belum menyimpan informasi apapun. Jelajahi <a href="<?= e(base_url('?page=informasi')) ?>">Katalog Informasi</a> untuk menandai konten penting.</p>
  </div>
<?php else: ?>
  <div class="grid grid-2">
    <?php foreach ($items as $item): ?>
      <div class="card">
        <div class="card-meta">
          <span class="badge badge-upi"><?= e(ucfirst($item['jenis_informasi'])) ?></span>
          <span><?= e($item['nama_kategori']) ?></span>
        </div>
        <h2 class="card-title">
          <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $item['id_informasi'])) ?>"><?= e($item['judul']) ?></a>
        </h2>
        <p class="card-excerpt"><?= e($item['ringkasan'] ?? '') ?></p>
        <div class="flex-between">
          <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $item['id_informasi'])) ?>" class="btn btn-sm btn-primary">Buka Detail</a>
          <form method="POST" action="<?= e(base_url('?page=aksi-bookmark')) ?>" style="margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="id_informasi" value="<?= (int) $item['id_informasi'] ?>">
            <input type="hidden" name="redirect_to" value="?page=bookmark">
            <button type="submit" class="btn btn-sm btn-ghost">Hapus Bookmark</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
