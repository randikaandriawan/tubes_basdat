-- ============================================================================
-- SIPRO-INFO: Data Awal (Seed Data) Realistis Program Studi UPI
-- Password seluruh akun demo: Sipro123!
-- ============================================================================

USE `sipro_info`;

-- 1. Program Studi
INSERT INTO `program_studi` (`id_prodi`, `kode_prodi`, `nama_prodi`, `jenjang`, `fakultas`, `akreditasi`) VALUES
(1, 'ILKOM-S1', 'Ilmu Komputer', 'S1', 'FPMIPA', 'Unggul'),
(2, 'PILKOM-S1', 'Pendidikan Ilmu Komputer', 'S1', 'FPMIPA', 'Unggul');

-- 2. Peran RBAC
INSERT INTO `peran` (`id_peran`, `kode_peran`, `nama_peran`, `deskripsi`) VALUES
(1, 'mahasiswa', 'Mahasiswa', 'Akses membaca informasi, mendaftar lomba, membentuk tim, dan mengajukan tiket advokasi'),
(2, 'pengurus_hima', 'Pengurus HIMA', 'Akses kurasi/input pengumuman, lomba, hasil lomba, tindak lanjut evaluasi, dan verifikasi/eskalasi advokasi'),
(3, 'dosen', 'Dosen & Pembimbing', 'Akses input pengumuman akademik/hasil lomba, evaluasi & takedown konten, bimbingan lomba, serta tindak lanjut advokasi'),
(4, 'tendik', 'Tenaga Kependidikan', 'Akses kelola data master, input pengumuman administrasi & hasil lomba, serta tanggapan administratif advokasi');

-- 3. Akun Pengguna (Password semua akun demo: Sipro123!)
INSERT INTO `akun_pengguna` (`id_akun`, `username`, `email`, `password_hash`, `nama_lengkap`, `no_hp`, `status_aktif`) VALUES
(1, 'mhs.rafi', 'rafi.pratama@upi.edu', '$2y$10$HKHE1L/gszRJvZZLu.dC5OGcH8FgSo5MuuRjeb9fx6sYxPeCABb7S', 'Rafi Pratama Putra', '081234560001', 'aktif'),
(2, 'mhs.nadia', 'nadia.putri@upi.edu', '$2y$10$HKHE1L/gszRJvZZLu.dC5OGcH8FgSo5MuuRjeb9fx6sYxPeCABb7S', 'Nadia Putri Azzahra', '081234560002', 'aktif'),
(3, 'hima.kominfo', 'kominfo.kemakom@upi.edu', '$2y$10$HKHE1L/gszRJvZZLu.dC5OGcH8FgSo5MuuRjeb9fx6sYxPeCABb7S', 'Bagas Mahendra (Kominfo HIMA)', '081234560003', 'aktif'),
(4, 'hima.advo', 'advokasi.kemakom@upi.edu', '$2y$10$HKHE1L/gszRJvZZLu.dC5OGcH8FgSo5MuuRjeb9fx6sYxPeCABb7S', 'Siti Nurhaliza (Advokasi HIMA)', '081234560004', 'aktif'),
(5, 'dosen.rasyid', 'rasyid.hidayat@upi.edu', '$2y$10$HKHE1L/gszRJvZZLu.dC5OGcH8FgSo5MuuRjeb9fx6sYxPeCABb7S', 'Dr. Rasyid Hidayat, M.T.', '081234560005', 'aktif'),
(6, 'dosen.fitri', 'fitri.anggraini@upi.edu', '$2y$10$HKHE1L/gszRJvZZLu.dC5OGcH8FgSo5MuuRjeb9fx6sYxPeCABb7S', 'Fitri Anggraini, M.Kom.', '081234560006', 'aktif'),
(7, 'tendik.hendra', 'hendra.wijaya@upi.edu', '$2y$10$HKHE1L/gszRJvZZLu.dC5OGcH8FgSo5MuuRjeb9fx6sYxPeCABb7S', 'Hendra Wijaya, S.Sos.', '081234560007', 'aktif'),
(8, 'mhs.fajar', 'fajar.nugraha@upi.edu', '$2y$10$HKHE1L/gszRJvZZLu.dC5OGcH8FgSo5MuuRjeb9fx6sYxPeCABb7S', 'Fajar Nugraha', '081234560008', 'aktif');

