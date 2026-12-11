<?php
declare(strict_types=1);

function get_all_prodi(): array
{
    return db()->query('SELECT * FROM program_studi ORDER BY jenjang, nama_prodi')->fetchAll();
}

function get_all_kategori_konten(): array
{
    return db()->query('SELECT * FROM kategori_konten ORDER BY jenis_utama, nama_kategori')->fetchAll();
}

function get_all_sumber_instansi(): array
{
    return db()->query('SELECT * FROM sumber_instansi ORDER BY tipe_instansi, nama_instansi')->fetchAll();
}

function get_all_master_lomba(): array
{
    return db()->query('SELECT * FROM master_lomba_tahunan ORDER BY nama_event')->fetchAll();
}

function get_all_kategori_advokasi(): array
{
    return db()->query('SELECT * FROM kategori_advokasi ORDER BY nama_kategori')->fetchAll();
}

function get_all_dosen(): array
{
    return db()->query(
        'SELECT d.id_dosen, d.id_akun, d.nidn_nip, d.jabatan_fungsional, d.bidang_keahlian, d.kuota_bimbingan_lomba,
                a.nama_lengkap, a.email, p.nama_prodi
         FROM dosen d
         JOIN akun_pengguna a ON a.id_akun = d.id_akun
         JOIN program_studi p ON p.id_prodi = d.id_prodi
         WHERE a.status_aktif = "aktif"
         ORDER BY a.nama_lengkap'
    )->fetchAll();
}

function get_all_mahasiswa_aktif(): array
{
    return db()->query(
        'SELECT m.id_mahasiswa, m.id_akun, m.nim, m.angkatan, a.nama_lengkap, p.nama_prodi
         FROM mahasiswa m
         JOIN akun_pengguna a ON a.id_akun = m.id_akun
         JOIN program_studi p ON p.id_prodi = m.id_prodi
         WHERE a.status_aktif = "aktif" AND m.status_akademik = "aktif"
         ORDER BY a.nama_lengkap'
    )->fetchAll();
}

function get_eskalasi_targets(): array
{
    return db()->query(
        'SELECT DISTINCT a.id_akun, a.nama_lengkap, a.email,
                GROUP_CONCAT(p.nama_peran SEPARATOR ", ") AS daftar_peran
         FROM akun_pengguna a
         JOIN akun_peran ap ON ap.id_akun = a.id_akun AND ap.status_aktif = 1
         JOIN peran p ON p.id_peran = ap.id_peran
         WHERE p.kode_peran IN ("dosen", "tendik") AND a.status_aktif = "aktif"
         GROUP BY a.id_akun, a.nama_lengkap, a.email
         ORDER BY a.nama_lengkap'
    )->fetchAll();
}

function get_unread_notif_count(int $idAkun): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifikasi WHERE id_akun_penerima = :id AND is_dibaca = 0');
    $stmt->execute(['id' => $idAkun]);
    return (int) $stmt->fetchColumn();
}

function get_user_notifications(int $idAkun, int $limit = 40): array
{
    $stmt = db()->prepare(
        'SELECT * FROM notifikasi WHERE id_akun_penerima = :id ORDER BY created_at DESC LIMIT :lim'
    );
    $stmt->bindValue(':id', $idAkun, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function mark_notifications_read(int $idAkun, ?int $idNotif = null): void
{
    if ($idNotif !== null) {
        $stmt = db()->prepare('UPDATE notifikasi SET is_dibaca = 1 WHERE id_notifikasi = :nid AND id_akun_penerima = :aid');
        $stmt->execute(['nid' => $idNotif, 'aid' => $idAkun]);
        return;
    }
    $stmt = db()->prepare('UPDATE notifikasi SET is_dibaca = 1 WHERE id_akun_penerima = :aid');
    $stmt->execute(['aid' => $idAkun]);
}

function get_recent_activity_logs(int $limit = 60, ?int $idAkun = null): array
{
    $sql = 'SELECT l.*, a.nama_lengkap, a.username
            FROM log_aktivitas l
            LEFT JOIN akun_pengguna a ON a.id_akun = l.id_akun';
    $params = [];
    if ($idAkun !== null) {
        $sql .= ' WHERE l.id_akun = :aid';
        $params['aid'] = $idAkun;
    }
    $sql .= ' ORDER BY l.created_at DESC LIMIT ' . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
