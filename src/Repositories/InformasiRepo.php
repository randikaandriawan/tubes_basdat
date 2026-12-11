<?php
declare(strict_types=1);

function fetch_informasi_list(array $filters = [], bool $publicOnly = true): array
{
    $where = [];
    $params = [];

    if ($publicOnly) {
        $where[] = 'i.status_publikasi = "terbit"';
    } elseif (!empty($filters['status'])) {
        $where[] = 'i.status_publikasi = :status';
        $params['status'] = $filters['status'];
    }

    if (!empty($filters['jenis'])) {
        $where[] = 'i.jenis_informasi = :jenis';
        $params['jenis'] = $filters['jenis'];
    }
    if (!empty($filters['kategori'])) {
        $where[] = 'i.id_kategori = :kategori';
        $params['kategori'] = (int) $filters['kategori'];
    }
    if (!empty($filters['tahun'])) {
        $where[] = 'dl.edisi_tahun = :tahun';
        $params['tahun'] = (int) $filters['tahun'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(i.judul LIKE :q1 OR i.ringkasan LIKE :q2 OR s.nama_instansi LIKE :q3)';
        $kw = '%' . $filters['q'] . '%';
        $params['q1'] = $kw;
        $params['q2'] = $kw;
        $params['q3'] = $kw;
    }
    if (!empty($filters['bookmarked_by'])) {
        $where[] = 'EXISTS (SELECT 1 FROM mahasiswa_bookmark_informasi mb WHERE mb.id_informasi = i.id_informasi AND mb.id_mahasiswa = :bm_mhs)';
        $params['bm_mhs'] = (int) $filters['bookmarked_by'];
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $limitSql = !empty($filters['limit']) ? ('LIMIT ' . (int) $filters['limit']) : '';

    $sql = "SELECT i.*, k.nama_kategori, k.jenis_utama, s.nama_instansi, s.tipe_instansi,
                   p.nama_prodi, a.nama_lengkap AS nama_pembuat,
                   ak_kur.nama_lengkap AS nama_kurator,
                   dl.id_lomba, dl.edisi_tahun, dl.tingkat_lomba, dl.mode_kepesertaan,
                   dl.batas_pendaftaran, dl.tanggal_pelaksanaan, dl.biaya_pendaftaran,
                   dl.lokasi_pelaksanaan, dl.status_lomba, ml.nama_event
            FROM informasi i
            JOIN kategori_konten k ON k.id_kategori = i.id_kategori
            JOIN sumber_instansi s ON s.id_sumber = i.id_sumber
            LEFT JOIN program_studi p ON p.id_prodi = i.id_prodi
            JOIN akun_pengguna a ON a.id_akun = i.id_akun_pembuat
            LEFT JOIN pengurus_hima ph ON ph.id_pengurus = i.id_pengurus_kurator
            LEFT JOIN mahasiswa m_kur ON m_kur.id_mahasiswa = ph.id_mahasiswa
            LEFT JOIN akun_pengguna ak_kur ON ak_kur.id_akun = m_kur.id_akun
            LEFT JOIN detail_lomba dl ON dl.id_informasi = i.id_informasi
            LEFT JOIN master_lomba_tahunan ml ON ml.id_master_lomba = dl.id_master_lomba
            {$whereSql}
            ORDER BY i.is_pinned DESC, COALESCE(i.tanggal_terbit, i.created_at) DESC
            {$limitSql}";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fetch_informasi_detail(int $idInformasi, bool $incrementView = false): ?array
{
    $stmt = db()->prepare(
        'SELECT i.*, k.nama_kategori, k.jenis_utama, s.nama_instansi, s.tipe_instansi, s.website_resmi,
                p.nama_prodi, a.nama_lengkap AS nama_pembuat,
                ak_kur.nama_lengkap AS nama_kurator,
                dl.id_lomba, dl.id_master_lomba, dl.edisi_tahun, dl.tingkat_lomba, dl.mode_kepesertaan,
                dl.min_anggota, dl.max_anggota, dl.batas_pendaftaran, dl.tanggal_pelaksanaan,
                dl.biaya_pendaftaran, dl.tautan_pendaftaran_eksternal, dl.lokasi_pelaksanaan, dl.status_lomba,
                ml.nama_event
         FROM informasi i
         JOIN kategori_konten k ON k.id_kategori = i.id_kategori
         JOIN sumber_instansi s ON s.id_sumber = i.id_sumber
         LEFT JOIN program_studi p ON p.id_prodi = i.id_prodi
         JOIN akun_pengguna a ON a.id_akun = i.id_akun_pembuat
         LEFT JOIN pengurus_hima ph ON ph.id_pengurus = i.id_pengurus_kurator
         LEFT JOIN mahasiswa m_kur ON m_kur.id_mahasiswa = ph.id_mahasiswa
         LEFT JOIN akun_pengguna ak_kur ON ak_kur.id_akun = m_kur.id_akun
         LEFT JOIN detail_lomba dl ON dl.id_informasi = i.id_informasi
         LEFT JOIN master_lomba_tahunan ml ON ml.id_master_lomba = dl.id_master_lomba
         WHERE i.id_informasi = :id LIMIT 1'
    );
    $stmt->execute(['id' => $idInformasi]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    if ($incrementView) {
        $upd = db()->prepare('UPDATE informasi SET jumlah_dilihat = jumlah_dilihat + 1 WHERE id_informasi = :id');
        $upd->execute(['id' => $idInformasi]);
        $row['jumlah_dilihat'] = (int) $row['jumlah_dilihat'] + 1;
    }

    $lampStmt = db()->prepare('SELECT * FROM lampiran_informasi WHERE id_informasi = :id ORDER BY uploaded_at DESC');
    $lampStmt->execute(['id' => $idInformasi]);
    $row['lampiran'] = $lampStmt->fetchAll();

    $row['hadiah'] = [];
    if (!empty($row['id_lomba'])) {
        $hadStmt = db()->prepare('SELECT * FROM hadiah_lomba WHERE id_lomba = :lid ORDER BY nominal_uang DESC');
        $hadStmt->execute(['lid' => $row['id_lomba']]);
        $row['hadiah'] = $hadStmt->fetchAll();
    }

    $komStmt = db()->prepare(
        'SELECT c.*, a.nama_lengkap, a.username
         FROM komentar_informasi c
         JOIN akun_pengguna a ON a.id_akun = c.id_akun
         WHERE c.id_informasi = :id AND c.status_komentar = "tampil"
         ORDER BY c.created_at ASC'
    );
    $komStmt->execute(['id' => $idInformasi]);
    $row['komentar'] = $komStmt->fetchAll();

    return $row;
}

function is_bookmarked_by(int $idMahasiswa, int $idInformasi): bool
{
    $stmt = db()->prepare('SELECT 1 FROM mahasiswa_bookmark_informasi WHERE id_mahasiswa = :m AND id_informasi = :i');
    $stmt->execute(['m' => $idMahasiswa, 'i' => $idInformasi]);
    return (bool) $stmt->fetchColumn();
}

function toggle_bookmark(int $idMahasiswa, int $idInformasi): bool
{
    if (is_bookmarked_by($idMahasiswa, $idInformasi)) {
        $del = db()->prepare('DELETE FROM mahasiswa_bookmark_informasi WHERE id_mahasiswa = :m AND id_informasi = :i');
        $del->execute(['m' => $idMahasiswa, 'i' => $idInformasi]);
        return false;
    }
    $ins = db()->prepare('INSERT INTO mahasiswa_bookmark_informasi (id_mahasiswa, id_informasi) VALUES (:m, :i)');
    $ins->execute(['m' => $idMahasiswa, 'i' => $idInformasi]);
    return true;
}
