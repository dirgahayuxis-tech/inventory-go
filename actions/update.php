<?php
// Pastikan sesi dan database siap (mendukung pemanggilan via require index.php maupun akses langsung)
$isDirect = !isset($pdo);
if ($isDirect) {
    require_once __DIR__ . '/../config/database.php';
    cekLogin();
}

$act = $act ?? $_POST['action'] ?? $_GET['action'] ?? '';
$msg = $msg ?? '';
$err = $err ?? '';

// --- RBAC: Blokir aksi operasional jika bukan admin ---
$adminOnlyUpdates = ['edit_device', 'edit_client', 'extend_contract', 'finish_contract', 'verify_return', 'finish_repair'];
if (in_array($act, $adminOnlyUpdates, true) && ($_SESSION['role'] ?? '') !== 'admin') {
    $err = "Akses ditolak: Hanya Admin Gudang yang dapat melakukan perubahan operasional.";
}

try {
    if ($err !== '') {
        // Skip processing — RBAC blocked
    // 1. Edit Data Perangkat (Termasuk Perbaikan Serial Number & Spesifikasi)
    } elseif ($act === 'edit_device') {
        $devId = $_POST['id'] ?? '';
        $sn = strtoupper(trim($_POST['serial_number'] ?? ''));
        $nama = trim($_POST['nama_perangkat'] ?? '');
        $kat = trim($_POST['kategori'] ?? 'Lainnya');
        $kondisi = $_POST['kondisi'] ?? 'baik';

        if (empty($devId) || empty($sn) || empty($nama)) {
            $err = "Serial Number dan Nama Perangkat tidak boleh kosong.";
        } elseif (!in_array($kondisi, ['baik', 'rusak_ringan', 'rusak_berat'], true)) {
            $err = "Pilihan kondisi tidak valid.";
        } else {
            $cekSn = $pdo->prepare("SELECT id FROM devices WHERE serial_number = ? AND id != ?");
            $cekSn->execute([$sn, $devId]);
            if ($cekSn->fetch()) {
                $err = "Serial Number '$sn' sudah digunakan oleh perangkat lain!";
            } else {
                $pdo->prepare("UPDATE devices SET serial_number = ?, nama_perangkat = ?, kategori = ?, kondisi = ? WHERE id = ?")
                    ->execute([$sn, $nama, $kat, $kondisi, $devId]);
                $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Update Data', ?)")
                    ->execute([$devId, $_SESSION['user_id'], "Pembaruan informasi perangkat ($sn - $nama)"]);
                $msg = "Data perangkat $sn berhasil diperbarui.";
            }
        }

    // 2. Edit Data Klien
    } elseif ($act === 'edit_client') {
        $clientId = $_POST['id'] ?? '';
        $namaP = trim($_POST['nama_perusahaan'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $pic = trim($_POST['nama_pic'] ?? '');
        $telp = trim($_POST['no_telepon'] ?? '');

        if (empty($clientId) || empty($namaP) || empty($alamat) || empty($pic)) {
            $err = "Nama Perusahaan, Alamat, dan PIC wajib diisi!";
        } else {
            $pdo->prepare("UPDATE clients SET nama_perusahaan = ?, alamat = ?, nama_pic = ?, no_telepon = ? WHERE id = ?")
                ->execute([$namaP, $alamat, $pic, $telp, $clientId]);
            $msg = "Data klien '$namaP' berhasil diperbarui.";
        }

    // 3. Perpanjang Kontrak
    } elseif ($act === 'extend_contract') {
        $ktrId = $_POST['contract_id'] ?? '';
        $tglBaru = $_POST['tanggal_akhir_baru'] ?? '';

        $stmtKtr = $pdo->prepare("SELECT tanggal_mulai, nomor_kontrak FROM contracts WHERE id = ?");
        $stmtKtr->execute([$ktrId]);
        $ktr = $stmtKtr->fetch();

        if (!$ktr) {
            $err = "Kontrak tidak ditemukan.";
        } elseif (empty($tglBaru) || strtotime($tglBaru) < strtotime($ktr['tanggal_mulai'])) {
            $err = "Tanggal perpanjangan tidak boleh lebih awal dari tanggal mulai kontrak.";
        } else {
            $pdo->prepare("UPDATE contracts SET tanggal_akhir = ?, status_kontrak = 'diperpanjang' WHERE id = ?")
                ->execute([$tglBaru, $ktrId]);
            $msg = "Masa berlaku kontrak {$ktr['nomor_kontrak']} berhasil diperpanjang hingga " . date('d/m/Y', strtotime($tglBaru)) . ".";
        }

    // 4. Selesaikan Kontrak
    } elseif ($act === 'finish_contract') {
        $ktrId = $_POST['contract_id'] ?? '';
        $cekPinjam = $pdo->prepare("SELECT COUNT(*) FROM contract_devices WHERE contract_id = ? AND status_item = 'aktif_di_klien'");
        $cekPinjam->execute([$ktrId]);
        if ($cekPinjam->fetchColumn() > 0) {
            $err = "Kontrak belum bisa diselesaikan karena masih ada perangkat pinjaman yang belum dikembalikan/ditarik.";
        } else {
            $pdo->prepare("UPDATE contracts SET status_kontrak = 'selesai' WHERE id = ?")->execute([$ktrId]);
            $msg = "Kontrak resmi ditandai Selesai.";
        }

    // 5. Verifikasi Pengembalian Perangkat
    } elseif ($act === 'verify_return') {
        $cdId = $_POST['cd_id'] ?? '';
        $devId = $_POST['device_id'] ?? '';
        $ktrId = $_POST['contract_id'] ?? '';
        $kondisi = $_POST['kondisi_fisik'] ?? 'baik';
        $catatan = trim($_POST['catatan'] ?? '');

        if (empty($cdId) || empty($devId)) {
            $err = "Data pengembalian tidak valid.";
        } elseif (!in_array($kondisi, ['baik', 'rusak_ringan', 'rusak_berat'], true)) {
            $err = "Kondisi fisik pengembalian tidak valid.";
        } else {
            $pdo->beginTransaction();

            $pdo->prepare("UPDATE contract_devices SET tanggal_dikembalikan = CURDATE(), status_item = 'dikembalikan', catatan_pengembalian = ? WHERE id = ?")
                ->execute([$catatan, $cdId]);

            $statusBaru = ($kondisi === 'baik') ? 'tersedia' : 'perbaikan';
            $pdo->prepare("UPDATE devices SET kondisi = ?, status = ? WHERE id = ?")->execute([$kondisi, $statusBaru, $devId]);

            if ($kondisi !== 'baik') {
                $pdo->prepare("INSERT INTO device_repairs (device_id, tanggal_masuk, deskripsi_kerusakan, status_perbaikan) VALUES (?, CURDATE(), ?, 'proses')")
                    ->execute([$devId, "Pengembalian: " . ($catatan ?: 'Rusak fisik saat penarikan')]);
            }

            $stmtSisa = $pdo->prepare("SELECT COUNT(*) FROM contract_devices WHERE contract_id = ? AND status_item = 'aktif_di_klien'");
            $stmtSisa->execute([$ktrId]);
            if ($stmtSisa->fetchColumn() == 0) {
                $pdo->prepare("UPDATE contracts SET status_kontrak = 'selesai' WHERE id = ?")->execute([$ktrId]);
            }

            $aksiLog = ($kondisi === 'baik') ? 'Pengembalian (Baik -> Gudang)' : 'Pengembalian (Rusak -> Perbaikan)';
            $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, ?, ?)")
                ->execute([$devId, $_SESSION['user_id'], $aksiLog, $catatan ?: 'Unit ditarik kembali dari klien']);
            $pdo->commit();
            $msg = "Verifikasi pengembalian berhasil. Status perangkat kini: " . strtoupper($statusBaru);
        }

    // 6. Update Hasil Perbaikan
    } elseif ($act === 'finish_repair') {
        $repairId = $_POST['repair_id'] ?? '';
        $devId = $_POST['device_id'] ?? '';
        $hasil = $_POST['hasil'] ?? 'selesai';
        $tek = trim($_POST['teknisi'] ?? '');

        if (empty($repairId) || empty($devId) || empty($tek)) {
            $err = "Data perbaikan dan nama teknisi wajib diisi.";
        } elseif (!in_array($hasil, ['selesai', 'tidak_bisa_diperbaiki'], true)) {
            $err = "Hasil perbaikan tidak valid.";
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE device_repairs SET tanggal_selesai = CURDATE(), status_perbaikan = ?, teknisi_pic = ? WHERE id = ?")
                ->execute([$hasil, $tek, $repairId]);

            if ($hasil === 'selesai') {
                $pdo->prepare("UPDATE devices SET status = 'tersedia', kondisi = 'baik' WHERE id = ?")->execute([$devId]);
                $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Perbaikan Selesai', ?)")
                    ->execute([$devId, $_SESSION['user_id'], "Selesai diperbaiki oleh teknisi $tek"]);
                $msg = "Perbaikan selesai, perangkat siap digunakan dan kembali tersedia di gudang.";
            } else {
                $pdo->prepare("UPDATE devices SET kondisi = 'rusak_berat' WHERE id = ?")->execute([$devId]);
                $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Gagal Diperbaiki', ?)")
                    ->execute([$devId, $_SESSION['user_id'], "Dinyatakan rusak permanen oleh $tek"]);
                $msg = "Perangkat dicatat rusak permanen. Silakan ajukan penghapusan aset.";
            }
            $pdo->commit();
        }

    // 7. Reset Password User (Khusus Manajer)
    } elseif ($act === 'reset_user_pw') {
        if (($_SESSION['role'] ?? '') !== 'manajer') {
            $err = "Akses ditolak. Fitur ini hanya untuk Manajer.";
        } else {
            $targetUserId = $_POST['user_id'] ?? '';
            $pwBaru = trim($_POST['password_baru'] ?? '');

            if (empty($targetUserId) || empty($pwBaru)) {
                $err = "Password baru tidak boleh kosong.";
            } else {
                $hashed = password_hash($pwBaru, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $targetUserId]);
                $msg = "Password pengguna berhasil diperbarui.";
            }
        }

    // 8. Ganti Password Mandiri (Untuk Semua Role: Admin & Manajer)
    } elseif ($act === 'change_own_password') {
        $pwLama = $_POST['password_lama'] ?? '';
        $pwBaru = $_POST['password_baru'] ?? '';
        $pwKonfirmasi = $_POST['konfirmasi_password'] ?? '';
        $userId = $_SESSION['user_id'] ?? 0;

        if (empty($pwLama) || empty($pwBaru) || empty($pwKonfirmasi)) {
            $err = "Semua kolom password wajib diisi.";
        } elseif (strlen($pwBaru) < 6) {
            $err = "Password baru minimal harus 6 karakter.";
        } elseif ($pwBaru !== $pwKonfirmasi) {
            $err = "Konfirmasi password baru tidak cocok.";
        } else {
            $stmtUser = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
            $stmtUser->execute([$userId]);
            $currentHash = $stmtUser->fetchColumn();

            if (!$currentHash || !password_verify($pwLama, $currentHash)) {
                $err = "Password lama yang Anda masukkan salah.";
            } else {
                $newHash = password_hash($pwBaru, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $userId]);
                $msg = "Password akun Anda berhasil diperbarui.";
            }
        }
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $err = "Terjadi kesalahan sistem: " . $e->getMessage();
}

// Jika diakses langsung via POST, redirect kembali dengan pesan flash
if ($isDirect) {
    if ($msg !== '') {
        $_SESSION['flash_msg'] = $msg;
    }
    if ($err !== '') {
        $_SESSION['flash_err'] = $err;
    }
    $referer = $_SERVER['HTTP_REFERER'] ?? '../index.php';
    header('Location: ' . $referer);
    exit;
}
