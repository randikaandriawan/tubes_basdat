<?php
declare(strict_types=1);

function fetch_active_competitions(): array
{
    return db()->query(
        'SELECT dl.*, i.judul, i.status_publikasi, ml.nama_event
         FROM detail_lomba dl
         JOIN informasi i ON i.id_informasi = dl.id_informasi
         LEFT JOIN master_lomba_tahunan ml ON ml.id_master_lomba = dl.id_master_lomba
         WHERE i.status_publikasi IN ("terbit","revisi")
         ORDER BY dl.edisi_tahun DESC, dl.batas_pendaftaran ASC'
    )->fetchAll();
}

function fetch_hasil_lomba(?int $tahun = null, ?int $limit = null): array
{
    $where = ['h.status_verifikasi = "terverifikasi"'];
    $params = [];
    if ($tahun !== null && $tahun > 0) {
        $where[] = 'dl.edisi_tahun = :tahun';
        $params['tahun'] = $tahun;
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);
    $limitSql = $limit ? ('LIMIT ' . (int) $limit) : '';

    $sql = "SELECT h.*, dl.edisi_tahun, dl.tingkat_lomba, i.id_informasi, i.judul AS judul_lomba,
                   t.nama_tim, t.judul_karya,
                   am.nama_lengkap AS nama_mahasiswa, m.nim,
                   ap.nama_lengkap AS nama_penginput
            FROM hasil_pengumuman_lomba h
            JOIN detail_lomba dl ON dl.id_lomba = h.id_lomba
            JOIN informasi i ON i.id_informasi = dl.id_informasi
            LEFT JOIN tim_lomba t ON t.id_tim = h.id_tim
            LEFT JOIN mahasiswa m ON m.id_mahasiswa = h.id_mahasiswa
            LEFT JOIN akun_pengguna am ON am.id_akun = m.id_akun
            JOIN akun_pengguna ap ON ap.id_akun = h.id_akun_penginput
            {$whereSql}
            ORDER BY h.tanggal_diumumkan DESC
            {$limitSql}";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fetch_mahasiswa_teams_and_registrations(int $idMahasiswa): array
{
    $timStmt = db()->prepare(
        'SELECT t.*, dl.edisi_tahun, dl.tingkat_lomba, dl.batas_pendaftaran, i.judul AS judul_lomba, i.id_informasi,
                at_self.peran_dalam_tim, at_self.status_undangan,
                ak_ketua.nama_lengkap AS nama_ketua,
                dbl.status_bimbingan, dbl.catatan_bimbingan, ak_dos.nama_lengkap AS nama_dosen_pembimbing
         FROM anggota_tim_lomba at_self
         JOIN tim_lomba t ON t.id_tim = at_self.id_tim
         JOIN detail_lomba dl ON dl.id_lomba = t.id_lomba
         JOIN informasi i ON i.id_informasi = dl.id_informasi
         JOIN mahasiswa mk ON mk.id_mahasiswa = t.id_ketua_mahasiswa
         JOIN akun_pengguna ak_ketua ON ak_ketua.id_akun = mk.id_akun
         LEFT JOIN dosen_bimbing_lomba dbl ON dbl.id_tim = t.id_tim AND dbl.id_lomba = t.id_lomba
         LEFT JOIN dosen d ON d.id_dosen = dbl.id_dosen
         LEFT JOIN akun_pengguna ak_dos ON ak_dos.id_akun = d.id_akun
         WHERE at_self.id_mahasiswa = :mhs
         ORDER BY t.created_at DESC'
    );
    $timStmt->execute(['mhs' => $idMahasiswa]);
    $teams = $timStmt->fetchAll();

    foreach ($teams as &$team) {
        $mStmt = db()->prepare(
            'SELECT a.id_anggota_tim, a.peran_dalam_tim, a.status_undangan, m.nim, ak.nama_lengkap
             FROM anggota_tim_lomba a
             JOIN mahasiswa m ON m.id_mahasiswa = a.id_mahasiswa
             JOIN akun_pengguna ak ON ak.id_akun = m.id_akun
             WHERE a.id_tim = :tid'
        );
        $mStmt->execute(['tid' => $team['id_tim']]);
        $team['anggota'] = $mStmt->fetchAll();
    }

    $regStmt = db()->prepare(
        'SELECT mdl.*, dl.edisi_tahun, dl.tingkat_lomba, dl.tanggal_pelaksanaan, i.judul AS judul_lomba, i.id_informasi,
                t.nama_tim, dbl.status_bimbingan, ak_dos.nama_lengkap AS nama_dosen_pembimbing
         FROM mahasiswa_daftar_lomba mdl
         JOIN detail_lomba dl ON dl.id_lomba = mdl.id_lomba
         JOIN informasi i ON i.id_informasi = dl.id_informasi
         LEFT JOIN tim_lomba t ON t.id_tim = mdl.id_tim
         LEFT JOIN dosen_bimbing_lomba dbl ON dbl.id_lomba = mdl.id_lomba AND dbl.id_mahasiswa_pemohon = mdl.id_mahasiswa
         LEFT JOIN dosen d ON d.id_dosen = dbl.id_dosen
         LEFT JOIN akun_pengguna ak_dos ON ak_dos.id_akun = d.id_akun
         WHERE mdl.id_mahasiswa = :mhs
         ORDER BY mdl.tanggal_daftar DESC'
    );
    $regStmt->execute(['mhs' => $idMahasiswa]);
    $registrations = $regStmt->fetchAll();

    return ['teams' => $teams, 'registrations' => $registrations];
}

function fetch_dosen_bimbingan_requests(?int $idDosen = null): array
{
    $where = $idDosen !== null ? 'WHERE dbl.id_dosen = :id_dosen' : '';
    $sql = "SELECT dbl.*, dl.edisi_tahun, dl.tingkat_lomba, i.judul AS judul_lomba, i.id_informasi,
                   t.nama_tim, t.judul_karya,
                   m.nim, ak_mhs.nama_lengkap AS nama_pemohon,
                   ak_dos.nama_lengkap AS nama_dosen, d.nidn_nip
            FROM dosen_bimbing_lomba dbl
            JOIN detail_lomba dl ON dl.id_lomba = dbl.id_lomba
            JOIN informasi i ON i.id_informasi = dl.id_informasi
            JOIN dosen d ON d.id_dosen = dbl.id_dosen
            JOIN akun_pengguna ak_dos ON ak_dos.id_akun = d.id_akun
            JOIN mahasiswa m ON m.id_mahasiswa = dbl.id_mahasiswa_pemohon
            JOIN akun_pengguna ak_mhs ON ak_mhs.id_akun = m.id_akun
            LEFT JOIN tim_lomba t ON t.id_tim = dbl.id_tim
            {$where}
            ORDER BY FIELD(dbl.status_bimbingan, 'diajukan','disetujui','selesai','ditolak'), dbl.tanggal_pengajuan DESC";
    $stmt = db()->prepare($sql);
    if ($idDosen !== null) {
        $stmt->bindValue(':id_dosen', $idDosen, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

function fetch_all_teams_summary(): array
{
    return db()->query(
        'SELECT t.id_tim, t.id_lomba, t.nama_tim, t.judul_karya, t.status_tim,
                i.judul AS judul_lomba, dl.edisi_tahun,
                ak.nama_lengkap AS nama_ketua
         FROM tim_lomba t
         JOIN detail_lomba dl ON dl.id_lomba = t.id_lomba
         JOIN informasi i ON i.id_informasi = dl.id_informasi
         JOIN mahasiswa m ON m.id_mahasiswa = t.id_ketua_mahasiswa
         JOIN akun_pengguna ak ON ak.id_akun = m.id_akun
         ORDER BY t.created_at DESC'
    )->fetchAll();
}
