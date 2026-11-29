<?php
$activeLoans = $pdo->query("
    SELECT cd.id AS cd_id, cd.contract_id, cd.device_id, cd.tanggal_diserahkan,
           c.nomor_kontrak, c.tanggal_akhir, cl.nama_perusahaan,
           d.serial_number, d.nama_perangkat, d.kategori
    FROM contract_devices cd
    JOIN contracts c ON cd.contract_id = c.id
    JOIN clients cl ON c.client_id = cl.id
    JOIN devices d ON cd.device_id = d.id
    WHERE cd.skema = 'pinjam' AND cd.status_item = 'aktif_di_klien'
    ORDER BY c.tanggal_akhir ASC
")->fetchAll();
?>

<?php if ($_SESSION['role'] === 'manajer'): ?>
<div class="alert alert-readonly d-flex align-items-center mb-3" role="alert">
    <i class="bi bi-eye-fill me-2"></i>
    <span><strong>Mode Pengawasan (Read-Only)</strong> — Input operasional dikelola oleh Admin Gudang.</span>
</div>
<?php endif; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Penarikan & Pengembalian Perangkat</h4>
        <p class="text-muted small mb-0">Verifikasi kondisi fisik perangkat pinjaman yang ditarik kembali dari klien</p>
    </div>
</div>

<div class="card-modern overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>No. Kontrak</th>
                    <th>Klien</th>
                    <th>Serial Number</th>
                    <th>Nama Perangkat</th>
                    <th>Batas Kontrak</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($activeLoans)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-arrow-return-left fs-1 d-block mb-2 opacity-50"></i>
                            Tidak ada perangkat pinjaman aktif di klien saat ini.
                        </td>
                    </tr>
                <?php else: foreach ($activeLoans as $al): ?>
                    <tr>
                        <td class="text-nowrap"><code><?= e($al['nomor_kontrak']) ?></code></td>
                        <td class="fw-medium"><?= e($al['nama_perusahaan']) ?></td>
                        <td class="text-nowrap"><code><?= e($al['serial_number']) ?></code></td>
                        <td><?= e($al['nama_perangkat']) ?></td>
                        <td class="small text-nowrap"><?= tgl_indo($al['tanggal_akhir']) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#modalReturn<?= $al['cd_id'] ?>">
                                <i class="bi bi-check2-circle me-1"></i> Verifikasi Kembali
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Verifikasi Pengembalian (di luar table) -->
<?php if (!empty($activeLoans)): foreach ($activeLoans as $al): ?>
    <div class="modal fade" id="modalReturn<?= $al['cd_id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
                <input type="hidden" name="action" value="verify_return">
                <input type="hidden" name="cd_id" value="<?= $al['cd_id'] ?>">
                <input type="hidden" name="device_id" value="<?= $al['device_id'] ?>">
                <input type="hidden" name="contract_id" value="<?= $al['contract_id'] ?>">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Verifikasi Fisik — <?= htmlspecialchars($al['serial_number']) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Hasil Inspeksi Kondisi Fisik</label>
                        <select name="kondisi_fisik" class="form-select" required>
                            <option value="baik">Baik (Langsung Kembali Tersedia di Gudang)</option>
                            <option value="rusak_ringan">Rusak Ringan (Otomatis Masuk Antrean Perbaikan)</option>
                            <option value="rusak_berat">Rusak Berat (Otomatis Masuk Antrean Perbaikan)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Catatan Pengembalian / Kelengkapan</label>
                        <textarea name="catatan" class="form-control" rows="3" placeholder="Contoh: Unit lengkap dengan adaptor, kondisi normal." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-accent btn-sm">Proses Pengembalian</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; endif; ?>
