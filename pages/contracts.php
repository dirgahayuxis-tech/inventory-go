<?php
$contracts = $pdo->query("
    SELECT c.*, cl.nama_perusahaan, cl.nama_pic, cl.no_telepon, COALESCE(u.nama_lengkap, 'Sistem') AS pembuat,
           (SELECT COUNT(*) FROM contract_devices cd WHERE cd.contract_id = c.id) AS total_unit
    FROM contracts c
    JOIN clients cl ON c.client_id = cl.id
    LEFT JOIN users u ON c.created_by = u.id
    ORDER BY c.id DESC
")->fetchAll();

$clientsList = $pdo->query("SELECT id, nama_perusahaan FROM clients ORDER BY nama_perusahaan ASC")->fetchAll();
$availDevices = $pdo->query("SELECT id, serial_number, nama_perangkat, kategori FROM devices WHERE status = 'tersedia' AND kondisi = 'baik' ORDER BY nama_perangkat ASC")->fetchAll();

function formatWaNumber($phone)
{
    $clean = preg_replace('/[^0-9]/', '', (string) $phone);
    if (str_starts_with($clean, '0')) {
        $clean = '62' . substr($clean, 1);
    } elseif (str_starts_with($clean, '8')) {
        $clean = '62' . $clean;
    }
    return $clean;
}
?>

<?php if ($_SESSION['role'] === 'manajer'): ?>
    <div class="alert alert-readonly d-flex align-items-center mb-3" role="alert">
        <i class="bi bi-eye-fill me-2"></i>
        <span><strong>Mode Pengawasan (Read-Only)</strong> — Input operasional dikelola oleh Admin Gudang.</span>
    </div>
<?php endif; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Kontrak & Perangkat Keluar</h4>
        <p class="text-muted small mb-0">Kelola penyaluran perangkat ke klien dengan skema Pinjam atau Jual</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <a href="export.php?type=contracts" class="btn btn-outline-success btn-sm rounded-3">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export Excel
        </a>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddContract">
                <i class="bi bi-file-earmark-plus me-1"></i> Buat Kontrak Baru
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="card-modern overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>No. Kontrak</th>
                    <th>Klien</th>
                    <th>Periode</th>
                    <th>Unit</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($contracts)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark-text fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada data kontrak tercatat.
                        </td>
                    </tr>
                <?php else:
                    foreach ($contracts as $c): ?>
                        <?php
                        $stBadge = match ($c['status_kontrak']) {
                            'aktif' => 'bg-success-subtle text-success',
                            'diperpanjang' => 'bg-info-subtle text-info-emphasis',
                            'selesai' => 'bg-secondary-subtle text-secondary',
                            default => 'bg-light text-dark'
                        };
                        ?>
                        <tr>
                            <td class="text-nowrap"><code><?= htmlspecialchars($c['nomor_kontrak']) ?></code></td>
                            <td class="fw-medium"><?= htmlspecialchars($c['nama_perusahaan']) ?></td>
                            <td class="small text-nowrap"><?= tgl_indo($c['tanggal_mulai']) ?> —
                                <?= tgl_indo($c['tanggal_akhir']) ?></td>
                            <td class="text-nowrap"><span
                                    class="badge rounded-pill bg-light text-dark border px-2 py-1"><?= $c['total_unit'] ?>
                                    Unit</span></td>
                            <td class="text-nowrap"><span
                                    class="badge rounded-pill <?= $stBadge ?> px-3 py-1"><?= strtoupper($c['status_kontrak']) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1 align-items-center">
                                    <button class="btn btn-outline-dark btn-sm" data-bs-toggle="modal"
                                        data-bs-target="#modalDetailKtr<?= $c['id'] ?>">Detail</button>
                                    <a href="print_contract.php?id=<?= $c['id'] ?>" target="_blank"
                                        class="btn btn-outline-danger btn-sm" title="Cetak / Simpan Dokumen PDF">
                                        <i class="bi bi-file-earmark-pdf-fill"></i> PDF
                                    </a>
                                    <?php
                                    $waNumber = formatWaNumber($c['no_telepon'] ?? '');
                                    $waText = "Halo Bapak/Ibu " . ($c['nama_pic'] ?: 'PIC') . " (" . $c['nama_perusahaan'] . "),\n\n"
                                        . "Berikut kami sampaikan rincian Berita Acara & Kontrak Penyerahan Perangkat Jaringan:\n"
                                        . "• No. Kontrak: " . $c['nomor_kontrak'] . "\n"
                                        . "• Jumlah Unit: " . $c['total_unit'] . " Unit Perangkat\n"
                                        . "• Periode Kontrak: " . date('d/m/Y', strtotime($c['tanggal_mulai'])) . " s/d " . date('d/m/Y', strtotime($c['tanggal_akhir'])) . "\n\n"
                                        . "Dokumen resmi Surat Perjanjian Kontrak PDF telah kami terbitkan dan siap disimpan/dicetak melalui sistem kami.\n\n"
                                        . "Terima kasih atas kerja samanya.\nSalam,\nTim Operasional INVENTORY GO";
                                    $waUrl = "https://wa.me/" . $waNumber . "?text=" . rawurlencode($waText);
                                    ?>
                                    <a href="<?= $waUrl ?>" target="_blank" class="btn btn-outline-success btn-sm"
                                        title="Kirim Pesan WhatsApp ke Klien">
                                        <i class="bi bi-whatsapp"></i> WA
                                    </a>
                                    <?php if ($c['status_kontrak'] !== 'selesai' && $_SESSION['role'] === 'admin'): ?>
                                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#modalExtendKtr<?= $c['id'] ?>">Perpanjang</button>
                                        <form method="POST" class="d-inline"
                                            onsubmit="return confirm('Tandai kontrak ini sebagai Selesai?')">
                                            <input type="hidden" name="action" value="finish_contract">
                                            <input type="hidden" name="contract_id" value="<?= $c['id'] ?>">
                                            <button type="submit" class="btn btn-outline-success btn-sm">Selesai</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal-modal Kontrak (di luar table) -->
<?php if (!empty($contracts)):
    foreach ($contracts as $c): ?>
        <?php
        $stmtItems = $pdo->prepare("
        SELECT cd.*, d.serial_number, d.nama_perangkat
        FROM contract_devices cd
        JOIN devices d ON cd.device_id = d.id
        WHERE cd.contract_id = ?
    ");
        $stmtItems->execute([$c['id']]);
        $items = $stmtItems->fetchAll();
        ?>
        <!-- Modal Detail Kontrak -->
        <div class="modal fade" id="modalDetailKtr<?= $c['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 rounded-4 shadow-lg">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">Detail Kontrak <?= htmlspecialchars($c['nomor_kontrak']) ?> —
                            <?= htmlspecialchars($c['nama_perusahaan']) ?></h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">Dibuat oleh: <strong><?= htmlspecialchars($c['pembuat']) ?></strong> |
                            Berlaku: <?= date('d/m/Y', strtotime($c['tanggal_mulai'])) ?> s/d
                            <?= date('d/m/Y', strtotime($c['tanggal_akhir'])) ?></p>
                        <table class="table table-sm table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th>Serial Number</th>
                                    <th>Perangkat</th>
                                    <th>Skema</th>
                                    <th>Status Item</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($items)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted small py-3">Tidak ada perangkat terkait dalam
                                            kontrak ini.</td>
                                    </tr>
                                <?php else:
                                    foreach ($items as $it): ?>
                                        <tr>
                                            <td><code><?= htmlspecialchars($it['serial_number']) ?></code></td>
                                            <td><?= htmlspecialchars($it['nama_perangkat']) ?></td>
                                            <td><span
                                                    class="badge <?= $it['skema'] === 'jual' ? 'bg-info-subtle text-info-emphasis' : 'bg-primary-subtle text-primary' ?>"><?= strtoupper($it['skema']) ?></span>
                                            </td>
                                            <td class="small"><?= strtoupper(str_replace('_', ' ', $it['status_item'])) ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Perpanjang Kontrak -->
        <div class="modal fade" id="modalExtendKtr<?= $c['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
                    <input type="hidden" name="action" value="extend_contract">
                    <input type="hidden" name="contract_id" value="<?= $c['id'] ?>">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">Perpanjang Kontrak <?= htmlspecialchars($c['nomor_kontrak']) ?></h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label small fw-semibold">Tanggal Berakhir Baru</label>
                        <input type="date" name="tanggal_akhir_baru" class="form-control" value="<?= $c['tanggal_akhir'] ?>"
                            required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-accent btn-sm">Simpan Perpanjangan</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; endif; ?>

<!-- Modal Buat Kontrak Baru -->
<div class="modal fade" id="modalAddContract" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
            <input type="hidden" name="action" value="create_contract">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Buat Kontrak & Penyerahan Perangkat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nomor Kontrak</label>
                        <input type="text" name="nomor_kontrak" class="form-control" placeholder="Contoh: KTR/2026/001"
                            required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Pilih Klien</label>
                        <select name="client_id" class="form-select" required>
                            <option value="">-- Pilih Perusahaan Klien --</option>
                            <?php foreach ($clientsList as $cl): ?>
                                <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['nama_perusahaan']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>"
                            required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Berakhir</label>
                        <input type="date" name="tanggal_akhir" class="form-control"
                            value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
                    </div>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Pilih Perangkat Tersedia (Kondisi Baik)</label>
                        <span class="badge bg-secondary" id="selectedContractDevicesCount">0 Terpilih</span>
                    </div>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-upc-scan text-danger"></i></span>
                        <input type="text" id="searchDeviceContract" class="form-control"
                            placeholder="Scan barcode aset atau ketik SN perangkat...">
                        <button class="btn btn-outline-secondary" type="button" id="btnClearSearchContract"
                            title="Bersihkan Pencarian"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div class="form-text small text-muted">Ketik untuk menyaring list. Jika barcode di-scan cocok
                        dengan SN, perangkat otomatis tercentang.</div>
                </div>
                <div class="border rounded-3 p-2" id="contractDeviceListContainer"
                    style="max-height: 240px; overflow-y: auto;">
                    <?php if (empty($availDevices)): ?>
                        <p class="text-muted small text-center my-3">Tidak ada perangkat siap pakai di gudang.</p>
                    <?php else:
                        foreach ($availDevices as $ad): ?>
                            <div class="d-flex align-items-center justify-content-between p-2 border-bottom contract-device-item"
                                data-sn="<?= strtoupper(htmlspecialchars($ad['serial_number'])) ?>"
                                data-text="<?= strtolower(htmlspecialchars($ad['serial_number'] . ' ' . $ad['nama_perangkat'] . ' ' . $ad['kategori'])) ?>">
                                <div class="form-check">
                                    <input class="form-check-input contract-device-cb" type="checkbox" name="devices[]"
                                        value="<?= $ad['id'] ?>" id="devCheck<?= $ad['id'] ?>">
                                    <label class="form-check-label small" for="devCheck<?= $ad['id'] ?>">
                                        <code><?= htmlspecialchars($ad['serial_number']) ?></code> —
                                        <strong><?= htmlspecialchars($ad['nama_perangkat']) ?></strong> (<?= $ad['kategori'] ?>)
                                    </label>
                                </div>
                                <select name="skema[<?= $ad['id'] ?>]" class="form-select form-select-sm w-auto">
                                    <option value="pinjam">Pinjam / Sewa</option>
                                    <option value="jual">Jual Putus</option>
                                </select>
                            </div>
                        <?php endforeach; endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-accent btn-sm">Simpan & Keluarkan Aset</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('searchDeviceContract');
        const clearBtn = document.getElementById('btnClearSearchContract');
        const countBadge = document.getElementById('selectedContractDevicesCount');
        const deviceItems = document.querySelectorAll('.contract-device-item');
        const deviceCheckboxes = document.querySelectorAll('.contract-device-cb');

        function updateSelectedCount() {
            const checked = document.querySelectorAll('.contract-device-cb:checked');
            if (countBadge) {
                countBadge.textContent = checked.length + ' Terpilih';
                countBadge.className = checked.length > 0 ? 'badge bg-primary' : 'badge bg-secondary';
            }
        }

        deviceCheckboxes.forEach(cb => {
            cb.addEventListener('change', updateSelectedCount);
        });

        if (searchInput) {
            function filterDevices() {
                const rawVal = searchInput.value.trim();
                const upperVal = rawVal.toUpperCase();
                const lowerVal = rawVal.toLowerCase();
                let exactMatchFound = false;

                deviceItems.forEach(item => {
                    const sn = item.getAttribute('data-sn') || '';
                    const text = item.getAttribute('data-text') || '';

                    if (rawVal === '' || text.includes(lowerVal) || sn.includes(upperVal)) {
                        item.classList.remove('d-none');
                    } else {
                        item.classList.add('d-none');
                    }

                    // Cek pencocokan persis saat barcode di-scan
                    if (rawVal !== '' && sn === upperVal) {
                        const cb = item.querySelector('.contract-device-cb');
                        if (cb) {
                            cb.checked = true;
                            updateSelectedCount();
                            item.classList.remove('d-none');
                            item.classList.add('bg-success-subtle');
                            setTimeout(() => item.classList.remove('bg-success-subtle'), 1200);
                            item.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                        exactMatchFound = true;
                    }
                });

                // Jika hasil scan barcode cocok persis, kosongkan kembali input dan tampilkan seluruh baris
                if (exactMatchFound) {
                    searchInput.value = '';
                    deviceItems.forEach(item => item.classList.remove('d-none'));
                }
            }

            searchInput.addEventListener('input', filterDevices);

            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault(); // Mencegah submit form saat scanner mengirim Enter
                    filterDevices();
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    searchInput.value = '';
                    deviceItems.forEach(item => item.classList.remove('d-none'));
                    searchInput.focus();
                });
            }
        }
    });
</script>