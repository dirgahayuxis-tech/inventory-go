<?php
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM devices WHERE status != 'dihapus'";
$params = [];

if ($statusFilter !== '') {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}
if ($search !== '') {
    $sql .= " AND (serial_number LIKE ? OR nama_perangkat LIKE ? OR kategori LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$devices = $stmt->fetchAll();
?>

<?php if ($_SESSION['role'] === 'manajer'): ?>
<div class="alert alert-readonly d-flex align-items-center mb-3" role="alert">
    <i class="bi bi-eye-fill me-2"></i>
    <span><strong>Mode Pengawasan (Read-Only)</strong> — Input operasional dikelola oleh Admin Gudang.</span>
</div>
<?php endif; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Data Perangkat Inventaris</h4>
        <p class="text-muted small mb-0">Kelola stok perangkat berdasarkan Serial Number unik</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <a href="export.php?type=devices" class="btn btn-outline-success btn-sm rounded-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export Excel
        </a>
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <button class="btn btn-dark btn-sm rounded-3" data-bs-toggle="modal" data-bs-target="#modalBulkDevice">
            <i class="bi bi-upc-scan me-1"></i> Tambah Massal
        </button>
        <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddDevice">
            <i class="bi bi-plus-lg me-1"></i> Tambah Perangkat
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="card-modern p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <input type="hidden" name="page" value="devices">
        <div class="col-md-5">
            <input type="text" name="q" class="form-control" placeholder="Cari Serial Number, nama, atau kategori..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">Semua Status Aktif</option>
                <option value="tersedia" <?= $statusFilter === 'tersedia' ? 'selected' : '' ?>>Tersedia di Gudang</option>
                <option value="dipinjamkan" <?= $statusFilter === 'dipinjamkan' ? 'selected' : '' ?>>Dipinjamkan ke Klien</option>
                <option value="terjual" <?= $statusFilter === 'terjual' ? 'selected' : '' ?>>Terjual</option>
                <option value="perbaikan" <?= $statusFilter === 'perbaikan' ? 'selected' : '' ?>>Sedang Perbaikan</option>
                <option value="menunggu_hapus" <?= $statusFilter === 'menunggu_hapus' ? 'selected' : '' ?>>Menunggu Penghapusan</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">Filter</button>
            <a href="?page=devices" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-2 px-1">
    <div class="d-flex align-items-center gap-2">
        <button type="button" id="btnPrintSelectedLabels" class="btn btn-outline-dark btn-sm">
            <i class="bi bi-printer-fill me-1"></i> Cetak Label Barcode (<span id="selectedCount">0</span>)
        </button>
        <a href="print_labels.php?all=1" target="_blank" class="btn btn-outline-secondary btn-sm" title="Cetak label semua perangkat berstatus tersedia di gudang">
            <i class="bi bi-collection-fill me-1"></i> Cetak Semua Stok Gudang
        </a>
    </div>
    <span class="text-muted small">Centang checkbox untuk mencetak label stiker barcode perangkat terpilih</span>
</div>

<div class="card-modern overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;"><input type="checkbox" id="checkAllDevices" class="form-check-input" title="Pilih Semua"></th>
                    <th>Serial Number</th>
                    <th>Nama Perangkat</th>
                    <th>Kategori</th>
                    <th>Kondisi Fisik</th>
                    <th>Status Aset</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($devices)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-cpu fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada data perangkat ditemukan.
                        </td>
                    </tr>
                <?php else: foreach ($devices as $d): ?>
                    <?php
                    $badgeStatus = match($d['status']) {
                        'tersedia' => 'bg-success-subtle text-success',
                        'dipinjamkan' => 'bg-primary-subtle text-primary',
                        'terjual' => 'bg-info-subtle text-info-emphasis',
                        'perbaikan' => 'bg-warning-subtle text-warning-emphasis',
                        'menunggu_hapus' => 'bg-danger-subtle text-danger',
                        default => 'bg-secondary-subtle text-secondary'
                    };
                    $badgeKondisi = match($d['kondisi']) {
                        'baik' => 'text-success',
                        'rusak_ringan' => 'text-warning-emphasis',
                        'rusak_berat' => 'text-danger',
                        default => 'text-muted'
                    };
                    ?>
                    <tr>
                        <td style="text-align: center;"><input type="checkbox" class="form-check-input device-checkbox" value="<?= $d['id'] ?>"></td>
                        <td class="text-nowrap"><code><?= htmlspecialchars($d['serial_number']) ?></code></td>
                        <td class="fw-medium"><?= htmlspecialchars($d['nama_perangkat']) ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($d['kategori']) ?></td>
                        <td class="text-nowrap"><span class="fw-semibold small <?= $badgeKondisi ?>"><?= strtoupper(str_replace('_', ' ', $d['kondisi'])) ?></span></td>
                        <td class="text-nowrap"><span class="badge rounded-pill <?= $badgeStatus ?> px-3 py-1"><?= strtoupper(str_replace('_', ' ', $d['status'])) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditDev<?= $d['id'] ?>">
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>
                            <?php if ($d['status'] === 'tersedia'): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus perangkat ini dari gudang?')">
                                    <input type="hidden" name="action" value="delete_device">
                                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Perangkat (diletakkan di luar table untuk struktur DOM yang valid) -->
<?php if (!empty($devices)): foreach ($devices as $d): ?>
    <div class="modal fade" id="modalEditDev<?= $d['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
                <input type="hidden" name="action" value="edit_device">
                <input type="hidden" name="id" value="<?= $d['id'] ?>">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Edit Data Perangkat</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Serial Number (Unik)</label>
                        <input type="text" name="serial_number" class="form-control font-monospace" value="<?= htmlspecialchars($d['serial_number']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama / Tipe Perangkat</label>
                        <input type="text" name="nama_perangkat" class="form-control" value="<?= htmlspecialchars($d['nama_perangkat']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="kategori" class="form-select" required>
                            <?php foreach (['Router', 'Switch', 'Access Point', 'ONT / Modem', 'CCTV', 'Server / Rack', 'Lainnya'] as $kat): ?>
                                <option value="<?= $kat ?>" <?= $d['kategori'] === $kat ? 'selected' : '' ?>><?= $kat ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Kondisi Fisik</label>
                        <select name="kondisi" class="form-select" required>
                            <option value="baik" <?= $d['kondisi'] === 'baik' ? 'selected' : '' ?>>Baik</option>
                            <option value="rusak_ringan" <?= $d['kondisi'] === 'rusak_ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
                            <option value="rusak_berat" <?= $d['kondisi'] === 'rusak_berat' ? 'selected' : '' ?>>Rusak Berat</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-accent btn-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; endif; ?>

<!-- Modal Tambah Perangkat -->
<div class="modal fade" id="modalAddDevice" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
            <input type="hidden" name="action" value="add_device">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Perangkat Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Serial Number (Unik)</label>
                    <input type="text" name="serial_number" class="form-control font-monospace" placeholder="Contoh: SN-RTR-202601" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama / Model Perangkat</label>
                    <input type="text" name="nama_perangkat" class="form-control" placeholder="Contoh: MikroTik RB4011iGS+" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="kategori" class="form-select" required>
                        <option value="Router">Router</option>
                        <option value="Switch">Switch</option>
                        <option value="Access Point">Access Point</option>
                        <option value="ONT / Modem">ONT / Modem</option>
                        <option value="CCTV">CCTV</option>
                        <option value="Server / Rack">Server / Rack</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kondisi Awal</label>
                    <select name="kondisi" class="form-select" required>
                        <option value="baik">Baik</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                        <option value="rusak_berat">Rusak Berat</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-accent btn-sm">Simpan Perangkat</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Massal Perangkat (Bulk Input) -->
<div class="modal fade" id="modalBulkDevice" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
            <input type="hidden" name="action" value="bulk_add_device">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-upc-scan me-2 text-danger"></i>Tambah Massal (Bulk Input Serial Number)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama / Tipe Perangkat</label>
                        <input type="text" name="nama_perangkat" class="form-control" placeholder="Contoh: Ubiquiti UniFi U6-Lite" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="kategori" class="form-select" required>
                            <option value="Access Point">Access Point</option>
                            <option value="Switch">Switch</option>
                            <option value="Router">Router</option>
                            <option value="ONT / Modem">ONT / Modem</option>
                            <option value="CCTV">CCTV</option>
                            <option value="Server / Rack">Server / Rack</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Kondisi Fisik</label>
                        <select name="kondisi" class="form-select" required>
                            <option value="baik">Baik</option>
                            <option value="rusak_ringan">Rusak Ringan</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Daftar Serial Number (1 Baris = 1 Unit / Scan Barcode)</label>
                        <span class="badge bg-primary px-2 py-1" id="bulkCountBadge">0 Unit</span>
                    </div>
                    <textarea name="serial_numbers" id="bulkSerialNumbers" class="form-control font-monospace" rows="8" placeholder="Pindai barcode scanner atau ketik Serial Number lalu Enter:&#10;SN-AP-202601&#10;SN-AP-202602&#10;SN-AP-202603" required></textarea>
                    <div class="form-text small text-muted">
                        <i class="bi bi-info-circle me-1"></i>Tekan <strong>Enter</strong> untuk setiap barcode yang dipindai. Baris kosong otomatis dibuang dan Serial Number duplikat otomatis disaring.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-check2-circle me-1"></i> Simpan Semua Perangkat</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('bulkSerialNumbers');
    const badge = document.getElementById('bulkCountBadge');
    if (textarea && badge) {
        function updateBulkCount() {
            const lines = textarea.value.split(/\r\n|\r|\n/)
                .map(s => s.trim())
                .filter(s => s.length > 0);
            const unique = new Set(lines.map(s => s.toUpperCase()));
            badge.textContent = unique.size + ' Unit';
        }
        textarea.addEventListener('input', updateBulkCount);
        textarea.addEventListener('keyup', updateBulkCount);
        textarea.addEventListener('paste', function() {
            setTimeout(updateBulkCount, 50);
        });
    }

    // Checkbox Pilih Semua & Cetak Label Stiker
    const checkAll = document.getElementById('checkAllDevices');
    const devCheckboxes = document.querySelectorAll('.device-checkbox');
    const selectedCountSpan = document.getElementById('selectedCount');
    const btnPrintSelected = document.getElementById('btnPrintSelectedLabels');

    function updateSelectedCount() {
        const checked = document.querySelectorAll('.device-checkbox:checked');
        if (selectedCountSpan) selectedCountSpan.textContent = checked.length;
        if (checkAll) {
            checkAll.checked = devCheckboxes.length > 0 && checked.length === devCheckboxes.length;
        }
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            devCheckboxes.forEach(cb => cb.checked = checkAll.checked);
            updateSelectedCount();
        });
    }

    devCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateSelectedCount);
    });

    if (btnPrintSelected) {
        btnPrintSelected.addEventListener('click', function() {
            const checked = Array.from(document.querySelectorAll('.device-checkbox:checked')).map(cb => cb.value);
            if (checked.length === 0) {
                alert('Silakan pilih minimal 1 perangkat dengan mencentang checkbox untuk mencetak label barcode.');
                return;
            }
            const url = 'print_labels.php?ids=' + encodeURIComponent(checked.join(','));
            window.open(url, '_blank');
        });
    }
});
</script>
