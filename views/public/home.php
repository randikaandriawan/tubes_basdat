<?php
declare(strict_types=1);

$kpis = fetch_dashboard_kpis();
$announcements = fetch_informasi_list(['jenis' => 'pengumuman', 'limit' => 4], true);
$competitions = fetch_informasi_list(['jenis' => 'lomba', 'limit' => 4], true);
$winners = fetch_hasil_lomba(null, 4);
$advokasi = fetch_tiket_advokasi_list(['limit' => 4], true);
$categories = get_all_kategori_konten();
?>

<section class="hero-upi">
  <div class="container hero-grid">
    <div>
      <div class="hero-pill">Universitas Pendidikan Indonesia • FPMIPA</div>
      <h1>Portal Terintegrasi Pengumuman, Kompetisi &amp; Advokasi Program Studi</h1>
      <p>
        Pusat layanan informasi akademik, penjaringan dan bimbingan lomba mahasiswa bersama dosen pembimbing,
        papan prestasi, serta layanan aspirasi advokasi yang transparan dan terukur.
      </p>
      <form class="hero-search" method="GET" action="<?= e(base_url('index.php')) ?>">
        <input type="hidden" name="page" value="informasi">
        <input type="text" name="q" placeholder="Cari pengumuman, lomba, beasiswa, atau instansi..." value="<?= e($_GET['q'] ?? '') ?>">
        <select name="jenis">
          <option value="">Semua Jenis</option>
          <option value="pengumuman">Pengumuman</option>
          <option value="lomba">Informasi Lomba</option>
        </select>
        <button type="submit" class="btn btn-primary">Cari Sekarang</button>
      </form>
    </div>

    <div class="hero-stats-card">
      <div class="hero-stat-item">
        <div class="hero-stat-num"><?= $kpis['total_informasi_terbit'] ?></div>
        <div class="hero-stat-label">Informasi Resmi Terbit</div>
      </div>
      <div class="hero-stat-item">
        <div class="hero-stat-num"><?= $kpis['total_lomba_aktif'] ?></div>
        <div class="hero-stat-label">Kompetisi Aktif Dibuka</div>
      </div>
      <div class="hero-stat-item">
        <div class="hero-stat-num"><?= $kpis['total_prestasi'] ?></div>
        <div class="hero-stat-label">Prestasi Juara Tercatat</div>
      </div>
      <div class="hero-stat-item">
        <div class="hero-stat-num"><?= $kpis['total_tiket_terbuka'] ?></div>
        <div class="hero-stat-label">Tiket Advokasi Aktif</div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title">Pengumuman Resmi Terbaru</h2>
        <p class="section-subtitle">Kabar akademik, beasiswa, dan administrasi dari Prodi, Fakultas, dan HIMA.</p>
      </div>
      <a href="<?= e(base_url('?page=informasi&jenis=pengumuman')) ?>" class="btn btn-sm btn-outline">Lihat Semua Pengumuman</a>
    </div>

    <div class="grid grid-2">
      <?php foreach ($announcements as $item): ?>
        <article class="card <?= $item['is_pinned'] ? 'card-highlight' : '' ?>">
          <div class="card-meta">
            <?php if ($item['is_pinned']): ?><span class="badge badge-upi">Disematkan</span><?php endif; ?>
            <span class="badge <?= status_badge_class($item['prioritas']) ?>"><?= e(label_status($item['prioritas'])) ?></span>
            <span><?= e($item['nama_kategori']) ?></span>
            <span>• <?= e(format_tanggal($item['tanggal_terbit'])) ?></span>
          </div>
          <h3 class="card-title">
            <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $item['id_informasi'])) ?>"><?= e($item['judul']) ?></a>
          </h3>
          <p class="card-excerpt"><?= e($item['ringkasan'] ?: mb_substr(strip_tags($item['isi_konten']), 0, 140) . '...') ?></p>
          <div class="flex-between">
            <span class="muted" style="font-size:0.8rem;">Sumber: <?= e($item['nama_instansi']) ?></span>
            <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $item['id_informasi'])) ?>" class="btn btn-sm btn-ghost">Baca Selengkapnya</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" style="background:#FFFFFF; border-top:1px solid var(--border-color); border-bottom:1px solid var(--border-color);">
  <div class="container">
    <div class="section-header">
      <div>
        <h2 class="section-title">Kompetisi &amp; Lomba Mahasiswa Aktif</h2>
        <p class="section-subtitle">Bentuk tim lomba, ajukan bimbingan dosen, dan pantau batas waktu pendaftaran.</p>
      </div>
      <a href="<?= e(base_url('?page=informasi&jenis=lomba')) ?>" class="btn btn-sm btn-outline">Jelajahi Semua Lomba</a>
    </div>

    <div class="grid grid-2">
      <?php foreach ($competitions as $lomba): ?>
        <article class="card card-highlight">
          <div class="card-meta">
            <span class="badge badge-gold"><?= e(strtoupper($lomba['tingkat_lomba'] ?? 'nasional')) ?></span>
            <span class="badge badge-upi">Edisi <?= e((string) ($lomba['edisi_tahun'] ?? date('Y'))) ?></span>
            <span class="badge <?= status_badge_class($lomba['status_lomba'] ?? 'dibuka') ?>"><?= e(label_status($lomba['status_lomba'] ?? 'dibuka')) ?></span>
          </div>
          <h3 class="card-title">
            <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $lomba['id_informasi'])) ?>"><?= e($lomba['judul']) ?></a>
          </h3>
          <p class="card-excerpt"><?= e($lomba['ringkasan'] ?? '') ?></p>
          <div class="flex-between" style="font-size:0.82rem;">
            <div>
              <strong>Batas Daftar:</strong> <?= e(format_tanggal($lomba['batas_pendaftaran'])) ?><br>
              <span class="muted">Kepesertaan: <?= e(ucfirst($lomba['mode_kepesertaan'] ?? 'tim')) ?> • <?= $lomba['biaya_pendaftaran'] > 0 ? e(format_rupiah($lomba['biaya_pendaftaran'])) : 'Gratis' ?></span>
            </div>
            <a href="<?= e(base_url('?page=detail-informasi&id=' . (int) $lomba['id_informasi'])) ?>" class="btn btn-sm btn-primary">Detail &amp; Daftar</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container grid grid-2">
    <div>
      <div class="section-header">
        <div>
          <h2 class="section-title">Papan Prestasi &amp; Hasil Lomba</h2>
          <p class="section-subtitle">Rekam jejak juara mahasiswa yang telah terverifikasi.</p>
        </div>
        <a href="<?= e(base_url('?page=hasil-lomba')) ?>" class="btn btn-sm btn-ghost">Semua Prestasi</a>
      </div>
      <div class="grid">
        <?php if (empty($winners)): ?>
          <div class="card muted">Belum ada hasil kejuaraan yang dipublikasikan.</div>
        <?php endif; ?>
        <?php foreach ($winners as $w): ?>
          <div class="card card-soft-upi">
            <div class="card-meta">
              <span class="badge badge-gold"><?= e($w['peringkat_juara']) ?></span>
              <span class="badge badge-upi"><?= e((string) $w['edisi_tahun']) ?></span>
            </div>
            <div style="font-weight:700; font-size:0.98rem;"><?= e($w['nama_tim'] ? $w['nama_tim'] . ' — ' . ($w['judul_karya'] ?: '') : ($w['nama_mahasiswa'] ?? '-')) ?></div>
            <div class="muted" style="font-size:0.84rem; margin-top:0.25rem;"><?= e($w['judul_lomba']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div>
      <div class="section-header">
        <div>
          <h2 class="section-title">Aspirasi Advokasi Publik</h2>
          <p class="section-subtitle">Suara mahasiswa yang sedang dikawal oleh HIMA, Dosen, &amp; Tendik.</p>
        </div>
        <a href="<?= e(base_url('?page=advokasi-publik')) ?>" class="btn btn-sm btn-ghost">Portal Advokasi</a>
      </div>
      <div class="grid">
        <?php foreach ($advokasi as $t): ?>
          <div class="card">
            <div class="card-meta">
              <span class="badge badge-upi"><?= e($t['kode_tiket']) ?></span>
              <span class="badge <?= status_badge_class($t['tingkat_urgensi']) ?>">Urgensi <?= e(label_status($t['tingkat_urgensi'])) ?></span>
              <span class="badge <?= status_badge_class($t['status_tiket']) ?>"><?= e(label_status($t['status_tiket'])) ?></span>
            </div>
            <div style="font-weight:700; font-size:0.96rem;"><?= e($t['judul_aspirasi']) ?></div>
            <div class="flex-between mt-1" style="font-size:0.82rem;">
              <span class="muted">Kategori: <?= e($t['nama_kategori']) ?></span>
              <span><strong><?= (int) $t['total_upvote'] ?></strong> Dukungan • <strong><?= (int) $t['total_tanggapan'] ?></strong> Tanggapan</span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
