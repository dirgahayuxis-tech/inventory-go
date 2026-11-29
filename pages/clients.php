<?php
$clients = $pdo->query("SELECT * FROM clients ORDER BY id DESC")->fetchAll();
?>

<?php if ($_SESSION['role'] === 'manajer'): ?>
    <div class="alert alert-readonly d-flex align-items-center mb-3" role="alert">
        <i class="bi bi-eye-fill me-2"></i>
        <span><strong>Mode Pengawasan (Read-Only)</strong> — Input operasional dikelola oleh Admin Gudang.</span>
    </div>
<?php endif; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Data Klien</h4>
        <p class="text-muted small mb-0">Daftar perusahaan klien dan kontak PIC lokasi pemasangan.</p>
    </div>
    <?php if ($_SESSION['role'] === 'admin'): ?>
        <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#modalTambahKl">
            <i class="bi bi-plus-lg me-1"></i> Tambah Klien
        </button>
    <?php endif; ?>
</div>

<div class="card-modern overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Perusahaan</th>
                    <th>Alamat Pemasangan</th>
                    <th>Nama PIC</th>
                    <th>No. Telepon</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clients)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-buildings fs-1 d-block mb-2 opacity-50"></i>
                            Belum ada data klien terdaftar.
                        </td>
                    </tr>
                <?php else:
                    foreach ($clients as $c): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($c['nama_perusahaan']) ?></td>
                            <td><?= htmlspecialchars($c['alamat']) ?></td>
                            <td><?= htmlspecialchars($c['nama_pic']) ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars($c['no_telepon'] ?? '-') ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal"
                                        data-bs-target="#modalEditKl<?= $c['id'] ?>">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <form method="POST" class="d-inline"
                                        onsubmit="return confirm('Hapus klien <?= htmlspecialchars($c['nama_perusahaan']) ?>?')">
                                        <input type="hidden" name="action" value="delete_client">
                                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i
                                                class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Klien (di luar table) -->
<?php if (!empty($clients)):
    foreach ($clients as $c): ?>
        <div class="modal fade" id="modalEditKl<?= $c['id'] ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Data Klien</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_client">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Perusahaan</label>
                            <input type="text" name="nama_perusahaan" class="form-control"
                                value="<?= htmlspecialchars($c['nama_perusahaan']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alamat Pemasangan</label>
                            <textarea name="alamat" class="form-control" rows="2"
                                required><?= htmlspecialchars($c['alamat']) ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama PIC</label>
                            <input type="text" name="nama_pic" class="form-control"
                                value="<?= htmlspecialchars($c['nama_pic']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">No. Telepon</label>
                            <input type="text" name="no_telepon" class="form-control"
                                value="<?= htmlspecialchars($c['no_telepon']) ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-accent">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; endif; ?>

<!-- Modal Tambah Klien -->
<div class="modal fade" id="modalTambahKl" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Klien Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add_client">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Perusahaan</label>
                    <input type="text" name="nama_perusahaan" class="form-control"
                        placeholder="Contoh: PT Sumber Data Digital" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat Pemasangan</label>
                    <textarea name="alamat" class="form-control" rows="2"
                        placeholder="Alamat lengkap lokasi pemasangan perangkat" required></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama PIC</label>
                    <input type="text" name="nama_pic" class="form-control" placeholder="Nama Contact Person" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. Telepon</label>
                    <input type="text" name="no_telepon" class="form-control" placeholder="08xxxxxxxxxx" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-accent">Simpan Klien</button>
            </div>
        </form>
    </div>
</div>