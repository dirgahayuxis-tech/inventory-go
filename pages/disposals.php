<?php
$disposals = $pdo->query("
    SELECT dp.*, d.serial_number, d.nama_perangkat,
           COALESCE(u1.nama_lengkap, 'Pengguna Dihapus') AS pengaju,
           u2.nama_lengkap AS penyetuju
    FROM device_disposals dp
    JOIN devices d ON dp.device_id = d.id
    LEFT JOIN users u1 ON dp.diajukan_oleh = u1.id
    LEFT JOIN users u2 ON dp.disetujui_oleh = u2.id
    ORDER BY FIELD(dp.status_approval, 'pending', 'disetujui', 'ditolak'), dp.id DESC
")->fetchAll();

$eligibleDevices = $pdo->query("
    SELECT id, serial_number, nama_perangkat, kondisi
    FROM devices
    WHERE status IN ('tersedia', 'perbaikan')
    ORDER BY serial_number ASC
")->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Penghapusan Aset (Disposal)</h4>
        <p class="text-muted small mb-0">Pengajuan penghapusan aset rusak berat/usang dengan persetujuan Manajer</p>
    </div>
    <?php if ($_SESSION['role'] === 'admin'): ?>
        <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#modalReqDisposal">
            <i class="bi bi-trash3 me-1"></i> Ajukan Penghapusan Aset
        </button>
    <?php endif; ?>
</div>

<div class="card-modern overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Serial Number</th>
                    <th>Perangkat</th>
                    <th>Alasan Penghapusan</th>
                    <th>Diajukan Oleh</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($disposals)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-trash3 fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada pengajuan penghapusan aset.
                        </td>
                    </tr>
                <?php else:
                    foreach ($disposals as $dp): ?>
                        <?php
                        $dBadge = match ($dp['status_approval']) {
                            'pending' => 'bg-warning-subtle text-warning-emphasis',
                            'disetujui' => 'bg-danger-subtle text-danger',
                            'ditolak' => 'bg-secondary-subtle text-secondary',
                            default => 'bg-light text-dark'
                        };
                        ?>
                        <tr>
                            <td class="small text-nowrap"><?= tgl_indo($dp['tanggal_pengajuan']) ?></td>
                            <td class="text-nowrap"><code><?= htmlspecialchars($dp['serial_number']) ?></code></td>
                            <td class="fw-medium"><?= htmlspecialchars($dp['nama_perangkat']) ?></td>
                            <td class="small"><?= htmlspecialchars($dp['alasan']) ?></td>
                            <td class="small text-nowrap"><?= htmlspecialchars($dp['pengaju']) ?></td>
                            <td class="text-nowrap"><span
                                    class="badge rounded-pill <?= $dBadge ?> px-3 py-1"><?= strtoupper($dp['status_approval']) ?></span>
                            </td>
                            <td class="text-end text-nowrap">
                                <?php if ($dp['status_approval'] === 'pending' && ($_SESSION['role'] ?? '') === 'manajer'): ?>
                                    <form method="POST" class="d-inline"
                                        onsubmit="return confirm('Setujui penghapusan aset ini secara permanen?')">
                                        <input type="hidden" name="action" value="approve_disposal">
                                        <input type="hidden" name="disposal_id" value="<?= $dp['id'] ?>">
                                        <input type="hidden" name="device_id" value="<?= $dp['device_id'] ?>">
                                        <input type="hidden" name="keputusan" value="disetujui">
                                        <button type="submit" class="btn btn-danger btn-sm">Setujui</button>
                                    </form>
                                    <form method="POST" class="d-inline"
                                        onsubmit="return confirm('Tolak pengajuan penghapusan ini?')">
                                        <input type="hidden" name="action" value="approve_disposal">
                                        <input type="hidden" name="disposal_id" value="<?= $dp['id'] ?>">
                                        <input type="hidden" name="device_id" value="<?= $dp['device_id'] ?>">
                                        <input type="hidden" name="keputusan" value="ditolak">
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">Tolak</button>
                                    </form>
                                <?php elseif ($dp['status_approval'] === 'pending'): ?>
                                    <span class="text-muted small fst-italic">Menunggu Manajer</span>
                                <?php else: ?>
                                    <span class="text-muted small">Oleh: <?= htmlspecialchars($dp['penyetuju'] ?? '-') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Pengajuan Hapus Aset -->
<div class="modal fade" id="modalReqDisposal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
            <input type="hidden" name="action" value="request_disposal">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Ajukan Penghapusan Aset</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Perangkat</label>
                    <select name="device_id" class="form-select" required>
                        <option value="">-- Pilih Perangkat --</option>
                        <?php foreach ($eligibleDevices as $ed): ?>
                            <option value="<?= $ed['id'] ?>"><?= htmlspecialchars($ed['serial_number']) ?> —
                                <?= htmlspecialchars($ed['nama_perangkat']) ?>
                                (<?= strtoupper(str_replace('_', ' ', $ed['kondisi'])) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Alasan Penghapusan</label>
                    <textarea name="alasan" class="form-control" rows="3"
                        placeholder="Contoh: Mainboard terbakar akibat petir, biaya servis melebihi harga unit baru."
                        required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-accent btn-sm">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>