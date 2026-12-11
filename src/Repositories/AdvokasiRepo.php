<?php
declare(strict_types=1);

function fetch_tiket_advokasi_list(array $filters = [], bool $publicOnly = false): array
{
    $where = [];
    $params = [];

    if ($publicOnly) {
        $where[] = 't.is_publik = 1';
    }
    if (!empty($filters['id_mahasiswa'])) {
        $where[] = 't.id_mahasiswa_pelapor = :mhs';
        $params['mhs'] = (int) $filters['id_mahasiswa'];
    }
    if (!empty($filters['kategori'])) {
        $where[] = 't.id_kategori_advokasi = :kat';
        $params['kat'] = (int) $filters['kategori'];
    }
    if (!empty($filters['status'])) {
        $where[] = 't.status_tiket = :status';
        $params['status'] = $filters['status'];
    }
    if (!empty($filters['urgensi'])) {
        $where[] = 't.tingkat_urgensi = :urgensi';
        $params['urgensi'] = $filters['urgensi'];
    }
    if (!empty($filters['escalated_to_akun'])) {
        $where[] = 'EXISTS (SELECT 1 FROM eskalasi_advokasi ea WHERE ea.id_tiket = t.id_tiket AND ea.id_akun_tujuan = :esc_akun)';
        $params['esc_akun'] = (int) $filters['escalated_to_akun'];
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $limitSql = !empty($filters['limit']) ? ('LIMIT ' . (int) $filters['limit']) : '';

    $sql = "SELECT t.*, ka.nama_kategori, ka.target_unit_eskalasi,
                   m.nim, ak.nama_lengkap AS nama_pelapor,
                   (SELECT COUNT(*) FROM mahasiswa_upvote_advokasi mu WHERE mu.id_tiket = t.id_tiket) AS total_upvote,
                   (SELECT COUNT(*) FROM tanggapan_advokasi ta WHERE ta.id_tiket = t.id_tiket) AS total_tanggapan
            FROM tiket_advokasi t
            JOIN kategori_advokasi ka ON ka.id_kategori_advokasi = t.id_kategori_advokasi
            JOIN mahasiswa m ON m.id_mahasiswa = t.id_mahasiswa_pelapor
            JOIN akun_pengguna ak ON ak.id_akun = m.id_akun
            {$whereSql}
            ORDER BY FIELD(t.tingkat_urgensi, 'darurat','tinggi','sedang','rendah'), total_upvote DESC, t.created_at DESC
            {$limitSql}";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fetch_tiket_advokasi_detail(int $idTiket, ?int $viewerMahasiswaId = null): ?array
{
    $stmt = db()->prepare(
        'SELECT t.*, ka.nama_kategori, ka.target_unit_eskalasi,
                m.nim, ak.nama_lengkap AS nama_pelapor, ak.id_akun AS id_akun_pelapor,
                (SELECT COUNT(*) FROM mahasiswa_upvote_advokasi mu WHERE mu.id_tiket = t.id_tiket) AS total_upvote
         FROM tiket_advokasi t
         JOIN kategori_advokasi ka ON ka.id_kategori_advokasi = t.id_kategori_advokasi
         JOIN mahasiswa m ON m.id_mahasiswa = t.id_mahasiswa_pelapor
         JOIN akun_pengguna ak ON ak.id_akun = m.id_akun
         WHERE t.id_tiket = :id LIMIT 1'
    );
    $stmt->execute(['id' => $idTiket]);
    $tiket = $stmt->fetch();
    if (!$tiket) {
        return null;
    }

    $tiket['sudah_upvote'] = false;
    if ($viewerMahasiswaId !== null) {
        $uStmt = db()->prepare('SELECT 1 FROM mahasiswa_upvote_advokasi WHERE id_mahasiswa = :m AND id_tiket = :t');
        $uStmt->execute(['m' => $viewerMahasiswaId, 't' => $idTiket]);
        $tiket['sudah_upvote'] = (bool) $uStmt->fetchColumn();
    }

    $bStmt = db()->prepare('SELECT * FROM bukti_advokasi WHERE id_tiket = :id ORDER BY uploaded_at DESC');
    $bStmt->execute(['id' => $idTiket]);
    $tiket['bukti'] = $bStmt->fetchAll();

    $eStmt = db()->prepare(
        'SELECT e.*, ak_tuj.nama_lengkap AS nama_tujuan,
                ak_peng.nama_lengkap AS nama_pengeskalasi, ph.jabatan AS jabatan_pengeskalasi
         FROM eskalasi_advokasi e
         JOIN akun_pengguna ak_tuj ON ak_tuj.id_akun = e.id_akun_tujuan
         JOIN pengurus_hima ph ON ph.id_pengurus = e.id_pengurus_pengeskalasi
         JOIN mahasiswa m_peng ON m_peng.id_mahasiswa = ph.id_mahasiswa
         JOIN akun_pengguna ak_peng ON ak_peng.id_akun = m_peng.id_akun
         WHERE e.id_tiket = :id
         ORDER BY e.created_at DESC'
    );
    $eStmt->execute(['id' => $idTiket]);
    $tiket['eskalasi'] = $eStmt->fetchAll();

    $tStmt = db()->prepare(
        'SELECT ta.*, ak.nama_lengkap AS nama_penanggap,
                (SELECT GROUP_CONCAT(p.nama_peran SEPARATOR ", ")
                 FROM akun_peran ap JOIN peran p ON p.id_peran = ap.id_peran
                 WHERE ap.id_akun = ak.id_akun AND ap.status_aktif = 1) AS peran_penanggap
         FROM tanggapan_advokasi ta
         JOIN akun_pengguna ak ON ak.id_akun = ta.id_akun_penanggap
         WHERE ta.id_tiket = :id
         ORDER BY ta.created_at ASC'
    );
    $tStmt->execute(['id' => $idTiket]);
    $tiket['tanggapan'] = $tStmt->fetchAll();

    return $tiket;
}