-- 4. Akun Peran (Multi-role: Pengurus HIMA juga memiliki peran Mahasiswa)
INSERT INTO `akun_peran` (`id_akun`, `id_peran`, `status_aktif`) VALUES
(1, 1, 1),
(2, 1, 1),
(3, 1, 1),
(3, 2, 1),
(4, 1, 1),
(4, 2, 1),
(5, 3, 1),
(6, 3, 1),
(7, 4, 1),
(8, 1, 1);

-- 5. Mahasiswa
INSERT INTO `mahasiswa` (`id_mahasiswa`, `id_akun`, `id_prodi`, `nim`, `angkatan`, `semester_aktif`, `status_akademik`) VALUES
(1, 1, 1, '2301011', 2023, 7, 'aktif'),
(2, 2, 1, '2301045', 2023, 7, 'aktif'),
(3, 3, 1, '2200891', 2022, 9, 'aktif'),
(4, 4, 2, '2302018', 2023, 7, 'aktif'),
(5, 8, 2, '2401502', 2024, 5, 'aktif');

-- 6. Dosen
INSERT INTO `dosen` (`id_dosen`, `id_akun`, `id_prodi`, `nidn_nip`, `jabatan_fungsional`, `bidang_keahlian`, `kuota_bimbingan_lomba`) VALUES
(1, 5, 1, '198405122010121002', 'Lektor Kepala', 'Rekayasa Perangkat Lunak & AI', 8),
(2, 6, 2, '199002182018032001', 'Lektor', 'Data Science & Teknologi Pembelajaran', 6);

-- 7. Tendik
INSERT INTO `tendik` (`id_tendik`, `id_akun`, `id_prodi`, `nip`, `unit_kerja`, `jabatan_administrasi`) VALUES
(1, 7, 1, '198709102014041001', 'Sekretariat Prodi Ilmu Komputer FPMIPA', 'Pengadministrasi Akademik & Kemahasiswaan');

-- 8. Periode & Divisi & Pengurus HIMA
INSERT INTO `periode_hima` (`id_periode`, `nama_kabinet`, `tahun_periode`, `tanggal_mulai`, `tanggal_selesai`, `status_periode`) VALUES
(1, 'Kabinet Akselerasi Karya', '2026/2027', '2026-02-01', '2027-01-31', 'aktif');

INSERT INTO `divisi_hima` (`id_divisi`, `kode_divisi`, `nama_divisi`, `fokus_tugas`, `deskripsi`) VALUES
(1, 'KOMINFO', 'Komunikasi dan Informasi', 'kominfo', 'Mengelola publikasi informasi, kurasi lomba, dan media prodi'),
(2, 'ADVOKESMA', 'Advokasi dan Kesejahteraan Mahasiswa', 'advokasi', 'Menampung aspirasi, verifikasi, dan eskalasi masalah mahasiswa');

INSERT INTO `pengurus_hima` (`id_pengurus`, `id_mahasiswa`, `id_periode`, `id_divisi`, `jabatan`, `status_keaktifan`) VALUES
(1, 3, 1, 1, 'Ketua Divisi Kominfo', 'aktif'),
(2, 4, 1, 2, 'Ketua Divisi Advokasi', 'aktif');

-- 9. Kategori Konten, Sumber Instansi, Master Lomba Tahunan
INSERT INTO `kategori_konten` (`id_kategori`, `kode_kategori`, `nama_kategori`, `jenis_utama`, `deskripsi`) VALUES
(1, 'AKADEMIK', 'Pengumuman Akademik', 'akademik', 'Informasi KRS, seminar, tugas akhir, dan kalender akademik'),
(2, 'BEASISWA', 'Beasiswa & Bantuan', 'beasiswa', 'Informasi beasiswa internal UPI, pemerintah, dan mitra industri'),
(3, 'LOMBA-IT', 'Kompetisi Teknologi & Inovasi', 'lomba', 'Lomba pemrograman, UI/UX, AI, keamanan siber, dan pengembangan aplikasi'),
(4, 'LOMBA-KTI', 'Karya Tulis & Riset', 'lomba', 'PKM, esai ilmiah, dan konferensi mahasiswa');

