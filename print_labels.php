<?php
require_once __DIR__ . '/config/database.php';
cekLogin();

$devices = [];
$isAll = isset($_GET['all']) && $_GET['all'] == '1';

if ($isAll) {
    $stmt = $pdo->query("SELECT id, serial_number, nama_perangkat, kategori, kondisi, status FROM devices WHERE status = 'tersedia' ORDER BY serial_number ASC");
    $devices = $stmt->fetchAll();
} else {
    $rawIds = $_GET['ids'] ?? '';
    $idArray = array_filter(array_map('intval', explode(',', $rawIds)));

    if (!empty($idArray)) {
        $placeholders = implode(',', array_fill(0, count($idArray), '?'));
        $stmt = $pdo->prepare("SELECT id, serial_number, nama_perangkat, kategori, kondisi, status FROM devices WHERE id IN ($placeholders) ORDER BY serial_number ASC");
        $stmt->execute($idArray);
        $devices = $stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label Barcode Aset — INVENTORY GO</title>
    <!-- Fonts & Bootstrap 5.3 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- JsBarcode CDN -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 20px 0;
            font-size: 12px;
        }

        /* Action Bar (Layar Saja) */
        .action-bar {
            width: 210mm;
            margin: 0 auto 16px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 16px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Halaman A4 Lembar Stiker */
        .sheet-container {
            width: 210mm;
            min-height: 297mm;
            padding: 10mm 8mm;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 4px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            box-sizing: border-box;
        }

        /* Grid Stiker Label 3 Kolom */
        .label-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6mm 4mm;
        }

        /* Kotak Stiker Aset */
        .label-card {
            border: 1px dashed #94a3b8;
            border-radius: 6px;
            background: #ffffff;
            padding: 6px 8px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            page-break-inside: avoid;
            height: 48mm;
            overflow: hidden;
            position: relative;
        }

        /* Header Stiker */
        .label-header {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: 700;
            text-align: center;
            padding: 2px 4px;
            border-radius: 3px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            line-height: 1.2;
            margin-bottom: 3px;
        }

        .label-header span.accent {
            color: #ef4444;
        }

        /* Barcode SVG Container */
        .barcode-box {
            text-align: center;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 1px 0;
            flex-grow: 1;
        }

        .barcode-svg {
            max-width: 100%;
            height: auto;
        }

        /* Info Perangkat */
        .label-device-name {
            font-size: 9.5px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
            line-height: 1.2;
        }

        .label-category {
            font-size: 8px;
            color: #64748b;
            text-align: center;
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Footer Stiker */
        .label-footer {
            border-top: 1px solid #e2e8f0;
            margin-top: 3px;
            padding-top: 2px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 7.5px;
            color: #94a3b8;
            font-style: italic;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .action-bar {
                display: none !important;
            }

            .sheet-container {
                width: 100%;
                min-height: auto;
                box-shadow: none;
                padding: 5mm;
                margin: 0;
                border: none;
            }

            .label-card {
                border: 0.8px dashed #64748b;
            }

            @page {
                size: A4 portrait;
                margin: 8mm 6mm;
            }
        }
    </style>
</head>

<body>

    <!-- Floating Action Bar (Hanya tampil di browser layar) -->
    <div class="action-bar d-print-none">
        <div class="d-flex align-items-center gap-2">
            <a href="index.php?page=devices" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Data Perangkat
            </a>
            <span class="badge bg-dark px-2 py-1"><?= count($devices) ?> Label Stiker Siap Cetak</span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-danger btn-sm px-3 fw-semibold">
                <i class="bi bi-printer-fill me-1"></i> Cetak Stiker Label
            </button>
        </div>
    </div>

    <div class="sheet-container">
        <?php if (empty($devices)): ?>
            <div class="text-center py-5">
                <i class="bi bi-exclamation-circle text-warning fs-1 mb-2"></i>
                <h5 class="fw-bold">Tidak ada perangkat yang dipilih untuk dicetak.</h5>
                <p class="text-muted small">Silakan pilih perangkat dari tabel Data Perangkat atau pilih cetak seluruh stok
                    gudang.</p>
                <a href="index.php?page=devices" class="btn btn-outline-dark btn-sm">Kembali ke Data Perangkat</a>
            </div>
        <?php else: ?>
            <div class="label-grid">
                <?php foreach ($devices as $d): ?>
                    <div class="label-card">
                        <div class="label-header">
                            ASET MILIK KANTOR &bull; <span class="accent">INVENTORY GO</span>
                        </div>

                        <div class="barcode-box">
                            <svg class="barcode-svg" jsbarcode-format="CODE128"
                                jsbarcode-value="<?= htmlspecialchars($d['serial_number']) ?>" jsbarcode-width="1.3"
                                jsbarcode-height="34" jsbarcode-fontSize="11" jsbarcode-font="monospace"
                                jsbarcode-fontOptions="bold" jsbarcode-textMargin="2" jsbarcode-margin="0">
                            </svg>
                        </div>

                        <div>
                            <div class="label-device-name" title="<?= htmlspecialchars($d['nama_perangkat']) ?>">
                                <?= htmlspecialchars($d['nama_perangkat']) ?>
                            </div>
                            <div class="label-category">
                                Kategori: <?= htmlspecialchars($d['kategori']) ?> &bull; Kondisi:
                                <?= strtoupper($d['kondisi']) ?>
                            </div>
                        </div>

                        <div class="label-footer">
                            <span>ID: #<?= $d['id'] ?></span>
                            <span>Dilarang melepas label ini</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Inisialisasi semua barcode SVG secara otomatis menggunakan JsBarcode
            if (typeof JsBarcode === 'function') {
                JsBarcode(".barcode-svg").init();
            }
        });
    </script>

</body>

</html>