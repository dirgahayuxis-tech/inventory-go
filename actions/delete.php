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
$adminOnlyDeletes = ['delete_device', 'delete_client', 'request_disposal'];
if (in_array($act, $adminOnlyDeletes, true) && ($_SESSION['role'] ?? '') !== 'admin') {
    $err = "Akses ditolak: Hanya Admin Gudang yang dapat melakukan penghapusan/pengajuan operasional.";
}

try {
    if ($err !== '') {
        // Skip processing — RBAC blocked
    // 1. Hapus Perangkat Langsung (Hanya jika belum pernah masuk kontrak atau perbaikan)
    } elseif ($act === 'delete_device') {
        $devId = $_POST['id'] ?? '';
        if (empty($devId)) {
            $err = "Perangkat tidak ditemukan.";
        } else {
            $cekKtr = $pdo->prepare("SELECT COUNT(*) FROM contract_devices WHERE device_id = ?");
            $cekKtr->execute([$devId]);
            $cekRep = $pdo->prepare("SELECT COUNT(*) FROM device_repairs WHERE device_id = ?");
            $cekRep->execute([$devId]);

            if ($cekKtr->fetchColumn() > 0 || $cekRep->fetchColumn() > 0) {
                $err = "Perangkat tidak dapat dihapus langsung karena memiliki riwayat kontrak atau perbaikan. Silakan gunakan fitur Penghapusan Aset (Disposal).";
            } else {
                $pdo->prepare("DELETE FROM devices WHERE id = ?")->execute([$devId]);
                $msg = "Perangkat berhasil dihapus dari inventaris.";
            }
        }

        // 2. Hapus Data Klien (Hard Delete)
    } elseif ($act === 'delete_client') {
        $clientId = $_POST['id'] ?? '';
        $cekKtr = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE client_id = ?");
        $cekKtr->execute([$clientId]);
        if ($cekKtr->fetchColumn() > 0) {
            $err = "Klien tidak dapat dihapus karena memiliki riwayat kontrak terdaftar.";
        } else {
            $pdo->prepare("DELETE FROM clients WHERE id = ?")->execute([$clientId]);
            $msg = "Data klien berhasil dihapus.";
        }

        // 3. Pengajuan Penghapusan Aset Perangkat
    } elseif ($act === 'request_disposal') {
        $devId = $_POST['device_id'] ?? '';
        $alasan = trim($_POST['alasan'] ?? '');

        if (empty($devId) || empty($alasan)) {
            $err = "Pilih perangkat dan masukkan alasan penghapusan aset!";
        } else {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO device_disposals (device_id, alasan, diajukan_oleh, status_approval) VALUES (?, ?, ?, 'pending')")
                ->execute([$devId, $alasan, $_SESSION['user_id']]);
            $pdo->prepare("UPDATE devices SET status = 'menunggu_hapus' WHERE id = ?")->execute([$devId]);
            $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Pengajuan Hapus Aset', ?)")
                ->execute([$devId, $_SESSION['user_id'], $alasan]);
            $pdo->commit();
            $msg = "Pengajuan penghapusan aset berhasil dikirim dan menunggu persetujuan Manajer.";
        }

        // 4. Persetujuan Penghapusan Aset oleh Manajer (Soft Delete)
    } elseif ($act === 'approve_disposal') {
        if (($_SESSION['role'] ?? '') !== 'manajer') {
            $err = "Akses ditolak. Tindakan ini hanya untuk Manajer.";
        } else {
            $disposalId = $_POST['disposal_id'] ?? '';
            $devId = $_POST['device_id'] ?? '';
            $kep = $_POST['keputusan'] ?? '';

            if (empty($disposalId) || empty($devId) || !in_array($kep, ['disetujui', 'ditolak'], true)) {
                $err = "Keputusan approval tidak valid.";
            } else {
                $pdo->beginTransaction();
                $pdo->prepare("UPDATE device_disposals SET status_approval = ?, disetujui_oleh = ?, tanggal_approval = NOW() WHERE id = ?")
                    ->execute([$kep, $_SESSION['user_id'], $disposalId]);

                if ($kep === 'disetujui') {
                    $pdo->prepare("UPDATE devices SET status = 'dihapus' WHERE id = ?")->execute([$devId]);
                    $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Penghapusan Disetujui', 'Aset resmi dihapus dari inventaris aktif')")
                        ->execute([$devId, $_SESSION['user_id']]);
                    $msg = "Penghapusan inventaris telah DISETUJUI.";
                } else {
                    $pdo->prepare("UPDATE devices SET status = 'tersedia' WHERE id = ?")->execute([$devId]);
                    $pdo->prepare("INSERT INTO device_logs (device_id, user_id, aksi, keterangan) VALUES (?, ?, 'Penghapusan Ditolak', 'Pengajuan ditolak oleh Manajer')")
                        ->execute([$devId, $_SESSION['user_id']]);
                    $msg = "Pengajuan penghapusan DITOLAK. Status perangkat dikembalikan ke Gudang.";
                }
                $pdo->commit();
            }
        }

        // 5. Hapus Akun User (Khusus Manajer)
    } elseif ($act === 'delete_user') {
        if (($_SESSION['role'] ?? '') !== 'manajer') {
            $err = "Akses ditolak. Tindakan ini hanya untuk Manajer.";
        } else {
            $targetUserId = $_POST['user_id'] ?? '';
            if ($targetUserId == $_SESSION['user_id']) {
                $err = "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif digunakan.";
            } else {
                try {
                    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$targetUserId]);
                    $msg = "Akun pengguna berhasil dihapus.";
                } catch (Exception $ex) {
                    $err = "Akun tidak dapat dihapus karena tercatat dalam riwayat transaksi/aktivitas sistem.";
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