INSERT INTO `sumber_instansi` (`id_sumber`, `nama_instansi`, `tipe_instansi`, `kontak_resmi`, `website_resmi`) VALUES
(1, 'Program Studi Ilmu Komputer UPI', 'prodi', 'cs@upi.edu', 'https://cs.upi.edu'),
(2, 'Direktorat Kemahasiswaan UPI', 'universitas', 'ditmawa@upi.edu', 'https://kemahasiswaan.upi.edu'),
(3, 'Kemdiktisaintek / Belmawa', 'kementerian', 'belmawa@kemdikbud.go.id', 'https://pusatprestasinasional.kemdikbud.go.id'),
(4, 'KEMAKOM FPMIPA UPI', 'fakultas', 'kemakom@upi.edu', 'https://kemakom.upi.edu');

INSERT INTO `master_lomba_tahunan` (`id_master_lomba`, `nama_event`, `penyelenggara_tetap`, `tingkat_bawaan`, `deskripsi_singkat`) VALUES
(1, 'GEMASTIK', 'Pusat Prestasi Nasional (Puspresnas)', 'nasional', 'Pagelaran Mahasiswa Nasional Bidang Teknologi Informasi dan Komunikasi'),
(2, 'PKM (Program Kreativitas Mahasiswa)', 'Belmawa Kemdiktisaintek', 'nasional', 'Ajang riset, karsa cipta, dan pengabdian mahasiswa tingkat nasional'),
(3, 'DINAMIK UPI', 'KEMAKOM FPMIPA UPI', 'nasional', 'Dies Natalis Mahasiswa Ilmu Komputer UPI dengan berbagai cabang kompetisi IT');

-- 10. Informasi (Pengumuman & Lomba)
INSERT INTO `informasi` (`id_informasi`, `id_kategori`, `id_sumber`, `id_prodi`, `id_akun_pembuat`, `id_pengurus_kurator`, `jenis_informasi`, `judul`, `slug`, `ringkasan`, `isi_konten`, `status_publikasi`, `prioritas`, `is_pinned`, `tanggal_terbit`, `tanggal_kedaluwarsa`, `jumlah_dilihat`) VALUES
(1, 1, 1, 1, 7, NULL, 'pengumuman', 'Jadwal Pendaftaran Seminar Proposal Skripsi Semester Ganjil 2026/2027', 'jadwal-seminar-proposal-ganjil-2026', 'Mahasiswa angkatan 2023 yang telah memenuhi syarat 110 SKS dapat mendaftarkan seminar proposal mulai pekan ini.', 'Program Studi Ilmu Komputer FPMIPA UPI membuka pendaftaran Seminar Proposal Skripsi Semester Ganjil 2026/2027.\n\nPersyaratan:\n1. Lulus minimal 110 SKS dengan IPK >= 2.75.\n2. Proposal telah disetujui oleh dosen pembimbing.\n3. Mengunggah berkas PDF melalui portal akademik paling lambat 20 Desember 2026.', 'terbit', 'mendesak', 1, '2026-12-01 09:00:00', '2026-12-30 23:59:59', 245),
(2, 2, 2, NULL, 3, 1, 'pengumuman', 'Pembukaan Beasiswa Prestasi Akademik & Aktivis Organisasi UPI 2027', 'beasiswa-prestasi-upi-2027', 'Ditmawa UPI membuka kuota beasiswa penuh dan parsial bagi mahasiswa aktif berprestasi tingkat nasional maupun aktivis HIMA.', 'Direktorat Kemahasiswaan UPI membuka seleksi Beasiswa Prestasi Tahun 2027.\n\nCakupan bantuan meliputi potongan UKT hingga 100% dan dana pembinaan kompetisi. Berkas dapat dikumpulkan melalui bagian kemahasiswaan fakultas masing-masing.', 'terbit', 'penting', 0, '2026-12-03 10:30:00', '2027-01-15 23:59:59', 189),
(3, 3, 3, 1, 3, 1, 'lomba', 'Seleksi Internal GEMASTIK XIX Bidang Pengembangan Perangkat Lunak & Data Mining', 'seleksi-internal-gemastik-xix-2026', 'Pendaftaran tim delegasi UPI untuk cabang PPL, UX Design, Keamanan Siber, dan Data Mining menuju GEMASTIK XIX.', 'Program Studi Ilmu Komputer bersama KEMAKOM mengundang seluruh mahasiswa aktif untuk membentuk tim maksimal 3 orang dalam rangka seleksi internal GEMASTIK XIX.\n\nSetiap tim diwajibkan memilih satu Dosen Pembimbing resmi prodi sebelum batas pendaftaran ditutup.', 'terbit', 'mendesak', 1, '2026-12-02 08:00:00', '2027-01-10 23:59:59', 312),
(4, 3, 4, 1, 3, 1, 'lomba', 'DINAMIK 21 UPI: National Hackathon & UI/UX Innovation Challenge', 'dinamik-21-hackathon-uiux-2026', 'Kompetisi tahunan Ilmu Komputer UPI bertema Smart Campus & Sustainable Education untuk mahasiswa se-Indonesia.', 'DINAMIK 21 kembali hadir dengan cabang lomba National Hackathon dan UI/UX Innovation Challenge. Peserta mahasiswa UPI mendapatkan subsidi biaya pendaftaran dari himpunan.', 'terbit', 'penting', 0, '2026-12-05 13:00:00', '2027-01-25 23:59:59', 164),
(5, 4, 3, 2, 5, 1, 'lomba', 'Pendanaan Proposal PKM Karsa Cipta & Riset Eksakta 2027', 'pkm-karsa-cipta-riset-2027', 'Kesempatan mahasiswa mendapatkan pendanaan riset dan prototipe teknologi dari Belmawa Kemdiktisaintek.', 'Dosen dan mahasiswa Program Studi Ilmu Komputer serta Pendidikan Ilmu Komputer diajak berkolaborasi menyusun proposal PKM-KC dan PKM-RE untuk pendanaan tahun 2027.', 'revisi', 'normal', 0, '2026-12-06 11:00:00', '2027-02-01 23:59:59', 58);

