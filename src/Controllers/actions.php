<?php
declare(strict_types=1);

/**
 * Menangani seluruh aksi POST (mutasi data) dengan proteksi CSRF, RBAC,
 * Prepared Statements, validasi upload ketat, serta automasi notifikasi & log aktivitas.
 */
function handle_post_action(string $page): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }

    switch ($page) {
        case 'login':
            require_valid_csrf('?page=login');
            $identity = trim($_POST['identity'] ?? '');
            $password = (string) ($_POST['password'] ?? '');
            if ($identity === '' || $password === '') {
                set_flash('danger', 'Nama pengguna dan kata sandi wajib diisi.');
                redirect('?page=login');
            }
            $res = attempt_login($identity, $password);
            if ($res['ok']) {
                set_flash('success', 'Berhasil masuk ke portal SIPRO-INFO.');
                redirect('?page=dashboard');
            }
            set_flash('danger', $res['error']);
            redirect('?page=login');

        case 'aksi-bookmark':
            $user = require_role('mahasiswa');
            require_valid_csrf('?page=informasi');
            $idInfo = (int) ($_POST['id_informasi'] ?? 0);
            $added = toggle_bookmark((int) $user['id_mahasiswa'], $idInfo);
            set_flash('success', $added ? 'Informasi berhasil disimpan ke bookmark Anda.' : 'Informasi dihapus dari bookmark.');
            $back = $_POST['redirect_to'] ?? ('?page=detail-informasi&id=' . $idInfo);
            redirect($back);

        case 'aksi-komentar':
            $user = require_login();
            require_valid_csrf('?page=informasi');
            $idInfo = (int) ($_POST['id_informasi'] ?? 0);
            $isi = trim($_POST['isi_komentar'] ?? '');
            if ($idInfo <= 0 || $isi === '') {
                set_flash('danger', 'Komentar tidak boleh kosong.');
                redirect('?page=detail-informasi&id=' . $idInfo);
            }
            $stmt = db()->prepare('INSERT INTO komentar_informasi (id_informasi, id_akun, isi_komentar) VALUES (:i, :a, :k)');
            $stmt->execute(['i' => $idInfo, 'a' => (int) $user['id_akun'], 'k' => $isi]);
            log_activity((int) $user['id_akun'], 'KOMENTAR_INFORMASI', 'informasi', $idInfo, 'Menambahkan komentar pada informasi #' . $idInfo . '.');
            set_flash('success', 'Komentar Anda telah ditambahkan.');
            redirect('?page=detail-informasi&id=' . $idInfo);

        case 'aksi-lapor-konten':
            $user = require_login();
            require_valid_csrf('?page=informasi');
            $idInfo = (int) ($_POST['id_informasi'] ?? 0);
            $alasan = $_POST['alasan_laporan'] ?? 'lainnya';
            $detail = trim($_POST['detail_laporan'] ?? '');
            $allowedAlasan = ['informasi_palsu', 'kedaluwarsa', 'duplikat', 'bahasa_tidak_pantaz', 'pelanggaran_aturan', 'lainnya'];
            if ($idInfo <= 0 || $detail === '' || !in_array($alasan, $allowedAlasan, true)) {
                set_flash('danger', 'Lengkapi alasan dan detail laporan konten.');
                redirect('?page=detail-informasi&id=' . $idInfo);
            }
            $stmt = db()->prepare('INSERT INTO laporan_konten (id_informasi, id_akun_pelapor, alasan_laporan, detail_laporan) VALUES (:i, :a, :al, :dt)');
            $stmt->execute(['i' => $idInfo, 'a' => (int) $user['id_akun'], 'al' => $alasan, 'dt' => $detail]);
            notify_role_accounts('pengurus_hima', 'evaluasi', 'Laporan Konten Masuk', 'Ada laporan konten baru dari pengguna pada informasi #' . $idInfo . '.', '?page=moderasi', (int) $user['id_akun']);
            log_activity((int) $user['id_akun'], 'LAPOR_KONTEN', 'informasi', $idInfo, 'Melaporkan konten informasi #' . $idInfo . ' dengan alasan ' . $alasan . '.');
            set_flash('success', 'Laporan konten telah diteruskan ke Pengurus HIMA dan Dosen.');
            redirect('?page=detail-informasi&id=' . $idInfo);

        case 'aksi-daftar-lomba':
            $user = require_role('mahasiswa');
            require_valid_csrf('?page=informasi');
            $idInfo = (int) ($_POST['id_informasi'] ?? 0);
            $idLomba = (int) ($_POST['id_lomba'] ?? 0);
            $tipe = ($_POST['tipe'] ?? 'individu') === 'tim' ? 'tim' : 'individu';
            $idMhs = (int) $user['id_mahasiswa'];
            $idDosen = !empty($_POST['id_dosen']) ? (int) $_POST['id_dosen'] : 0;

            if ($idLomba <= 0) {
                set_flash('danger', 'Data lomba tidak ditemukan.');
                redirect('?page=informasi');
            }

            // Cek apakah mahasiswa sudah terdaftar di lomba ini
            $chk = db()->prepare('SELECT 1 FROM mahasiswa_daftar_lomba WHERE id_mahasiswa = :m AND id_lomba = :l');
            $chk->execute(['m' => $idMhs, 'l' => $idLomba]);
            if ($chk->fetchColumn()) {
                set_flash('warning', 'Anda sudah terdaftar pada perlombaan ini.');
                redirect('?page=tim-lomba');
            }

            try {
                db()->beginTransaction();
                $idTim = null;

                if ($tipe === 'tim') {
                    $namaTim = trim($_POST['nama_tim'] ?? '');
                    $judulKarya = trim($_POST['judul_karya'] ?? '');
                    if ($namaTim === '' || $judulKarya === '') {
                        throw new RuntimeException('Nama tim dan judul karya wajib diisi.');
                    }
                    $tStmt = db()->prepare('INSERT INTO tim_lomba (id_lomba, id_ketua_mahasiswa, nama_tim, judul_karya, status_tim) VALUES (:l, :k, :nt, :jk, "terdaftar")');
                    $tStmt->execute(['l' => $idLomba, 'k' => $idMhs, 'nt' => $namaTim, 'jk' => $judulKarya]);
                    $idTim = (int) db()->lastInsertId();

                    $aStmt = db()->prepare('INSERT INTO anggota_tim_lomba (id_tim, id_mahasiswa, peran_dalam_tim, status_undangan, tanggal_konfirmasi) VALUES (:t, :m, "ketua", "diterima", NOW())');
                    $aStmt->execute(['t' => $idTim, 'm' => $idMhs]);

                    $anggotaIds = $_POST['anggota_ids'] ?? [];
                    if (is_array($anggotaIds)) {
                        $invStmt = db()->prepare('INSERT IGNORE INTO anggota_tim_lomba (id_tim, id_mahasiswa, peran_dalam_tim, status_undangan) VALUES (:t, :m, "anggota", "diundang")');
                        $akMhsStmt = db()->prepare('SELECT id_akun FROM mahasiswa WHERE id_mahasiswa = :m');
                        foreach ($anggotaIds as $agId) {
                            $agInt = (int) $agId;
                            if ($agInt > 0 && $agInt !== $idMhs) {
                                $invStmt->execute(['t' => $idTim, 'm' => $agInt]);
                                $akMhsStmt->execute(['m' => $agInt]);
                                $akTarget = (int) $akMhsStmt->fetchColumn();
                                if ($akTarget > 0) {
                                    create_notification($akTarget, 'lomba', 'Undangan Tim Lomba', $user['nama_lengkap'] . ' mengundang Anda bergabung ke tim "' . $namaTim . '".', '?page=tim-lomba');
                                }
                            }
                        }
                    }
                }

                $regStmt = db()->prepare('INSERT INTO mahasiswa_daftar_lomba (id_mahasiswa, id_lomba, id_tim, tipe_kepesertaan, status_pendaftaran) VALUES (:m, :l, :t, :tp, "terdaftar")');
                $regStmt->execute(['m' => $idMhs, 'l' => $idLomba, 't' => $idTim, 'tp' => $tipe]);

                if ($idDosen > 0) {
                    $catatan = trim($_POST['catatan_bimbingan'] ?? 'Mohon kesediaan Bapak/Ibu menjadi dosen pembimbing kami.');
                    $bimStmt = db()->prepare('INSERT INTO dosen_bimbing_lomba (id_dosen, id_lomba, id_tim, id_mahasiswa_pemohon, status_bimbingan, catatan_bimbingan) VALUES (:d, :l, :t, :m, "diajukan", :c)');
                    $bimStmt->execute(['d' => $idDosen, 'l' => $idLomba, 't' => $idTim, 'm' => $idMhs, 'c' => $catatan]);

                    $dosAkunStmt = db()->prepare('SELECT id_akun FROM dosen WHERE id_dosen = :d');
                    $dosAkunStmt->execute(['d' => $idDosen]);
                    $dosAkun = (int) $dosAkunStmt->fetchColumn();
                    if ($dosAkun > 0) {
                        create_notification($dosAkun, 'bimbingan', 'Permohonan Bimbingan Lomba', $user['nama_lengkap'] . ' mengajukan permohonan bimbingan lomba.', '?page=tim-lomba');
                    }
                }

                log_activity((int) $user['id_akun'], 'DAFTAR_LOMBA', 'detail_lomba', $idLomba, 'Mendaftar lomba #' . $idLomba . ' (' . $tipe . ').');
                db()->commit();
                set_flash('success', 'Pendaftaran lomba berhasil disimpan!');
                redirect('?page=tim-lomba');
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                set_flash('danger', 'Gagal mendaftar lomba: ' . $e->getMessage());
                redirect('?page=detail-informasi&id=' . $idInfo);
            }

        case 'aksi-respon-undangan-tim':
            $user = require_role('mahasiswa');
            require_valid_csrf('?page=tim-lomba');
            $idTim = (int) ($_POST['id_tim'] ?? 0);
            $keputusan = ($_POST['keputusan'] ?? '') === 'diterima' ? 'diterima' : 'ditolak';
            $idMhs = (int) $user['id_mahasiswa'];

            $stmt = db()->prepare('UPDATE anggota_tim_lomba SET status_undangan = :st, tanggal_konfirmasi = NOW() WHERE id_tim = :t AND id_mahasiswa = :m');
            $stmt->execute(['st' => $keputusan, 't' => $idTim, 'm' => $idMhs]);

            if ($keputusan === 'diterima') {
                $timStmt = db()->prepare('SELECT id_lomba FROM tim_lomba WHERE id_tim = :t');
                $timStmt->execute(['t' => $idTim]);
                $idLomba = (int) $timStmt->fetchColumn();
                if ($idLomba > 0) {
                    $reg = db()->prepare('INSERT IGNORE INTO mahasiswa_daftar_lomba (id_mahasiswa, id_lomba, id_tim, tipe_kepesertaan, status_pendaftaran) VALUES (:m, :l, :t, "tim", "terdaftar")');
                    $reg->execute(['m' => $idMhs, 'l' => $idLomba, 't' => $idTim]);
                }
            }
            log_activity((int) $user['id_akun'], 'RESPON_TIM_LOMBA', 'tim_lomba', $idTim, 'Mengubah status undangan tim #' . $idTim . ' menjadi ' . $keputusan . '.');
            set_flash('success', 'Keputusan undangan tim berhasil disimpan (' . $keputusan . ').');
            redirect('?page=tim-lomba');

        case 'aksi-respon-bimbingan':
            $user = require_role('dosen');
            require_valid_csrf('?page=tim-lomba');
            $idLomba = (int) ($_POST['id_lomba'] ?? 0);
            $idMhsPemohon = (int) ($_POST['id_mahasiswa_pemohon'] ?? 0);
            $status = $_POST['status_bimbingan'] ?? 'disetujui';
            $catatan = trim($_POST['catatan_bimbingan'] ?? '');
            if (!in_array($status, ['disetujui', 'ditolak', 'selesai'], true)) {
                $status = 'disetujui';
            }

            $stmt = db()->prepare(
                'UPDATE dosen_bimbing_lomba
                 SET status_bimbingan = :st, catatan_bimbingan = :cat, tanggal_persetujuan = IF(:st2 = "disetujui", NOW(), tanggal_persetujuan)
                 WHERE id_dosen = :d AND id_lomba = :l AND id_mahasiswa_pemohon = :m'
            );
            $stmt->execute([
                'st' => $status,
                'cat' => $catatan,
                'st2' => $status,
                'd' => (int) $user['id_dosen'],
                'l' => $idLomba,
                'm' => $idMhsPemohon,
            ]);

            $akStmt = db()->prepare('SELECT id_akun FROM mahasiswa WHERE id_mahasiswa = :m');
            $akStmt->execute(['m' => $idMhsPemohon]);
            $akMhs = (int) $akStmt->fetchColumn();
            if ($akMhs > 0) {
                create_notification($akMhs, 'bimbingan', 'Status Bimbingan Lomba Diperbarui', $user['nama_lengkap'] . ' memperbarui status bimbingan Anda menjadi: ' . label_status($status) . '.', '?page=tim-lomba');
            }
            log_activity((int) $user['id_akun'], 'RESPON_BIMBINGAN', 'dosen_bimbing_lomba', $idLomba, 'Dosen memperbarui bimbingan lomba #' . $idLomba . ' menjadi ' . $status . '.');
            set_flash('success', 'Keputusan bimbingan lomba berhasil disimpan.');
            redirect('?page=tim-lomba');

        case 'aksi-simpan-informasi':
            $user = require_role(['pengurus_hima', 'dosen', 'tendik']);
            require_valid_csrf('?page=kelola-informasi');
            $idEdit = (int) ($_POST['id_informasi'] ?? 0);
            $jenis = ($_POST['jenis_informasi'] ?? 'pengumuman') === 'lomba' ? 'lomba' : 'pengumuman';
            $idKategori = (int) ($_POST['id_kategori'] ?? 0);
            $idSumber = (int) ($_POST['id_sumber'] ?? 0);
            $idProdi = !empty($_POST['id_prodi']) ? (int) $_POST['id_prodi'] : null;
            $judul = trim($_POST['judul'] ?? '');
            $ringkasan = trim($_POST['ringkasan'] ?? '');
            $isiKonten = trim($_POST['isi_konten'] ?? '');
            $statusPub = $_POST['status_publikasi'] ?? 'terbit';
            $prioritas = $_POST['prioritas'] ?? 'normal';
            $isPinned = !empty($_POST['is_pinned']) ? 1 : 0;

            if ($judul === '' || $isiKonten === '' || $idKategori <= 0 || $idSumber <= 0) {
                set_flash('danger', 'Judul, kategori, sumber instansi, dan isi konten wajib diisi.');
                redirect('?page=kelola-informasi' . ($idEdit ? '&edit=' . $idEdit : ''));
            }

            $uploadRes = null;
            if (!empty($_FILES['lampiran_file']) && ($_FILES['lampiran_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploadRes = handle_secure_upload($_FILES['lampiran_file'], 'lampiran');
                if (!$uploadRes['ok']) {
                    set_flash('danger', $uploadRes['error']);
                    redirect('?page=kelola-informasi' . ($idEdit ? '&edit=' . $idEdit : ''));
                }
            }

            try {
                db()->beginTransaction();
                $idKurator = !empty($user['id_pengurus']) ? (int) $user['id_pengurus'] : null;

                if ($idEdit > 0) {
                    // Ambil data lama untuk riwayat_revisi_konten
                    $oldStmt = db()->prepare('SELECT judul, isi_konten FROM informasi WHERE id_informasi = :id LIMIT 1');
                    $oldStmt->execute(['id' => $idEdit]);
                    $old = $oldStmt->fetch();
                    if (!$old) {
                        throw new RuntimeException('Konten tidak ditemukan.');
                    }

                    $verStmt = db()->prepare('SELECT COALESCE(MAX(versi_ke), 0) + 1 FROM riwayat_revisi_konten WHERE id_informasi = :id');
                    $verStmt->execute(['id' => $idEdit]);
                    $nextVer = (int) $verStmt->fetchColumn();

                    $evStmt = db()->prepare('SELECT id_evaluasi FROM evaluasi_takedown WHERE id_informasi = :id AND status_tindak_lanjut IN ("menunggu_hima","sedang_direvisi") ORDER BY created_at DESC LIMIT 1');
                    $evStmt->execute(['id' => $idEdit]);
                    $idEval = $evStmt->fetchColumn() ?: null;

                    $revStmt = db()->prepare('INSERT INTO riwayat_revisi_konten (id_informasi, id_evaluasi, id_akun_perevisi, versi_ke, judul_sebelumnya, isi_sebelumnya, ringkasan_perubahan) VALUES (:ii, :ie, :ia, :v, :jl, :il, :rp)');
                    $revStmt->execute([
                        'ii' => $idEdit,
                        'ie' => $idEval,
                        'ia' => (int) $user['id_akun'],
                        'v' => $nextVer,
                        'jl' => $old['judul'],
                        'il' => $old['isi_konten'],
                        'rp' => trim($_POST['ringkasan_perubahan'] ?? 'Pembaruan konten oleh ' . $user['nama_lengkap']),
                    ]);

                    $upd = db()->prepare(
                        'UPDATE informasi
                         SET id_kategori = :kat, id_sumber = :sum, id_prodi = :prodi,
                             id_pengurus_kurator = COALESCE(:kur, id_pengurus_kurator),
                             judul = :judul, ringkasan = :ring, isi_konten = :isi,
                             status_publikasi = :st, prioritas = :prio, is_pinned = :pin,
                             tanggal_terbit = IF(:st2 = "terbit" AND tanggal_terbit IS NULL, NOW(), tanggal_terbit)
                         WHERE id_informasi = :id'
                    );
                    $upd->execute([
                        'kat' => $idKategori, 'sum' => $idSumber, 'prodi' => $idProdi,
                        'kur' => $idKurator, 'judul' => $judul, 'ring' => $ringkasan,
                        'isi' => $isiKonten, 'st' => $statusPub, 'prio' => $prioritas,
                        'pin' => $isPinned, 'st2' => $statusPub, 'id' => $idEdit,
                    ]);

                    if ($idEval) {
                        $evUpd = db()->prepare('UPDATE evaluasi_takedown SET status_tindak_lanjut = "selesai", resolved_at = NOW() WHERE id_evaluasi = :ev');
                        $evUpd->execute(['ev' => $idEval]);
                    }
                    $targetId = $idEdit;
                    $aksiLog = 'REVISI_INFORMASI';
                } else {
                    $ins = db()->prepare(
                        'INSERT INTO informasi (id_kategori, id_sumber, id_prodi, id_akun_pembuat, id_pengurus_kurator, jenis_informasi, judul, slug, ringkasan, isi_konten, status_publikasi, prioritas, is_pinned, tanggal_terbit)
                         VALUES (:kat, :sum, :prodi, :pembuat, :kur, :jenis, :judul, :slug, :ring, :isi, :st, :prio, :pin, IF(:st2 = "terbit", NOW(), NULL))'
                    );
                    $ins->execute([
                        'kat' => $idKategori, 'sum' => $idSumber, 'prodi' => $idProdi,
                        'pembuat' => (int) $user['id_akun'], 'kur' => $idKurator,
                        'jenis' => $jenis, 'judul' => $judul, 'slug' => slugify($judul),
                        'ring' => $ringkasan, 'isi' => $isiKonten, 'st' => $statusPub,
                        'prio' => $prioritas, 'pin' => $isPinned, 'st2' => $statusPub,
                    ]);
                    $targetId = (int) db()->lastInsertId();
                    $aksiLog = 'BUAT_INFORMASI';
                }

                if ($jenis === 'lomba') {
                    $idMaster = !empty($_POST['id_master_lomba']) ? (int) $_POST['id_master_lomba'] : null;
                    $edisi = (int) ($_POST['edisi_tahun'] ?? date('Y'));
                    $tingkat = $_POST['tingkat_lomba'] ?? 'nasional';
                    $mode = $_POST['mode_kepesertaan'] ?? 'tim';
                    $batas = str_replace('T', ' ', $_POST['batas_pendaftaran'] ?? date('Y-m-d 23:59:00')) . ':00';
                    $batas = substr($batas, 0, 19);
                    $tglPel = $_POST['tanggal_pelaksanaan'] ?? date('Y-m-d');
                    $biaya = (float) ($_POST['biaya_pendaftaran'] ?? 0);
                    $lokasi = trim($_POST['lokasi_pelaksanaan'] ?? 'Daring');

                    $chkDl = db()->prepare('SELECT id_lomba FROM detail_lomba WHERE id_informasi = :id');
                    $chkDl->execute(['id' => $targetId]);
                    $existLomba = $chkDl->fetchColumn();

                    if ($existLomba) {
                        $dlUpd = db()->prepare('UPDATE detail_lomba SET id_master_lomba = :ml, edisi_tahun = :ed, tingkat_lomba = :tl, mode_kepesertaan = :mk, batas_pendaftaran = :bp, tanggal_pelaksanaan = :tp, biaya_pendaftaran = :by, lokasi_pelaksanaan = :lok WHERE id_lomba = :idl');
                        $dlUpd->execute(['ml' => $idMaster, 'ed' => $edisi, 'tl' => $tingkat, 'mk' => $mode, 'bp' => $batas, 'tp' => $tglPel, 'by' => $biaya, 'lok' => $lokasi, 'idl' => $existLomba]);
                    } else {
                        $dlIns = db()->prepare('INSERT INTO detail_lomba (id_informasi, id_master_lomba, edisi_tahun, tingkat_lomba, mode_kepesertaan, batas_pendaftaran, tanggal_pelaksanaan, biaya_pendaftaran, lokasi_pelaksanaan) VALUES (:ii, :ml, :ed, :tl, :mk, :bp, :tp, :by, :lok)');
                        $dlIns->execute(['ii' => $targetId, 'ml' => $idMaster, 'ed' => $edisi, 'tl' => $tingkat, 'mk' => $mode, 'bp' => $batas, 'tp' => $tglPel, 'by' => $biaya, 'lok' => $lokasi]);
                        $newIdLomba = (int) db()->lastInsertId();

                        $hadNom = (float) ($_POST['hadiah_nominal'] ?? 0);
                        $hadPer = trim($_POST['hadiah_peringkat'] ?? 'Juara 1');
                        if ($hadNom > 0) {
                            $hIns = db()->prepare('INSERT INTO hadiah_lomba (id_lomba, peringkat, nominal_uang) VALUES (:il, :pr, :nm)');
                            $hIns->execute(['il' => $newIdLomba, 'pr' => $hadPer ?: 'Juara 1', 'nm' => $hadNom]);
                        }
                    }
                }

                if ($uploadRes && $uploadRes['ok']) {
                    $d = $uploadRes['data'];
                    $lIns = db()->prepare('INSERT INTO lampiran_informasi (id_informasi, nama_file_asli, path_file, tipe_mime, ukuran_byte) VALUES (:ii, :nf, :pf, :tm, :ub)');
                    $lIns->execute(['ii' => $targetId, 'nf' => $d['nama_file_asli'], 'pf' => $d['path_file'], 'tm' => $d['tipe_mime'], 'ub' => $d['ukuran_byte']]);
                }

                if ($statusPub === 'terbit') {
                    notify_role_accounts('mahasiswa', 'publikasi', 'Informasi Baru Terbit', $judul, '?page=detail-informasi&id=' . $targetId, (int) $user['id_akun']);
                }
                log_activity((int) $user['id_akun'], $aksiLog, 'informasi', $targetId, $aksiLog . ': ' . $judul . ' (status: ' . $statusPub . ').');
                db()->commit();
                set_flash('success', 'Konten informasi berhasil disimpan.');
                redirect('?page=kelola-informasi');
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                set_flash('danger', 'Gagal menyimpan konten: ' . $e->getMessage());
                redirect('?page=kelola-informasi');
            }

        case 'aksi-kurasi-informasi':
            $user = require_role('pengurus_hima');
            require_valid_csrf('?page=kelola-informasi');
            $idInfo = (int) ($_POST['id_informasi'] ?? 0);
            $stmt = db()->prepare('UPDATE informasi SET status_publikasi = "terbit", id_pengurus_kurator = :kur, tanggal_terbit = COALESCE(tanggal_terbit, NOW()) WHERE id_informasi = :id');
            $stmt->execute(['kur' => $user['id_pengurus'] ? (int) $user['id_pengurus'] : null, 'id' => $idInfo]);
            notify_role_accounts('mahasiswa', 'publikasi', 'Konten Baru Lolos Kurasi', 'Informasi #' . $idInfo . ' telah dikurasi dan diterbitkan oleh Pengurus HIMA.', '?page=detail-informasi&id=' . $idInfo, (int) $user['id_akun']);
            log_activity((int) $user['id_akun'], 'KURASI_TERBIT', 'informasi', $idInfo, 'Pengurus HIMA mengkurasi dan menerbitkan informasi #' . $idInfo . '.');
            set_flash('success', 'Konten berhasil dikurasi dan diterbitkan ke portal.');
            redirect('?page=kelola-informasi');

        case 'aksi-simpan-hasil-lomba':
            $user = require_role(['pengurus_hima', 'dosen', 'tendik']);
            require_valid_csrf('?page=kelola-hasil');
            $idLomba = (int) ($_POST['id_lomba'] ?? 0);
            $idTim = !empty($_POST['id_tim']) ? (int) $_POST['id_tim'] : null;
            $idMhs = !empty($_POST['id_mahasiswa']) ? (int) $_POST['id_mahasiswa'] : null;
            $peringkat = trim($_POST['peringkat_juara'] ?? '');
            $kategori = trim($_POST['kategori_kejuaraan'] ?? '');
            $skor = $_POST['skor_nilai'] !== '' ? (float) $_POST['skor_nilai'] : null;
            $catatan = trim($_POST['catatan_prestasi'] ?? '');

            if ($idLomba <= 0 || $peringkat === '') {
                set_flash('danger', 'Pilih kompetisi dan isi peringkat juara.');
                redirect('?page=kelola-hasil');
            }

            $fileSertifikat = null;
            if (!empty($_FILES['file_sertifikat']) && ($_FILES['file_sertifikat']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = handle_secure_upload($_FILES['file_sertifikat'], 'sertifikat');
                if (!$up['ok']) {
                    set_flash('danger', $up['error']);
                    redirect('?page=kelola-hasil');
                }
                $fileSertifikat = $up['data']['path_file'];
            }

            $ins = db()->prepare('INSERT INTO hasil_pengumuman_lomba (id_lomba, id_tim, id_mahasiswa, id_akun_penginput, peringkat_juara, kategori_kejuaraan, skor_nilai, catatan_prestasi, file_sertifikat, status_verifikasi) VALUES (:il, :it, :im, :ia, :pr, :kt, :sk, :ct, :fs, "terverifikasi")');
            $ins->execute([
                'il' => $idLomba, 'it' => $idTim, 'im' => $idMhs,
                'ia' => (int) $user['id_akun'], 'pr' => $peringkat,
                'kt' => $kategori ?: null, 'sk' => $skor, 'ct' => $catatan ?: null,
                'fs' => $fileSertifikat,
            ]);
            $idHasil = (int) db()->lastInsertId();
            notify_role_accounts('mahasiswa', 'lomba', 'Hasil Lomba Diumumkan', 'Hasil kejuaraan (' . $peringkat . ') telah dipublikasikan di Papan Juara.', '?page=hasil-lomba', (int) $user['id_akun']);
            log_activity((int) $user['id_akun'], 'INPUT_HASIL_LOMBA', 'hasil_pengumuman_lomba', $idHasil, 'Mengumumkan hasil lomba: ' . $peringkat . '.');
            set_flash('success', 'Hasil pengumuman lomba berhasil dipublikasikan.');
            redirect('?page=kelola-hasil');

        case 'aksi-evaluasi-konten':
            $user = require_role('dosen');
            require_valid_csrf('?page=moderasi');
            $idInfo = (int) ($_POST['id_informasi'] ?? 0);
            $jenis = $_POST['jenis_instruksi'] ?? 'revisi_minor';
            $catatan = trim($_POST['catatan_evaluasi'] ?? '');
            if ($idInfo <= 0 || $catatan === '' || !in_array($jenis, ['revisi_minor', 'revisi_mayor', 'takedown'], true)) {
                set_flash('danger', 'Lengkapi data evaluasi konten.');
                redirect('?page=moderasi');
            }

            try {
                db()->beginTransaction();
                $statusInfo = $jenis === 'takedown' ? 'takedown' : 'revisi';
                $statusTl = $jenis === 'takedown' ? 'takedown_diterapkan' : 'menunggu_hima';

                $evIns = db()->prepare('INSERT INTO evaluasi_takedown (id_informasi, id_dosen_evaluator, jenis_instruksi, catatan_evaluasi, status_tindak_lanjut) VALUES (:ii, :id, :jn, :cat, :st)');
                $evIns->execute(['ii' => $idInfo, 'id' => (int) $user['id_dosen'], 'jn' => $jenis, 'cat' => $catatan, 'st' => $statusTl]);
                $idEval = (int) db()->lastInsertId();

                $infoUpd = db()->prepare('UPDATE informasi SET status_publikasi = :st WHERE id_informasi = :ii');
                $infoUpd->execute(['st' => $statusInfo, 'ii' => $idInfo]);

                notify_role_accounts('pengurus_hima', 'evaluasi', 'Instruksi Evaluasi Dosen (' . label_status($jenis) . ')', $catatan, '?page=moderasi', (int) $user['id_akun']);
                log_activity((int) $user['id_akun'], 'EVALUASI_KONTEN', 'evaluasi_takedown', $idEval, 'Dosen memberikan instruksi ' . $jenis . ' pada informasi #' . $idInfo . '.');
                db()->commit();
                set_flash('success', 'Instruksi evaluasi/takedown berhasil dikirim ke Pengurus HIMA.');
                redirect('?page=moderasi');
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                set_flash('danger', 'Gagal menyimpan evaluasi: ' . $e->getMessage());
                redirect('?page=moderasi');
            }

        case 'aksi-tindaklanjut-evaluasi':
            $user = require_role('pengurus_hima');
            require_valid_csrf('?page=moderasi');
            $idEval = (int) ($_POST['id_evaluasi'] ?? 0);
            $evStmt = db()->prepare('SELECT id_informasi FROM evaluasi_takedown WHERE id_evaluasi = :id');
            $evStmt->execute(['id' => $idEval]);
            $idInfo = (int) $evStmt->fetchColumn();
            if ($idInfo > 0) {
                db()->prepare('UPDATE informasi SET status_publikasi = "takedown" WHERE id_informasi = :id')->execute(['id' => $idInfo]);
                db()->prepare('UPDATE evaluasi_takedown SET status_tindak_lanjut = "takedown_diterapkan", resolved_at = NOW() WHERE id_evaluasi = :id')->execute(['id' => $idEval]);
                log_activity((int) $user['id_akun'], 'TERAPKAN_TAKEDOWN', 'informasi', $idInfo, 'Pengurus HIMA menerapkan takedown informasi #' . $idInfo . '.');
                set_flash('success', 'Status takedown telah diterapkan pada informasi terkait.');
            }
            redirect('?page=moderasi');

        case 'aksi-status-laporan':
            $user = require_role(['pengurus_hima', 'dosen', 'tendik']);
            require_valid_csrf('?page=moderasi');
            $idLap = (int) ($_POST['id_laporan'] ?? 0);
            $st = ($_POST['status_laporan'] ?? '') === 'ditolak' ? 'ditolak' : 'ditindaklanjuti';
            db()->prepare('UPDATE laporan_konten SET status_laporan = :st WHERE id_laporan = :id')->execute(['st' => $st, 'id' => $idLap]);
            log_activity((int) $user['id_akun'], 'PROSES_LAPORAN_KONTEN', 'laporan_konten', $idLap, 'Memperbarui status laporan konten #' . $idLap . ' menjadi ' . $st . '.');
            set_flash('success', 'Status laporan konten berhasil diperbarui.');
            redirect('?page=moderasi');

        case 'aksi-buat-advokasi':
            $user = require_role('mahasiswa');
            require_valid_csrf('?page=advokasi');
            $idKat = (int) ($_POST['id_kategori_advokasi'] ?? 0);
            $urgensi = $_POST['tingkat_urgensi'] ?? 'sedang';
            $judul = trim($_POST['judul_aspirasi'] ?? '');
            $uraian = trim($_POST['uraian_masalah'] ?? '');
            $isPublik = !empty($_POST['is_publik']) ? 1 : 0;
            $isAnonim = !empty($_POST['is_anonim']) ? 1 : 0;

            if ($judul === '' || $uraian === '' || $idKat <= 0 || !in_array($urgensi, ['rendah', 'sedang', 'tinggi', 'darurat'], true)) {
                set_flash('danger', 'Lengkapi kategori, judul, dan uraian masalah tiket advokasi.');
                redirect('?page=advokasi');
            }

            $upBukti = null;
            if (!empty($_FILES['bukti_file']) && ($_FILES['bukti_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upBukti = handle_secure_upload($_FILES['bukti_file'], 'advokasi');
                if (!$upBukti['ok']) {
                    set_flash('danger', $upBukti['error']);
                    redirect('?page=advokasi');
                }
            }

            $kodeTiket = 'ADV-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $ins = db()->prepare('INSERT INTO tiket_advokasi (kode_tiket, id_mahasiswa_pelapor, id_kategori_advokasi, judul_aspirasi, uraian_masalah, tingkat_urgensi, is_anonim, is_publik, status_tiket) VALUES (:kd, :m, :kat, :jd, :ur, :ug, :an, :pb, "diajukan")');
            $ins->execute([
                'kd' => $kodeTiket, 'm' => (int) $user['id_mahasiswa'],
                'kat' => $idKat, 'jd' => $judul, 'ur' => $uraian,
                'ug' => $urgensi, 'an' => $isAnonim, 'pb' => $isPublik,
            ]);
            $idTiket = (int) db()->lastInsertId();

            if ($upBukti && $upBukti['ok']) {
                $d = $upBukti['data'];
                db()->prepare('INSERT INTO bukti_advokasi (id_tiket, nama_file_asli, path_file, tipe_mime, ukuran_byte) VALUES (:t, :nf, :pf, :tm, :ub)')
                    ->execute(['t' => $idTiket, 'nf' => $d['nama_file_asli'], 'pf' => $d['path_file'], 'tm' => $d['tipe_mime'], 'ub' => $d['ukuran_byte']]);
            }

            notify_role_accounts('pengurus_hima', 'advokasi', 'Tiket Advokasi Baru: ' . $kodeTiket, $judul, '?page=advokasi-detail&id=' . $idTiket, (int) $user['id_akun']);
            log_activity((int) $user['id_akun'], 'BUAT_TIKET_ADVOKASI', 'tiket_advokasi', $idTiket, 'Mengajukan tiket advokasi ' . $kodeTiket . '.');
            set_flash('success', 'Tiket advokasi ' . $kodeTiket . ' berhasil dikirim.');
            redirect('?page=advokasi-detail&id=' . $idTiket);

        case 'aksi-upvote-advokasi':
            $user = require_role('mahasiswa');
            require_valid_csrf('?page=advokasi-publik');
            $idTiket = (int) ($_POST['id_tiket'] ?? 0);
            $idMhs = (int) $user['id_mahasiswa'];
            $chk = db()->prepare('SELECT 1 FROM mahasiswa_upvote_advokasi WHERE id_mahasiswa = :m AND id_tiket = :t');
            $chk->execute(['m' => $idMhs, 't' => $idTiket]);
            if ($chk->fetchColumn()) {
                db()->prepare('DELETE FROM mahasiswa_upvote_advokasi WHERE id_mahasiswa = :m AND id_tiket = :t')->execute(['m' => $idMhs, 't' => $idTiket]);
                set_flash('info', 'Dukungan pada tiket advokasi dibatalkan.');
            } else {
                db()->prepare('INSERT INTO mahasiswa_upvote_advokasi (id_mahasiswa, id_tiket) VALUES (:m, :t)')->execute(['m' => $idMhs, 't' => $idTiket]);
                set_flash('success', 'Anda memberikan dukungan (upvote) pada aspirasi ini.');
            }
            redirect($_POST['redirect_to'] ?? '?page=advokasi-publik');

        case 'aksi-eskalasi-advokasi':
            $user = require_role('pengurus_hima');
            require_valid_csrf('?page=advokasi');
            $idTiket = (int) ($_POST['id_tiket'] ?? 0);
            $idTujuan = (int) ($_POST['id_akun_tujuan'] ?? 0);
            $level = $_POST['level_eskalasi'] ?? 'dosen_pembimbing_akademik';
            $catatan = trim($_POST['catatan_disposisi'] ?? '');

            if ($idTiket <= 0 || $idTujuan <= 0 || $catatan === '' || empty($user['id_pengurus'])) {
                set_flash('danger', 'Data eskalasi tidak lengkap.');
                redirect('?page=advokasi-detail&id=' . $idTiket);
            }

            db()->beginTransaction();
            try {
                db()->prepare('INSERT INTO eskalasi_advokasi (id_tiket, id_pengurus_pengeskalasi, id_akun_tujuan, level_eskalasi, catatan_disposisi, status_eskalasi) VALUES (:t, :p, :aj, :lv, :cat, "dikirim")')
                    ->execute(['t' => $idTiket, 'p' => (int) $user['id_pengurus'], 'aj' => $idTujuan, 'lv' => $level, 'cat' => $catatan]);
                db()->prepare('UPDATE tiket_advokasi SET status_tiket = "dieskalasikan" WHERE id_tiket = :t')->execute(['t' => $idTiket]);

                create_notification($idTujuan, 'advokasi', 'Eskalasi Tiket Advokasi', 'Pengurus HIMA mengeskalasikan tiket #' . $idTiket . ' kepada Anda: ' . $catatan, '?page=advokasi-detail&id=' . $idTiket);
                log_activity((int) $user['id_akun'], 'ESKALASI_ADVOKASI', 'tiket_advokasi', $idTiket, 'Mengeskalasikan tiket advokasi #' . $idTiket . ' ke akun #' . $idTujuan . '.');
                db()->commit();
                set_flash('success', 'Tiket berhasil dieskalasikan kepada Dosen/Tendik terkait.');
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                set_flash('danger', 'Gagal melakukan eskalasi: ' . $e->getMessage());
            }
            redirect('?page=advokasi-detail&id=' . $idTiket);

        case 'aksi-tanggapan-advokasi':
            $user = require_role(['pengurus_hima', 'dosen', 'tendik']);
            require_valid_csrf('?page=advokasi');
            $idTiket = (int) ($_POST['id_tiket'] ?? 0);
            $isi = trim($_POST['isi_tanggapan'] ?? '');
            $statusBaru = $_POST['status_baru'] ?? '';
            $validStatuses = ['verifikasi_hima', 'dieskalasikan', 'diproses', 'selesai', 'ditolak'];
            $statusParam = in_array($statusBaru, $validStatuses, true) ? $statusBaru : null;

            if ($idTiket <= 0 || $isi === '') {
                set_flash('danger', 'Isi tanggapan wajib diisi.');
                redirect('?page=advokasi-detail&id=' . $idTiket);
            }

            db()->prepare('INSERT INTO tanggapan_advokasi (id_tiket, id_akun_penanggap, isi_tanggapan, status_baru, is_resmi) VALUES (:t, :a, :isi, :st, 1)')
                ->execute(['t' => $idTiket, 'a' => (int) $user['id_akun'], 'isi' => $isi, 'st' => $statusParam]);

            if ($statusParam !== null) {
                db()->prepare('UPDATE tiket_advokasi SET status_tiket = :st WHERE id_tiket = :t')->execute(['st' => $statusParam, 't' => $idTiket]);
            }

            $pelStmt = db()->prepare('SELECT m.id_akun, t.kode_tiket FROM tiket_advokasi t JOIN mahasiswa m ON m.id_mahasiswa = t.id_mahasiswa_pelapor WHERE t.id_tiket = :t');
            $pelStmt->execute(['t' => $idTiket]);
            $pel = $pelStmt->fetch();
            if ($pel) {
                create_notification((int) $pel['id_akun'], 'advokasi', 'Tanggapan Baru pada ' . $pel['kode_tiket'], $user['nama_lengkap'] . ': ' . mb_substr($isi, 0, 120), '?page=advokasi-detail&id=' . $idTiket);
            }
            log_activity((int) $user['id_akun'], 'TANGGAPAN_ADVOKASI', 'tiket_advokasi', $idTiket, 'Memberikan tanggapan resmi pada tiket #' . $idTiket . '.');
            set_flash('success', 'Tanggapan resmi advokasi berhasil dikirim.');
            redirect('?page=advokasi-detail&id=' . $idTiket);

        case 'aksi-simpan-master':
            $user = require_role('tendik');
            require_valid_csrf('?page=master');
            $type = $_POST['master_type'] ?? '';
            try {
                if ($type === 'program_studi') {
                    db()->prepare('INSERT INTO program_studi (kode_prodi, nama_prodi, jenjang, fakultas) VALUES (:k, :n, :j, :f)')
                        ->execute(['k' => trim($_POST['kode_prodi'] ?? ''), 'n' => trim($_POST['nama_prodi'] ?? ''), 'j' => $_POST['jenjang'] ?? 'S1', 'f' => trim($_POST['fakultas'] ?? '')]);
                } elseif ($type === 'sumber_instansi') {
                    db()->prepare('INSERT INTO sumber_instansi (nama_instansi, tipe_instansi, kontak_resmi) VALUES (:n, :t, :k)')
                        ->execute(['n' => trim($_POST['nama_instansi'] ?? ''), 't' => $_POST['tipe_instansi'] ?? 'prodi', 'k' => trim($_POST['kontak_resmi'] ?? '')]);
                } elseif ($type === 'kategori_konten') {
                    db()->prepare('INSERT INTO kategori_konten (kode_kategori, nama_kategori, jenis_utama) VALUES (:k, :n, :j)')
                        ->execute(['k' => trim($_POST['kode_kategori'] ?? ''), 'n' => trim($_POST['nama_kategori'] ?? ''), 'j' => $_POST['jenis_utama'] ?? 'pengumuman']);
                } elseif ($type === 'kategori_advokasi') {
                    db()->prepare('INSERT INTO kategori_advokasi (kode_kategori, nama_kategori, target_unit_eskalasi) VALUES (:k, :n, :t)')
                        ->execute(['k' => trim($_POST['kode_kategori'] ?? ''), 'n' => trim($_POST['nama_kategori'] ?? ''), 't' => $_POST['target_unit_eskalasi'] ?? 'hima']);
                }
                log_activity((int) $user['id_akun'], 'TAMBAH_MASTER', $type, null, 'Tendik menambahkan data master ' . $type . '.');
                set_flash('success', 'Data master berhasil ditambahkan.');
            } catch (Throwable $e) {
                set_flash('danger', 'Gagal menambahkan data master (pastikan kode/nama belum terdaftar).');
            }
            redirect('?page=master');

        case 'aksi-baca-notifikasi':
            $user = require_login();
            require_valid_csrf('?page=notifikasi');
            mark_notifications_read((int) $user['id_akun']);
            set_flash('success', 'Seluruh notifikasi ditandai sudah dibaca.');
            redirect('?page=notifikasi');
    }

    return false;
}
