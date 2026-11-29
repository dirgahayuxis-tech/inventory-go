<?php
$repairs = $pdo->query("
    SELECT r.*, d.serial_number, d.nama_perangkat
    FROM device_repairs r
    JOIN devices d ON r.device_id = d.id
    ORDER BY FIELD(r.status_perbaikan, 'proses', 'selesai', 'tidak_bisa_diperbaiki'), r.id DESC
")->fetchAll();

$gudangDevices = $pdo->query("SELECT id, serial_number, nama_perangkat FROM devices WHERE status = 'tersedia' ORDER BY serial_number ASC")->fetchAll();
?>

<?php if ($_SESSION['role'] === 'manajer'): ?>
<div class="alert alert-readonly d-flex align-items-center mb-3" role="alert">
    <i class="bi bi-eye-fill me-2"></i>
    <span><strong>Mode Pengawasan (Read-Only)</strong> — Input operasional dikelola oleh Admin Gudang.</span>
</div>
<?php endif; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Perbaikan & Pemeliharaan</h4>
        <p class="text-muted small mb-0">Pantau proses servis perangkat rusak sebelum kembali ke gudang atau dihapus</p>
    </div>
    <?php if ($_SESSION['role'] === 'admin'): ?>
    <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#modalAddRepair">
        <i class="bi bi-wrench-adjustable me-1"></i> Catat Kerusakan Baru
    </button>
    <?php endif; ?>
</div>

<div class="card-modern overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Tgl Masuk</th>
                    <th>Serial Number</th>
                    <th>Perangkat</th>
                    <th>Deskripsi Kerusakan</th>
                    <th>Teknisi</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($repairs)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-tools fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada riwayat perbaikan perangkat.
                        </td>
                    </tr>
                <?php else: foreach ($repairs as $r): ?>
                    <?php
                    $rBadge = match($r['status_perbaikan']) {
                        'proses' => 'bg-warning-subtle text-warning-emphasis',
                        'selesai' => 'bg-success-subtle text-success',
                        'tidak_bisa_diperbaiki' => 'bg-danger-subtle text-danger',
                        default => 'bg-light text-dark'
                    };
                    ?>
                    <tr>
                        <td class="small text-nowrap"><?= tgl_indo($r['tanggal_masuk']) ?></td>
                        <td class="text-nowrap"><code><?= e($r['serial_number']) ?></code></td>
                        <td class="fw-medium"><?= e($r['nama_perangkat']) ?></td>
                        <td class="small"><?= e($r['deskripsi_kerusakan']) ?></td>
                        <td class="small text-nowrap"><?= e($r['teknisi_pic'] ?: '-') ?></td>
                        <td class="text-nowrap"><span class="badge rounded-pill <?= $rBadge ?> px-3 py-1"><?= strtoupper(str_replace('_', ' ', $r['status_perbaikan'])) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if ($r['status_perbaikan'] === 'proses' && $_SESSION['role'] === 'admin'): ?>
                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalFinishRep<?= $r['id'] ?>">Update Hasil</button>
                            <?php else: ?>
                                <span class="text-muted small">Selesai <?= $r['tanggal_selesai'] ? tgl_indo($r['tanggal_selesai']) : '' ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Update Hasil Perbaikan (di luar table) -->
<?php if (!empty($repairs)): foreach ($repairs as $r): ?>
    <?php if ($r['status_perbaikan'] === 'proses'): ?>
        <div class="modal fade" id="modalFinishRep<?= $r['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
                    <input type="hidden" name="action" value="finish_repair">
                    <input type="hidden" name="repair_id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="device_id" value="<?= $r['device_id'] ?>">
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">Update Hasil Perbaikan (<?= htmlspecialchars($r['serial_number']) ?>)</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Hasil Akhir Perbaikan</label>
                            <select name="hasil" class="form-select" required>
                                <option value="selesai">Berhasil Diperbaiki (Kembali Tersedia di Gudang)</option>
                                <option value="tidak_bisa_diperbaiki">Tidak Bisa Diperbaiki / Rusak Permanen</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nama Teknisi PIC</label>
                            <input type="text" name="teknisi" class="form-control" value="<?= htmlspecialchars($r['teknisi_pic'] ?? '') ?>" placeholder="Nama teknisi yang menangani" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-accent btn-sm">Simpan Hasil</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; endif; ?>

<!-- Modal Tambah Tiket Perbaikan -->
<div class="modal fade" id="modalAddRepair" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
            <input type="hidden" name="action" value="add_repair">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Catat Perangkat Masuk Perbaikan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Perangkat di Gudang</label>
                    <select name="device_id" class="form-select" required>
                        <option value="">-- Pilih Perangkat --</option>
                        <?php foreach ($gudangDevices as $gd): ?>
                            <option value="<?= $gd['id'] ?>"><?= htmlspecialchars($gd['serial_number']) ?> — <?= htmlspecialchars($gd['nama_perangkat']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Teknisi Penanggung Jawab</label>
                    <input type="text" name="teknisi" class="form-control" placeholder="Nama teknisi penanggung jawab" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Deskripsi Kerusakan</label>
                    <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan gejala kerusakan perangkat..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-accent btn-sm">Simpan Tiket Perbaikan</button>
            </div>
        </form>
    </div>
</div>