-- 11. Lampiran Informasi
INSERT INTO `lampiran_informasi` (`id_lampiran`, `id_informasi`, `nama_file_asli`, `path_file`, `tipe_mime`, `ukuran_byte`, `keterangan`) VALUES
(1, 1, 'Panduan_Sempro_Ilkom_2026.pdf', 'uploads/lampiran/panduan_sempro_demo.pdf', 'application/pdf', 245120, 'Pedoman format penulisan proposal skripsi'),
(2, 3, 'Juknis_Seleksi_GEMASTIK_XIX.pdf', 'uploads/lampiran/juknis_gemastik_demo.pdf', 'application/pdf', 512000, 'Petunjuk teknis seleksi internal prodi');

-- 12. Detail Lomba & Hadiah Lomba
INSERT INTO `detail_lomba` (`id_lomba`, `id_informasi`, `id_master_lomba`, `edisi_tahun`, `tingkat_lomba`, `mode_kepesertaan`, `min_anggota`, `max_anggota`, `batas_pendaftaran`, `tanggal_pelaksanaan`, `biaya_pendaftaran`, `tautan_pendaftaran_eksternal`, `lokasi_pelaksanaan`, `status_lomba`) VALUES
(1, 3, 1, 2026, 'nasional', 'tim', 2, 3, '2027-01-10 23:59:59', '2027-02-18', 0.00, 'https://gemastik.kemdikbud.go.id', 'Gedung FPMIPA UPI & Daring', 'dibuka'),
(2, 4, 3, 2026, 'nasional', 'tim', 2, 3, '2027-01-25 23:59:59', '2027-02-28', 75000.00, 'https://dinamik.kemakom.upi.edu', 'Auditorium FPMIPA UPI Bandung', 'dibuka'),
(3, 5, 2, 2027, 'nasional', 'tim', 3, 5, '2027-02-01 23:59:59', '2027-03-15', 0.00, 'https://simbelmawa.kemdikbud.go.id', 'Nasional (Daring/Luring)', 'dibuka');

