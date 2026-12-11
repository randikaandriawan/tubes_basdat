<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/Helpers/functions.php';
require_once __DIR__ . '/src/Helpers/auth.php';
require_once __DIR__ . '/src/Repositories/MasterRepo.php';
require_once __DIR__ . '/src/Repositories/InformasiRepo.php';
require_once __DIR__ . '/src/Repositories/LombaRepo.php';
require_once __DIR__ . '/src/Repositories/ModerasiRepo.php';
require_once __DIR__ . '/src/Repositories/AdvokasiRepo.php';
require_once __DIR__ . '/src/Repositories/LaporanRepo.php';
require_once __DIR__ . '/src/Controllers/actions.php';

$page = $_GET['page'] ?? 'home';

if ($page === 'logout') {
    logout_user();
    set_flash('info', 'Anda telah keluar dari portal SIPRO-INFO.');
    redirect('?page=home');
}

// Tangani seluruh POST mutation terlebih dahulu
handle_post_action($page);

// Peta halaman dan konfigurasi shell
$dashboardPages = [
    'dashboard' => ['file' => 'views/dashboard/index.php', 'title' => 'Dashboard • SIPRO-INFO'],
    'kelola-informasi' => ['file' => 'views/dashboard/kelola_informasi.php', 'title' => 'Kelola Pengumuman & Lomba • SIPRO-INFO'],
    'kelola-hasil' => ['file' => 'views/dashboard/kelola_hasil.php', 'title' => 'Input Hasil Lomba • SIPRO-INFO'],
    'tim-lomba' => ['file' => 'views/dashboard/tim_lomba.php', 'title' => 'Tim & Bimbingan Lomba • SIPRO-INFO'],
    'bookmark' => ['file' => 'views/dashboard/bookmark.php', 'title' => 'Informasi Tersimpan • SIPRO-INFO'],
    'moderasi' => ['file' => 'views/dashboard/moderasi.php', 'title' => 'Moderasi & Revisi • SIPRO-INFO'],
    'advokasi' => ['file' => 'views/dashboard/advokasi.php', 'title' => 'Layanan Advokasi • SIPRO-INFO'],
    'laporan' => ['file' => 'views/dashboard/laporan.php', 'title' => 'Laporan Agregat • SIPRO-INFO'],
    'master' => ['file' => 'views/dashboard/master.php', 'title' => 'Data Master • SIPRO-INFO'],
    'notifikasi' => ['file' => 'views/dashboard/notifikasi.php', 'title' => 'Notifikasi & Log • SIPRO-INFO'],
];

$publicPages = [
    'home' => ['file' => 'views/public/home.php', 'title' => 'Beranda • SIPRO-INFO UPI'],
    'informasi' => ['file' => 'views/public/informasi_list.php', 'title' => 'Katalog Informasi & Lomba • SIPRO-INFO'],
    'detail-informasi' => ['file' => 'views/public/informasi_detail.php', 'title' => 'Detail Informasi • SIPRO-INFO'],
    'hasil-lomba' => ['file' => 'views/public/hasil_lomba.php', 'title' => 'Papan Juara Lomba • SIPRO-INFO'],
    'advokasi-publik' => ['file' => 'views/public/advokasi_publik.php', 'title' => 'Advokasi Publik • SIPRO-INFO'],
    'advokasi-detail' => ['file' => 'views/public/advokasi_detail.php', 'title' => 'Detail Tiket Advokasi • SIPRO-INFO'],
    'login' => ['file' => 'views/public/login.php', 'title' => 'Masuk Portal • SIPRO-INFO'],
];

$useDashboardShell = isset($dashboardPages[$page]);
$route = $dashboardPages[$page] ?? $publicPages[$page] ?? $publicPages['home'];
$pageTitle = $route['title'];

require __DIR__ . '/views/layouts/header.php';
if ($useDashboardShell) {
    require __DIR__ . '/views/layouts/sidebar.php';
}
require __DIR__ . '/' . $route['file'];
require __DIR__ . '/views/layouts/footer.php';
