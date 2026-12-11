<?php
declare(strict_types=1);

$filters = [
    'jenis' => $_GET['jenis'] ?? '',
    'kategori' => $_GET['kategori'] ?? '',
    'tahun' => $_GET['tahun'] ?? '',
    'q' => trim($_GET['q'] ?? ''),
];
$items = fetch_informasi_list($filters, true);
$categories = get_all_kategori_konten();
?>
<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h1 class="section-title">Katalog Pengumuman &amp; Informasi Lomba</h1>
        <p class="section-subtitle">Gunakan filter kategori, jenis informasi, atau kata kunci pencarian.</p>
      </div>
    </div>

    <form class="card mb-2" method="GET" action="<?= e(base_url('index.php')) ?>">
      <input type="hidden" name="page" value="informasi">
      <div class="form-grid form-grid-2">
        <div class="form-group">
          <label for="q">Kata Kunci</label>
          <input id="q" type="text" name="q" class="form-control" placeholder="Judul, ringkasan, atau sumber instansi..." value="<?= e($filters['q']) ?>">
        </div>
        <div class="form-group">
          <label for="jenis">Jenis Informasi</label>
          <select id="jenis" name="jenis" class="form-control">
            <option value="">Semua Jenis</option>
            <option value="pengumuman" <?= $filters['jenis'] === 'pengumuman' ? 'selected' : '' ?>>Pengumuman</option>
            <option value="lomba" <?= $filters['jenis'] === 'lomba' ? 'selected' : '' ?>>Perlombaan</option>
          </select>
        </div>
        <div class="form-group">
          <label for="kategori">Kategori Konten</label>
          <select id="kategori" name="kategori" class="form-control">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $kat): ?>
              <option value="<?= (int) $kat['id_kategori'] ?>" <?= (string) $filters['kategori'] === (string) $kat['id_kategori'] ? 'selected' : '' ?>>
                <?= e($kat['nama_kategori']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="tahun">Edisi Tahun Lomba</label>
          <input id="tahun" type="number" name="tahun" class="form-control" placeholder="Contoh: 2026" value="<?= e((string) $filters['tahun']) ?>">
        </div>
      </div>
      <div class="flex-gap mt-2">
        <button type="submit" class="btn btn-primary">Terapkan Filter</button>
        <a href="<?= e(base_url('?page=informasi')) ?>" class="btn btn-ghost">Reset</a>
      </div>
    </form>

    <?php if (empty($items)): ?>
      <div class="card">
        <p class="muted" style="margin:0;">Tidak ditemukan pengumuman atau lomba yang sesuai dengan kriteria filter Anda.</p>
      </div>
    <?php else: ?>
      <div class="grid grid-2">
        <?php foreach ($items as $item): ?>
          <article class="card <?= $item['is_pinned'] ? 'card-highlight' : '' ?>">
            <div class="card-meta">
              <span class="badge badge-upi"><?= e(ucfirst($item['jenis_informasi'])) ?></span>
              <span class="badge <?= status_badge_class($item['prioritas']) ?>"><?= e(label_status($item['prioritas'])) ?></span>
              <span><?= e($item['nama_kategori']) ?></span>
              <?php if (!empty($item['edisi_tahun'])): ?>
                <span class="badge badge-gold">Edisi <?= e((string) $item['edisi_tahun']) ?></span>
              <?php endif; ?>
            </div>
            <h2 class="card-title">
              <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $item['id_informasi'])) ?>"><?= e($item['judul']) ?></a>
            </h2>
            <p class="card-excerpt"><?= e($item['ringkasan'] ?: mb_substr(strip_tags($item['isi_konten']), 0, 150) . '...') ?></p>
            <div class="flex-between" style="font-size:0.82rem;">
              <span class="muted"><?= e($item['nama_instansi']) ?> • <?= e(format_tanggal($item['tanggal_terbit'])) ?> • <?= (int) $item['jumlah_dilihat'] ?>x dilihat</span>
              <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $item['id_informasi'])) ?>" class="btn btn-sm btn-primary">Lihat Detail</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
