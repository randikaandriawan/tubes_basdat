<?php
declare(strict_types=1);

define('APP_NAME', 'SIPRO-INFO');
define('APP_FULL_NAME', 'Sistem Informasi Pengumuman, Lomba, dan Advokasi Terintegrasi Program Studi');
define('APP_INSTITUTION', 'Program Studi Ilmu Komputer & Pendidikan Ilmu Komputer • UPI');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB

define('ALLOWED_UPLOAD_EXT', ['pdf', 'jpg', 'jpeg', 'png']);
define('ALLOWED_UPLOAD_MIME', [
    'application/pdf',
    'image/jpeg',
    'image/png',
]);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function base_url(string $path = ''): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $base = rtrim($scriptDir, '/');
    if ($path === '') {
        return $base === '' ? '' : $base;
    }
    return $base . '/' . ltrim($path, '/');
}
