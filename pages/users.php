<?php
if (($_SESSION['role'] ?? '') !== 'manajer') {
    echo '<div class="alert alert-danger border-0 shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i>Akses ditolak. Halaman ini hanya dapat diakses oleh Manajer.</div>';
    return;
}

$users = $pdo->query("SELECT id, nama_lengkap, username, role, created_at FROM users ORDER BY id ASC")->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Pengguna Sistem</h4>
        <p class="text-muted small mb-0">Kelola akun Admin Gudang dan Manajer Operasional</p>
    </div>
    <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#modalAddUser">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah User Baru
    </button>
</div>

<div class="card-modern overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Nama Lengkap</th>
                    <th>Username</th>
                    <th>Hak Akses (Role)</th>
                    <th>Terdaftar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada data pengguna terdaftar.
                        </td>
                    </tr>
                <?php else: foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-medium"><?= e($u['nama_lengkap']) ?></td>
                        <td class="text-nowrap"><code><?= e($u['username']) ?></code></td>
                        <td class="text-nowrap">
                            <span class="badge rounded-pill <?= $u['role'] === 'manajer' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?> px-3 py-1">
                                <?= strtoupper($u['role']) ?>
                            </span>
                        </td>
                        <td class="small text-muted text-nowrap"><?= tgl_indo($u['created_at']) ?></td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalResetPw<?= $u['id'] ?>">Reset Password</button>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus akun pengguna <?= e($u['username']) ?>?')">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal-modal Reset Password (di luar table) -->
<?php foreach ($users as $u): ?>
    <div class="modal fade" id="modalResetPw<?= $u['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
                <input type="hidden" name="action" value="reset_user_pw">
                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Reset Password — <?= htmlspecialchars($u['username']) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Masukkan password baru untuk pengguna: <strong><?= htmlspecialchars($u['nama_lengkap']) ?></strong></p>
                    <label class="form-label small fw-semibold">Password Baru</label>
                    <input type="password" name="password_baru" class="form-control" placeholder="Masukkan password baru" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-accent btn-sm">Simpan Password</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<!-- Modal Tambah User -->
<div class="modal fade" id="modalAddUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
            <input type="hidden" name="action" value="add_user">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Pengguna Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" placeholder="Nama lengkap petugas" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Username untuk login" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Password akun" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Hak Akses (Role)</label>
                    <select name="role" class="form-select" required>
                        <option value="admin">Admin Gudang</option>
                        <option value="manajer">Manajer Operasional</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-accent btn-sm">Buat Akun</button>
            </div>
        </form>
    </div>
</div>
