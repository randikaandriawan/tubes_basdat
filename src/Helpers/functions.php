<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_valid_csrf(string $fallbackUrl = '?page=home'): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
        set_flash('danger', 'Permintaan tidak valid atau sesi keamanan telah kedaluwarsa. Silakan ulangi kembali.');
        redirect($fallbackUrl);
    }
}

function format_tanggal(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return e($datetime);
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $d = (int) date('j', $ts);
    $m = $bulan[(int) date('n', $ts)] ?? date('M', $ts);
    $y = date('Y', $ts);
    $hasil = "{$d} {$m} {$y}";
    if ($withTime) {
        $hasil .= ' • ' . date('H:i', $ts) . ' WIB';
    }
    return $hasil;
}

function format_rupiah(float|int|string|null $angka): string
{
    if ($angka === null || $angka === '') {
        return 'Rp 0';
    }
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? 'konten';
    $text = trim($text, '-');
    return ($text !== '' ? substr($text, 0, 180) : 'konten') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'terbit', 'disetujui', 'diterima', 'selesai', 'terverifikasi', 'lolos_seleksi', 'terdaftar', 'aktif' => 'badge-success',
        'revisi', 'menunggu_kurasi', 'sedang_direvisi', 'menunggu_hima', 'diajukan', 'verifikasi_hima', 'diproses', 'dieskalasikan', 'diundang', 'ditinjau', 'menunggu_validasi', 'penting', 'sedang', 'tinggi' => 'badge-warning',
        'takedown', 'takedown_diterapkan', 'ditolak', 'gugur', 'dibatalkan', 'darurat', 'mendesak' => 'badge-danger',
        default => 'badge-info',
    };
}

function label_status(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

/**
 * Validasi ketat unggahan PDF, JPG, PNG (ekstensi + MIME finfo + ukuran).
 * Mengembalikan ['ok' => bool, 'error' => string, 'data' => array]
 */
function handle_secure_upload(array $file, string $subFolder): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Tidak ada berkas yang dipilih.', 'empty' => true];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah berkas (kode error: ' . (int) $file['error'] . ').'];
    }

    if (($file['size'] ?? 0) <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran berkas wajib antara 1 byte hingga maksimal 5 MB.'];
    }

    $originalName = basename((string) ($file['name'] ?? 'berkas'));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_UPLOAD_EXT, true)) {
        return ['ok' => false, 'error' => 'Format berkas tidak diizinkan. Hanya PDF, JPG, JPEG, dan PNG yang diperbolehkan.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_UPLOAD_MIME, true)) {
        return ['ok' => false, 'error' => 'Tipe konten berkas (MIME) tidak valid atau tidak sesuai dengan format PDF/JPG/PNG.'];
    }

    $safeFolder = preg_replace('/[^a-z0-9_-]/i', '', $subFolder) ?: 'umum';
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $safeFolder;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Direktori penyimpanan berkas tidak dapat dibuat.'];
    }

    $newName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $newName;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan berkas ke server.'];
    }

    return [
        'ok' => true,
        'data' => [
            'nama_file_asli' => $originalName,
            'path_file' => 'uploads/' . $safeFolder . '/' . $newName,
            'tipe_mime' => $mime,
            'ukuran_byte' => (int) $file['size'],
        ],
    ];
}

function create_notification(int $idAkunPenerima, string $tipe, string $judul, string $pesan, ?string $tautan = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO notifikasi (id_akun_penerima, tipe_notifikasi, judul_notifikasi, pesan, tautan_tujuan)
         VALUES (:penerima, :tipe, :judul, :pesan, :tautan)'
    );
    $stmt->execute([
        'penerima' => $idAkunPenerima,
        'tipe' => $tipe,
        'judul' => $judul,
        'pesan' => $pesan,
        'tautan' => $tautan,
    ]);
}

function notify_role_accounts(string $kodePeran, string $tipe, string $judul, string $pesan, ?string $tautan = null, ?int $excludeAkun = null): void
{
    $sql = 'SELECT DISTINCT ap.id_akun
            FROM akun_peran ap
            JOIN peran p ON p.id_peran = ap.id_peran
            JOIN akun_pengguna a ON a.id_akun = ap.id_akun
            WHERE p.kode_peran = :kode AND ap.status_aktif = 1 AND a.status_aktif = "aktif"';
    $stmt = db()->prepare($sql);
    $stmt->execute(['kode' => $kodePeran]);
    foreach ($stmt->fetchAll() as $row) {
        $idAkun = (int) $row['id_akun'];
        if ($excludeAkun !== null && $idAkun === $excludeAkun) {
            continue;
        }
        create_notification($idAkun, $tipe, $judul, $pesan, $tautan);
    }
}

function log_activity(?int $idAkun, string $aksi, string $entitas, ?int $idEntitas, string $deskripsi): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = db()->prepare(
        'INSERT INTO log_aktivitas (id_akun, aksi, entitas_terkait, id_entitas, deskripsi_aktivitas, ip_address)
         VALUES (:akun, :aksi, :entitas, :id_entitas, :deskripsi, :ip)'
    );
    $stmt->execute([
        'akun' => $idAkun,
        'aksi' => $aksi,
        'entitas' => $entitas,
        'id_entitas' => $idEntitas,
        'deskripsi' => $deskripsi,
        'ip' => $ip,
    ]);
}
