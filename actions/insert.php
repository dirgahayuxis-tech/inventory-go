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
$adminOnlyInserts = ['add_device', 'bulk_add_device', 'add_client', 'create_contract', 'add_repair'];
if (in_array($act, $adminOnlyInserts, true) && ($_SESSION['role'] ?? '') !== 'admin') {
    $err = "Akses ditolak: Hanya Admin Gudang yang dapat melakukan input operasional.";
}

try {
    if ($err !== '') {
        // Skip processing — RBAC blocked
    // 1. Tambah Perangkat Baru
    } elseif ($act === 'add_device') {
        $sn = strtoupper(trim($_POST['serial_number'] ?? ''));
        $nama = trim($_POST['nama_perangkat'] ?? '');
        $kat = trim($_POST['kategori'] ?? 'Lainnya');
        $kondisi = $_POST['kondisi'] ?? 'baik';

        if (empty($sn) || empty($nama)) {
            $err = "Serial Number dan Nama Perangkat wajib diisi!";
        } elseif (!in_array($kondisi, ['baik', 'rusak_ringan', 'rusak_berat'], true)) {
            $err = "Pilihan kondisi fisik tidak valid!";
        } else {
            $cek = $pdo->prepare("SELECT id FROM devices WHERE serial_number = ?");
            $cek->execute([$sn]);
            if ($cek->fetch()) {
                $err = "Serial Number '$sn' sudah terdaftar di database!";
            } else {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO devices (serial_number, nama_perangkat, kategori, kondisi, status) VALUES (?, ?, ?, ?, 'tersedia')")
                    ->execute([$sn, $nama, $kat, $kondisi]);
                $devId = $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Input Baru', ?)")
                    ->execute([$devId, $_SESSION['user_id'], "Perangkat baru ditambahkan ke gudang ($kat, Kondisi: " . strtoupper($kondisi) . ")"]);
                $pdo->commit();
                $msg = "Perangkat $sn berhasil ditambahkan ke inventaris.";
            }
        }

    // 2. Tambah Massal Perangkat (Bulk Input Serial Number)
    } elseif ($act === 'bulk_add_device') {
        $nama = trim($_POST['nama_perangkat'] ?? '');
        $kat = trim($_POST['kategori'] ?? 'Lainnya');
        $kondisi = $_POST['kondisi'] ?? 'baik';
        $rawSns = $_POST['serial_numbers'] ?? '';

        if (empty($nama)) {
            $err = "Nama / Model Perangkat wajib diisi!";
        } elseif (!in_array($kondisi, ['baik', 'rusak_ringan'], true)) {
            $err = "Pilihan kondisi fisik tidak valid!";
        } elseif (empty(trim($rawSns))) {
            $err = "Daftar Serial Number tidak boleh kosong!";
        } else {
            $lines = preg_split('/\r\n|\r|\n/', $rawSns);
            $cleanSns = [];
            foreach ($lines as $line) {
                $sn = strtoupper(trim($line));
                if ($sn !== '') {
                    $cleanSns[] = $sn;
                }
            }
            $uniqueSns = array_values(array_unique($cleanSns));

            if (empty($uniqueSns)) {
                $err = "Tidak ada Serial Number valid yang dapat diproses.";
            } else {
                $pdo->beginTransaction();
                $stmtCek = $pdo->prepare("SELECT id FROM devices WHERE serial_number = ?");
                $stmtInsertDev = $pdo->prepare("INSERT INTO devices (serial_number, nama_perangkat, kategori, kondisi, status) VALUES (?, ?, ?, ?, 'tersedia')");
                $stmtInsertLog = $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Input Massal', ?)");

                $addedCount = 0;
                $skippedSns = [];

                foreach ($uniqueSns as $sn) {
                    $stmtCek->execute([$sn]);
                    if ($stmtCek->fetch()) {
                        $skippedSns[] = $sn;
                    } else {
                        $stmtInsertDev->execute([$sn, $nama, $kat, $kondisi]);
                        $devId = $pdo->lastInsertId();
                        $stmtInsertLog->execute([
                            $devId,
                            $_SESSION['user_id'],
                            "Input massal perangkat ke gudang ($sn - $kat, Kondisi: " . strtoupper($kondisi) . ")"
                        ]);
                        $addedCount++;
                    }
                }
                $pdo->commit();

                if ($addedCount > 0) {
                    $msg = "Berhasil menambahkan $addedCount unit perangkat '$nama' ($kat) ke inventaris.";
                }

                if (!empty($skippedSns)) {
                    $skipMsg = count($skippedSns) . " Serial Number dilewati karena sudah terdaftar: " . implode(', ', $skippedSns);
                    $err = !empty($err) ? $err . " | " . $skipMsg : $skipMsg;
                }
            }
        }

    // 3. Tambah Klien Baru
    } elseif ($act === 'add_client') {
        $namaP = trim($_POST['nama_perusahaan'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $pic = trim($_POST['nama_pic'] ?? '');
        $telp = trim($_POST['no_telepon'] ?? '');

        if (empty($namaP) || empty($alamat) || empty($pic)) {
            $err = "Nama Perusahaan, Alamat, dan PIC wajib diisi!";
        } else {
            $pdo->prepare("INSERT INTO clients (nama_perusahaan, alamat, nama_pic, no_telepon) VALUES (?, ?, ?, ?)")
                ->execute([$namaP, $alamat, $pic, $telp]);
            $msg = "Data klien '$namaP' berhasil ditambahkan.";
        }

    // 3. Buat Kontrak Baru & Keluarkan Perangkat
    } elseif ($act === 'create_contract') {
        $selectedDevices = $_POST['devices'] ?? [];
        $nomor = strtoupper(trim($_POST['nomor_kontrak'] ?? ''));
        $clientId = $_POST['client_id'] ?? '';
        $tglMulai = $_POST['tanggal_mulai'] ?? '';
        $tglAkhir = $_POST['tanggal_akhir'] ?? '';

        $cekNomor = $pdo->prepare("SELECT id FROM contracts WHERE nomor_kontrak = ?");
        $cekNomor->execute([$nomor]);

        if (empty($nomor)) {
            $err = "Nomor kontrak wajib diisi!";
        } elseif ($cekNomor->fetch()) {
            $err = "Nomor kontrak '$nomor' sudah digunakan!";
        } elseif (empty($clientId)) {
            $err = "Pilih klien penerima kontrak.";
        } elseif (empty($tglMulai) || empty($tglAkhir)) {
            $err = "Periode tanggal kontrak wajib ditentukan.";
        } elseif (strtotime($tglAkhir) < strtotime($tglMulai)) {
            $err = "Tanggal akhir kontrak tidak boleh lebih awal dari tanggal mulai!";
        } elseif (empty($selectedDevices) || !is_array($selectedDevices)) {
            $err = "Pilih minimal 1 perangkat yang tersedia untuk dimasukkan ke kontrak.";
        } else {
            $stmtCl = $pdo->prepare("SELECT nama_perusahaan FROM clients WHERE id = ?");
            $stmtCl->execute([$clientId]);
            $namaKlien = $stmtCl->fetchColumn();

            if (!$namaKlien) {
                $err = "Klien yang dipilih tidak ditemukan.";
            } else {
                $pdo->beginTransaction();

                $pdo->prepare("INSERT INTO contracts (nomor_kontrak, client_id, tanggal_mulai, tanggal_akhir, status_kontrak, created_by) VALUES (?, ?, ?, ?, 'aktif', ?)")
                    ->execute([$nomor, $clientId, $tglMulai, $tglAkhir, $_SESSION['user_id']]);
                $contractId = $pdo->lastInsertId();

                foreach ($selectedDevices as $devId) {
                    $stmtCheck = $pdo->prepare("SELECT status FROM devices WHERE id = ?");
                    $stmtCheck->execute([$devId]);
                    $currentStatus = $stmtCheck->fetchColumn();

                    if ($currentStatus !== 'tersedia') {
                        throw new Exception("Perangkat ID $devId sudah tidak berstatus tersedia di gudang.");
                    }

                    $skema = $_POST['skema'][$devId] ?? 'pinjam';
                    $skema = ($skema === 'jual') ? 'jual' : 'pinjam';
                    $statusDev = ($skema === 'jual') ? 'terjual' : 'dipinjamkan';
                    $statusItem = ($skema === 'jual') ? 'hak_milik_klien' : 'aktif_di_klien';

                    $pdo->prepare("INSERT INTO contract_devices (contract_id, device_id, skema, tanggal_diserahkan, status_item) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$contractId, $devId, $skema, $tglMulai, $statusItem]);
                    $pdo->prepare("UPDATE devices SET status = ? WHERE id = ?")->execute([$statusDev, $devId]);

                    $aksiLog = ($skema === 'jual') ? 'Keluar Kontrak (Jual)' : 'Keluar Kontrak (Pinjam)';
                    $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, ?, ?)")
                        ->execute([$devId, $_SESSION['user_id'], $aksiLog, "Diserahkan ke $namaKlien (No: $nomor)"]);
                }
                $pdo->commit();
                $msg = "Kontrak $nomor berhasil dibuat dengan " . count($selectedDevices) . " unit perangkat.";
            }
        }

    // 4. Catat Tiket Perbaikan Baru
    } elseif ($act === 'add_repair') {
        $devId = $_POST['device_id'] ?? '';
        $desk = trim($_POST['deskripsi'] ?? '');
        $tek = trim($_POST['teknisi'] ?? '');

        if (empty($devId) || empty($desk) || empty($tek)) {
            $err = "Perangkat, deskripsi kerusakan, dan nama teknisi wajib diisi!";
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO device_repairs (device_id, tanggal_masuk, deskripsi_kerusakan, status_perbaikan, teknisi_pic) VALUES (?, CURDATE(), ?, 'proses', ?)")
                ->execute([$devId, $desk, $tek]);
            $pdo->prepare("UPDATE devices SET status = 'perbaikan', kondisi = CASE WHEN kondisi = 'rusak_berat' THEN 'rusak_berat' ELSE 'rusak_ringan' END WHERE id = ?")
                ->execute([$devId]);
            $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Masuk Perbaikan', ?)")
                ->execute([$devId, $_SESSION['user_id'], "Kerusakan: $desk (Teknisi: $tek)"]);
            $pdo->commit();
            $msg = "Perangkat berhasil dimasukkan ke antrean perbaikan.";
        }

    // 5. Tambah User Baru (Khusus Manajer)
    } elseif ($act === 'add_user') {
        if (($_SESSION['role'] ?? '') !== 'manajer') {
            $err = "Akses ditolak. Fitur ini hanya untuk Manajer.";
        } else {
            $uname = trim($_POST['username'] ?? '');
            $namaL = trim($_POST['nama_lengkap'] ?? '');
            $rawPw = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'admin';

            if (empty($uname) || empty($namaL) || empty($rawPw)) {
                $err = "Semua bidang user wajib diisi!";
            } elseif (!in_array($role, ['admin', 'manajer'], true)) {
                $err = "Role yang dipilih tidak valid!";
            } else {
                $cekU = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $cekU->execute([$uname]);
                if ($cekU->fetch()) {
                    $err = "Username '$uname' sudah dipakai!";
                } else {
                    $pw = password_hash($rawPw, PASSWORD_DEFAULT);
                    $pdo->prepare("INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)")
                        ->execute([$namaL, $uname, $pw, $role]);
                    $msg = "Akun pengguna '$uname' ($role) berhasil dibuat.";
                }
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
