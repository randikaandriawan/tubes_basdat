<?php
declare(strict_types=1);

function fetch_evaluasi_takedown_list(): array
{
    return db()->query(
        'SELECT et.*, i.judul, i.status_publikasi, i.id_akun_pembuat,
                ak_dos.nama_lengkap AS nama_dosen, d.nidn_nip,
                ak_pem.nama_lengkap AS nama_pembuat
         FROM evaluasi_takedown et
         JOIN informasi i ON i.id_informasi = et.id_informasi
         JOIN dosen d ON d.id_dosen = et.id_dosen_evaluator
         JOIN akun_pengguna ak_dos ON ak_dos.id_akun = d.id_akun
         JOIN akun_pengguna ak_pem ON ak_pem.id_akun = i.id_akun_pembuat
         ORDER BY FIELD(et.status_tindak_lanjut, "menunggu_hima","sedang_direvisi","selesai","takedown_diterapkan"), et.created_at DESC'
    )->fetchAll();
}

function fetch_riwayat_revisi_list(?int $idInformasi = null): array
{
    $where = $idInformasi !== null ? 'WHERE r.id_informasi = :id' : '';
    $sql = "SELECT r.*, i.judul AS judul_saat_ini, ak.nama_lengkap AS nama_perevisi
            FROM riwayat_revisi_konten r
            JOIN informasi i ON i.id_informasi = r.id_informasi
            JOIN akun_pengguna ak ON ak.id_akun = r.id_akun_perevisi
            {$where}
            ORDER BY r.created_at DESC";
    $stmt = db()->prepare($sql);
    if ($idInformasi !== null) {
        $stmt->bindValue(':id', $idInformasi, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

function fetch_laporan_konten_list(): array
{
    return db()->query(
        'SELECT lk.*, i.judul, i.status_publikasi, ak.nama_lengkap AS nama_pelapor
         FROM laporan_konten lk
         JOIN informasi i ON i.id_informasi = lk.id_informasi
         JOIN akun_pengguna ak ON ak.id_akun = lk.id_akun_pelapor
         ORDER BY FIELD(lk.status_laporan, "baru","ditinjau","ditindaklanjuti","ditolak"), lk.created_at DESC'
    )->fetchAll();
}
