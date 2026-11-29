<?php
$qLog = trim($_GET['q'] ?? '');
$sqlLog = "
    SELECT l.*, 
           COALESCE(d.serial_number, 'Dihapus') AS serial_number, 
           COALESCE(d.nama_perangkat, 'Perangkat Dihapus') AS nama_perangkat, 
           COALESCE(u.nama_lengkap, 'Sistem / Pengguna Dihapus') AS nama_lengkap
    FROM device_logs l
    LEFT JOIN devices d ON l.device_id = d.id
    LEFT JOIN users u ON l.user_id = u.id
";
$paramsLog = [];

if ($qLog !== '') {
    $sqlLog .= " WHERE d.serial_number LIKE ? OR d.nama_perangkat LIKE ? OR l.aksi LIKE ? OR u.nama_lengkap LIKE ?";
    $term = "%$qLog%";
    $paramsLog = [$term, $term, $term, $term];
}
$sqlLog .= " ORDER BY l.id DESC LIMIT 200";

$stmtLog = $pdo->prepare($sqlLog);
$stmtLog->execute($paramsLog);
$logs = $stmtLog->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Riwayat Aktivitas Perangkat (Audit Trail)</h4>
        <p class="text-muted small mb-0">Catatan otomatis seluruh perpindahan, perbaikan, dan perubahan status aset</p>
    </div>
</div>

<div class="card-modern p-3 mb-4">
    <form method="GET" class="row g-2">
        <input type="hidden" name="page" value="logs">
        <div class="col-md-9">
            <input type="text" name="q" class="form-control" placeholder="Cari berdasarkan Serial Number, nama perangkat, jenis aksi, atau nama petugas..." value="<?= htmlspecialchars($qLog) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100">Cari Riwayat</button>
            <a href="?page=logs" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<div class="card-modern overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Serial Number</th>
                    <th>Perangkat</th>
                    <th>Aktivitas</th>
                    <th>Keterangan</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-clock-history fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada catatan riwayat aktivitas.
                        </td>
                    </tr>
                <?php else: foreach ($logs as $lg): ?>
                    <tr>
                        <td class="small text-muted text-nowrap"><?= tgl_indo($lg['waktu']) ?> <?= date('H:i', strtotime($lg['waktu'])) ?></td>
                        <td class="text-nowrap"><code><?= htmlspecialchars($lg['serial_number']) ?></code></td>
                        <td class="fw-medium"><?= htmlspecialchars($lg['nama_perangkat']) ?></td>
                        <td class="text-nowrap"><span class="badge rounded-pill bg-light text-dark border px-3 py-1"><?= htmlspecialchars($lg['aksi']) ?></span></td>
                        <td class="small"><?= htmlspecialchars($lg['keterangan'] ?? '-') ?></td>
                        <td class="small fw-medium text-nowrap"><?= htmlspecialchars($lg['nama_lengkap']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
