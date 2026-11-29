<?php
$stmtStats = $pdo->query("SELECT status, COUNT(*) as total FROM devices WHERE status != 'dihapus' GROUP BY status");
$stats = [];
while ($row = $stmtStats->fetch()) {
    $stats[$row['status']] = $row['total'];
}

$expiringContracts = $pdo->query("
    SELECT c.*, cl.nama_perusahaan, cl.nama_pic, DATEDIFF(c.tanggal_akhir, CURDATE()) AS sisa_hari
    FROM contracts c JOIN clients cl ON c.client_id = cl.id
    WHERE c.status_kontrak IN ('aktif', 'diperpanjang') AND DATEDIFF(c.tanggal_akhir, CURDATE()) <= 30
    ORDER BY c.tanggal_akhir ASC
")->fetchAll();

$recentLogs = $pdo->query("
    SELECT l.*, COALESCE(d.serial_number, '-') AS serial_number, COALESCE(d.nama_perangkat, 'Perangkat') AS nama_perangkat
    FROM device_logs l
    LEFT JOIN devices d ON l.device_id = d.id
    ORDER BY l.waktu DESC LIMIT 5
")->fetchAll();
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Dashboard Operasional</h4>
        <p class="text-muted small mb-0">Ringkasan status aset jaringan dan pemantauan masa berlaku kontrak klien.</p>
    </div>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
    <div class="d-flex flex-wrap gap-2">
        <a href="?page=devices" class="btn btn-outline-dark btn-sm px-3 py-2 rounded-3"><i class="bi bi-plus-circle me-1"></i> Tambah Stok</a>
        <a href="?page=contracts" class="btn btn-accent btn-sm px-3 py-2"><i class="bi bi-plus-lg me-1"></i> Buat Kontrak Baru</a>
    </div>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="?page=devices&status=tersedia" class="text-decoration-none">
            <div class="card-modern stat-card p-3 p-lg-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-medium">Tersedia di Gudang</div>
                    <h2 class="fw-bold mb-0 mt-1 text-success"><?= $stats['tersedia'] ?? 0 ?></h2>
                </div>
                <div class="bg-success-subtle text-success rounded-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-box-seam fs-4"></i>
                </div>
            </div>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="?page=devices&status=dipinjamkan" class="text-decoration-none">
            <div class="card-modern stat-card p-3 p-lg-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-medium">Sedang Dipinjamkan</div>
                    <h2 class="fw-bold mb-0 mt-1 text-primary"><?= $stats['dipinjamkan'] ?? 0 ?></h2>
                </div>
                <div class="bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-hdd-network fs-4"></i>
                </div>
            </div>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="?page=devices&status=terjual" class="text-decoration-none">
            <div class="card-modern stat-card p-3 p-lg-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-medium">Telah Terjual</div>
                    <h2 class="fw-bold mb-0 mt-1 text-dark"><?= $stats['terjual'] ?? 0 ?></h2>
                </div>
                <div class="bg-secondary-subtle text-secondary rounded-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-bag-check fs-4"></i>
                </div>
            </div>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="?page=repairs" class="text-decoration-none">
            <div class="card-modern stat-card p-3 p-lg-4 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-medium">Dalam Perbaikan</div>
                    <h2 class="fw-bold mb-0 mt-1 text-warning"><?= $stats['perbaikan'] ?? 0 ?></h2>
                </div>
                <div class="bg-warning-subtle text-warning rounded-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-wrench-adjustable fs-4"></i>
                </div>
            </div>
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-modern overflow-hidden h-100">
            <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Pengingat Akhir Kontrak (H-30)</h6>
                <a href="?page=contracts" class="small text-danger fw-medium text-decoration-none">Kelola Kontrak &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>No. Kontrak</th><th>Klien</th><th>Berakhir</th><th>Status Waktu</th></tr></thead>
                    <tbody>
                        <?php if (empty($expiringContracts)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    <i class="bi bi-calendar-check fs-2 d-block mb-2 opacity-50"></i>
                                    Tidak ada kontrak mendekati berakhir dalam 30 hari.
                                </td>
                            </tr>
                        <?php else: foreach ($expiringContracts as $ktr): ?>
                            <tr>
                                <td class="fw-semibold text-dark text-nowrap"><code><?= e($ktr['nomor_kontrak']) ?></code></td>
                                <td><?= e($ktr['nama_perusahaan']) ?><br><small class="text-muted">PIC: <?= e($ktr['nama_pic']) ?></small></td>
                                <td class="text-nowrap"><?= tgl_indo($ktr['tanggal_akhir']) ?></td>
                                <td class="text-nowrap">
                                    <?php if ($ktr['sisa_hari'] < 0): ?>
                                        <span class="badge rounded-pill bg-danger-subtle text-danger px-2 py-1">Lewat <?= abs($ktr['sisa_hari']) ?> hari</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis px-2 py-1">Sisa <?= $ktr['sisa_hari'] ?> hari</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-modern overflow-hidden h-100">
            <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-activity text-danger me-2"></i>Aktivitas Terbaru</h6>
                <a href="?page=logs" class="small text-danger fw-medium text-decoration-none">Log Lengkap &rarr;</a>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($recentLogs)): ?>
                    <div class="p-4 text-center text-muted small">
                        <i class="bi bi-clock-history fs-2 d-block mb-2 opacity-50"></i>
                        Belum ada aktivitas tercatat.
                    </div>
                <?php else: foreach ($recentLogs as $log): ?>
                    <div class="list-group-item px-3 py-3 border-light">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge rounded-pill bg-light text-dark border px-2 py-1"><?= e($log['aksi']) ?></span>
                            <small class="text-muted text-nowrap"><?= tgl_indo($log['waktu']) ?> <?= date('H:i', strtotime($log['waktu'])) ?></small>
                        </div>
                        <div class="fw-semibold small mt-1 text-dark"><?= htmlspecialchars($log['nama_perangkat']) ?> (<code><?= htmlspecialchars($log['serial_number']) ?></code>)</div>
                        <div class="text-muted" style="font-size: 0.8rem;"><?= htmlspecialchars($log['keterangan'] ?? '') ?></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>