INSERT INTO `hadiah_lomba` (`id_hadiah`, `id_lomba`, `peringkat`, `nominal_uang`, `fasilitas_tambahan`) VALUES
(1, 1, 'Juara 1 Nasional', 12000000.00, 'Medali Emas, Sertifikat Puspresnas, Konversi SKS'),
(2, 1, 'Juara 2 Nasional', 8000000.00, 'Medali Perak, Sertifikat Puspresnas'),
(3, 2, 'Juara 1 Hackathon', 5000000.00, 'Piala Bergilir DINAMIK, Sertifikat, Tiket Inkubasi'),
(4, 2, 'Juara 2 Hackathon', 3000000.00, 'Sertifikat Nasional & Merchandise');

-- 13. Tim Lomba, Anggota Tim, Daftar Lomba & Bimbingan Dosen
INSERT INTO `tim_lomba` (`id_tim`, `id_lomba`, `id_ketua_mahasiswa`, `nama_tim`, `judul_karya`, `status_tim`) VALUES
(1, 1, 1, 'Isola Tech', 'EduPulse: Deteksi Dini Risiko Akademik Berbasis Learning Analytics', 'terdaftar'),
(2, 2, 2, 'Bumi Siliwangi Dev', 'Siliwangi EcoMap: Pemetaan Jejak Karbon Kampus Berbasis AI', 'terdaftar');

INSERT INTO `anggota_tim_lomba` (`id_anggota_tim`, `id_tim`, `id_mahasiswa`, `peran_dalam_tim`, `status_undangan`, `tanggal_konfirmasi`) VALUES
(1, 1, 1, 'ketua', 'diterima', '2026-12-03 10:00:00'),
(2, 1, 2, 'anggota', 'diterima', '2026-12-03 14:15:00'),
(3, 1, 5, 'anggota', 'diundang', NULL),
(4, 2, 2, 'ketua', 'diterima', '2026-12-06 09:30:00'),
(5, 2, 1, 'anggota', 'diterima', '2026-12-06 11:00:00');

INSERT INTO `mahasiswa_daftar_lomba` (`id_mahasiswa`, `id_lomba`, `id_tim`, `tipe_kepesertaan`, `status_pendaftaran`) VALUES
(1, 1, 1, 'tim', 'lolos_seleksi'),
(2, 1, 1, 'tim', 'lolos_seleksi'),
(2, 2, 2, 'tim', 'terdaftar'),
(1, 2, 2, 'tim', 'terdaftar');

INSERT INTO `dosen_bimbing_lomba` (`id_dosen`, `id_lomba`, `id_tim`, `id_mahasiswa_pemohon`, `status_bimbingan`, `catatan_bimbingan`, `tanggal_persetujuan`) VALUES
(1, 1, 1, 1, 'disetujui', 'Topik Learning Analytics sangat relevan. Jadwalkan asistensi setiap Kamis pukul 13.00 WIB.', '2026-12-04 09:00:00'),
(2, 2, 2, 2, 'diajukan', 'Mohon tinjauan arsitektur model pemetaan emisi kampus.', NULL);

-- 14. Hasil Pengumuman Lomba
INSERT INTO `hasil_pengumuman_lomba` (`id_hasil`, `id_lomba`, `id_tim`, `id_mahasiswa`, `id_akun_penginput`, `peringkat_juara`, `kategori_kejuaraan`, `skor_nilai`, `catatan_prestasi`, `file_sertifikat`, `status_verifikasi`, `tanggal_diumumkan`) VALUES
(1, 1, 1, 1, 5, 'Juara 1 Seleksi Internal', 'Pengembangan Perangkat Lunak (PPL)', 93.50, 'Lolos mewakili Prodi Ilmu Komputer ke tingkat nasional dengan inovasi EduPulse.', NULL, 'terverifikasi', '2026-12-09 16:00:00');

-- 15. Bookmark Mahasiswa
INSERT INTO `mahasiswa_bookmark_informasi` (`id_mahasiswa`, `id_informasi`, `catatan_pribadi`) VALUES
(1, 1, 'Cek syarat 110 SKS sebelum tanggal 18'),
(1, 3, 'Timeline asistensi dengan Pak Rasyid'),
(2, 4, 'Persiapan pitch deck hackathon');

