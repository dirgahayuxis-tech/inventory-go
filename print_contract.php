<?php
require_once __DIR__ . '/config/database.php';
cekLogin();

$contractId = (int)($_GET['id'] ?? 0);

if ($contractId <= 0) {
    die("ID Kontrak tidak valid.");
}

$stmt = $pdo->prepare("
    SELECT c.*, cl.nama_perusahaan, cl.alamat, cl.nama_pic, cl.no_telepon,
           COALESCE(u.nama_lengkap, 'Petugas Operasional') AS pembuat
    FROM contracts c
    JOIN clients cl ON c.client_id = cl.id
    LEFT JOIN users u ON c.created_by = u.id
    WHERE c.id = ?
");
$stmt->execute([$contractId]);
$contract = $stmt->fetch();

if (!$contract) {
    die("Data kontrak tidak ditemukan.");
}

$stmtDevices = $pdo->prepare("
    SELECT cd.*, d.serial_number, d.nama_perangkat, d.kategori, d.kondisi
    FROM contract_devices cd
    JOIN devices d ON cd.device_id = d.id
    WHERE cd.contract_id = ?
    ORDER BY cd.id ASC
");
$stmtDevices->execute([$contractId]);
$devices = $stmtDevices->fetchAll();

function tglIndo($tanggal) {
    if (!$tanggal || $tanggal === '0000-00-00') return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $pecah = explode('-', date('Y-m-d', strtotime($tanggal)));
    return (int)$pecah[2] . ' ' . $bulan[(int)$pecah[1]] . ' ' . $pecah[0];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontrak <?= htmlspecialchars($contract['nomor_kontrak']) ?> — <?= htmlspecialchars($contract['nama_perusahaan']) ?></title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 20px 0;
            font-size: 13px;
            line-height: 1.5;
        }
        .page-container {
            width: 210mm;
            min-height: 297mm;
            padding: 20mm;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 4px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            position: relative;
            box-sizing: border-box;
        }
        /* Kop Surat */
        .kop-surat {
            border-bottom: 3px double #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .kop-logo {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 22px;
            letter-spacing: 0.5px;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .kop-logo .dot {
            width: 12px;
            height: 12px;
            background-color: #dc2626;
            border-radius: 50%;
            display: inline-block;
        }
        .kop-sub {
            font-size: 11px;
            color: #475569;
            margin-top: 2px;
            line-height: 1.4;
        }
        /* Dokumen Title */
        .doc-title {
            text-align: center;
            margin-bottom: 24px;
        }
        .doc-title h5 {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
            color: #0f172a;
        }
        .doc-title .doc-number {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
        }
        /* Section Tables */
        .identity-table td {
            padding: 4px 6px;
            vertical-align: top;
            font-size: 12.5px;
        }
        .identity-table td.label-col {
            width: 130px;
            color: #475569;
            font-weight: 500;
        }
        .table-custom {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 16px;
        }
        .table-custom th {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
            font-size: 11.5px;
            text-transform: uppercase;
            font-weight: 700;
            color: #334155;
            text-align: left;
        }
        .table-custom td {
            border: 1px solid #cbd5e1;
            padding: 7px 10px;
            font-size: 12px;
            vertical-align: middle;
        }
        .badge-skema {
            display: inline-block;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 700;
            border-radius: 4px;
            text-transform: uppercase;
        }
        .badge-pinjam {
            background-color: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
        }
        .badge-jual {
            background-color: #fef3c7;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        /* Syarat Ketentuan */
        .sk-list {
            padding-left: 18px;
            margin-bottom: 24px;
            font-size: 12px;
            color: #334155;
        }
        .sk-list li {
            margin-bottom: 4px;
        }
        /* Tanda Tangan */
        .signature-box {
            margin-top: 35px;
        }
        .sig-col {
            text-align: center;
            width: 48%;
        }
        .sig-space {
            height: 75px;
        }
        .sig-name {
            font-weight: 700;
            text-decoration: underline;
            color: #0f172a;
            font-size: 13px;
        }
        .sig-role {
            font-size: 11.5px;
            color: #64748b;
        }
        /* Action Bar Screen Only */
        .action-bar {
            position: sticky;
            top: 15px;
            z-index: 999;
            width: 210mm;
            margin: 0 auto 15px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 16px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .action-bar {
                display: none !important;
            }
            .page-container {
                width: 100%;
                min-height: auto;
                box-shadow: none;
                padding: 0;
                margin: 0;
                border: none;
            }
            @page {
                size: A4;
                margin: 15mm 15mm 15mm 15mm;
            }
        }
    </style>
</head>
<body>

<!-- Floating Action Bar (Hanya tampil di layar) -->
<div class="action-bar d-print-none">
    <div class="d-flex align-items-center gap-2">
        <a href="index.php?page=contracts" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Kontrak
        </a>
        <span class="text-muted small">| Siap cetak atau simpan ke PDF resmi</span>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-danger btn-sm px-3 fw-semibold">
            <i class="bi bi-printer-fill me-1"></i> Cetak / Simpan PDF
        </button>
    </div>
</div>

<div class="page-container">
    <!-- Kop Surat Perusahaan -->
    <div class="kop-surat d-flex justify-content-between align-items-center">
        <div>
            <div class="kop-logo">
                <span class="dot"></span> INVENTORY GO
            </div>
            <div class="kop-sub">
                <strong>Divisi Manajemen Aset & Infrastruktur Jaringan</strong><br>
                Gedung Graha Data Nusantara, Lantai 4 &bull; Telp: (021) 8299-1000 &bull; Email: operasional@inventorygo.co.id
            </div>
        </div>
        <div class="text-end" style="font-size: 11px; color: #64748b;">
            <span class="badge bg-dark-subtle text-dark border px-2 py-1">DOKUMEN RESMI</span><br>
            Tanggal: <?= tglIndo($contract['tanggal_mulai']) ?>
        </div>
    </div>

    <!-- Judul Dokumen -->
    <div class="doc-title">
        <h5>SURAT PERJANJIAN KONTRAK & BERITA ACARA SERAH TERIMA PERANGKAT</h5>
        <div class="doc-number">Nomor Kontrak: <?= htmlspecialchars($contract['nomor_kontrak']) ?></div>
    </div>

    <p style="font-size: 12.5px; margin-bottom: 12px; text-align: justify;">
        Pada hari ini, tanggal <strong><?= tglIndo($contract['tanggal_mulai']) ?></strong>, bertempat di lokasi operasional, telah dibuat dan disepakati Berita Acara Serah Terima Aset & Perjanjian Kontrak Perangkat Jaringan oleh dan antara para pihak di bawah ini:
    </p>

    <!-- Identitas Para Pihak -->
    <div class="row g-3 mb-3">
        <div class="col-6">
            <div class="border rounded-2 p-2 bg-light bg-opacity-50">
                <div class="fw-bold text-dark border-bottom pb-1 mb-2" style="font-size: 12px;">PIHAK PERTAMA (Penyedia Aset)</div>
                <table class="identity-table w-100">
                    <tr>
                        <td class="label-col">Institusi</td>
                        <td>: <strong>INVENTORY GO</strong></td>
                    </tr>
                    <tr>
                        <td class="label-col">Petugas</td>
                        <td>: <?= htmlspecialchars($contract['pembuat']) ?></td>
                    </tr>
                    <tr>
                        <td class="label-col">Jabatan</td>
                        <td>: Operasional & Inventaris Jaringan</td>
                    </tr>
                    <tr>
                        <td class="label-col">Keterangan</td>
                        <td>: Pihak penyerah aset perangkat</td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="col-6">
            <div class="border rounded-2 p-2 bg-light bg-opacity-50">
                <div class="fw-bold text-dark border-bottom pb-1 mb-2" style="font-size: 12px;">PIHAK KEDUA (Mitra / Klien)</div>
                <table class="identity-table w-100">
                    <tr>
                        <td class="label-col">Perusahaan</td>
                        <td>: <strong><?= htmlspecialchars($contract['nama_perusahaan']) ?></strong></td>
                    </tr>
                    <tr>
                        <td class="label-col">Nama PIC</td>
                        <td>: <?= htmlspecialchars($contract['nama_pic']) ?></td>
                    </tr>
                    <tr>
                        <td class="label-col">No. Telepon</td>
                        <td>: <?= htmlspecialchars($contract['no_telepon']) ?></td>
                    </tr>
                    <tr>
                        <td class="label-col">Lokasi Pasang</td>
                        <td>: <?= htmlspecialchars($contract['alamat']) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <p style="font-size: 12.5px; margin-bottom: 6px;">
        <strong>PIHAK PERTAMA</strong> menyerahkan kepada <strong>PIHAK KEDUA</strong>, dan <strong>PIHAK KEDUA</strong> menyatakan telah menerima sejumlah unit perangkat infrastruktur jaringan dalam kondisi baik dan lengkap dengan rincian sebagai berikut:
    </p>

    <!-- Tabel Daftar Perangkat -->
    <table class="table-custom">
        <thead>
            <tr>
                <th style="width: 35px; text-align: center;">No.</th>
                <th style="width: 170px;">Serial Number</th>
                <th>Nama / Tipe Perangkat</th>
                <th style="width: 120px;">Kategori</th>
                <th style="width: 110px; text-align: center;">Skema</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($devices)): ?>
                <tr>
                    <td colspan="5" class="text-center text-muted py-3">Tidak ada unit perangkat terdaftar dalam kontrak ini.</td>
                </tr>
            <?php else: $no = 1; foreach ($devices as $d): ?>
                <tr>
                    <td style="text-align: center;"><?= $no++ ?></td>
                    <td><code class="fw-bold text-dark" style="font-size: 12px;"><?= htmlspecialchars($d['serial_number']) ?></code></td>
                    <td class="fw-semibold"><?= htmlspecialchars($d['nama_perangkat']) ?></td>
                    <td><?= htmlspecialchars($d['kategori']) ?></td>
                    <td style="text-align: center;">
                        <?php if ($d['skema'] === 'jual'): ?>
                            <span class="badge-skema badge-jual">Jual Putus</span>
                        <?php else: ?>
                            <span class="badge-skema badge-pinjam">Pinjam / Sewa</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <!-- Periode & Syarat Ketentuan -->
    <div class="mb-3" style="font-size: 12.5px;">
        <strong>Masa Berlaku Kontrak:</strong><br>
        Perjanjian ini berlaku terhitung mulai tanggal <strong><?= tglIndo($contract['tanggal_mulai']) ?></strong> sampai dengan tanggal <strong><?= tglIndo($contract['tanggal_akhir']) ?></strong>.
    </div>

    <div style="font-size: 12px; font-weight: 700; color: #0f172a; margin-bottom: 4px;">Syarat & Ketentuan Perjanjian:</div>
    <ol class="sk-list">
        <li><strong>Tanggung Jawab Pemeliharaan:</strong> PIHAK KEDUA bertanggung jawab penuh menjaga, merawat, dan mengoperasikan perangkat pinjaman sesuai petunjuk teknis di lokasi pemasangan yang telah disepakati.</li>
        <li><strong>Kewajiban Pengembalian Aset:</strong> Seluruh perangkat berstatus <em>Pinjam / Sewa</em> wajib dikembalikan secara utuh kepada PIHAK PERTAMA dalam keadaan baik dan berfungsi normal paling lambat saat batas akhir kontrak berakhir.</li>
        <li><strong>Ganti Rugi Kerusakan:</strong> Kerusakan fisik berat, cacat permanen, atau kehilangan aset akibat kelalaian operasional PIHAK KEDUA menjadi beban tanggung jawab PIHAK KEDUA untuk biaya perbaikan atau penggantian unit sepadan.</li>
    </ol>

    <p style="font-size: 12.5px; margin-bottom: 10px;">
        Demikian Surat Perjanjian Kontrak dan Berita Acara Serah Terima ini dibuat dalam rangkap 2 (dua) bermaterai cukup dan memiliki kekuatan hukum yang sama bagi kedua belah pihak.
    </p>

    <!-- Kolom Tanda Tangan & Stempel -->
    <div class="signature-box d-flex justify-content-between align-items-center">
        <div class="sig-col">
            <div style="font-size: 12px; margin-bottom: 4px;">Yang Menerima,<br><strong>PIHAK KEDUA (Mitra / Klien)</strong></div>
            <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($contract['nama_perusahaan']) ?></div>
            <div class="sig-space"></div>
            <div class="sig-name"><?= htmlspecialchars($contract['nama_pic']) ?></div>
            <div class="sig-role">PIC / Penanggung Jawab Mitra</div>
        </div>

        <div class="sig-col">
            <div style="font-size: 12px; margin-bottom: 4px;">Yang Menyerahkan,<br><strong>PIHAK PERTAMA (Penyedia)</strong></div>
            <div style="font-size: 11px; color: #64748b;">INVENTORY GO Network Solutions</div>
            <div class="sig-space"></div>
            <div class="sig-name"><?= htmlspecialchars($contract['pembuat']) ?></div>
            <div class="sig-role">Petugas Operasional & Aset</div>
        </div>
    </div>
</div>

</body>
</html>
