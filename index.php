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
require __DIR__ . '/includes/footer.php';