-- 16. Moderasi: Evaluasi Takedown, Riwayat Revisi, Laporan Konten, Komentar
INSERT INTO `evaluasi_takedown` (`id_evaluasi`, `id_informasi`, `id_dosen_evaluator`, `jenis_instruksi`, `catatan_evaluasi`, `status_tindak_lanjut`) VALUES
(1, 5, 1, 'revisi_minor', 'Mohon tambahkan rincian batas akhir unggah proposal internal prodi serta kontak dosen pendamping PKM.', 'menunggu_hima');

INSERT INTO `riwayat_revisi_konten` (`id_revisi`, `id_informasi`, `id_evaluasi`, `id_akun_perevisi`, `versi_ke`, `judul_sebelumnya`, `isi_sebelumnya`, `ringkasan_perubahan`) VALUES
(1, 3, NULL, 3, 1, 'Seleksi GEMASTIK XIX Prodi Ilkom', 'Pendaftaran seleksi GEMASTIK XIX dibuka untuk seluruh mahasiswa.', 'Penambahan syarat wajib memilih dosen pembimbing resmi dan cakupan cabang lomba.');

INSERT INTO `laporan_konten` (`id_laporan`, `id_informasi`, `id_akun_pelapor`, `alasan_laporan`, `detail_laporan`, `status_laporan`) VALUES
(1, 4, 8, 'lainnya', 'Tautan pendaftaran eksternal pada deskripsi awal sempat error, mohon dicek kembali.', 'ditinjau');

INSERT INTO `komentar_informasi` (`id_komentar`, `id_informasi`, `id_akun`, `id_parent_komentar`, `isi_komentar`, `status_komentar`) VALUES
(1, 3, 1, NULL, 'Apakah satu tim boleh lintas angkatan antara 2023 dan 2024?', 'tampil'),
(2, 3, 3, 1, 'Boleh, selama seluruh anggota masih berstatus mahasiswa aktif prodi.', 'tampil');

-- 17. Advokasi Mahasiswa: Kategori, Tiket, Bukti, Eskalasi, Tanggapan, Upvote
INSERT INTO `kategori_advokasi` (`id_kategori_advokasi`, `kode_kategori`, `nama_kategori`, `target_unit_eskalasi`, `deskripsi`) VALUES
(1, 'AKADEMIK-KRS', 'Kendala Akademik & Perkuliahan', 'dosen', 'Masalah KRS, jadwal bentrok, dosen pengampu, dan praktikum'),
(2, 'FASILITAS-LAB', 'Fasilitas & Sarana Prasarana Lab', 'tendik', 'Kerusakan komputer lab, jaringan Wi-Fi, proyektor, dan ruang kelas'),
(3, 'UKT-BEASISWA', 'Administrasi UKT & Beasiswa', 'prodi_fakultas', 'Penyesuaian UKT, pencairan beasiswa, dan surat rekomendasi'),
(4, 'KEMAHASISWAAN', 'Layanan & Dana Delegasi Lomba', 'hima', 'Reimbursement delegasi lomba, surat izin dispensasi kuliah');

INSERT INTO `tiket_advokasi` (`id_tiket`, `kode_tiket`, `id_mahasiswa_pelapor`, `id_kategori_advokasi`, `judul_aspirasi`, `uraian_masalah`, `tingkat_urgensi`, `is_anonim`, `is_publik`, `status_tiket`) VALUES
(1, 'ADV-2026-001', 1, 2, 'Koneksi Wi-Fi dan Pendingin Ruangan di Lab Komputer 2 Tidak Stabil', 'Selama dua minggu terakhir praktikum Basis Data dan Pemrograman Web di Lab Komputer 2 mengalami putus koneksi berulang serta suhu ruangan panas karena 1 unit AC mati.', 'tinggi', 0, 1, 'dieskalasikan'),
(2, 'ADV-2026-002', 2, 4, 'Percepatan Surat Dispensasi & Bantuan Dana Delegasi Hackathon', 'Tim kami akan mengikuti final kompetisi di Jakarta pekan depan dan membutuhkan percepatan penerbitan surat dispensasi kuliah serta kejelasan alur klaim transportasi.', 'sedang', 0, 1, 'diproses'),
(3, 'ADV-2026-003', 5, 1, 'Bentrok Jadwal Praktikum Algoritma dengan Mata Kuliah Wajib Pendidikan', 'Terdapat 14 mahasiswa angkatan 2024 yang jadwal praktikumnya beririsan dengan mata kuliah wajib di hari Selasa pukul 09.30.', 'darurat', 1, 1, 'verifikasi_hima');

