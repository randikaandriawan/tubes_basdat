<?php
declare(strict_types=1);

function fetch_dashboard_kpis(): array
{
    return [
        'total_informasi_terbit' => (int) db()->query('SELECT COUNT(*) FROM informasi WHERE status_publikasi = "terbit"')->fetchColumn(),
        'total_lomba_aktif' => (int) db()->query('SELECT COUNT(*) FROM detail_lomba dl JOIN informasi i ON i.id_informasi = dl.id_informasi WHERE i.status_publikasi = "terbit" AND dl.status_lomba IN ("dibuka","berlangsung")')->fetchColumn(),
        'total_prestasi' => (int) db()->query('SELECT COUNT(*) FROM hasil_pengumuman_lomba WHERE status_verifikasi = "terverifikasi"')->fetchColumn(),
        'total_tiket_terbuka' => (int) db()->query('SELECT COUNT(*) FROM tiket_advokasi WHERE status_tiket IN ("diajukan","verifikasi_hima","dieskalasikan","diproses")')->fetchColumn(),
        'total_evaluasi_aktif' => (int) db()->query('SELECT COUNT(*) FROM evaluasi_takedown WHERE status_tindak_lanjut IN ("menunggu_hima","sedang_direvisi")')->fetchColumn(),
        'total_tim_lomba' => (int) db()->query('SELECT COUNT(*) FROM tim_lomba')->fetchColumn(),
    ];
}

/**
 * Laporan 1: Statistik Konten & Lomba per Kategori Konten & Sumber Instansi (JOIN + COUNT)
 */
function report_statistik_konten_lomba(): array
{
    $sql = 'SELECT k.nama_kategori, k.jenis_utama, s.nama_instansi, s.tipe_instansi,
                   COUNT(i.id_informasi) AS total_konten,
                   SUM(CASE WHEN i.status_publikasi = "terbit" THEN 1 ELSE 0 END) AS total_terbit,
                   SUM(CASE WHEN i.jenis_informasi = "lomba" THEN 1 ELSE 0 END) AS total_lomba,
                   SUM(CASE WHEN i.status_publikasi IN ("revisi","takedown") THEN 1 ELSE 0 END) AS total_moderasi,
                   COALESCE(SUM(i.jumlah_dilihat), 0) AS total_tayangan
            FROM informasi i
            JOIN kategori_konten k ON k.id_kategori = i.id_kategori
            JOIN sumber_instansi s ON s.id_sumber = i.id_sumber
            GROUP BY k.id_kategori, k.nama_kategori, k.jenis_utama, s.id_sumber, s.nama_instansi, s.tipe_instansi
            ORDER BY total_konten DESC, total_tayangan DESC';
    return db()->query($sql)->fetchAll();
}

/**
 * Laporan 2: Partisipasi & Prestasi Lomba per Edisi Lomba (JOIN + COUNT + SUM nominal hadiah)
 */
function report_partisipasi_prestasi_lomba(): array
{
    $sql = 'SELECT dl.id_lomba, i.judul AS nama_lomba, dl.edisi_tahun, dl.tingkat_lomba, dl.status_lomba,
                   COALESCE(ml.nama_event, "-") AS master_event,
                   COUNT(DISTINCT t.id_tim) AS jumlah_tim,
                   COUNT(DISTINCT mdl.id_mahasiswa) AS jumlah_peserta_mahasiswa,
                   COUNT(DISTINCT CASE WHEN dbl.status_bimbingan IN ("disetujui","selesai") THEN dbl.id_dosen END) AS jumlah_dosen_pembimbing,
                   COUNT(DISTINCT h.id_hasil) AS jumlah_juara_tercatat,
                   COALESCE((SELECT SUM(hl.nominal_uang) FROM hadiah_lomba hl WHERE hl.id_lomba = dl.id_lomba), 0) AS total_nominal_hadiah
            FROM detail_lomba dl
            JOIN informasi i ON i.id_informasi = dl.id_informasi
            LEFT JOIN master_lomba_tahunan ml ON ml.id_master_lomba = dl.id_master_lomba
            LEFT JOIN tim_lomba t ON t.id_lomba = dl.id_lomba
            LEFT JOIN mahasiswa_daftar_lomba mdl ON mdl.id_lomba = dl.id_lomba
            LEFT JOIN dosen_bimbing_lomba dbl ON dbl.id_lomba = dl.id_lomba
            LEFT JOIN hasil_pengumuman_lomba h ON h.id_lomba = dl.id_lomba AND h.status_verifikasi = "terverifikasi"
            GROUP BY dl.id_lomba, i.judul, dl.edisi_tahun, dl.tingkat_lomba, dl.status_lomba, ml.nama_event
            ORDER BY dl.edisi_tahun DESC, jumlah_peserta_mahasiswa DESC';
    return db()->query($sql)->fetchAll();
}

/**
 * Laporan 3: Kinerja Penanganan Advokasi per Kategori, Urgensi, dan Status (JOIN + COUNT + GROUP BY)
 */
function report_kinerja_advokasi(): array
{
    $sql = 'SELECT ka.nama_kategori, ka.target_unit_eskalasi, t.tingkat_urgensi, t.status_tiket,
                   COUNT(DISTINCT t.id_tiket) AS jumlah_tiket,
                   COUNT(mu.id_mahasiswa) AS total_dukungan_upvote,
                   COUNT(DISTINCT ta.id_tanggapan) AS total_tanggapan
            FROM tiket_advokasi t
            JOIN kategori_advokasi ka ON ka.id_kategori_advokasi = t.id_kategori_advokasi
            LEFT JOIN mahasiswa_upvote_advokasi mu ON mu.id_tiket = t.id_tiket
            LEFT JOIN tanggapan_advokasi ta ON ta.id_tiket = t.id_tiket
            GROUP BY ka.id_kategori_advokasi, ka.nama_kategori, ka.target_unit_eskalasi, t.tingkat_urgensi, t.status_tiket
            ORDER BY jumlah_tiket DESC, total_dukungan_upvote DESC';
    return db()->query($sql)->fetchAll();
}
