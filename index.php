<?php
require_once __DIR__ . '/config/database.php';
cekLogin();

$page = $_GET['page'] ?? 'dashboard';
$allowedPages = [
    'dashboard',
    'devices',
    'clients',
    'contracts',
    'returns',
    'repairs',
    'disposals',
    'logs',
    'users',
];

if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}

$msg = $_SESSION['flash_msg'] ?? '';
$err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_msg'], $_SESSION['flash_err']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $actionFiles = [
        'add_device' => 'insert.php',
        'bulk_add_device' => 'insert.php',
        'add_client' => 'insert.php',
        'create_contract' => 'insert.php',
        'add_repair' => 'insert.php',
        'add_user' => 'insert.php',
        'edit_device' => 'update.php',
        'edit_client' => 'update.php',
        'extend_contract' => 'update.php',
        'finish_contract' => 'update.php',
        'verify_return' => 'update.php',
        'finish_repair' => 'update.php',
        'reset_user_pw' => 'update.php',
        'change_own_password' => 'update.php',
        'delete_device' => 'delete.php',
        'delete_client' => 'delete.php',
        'request_disposal' => 'delete.php',
        'approve_disposal' => 'delete.php',
        'delete_user' => 'delete.php',
    ];

    if (isset($actionFiles[$act])) {
        try {
            require __DIR__ . '/actions/' . $actionFiles[$act];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $err = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }

    if ($msg !== '') {
        $_SESSION['flash_msg'] = $msg;
    }
    if ($err !== '') {
        $_SESSION['flash_err'] = $err;
    }

    header('Location: index.php?page=' . urlencode($page));
    exit;
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<?php if ($msg !== ''): ?>
    <div class="alert alert-success alert-modern alert-dismissible fade show shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <div class="flex-grow-1 fw-medium"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<?php if ($err !== ''): ?>
    <div class="alert alert-danger alert-modern alert-dismissible fade show shadow-sm d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div class="flex-grow-1 fw-medium"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php
$pageFile = __DIR__ . '/pages/' . $page . '.php';
require $pageFile;
?>

<!-- Modal Ganti Password Mandiri (Untuk Admin & Manajer) -->
<div class="modal fade" id="modalChangeOwnPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 shadow-lg">
            <input type="hidden" name="action" value="change_own_password">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-key-fill text-danger me-2"></i>Ganti Password Saya</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Lama</label>
                    <input type="password" name="password_lama" class="form-control" placeholder="Masukkan password saat ini" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Baru (Minimal 6 karakter)</label>
                    <input type="password" name="password_baru" class="form-control" minlength="6" placeholder="Masukkan password baru" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                    <input type="password" name="konfirmasi_password" class="form-control" minlength="6" placeholder="Ulangi password baru" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-accent btn-sm">Simpan Password</button>
            </div>
        </form>
    </div>
</div>

<script>
// Anti Double-Submit Global: otomatis nonaktifkan tombol submit saat form POST dikirim
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            if ((form.getAttribute('method') || 'GET').toUpperCase() !== 'POST') return;
            const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitBtns.forEach(function (btn) {
                if (btn.disabled) return;
                btn.disabled = true;
                if (btn.tagName === 'BUTTON') {
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memproses...';
                } else {
                    btn.value = 'Memproses...';
                }
            });
        });
    });
});
</script>

<?php
require __DIR__ . '/includes/footer.php';