INSERT INTO `eskalasi_advokasi` (`id_eskalasi`, `id_tiket`, `id_pengurus_pengeskalasi`, `id_akun_tujuan`, `level_eskalasi`, `catatan_disposisi`, `status_eskalasi`) VALUES
(1, 1, 2, 7, 'tendik_administrasi', 'Mohon tindak lanjut pengecekan teknisi sarana prasarana FPMIPA untuk AC dan access point Lab Komputer 2.', 'diterima');

INSERT INTO `tanggapan_advokasi` (`id_tanggapan`, `id_tiket`, `id_akun_penanggap`, `isi_tanggapan`, `status_baru`, `is_resmi`) VALUES
(1, 1, 4, 'Laporan telah kami verifikasi bersama koordinator praktikum dan resmi dieskalasikan ke Tendik Prodi.', 'dieskalasikan', 1),
(2, 1, 7, 'Teknisi sarpras FPMIPA sudah dijadwalkan melakukan perbaikan AC dan reset switch jaringan pada Kamis pukul 08.00 WIB.', 'diproses', 1),
(3, 2, 4, 'Draft surat dispensasi telah diteruskan ke sekretariat prodi untuk penandatanganan Ketua Prodi.', 'diproses', 1);

INSERT INTO `mahasiswa_upvote_advokasi` (`id_mahasiswa`, `id_tiket`) VALUES
(1, 1),
(2, 1),
(3, 1),
(5, 1),
(1, 2),
(2, 3),
(1, 3),
(4, 3);

-- 18. Notifikasi & Log Aktivitas
INSERT INTO `notifikasi` (`id_akun_penerima`, `tipe_notifikasi`, `judul_notifikasi`, `pesan`, `tautan_tujuan`, `is_dibaca`) VALUES
(3, 'evaluasi', 'Instruksi Revisi Minor dari Dosen', 'Dr. Rasyid Hidayat memberikan catatan revisi pada informasi: Pendanaan Proposal PKM Karsa Cipta & Riset Eksakta 2027.', '?page=moderasi', 0),
(1, 'bimbingan', 'Permohonan Bimbingan Disetujui', 'Dr. Rasyid Hidayat menyetujui pembimbingan tim Isola Tech pada seleksi GEMASTIK XIX.', '?page=tim-lomba', 0),
(5, 'lomba', 'Undangan Anggota Tim', 'Rafi Pratama mengundang Anda bergabung ke tim Isola Tech untuk GEMASTIK XIX.', '?page=tim-lomba', 0),
(7, 'advokasi', 'Eskalasi Tiket Advokasi Baru', 'Divisi Advokasi HIMA mengeskalasikan tiket ADV-2026-001 (Lab Komputer 2) kepada Anda.', '?page=advokasi&id=1', 1);

INSERT INTO `log_aktivitas` (`id_akun`, `aksi`, `entitas_terkait`, `id_entitas`, `deskripsi_aktivitas`, `ip_address`) VALUES
(7, 'TERBIT_INFORMASI', 'informasi', 1, 'Menerbitkan pengumuman resmi Jadwal Seminar Proposal Skripsi 2026/2027.', '127.0.0.1'),
(5, 'EVALUASI_KONTEN', 'informasi', 5, 'Memberikan instruksi revisi_minor pada informasi PKM Karsa Cipta 2027.', '127.0.0.1'),
(4, 'ESKALASI_ADVOKASI', 'tiket_advokasi', 1, 'Mengeskalasikan tiket ADV-2026-001 ke Tendik Administrasi.', '127.0.0.1'),
(5, 'INPUT_HASIL_LOMBA', 'hasil_pengumuman_lomba', 1, 'Menginput hasil Juara 1 Seleksi Internal GEMASTIK XIX untuk tim Isola Tech.', '127.0.0.1');
