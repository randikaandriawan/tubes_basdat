<?php
declare(strict_types=1);

function load_user_context(int $idAkun): ?array
{
    $stmt = db()->prepare(
        'SELECT a.id_akun, a.username, a.email, a.nama_lengkap, a.no_hp, a.status_aktif,
                m.id_mahasiswa, m.nim, m.angkatan, m.id_prodi AS mhs_id_prodi,
                d.id_dosen, d.nidn_nip, d.jabatan_fungsional, d.bidang_keahlian,
                t.id_tendik, t.nip AS tendik_nip, t.unit_kerja,
                ph.id_pengurus, ph.jabatan AS hima_jabatan, dh.nama_divisi, dh.fokus_tugas
         FROM akun_pengguna a
         LEFT JOIN mahasiswa m ON m.id_akun = a.id_akun
         LEFT JOIN dosen d ON d.id_akun = a.id_akun
         LEFT JOIN tendik t ON t.id_akun = a.id_akun
         LEFT JOIN pengurus_hima ph ON ph.id_mahasiswa = m.id_mahasiswa AND ph.status_keaktifan = "aktif"
         LEFT JOIN divisi_hima dh ON dh.id_divisi = ph.id_divisi
         WHERE a.id_akun = :id LIMIT 1'
    );
    $stmt->execute(['id' => $idAkun]);
    $user = $stmt->fetch();
    if (!$user) {
        return null;
    }

    $roleStmt = db()->prepare(
        'SELECT p.kode_peran, p.nama_peran
         FROM akun_peran ap
         JOIN peran p ON p.id_peran = ap.id_peran
         WHERE ap.id_akun = :id AND ap.status_aktif = 1'
    );
    $roleStmt->execute(['id' => $idAkun]);
    $roles = $roleStmt->fetchAll();

    $user['roles'] = array_column($roles, 'kode_peran');
    $user['role_labels'] = array_column($roles, 'nama_peran', 'kode_peran');
    return $user;
}

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    if (empty($_SESSION['user_id'])) {
        $cached = null;
        return null;
    }
    $user = load_user_context((int) $_SESSION['user_id']);
    if (!$user || $user['status_aktif'] !== 'aktif') {
        unset($_SESSION['user_id']);
        $cached = null;
        return null;
    }
    $cached = $user;
    return $cached;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string|array $roles): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $targets = is_array($roles) ? $roles : [$roles];
    foreach ($targets as $r) {
        if (in_array($r, $user['roles'], true)) {
            return true;
        }
    }
    return false;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('?page=login');
    }
    return $user;
}

function require_role(string|array $roles): array
{
    $user = require_login();
    if (!has_role($roles)) {
        set_flash('danger', 'Anda tidak memiliki hak akses untuk fitur tersebut.');
        redirect('?page=dashboard');
    }
    return $user;
}

function attempt_login(string $identity, string $password): array
{
    $stmt = db()->prepare(
        'SELECT id_akun, username, email, password_hash, nama_lengkap, status_aktif
         FROM akun_pengguna
         WHERE username = :u OR email = :e
         LIMIT 1'
    );
    $stmt->execute(['u' => $identity, 'e' => $identity]);
    $account = $stmt->fetch();

    if (!$account || !password_verify($password, $account['password_hash'])) {
        return ['ok' => false, 'error' => 'Nama pengguna/email atau kata sandi tidak sesuai.'];
    }
    if ($account['status_aktif'] !== 'aktif') {
        return ['ok' => false, 'error' => 'Akun Anda saat ini berstatus ' . $account['status_aktif'] . '. Hubungi Tendik prodi.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $account['id_akun'];
    unset($_SESSION['csrf_token']);

    $upd = db()->prepare('UPDATE akun_pengguna SET terakhir_login = NOW() WHERE id_akun = :id');
    $upd->execute(['id' => $account['id_akun']]);

    log_activity((int) $account['id_akun'], 'LOGIN_BERHASIL', 'akun_pengguna', (int) $account['id_akun'], 'Pengguna masuk ke portal SIPRO-INFO.');

    return ['ok' => true];
}

function logout_user(): void
{
    $user = current_user();
    if ($user) {
        log_activity((int) $user['id_akun'], 'LOGOUT', 'akun_pengguna', (int) $user['id_akun'], 'Pengguna keluar dari sistem.');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
