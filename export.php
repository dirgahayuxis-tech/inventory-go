<?php
require_once __DIR__ . '/config/database.php';
cekLogin();

$type = $_GET['type'] ?? 'devices';
if (!in_array($type, ['devices', 'contracts'], true)) {
    die('Tipe export tidak valid.');
}

$filename = $type === 'devices'
    ? 'laporan_perangkat_' . date('Ymd_His') . '.csv'
    : 'laporan_kontrak_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
// UTF-8 BOM agar karakter terbaca rapi di Microsoft Excel
fwrite($output, "\xEF\xBB\xBF");

if ($type === 'devices') {
    fputcsv($output, ['No', 'Serial Number', 'Nama Perangkat', 'Kategori', 'Kondisi Fisik', 'Status Aset'], ';');

    $stmt = $pdo->query("SELECT serial_number, nama_perangkat, kategori, kondisi, status FROM devices WHERE status != 'dihapus' ORDER BY id DESC");
    $no = 1;
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $no++,
            $row['serial_number'],
            $row['nama_perangkat'],
            $row['kategori'],
            strtoupper(str_replace('_', ' ', $row['kondisi'])),
            strtoupper(str_replace('_', ' ', $row['status'])),
        ], ';');
    }
} else {
    fputcsv($output, ['No', 'Nomor Kontrak', 'Perusahaan Klien', 'Nama PIC', 'No Telepon', 'Skema Perangkat', 'Total Unit', 'Tanggal Mulai', 'Tanggal Berakhir', 'Status Kontrak', 'Dibuat Oleh'], ';');

    $stmt = $pdo->query("
        SELECT c.nomor_kontrak, cl.nama_perusahaan, cl.nama_pic, cl.no_telepon,
               c.tanggal_mulai, c.tanggal_akhir, c.status_kontrak,
               COALESCE(u.nama_lengkap, 'Sistem') AS pembuat,
               (SELECT COUNT(*) FROM contract_devices cd WHERE cd.contract_id = c.id) AS total_unit,
               (SELECT GROUP_CONCAT(DISTINCT UPPER(cd.skema) SEPARATOR ', ') FROM contract_devices cd WHERE cd.contract_id = c.id) AS daftar_skema
        FROM contracts c
        JOIN clients cl ON c.client_id = cl.id
        LEFT JOIN users u ON c.created_by = u.id
        ORDER BY c.id DESC
    ");
    $no = 1;
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $no++,
            $row['nomor_kontrak'],
            $row['nama_perusahaan'],
            $row['nama_pic'],
            $row['no_telepon'] ?: '-',
            $row['daftar_skema'] ?: '-',
            $row['total_unit'] . ' Unit',
            tgl_indo($row['tanggal_mulai']),
            tgl_indo($row['tanggal_akhir']),
            strtoupper($row['status_kontrak']),
            $row['pembuat'],
        ], ';');
    }
}

fclose($output);
exit;
