-- ============================================================================
-- SIPRO-INFO: Sistem Informasi Pengumuman, Lomba, dan Advokasi Terintegrasi
-- Skema Basis Data Relasional 3NF (30 Entitas Utama + 5 Tabel M:N = 35 Tabel)
-- Engine: MySQL 8.0+ | Charset: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `sipro_info`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- User MySQL khusus aplikasi dengan hak akses terbatas (dilarang menggunakan root di aplikasi)
CREATE USER IF NOT EXISTS 'sipro_app'@'localhost' IDENTIFIED BY 'SiproInfo#2026!';
CREATE USER IF NOT EXISTS 'sipro_app'@'127.0.0.1' IDENTIFIED BY 'SiproInfo#2026!';
GRANT SELECT, INSERT, UPDATE, DELETE ON `sipro_info`.* TO 'sipro_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `sipro_info`.* TO 'sipro_app'@'127.0.0.1';
FLUSH PRIVILEGES;

USE `sipro_info`;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- KLASTER 1: PENGGUNA, HIMA & PEMBIMBING (10 Tabel)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `program_studi` (
  `id_prodi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_prodi` VARCHAR(20) NOT NULL,
  `nama_prodi` VARCHAR(120) NOT NULL,
  `jenjang` ENUM('D3','D4','S1','S2','S3') NOT NULL DEFAULT 'S1',
  `fakultas` VARCHAR(120) NOT NULL,
  `akreditasi` VARCHAR(20) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_prodi`),
  UNIQUE KEY `uq_program_studi_kode` (`kode_prodi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `akun_pengguna` (
  `id_akun` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `no_hp` VARCHAR(25) DEFAULT NULL,
  `foto_profil` VARCHAR(255) DEFAULT NULL,
  `status_aktif` ENUM('aktif','nonaktif','ditangguhkan') NOT NULL DEFAULT 'aktif',
  `terakhir_login` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_akun`),
  UNIQUE KEY `uq_akun_username` (`username`),
  UNIQUE KEY `uq_akun_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `peran` (
  `id_peran` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_peran` ENUM('mahasiswa','pengurus_hima','dosen','tendik') NOT NULL,
  `nama_peran` VARCHAR(60) NOT NULL,
  `deskripsi` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_peran`),
  UNIQUE KEY `uq_peran_kode` (`kode_peran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Relasi M:N (1/5): akun_peran
CREATE TABLE IF NOT EXISTS `akun_peran` (
  `id_akun` INT UNSIGNED NOT NULL,
  `id_peran` INT UNSIGNED NOT NULL,
  `tanggal_ditetapkan` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_akun`, `id_peran`),
  CONSTRAINT `fk_akun_peran_akun` FOREIGN KEY (`id_akun`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_akun_peran_peran` FOREIGN KEY (`id_peran`) REFERENCES `peran` (`id_peran`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mahasiswa` (
  `id_mahasiswa` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_akun` INT UNSIGNED NOT NULL,
  `id_prodi` INT UNSIGNED NOT NULL,
  `nim` VARCHAR(20) NOT NULL,
  `angkatan` YEAR NOT NULL,
  `semester_aktif` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `status_akademik` ENUM('aktif','cuti','lulus','nonaktif') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id_mahasiswa`),
  UNIQUE KEY `uq_mahasiswa_akun` (`id_akun`),
  UNIQUE KEY `uq_mahasiswa_nim` (`nim`),
  CONSTRAINT `fk_mahasiswa_akun` FOREIGN KEY (`id_akun`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_mahasiswa_prodi` FOREIGN KEY (`id_prodi`) REFERENCES `program_studi` (`id_prodi`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dosen` (
  `id_dosen` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_akun` INT UNSIGNED NOT NULL,
  `id_prodi` INT UNSIGNED NOT NULL,
  `nidn_nip` VARCHAR(30) NOT NULL,
  `jabatan_fungsional` VARCHAR(80) DEFAULT NULL,
  `bidang_keahlian` VARCHAR(150) DEFAULT NULL,
  `kuota_bimbingan_lomba` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  PRIMARY KEY (`id_dosen`),
  UNIQUE KEY `uq_dosen_akun` (`id_akun`),
  UNIQUE KEY `uq_dosen_nidn` (`nidn_nip`),
  CONSTRAINT `fk_dosen_akun` FOREIGN KEY (`id_akun`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dosen_prodi` FOREIGN KEY (`id_prodi`) REFERENCES `program_studi` (`id_prodi`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tendik` (
  `id_tendik` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_akun` INT UNSIGNED NOT NULL,
  `id_prodi` INT UNSIGNED NOT NULL,
  `nip` VARCHAR(30) NOT NULL,
  `unit_kerja` VARCHAR(120) NOT NULL,
  `jabatan_administrasi` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_tendik`),
  UNIQUE KEY `uq_tendik_akun` (`id_akun`),
  UNIQUE KEY `uq_tendik_nip` (`nip`),
  CONSTRAINT `fk_tendik_akun` FOREIGN KEY (`id_akun`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tendik_prodi` FOREIGN KEY (`id_prodi`) REFERENCES `program_studi` (`id_prodi`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `periode_hima` (
  `id_periode` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kabinet` VARCHAR(100) NOT NULL,
  `tahun_periode` VARCHAR(20) NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `status_periode` ENUM('aktif','selesai','persiapan') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id_periode`),
  UNIQUE KEY `uq_periode_tahun` (`tahun_periode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `divisi_hima` (
  `id_divisi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_divisi` VARCHAR(20) NOT NULL,
  `nama_divisi` VARCHAR(100) NOT NULL,
  `fokus_tugas` ENUM('kominfo','advokasi','akademik','kaderisasi','umum') NOT NULL DEFAULT 'umum',
  `deskripsi` TEXT DEFAULT NULL,
  PRIMARY KEY (`id_divisi`),
  UNIQUE KEY `uq_divisi_kode` (`kode_divisi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengurus_hima` (
  `id_pengurus` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_mahasiswa` INT UNSIGNED NOT NULL,
  `id_periode` INT UNSIGNED NOT NULL,
  `id_divisi` INT UNSIGNED NOT NULL,
  `jabatan` VARCHAR(80) NOT NULL,
  `status_keaktifan` ENUM('aktif','demisioner','nonaktif') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id_pengurus`),
  UNIQUE KEY `uq_pengurus_mhs_periode` (`id_mahasiswa`, `id_periode`),
  CONSTRAINT `fk_pengurus_mahasiswa` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pengurus_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_hima` (`id_periode`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengurus_divisi` FOREIGN KEY (`id_divisi`) REFERENCES `divisi_hima` (`id_divisi`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- KLASTER 2: INFORMASI, PENGUMUMAN & PERLOMBAAN (13 Tabel)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `kategori_konten` (
  `id_kategori` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_kategori` VARCHAR(30) NOT NULL,
  `nama_kategori` VARCHAR(80) NOT NULL,
  `jenis_utama` ENUM('pengumuman','lomba','beasiswa','akademik') NOT NULL DEFAULT 'pengumuman',
  `deskripsi` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_kategori_kode` (`kode_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sumber_instansi` (
  `id_sumber` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_instansi` VARCHAR(150) NOT NULL,
  `tipe_instansi` ENUM('prodi','fakultas','universitas','kementerian','eksternal') NOT NULL DEFAULT 'prodi',
  `kontak_resmi` VARCHAR(120) DEFAULT NULL,
  `website_resmi` VARCHAR(200) DEFAULT NULL,
  PRIMARY KEY (`id_sumber`),
  UNIQUE KEY `uq_sumber_nama` (`nama_instansi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `master_lomba_tahunan` (
  `id_master_lomba` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_event` VARCHAR(150) NOT NULL,
  `penyelenggara_tetap` VARCHAR(150) NOT NULL,
  `tingkat_bawaan` ENUM('prodi','universitas','regional','nasional','internasional') NOT NULL DEFAULT 'nasional',
  `deskripsi_singkat` TEXT DEFAULT NULL,
  PRIMARY KEY (`id_master_lomba`),
  UNIQUE KEY `uq_master_lomba_event` (`nama_event`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `informasi` (
  `id_informasi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_kategori` INT UNSIGNED NOT NULL,
  `id_sumber` INT UNSIGNED NOT NULL,
  `id_prodi` INT UNSIGNED DEFAULT NULL,
  `id_akun_pembuat` INT UNSIGNED NOT NULL,
  `id_pengurus_kurator` INT UNSIGNED DEFAULT NULL,
  `jenis_informasi` ENUM('pengumuman','lomba') NOT NULL DEFAULT 'pengumuman',
  `judul` VARCHAR(220) NOT NULL,
  `slug` VARCHAR(240) NOT NULL,
  `ringkasan` VARCHAR(350) DEFAULT NULL,
  `isi_konten` LONGTEXT NOT NULL,
  `status_publikasi` ENUM('draft','menunggu_kurasi','terbit','revisi','takedown','arsip') NOT NULL DEFAULT 'draft',
  `prioritas` ENUM('normal','penting','mendesak') NOT NULL DEFAULT 'normal',
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `tanggal_terbit` DATETIME DEFAULT NULL,
  `tanggal_kedaluwarsa` DATETIME DEFAULT NULL,
  `jumlah_dilihat` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_informasi`),
  UNIQUE KEY `uq_informasi_slug` (`slug`),
  KEY `idx_informasi_status_jenis` (`status_publikasi`, `jenis_informasi`),
  CONSTRAINT `fk_informasi_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_konten` (`id_kategori`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_informasi_sumber` FOREIGN KEY (`id_sumber`) REFERENCES `sumber_instansi` (`id_sumber`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_informasi_prodi` FOREIGN KEY (`id_prodi`) REFERENCES `program_studi` (`id_prodi`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_informasi_pembuat` FOREIGN KEY (`id_akun_pembuat`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_informasi_kurator` FOREIGN KEY (`id_pengurus_kurator`) REFERENCES `pengurus_hima` (`id_pengurus`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lampiran_informasi` (
  `id_lampiran` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_informasi` INT UNSIGNED NOT NULL,
  `nama_file_asli` VARCHAR(200) NOT NULL,
  `path_file` VARCHAR(255) NOT NULL,
  `tipe_mime` VARCHAR(80) NOT NULL,
  `ukuran_byte` INT UNSIGNED NOT NULL,
  `keterangan` VARCHAR(180) DEFAULT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_lampiran`),
  CONSTRAINT `fk_lampiran_informasi` FOREIGN KEY (`id_informasi`) REFERENCES `informasi` (`id_informasi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `detail_lomba` (
  `id_lomba` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_informasi` INT UNSIGNED NOT NULL,
  `id_master_lomba` INT UNSIGNED DEFAULT NULL,
  `edisi_tahun` YEAR NOT NULL,
  `tingkat_lomba` ENUM('prodi','universitas','regional','nasional','internasional') NOT NULL DEFAULT 'nasional',
  `mode_kepesertaan` ENUM('individu','tim','keduanya') NOT NULL DEFAULT 'tim',
  `min_anggota` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `max_anggota` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `batas_pendaftaran` DATETIME NOT NULL,
  `tanggal_pelaksanaan` DATE NOT NULL,
  `biaya_pendaftaran` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tautan_pendaftaran_eksternal` VARCHAR(255) DEFAULT NULL,
  `lokasi_pelaksanaan` VARCHAR(180) NOT NULL DEFAULT 'Daring / Online',
  `status_lomba` ENUM('dibuka','berlangsung','penjurian','selesai','dibatalkan') NOT NULL DEFAULT 'dibuka',
  PRIMARY KEY (`id_lomba`),
  UNIQUE KEY `uq_detail_lomba_info` (`id_informasi`),
  CONSTRAINT `fk_detail_lomba_informasi` FOREIGN KEY (`id_informasi`) REFERENCES `informasi` (`id_informasi`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_lomba_master` FOREIGN KEY (`id_master_lomba`) REFERENCES `master_lomba_tahunan` (`id_master_lomba`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hadiah_lomba` (
  `id_hadiah` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_lomba` INT UNSIGNED NOT NULL,
  `peringkat` VARCHAR(60) NOT NULL,
  `nominal_uang` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `fasilitas_tambahan` VARCHAR(200) DEFAULT NULL,
  PRIMARY KEY (`id_hadiah`),
  CONSTRAINT `fk_hadiah_lomba` FOREIGN KEY (`id_lomba`) REFERENCES `detail_lomba` (`id_lomba`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tim_lomba` (
  `id_tim` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_lomba` INT UNSIGNED NOT NULL,
  `id_ketua_mahasiswa` INT UNSIGNED NOT NULL,
  `nama_tim` VARCHAR(120) NOT NULL,
  `judul_karya` VARCHAR(220) DEFAULT NULL,
  `status_tim` ENUM('draft','siap_daftar','terdaftar','lolos_final','selesai','batal') NOT NULL DEFAULT 'draft',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_tim`),
  UNIQUE KEY `uq_tim_nama_per_lomba` (`id_lomba`, `nama_tim`),
  CONSTRAINT `fk_tim_lomba_detail` FOREIGN KEY (`id_lomba`) REFERENCES `detail_lomba` (`id_lomba`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tim_lomba_ketua` FOREIGN KEY (`id_ketua_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `anggota_tim_lomba` (
  `id_anggota_tim` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_tim` INT UNSIGNED NOT NULL,
  `id_mahasiswa` INT UNSIGNED NOT NULL,
  `peran_dalam_tim` ENUM('ketua','anggota') NOT NULL DEFAULT 'anggota',
  `status_undangan` ENUM('diundang','diterima','ditolak') NOT NULL DEFAULT 'diundang',
  `tanggal_konfirmasi` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id_anggota_tim`),
  UNIQUE KEY `uq_anggota_tim_mhs` (`id_tim`, `id_mahasiswa`),
  CONSTRAINT `fk_anggota_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_anggota_mahasiswa` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hasil_pengumuman_lomba` (
  `id_hasil` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_lomba` INT UNSIGNED NOT NULL,
  `id_tim` INT UNSIGNED DEFAULT NULL,
  `id_mahasiswa` INT UNSIGNED DEFAULT NULL,
  `id_akun_penginput` INT UNSIGNED NOT NULL,
  `peringkat_juara` VARCHAR(80) NOT NULL,
  `kategori_kejuaraan` VARCHAR(100) DEFAULT NULL,
  `skor_nilai` DECIMAL(6,2) DEFAULT NULL,
  `catatan_prestasi` TEXT DEFAULT NULL,
  `file_sertifikat` VARCHAR(255) DEFAULT NULL,
  `status_verifikasi` ENUM('terverifikasi','menunggu_validasi') NOT NULL DEFAULT 'terverifikasi',
  `tanggal_diumumkan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_hasil`),
  CONSTRAINT `fk_hasil_lomba` FOREIGN KEY (`id_lomba`) REFERENCES `detail_lomba` (`id_lomba`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hasil_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hasil_mahasiswa` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hasil_penginput` FOREIGN KEY (`id_akun_penginput`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Relasi M:N (2/5): mahasiswa_bookmark_informasi
CREATE TABLE IF NOT EXISTS `mahasiswa_bookmark_informasi` (
  `id_mahasiswa` INT UNSIGNED NOT NULL,
  `id_informasi` INT UNSIGNED NOT NULL,
  `catatan_pribadi` VARCHAR(200) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mahasiswa`, `id_informasi`),
  CONSTRAINT `fk_bookmark_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bookmark_info` FOREIGN KEY (`id_informasi`) REFERENCES `informasi` (`id_informasi`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Relasi M:N (3/5): mahasiswa_daftar_lomba
CREATE TABLE IF NOT EXISTS `mahasiswa_daftar_lomba` (
  `id_mahasiswa` INT UNSIGNED NOT NULL,
  `id_lomba` INT UNSIGNED NOT NULL,
  `id_tim` INT UNSIGNED DEFAULT NULL,
  `tipe_kepesertaan` ENUM('individu','tim') NOT NULL DEFAULT 'individu',
  `status_pendaftaran` ENUM('terdaftar','verifikasi_berkas','lolos_seleksi','gugur','mengundurkan_diri') NOT NULL DEFAULT 'terdaftar',
  `tanggal_daftar` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mahasiswa`, `id_lomba`),
  CONSTRAINT `fk_daftar_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_daftar_lomba` FOREIGN KEY (`id_lomba`) REFERENCES `detail_lomba` (`id_lomba`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_daftar_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Relasi M:N (4/5): dosen_bimbing_lomba
CREATE TABLE IF NOT EXISTS `dosen_bimbing_lomba` (
  `id_dosen` INT UNSIGNED NOT NULL,
  `id_lomba` INT UNSIGNED NOT NULL,
  `id_tim` INT UNSIGNED DEFAULT NULL,
  `id_mahasiswa_pemohon` INT UNSIGNED NOT NULL,
  `status_bimbingan` ENUM('diajukan','disetujui','ditolak','selesai') NOT NULL DEFAULT 'diajukan',
  `catatan_bimbingan` TEXT DEFAULT NULL,
  `tanggal_pengajuan` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_persetujuan` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id_dosen`, `id_lomba`, `id_mahasiswa_pemohon`),
  CONSTRAINT `fk_bimbing_dosen` FOREIGN KEY (`id_dosen`) REFERENCES `dosen` (`id_dosen`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bimbing_lomba` FOREIGN KEY (`id_lomba`) REFERENCES `detail_lomba` (`id_lomba`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bimbing_tim` FOREIGN KEY (`id_tim`) REFERENCES `tim_lomba` (`id_tim`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bimbing_mhs` FOREIGN KEY (`id_mahasiswa_pemohon`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- KLASTER 3: MODERASI, REVISI & INTERAKSI (6 Tabel)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `evaluasi_takedown` (
  `id_evaluasi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_informasi` INT UNSIGNED NOT NULL,
  `id_dosen_evaluator` INT UNSIGNED NOT NULL,
  `jenis_instruksi` ENUM('revisi_minor','revisi_mayor','takedown') NOT NULL,
  `catatan_evaluasi` TEXT NOT NULL,
  `status_tindak_lanjut` ENUM('menunggu_hima','sedang_direvisi','selesai','takedown_diterapkan') NOT NULL DEFAULT 'menunggu_hima',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id_evaluasi`),
  CONSTRAINT `fk_eval_informasi` FOREIGN KEY (`id_informasi`) REFERENCES `informasi` (`id_informasi`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_eval_dosen` FOREIGN KEY (`id_dosen_evaluator`) REFERENCES `dosen` (`id_dosen`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `riwayat_revisi_konten` (
  `id_revisi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_informasi` INT UNSIGNED NOT NULL,
  `id_evaluasi` INT UNSIGNED DEFAULT NULL,
  `id_akun_perevisi` INT UNSIGNED NOT NULL,
  `versi_ke` INT UNSIGNED NOT NULL DEFAULT 1,
  `judul_sebelumnya` VARCHAR(220) NOT NULL,
  `isi_sebelumnya` LONGTEXT NOT NULL,
  `ringkasan_perubahan` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_revisi`),
  CONSTRAINT `fk_revisi_informasi` FOREIGN KEY (`id_informasi`) REFERENCES `informasi` (`id_informasi`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_revisi_evaluasi` FOREIGN KEY (`id_evaluasi`) REFERENCES `evaluasi_takedown` (`id_evaluasi`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_revisi_akun` FOREIGN KEY (`id_akun_perevisi`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `laporan_konten` (
  `id_laporan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_informasi` INT UNSIGNED NOT NULL,
  `id_akun_pelapor` INT UNSIGNED NOT NULL,
  `alasan_laporan` ENUM('informasi_palsu','kedaluwarsa','duplikat','bahasa_tidak_pantaz','pelanggaran_aturan','lainnya') NOT NULL,
  `detail_laporan` TEXT NOT NULL,
  `status_laporan` ENUM('baru','ditinjau','ditindaklanjuti','ditolak') NOT NULL DEFAULT 'baru',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_laporan`),
  CONSTRAINT `fk_laporan_informasi` FOREIGN KEY (`id_informasi`) REFERENCES `informasi` (`id_informasi`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_laporan_pelapor` FOREIGN KEY (`id_akun_pelapor`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `komentar_informasi` (
  `id_komentar` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_informasi` INT UNSIGNED NOT NULL,
  `id_akun` INT UNSIGNED NOT NULL,
  `id_parent_komentar` INT UNSIGNED DEFAULT NULL,
  `isi_komentar` TEXT NOT NULL,
  `status_komentar` ENUM('tampil','disembunyikan') NOT NULL DEFAULT 'tampil',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_komentar`),
  CONSTRAINT `fk_komentar_informasi` FOREIGN KEY (`id_informasi`) REFERENCES `informasi` (`id_informasi`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_komentar_akun` FOREIGN KEY (`id_akun`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_komentar_parent` FOREIGN KEY (`id_parent_komentar`) REFERENCES `komentar_informasi` (`id_komentar`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id_notifikasi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_akun_penerima` INT UNSIGNED NOT NULL,
  `tipe_notifikasi` ENUM('publikasi','evaluasi','revisi','lomba','bimbingan','advokasi','sistem') NOT NULL DEFAULT 'sistem',
  `judul_notifikasi` VARCHAR(180) NOT NULL,
  `pesan` TEXT NOT NULL,
  `tautan_tujuan` VARCHAR(255) DEFAULT NULL,
  `is_dibaca` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notifikasi`),
  KEY `idx_notif_penerima_baca` (`id_akun_penerima`, `is_dibaca`),
  CONSTRAINT `fk_notif_akun` FOREIGN KEY (`id_akun_penerima`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `log_aktivitas` (
  `id_log` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_akun` INT UNSIGNED DEFAULT NULL,
  `aksi` VARCHAR(100) NOT NULL,
  `entitas_terkait` VARCHAR(80) NOT NULL,
  `id_entitas` INT UNSIGNED DEFAULT NULL,
  `deskripsi_aktivitas` TEXT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_log_entitas` (`entitas_terkait`, `id_entitas`),
  CONSTRAINT `fk_log_akun` FOREIGN KEY (`id_akun`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- KLASTER 4: ADVOKASI MAHASISWA (6 Tabel)
-- ============================================================================

CREATE TABLE IF NOT EXISTS `kategori_advokasi` (
  `id_kategori_advokasi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_kategori` VARCHAR(30) NOT NULL,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `target_unit_eskalasi` ENUM('hima','dosen','tendik','prodi_fakultas') NOT NULL DEFAULT 'hima',
  `deskripsi` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_kategori_advokasi`),
  UNIQUE KEY `uq_kat_adv_kode` (`kode_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tiket_advokasi` (
  `id_tiket` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_tiket` VARCHAR(30) NOT NULL,
  `id_mahasiswa_pelapor` INT UNSIGNED NOT NULL,
  `id_kategori_advokasi` INT UNSIGNED NOT NULL,
  `judul_aspirasi` VARCHAR(220) NOT NULL,
  `uraian_masalah` LONGTEXT NOT NULL,
  `tingkat_urgensi` ENUM('rendah','sedang','tinggi','darurat') NOT NULL DEFAULT 'sedang',
  `is_anonim` TINYINT(1) NOT NULL DEFAULT 0,
  `is_publik` TINYINT(1) NOT NULL DEFAULT 1,
  `status_tiket` ENUM('diajukan','verifikasi_hima','dieskalasikan','diproses','selesai','ditolak') NOT NULL DEFAULT 'diajukan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_tiket`),
  UNIQUE KEY `uq_tiket_kode` (`kode_tiket`),
  KEY `idx_tiket_status_urgensi` (`status_tiket`, `tingkat_urgensi`),
  CONSTRAINT `fk_tiket_mahasiswa` FOREIGN KEY (`id_mahasiswa_pelapor`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tiket_kategori` FOREIGN KEY (`id_kategori_advokasi`) REFERENCES `kategori_advokasi` (`id_kategori_advokasi`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bukti_advokasi` (
  `id_bukti` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_tiket` INT UNSIGNED NOT NULL,
  `nama_file_asli` VARCHAR(200) NOT NULL,
  `path_file` VARCHAR(255) NOT NULL,
  `tipe_mime` VARCHAR(80) NOT NULL,
  `ukuran_byte` INT UNSIGNED NOT NULL,
  `keterangan` VARCHAR(200) DEFAULT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_bukti`),
  CONSTRAINT `fk_bukti_tiket` FOREIGN KEY (`id_tiket`) REFERENCES `tiket_advokasi` (`id_tiket`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `eskalasi_advokasi` (
  `id_eskalasi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_tiket` INT UNSIGNED NOT NULL,
  `id_pengurus_pengeskalasi` INT UNSIGNED NOT NULL,
  `id_akun_tujuan` INT UNSIGNED NOT NULL,
  `level_eskalasi` ENUM('dosen_pembimbing_akademik','kaprodi_dosen','tendik_administrasi','pimpinan_fakultas') NOT NULL,
  `catatan_disposisi` TEXT NOT NULL,
  `status_eskalasi` ENUM('dikirim','diterima','ditindaklanjuti','selesai') NOT NULL DEFAULT 'dikirim',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_eskalasi`),
  CONSTRAINT `fk_eskalasi_tiket` FOREIGN KEY (`id_tiket`) REFERENCES `tiket_advokasi` (`id_tiket`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_eskalasi_pengurus` FOREIGN KEY (`id_pengurus_pengeskalasi`) REFERENCES `pengurus_hima` (`id_pengurus`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_eskalasi_akun_tujuan` FOREIGN KEY (`id_akun_tujuan`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tanggapan_advokasi` (
  `id_tanggapan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_tiket` INT UNSIGNED NOT NULL,
  `id_akun_penanggap` INT UNSIGNED NOT NULL,
  `isi_tanggapan` TEXT NOT NULL,
  `status_baru` ENUM('verifikasi_hima','dieskalasikan','diproses','selesai','ditolak') DEFAULT NULL,
  `is_resmi` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_tanggapan`),
  CONSTRAINT `fk_tanggapan_tiket` FOREIGN KEY (`id_tiket`) REFERENCES `tiket_advokasi` (`id_tiket`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tanggapan_akun` FOREIGN KEY (`id_akun_penanggap`) REFERENCES `akun_pengguna` (`id_akun`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Relasi M:N (5/5): mahasiswa_upvote_advokasi
CREATE TABLE IF NOT EXISTS `mahasiswa_upvote_advokasi` (
  `id_mahasiswa` INT UNSIGNED NOT NULL,
  `id_tiket` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mahasiswa`, `id_tiket`),
  CONSTRAINT `fk_upvote_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id_mahasiswa`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_upvote_tiket` FOREIGN KEY (`id_tiket`) REFERENCES `tiket_advokasi` (`id_tiket`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
